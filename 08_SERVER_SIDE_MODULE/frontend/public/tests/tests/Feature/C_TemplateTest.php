<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class C_TemplateTest extends TestCase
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

    private function authHeader(string $token): array
    {
        return ['Authorization' => "Bearer {$token}"];
    }

    /**
     * Insert a template and its fields, return template id and field ids.
     */
    private function seedTemplate(string $name, string $slug, array $fields): array
    {
        $templateId = DB::table('templates')->insertGetId([
            'name'       => $name,
            'slug'       => $slug,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $fieldIds = [];
        foreach ($fields as $field) {
            $fieldIds[] = DB::table('template_fields')->insertGetId([
                'name'        => $field['name'],
                'type'        => $field['type'],
                'template_id' => $templateId,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        }

        return ['template_id' => $templateId, 'field_ids' => $fieldIds];
    }

    // =========================================================================
    // C1: Get All Templates
    // =========================================================================

    /** @test */
    public function test_c1a_get_all_templates_returns_200_with_templates_and_fields_from_database(): void
    {
        $user  = $this->createUser();
        $token = $this->loginAndGetToken($user['email']);

        // Seed two templates via DB
        $hero = $this->seedTemplate('Hero Section', 'hero', [
            ['name' => 'title',            'type' => 'text'],
            ['name' => 'background_image', 'type' => 'image'],
        ]);
        $about = $this->seedTemplate('About Section', 'about', [
            ['name' => 'heading',     'type' => 'text'],
            ['name' => 'description', 'type' => 'text'],
            ['name' => 'image',       'type' => 'image'],
        ]);

        $response = $this->withHeaders($this->authHeader($token))
                         ->getJson('/api/templates');

        $response->assertStatus(200)
                 ->assertJson([
                     'status'  => 'success',
                     'message' => 'Get all templates successful',
                 ])
                 ->assertJsonStructure([
                     'data' => [
                         'templates' => [
                             ['id', 'name', 'slug', 'fields' => [['id', 'template_id', 'name', 'type']]],
                         ],
                     ],
                 ]);

        $templates = $response->json('data.templates');

        // Every returned template must match the DB record exactly
        foreach ($templates as $tpl) {
            $dbTemplate = DB::table('templates')->where('id', $tpl['id'])->first();
            $this->assertNotNull($dbTemplate, "Template id={$tpl['id']} not found in DB");
            $this->assertSame($dbTemplate->name, $tpl['name']);
            $this->assertSame($dbTemplate->slug, $tpl['slug']);

            // Every field must match the DB template_fields row
            foreach ($tpl['fields'] as $field) {
                $dbField = DB::table('template_fields')->where('id', $field['id'])->first();
                $this->assertNotNull($dbField, "Field id={$field['id']} not found in DB");
                $this->assertSame($dbField->name, $field['name']);
                $this->assertSame($dbField->type, $field['type']);
                $this->assertSame((int) $dbField->template_id, (int) $field['template_id']);
            }
        }
    } 

    // =========================================================================
    // C2: Get Template by Slug
    // =========================================================================

    /** @test */
    public function test_c2a_get_template_by_slug_returns_200_with_correct_data_from_database(): void
    {
        $user  = $this->createUser();
        $token = $this->loginAndGetToken($user['email']);

        $seeded = $this->seedTemplate('Contact Section', 'contact', [
            ['name' => 'title',     'type' => 'text'],
            ['name' => 'email',     'type' => 'text'],
            ['name' => 'phone',     'type' => 'text'],
            ['name' => 'map_image', 'type' => 'image'],
        ]);

        $response = $this->withHeaders($this->authHeader($token))
                         ->getJson('/api/templates/contact');

        $response->assertStatus(200)
                 ->assertJson([
                     'status'  => 'success',
                     'message' => 'Get template successful',
                 ])
                 ->assertJsonStructure([
                     'data' => [
                         'id', 'name', 'slug',
                         'fields' => [['id', 'template_id', 'name', 'type']],
                     ],
                 ]);

        $data       = $response->json('data');
        $dbTemplate = DB::table('templates')->where('id', $data['id'])->first();

        // Response must reflect DB row, not hardcoded values
        $this->assertNotNull($dbTemplate);
        $this->assertSame($dbTemplate->name, $data['name']);
        $this->assertSame($dbTemplate->slug, $data['slug']);
        $this->assertSame($seeded['template_id'], (int) $data['id']);

        // Fields count must match DB
        $dbFieldCount = DB::table('template_fields')
            ->where('template_id', $seeded['template_id'])
            ->count();
        $this->assertCount($dbFieldCount, $data['fields']);

        foreach ($data['fields'] as $field) {
            $dbField = DB::table('template_fields')->where('id', $field['id'])->first();
            $this->assertNotNull($dbField);
            $this->assertSame($dbField->name, $field['name']);
            $this->assertSame($dbField->type, $field['type']);
        }
    }

    /** @test */
    public function test_c2b_get_template_by_slug_returns_404_when_slug_does_not_exist(): void
    {
        $user  = $this->createUser();
        $token = $this->loginAndGetToken($user['email']);

        $this->withHeaders($this->authHeader($token))
             ->getJson('/api/templates/nonexistent-template')
             ->assertStatus(404)
             ->assertJson(['status' => 'error', 'message' => 'Not found']);
    } 
}
