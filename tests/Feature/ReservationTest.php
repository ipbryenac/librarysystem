<?php

use App\Models\Book;
use App\Models\Category;
use App\Models\Reservation;
use App\Models\Student;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\ReservationCancelled;
use App\Notifications\ReservationFulfilled;
use App\Notifications\ReservationRequested;
use App\Services\QrCodeService;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

function resvStudent(string $prefix, array $studentAttrs = []): array
{
    $user = User::factory()->student()->create();
    $student = Student::create(array_merge([
        'user_id' => $user->id,
        'student_id' => $prefix.$user->student_id,
        'firstname' => 'Resv',
        'lastname' => $prefix,
        'email' => $user->email,
        'course' => 'BSIT',
        'year_level' => 2,
    ], $studentAttrs));

    return [$user, $student];
}

function resvBook(string $title, string $isbn, int $copies = 1): Book
{
    $category = Category::firstOrCreate(['name' => 'Reservation Fiction'], ['is_active' => 1]);

    return Book::create([
        'name' => $title,
        'author' => 'Test Author',
        'isbn' => $isbn,
        'category_id' => $category->id,
        'copies' => $copies,
        'is_active' => 1,
    ]);
}

function resvRequest($test, User $user, Book $book, string $loanLength = '14', ?int $customDays = null, ?string $pickupAt = null)
{
    $payload = [
        'book_id' => $book->id,
        'loan_length' => $loanLength,
        'pickup_at' => $pickupAt ?? now()->toDateString(),
    ];
    if ($customDays !== null) {
        $payload['custom_days'] = $customDays;
    }

    return $test->actingAs($user)->post('/student/reservation', $payload);
}

test('student request creates a pending reservation, holds a copy, and shows a claim slip', function () {
    [$user, $student] = resvStudent('A1-');
    $book = resvBook('Reserved One', 'ISBN-RESV-1', 2);

    resvRequest($this, $user, $book)->assertRedirect(route('student.dashboard'))->assertSessionHas('success');

    $reservation = Reservation::where('book_id', $book->id)->firstOrFail();
    expect($reservation->student_id)->toBe($student->id)
        ->and($reservation->status)->toBe('pending')
        ->and($reservation->res_no)->toStartWith('RSV-')
        ->and($reservation->qr_token)->not->toBeEmpty()
        ->and(Transaction::where('book_id', $book->id)->count())->toBe(0)
        ->and($book->fresh()->availableForReservation())->toBe(1);

    // The student can view the claim slip with the QR code.
    $this->actingAs($user)->get(route('student.reservation.slip', $reservation->id))
        ->assertOk()
        ->assertSee($reservation->res_no)
        ->assertSee('Reserved One')
        ->assertSee('<svg', false);
});

test('duplicate pending request and more than three open requests are rejected', function () {
    [$user] = resvStudent('A2-');
    $first = resvBook('Dup Book', 'ISBN-RESV-DUP');

    resvRequest($this, $user, $first)->assertSessionHas('success');

    // Same title again while pending.
    resvRequest($this, $user, $first)
        ->assertRedirect(route('student.dashboard'))
        ->assertSessionHas('error');

    expect(Reservation::where('student_id', $user->student->id)->where('status', 'pending')->count())->toBe(1);

    // Fill up to the 3-request ceiling, then a fourth is refused.
    resvRequest($this, $user, resvBook('Second Book', 'ISBN-RESV-2'))->assertSessionHas('success');
    resvRequest($this, $user, resvBook('Third Book', 'ISBN-RESV-3'))->assertSessionHas('success');

    resvRequest($this, $user, resvBook('Fourth Book', 'ISBN-RESV-4'))
        ->assertRedirect(route('student.dashboard'))
        ->assertSessionHas('error');
});

test('unverified students and past pickup dates cannot request a borrow', function () {
    [$pendingUser] = resvStudent('A3-', ['verification_status' => 'pending']);
    $book = resvBook('Pending Book', 'ISBN-RESV-PENDING');

    resvRequest($this, $pendingUser, $book)
        ->assertRedirect(route('student.dashboard'))
        ->assertSessionHas('error');

    expect(Reservation::where('book_id', $book->id)->count())->toBe(0);

    [$verifiedUser] = resvStudent('A4-');
    resvRequest($this, $verifiedUser, $book, '14', null, now()->subDay()->toDateString())
        ->assertSessionHasErrors('pickup_at');

    expect(Reservation::where('book_id', $book->id)->count())->toBe(0);
});

test('librarian verification fulfills the request and creates the loan exactly once', function () {
    [$user, $student] = resvStudent('A5-');
    [$otherUser] = resvStudent('A6-');
    $book = resvBook('Checkout Flow', 'ISBN-RESV-FLOW');

    resvRequest($this, $user, $book, '7')->assertSessionHas('success');
    $reservation = Reservation::where('book_id', $book->id)->firstOrFail();

    $admin = User::factory()->admin()->create();
    $dueDate = now()->addDays(7)->toDateString();

    // Students cannot use the librarian verification page.
    $this->actingAs($user)->get(route('reservation.verify', $reservation->qr_token))->assertForbidden();

    // Librarian lands on the claim details from the QR scan.
    $this->actingAs($admin)->get(route('reservation.verify', $reservation->qr_token))
        ->assertOk()
        ->assertSee($reservation->res_no)
        ->assertSee('Checkout Flow')
        ->assertSee($student->student_id);

    // Confirming creates the transaction starting today.
    $this->actingAs($admin)->post(route('reservation.fulfill', $reservation->qr_token), [
        'due_date' => $dueDate,
    ])->assertRedirect(route('reservation.receipt', $reservation->id));

    $reservation->refresh();
    $transaction = Transaction::where('book_id', $book->id)->firstOrFail();

    expect($reservation->status)->toBe('completed')
        ->and($reservation->completed_transaction_id)->toBe($transaction->id)
        ->and($transaction->student_id)->toBe($student->id)
        ->and($transaction->due_date->toDateString())->toBe($dueDate)
        ->and($transaction->date_borrowed->toDateString())->toBe(now()->toDateString());

    // The receipt shows the loan details for the librarian...
    $this->actingAs($admin)->get(route('reservation.receipt', $reservation->id))
        ->assertOk()
        ->assertSee($transaction->txn_no)
        ->assertSee('Checkout Receipt');

    // ...and for the student who owns the reservation.
    $this->actingAs($user)->get(route('student.reservation.receipt', $reservation->id))
        ->assertOk()
        ->assertSee($transaction->txn_no);

    $this->actingAs($otherUser)->get(route('student.reservation.receipt', $reservation->id))->assertForbidden();

    // Scanning/verifying again cannot create a second loan.
    $this->actingAs($admin)->get(route('reservation.verify', $reservation->qr_token))
        ->assertRedirect(route('reservation.receipt', $reservation->id));

    $this->actingAs($admin)->post(route('reservation.fulfill', $reservation->qr_token), [
        'due_date' => $dueDate,
    ])->assertSessionHas('error');

    expect(Transaction::where('book_id', $book->id)->count())->toBe(1);
});

test('cancelling a request releases the held copy for another student', function () {
    [$user] = resvStudent('A7-');
    [$otherUser] = resvStudent('A8-');
    $book = resvBook('Cancel Me', 'ISBN-RESV-CANCEL');

    resvRequest($this, $user, $book)->assertSessionHas('success');
    $reservation = Reservation::where('book_id', $book->id)->firstOrFail();
    expect($book->fresh()->availableForReservation())->toBe(0);

    $this->actingAs($user)->delete(route('student.reservation.cancel', $reservation->id))
        ->assertRedirect(route('student.dashboard'))
        ->assertSessionHas('success');

    expect($reservation->fresh()->status)->toBe('cancelled')
        ->and($book->fresh()->availableForReservation())->toBe(1);

    resvRequest($this, $otherUser, $book)->assertSessionHas('success');
    expect(Reservation::where('book_id', $book->id)->where('status', 'pending')->count())->toBe(1);
});

test('expired holds release their copy and cannot be fulfilled', function () {
    [$user, $student] = resvStudent('A9-');
    $book = resvBook('Expired Hold', 'ISBN-RESV-EXP');

    $reservation = Reservation::create([
        'res_no' => 'RSV-'.strtoupper(Str::random(8)),
        'student_id' => $student->id,
        'book_id' => $book->id,
        'loan_length' => 14,
        'custom_days' => null,
        'pickup_at' => now()->subDays(4),
        'qr_token' => Str::random(64),
        'status' => 'pending',
        'expires_at' => now()->subDay(),
    ]);

    // Expired holds no longer block availability, even before the lazy sweep.
    expect($book->fresh()->availableForReservation())->toBe(1);

    $admin = User::factory()->admin()->create();

    // The admin listing sweeps stale holds to expired.
    $this->actingAs($admin)->get(route('reservation.index'))->assertOk();
    expect($reservation->fresh()->status)->toBe('expired');

    $this->actingAs($admin)->get(route('reservation.index', ['status' => 'expired']))
        ->assertOk()
        ->assertSee($reservation->res_no);

    // And fulfillment is refused.
    $this->actingAs($admin)->post(route('reservation.fulfill', $reservation->qr_token), [
        'due_date' => now()->addDays(14)->toDateString(),
    ])->assertSessionHas('error');

    expect(Transaction::where('book_id', $book->id)->count())->toBe(0);
});

test('qr codes render as inline svg for the claim slip', function () {
    $svg = QrCodeService::svg('https://example.test/admin/reservation/verify/abc123');

    expect($svg)->toContain('<svg')
        ->and($svg)->toContain('</svg>');
});

test('a book held only by a pending request shows as reserved, not on loan, in the 3d catalog', function () {
    [$user] = resvStudent('B1-');
    $book = resvBook('Reserved Only Title', 'ISBN-RESV-ONLY');

    resvRequest($this, $user, $book)->assertSessionHas('success');

    // No loan exists yet — the copy is merely reserved awaiting pickup.
    expect(Transaction::where('book_id', $book->id)->count())->toBe(0);

    $this->actingAs($user)->get('/catalog-3d')
        ->assertOk()
        ->assertSee('"pendingHolds":1', false)
        ->assertSee('"availableForReservation":0', false)
        ->assertSee('Reserved')
        ->assertDontSee('>On loan<', false);
});

test('students are emailed when they request, when the loan is checked out, and on librarian cancellation', function () {
    Notification::fake();

    [$user] = resvStudent('C1-');
    $book = resvBook('Notified Book', 'ISBN-RESV-NOTIFY');

    resvRequest($this, $user, $book)->assertSessionHas('success');
    Notification::assertSentTo($user, ReservationRequested::class);

    $reservation = Reservation::where('book_id', $book->id)->firstOrFail();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('reservation.fulfill', $reservation->qr_token), [
        'due_date' => now()->addDays(14)->toDateString(),
    ])->assertRedirect(route('reservation.receipt', $reservation->id));

    Notification::assertSentTo($user, ReservationFulfilled::class);

    // A second request, cancelled by the librarian, emails the student too.
    [$otherUser] = resvStudent('C2-');
    $secondBook = resvBook('Notified Cancel', 'ISBN-RESV-NOTIFY2');
    resvRequest($this, $otherUser, $secondBook)->assertSessionHas('success');
    $second = Reservation::where('book_id', $secondBook->id)->firstOrFail();

    $this->actingAs($admin)->delete(route('reservation.cancel', $second->id))
        ->assertRedirect(route('reservation.index'));

    Notification::assertSentTo($otherUser, ReservationCancelled::class);
});

test('overdue fines accrue per day at the daily rate and are reported on return', function () {
    [, $student] = resvStudent('C3-');
    $book = resvBook('Fine Book', 'ISBN-RESV-FINE');

    $makeTxn = function (array $attrs) use ($student, $book) {
        return Transaction::create(array_merge([
            'txn_no' => 'TXN-'.strtoupper(Str::random(8)),
            'student_id' => $student->id,
            'book_id' => $book->id,
            'by' => 'admin: Tester',
            'date_borrowed' => now()->subDays(20),
        ], $attrs));
    };

    // Still out, 3 days past due.
    $overdue = $makeTxn(['due_date' => now()->subDays(3)->toDateString()]);
    expect($overdue->overdueDays())->toBe(3)
        ->and($overdue->fineAmount())->toBe(30.00)
        ->and($overdue->formattedFine())->toBe('₱30.00');

    // Returned 3 days late (due 5 days ago, back 2 days ago).
    $returnedLate = $makeTxn([
        'due_date' => now()->subDays(5)->toDateString(),
        'return_date' => now()->subDays(2),
    ]);
    expect($returnedLate->overdueDays())->toBe(3)
        ->and($returnedLate->fineAmount())->toBe(30.00);

    // Returned early and not-yet-due loans owe nothing.
    $returnedEarly = $makeTxn([
        'due_date' => now()->subDay()->toDateString(),
        'return_date' => now()->subDays(2),
    ]);
    $current = $makeTxn(['due_date' => now()->addDays(5)->toDateString()]);
    expect($returnedEarly->fineAmount())->toBe(0.00)
        ->and($current->fineAmount())->toBe(0.00);

    // Marking the overdue book returned reports the fine in the flash message.
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->post(route('transaction.return', $overdue->id))
        ->assertRedirect(route('transaction.index'))
        ->assertSessionHas('success');

    expect(session('success'))->toContain('Overdue fine: ₱30.00');
});

test('a loan is only overdue the day after its due date', function () {
    [, $student] = resvStudent('C4-');
    $book = resvBook('Due Date Boundary', 'ISBN-RESV-BOUNDARY');

    $makeTxn = function (array $attrs) use ($student, $book) {
        return Transaction::create(array_merge([
            'txn_no' => 'TXN-'.strtoupper(Str::random(8)),
            'student_id' => $student->id,
            'book_id' => $book->id,
            'by' => 'admin: Tester',
            'date_borrowed' => now()->subDays(14),
        ], $attrs));
    };

    // Due today: still on time all day long, no fine, "Borrowed" status.
    $dueToday = $makeTxn(['due_date' => today()->toDateString()]);
    expect($dueToday->isOverdue())->toBeFalse()
        ->and($dueToday->overdueDays())->toBe(0)
        ->and($dueToday->fineAmount())->toBe(0.0)
        ->and($dueToday->status)->toBe('Borrowed');

    // Due tomorrow: never overdue.
    $dueTomorrow = $makeTxn(['due_date' => today()->addDay()->toDateString()]);
    expect($dueTomorrow->isOverdue())->toBeFalse();

    // Due yesterday: one day overdue at the daily rate.
    $dueYesterday = $makeTxn(['due_date' => today()->subDay()->toDateString()]);
    expect($dueYesterday->isOverdue())->toBeTrue()
        ->and($dueYesterday->overdueDays())->toBe(1)
        ->and($dueYesterday->fineAmount())->toBe(10.0)
        ->and($dueYesterday->status)->toBe('Overdue');
});

test('due date is stamped from the actual checkout date, not the planned pickup date', function () {
    [$user] = resvStudent('E1-');
    $book = resvBook('Anchored Due Date', 'ISBN-RESV-ANCHOR');
    $plannedPickup = now()->addDays(2)->toDateString();

    // Planned pickup is 2 days out, loan length 14 days.
    $this->actingAs($user)->post('/student/reservation', [
        'book_id' => $book->id,
        'loan_length' => '14',
        'pickup_at' => $plannedPickup,
    ])->assertSessionHas('success');

    $reservation = Reservation::where('book_id', $book->id)->firstOrFail();

    // The binding due date anchors on checkout (today), not the planned pickup.
    expect($reservation->computedDueDate()->toDateString())
        ->toBe(now()->addDays(14)->toDateString())
        ->and($reservation->computedDueDate()->toDateString())
        ->not->toBe(now()->addDays(16)->toDateString());

    // Fulfilling today (early pickup) stamps due = today + 14 days.
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->post(route('reservation.fulfill', $reservation->qr_token), [
        'due_date' => $reservation->computedDueDate()->toDateString(),
    ])->assertRedirect(route('reservation.receipt', $reservation->id));

    expect(Transaction::where('book_id', $book->id)->firstOrFail()->due_date->toDateString())
        ->toBe(now()->addDays(14)->toDateString());
});

test('borrow dialog explains the due date is estimated from pickup and starts at checkout', function () {
    [$user] = resvStudent('D1-');

    $this->actingAs($user)->get('/student/dashboard')
        ->assertOk()
        ->assertSee('Due back on')
        ->assertSee('loan period starts when the librarian checks the book out');
});

test('application timestamps follow the Manila timezone', function () {
    expect(config('app.timezone'))->toBe('Asia/Manila')
        ->and(now()->format('P'))->toBe('+08:00');
});

test('a chosen pickup time is stored on the reservation and shown on the slip', function () {
    [$user] = resvStudent('B3-');
    $book = resvBook('Timed Pickup', 'ISBN-RESV-TIMED');
    $pickupDate = now()->addDay()->toDateString();

    $this->actingAs($user)->post('/student/reservation', [
        'book_id' => $book->id,
        'loan_length' => '14',
        'pickup_at' => $pickupDate,
        'pickup_time' => '10:30',
    ])->assertSessionHas('success');

    $reservation = Reservation::where('book_id', $book->id)->firstOrFail();
    expect($reservation->pickup_at->format('Y-m-d H:i'))->toBe($pickupDate.' 10:30')
        ->and($reservation->expires_at->format('Y-m-d H:i'))->toBe(now()->addDay()->addHours(48)->setTime(10, 30)->format('Y-m-d H:i'))
        ->and($reservation->pickup_label)->toContain('10:30 AM');
});

test('books with pending requests cannot be archived and students with requests cannot be deleted', function () {
    [$user, $student] = resvStudent('B4-');
    $book = resvBook('Guarded Book', 'ISBN-RESV-GUARD');

    resvRequest($this, $user, $book)->assertSessionHas('success');

    $admin = User::factory()->admin()->create();

    // The desk sees the pending request on the dashboard.
    $this->actingAs($admin)->get('/admin/dashboard')
        ->assertOk()
        ->assertSee('awaiting pickup at the desk');

    $this->actingAs($admin)->delete(route('book.destroy', $book))->assertSessionHas('error');
    expect(Book::find($book->id))->not->toBeNull();

    $this->actingAs($admin)->delete(route('student.destroy', $student->id))->assertSessionHas('error');
    expect(Student::find($student->id))->not->toBeNull();
});

test('admin pages use the parchment confirmation dialog instead of native confirm boxes', function () {
    $admin = User::factory()->admin()->create();

    // An open loan so the "Mark returned" form (with its confirmation) renders.
    [, $loanStudent] = resvStudent('B2-');
    $loanBook = resvBook('Return Me Book', 'ISBN-RESV-RETURN');
    Transaction::create([
        'txn_no' => 'TXN-'.strtoupper(Str::random(8)),
        'student_id' => $loanStudent->id,
        'book_id' => $loanBook->id,
        'by' => 'admin: Tester',
        'date_borrowed' => now(),
        'due_date' => now()->addDays(14)->toDateString(),
    ]);

    $this->actingAs($admin)->get(route('transaction.index'))
        ->assertOk()
        ->assertSee('parchment-confirm')
        ->assertSee('data-confirm="Mark this book as returned?"', false)
        ->assertDontSee('return confirm(', false);

    $this->actingAs($admin)->get(route('reservation.index'))
        ->assertOk()
        ->assertSee('parchment-confirm')
        ->assertDontSee('return confirm(', false);
});
