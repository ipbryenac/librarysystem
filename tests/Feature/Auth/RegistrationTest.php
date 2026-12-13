<?php

use App\Models\Student;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * A real one-pixel PNG so the upload passes MIME sniffing without needing the
 * GD extension (which this test environment does not install).
 */
function fakeRegistrationDocument()
{
    $png = base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='
    );

    return UploadedFile::fake()->createWithContent('student-id.png', $png);
}

function registerStudent($test, array $overrides = [])
{
    return $test->post('/register', array_merge([
        'student_id' => '2026-0001',
        'firstname' => 'Test',
        'lastname' => 'User',
        'email' => 'test@gmail.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'document' => fakeRegistrationDocument(),
    ], $overrides));
}

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200)
        ->assertSee('Student ID Document')
        ->assertSee('Scan with camera')
        ->assertSee('Upload a file');
});

test('new users can register with only essential fields and receive student role and profile', function () {
    Storage::fake('local');

    $response = registerStudent($this);

    $this->assertAuthenticated();
    $response->assertRedirect(route('student.dashboard', absolute: false));

    $user = User::where('email', 'test@gmail.com')->firstOrFail();
    expect($user->role)->toBe('student');
    expect($user->student)->not->toBeNull();
    expect($user->student->student_id)->toBe('2026-0001');

    $student = $user->student;
    expect($student->verification_status)->toBe('pending');
    expect($student->hasRegistrationDocument())->toBeTrue();
    expect($student->document_mime)->toBe('image/png');
    Storage::disk('local')->assertExists($student->document_path);
});

test('registration requires a school id document', function () {
    Storage::fake('local');

    $response = $this->post('/register', [
        'student_id' => '2026-0002',
        'firstname' => 'No',
        'lastname' => 'Document',
        'email' => 'nodoc@gmail.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasErrors('document');
    $this->assertGuest();
    expect(User::where('email', 'nodoc@gmail.com')->exists())->toBeFalse();
});

test('registration rejects documents that are not an image or pdf', function () {
    Storage::fake('local');

    $response = registerStudent($this, [
        'student_id' => '2026-0003',
        'email' => 'wrongtype@gmail.com',
        'document' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
    ]);

    $response->assertSessionHasErrors('document');
    expect(User::where('email', 'wrongtype@gmail.com')->exists())->toBeFalse();
});

test('registration rejects documents larger than five megabytes', function () {
    Storage::fake('local');

    $response = registerStudent($this, [
        'student_id' => '2026-0004',
        'email' => 'toolarge@gmail.com',
        'document' => UploadedFile::fake()->create('student-id.png', 6000, 'image/png'),
    ]);

    $response->assertSessionHasErrors('document');
    expect(User::where('email', 'toolarge@gmail.com')->exists())->toBeFalse();
});

test('a pending registration cannot borrow until a librarian verifies it', function () {
    Storage::fake('local');

    registerStudent($this, [
        'student_id' => '2026-0005',
        'email' => 'pending@gmail.com',
    ]);

    $user = User::where('email', 'pending@gmail.com')->firstOrFail();
    expect($user->student->verification_status)->toBe('pending');

    $category = \App\Models\Category::create(['name' => 'Poetry', 'is_active' => 1]);
    $book = \App\Models\Book::create([
        'name' => 'Endymion',
        'author' => 'John Keats',
        'isbn' => 'ISBN-PENDING-1',
        'category_id' => $category->id,
        'is_active' => 1,
    ]);

    $this->actingAs($user)->post('/student/borrow', [
        'book_id' => $book->id,
        'loan_length' => '14',
        'pickup_at' => now()->toDateString(),
    ])
        ->assertRedirect(route('student.dashboard'))
        ->assertSessionHas('error');

    expect(\App\Models\Transaction::where('book_id', $book->id)->count())->toBe(0);

    // The librarian sees the pending review on the dashboard.
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->get('/admin/dashboard')
        ->assertOk()
        ->assertSee('waiting for student ID review');

    // The librarian approves the document; borrowing unlocks.
    $this->actingAs($admin)
        ->post(route('student.verify', $user->student), ['decision' => 'verified'])
        ->assertRedirect(route('student.index'));

    expect($user->student->fresh()->verification_status)->toBe('verified');

    // Reload the user so the cached student relation reflects the approval.
    $user->refresh()->load('student');

    $this->actingAs($user)->post('/student/borrow', [
        'book_id' => $book->id,
        'loan_length' => '14',
        'pickup_at' => now()->toDateString(),
    ])
        ->assertRedirect(route('student.dashboard'))
        ->assertSessionHasNoErrors();

    expect(\App\Models\Reservation::where('book_id', $book->id)->count())->toBe(1);
});

test('changing identity details reopens verification for a self-registered reader', function () {
    Storage::fake('local');

    registerStudent($this, [
        'student_id' => '2026-0007',
        'email' => 'identity@gmail.com',
    ]);

    $user = User::where('email', 'identity@gmail.com')->firstOrFail();
    $student = $user->student;

    $student->update(['verification_status' => 'verified', 'verified_at' => now()]);
    expect($student->fresh()->verification_status)->toBe('verified');

    $this->actingAs($user)->patch('/profile', [
        'firstname' => 'Renamed',
        'lastname' => 'Reader',
        'email' => 'renamed@gmail.com',
    ])->assertSessionHasNoErrors();

    expect($student->fresh()->verification_status)->toBe('pending');
    expect($student->fresh()->verified_at)->toBeNull();
});

test('deleting an account removes the private registration document', function () {
    Storage::fake('local');

    registerStudent($this, [
        'student_id' => '2026-0008',
        'email' => 'delete-document@gmail.com',
    ]);

    $user = User::where('email', 'delete-document@gmail.com')->firstOrFail();
    $documentPath = $user->student->document_path;

    expect(Storage::disk('local')->exists($documentPath))->toBeTrue();

    $this->actingAs($user)->delete('/profile', ['password' => 'password'])
        ->assertRedirect('/');

    expect(Storage::disk('local')->exists($documentPath))->toBeFalse();
    expect(User::where('email', 'delete-document@gmail.com')->exists())->toBeFalse();
});

test('the registration document is private to administrators', function () {
    Storage::fake('local');

    registerStudent($this, [
        'student_id' => '2026-0006',
        'email' => 'document@gmail.com',
    ]);

    $student = Student::where('student_id', '2026-0006')->firstOrFail();
    $owner = $student->user;

    $this->actingAs($owner)
        ->get(route('student.document', $student))
        ->assertForbidden();

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('student.document', $student))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});
