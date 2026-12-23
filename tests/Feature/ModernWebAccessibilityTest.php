<?php

use App\Models\User;

it('declares native dialog and form accessibility patterns', function () {
    $register = $this->get('/register');

    $register->assertOk()
        ->assertSee('<dialog', false)
        ->assertSee('aria-describedby="password-hint"', false)
        ->assertDontSee('aria-modal="true"', false)
        ->assertDontSee('trapFocus($event)', false);

    $this->get('/login')
        ->assertOk()
        ->assertSee('<meta name="color-scheme"', false)
        ->assertSee('autocomplete="current-password"', false);
});

it('keeps catalog and reader views keyboard and native-dialog accessible', function () {
    $student = User::factory()->student()->create();
    $this->actingAs($student);

    $catalog = $this->get('/catalog-3d');
    $catalog->assertOk()
        ->assertSee('Search the catalog', false)
        ->assertSee('id="catalog-index"', false)
        ->assertSee('Accessible book index for the 3D catalog', false)
        ->assertSee('aria-expanded="false"', false)
        ->assertSee('scope="col"', false);

    $html = file_get_contents(resource_path('css/reader.css'));
    expect($html)->toContain('book-viewport:focus-visible')
        ->and($html)->toContain('min-height: 44px')
        ->and($html)->toContain('@media (forced-colors: active)')
        ->and($html)->toContain('dialog.reader-overlay:not([open])')
        ->and($html)->toContain('display: none')
        ->and($html)->not->toContain('.reader-colophon__dot');

    $readerView = file_get_contents(resource_path('views/reader/show.blade.php'));
    expect($readerView)->toContain('<dialog id="reader-loading"')
        ->and($readerView)->toContain('<dialog id="reader-error"')
        ->and($readerView)->toContain('tabindex="0"')
        ->and($readerView)->toContain('reader-keyboard-help')
        ->and($readerView)->not->toContain('public domain — source and license');

    expect($readerView)->toContain('aria-label="Smaller text"')
        ->and($readerView)->toContain('aria-label="Larger text"')
        ->and($readerView)->toContain('A&minus;')
        ->and($readerView)->toContain('A+');

    $readerScript = file_get_contents(resource_path('js/reader.js'));
    expect($readerScript)->toContain('smallerButton.addEventListener')
        ->and($readerScript)->toContain('largerButton.addEventListener')
        ->and($readerScript)->toContain('window.addEventListener(\'resize\'')
        ->and($readerScript)->toContain('prevButton.disabled = chapterIndex === 0 && spread === 0')
        ->and($readerScript)->toContain('nextButton.disabled = chapterIndex === total - 1 && spread === spreads - 1');
});

it('declares native dark mode and coarse pointer targets', function () {
    $admin = User::factory()->admin()->create();
    $html = $this->actingAs($admin)->get('/admin/dashboard')->getContent();

    $css = file_get_contents(resource_path('css/app.css'));

    expect($html)->toContain('name="color-scheme"')
        ->and($css)->toContain('prefers-reduced-motion: no-preference')
        ->and($css)->toContain('@media (pointer: coarse)')
        ->and($css)->toContain('@media (forced-colors: active)')
        ->and($html)->not->toContain('role="alertdialog"');
});
