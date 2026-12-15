<?php

use App\Models\Book;
use App\Models\Category;
use App\Models\Student;
use App\Models\User;
use App\Support\EbookLibrary;
use App\Support\Isbn;

function makeEbookBook(?string $slug = 'dracula', array $overrides = []): Book
{
    $category = Category::create(['name' => 'Classic Literature']);

    return Book::create(array_merge([
        'name' => 'Dracula',
        'author' => 'Bram Stoker',
        'isbn' => 'ISBN-'.strtoupper(substr(md5($slug ?? 'none'), 0, 10)),
        'category_id' => $category->id,
        'copies' => 1,
        'is_active' => 1,
        'ebook_slug' => $slug,
    ], $overrides));
}

beforeEach(function () {
    EbookLibrary::flush();
});

test('guests are redirected to login from the reading room', function () {
    $book = makeEbookBook();

    $this->get("/read/{$book->id}")->assertRedirect('/login');
});

test('the reading room renders the installed pack for a book', function () {
    $student = User::factory()->student()->create();
    $book = makeEbookBook();

    $this->actingAs($student)->get("/read/{$book->id}")
        ->assertOk()
        ->assertSee('Dracula')
        ->assertSee('Bram Stoker')
        ->assertSee('reader-data', false)
        ->assertSee(asset('ebooks/dracula/manifest.json'), false)
        ->assertSee('Text: public domain')
        ->assertSee("Public domain (author's life + 50 years, RA 8293)")
        ->assertSee('Project Gutenberg #345')
        ->assertSee('https://www.gutenberg.org/ebooks/345', false);
});

test('books without an installed ebook return not found', function () {
    $student = User::factory()->student()->create();

    $this->actingAs($student)->get('/read/'.makeEbookBook(null)->id)->assertNotFound();
    $this->actingAs($student)->get('/read/'.makeEbookBook('not-a-real-pack')->id)->assertNotFound();
});

test('the catalog exposes read-online links for books with ebooks only', function () {
    $student = User::factory()->student()->create();
    $withEbook = makeEbookBook();
    $withoutEbook = makeEbookBook(null);

    $response = $this->actingAs($student)->get('/catalog-3d')->assertOk();

    expect($withEbook->hasEbook())->toBeTrue()
        ->and($withoutEbook->hasEbook())->toBeFalse();

    $response->assertSee(route('reader.show', $withEbook), false);
});

test('an admin can attach and detach an online edition', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::create(['name' => 'Classic Literature']);
    $book = Book::create([
        'name' => 'Candide',
        'author' => 'Voltaire',
        'isbn' => 'ISBN-CANDIDETEST',
        'category_id' => $category->id,
        'is_active' => 1,
    ]);

    $this->actingAs($admin)->get("/admin/book/{$book->id}/edit")
        ->assertOk()
        ->assertSee('Online reader')
        ->assertSee('Candide — Voltaire');

    $payload = [
        'name' => $book->name,
        'author' => $book->author,
        'isbn' => $book->isbn,
        'category_id' => $category->id,
        'copies' => 1,
        'is_active' => 1,
    ];

    $this->actingAs($admin)->put("/admin/book/{$book->id}", $payload + ['ebook_slug' => 'candide'])
        ->assertRedirect();

    expect($book->fresh()->ebook_slug)->toBe('candide');

    $this->actingAs($admin)->put("/admin/book/{$book->id}", $payload + ['ebook_slug' => ''])
        ->assertRedirect();

    expect($book->fresh()->ebook_slug)->toBeNull();
});

test('an admin cannot attach a pack that is not installed', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::create(['name' => 'Classic Literature']);
    $book = Book::create([
        'name' => 'Clean Code',
        'author' => 'Robert C. Martin',
        'isbn' => 'ISBN-CLEANCODETEST',
        'category_id' => $category->id,
        'is_active' => 1,
    ]);

    $this->actingAs($admin)->put("/admin/book/{$book->id}", [
        'name' => $book->name,
        'author' => $book->author,
        'isbn' => $book->isbn,
        'category_id' => $category->id,
        'copies' => 1,
        'is_active' => 1,
        'ebook_slug' => 'clean-code',
    ])->assertSessionHasErrors('ebook_slug');

    expect($book->fresh()->ebook_slug)->toBeNull();
});

test('every installed pack has a readable manifest and chapter files', function () {
    $packs = EbookLibrary::packs();

    expect($packs)->toHaveCount(9)
        ->and(array_keys($packs))->toContain('dracula', 'pride-and-prejudice', 'the-eve-of-st-agnes');

    foreach ($packs as $slug => $manifest) {
        expect($manifest['title'])->not->toBeEmpty()
            ->and($manifest['chapters'])->not->toBeEmpty()
            ->and($manifest['license'])->toBe("Public domain (author's life + 50 years, RA 8293)")
            ->and($manifest['source'])->not->toBeEmpty()
            ->and($manifest['source_url'])->toStartWith('https://www.gutenberg.org/ebooks/');

        foreach ($manifest['chapters'] as $chapter) {
            expect(is_file(EbookLibrary::root()."/{$slug}/{$chapter['file']}"))->toBeTrue();
        }
    }
});

test('the seeded demo collection links its public domain titles to ebooks', function () {
    $this->seed();

    $linked = Book::whereNotNull('ebook_slug')->pluck('ebook_slug');

    expect($linked)->toHaveCount(9)
        ->and($linked->every(fn (string $slug) => EbookLibrary::exists($slug)))->toBeTrue()
        ->and(Book::whereIn('name', ['Clean Code', 'Design Patterns', 'Introduction to Algorithms'])
            ->whereNotNull('ebook_slug')->exists())->toBeFalse();
});

test('the seeded demo records carry real bibliographic data', function () {
    $this->seed();

    expect(Book::where('isbn', 'like', 'ISBN-%')->exists())->toBeFalse();

    foreach (Book::all() as $book) {
        expect(Isbn::isValid($book->isbn))->toBeTrue()
            ->and($book->publisher)->not->toBeEmpty()
            ->and($book->published_year)->toBeInt()
            ->and($book->language)->not->toBeEmpty();
    }

    $dracula = Book::where('name', 'Dracula')->firstOrFail();

    expect($dracula->isbn)->toBe('9781529954319')
        ->and($dracula->publisher)->toBe('Penguin Random House')
        ->and($dracula->published_year)->toBe(2025)
        ->and($dracula->pages)->toBe(432);
});

test('seeding again never grows a second record for the same title', function () {
    $this->seed();
    $this->seed();

    $duplicateTitles = Book::query()
        ->selectRaw('LOWER(TRIM(name)) as title')
        ->groupBy('title')
        ->havingRaw('COUNT(*) > 1')
        ->count();

    expect($duplicateTitles)->toBe(0)
        ->and(Book::whereNotNull('ebook_slug')->count())->toBe(9);
});

test('the admin book list marks titles that have an online edition', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::create(['name' => 'Classic Literature']);

    makeEbookBook();
    Book::create([
        'name' => 'Clean Code',
        'author' => 'Robert C. Martin',
        'isbn' => 'ISBN-CLEANCODETEST',
        'category_id' => $category->id,
        'copies' => 1,
        'is_active' => 1,
    ]);

    $response = $this->actingAs($admin)->get('/admin/book')->assertOk();

    expect(substr_count($response->getContent(), 'An online reader is available for this title'))->toBe(1);
});

test('students see a read online link on the dashboard only for titles with ebooks', function () {
    $user = User::factory()->student()->create();
    Student::create([
        'user_id' => $user->id,
        'student_id' => $user->student_id,
        'firstname' => $user->firstname,
        'lastname' => $user->lastname,
        'email' => $user->email,
        'course' => $user->course,
        'year_level' => $user->year_level,
    ]);

    $withEbook = makeEbookBook();
    $withoutEbook = makeEbookBook(null);

    $this->actingAs($user->fresh())->get('/student/dashboard')
        ->assertOk()
        ->assertSee(route('reader.show', $withEbook), false)
        ->assertDontSee(route('reader.show', $withoutEbook), false);
});
