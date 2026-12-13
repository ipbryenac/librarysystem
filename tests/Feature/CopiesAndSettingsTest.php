<?php

use App\Models\Book;
use App\Models\Category;
use App\Models\Student;
use App\Models\Transaction;
use App\Models\User;

function copiesStudent(string $prefix): array
{
    $user = User::factory()->student()->create();
    $student = Student::create([
        'user_id' => $user->id,
        'student_id' => $prefix.$user->student_id,
        'firstname' => $user->firstname,
        'lastname' => $user->lastname,
        'email' => $user->email,
        'course' => $user->course,
        'year_level' => $user->year_level,
    ]);

    return [$user, $student];
}

function copiesBook(string $name, string $isbn, int $copies = 1): Book
{
    $category = Category::firstOrCreate(['name' => 'Fiction'], ['is_active' => 1]);

    return Book::create([
        'name' => $name,
        'author' => 'Test Author',
        'isbn' => $isbn,
        'category_id' => $category->id,
        'copies' => $copies,
        'is_active' => 1,
    ]);
}

function copiesLoan(Book $book, Student $student): Transaction
{
    return Transaction::create([
        'txn_no' => 'TXN-'.strtoupper(substr(uniqid(), -8)),
        'student_id' => $student->id,
        'book_id' => $book->id,
        'by' => 'admin: Tester',
        'date_added' => now(),
        'date_borrowed' => now(),
        'due_date' => now()->addDays(14)->toDateString(),
    ]);
}

test('multiple physical copies are tracked as books leave the shelf', function () {
    [, $first] = copiesStudent('C1-');
    [, $second] = copiesStudent('C2-');
    [, $third] = copiesStudent('C3-');

    $book = copiesBook('Introduction to Algorithms', 'ISBN-COPY-ALGO', 3);

    expect($book->copies)->toBe(3)
        ->and($book->availableCopies())->toBe(3)
        ->and($book->isBorrowed())->toBeFalse();

    copiesLoan($book, $first);
    copiesLoan($book, $second);

    $book->refresh();
    expect($book->availableCopies())->toBe(1)
        ->and($book->isBorrowed())->toBeFalse();

    copiesLoan($book, $third);

    $book->refresh();
    expect($book->availableCopies())->toBe(0)
        ->and($book->isBorrowed())->toBeTrue();
});

test('students can borrow every copy of a title, and only then is it unavailable', function () {
    [$readerA] = copiesStudent('R1-');
    [$readerB, $studentB] = copiesStudent('R2-');

    $book = copiesBook('The Left Hand of Darkness', 'ISBN-COPY-TLHOD', 2);
    $pickupDate = now()->toDateString();

    $this->actingAs($readerA)->post('/student/borrow', [
        'book_id' => $book->id,
        'loan_length' => '14',
        'pickup_at' => $pickupDate,
    ])
        ->assertRedirect(route('student.dashboard'))
        ->assertSessionHas('success');

    // One copy is still on the shelf; the student view says so honestly.
    $this->actingAs($readerA)->get('/student/dashboard')
        ->assertOk()
        ->assertSee('Your request pending');

    $this->actingAs($readerB)->post('/student/borrow', [
        'book_id' => $book->id,
        'loan_length' => '14',
        'pickup_at' => $pickupDate,
    ])
        ->assertRedirect(route('student.dashboard'))
        ->assertSessionHas('success');

    expect(\App\Models\Reservation::where('book_id', $book->id)->where('status', 'pending')->count())->toBe(2);

    // A third reader is now turned away.
    [$readerC] = copiesStudent('R3-');
    $this->actingAs($readerC)->post('/student/borrow', [
        'book_id' => $book->id,
        'loan_length' => '14',
        'pickup_at' => $pickupDate,
    ])
        ->assertRedirect(route('student.dashboard'))
        ->assertSessionHas('error');

    expect(\App\Models\Reservation::where('book_id', $book->id)->count())->toBe(2);
});

test('admin book forms store the number of copies and the 3d catalog exposes shelf counts', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::create(['name' => 'Computer Science', 'is_active' => 1]);

    $this->actingAs($admin)->post('/admin/book', [
        'name' => 'Designing Data-Intensive Applications',
        'author' => 'Martin Kleppmann',
        'category_id' => $category->id,
        'copies' => 4,
        'is_active' => 1,
    ])->assertRedirect('/admin/book');

    $book = Book::where('name', 'Designing Data-Intensive Applications')->firstOrFail();
    expect($book->copies)->toBe(4);

    $this->actingAs($admin)->get('/admin/book')
        ->assertOk()
        ->assertSeeText('of 4');

    $this->actingAs($admin)->get('/catalog-3d')
        ->assertOk()
        ->assertSee('"copies":4', false)
        ->assertSee('"availableCopies":4', false)
        ->assertSee('"available":true', false);

    // Two of the four copies leave the building.
    [, $studentA] = copiesStudent('D1-');
    [, $studentB] = copiesStudent('D2-');
    copiesLoan($book, $studentA);
    copiesLoan($book, $studentB);

    $this->actingAs($admin)->get('/catalog-3d')
        ->assertOk()
        ->assertSee('"availableCopies":2', false)
        ->assertSee('"available":true', false);
});

test('admins can add a book or a category from the 3d catalog and land back on the shelves', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::create(['name' => 'History', 'is_active' => 1]);

    $this->actingAs($admin)->get('/catalog-3d')
        ->assertOk()
        ->assertSee('Add Book')
        ->assertSee('Add Category')
        ->assertSee('return_to=catalog3d');

    $this->actingAs($admin)->post('/admin/category', [
        'name' => 'Travel',
        'return_to' => 'catalog3d',
    ])->assertRedirect('/catalog-3d')
        ->assertSessionHas('success', 'Category Added Successfully');

    $this->actingAs($admin)->post('/admin/book', [
        'name' => 'The Innocents Abroad',
        'author' => 'Mark Twain',
        'category_id' => $category->id,
        'copies' => 2,
        'is_active' => 1,
        'return_to' => 'catalog3d',
    ])->assertRedirect('/catalog-3d')
        ->assertSessionHas('success', 'Book Added Successfully');

    // The redirect target (and the shelf payload) already contains the book.
    $this->actingAs($admin)->get('/catalog-3d')
        ->assertOk()
        ->assertSee('The Innocents Abroad');
});

test('the catalogue can be flipped between cards and the 3d shelves without losing a search', function () {
    $studentUser = User::factory()->student()->create();
    $category = Category::create(['name' => 'Poetry', 'is_active' => 1]);
    Book::create([
        'name' => 'Endymion',
        'author' => 'John Keats',
        'isbn' => 'ISBN-FLIP-ENDY',
        'category_id' => $category->id,
        'is_active' => 1,
    ]);

    $this->actingAs($studentUser)->get('/student/dashboard?search=Endymion')
        ->assertOk()
        ->assertSee('Card view')
        ->assertSee('3D shelves')
        ->assertSee('q=Endymion');

    $this->actingAs($studentUser)->get('/catalog-3d?q=Endymion')
        ->assertOk()
        ->assertSee('Flip to cards')
        ->assertSee('?search=Endymion');
});

test('appearance settings are available in both the reader and admin panels', function () {
    $studentUser = User::factory()->student()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($studentUser)->get('/settings')
        ->assertOk()
        ->assertSee('Your Reading Room')
        ->assertSee('Paper grain')
        ->assertSee("Keats' Library");

    $this->actingAs($admin)->get('/settings')
        ->assertOk()
        ->assertSee('Your Reading Room')
        ->assertSee('Still pages')
        ->assertSee('Settings');

    $this->actingAs($admin)->get('/admin/dashboard')
        ->assertOk()
        ->assertSee(route('settings.edit'));
});
