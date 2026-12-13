<?php

use App\Models\Book;
use App\Models\Category;
use App\Models\User;

function filterBook(Category $category, string $name, string $suffix): Book
{
    return Book::create([
        'name' => $name,
        'author' => 'Filter Author',
        'isbn' => 'ISBN-FILTER-' . $suffix,
        'category_id' => $category->id,
        'is_active' => 1,
    ]);
}

test('the admin book list filters by several categories at once', function () {
    $admin = User::factory()->admin()->create();
    $poetry = Category::create(['name' => 'Poetry', 'is_active' => 1]);
    $drama = Category::create(['name' => 'Drama', 'is_active' => 1]);
    $science = Category::create(['name' => 'Science', 'is_active' => 1]);

    filterBook($poetry, 'Endymion', 'ADMIN-P');
    filterBook($drama, 'The Bacchae', 'ADMIN-D');
    filterBook($science, 'Cosmos', 'ADMIN-S');

    $query = http_build_query(['category_id' => [$poetry->id, $science->id]]);

    $response = $this->actingAs($admin)->get('/admin/book?' . $query);

    $response->assertOk()
        ->assertSee('Endymion')
        ->assertSee('Cosmos')
        ->assertDontSee('The Bacchae');

    // The filter is a checkbox list that submits itself on change.
    $response->assertSee('name="category_id[]"', false)
        ->assertSee('this.form.requestSubmit()', false)
        ->assertSee('2 categories');
});

test('the student catalog filters by several categories at once and keeps a text search', function () {
    $studentUser = User::factory()->student()->create();
    $poetry = Category::create(['name' => 'Poetry', 'is_active' => 1]);
    $drama = Category::create(['name' => 'Drama', 'is_active' => 1]);
    $science = Category::create(['name' => 'Science', 'is_active' => 1]);

    filterBook($poetry, 'Endymion', 'STUDENT-P');
    filterBook($drama, 'The Bacchae', 'STUDENT-D');
    filterBook($science, 'Cosmos', 'STUDENT-S');

    $query = http_build_query([
        'search' => 'Endymion',
        'category_id' => [$poetry->id, $science->id],
    ]);

    $response = $this->actingAs($studentUser)->get('/student/dashboard?' . $query);

    $response->assertOk()
        ->assertSee('Endymion')
        ->assertDontSee('Cosmos')
        ->assertDontSee('The Bacchae');

    $response->assertSee('name="category_id[]"', false)
        ->assertSee('this.form.requestSubmit()', false)
        ->assertSee('?search=Endymion', false);

    // Without the text search the two ticked categories are what narrows it.
    $multi = http_build_query(['category_id' => [$poetry->id, $science->id]]);

    $this->actingAs($studentUser)->get('/student/dashboard?' . $multi)
        ->assertOk()
        ->assertSee('Endymion')
        ->assertSee('Cosmos')
        ->assertDontSee('The Bacchae');
});

test('a single category parameter from older links still filters the catalog', function () {
    $admin = User::factory()->admin()->create();
    $poetry = Category::create(['name' => 'Poetry', 'is_active' => 1]);
    $science = Category::create(['name' => 'Science', 'is_active' => 1]);

    filterBook($poetry, 'Endymion', 'LEGACY-P');
    filterBook($science, 'Cosmos', 'LEGACY-S');

    $this->actingAs($admin)->get('/admin/book?category_id=' . $poetry->id)
        ->assertOk()
        ->assertSee('Endymion')
        ->assertDontSee('Cosmos');
});
