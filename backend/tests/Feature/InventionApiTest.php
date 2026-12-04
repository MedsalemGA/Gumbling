<?php

namespace Tests\Feature;

use Database\Seeders\InventionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InventionApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(InventionSeeder::class);
    }

    public function test_l_api_renvoie_les_quinze_inventions(): void
    {
        $response = $this->getJson('/api/inventions');

        $response->assertOk()->assertJsonCount(15);
        $response->assertJsonStructure([
            '*' => ['id', 'name', 'domain', 'year', 'origin', 'rarity', 'difficulty', 'serial', 'story'],
        ]);
    }

    public function test_l_api_renvoie_une_invention_par_identifiant(): void
    {
        $this->getJson('/api/inventions/1')
            ->assertOk()
            ->assertJsonPath('name', 'Pluie Douce')
            ->assertJsonPath('serial', 'PD-2029-1137');
    }

    public function test_une_invention_inconnue_renvoie_404(): void
    {
        $this->getJson('/api/inventions/9999')->assertNotFound();
    }

    public function test_generation_llm_sans_cle_renvoie_422(): void
    {
        $this->postJson('/api/inventions/generate', ['room' => 'espace'])
            ->assertStatus(422)
            ->assertJsonStructure(['message']);
    }

    public function test_generation_llm_avec_cle_cree_des_defis_valides(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [[
                        'parts' => [],
                    ]],
                ]],
            ], 200),
            'api.openai.com/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'inventions' => [
                                [
                                    'name' => 'Corail Solaire',
                                    'year' => 2037,
                                    'origin' => 'collectif',
                                    'rarity' => 'rare',
                                    'difficulty' => 2,
                                    'story' => 'Des récifs artificiels produisent de l’électricité marine douce.',
                                ],
                            ],
                        ]),
                    ],
                ]],
            ], 200),
        ]);

        $res = $this->postJson('/api/inventions/generate', [
            'room' => 'climat',
            'provider' => 'openai',
            'api_key' => 'sk-test-123456',
            'theme' => 'océans',
            'count' => 1,
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('provider', 'openai')
            ->assertJsonCount(1, 'inventions')
            ->assertJsonPath('inventions.0.name', 'Corail Solaire')
            ->assertJsonPath('inventions.0.domain', 'climat');

        $serial = $res->json('inventions.0.serial');
        $this->assertMatchesRegularExpression('/^CS-2037-\d{4}$/', $serial);
        $this->assertDatabaseCount('inventions', 16);
    }
}
