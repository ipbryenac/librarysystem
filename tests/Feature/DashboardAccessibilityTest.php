<?php

use App\Models\Book;
use App\Models\Category;
use App\Models\Student;
use App\Models\Transaction;
use App\Models\User;

test('the welcome page puts the login form on the left with a register button and drops the generic landing copy', function () {
    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('Sign in to the reading room')
        ->assertSee('action="'.route('login').'"', false)
        ->assertSee('href="'.route('register').'"', false)
        ->assertSee('New student?')
        ->assertSee('Open Shelves for Every Reader')
        ->assertSee('Search by title, author, or subject to find a copy on the shelf.')
        ->assertSee('books in the collection')
        ->assertDontSee('Welcome to Keats&#039; Library', false)
        ->assertDontSee('Borrow a book in seconds')
        ->assertDontSee('everyone belongs here');

    $html = $response->getContent();
    $loginPosition = strpos($html, 'Sign in to the reading room');
    $descriptionPosition = strpos($html, 'Open Shelves for Every Reader');

    expect($loginPosition)->not->toBeFalse()
        ->and($descriptionPosition)->not->toBeFalse()
        ->and($loginPosition)->toBeLessThan($descriptionPosition);
});

test('the admin dashboard keeps full labels visible and exposes chart values, table regions, and return confirms', function () {
    $admin = User::factory()->admin()->create();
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
    $category = Category::create(['name' => 'Poetry', 'is_active' => 1]);
    $book = Book::create([
        'name' => 'Endymion',
        'author' => 'John Keats',
        'isbn' => 'ISBN-ADMIN-DASH-1',
        'category_id' => $category->id,
        'is_active' => 1,
    ]);
    Transaction::create([
        'txn_no' => 'TXN-ADMIN-DASH-1',
        'student_id' => $student->id,
        'book_id' => $book->id,
        'by' => 'admin: Test',
        'date_added' => now(),
        'date_borrowed' => now(),
        'due_date' => now()->subDay(),
    ]);

    $response = $this->actingAs($admin)->get('/admin/dashboard');

    $response->assertOk()
        ->assertSee('Monthly Circulation')
        ->assertSee('Borrowed and returned books over the last 6 months')
        ->assertSee('scope="col"', false)
        ->assertSee('scope="row"', false)
        ->assertSee('role="region" aria-label="Recent loans table"', false)
        ->assertSee('data-confirm="Mark this book as returned?"', false)
        ->assertDontSee('mt-1 truncate text-xs')
        ->assertDontSee('truncate text-walnut-700')
        ->assertDontSee('truncate text-sm font-medium');
});

test('the student dashboard names the catalog search, uses an h1, and puts the catalog before borrowing history', function () {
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
    $category = Category::create(['name' => 'Romanticism', 'is_active' => 1]);
    $book = Book::create([
        'name' => 'Lamia',
        'author' => 'John Keats',
        'isbn' => 'ISBN-STUDENT-DASH-1',
        'category_id' => $category->id,
        'is_active' => 1,
    ]);
    Transaction::create([
        'txn_no' => 'TXN-STUDENT-DASH-1',
        'student_id' => $student->id,
        'book_id' => $book->id,
        'by' => 'admin: Test',
        'date_added' => now(),
        'date_borrowed' => now(),
        'due_date' => now()->addDays(14),
    ]);

    $response = $this->actingAs($studentUser)->get('/student/dashboard');

    $response->assertOk()
        ->assertSee('<h1', false)
        ->assertSee('Signed in as', false)
        ->assertDontSee('Welcome back')
        ->assertSee('<label for="catalog-search" class="sr-only">Search the catalog</label>', false)
        ->assertSee('id="catalog-search"', false)
        ->assertSee('role="region" aria-label="Borrowing history table"', false)
        ->assertSee('data-table table-stack', false)
        ->assertSee('data-label="Status"', false)
        ->assertSee('grid grid-cols-2 gap-3 sm:gap-4 sm:grid-cols-4', false);

    $html = $response->getContent();
    $catalogPosition = strpos($html, '<!-- Library Catalog -->');
    $historyPosition = strpos($html, '<!-- Borrow History -->');

    expect($catalogPosition)->not->toBeFalse()
        ->and($historyPosition)->not->toBeFalse()
        ->and($catalogPosition)->toBeLessThan($historyPosition);
});

test('the register scanner dialog wires focus trapping and the login sheet links to registration', function () {
    $register = $this->get('/register');

    $register->assertOk()
        ->assertSee('x-ref="scannerPanel"', false)
        ->assertSee('<dialog', false)
        ->assertSee('closedby="any"', false)
        ->assertSee('flex-col-reverse', false);

    $this->get('/login')
        ->assertOk()
        ->assertSee('Sign in to your account')
        ->assertSee('New student?')
        ->assertSee('href="'.route('register').'"', false);
});
