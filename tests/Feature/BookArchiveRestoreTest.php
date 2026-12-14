<?php

use App\Models\Book;
use App\Models\Category;
use App\Models\User;

function archiveTestBook(string $title, string $isbn, Category $category, bool $archived = false): Book
{
    $book = Book::create([
        'name' => $title,
        'author' => 'Test Author',
        'isbn' => $isbn,
        'category_id' => $category->id,
        'copies' => 2,
        'is_active' => 1,
    ]);

    if ($archived) {
        $book->delete();
    }

    return $book;
}

test('archived books are listed separately and can be restored to the shelves', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::create(['name' => 'Literature', 'is_active' => 1]);
    $active = archiveTestBook('Active Volume', 'ISBN-ARCH-ACTIVE', $category);
    $archived = archiveTestBook('Archived Volume', 'ISBN-ARCH-OLD', $category, archived: true);

    // The shelves list hides archived books and offers the archived view.
    $this->actingAs($admin)->get('/admin/book')
        ->assertOk()
        ->assertSee('Active Volume')
        ->assertDontSee('Archived Volume')
        ->assertSee('Archived')
        ->assertSee(route('book.index', ['archived' => 1]), false);

    // The archived view lists only archived books, with restore actions.
    $this->actingAs($admin)->get('/admin/book?archived=1')
        ->assertOk()
        ->assertSee('Archived Books')
        ->assertSee('Archived Volume')
        ->assertDontSee('Active Volume')
        ->assertSee('Restore')
        ->assertSee(route('book.restore', $archived), false);

    // Restoring puts the book back on the shelves.
    $this->actingAs($admin)->post(route('book.restore', $archived))
        ->assertRedirect(route('book.index'))
        ->assertSessionHas('success');

    expect($archived->fresh())->not->toBeNull()
        ->and($archived->fresh()->trashed())->toBeFalse();

    $this->actingAs($admin)->get('/admin/book')
        ->assertOk()
        ->assertSee('Archived Volume');
});

test('restoring a book that is not archived is rejected and the endpoint is admin only', function () {
    $admin = User::factory()->admin()->create();
    $student = User::factory()->student()->create();
    $category = Category::create(['name' => 'Literature', 'is_active' => 1]);
    $active = archiveTestBook('Still Active', 'ISBN-ARCH-STILL', $category);
    $archived = archiveTestBook('Trashed Volume', 'ISBN-ARCH-TRASH', $category, archived: true);

    $this->actingAs($admin)->post(route('book.restore', $active))
        ->assertRedirect(route('book.index'))
        ->assertSessionHas('error');

    expect($active->fresh()->trashed())->toBeFalse();

    auth()->logout();

    $this->postJson(route('book.restore', $archived))->assertUnauthorized();
    $this->actingAs($student)->postJson(route('book.restore', $archived))->assertForbidden();

    expect($archived->fresh()->trashed())->toBeTrue();
});

test('the archived view respects the search filter', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::create(['name' => 'Literature', 'is_active' => 1]);
    archiveTestBook('Keats Poems', 'ISBN-ARCH-KEATS', $category, archived: true);
    archiveTestBook('Shelley Poems', 'ISBN-ARCH-SHELLEY', $category, archived: true);

    $this->actingAs($admin)->get('/admin/book?archived=1&search=Keats')
        ->assertOk()
        ->assertSee('Keats Poems')
        ->assertDontSee('Shelley Poems')
        ->assertSee('name="archived" value="1"', false);
});
