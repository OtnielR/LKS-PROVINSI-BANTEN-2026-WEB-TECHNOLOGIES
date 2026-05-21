<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class D_PageSectionTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function createUser(array $overrides = []): array
    {
        $data = array_merge([
            'name'       => 'Test User',
            'email'      => 'user@example.com',
            'password'   => Hash::make('password123'),
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides);

        $id = DB::table('users')->insertGetId($data);
        return array_merge(['id' => $id], $data);
    }

    private function loginAndGetToken(string $email): string
    {
        return $this->postJson('/api/login', [
            'email'    => $email,
            'password' => 'password123',
        ])->json('data.token');
    }

    private function createPage(int $userId, string $slug = 'test-page'): array
    {
        $data = [
            'title'      => 'Test Page',
            'slug'       => $slug,
            'summary'    => 'Summary',
            'user_id'    => $userId,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        $id = DB::table('pages')->insertGetId($data);
        return array_merge(['id' => $id], $data);
    }

    private function createTemplate(string $name = 'Hero Section', string $slug = 'hero'): array
    {
        $templateId = DB::table('templates')->insertGetId([
            'name'       => $name,
            'slug'       => $slug,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $fields = [
            DB::table('template_fields')->insertGetId([
                'name' => 'title', 'type' => 'text', 'template_id' => $templateId,
                'created_at' => now(), 'updated_at' => now(),
            ]),
            DB::table('template_fields')->insertGetId([
                'name' => 'background_image', 'type' => 'image', 'template_id' => $templateId,
                'created_at' => now(), 'updated_at' => now(),
            ]),
        ];

        return ['id' => $templateId, 'field_ids' => $fields];
    }

    private function createSection(int $pageId, int $templateId, int $position = 1): array
    {
        $data = [
            'name'        => 'Section',
            'page_id'     => $pageId,
            'template_id' => $templateId,
            'position'    => $position,
            'created_at'  => now(),
            'updated_at'  => now(),
        ];
        $id = DB::table('page_sections')->insertGetId($data);
        return array_merge(['id' => $id], $data);
    }

    private function authHeader(string $token): array
    {
        return ['Authorization' => "Bearer {$token}"];
    }

    // =========================================================================
    // D1: Add Section to Page
    // =========================================================================

    /** @test */
    public function test_d1a_add_section_returns_201_and_persists_section_to_database(): void
    {
        $user     = $this->createUser();
        $token    = $this->loginAndGetToken($user['email']);
        $page     = $this->createPage($user['id'], 'my-page');
        $template = $this->createTemplate();

        $response = $this->withHeaders($this->authHeader($token))
                         ->postJson("/api/pages/{$page['slug']}/sections", [
                             'template_id' => $template['id'],
                             'position'    => 1,
                         ]);

        $response->assertStatus(201)
                 ->assertJson([
                     'status'  => 'success',
                 ])
                 ->assertJsonStructure([
                    'message',
                     'data' => [
                         'id', 'page_id', 'template_id', 'position',
                         'template' => ['id', 'name', 'slug'],
                         'fields'   => [['id', 'name', 'type', 'value']],
                         'created_at', 'updated_at',
                     ],
                 ]);

        $sectionId = $response->json('data.id');
        $dbSection = DB::table('page_sections')->where('id', $sectionId)->first();

        // Verify the section is actually stored in DB
        $this->assertNotNull($dbSection);
        $this->assertSame($page['id'], (int) $dbSection->page_id);
        $this->assertSame($template['id'], (int) $dbSection->template_id);
        $this->assertSame(1, (int) $dbSection->position);

        // Verify section_field_values rows are created (one per template field)
        $fieldValueCount = DB::table('section_field_values')
            ->where('page_section_id', $sectionId)
            ->count();
        $this->assertSame(count($template['field_ids']), $fieldValueCount);

        // All initial values must be null
        $nonNullValues = DB::table('section_field_values')
            ->where('page_section_id', $sectionId)
            ->whereNotNull('value')
            ->count();
        $this->assertSame(0, $nonNullValues);

        // Response fields must carry null values initially
        foreach ($response->json('data.fields') as $field) {
            $this->assertNull($field['value']);
        }
    } 

    // =========================================================================
    // D2: Update Section Field Values
    // =========================================================================

    /** @test */
    public function test_d2a_update_section_fields_returns_200_and_persists_values_to_database(): void
    {
        $user     = $this->createUser();
        $token    = $this->loginAndGetToken($user['email']);
        $page     = $this->createPage($user['id'], 'page-for-update');
        $template = $this->createTemplate();
        $section  = $this->createSection($page['id'], $template['id']);

        // Pre-create section_field_values with null
        foreach ($template['field_ids'] as $fieldId) {
            DB::table('section_field_values')->insert([
                'page_section_id'   => $section['id'],
                'template_field_id' => $fieldId,
                'value'             => null,
                'created_at'        => now(),
                'updated_at'        => now(),
            ]);
        }

        $payload = [
            'fields' => [
                ['field_id' => $template['field_ids'][0], 'value' => 'Welcome to VisualCraft'],
                ['field_id' => $template['field_ids'][1], 'value' => 'https://example.com/bg.jpg'],
            ],
        ];

        $response = $this->withHeaders($this->authHeader($token))
                         ->putJson("/api/pages/{$page['slug']}/sections/{$section['id']}/fields", $payload);

        $response->assertStatus(200)
                 ->assertJson([
                     'status'  => 'success',
                 ])
                 ->assertJsonStructure([
                    'message',
                     'data' => [
                         'id', 'page_id', 'template_id', 'position',
                         'fields' => [['id', 'name', 'type', 'value']],
                     ],
                 ]);

        // Verify each value is correctly saved in DB
        foreach ($payload['fields'] as $item) {
            $dbValue = DB::table('section_field_values')
                ->where('page_section_id', $section['id'])
                ->where('template_field_id', $item['field_id'])
                ->value('value');
            $this->assertSame($item['value'], $dbValue);
        }

        // Response field values must match DB values
        $responseFields = $response->json('data.fields');
        foreach ($responseFields as $field) {
            $dbValue = DB::table('section_field_values')
                ->where('page_section_id', $section['id'])
                ->where('template_field_id', $field['id'])
                ->value('value');
            $this->assertSame($dbValue, $field['value']);
        }
    } 

    // =========================================================================
    // D3: Reorder Sections
    // =========================================================================

    /** @test */
    public function test_d3a_reorder_sections_returns_200_and_updates_positions_in_database(): void
    {
        $user     = $this->createUser();
        $token    = $this->loginAndGetToken($user['email']);
        $page     = $this->createPage($user['id'], 'reorder-page');
        $template = $this->createTemplate();

        $sectionA = $this->createSection($page['id'], $template['id'], 1);
        $sectionB = $this->createSection($page['id'], $template['id'], 2);
        $sectionC = $this->createSection($page['id'], $template['id'], 3);

        // Reverse the order: C, A, B
        $newOrder = [$sectionC['id'], $sectionA['id'], $sectionB['id']];

        $response = $this->withHeaders($this->authHeader($token))
                         ->putJson("/api/pages/{$page['slug']}/sections/reorder", [
                             'sections' => $newOrder,
                         ]);

        $response->assertStatus(200)
                 ->assertJson([
                     'status'  => 'success',
                 ])->assertJsonStructure(['message']);

        // Verify positions are updated in DB according to new order
        $this->assertSame(1, (int) DB::table('page_sections')->where('id', $sectionC['id'])->value('position'));
        $this->assertSame(2, (int) DB::table('page_sections')->where('id', $sectionA['id'])->value('position'));
        $this->assertSame(3, (int) DB::table('page_sections')->where('id', $sectionB['id'])->value('position'));
    } 

    // =========================================================================
    // D4: Remove Section from Page
    // =========================================================================

    /** @test */
    public function test_d4a_remove_section_returns_200_and_deletes_section_and_field_values_from_database(): void
    {
        $user     = $this->createUser();
        $token    = $this->loginAndGetToken($user['email']);
        $page     = $this->createPage($user['id'], 'delete-section-page');
        $template = $this->createTemplate();
        $section  = $this->createSection($page['id'], $template['id']);

        // Seed field values
        foreach ($template['field_ids'] as $fieldId) {
            DB::table('section_field_values')->insert([
                'page_section_id'   => $section['id'],
                'template_field_id' => $fieldId,
                'value'             => 'some value',
                'created_at'        => now(),
                'updated_at'        => now(),
            ]);
        }

        $response = $this->withHeaders($this->authHeader($token))
                         ->deleteJson("/api/pages/{$page['slug']}/sections/{$section['id']}");

        $response->assertStatus(200)
                 ->assertJson([
                     'status'  => 'success',
                 ])->assertJsonStructure(['message']);

        // Section must be removed from DB
        $this->assertNull(DB::table('page_sections')->where('id', $section['id'])->first());

        // All field values for the section must also be deleted (cascade)
        $fieldValueCount = DB::table('section_field_values')
            ->where('page_section_id', $section['id'])
            ->count();
        $this->assertSame(0, $fieldValueCount);

        // The page itself must still exist
        $this->assertNotNull(DB::table('pages')->where('id', $page['id'])->first());
    } 
}
