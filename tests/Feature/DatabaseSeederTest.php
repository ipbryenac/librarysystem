<?php

use App\Models\Book;
use App\Models\Category;
use App\Models\Student;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('seeds the exact demo library dataset', function () {
    $this->seed();

    expect(User::count())->toBe(3)
        ->and(Student::count())->toBe(2)
        ->and(Book::count())->toBe(12)
        ->and(Category::count())->toBe(5)
        ->and(Transaction::count())->toBe(4);

    expect(User::where('email', 'admin@keatslibrary.test')->where('role', 'admin')->exists())->toBeTrue()
        ->and(User::where('email', 'esparterofretchelyn@gmail.com')->exists())->toBeTrue()
        ->and(User::where('email', 'dandinprince@gmail.com')->exists())->toBeTrue();

    expect(Student::where('student_id', '24-57197')->where('verification_status', 'verified')->exists())->toBeTrue()
        ->and(Student::where('student_id', '24-94677')->where('verification_status', 'verified')->exists())->toBeTrue();

    expect(Book::where('name', 'vbnbm')->exists())->toBeFalse()
        ->and(Category::where('name', 'niga')->exists())->toBeFalse()
        ->and(User::where('email', 'niga@mail.com')->exists())->toBeFalse()
        ->and(Transaction::where('txn_no', 'TXN-CVDQPW9Z')->exists())->toBeFalse();
});

it('keeps the exact transaction dates and never overwrites passwords on reseed', function () {
    $this->seed();

    $admin = User::where('email', 'admin@keatslibrary.test')->firstOrFail();
    $originalPassword = $admin->password;

    $loan = Transaction::where('txn_no', 'TXN-FD6VEHIS')->firstOrFail();
    expect($loan->due_date->toDateString())->toBe('2026-12-27')
        ->and($loan->date_borrowed->toDateTimeString())->toBe('2026-12-13 04:08:14')
        ->and($loan->by)->toBe('student: Fretchelyn Espartero');

    $this->seed();

    expect(User::count())->toBe(3)
        ->and(Transaction::count())->toBe(4)
        ->and($admin->fresh()->password)->toBe($originalPassword);
});
