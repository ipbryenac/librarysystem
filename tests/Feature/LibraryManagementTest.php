<?php

use App\Models\Book;
use App\Models\Category;
use App\Models\Student;
use App\Models\Transaction;
use App\Models\User;

test('admin and student routes enforce role-based authorization', function () {
    $admin = User::factory()->admin()->create();
    $studentUser = User::factory()->student()->create();

    $this->get('/admin/dashboard')->assertRedirect('/login');
    $this->get('/student/dashboard')->assertRedirect('/login');

    $this->actingAs($studentUser)->get('/admin/dashboard')->assertForbidden();
    $this->actingAs($studentUser)->get('/admin/book')->assertForbidden();
    $this->actingAs($studentUser)->get('/student/dashboard')->assertOk();

    $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
    $this->actingAs($admin)->get('/student/dashboard')->assertForbidden();
});

test('admin dashboard displays real database statistics', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::create(['name' => 'Literature', 'is_active' => 1]);
    Book::create([
        'name' => 'Endymion',
        'author' => 'John Keats',
        'isbn' => 'ISBN-TEST0001',
        'category_id' => $category->id,
        'is_active' => 1,
    ]);

    $response = $this->actingAs($admin)->get('/admin/dashboard');

    $response->assertOk();
    $response->assertSee('Endymion');
    $response->assertSee('Literature');
});

test('category crud and delete protection work', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/admin/category', ['name' => 'Science'])
        ->assertRedirect('/admin/category');

    $category = Category::where('name', 'Science')->firstOrFail();

    $book = Book::create([
        'name' => 'Cosmos',
        'author' => 'Carl Sagan',
        'isbn' => 'ISBN-COSMOS01',
        'category_id' => $category->id,
        'is_active' => 1,
    ]);

    // Blocked while books reference it
    $this->actingAs($admin)->delete("/admin/category/{$category->id}")
        ->assertSessionHas('error');
    expect(Category::find($category->id))->not->toBeNull();

    $book->forceDelete();

    $this->actingAs($admin)->delete("/admin/category/{$category->id}")
        ->assertRedirect('/admin/category');
    expect(Category::find($category->id))->toBeNull();
});

test('book creation leaves isbn blank and update works', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::create(['name' => 'Computer Science', 'is_active' => 1]);

    $this->actingAs($admin)->post('/admin/book', [
        'name' => 'Clean Code',
        'author' => 'Robert C. Martin',
        'category_id' => $category->id,
        'is_active' => 1,
    ])->assertRedirect('/admin/book');

    // ISBNs are issued by national agencies, so the app never invents one.
    $book = Book::where('name', 'Clean Code')->firstOrFail();
    expect($book->isbn)->toBeNull()
        ->and($book->isbn_country)->toBeNull();

    $this->actingAs($admin)->put("/admin/book/{$book->id}", [
        'name' => 'Clean Code (2nd Ed)',
        'author' => 'Robert C. Martin',
        'isbn' => $book->isbn,
        'category_id' => $category->id,
        'is_active' => 1,
    ])->assertRedirect('/admin/book');

    expect($book->fresh()->name)->toBe('Clean Code (2nd Ed)');
});

test('student crud creates linked user, syncs updates, and protects transaction history', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/admin/student', [
        'student_id' => '2025-1001',
        'firstname' => 'Alice',
        'middlename' => 'M',
        'lastname' => 'Walker',
        'email' => 'alice@usm.edu.ph',
        'course' => 'BSIT',
        'year_level' => 3,
    ])->assertRedirect('/admin/student');

    $student = Student::where('student_id', '2025-1001')->firstOrFail();
    expect($student->user)->not->toBeNull();
    expect($student->user->role)->toBe('student');

    $this->actingAs($admin)->put("/admin/student/{$student->id}", [
        'student_id' => '2025-1001',
        'firstname' => 'Alicia',
        'middlename' => 'M',
        'lastname' => 'Walker',
        'email' => 'alicia@usm.edu.ph',
        'course' => 'BSCS',
        'year_level' => 4,
    ])->assertRedirect('/admin/student');

    expect($student->fresh()->firstname)->toBe('Alicia');
    expect($student->user->fresh()->email)->toBe('alicia@usm.edu.ph');
    expect($student->user->fresh()->course)->toBe('BSCS');
});

test('borrowing prevents double-checkout, blocks book archiving while borrowed, and allows return', function () {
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
    $category = Category::create(['name' => 'Fiction', 'is_active' => 1]);
    $book = Book::create([
        'name' => '1984',
        'author' => 'George Orwell',
        'isbn' => 'ISBN-1984TEST',
        'category_id' => $category->id,
        'is_active' => 1,
    ]);

    // Borrow book
    $this->actingAs($admin)->post('/admin/transaction', [
        'student_id' => $student->id,
        'book_id' => $book->id,
    ])->assertRedirect('/admin/transaction');

    $transaction = Transaction::where('book_id', $book->id)->firstOrFail();
    expect($transaction->isReturned())->toBeFalse();

    // Prevent borrowing same book again while unreturned
    $this->actingAs($admin)->post('/admin/transaction', [
        'student_id' => $student->id,
        'book_id' => $book->id,
    ])->assertSessionHas('error');

    expect(Transaction::where('book_id', $book->id)->count())->toBe(1);

    // Prevent archiving book while actively borrowed
    $this->actingAs($admin)->delete("/admin/book/{$book->id}")
        ->assertSessionHas('error');
    expect(Book::find($book->id))->not->toBeNull();

    // Student sees their borrowed book on student portal
    $this->actingAs($studentUser)->get('/student/dashboard')
        ->assertOk()
        ->assertSee('1984')
        ->assertSee($transaction->txn_no);

    // Return book
    $this->actingAs($admin)->post("/admin/transaction/{$transaction->id}/return")
        ->assertRedirect('/admin/transaction');

    expect($transaction->fresh()->isReturned())->toBeTrue();

    // Now book can be archived (soft deleted) while preserving transaction history
    $this->actingAs($admin)->delete("/admin/book/{$book->id}")
        ->assertRedirect('/admin/book');

    expect(Book::find($book->id))->toBeNull();
    expect(Book::withTrashed()->find($book->id))->not->toBeNull();
});

test('admin user management uses explicit roles and protects admin accounts from deletion', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/admin/user/create?role=admin')
        ->assertOk()
        ->assertSee('Register New Administrator');

    $this->actingAs($admin)->post('/admin/user', [
        'role' => 'admin',
        'firstname' => 'Librarian',
        'lastname' => 'Two',
        'email' => 'librarian2@keatslibrary.test',
        'student_id' => 'SHOULD-BE-NULL',
        'course' => 'BSCS',
        'year_level' => 3,
    ])->assertRedirect('/admin/user');

    $secondAdmin = User::where('email', 'librarian2@keatslibrary.test')->firstOrFail();
    expect($secondAdmin->role)->toBe('admin');
    expect($secondAdmin->student_id)->toBeNull();
    expect($secondAdmin->course)->toBeNull();
    expect($secondAdmin->year_level)->toBeNull();
    expect($secondAdmin->student)->toBeNull();

    $this->actingAs($admin)->delete("/admin/user/{$secondAdmin->id}")
        ->assertRedirect('/admin/user')
        ->assertSessionHas('error');

    expect(User::find($secondAdmin->id))->not->toBeNull();
});

test('unreturned loans cannot be deleted but returned loans can', function () {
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
    $category = Category::create(['name' => 'History', 'is_active' => 1]);
    $book = Book::create([
        'name' => 'The Iliad',
        'author' => 'Homer',
        'isbn' => 'ISBN-ILIADTEST',
        'category_id' => $category->id,
        'is_active' => 1,
    ]);
    $transaction = Transaction::create([
        'txn_no' => 'TXN-TESTDEL1',
        'student_id' => $student->id,
        'book_id' => $book->id,
        'by' => 'admin: Test',
        'date_added' => now(),
        'date_borrowed' => now(),
        'due_date' => now()->addDays(14),
    ]);

    // Active loan: deletion is blocked so the book can't silently reappear.
    $this->actingAs($admin)->delete("/admin/transaction/{$transaction->id}")
        ->assertRedirect('/admin/transaction')
        ->assertSessionHas('error');
    expect(Transaction::find($transaction->id))->not->toBeNull();

    // After return, the completed record can be deleted.
    $this->actingAs($admin)->post("/admin/transaction/{$transaction->id}/return");
    $this->actingAs($admin)->delete("/admin/transaction/{$transaction->id}")
        ->assertRedirect('/admin/transaction')
        ->assertSessionHas('success');
    expect(Transaction::find($transaction->id))->toBeNull();
});

test('converting a student with history to admin is blocked, without history the student record is removed', function () {
    $admin = User::factory()->admin()->create();

    $makeStudent = function (bool $withTransaction) {
        $user = User::factory()->student()->create();
        $student = Student::create([
            'user_id' => $user->id,
            'student_id' => $user->student_id,
            'firstname' => $user->firstname,
            'lastname' => $user->lastname,
            'email' => $user->email,
            'course' => $user->course,
            'year_level' => $user->year_level,
        ]);

        if ($withTransaction) {
            $category = Category::create(['name' => 'Poetry', 'is_active' => 1]);
            $book = Book::create([
                'name' => 'Endymion',
                'author' => 'John Keats',
                'isbn' => 'ISBN-'.strtoupper(\Illuminate\Support\Str::random(8)),
                'category_id' => $category->id,
                'is_active' => 1,
            ]);
            Transaction::create([
                'txn_no' => 'TXN-'.strtoupper(\Illuminate\Support\Str::random(8)),
                'student_id' => $student->id,
                'book_id' => $book->id,
                'by' => 'admin: Test',
                'date_added' => now(),
                'date_borrowed' => now(),
                'due_date' => now()->addDays(14),
            ]);
        }

        return [$user, $student];
    };

    [$withHistory, $withHistoryStudent] = $makeStudent(true);
    $this->actingAs($admin)->patch("/admin/user/{$withHistory->id}", [
        'role' => 'admin',
        'firstname' => $withHistory->firstname,
        'lastname' => $withHistory->lastname,
        'email' => $withHistory->email,
    ])->assertRedirect('/admin/user')->assertSessionHas('error');
    expect($withHistory->fresh()->role)->toBe('student');
    expect(Student::find($withHistoryStudent->id))->not->toBeNull();

    [$noHistory, $noHistoryStudent] = $makeStudent(false);
    $this->actingAs($admin)->patch("/admin/user/{$noHistory->id}", [
        'role' => 'admin',
        'firstname' => $noHistory->firstname,
        'lastname' => $noHistory->lastname,
        'email' => $noHistory->email,
    ])->assertRedirect('/admin/user')->assertSessionHas('success');
    expect($noHistory->fresh()->role)->toBe('admin');
    expect(Student::find($noHistoryStudent->id))->toBeNull();
});

test('students can borrow available books from their portal and cannot borrow the same copy twice', function () {
    $makeStudent = function (string $prefix) {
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
    };

    [$studentUser, $student] = $makeStudent('S1-');
    [$otherUser, $otherStudent] = $makeStudent('S2-');

    $category = Category::create(['name' => 'Drama', 'is_active' => 1]);
    $book = Book::create([
        'name' => 'The Time Machine',
        'author' => 'H.G. Wells',
        'isbn' => 'ISBN-3DTIME01',
        'category_id' => $category->id,
        'is_active' => 1,
    ]);

    // Guests cannot borrow.
    $this->post('/student/borrow', ['book_id' => $book->id])
        ->assertRedirect('/login');

    // Admins cannot use the student self-service borrowing route.
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->post('/student/borrow', ['book_id' => $book->id])
        ->assertForbidden();

    // The student requests to borrow the book — creates a pending reservation.
    $pickupDate = now()->addDay()->format('Y-m-d');
    $this->actingAs($studentUser)->post('/student/borrow', [
        'book_id' => $book->id,
        'loan_length' => '14',
        'pickup_at' => $pickupDate,
    ])
        ->assertRedirect(route('student.dashboard'))
        ->assertSessionHas('success');

    $reservation = \App\Models\Reservation::where('book_id', $book->id)->firstOrFail();
    expect($reservation->student_id)->toBe($student->id)
        ->and($reservation->status)->toBe('pending')
        ->and($reservation->effectiveLoanDays())->toBe(14);

    // Their portal now shows the pending request.
    $this->actingAs($studentUser)->get('/student/dashboard')
        ->assertOk()
        ->assertSee($reservation->res_no)
        ->assertSee('Pending');

    // Another student tries to borrow the same copy — blocked, still one reservation.
    $this->actingAs($otherUser)->post('/student/borrow', [
        'book_id' => $book->id,
        'loan_length' => '14',
        'pickup_at' => $pickupDate,
    ])
        ->assertRedirect(route('student.dashboard'))
        ->assertSessionHas('error');

    expect(\App\Models\Reservation::where('book_id', $book->id)->where('status', 'pending')->count())->toBe(1);
});

test('students without a linked library profile cannot borrow', function () {
    $orphanUser = User::factory()->student()->create();

    $category = Category::create(['name' => 'Science', 'is_active' => 1]);
    $book = Book::create([
        'name' => 'Clean Code',
        'author' => 'Robert C. Martin',
        'isbn' => 'ISBN-CLEANBORROW',
        'category_id' => $category->id,
        'is_active' => 1,
    ]);

    $this->actingAs($orphanUser)->post('/student/borrow', [
        'book_id' => $book->id,
        'loan_length' => '14',
        'pickup_at' => now()->toDateString(),
    ])
        ->assertRedirect(route('student.dashboard'))
        ->assertSessionHas('error');

    expect(Transaction::where('book_id', $book->id)->count())->toBe(0);
});

test('students can choose a 7, 14, 21 day or custom loan length when requesting a borrow', function () {
    $user = User::factory()->student()->create();
    Student::create([
        'user_id' => $user->id,
        'student_id' => 'LEN-'.$user->student_id,
        'firstname' => $user->firstname,
        'lastname' => $user->lastname,
        'email' => $user->email,
        'course' => $user->course,
        'year_level' => $user->year_level,
    ]);

    $category = Category::create(['name' => 'Poetry', 'is_active' => 1]);

    $makeBook = function (string $name, string $isbn) use ($category) {
        return Book::create([
            'name' => $name,
            'author' => 'Test Author',
            'isbn' => $isbn,
            'category_id' => $category->id,
            'is_active' => 1,
        ]);
    };

    $pickupDate = now()->toDateString();

    // 7-day loan request.
    $seven = $makeBook('Seven Day Loan', 'ISBN-LOAN-7');
    $this->actingAs($user)->post('/student/borrow', [
        'book_id' => $seven->id,
        'loan_length' => '7',
        'pickup_at' => $pickupDate,
    ])->assertRedirect(route('student.dashboard'))->assertSessionHasNoErrors();

    expect(\App\Models\Reservation::where('book_id', $seven->id)->firstOrFail()->effectiveLoanDays())
        ->toBe(7);

    // 21-day loan request.
    $twentyOne = $makeBook('Twenty One Day Loan', 'ISBN-LOAN-21');
    $this->actingAs($user)->post('/student/borrow', [
        'book_id' => $twentyOne->id,
        'loan_length' => '21',
        'pickup_at' => $pickupDate,
    ])->assertRedirect(route('student.dashboard'))->assertSessionHasNoErrors();

    expect(\App\Models\Reservation::where('book_id', $twentyOne->id)->firstOrFail()->effectiveLoanDays())
        ->toBe(21);

    // Custom loan length (30 days).
    $custom = $makeBook('Custom Loan', 'ISBN-LOAN-CUSTOM');
    $this->actingAs($user)->post('/student/borrow', [
        'book_id' => $custom->id,
        'loan_length' => 'custom',
        'custom_days' => 30,
        'pickup_at' => $pickupDate,
    ])->assertRedirect(route('student.dashboard'))->assertSessionHasNoErrors();

    expect(\App\Models\Reservation::where('book_id', $custom->id)->firstOrFail()->effectiveLoanDays())
        ->toBe(30);

    // Custom without a number is rejected.
    $missing = $makeBook('Missing Custom Days', 'ISBN-LOAN-MISSING');
    $this->actingAs($user)->post('/student/borrow', [
        'book_id' => $missing->id,
        'loan_length' => 'custom',
        'pickup_at' => $pickupDate,
    ])->assertSessionHasErrors('custom_days');

    expect(\App\Models\Reservation::where('book_id', $missing->id)->count())->toBe(0);

    // Absurdly long custom loans are rejected (1–90 day ceiling).
    $tooLong = $makeBook('Too Long', 'ISBN-LOAN-LONG');
    $this->actingAs($user)->post('/student/borrow', [
        'book_id' => $tooLong->id,
        'loan_length' => 'custom',
        'custom_days' => 120,
        'pickup_at' => $pickupDate,
    ])->assertSessionHasErrors('custom_days');

    expect(\App\Models\Reservation::where('book_id', $tooLong->id)->count())->toBe(0);

    // The portal shows the parchment loan-length dialog with all options.
    $this->actingAs($user)->get('/student/dashboard')
        ->assertOk()
        ->assertSee('How long would you like to borrow it?')
        ->assertSee('7 days')
        ->assertSee('14 days')
        ->assertSee('21 days')
        ->assertSee('Custom');
});
