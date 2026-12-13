<?php

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Facades\DB;

function addCatalogBook(Category $category, string $name, string $isbn): Book
{
    return Book::create([
        'name' => $name,
        'author' => 'Sorting Author',
        'isbn' => $isbn,
        'category_id' => $category->id,
        'is_active' => 1,
    ]);
}

test('the student catalog lists the newest addition first', function () {
    $user = User::factory()->student()->create();
    $category = Category::create(['name' => 'Classic Literature', 'is_active' => 1]);

    $oldest = addCatalogBook($category, 'Oldest Volume', 'ISBN-SORT-OLD');
    $middle = addCatalogBook($category, 'Middle Volume', 'ISBN-SORT-MID');
    $newest = addCatalogBook($category, 'Newest Volume', 'ISBN-SORT-NEW');

    DB::table('books')->where('id', $oldest->id)->update(['date_added' => now()->subDays(5)]);
    DB::table('books')->where('id', $middle->id)->update(['date_added' => now()->subDays(2)]);
    DB::table('books')->where('id', $newest->id)->update(['date_added' => now()]);

    $this->actingAs($user)
        ->get('/student/dashboard')
        ->assertOk()
        ->assertSeeInOrder(['Newest Volume', 'Middle Volume', 'Oldest Volume']);
});

test('books added in the same second fall back to the newest id first', function () {
    $user = User::factory()->student()->create();
    $category = Category::create(['name' => 'History', 'is_active' => 1]);

    $first = addCatalogBook($category, 'First Same Second', 'ISBN-SORT-SAME-1');
    $second = addCatalogBook($category, 'Second Same Second', 'ISBN-SORT-SAME-2');
    $third = addCatalogBook($category, 'Third Same Second', 'ISBN-SORT-SAME-3');

    $sameMoment = now()->subMinute();

    DB::table('books')->whereIn('id', [$first->id, $second->id, $third->id])
        ->update(['date_added' => $sameMoment]);

    $this->actingAs($user)
        ->get('/student/dashboard')
        ->assertOk()
        ->assertSeeInOrder(['Third Same Second', 'Second Same Second', 'First Same Second']);
});

test('newest-first ordering still applies inside a category filter', function () {
    $user = User::factory()->student()->create();
    $poetry = Category::create(['name' => 'Poetry', 'is_active' => 1]);
    $science = Category::create(['name' => 'Science', 'is_active' => 1]);

    $older = addCatalogBook($poetry, 'Older Poem', 'ISBN-SORT-FILTER-1');
    $newer = addCatalogBook($poetry, 'Newer Poem', 'ISBN-SORT-FILTER-2');
    addCatalogBook($science, 'Science Volume', 'ISBN-SORT-FILTER-3');

    DB::table('books')->where('id', $older->id)->update(['date_added' => now()->subDays(3)]);
    DB::table('books')->where('id', $newer->id)->update(['date_added' => now()]);

    $this->actingAs($user)
        ->get('/student/dashboard?category_id[]='.$poetry->id)
        ->assertOk()
        ->assertSeeInOrder(['Newer Poem', 'Older Poem'])
        ->assertDontSee('Science Volume');
});
