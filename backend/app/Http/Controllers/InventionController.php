<?php

namespace App\Http\Controllers;

use App\Models\Invention;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;

class InventionController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Invention::orderBy('id')->get());
    }

    public function show(Invention $invention): JsonResponse
    {
        return response()->json($invention);
    }

    /**
     * Génère de nouveaux défis d'inventions (2006–2046) via un LLM (Gemini, OpenAI ou Groq).
     * La clé API peut être passée par le visiteur ou configurée côté serveur dans .env (LLM_API_KEY).
     */
    public function generate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'room' => ['required', 'string', Rule::in(['climat', 'santé', 'espace', 'énergie', 'société'])],
            'provider' => ['nullable', 'string', Rule::in(['gemini', 'openai', 'groq'])],
            'api_key' => ['nullable', 'string', 'max:300'],
            'theme' => ['nullable', 'string', 'max:120'],
            'count' => ['nullable', 'integer', 'min:1', 'max:3'],
            'save' => ['nullable', 'boolean'],
        ]);

        $apiKey = trim((string) ($data['api_key'] ?? env('LLM_API_KEY', '')));
        if ($apiKey === '') {
            return response()->json([
                'message' => 'Aucune clé API LLM fournie. Renseigne ta clé (Gemini, OpenAI ou Groq) ou utilise le mode démo local.',
            ], 422);
        }

        $provider = $data['provider'] ?? $this->detectProvider($apiKey, (string) env('LLM_PROVIDER', 'gemini'));
        $room = $data['room'];
        $count = (int) ($data['count'] ?? 3);
        $theme = trim((string) ($data['theme'] ?? ''));
        $save = (bool) ($data['save'] ?? true);

        $prompt = $this->buildPrompt($room, $count, $theme);

        try {
            $rawText = match ($provider) {
                'openai' => $this->callOpenAiCompatible('https://api.openai.com/v1/chat/completions', $apiKey, 'gpt-4o-mini', $prompt),
                'groq' => $this->callOpenAiCompatible('https://api.groq.com/openai/v1/chat/completions', $apiKey, 'llama-3.3-70b-versatile', $prompt),
                default => $this->callGemini($apiKey, $prompt),
            };
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Échec de l’appel LLM (' . $provider . ') : ' . $e->getMessage(),
            ], 502);
        }

        $items = $this->parseInventions($rawText, $room, $count);
        if ($items === []) {
            return response()->json([
                'message' => 'Le LLM a renvoyé une réponse vide ou invalide. Réessaie avec un autre thème.',
            ], 502);
        }

        $nextId = ((int) Invention::max('id')) + 1;
        $created = [];
        foreach ($items as $item) {
            $record = [
                'id' => $nextId++,
                'name' => $item['name'],
                'domain' => $room,
                'year' => $item['year'],
                'origin' => $item['origin'],
                'rarity' => $item['rarity'],
                'difficulty' => $item['difficulty'],
                'serial' => $this->makeSerial($item['name'], $item['year']),
                'story' => $item['story'],
            ];
            if ($save) {
                $created[] = Invention::create($record);
            } else {
                $created[] = $record;
            }
        }

        return response()->json([
            'provider' => $provider,
            'inventions' => $created,
        ], 201);
    }

    private function detectProvider(string $key, string $fallback): string
    {
        if (str_starts_with($key, 'AIza')) return 'gemini';
        if (str_starts_with($key, 'gsk_')) return 'groq';
        if (str_starts_with($key, 'sk-')) return 'openai';
        return in_array($fallback, ['gemini', 'openai', 'groq'], true) ? $fallback : 'gemini';
    }

    private function buildPrompt(string $room, int $count, string $theme): string
    {
        $themeLine = $theme !== '' ? "Thème particulier souhaité : {$theme}." : '';
        return <<<PROMPT
Tu es le conservateur du « Musée des réussites de l'Humanité (2006–2046) ».
Génère exactement {$count} inventions réalistes ou crédibles (passées entre 2006 et 2025 ou prospectives entre 2026 et 2046) pour la salle « {$room} ».
{$themeLine}
Réponds STRICTEMENT en JSON valide de la forme :
{
  "inventions": [
    {
      "name": "Nom court en français (2 ou 3 mots, dont au moins 2 mots de plus de 3 lettres)",
      "year": 2034,
      "origin": "inventeur ou collectif",
      "rarity": "commune ou rare ou légendaire",
      "difficulty": 2,
      "story": "Description inspirante en français (1 à 2 phrases, max 160 caractères) sans mentionner l'année."
    }
  ]
}
PROMPT;
    }

    private function callGemini(string $apiKey, string $prompt): string
    {
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key=' . urlencode($apiKey);
        $res = Http::timeout(20)->post($url, [
            'contents' => [['parts' => [['text' => $prompt]]]],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'temperature' => 0.85,
            ],
        ]);
        if ($res->failed()) {
            throw new \RuntimeException('HTTP ' . $res->status());
        }
        return (string) data_get($res->json(), 'candidates.0.content.parts.0.text', '');
    }

    private function callOpenAiCompatible(string $endpoint, string $apiKey, string $model, string $prompt): string
    {
        $res = Http::timeout(20)
            ->withToken($apiKey)
            ->post($endpoint, [
                'model' => $model,
                'temperature' => 0.85,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    ['role' => 'system', 'content' => 'Tu réponds uniquement en JSON valide en français.'],
                    ['role' => 'user', 'content' => $prompt],
                ],
            ]);
        if ($res->failed()) {
            throw new \RuntimeException('HTTP ' . $res->status());
        }
        return (string) data_get($res->json(), 'choices.0.message.content', '');
    }

    /** @return array<int, array{name:string, year:int, origin:string, rarity:string, difficulty:int, story:string}> */
    private function parseInventions(string $rawText, string $room, int $count): array
    {
        $clean = trim($rawText);
        if (str_starts_with($clean, '```')) {
            $clean = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', $clean) ?? $clean;
        }
        $decoded = json_decode($clean, true);
        if (!is_array($decoded)) return [];

        $list = $decoded['inventions'] ?? (array_is_list($decoded) ? $decoded : []);
        if (!is_array($list)) return [];

        $out = [];
        foreach (array_slice($list, 0, $count) as $row) {
            if (!is_array($row) || empty($row['name']) || empty($row['story'])) continue;
            $year = max(2006, min(2046, (int) ($row['year'] ?? 2033)));
            $origin = ($row['origin'] ?? '') === 'collectif' ? 'collectif' : 'inventeur';
            $rarityRaw = (string) ($row['rarity'] ?? 'rare');
            $rarity = in_array($rarityRaw, ['commune', 'rare', 'légendaire'], true) ? $rarityRaw : 'rare';
            $difficulty = max(1, min(3, (int) ($row['difficulty'] ?? 2)));
            $out[] = [
                'name' => mb_substr(trim((string) $row['name']), 0, 60),
                'year' => $year,
                'origin' => $origin,
                'rarity' => $rarity,
                'difficulty' => $difficulty,
                'story' => mb_substr(trim((string) $row['story']), 0, 220),
            ];
        }
        return $out;
    }

    /** Respecte la règle métier : initiales des 2 premiers mots > 3 lettres + année + numéro 4 chiffres. */
    private function makeSerial(string $name, int $year): string
    {
        $words = array_values(array_filter(
            preg_split('/\s+/u', trim($name)) ?: [],
            static fn (string $w) => mb_strlen($w) > 3
        ));
        $ini = '';
        foreach (array_slice($words, 0, 2) as $w) {
            $ini .= mb_strtoupper(mb_substr($w, 0, 1));
        }
        if ($ini === '') $ini = 'IA';
        return sprintf('%s-%d-%04d', $ini, $year, random_int(1000, 9999));
    }
}
