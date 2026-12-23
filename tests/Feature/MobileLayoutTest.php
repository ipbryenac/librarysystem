<?php

use App\Models\User;

test('the admin layout gives the mobile sidebar an alpine scope', function () {
    $admin = User::factory()->admin()->create();

    $html = $this->actingAs($admin)->get('/admin/dashboard')->getContent();

    // Without x-data on the wrapper the drawer's :class and the backdrop's
    // x-show bindings are never processed, so the menu cannot open on phones.
    $scopePosition = strpos($html, '<div class="min-h-screen" x-data');
    $sidebarPosition = strpos($html, 'id="admin-sidebar"');

    expect($scopePosition)->not->toBeFalse()
        ->and($sidebarPosition)->not->toBeFalse()
        ->and($sidebarPosition)->toBeGreaterThan($scopePosition)
        ->and($html)->toContain(':class="$store.ui.sidebarOpen ? \'translate-x-0\' : \'-translate-x-full\'"')
        ->and($html)->toContain('@click="$store.ui.sidebarOpen = true"')
        ->and($html)->toContain('aria-controls="admin-sidebar"')
        ->and($html)->toContain('x-effect="document.body.style.overflow');
});

test('the books page offers a 3d flip on every screen size', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/admin/book')
        ->assertOk()
        ->assertSee(route('catalog3d'), false)
        ->assertSee('Flip to 3D')
        ->assertSee('3D view');
});

test('app layouts opt into the page transition animation', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    // Admin, Breeze (profile), guest (login) and public welcome layouts.
    $this->actingAs($admin)->get('/admin/dashboard')->assertSee('page-enter');
    $this->actingAs($user)->get('/profile')->assertSee('page-enter');

    auth()->logout();

    $this->get('/login')->assertSee('page-enter');
    $this->get('/')->assertSee('page-enter');
});

test('the admin dashboard stat grid cannot overflow a narrow phone', function () {
    $admin = User::factory()->admin()->create();

    $html = $this->actingAs($admin)->get('/admin/dashboard')->getContent();

    // Explicit minmax(0, 1fr) columns keep the stat cards inside the page,
    // and two columns on phones keep alerts and arrivals within reach.
    expect($html)->toContain('grid grid-cols-2 gap-3 sm:gap-4 xl:col-span-2 xl:grid-cols-3')
        ->and($html)->toContain('grid grid-cols-1 gap-6 xl:grid-cols-3')
        ->and($html)->not->toContain('grid gap-4 sm:grid-cols-2')
        ->and($html)->not->toContain('grid gap-6 xl:grid-cols-3');
});
