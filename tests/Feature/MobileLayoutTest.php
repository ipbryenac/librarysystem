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

test('the admin dashboard stat grid cannot overflow a narrow phone', function () {
    $admin = User::factory()->admin()->create();

    $html = $this->actingAs($admin)->get('/admin/dashboard')->getContent();

    // Implicit auto grid columns are sized by their widest content; forcing
    // one explicit minmax(0, 1fr) column keeps the stat cards inside the page.
    expect($html)->toContain('grid grid-cols-1 gap-4 sm:grid-cols-2')
        ->and($html)->toContain('grid grid-cols-1 gap-6 xl:grid-cols-3')
        ->and($html)->not->toContain('grid gap-4 sm:grid-cols-2')
        ->and($html)->not->toContain('grid gap-6 xl:grid-cols-3');
});
