<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class B_PageTest extends TestCase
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

    private function loginAndGetToken(string $email, string $password = 'password123'): string
    {
        return $this->postJson('/api/login', [
            'email'    => $email,
            'password' => $password,
        ])->json('data.token');
    }

    private function createPage(int $userId, array $overrides = []): array
    {
        $data = array_merge([
            'title'      => 'My Test Page',
            'slug'       => 'my-test-page',
            'summary'    => 'A test summary',
            'user_id'    => $userId,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides);

        $id = DB::table('pages')->insertGetId($data);

        return array_merge(['id' => $id], $data);
    }

    private function authHeader(string $token): array
    {
        return ['Authorization' => "Bearer {$token}"];
    }

    // =========================================================================
    // B1: Create Page
    // =========================================================================

    /** @test */
    public function test_b1a_create_page_returns_201_and_persists_to_database(): void
    {
        $user  = $this->createUser();
        $token = $this->loginAndGetToken($user['email']);

        $payload = [
            'title'   => 'My First Page',
            'slug'    => 'my-first-page',
            'summary' => 'Short description',
        ];

        $response = $this->withHeaders($this->authHeader($token))
                         ->postJson('/api/pages', $payload);

        $response->assertStatus(201)
                 ->assertJsonStructure([
                     'message',
                     'data' => ['id', 'user_id', 'title', 'slug', 'summary', 'created_at', 'updated_at'],
                 ])
                 ->assertJson([
                     'status'  => 'success',
                 ]);

        // Verify response data matches actual DB row
        $pageId = $response->json('data.id');
        $dbPage = DB::table('pages')->where('id', $pageId)->first();

        $this->assertNotNull($dbPage);
        $this->assertSame('My First Page', $dbPage->title);
        $this->assertSame('my-first-page', $dbPage->slug);
        $this->assertSame('Short description', $dbPage->summary);
        $this->assertSame($user['id'], (int) $dbPage->user_id);

        $this->assertSame($response->json('data.title'), $dbPage->title);
        $this->assertSame($response->json('data.slug'), $dbPage->slug);
        $this->assertSame((int) $response->json('data.user_id'), (int) $dbPage->user_id);
    } 

    /** @test */
    public function test_b1b_create_page_returns_422_when_title_is_missing(): void
    {
        $user  = $this->createUser();
        $token = $this->loginAndGetToken($user['email']);

        $this->withHeaders($this->authHeader($token))
             ->postJson('/api/pages', ['slug' => 'some-page'])
             ->assertStatus(422)
             ->assertJson(['status' => 'error'])->assertJsonStructure(['message']);
    }

    /** @test */
    public function test_b1b_create_page_returns_422_when_slug_is_missing(): void
    {
        $user  = $this->createUser();
        $token = $this->loginAndGetToken($user['email']);

        $this->withHeaders($this->authHeader($token))
             ->postJson('/api/pages', ['title' => 'Some Page'])
             ->assertStatus(422)
             ->assertJson(['status' => 'error'])->assertJsonStructure(['message']);
    }

    /** @test */
    public function test_b1b_create_page_returns_422_when_slug_has_invalid_characters(): void
    {
        $user  = $this->createUser();
        $token = $this->loginAndGetToken($user['email']);

        $this->withHeaders($this->authHeader($token))
             ->postJson('/api/pages', [
                 'title' => 'Page',
                 'slug'  => 'INVALID_SLUG!',
             ])
             ->assertStatus(422)
             ->assertJson(['status' => 'error'])->assertJsonStructure(['message']);
    }

    /** @test */
    public function test_b1b_create_page_returns_422_when_slug_is_not_unique(): void
    {
        $user  = $this->createUser();
        $token = $this->loginAndGetToken($user['email']);
        $this->createPage($user['id'], ['slug' => 'existing-slug']);

        $this->withHeaders($this->authHeader($token))
             ->postJson('/api/pages', [
                 'title' => 'Another Page',
                 'slug'  => 'existing-slug',
             ])
             ->assertStatus(422)
             ->assertJson(['status' => 'error'])->assertJsonStructure(['message']);
    }

    // =========================================================================
    // B2: Get All Pages
    // =========================================================================

    /** @test */
    public function test_b2a_get_all_pages_returns_200_with_only_authenticated_users_pages(): void
    {
        $userA = $this->createUser(['email' => 'a@example.com']);
        $userB = $this->createUser(['email' => 'b@example.com']);

        $this->createPage($userA['id'], ['slug' => 'page-a1']);
        $this->createPage($userA['id'], ['slug' => 'page-a2']);
        $this->createPage($userB['id'], ['slug' => 'page-b1']); // should NOT appear

        $token = $this->loginAndGetToken($userA['email']);

        $response = $this->withHeaders($this->authHeader($token))
                         ->getJson('/api/pages');

        $response->assertStatus(200)
                 ->assertJson([
                     'status'  => 'success',
                 ])
                 ->assertJsonStructure([
                    'message',
                     'data' => ['pages' => [['id', 'user_id', 'title', 'slug', 'summary', 'created_at', 'updated_at']]],
                 ]);

        // All returned pages must belong to userA — verified against DB
        $pages = $response->json('data.pages');
        $this->assertCount(2, $pages);

        foreach ($pages as $page) {
            $dbPage = DB::table('pages')->where('id', $page['id'])->first();
            $this->assertNotNull($dbPage);
            $this->assertSame($userA['id'], (int) $dbPage->user_id);
        }
    } 

    // =========================================================================
    // B3: Get Page by ID (slug)
    // =========================================================================

    /** @test */
    public function test_b3a_get_page_by_id_returns_200_with_sections_from_database(): void
    {
        $user  = $this->createUser();
        $token = $this->loginAndGetToken($user['email']);
        $page  = $this->createPage($user['id'], ['slug' => 'detail-page']);

        // Add a template, template field, page section, and field value
        $templateId = DB::table('templates')->insertGetId([
            'name' => 'Hero Section', 'slug' => 'hero', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $fieldId = DB::table('template_fields')->insertGetId([
            'name' => 'title', 'type' => 'text', 'template_id' => $templateId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $sectionId = DB::table('page_sections')->insertGetId([
            'name' => 'Hero', 'page_id' => $page['id'], 'template_id' => $templateId,
            'position' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('section_field_values')->insert([
            'page_section_id' => $sectionId, 'template_field_id' => $fieldId,
            'value' => 'Welcome!', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->withHeaders($this->authHeader($token))
                         ->getJson("/api/pages/{$page['id']}");

        $response->assertStatus(200)
                 ->assertJson([
                     'status'  => 'success',
                 ])
                 ->assertJsonStructure([
                    'message',
                     'data' => [
                         'id', 'user_id', 'title', 'slug', 'summary',
                         'sections' => [['id', 'position', 'template', 'fields']],
                         'created_at', 'updated_at',
                     ],
                 ]);

        // Verify the page data actually matches the DB row
        $data   = $response->json('data');
        $dbPage = DB::table('pages')->where('id', $data['id'])->first();
        $this->assertSame($dbPage->title, $data['title']);
        $this->assertSame($dbPage->slug, $data['slug']);

        // Verify field value 'Welcome!' is from DB, not hardcoded
        $field = collect($data['sections'][0]['fields'])->firstWhere('id', $fieldId);
        $this->assertSame('Welcome!', $field['value']);
    }

    /** @test */
    public function test_b3b_get_page_by_id_returns_404_when_page_does_not_exist(): void
    {
        $user  = $this->createUser();
        $token = $this->loginAndGetToken($user['email']);

        $this->withHeaders($this->authHeader($token))
             ->getJson('/api/pages/999999')
             ->assertStatus(404)
             ->assertJson(['status' => 'error'])->assertJsonStructure(['message']);
    } 

    // =========================================================================
    // B4: Update Page
    // =========================================================================

    /** @test */
    public function test_b4a_update_page_returns_200_and_updates_database(): void
    {
        $user  = $this->createUser();
        $token = $this->loginAndGetToken($user['email']);
        $page  = $this->createPage($user['id'], ['slug' => 'old-slug']);

        $response = $this->withHeaders($this->authHeader($token))
                         ->putJson("/api/pages/{$page['slug']}", [
                             'title'   => 'Updated Title',
                             'slug'    => 'updated-slug',
                             'summary' => 'Updated summary',
                         ]);

        $response->assertStatus(200)
                 ->assertJson([
                     'status'  => 'success',
                 ])
                 ->assertJsonStructure([
                    'message',
                     'data' => ['id', 'user_id', 'title', 'slug', 'summary', 'created_at', 'updated_at'],
                 ]);

        // Verify DB was actually updated
        $dbPage = DB::table('pages')->where('id', $page['id'])->first();
        $this->assertSame('Updated Title', $dbPage->title);
        $this->assertSame('updated-slug', $dbPage->slug);
        $this->assertSame('Updated summary', $dbPage->summary);

        // Response data must match DB
        $this->assertSame($response->json('data.title'), $dbPage->title);
        $this->assertSame($response->json('data.slug'), $dbPage->slug);
    }  

    /** @test */
    public function test_b4b_update_page_returns_422_when_slug_has_invalid_characters(): void
    {
        $user  = $this->createUser();
        $token = $this->loginAndGetToken($user['email']);
        $page  = $this->createPage($user['id'], ['slug' => 'valid-page']);

        $this->withHeaders($this->authHeader($token))
             ->putJson("/api/pages/{$page['slug']}", ['slug' => 'BAD SLUG!'])
             ->assertStatus(422)
             ->assertJson(['status' => 'error'])->assertJsonStructure(['message']);
    } 

    // =========================================================================
    // B5: Delete Page
    // =========================================================================

    /** @test */
    public function test_b5a_delete_page_returns_200_and_removes_page_from_database(): void
    {
        $user  = $this->createUser();
        $token = $this->loginAndGetToken($user['email']);
        $page  = $this->createPage($user['id'], ['slug' => 'page-to-delete']);

        // Add a section and field value to verify cascade delete
        $templateId = DB::table('templates')->insertGetId([
            'name' => 'Hero', 'slug' => 'hero-del', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $fieldId = DB::table('template_fields')->insertGetId([
            'name' => 'title', 'type' => 'text', 'template_id' => $templateId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $sectionId = DB::table('page_sections')->insertGetId([
            'name' => 'Hero', 'page_id' => $page['id'], 'template_id' => $templateId,
            'position' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('section_field_values')->insert([
            'page_section_id' => $sectionId, 'template_field_id' => $fieldId,
            'value' => 'Test', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->withHeaders($this->authHeader($token))
                         ->deleteJson("/api/pages/{$page['slug']}");

        $response->assertStatus(200)
                 ->assertJson([
                     'status'  => 'success',
                 ])->assertJsonStructure(['message']);

        // Page must not exist in DB anymore
        $this->assertNull(DB::table('pages')->where('id', $page['id'])->first());

        // Associated sections and field values must also be deleted (cascade)
        $this->assertFalse(DB::table('page_sections')->where('page_id', $page['id'])->exists());
        $this->assertFalse(DB::table('section_field_values')->where('page_section_id', $sectionId)->exists());
    } 

    /** @test */
    public function test_b5b_delete_page_returns_404_when_page_does_not_exist(): void
    {
        $user  = $this->createUser();
        $token = $this->loginAndGetToken($user['email']);

        $this->withHeaders($this->authHeader($token))
             ->deleteJson('/api/pages/nonexistent-slug')
             ->assertStatus(404)
             ->assertJson(['status' => 'error'])->assertJsonStructure(['message']);
    } 
}
