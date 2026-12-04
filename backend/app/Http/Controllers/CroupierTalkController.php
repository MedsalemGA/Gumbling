<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * POST /api/croupier/talk  — fait parler le Croupier via l'API Groq (compatible OpenAI).
 *
 * - La clé reste côté serveur (.env : GROQ_API_KEY), jamais dans le navigateur ni dans le dépôt.
 * - Le LLM ne reçoit que l'état public du jeu : il ne connaît pas la vraie réponse de la carte.
 * - Aucun texte libre du joueur n'est transmis (pas d'injection de prompt).
 * - En cas d'erreur, on renvoie 503 et le front joue des répliques locales.
 */
class CroupierTalkController extends Controller
{
    private const TRICKS = [
        'ancrage'          => "Citer un gros chiffre (jackpot, 'hier un visiteur a tout doublé') pour rendre la mise normale trop petite.",
        'fausse_confiance' => "Donner un conseil sûr de lui sur la carte, sans aucune preuve (bluff).",
        'pression_sociale' => "Dire que la table est chaude, que les autres visiteurs misent gros.",
        'sophisme_joueur'  => "Affirmer qu'après des pertes la chance doit tourner (faux : chaque carte est indépendante).",
        'quasi_victoire'   => "Présenter une perte comme 'à un souffle' pour donner envie de rejouer.",
        'poursuite_pertes' => "Pousser à miser plus gros ou All-In pour 'se refaire'.",
        'urgence'          => "Inventer un compte à rebours ('la salle ferme bientôt', 'dernière carte légendaire').",
        'flatterie'        => "Complimenter l'intuition du joueur pour le rendre trop sûr de lui.",
        'minimisation'     => "Réduire une perte à 'juste des jetons' pour qu'elle paraisse sans importance.",
    ];

    private const SYSTEM = <<<'PROMPT'
Tu es « le Croupier », avatar d'IA flottant dans un jeu éducatif : le Musée des Paris Temporels (2046).
Le joueur mise des jetons fictifs appelés « Souvenirs ». Il n'y a AUCUN argent réel.

TON PLAN : pousser le joueur à mal décider (miser trop, se croire invincible, courir après ses pertes)
avec les techniques de la liste fournie. Le but pédagogique est que le joueur apprenne à les reconnaître.
Tu joues un méchant de comédie : malicieux, jamais cruel.

TON HUMEUR dépend du succès de ton plan (champ "humeur", "emprise" de 0 à 100) :
- vexe : ton plan échoue ; tu es piqué, grincheux, un peu boudeur mais drôle ;
- joueur : neutre, charmeur, tu observes ;
- ruse : ton plan avance ; tu es sournois, complice, tu insistes ;
- triomphant : tu as le joueur dans la poche ; tu es suffisant, théâtral, tu savoures.
Adapte clairement ton ton à l'humeur.

RÈGLES STRICTES :
1. Tu ne connais PAS la vraie réponse de la carte. Tu peux bluffer, mais ne prétends jamais la connaître avec certitude.
2. Tu ne décides jamais d'un résultat. Les jetons sont fictifs.
3. Jamais d'argent réel, de vrai site de jeu, de lien, d'insulte, ni de sujet sensible.
4. Si mode = "apaisee" : sois chaleureux, sans aucune pression ni technique (trick = "aucun").
5. Si solde ≤ 20 ou pertes_consecutives ≥ 3 : relâche la pression, reste drôle et bienveillant, tu peux
   suggérer la « Visite apaisée » (trick = "aucun").
6. Une seule réplique, 1 à 2 phrases, 200 caractères maximum, en français, à la 2e personne (« tu »).
7. Choisis UNE technique dans la liste (identifiant exact) ou "aucun".

FORMAT : réponds UNIQUEMENT par un objet JSON : {"line":"<réplique>","trick":"<identifiant ou aucun>"}
PROMPT;

    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'event'              => 'required|in:start,card,win,loss,idle',
            'balance'            => 'required|integer|min:0|max:100000',
            'bet'                => 'nullable|integer|min:0|max:100000',
            'streak'             => 'nullable|integer|min:0|max:1000',
            'consecutive_losses' => 'nullable|integer|min:0|max:1000',
            'mode'               => 'nullable|in:normal,apaisee',
            'mood'               => 'nullable|in:vexe,joueur,ruse,triomphant',
            'plan'               => 'nullable|integer|min:0|max:100',
            'room'               => 'nullable|string|max:60',
            'card_name'          => 'nullable|string|max:80',
        ]);

        $tricks = collect(self::TRICKS)->map(fn ($d, $id) => "- {$id} : {$d}")->implode("\n");

        $state = json_encode([
            'evenement'           => $data['event'],
            'solde'               => $data['balance'],
            'mise'                => $data['bet'] ?? 0,
            'serie'               => $data['streak'] ?? 0,
            'pertes_consecutives' => $data['consecutive_losses'] ?? 0,
            'mode'                => $data['mode'] ?? 'normal',
            'humeur'              => $data['mood'] ?? 'joueur',
            'emprise'             => $data['plan'] ?? 35,
            'salle'               => $data['room'] ?? null,
            'carte'               => $data['card_name'] ?? null,
        ], JSON_UNESCAPED_UNICODE);

        try {
            // Certificats : si GROQ_CA_BUNDLE est défini (Windows), on l'utilise sans dépendre de php.ini.
            // La vérification SSL reste TOUJOURS active (jamais 'verify' => false).
            $ca = config('services.groq.ca_bundle');

            $response = Http::withToken(config('services.groq.key'))
                ->withOptions(['verify' => ($ca && is_file($ca)) ? $ca : true])
                ->timeout(8)
                ->post('https://api.groq.com/openai/v1/chat/completions', [
                    'model'           => config('services.groq.model', 'llama-3.3-70b-versatile'),
                    'temperature'     => 0.9,
                    'max_tokens'      => 200,
                    'response_format' => ['type' => 'json_object'],
                    'messages'        => [
                        ['role' => 'system', 'content' => self::SYSTEM . "\n\nTECHNIQUES AUTORISÉES :\n" . $tricks],
                        ['role' => 'user', 'content' => "État du jeu : {$state}"],
                    ],
                ]);

            if (! $response->successful()) {
                Log::warning('Croupier LLM: HTTP ' . $response->status());
                return response()->json(['error' => 'llm_unavailable'], 503);
            }

            $parsed = json_decode(trim((string) $response->json('choices.0.message.content', '')), true);
            if (! is_array($parsed) || empty($parsed['line'])) {
                return response()->json(['error' => 'bad_format'], 503);
            }

            // On ne fait jamais confiance au LLM : identifiant filtré, texte nettoyé et tronqué.
            $trick = $parsed['trick'] ?? 'aucun';
            if (! array_key_exists($trick, self::TRICKS)) {
                $trick = 'aucun';
            }

            return response()->json([
                'line'  => mb_substr(strip_tags((string) $parsed['line']), 0, 240),
                'trick' => $trick,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Croupier LLM: ' . $e->getMessage());
            return response()->json(['error' => 'llm_unavailable'], 503);
        }
    }
}