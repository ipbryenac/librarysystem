<?php

use App\Models\Book;
use App\Models\Category;
use App\Models\Student;
use App\Models\Transaction;
use App\Models\User;

function makeBorrowedBook(string $title = 'The Great Gatsby'): Book
{
    $studentUser = User::factory()->student()->create();
    $student = Student::create([
        'user_id' => $studentUser->id,
        'student_id' => $studentUser->student_id,
        'firstname' => $studentUser->firstname,
        'lastname' => $studentUser->lastname,
        'email' => $studentUser->email,
        'course' => $studentUser->course,
        'year_level' => $studentUser->year_level,
    ]);

    $category = Category::create(['name' => 'Fiction']);
    $book = Book::create([
        'name' => $title,
        'author' => 'F. Scott Fitzgerald',
        'isbn' => 'ISBN-'.strtoupper(substr(md5($title), 0, 10)),
        'category_id' => $category->id,
        'is_active' => 1,
    ]);

    Transaction::create([
        'txn_no' => 'TXN-'.strtoupper(substr(md5($title), 0, 8)),
        'student_id' => $student->id,
        'book_id' => $book->id,
        'by' => 'admin: Tester',
        'date_borrowed' => now(),
        'due_date' => now()->addDays(14)->toDateString(),
    ]);

    return $book;
}

test('guests are redirected to login from the 3d catalog', function () {
    $this->get('/catalog-3d')->assertRedirect('/login');
});

test('students can view the 3d catalog with their collection data', function () {
    $studentUser = User::factory()->student()->create();

    $category = Category::create(['name' => 'Philosophy']);
    $book = Book::create([
        'name' => 'The Time Machine',
        'author' => 'H.G. Wells',
        'isbn' => 'ISBN-3DTIME01',
        'category_id' => $category->id,
        'is_active' => 1,
    ]);

    $response = $this->actingAs($studentUser)->get('/catalog-3d');

    $response->assertOk();
    $response->assertSee('The Time Machine');
    $response->assertSee('H.G. Wells');
    $response->assertSee('ISBN-3DTIME01');
    $response->assertSee('catalog-canvas');
});

test('borrowed books are flagged unavailable in the 3d catalog', function () {
    $studentUser = User::factory()->student()->create();

    makeBorrowedBook('The Great Gatsby');

    $response = $this->actingAs($studentUser)->get('/catalog-3d');

    $response->assertOk();
    $response->assertSee('"available":false', false); // false = needle is raw HTML (unescaped JSON)
    $response->assertSee('On loan');
});

test('inactive books are excluded from the 3d catalog', function () {
    $studentUser = User::factory()->student()->create();

    $category = Category::create(['name' => 'Poetry']);
    Book::create([
        'name' => 'To a Nightingale',
        'author' => 'John Keats',
        'isbn' => 'ISBN-3DARCH01',
        'category_id' => $category->id,
        'is_active' => 0,
    ]);

    $response = $this->actingAs($studentUser)->get('/catalog-3d');

    $response->assertOk();
    $response->assertDontSee('To a Nightingale');
});

test('admins can also access the 3d catalog', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->get('/catalog-3d');
    $response->assertOk();
});

test('welcome page shows live collection stats and 3d cta', function () {
    $category = Category::create(['name' => 'Drama']);
    Book::create([
        'name' => 'Endymion',
        'author' => 'John Keats',
        'isbn' => 'ISBN-3DHOME01',
        'category_id' => $category->id,
        'is_active' => 1,
    ]);

    // Public page renders the stat chips (3D canvas requires built assets).
    $guest = $this->get('/');
    $guest->assertOk();
    $guest->assertSee('books in the collection');
    $guest->assertSee('categories');

    // Authenticated visitors get the 3D catalog CTA.
    $studentUser = User::factory()->student()->create();
    $authed = $this->actingAs($studentUser)->get('/');
    $authed->assertOk();
    $authed->assertSee('Explore the Collection in 3D');
});

test('the 3d catalog fallback list clears the fixed header and keeps its note inline', function () {
    $studentUser = User::factory()->student()->create();

    $html = $this->actingAs($studentUser)->get('/catalog-3d')->getContent();

    // The fallback list must start below the fixed header + search bar and the
    // WebGL note must live in the flow, not float over the heading and table.
    $listPosition = strpos($html, 'id="fallback-list"');
    $notePosition = strpos($html, 'id="webgl-note"');

    expect($listPosition)->not->toBeFalse()
        ->and($notePosition)->not->toBeFalse()
        ->and($notePosition)->toBeGreaterThan($listPosition)
        ->and($html)->toContain('pb-24 pt-32')
        ->and($html)->toContain('id="catalog-search-wrap"')
        ->and($html)->toContain('id="catalog-hints"')
        ->and($html)->toContain('id="shelf-controls"');
});

test('student dashboard and admin sidebar link to the 3d catalog', function () {
    $admin = User::factory()->admin()->create();
    $studentUser = User::factory()->student()->create();

    $this->actingAs($studentUser)->get('/student/dashboard')
        ->assertOk()
        ->assertSee('/catalog-3d');

    $this->actingAs($admin)->get('/admin/dashboard')
        ->assertOk()
        ->assertSee('/catalog-3d')
        ->assertSee('3D Catalog');
});
