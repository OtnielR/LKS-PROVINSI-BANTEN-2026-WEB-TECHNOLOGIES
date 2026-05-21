# WelBuilder — Laravel Feature Test Suite

## Overview

This test suite covers **all REST API endpoints** for the WelBuilder platform,
organised by feature group to mirror the spec's A / B / C / D sections.

| File | Covers | Tests |
|---|---|---|
| `AuthTest.php` | A1 Register · A2 Login · A3 Logout | 11 |
| `PageTest.php` | B1 Create Page · B2 Get All · B3 Get by ID · B4 Update · B5 Delete | 18 |
| `TemplateTest.php` | C1 Get All Templates · C2 Get by Slug | 8 |
| `PageSectionTest.php` | D1 Add Section · D2 Update Fields · D3 Reorder · D4 Remove | 20 |
| **Total** | | **57 tests** |

---

## Design Principles

### No Eloquent — DB facade only
All data setup and verification uses `Illuminate\Support\Facades\DB` raw queries.
Example:
```php
$id = DB::table('users')->insertGetId([...]);
$row = DB::table('pages')->where('id', $id)->first();
```

### Response body validated against the real database
Every success test fetches the relevant DB row **after** the HTTP call and asserts
that response fields match column values. This prevents false positives from
static/hardcoded controller responses. Example:
```php
$dbPage = DB::table('pages')->where('id', $pageId)->first();
$this->assertSame($response->json('data.title'), $dbPage->title);
```

### In-memory SQLite, RefreshDatabase
PHPUnit resets the schema between tests — fast and isolated.

---

## Setup

### 1. Copy files into your Laravel project
```
your-project/
├── tests/
│   └── Feature/
│       ├── AuthTest.php
│       ├── PageTest.php
│       ├── TemplateTest.php
│       └── PageSectionTest.php
└── phpunit.xml          ← replace the existing one
```

### 2. Configure the test environment
The provided `phpunit.xml` uses **SQLite in-memory** so no separate test DB is needed.

If you prefer MySQL, change:
```xml
<env name="DB_CONNECTION" value="mysql"/>
<env name="DB_DATABASE"   value="welbuilder_test"/>
```
and create the database manually before running tests.

### 3. Install dependencies
```bash
composer install
```

### 4. Run all tests
```bash
php artisan test
# or
./vendor/bin/phpunit
```

### 5. Run a single test class
```bash
php artisan test tests/Feature/AuthTest.php
php artisan test tests/Feature/PageTest.php
php artisan test tests/Feature/TemplateTest.php
php artisan test tests/Feature/PageSectionTest.php
```

### 6. Run a single test method
```bash
php artisan test --filter register_returns_201_and_stores_user_in_database
```

---

## Required Laravel Setup (checklist)

Make sure these are in place before running:

- [x] `laravel/sanctum` installed and `HasApiTokens` on the `User` model
- [x] Migrations for: `users`, `pages`, `templates`, `template_fields`,
  `page_sections`, `section_field_values`, `personal_access_tokens`
- [x] `api.php` routes wired to controllers for all A/B/C/D endpoints
- [x] `APP_KEY` set in `.env.testing` (or in `phpunit.xml`)

---

## Database Schema (from `lksjatim26.sql`)

```
users                  id, name, email, password, ...
pages                  id, user_id, title, slug, summary, ...
templates              id, name, slug, ...
template_fields        id, template_id, name, type (text|image), ...
page_sections          id, page_id, template_id, name, position, ...
section_field_values   id, page_section_id, template_field_id, value, ...
personal_access_tokens (Sanctum standard table)
```
