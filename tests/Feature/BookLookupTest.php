<?php

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Facades\Http;

function lookupAdmin(): User
{
    return User::factory()->admin()->create();
}

test('looks up a valid isbn and returns metadata with its registration country', function () {
    Http::fake([
        'openlibrary.org/*' => Http::response([
            'ISBN:9789711234560' => [
                'title' => 'Noli Me Tangere',
                'authors' => [['name' => 'José Rizal']],
                'publishers' => [['name' => 'National Book Store']],
                'publish_date' => '2006',
                'number_of_pages' => 352,
                'cover' => ['medium' => 'https://covers.openlibrary.org/b/id/1-M.jpg'],
            ],
        ]),
    ]);

    $this->actingAs(lookupAdmin())
        ->getJson('/admin/book/lookup?isbn=978-971-1234-56-0')
        ->assertOk()
        ->assertJsonPath('isbn', '9789711234560')
        ->assertJsonPath('valid', true)
        ->assertJsonPath('exists', false)
        ->assertJsonPath('found', true)
        ->assertJsonPath('registration.country', 'Philippines')
        ->assertJsonPath('registration.agency', 'National Library of the Philippines')
        ->assertJsonPath('book.title', 'Noli Me Tangere')
        ->assertJsonPath('book.author', 'José Rizal')
        ->assertJsonPath('book.published_year', 2006)
        ->assertJsonPath('book.pages', 352);
});

test('falls back to google books when open library has no record', function () {
    Http::fake([
        'openlibrary.org/*' => Http::response([], 200),
        'googleapis.com/*' => Http::response([
            'items' => [[
                'volumeInfo' => [
                    'title' => 'Dekada ’70',
                    'authors' => ['Lualhati Bautista'],
                    'publisher' => 'Cacho Publishing',
                    'publishedDate' => '1983-01-01',
                    'pageCount' => 240,
                    'language' => 'en',
                    'imageLinks' => ['thumbnail' => 'http://books.google.com/cover.jpg'],
                ],
            ]],
        ], 200),
    ]);

    $this->actingAs(lookupAdmin())
        ->getJson('/admin/book/lookup?isbn=9789711234560')
        ->assertOk()
        ->assertJsonPath('found', true)
        ->assertJsonPath('book.title', 'Dekada ’70')
        ->assertJsonPath('book.language', 'en')
        ->assertJsonPath('book.cover_url', 'https://books.google.com/cover.jpg');
});

test('rejects a bad check digit without calling the lookup services', function () {
    Http::fake();

    $this->actingAs(lookupAdmin())
        ->getJson('/admin/book/lookup?isbn=9789711234565')
        ->assertOk()
        ->assertJsonPath('valid', false)
        ->assertJsonPath('found', false)
        ->assertJsonPath('message', fn (string $message) => str_contains($message, 'check digit'));

    Http::assertNothingSent();
});

test('reports a duplicate isbn already in the catalog', function () {
    $category = Category::create(['name' => 'Literature', 'is_active' => 1]);

    Book::create([
        'name' => 'Existing Volume',
        'author' => 'Someone',
        'isbn' => '9789711234560',
        'category_id' => $category->id,
        'copies' => 1,
        'is_active' => 1,
    ]);

    Http::fake();

    $this->actingAs(lookupAdmin())
        ->getJson('/admin/book/lookup?isbn=9789711234560')
        ->assertOk()
        ->assertJsonPath('exists', true)
        ->assertJsonPath('message', fn (string $message) => str_contains($message, 'already cataloged'));

    Http::assertNothingSent();
});

test('only administrators can use the lookup endpoint', function () {
    $student = User::factory()->student()->create();

    $this->getJson('/admin/book/lookup?isbn=9789711234560')->assertUnauthorized();
    $this->actingAs($student)->getJson('/admin/book/lookup?isbn=9789711234560')->assertForbidden();
});
