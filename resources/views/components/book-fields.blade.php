@props(['book' => null, 'categories'])

@php
    $field = fn (string $name, mixed $default = null) => old($name, $book?->{$name} ?? $default);
    $currentIsbn = $field('isbn');
    $registration = \App\Support\Isbn::registration($currentIsbn);
@endphp

<p class="section-label">Book Details</p>
<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label for="name" class="label">Book Name (Title)</label>
        <input type="text" class="input" name="name" id="name" value="{{ $field('name') }}" required>
        @error('name') <span class="error-text">{{ $message }}</span> @enderror
    </div>

    <div>
        <label for="author" class="label">Author</label>
        <input type="text" class="input" name="author" id="author" value="{{ $field('author') }}" required>
        @error('author') <span class="error-text">{{ $message }}</span> @enderror
    </div>

    <div class="sm:col-span-2" data-isbn-field
        data-lookup-url="{{ route('book.lookup', array_filter(['ignore' => $book?->id])) }}">
        <label for="isbn" class="label">ISBN <span class="font-normal text-walnut-400">(optional)</span></label>

        <div class="flex flex-col gap-2 sm:flex-row">
            <input type="text" class="input flex-1" name="isbn" id="isbn" value="{{ $currentIsbn }}"
                placeholder="Scan or type the ISBN — leave blank if the volume has none"
                autocomplete="off" inputmode="numeric" data-isbn-input>

            <div class="flex gap-2">
                <button type="button" class="btn btn-secondary" data-isbn-lookup>
                    <x-icon name="search" class="h-4 w-4" />
                    Look up
                </button>
                <button type="button" class="btn btn-secondary hidden" data-isbn-camera>
                    <x-icon name="camera" class="h-4 w-4" />
                    Scan
                </button>
            </div>
        </div>

        <span class="field-hint">A handheld barcode scanner can type into this field — press Enter to look it up. ISBNs are issued by national agencies: 978-971-… is a Philippine ISBN.</span>

        <p class="isbn-note mt-2 hidden" data-isbn-status role="status" aria-live="polite"></p>

        @if ($registration)
            <p class="isbn-note isbn-note-muted mt-2">
                Registered in <strong>{{ $registration['country'] }}</strong> — {{ $registration['agency'] }}
                (group {{ $registration['prefix'] }}-{{ $registration['group'] }}).
            </p>
        @endif

        @error('isbn') <span class="error-text">{{ $message }}</span> @enderror
    </div>
</div>

<div class="divider"></div>

<p class="section-label">Publication <span class="font-normal normal-case tracking-normal text-walnut-400">(optional — the ISBN lookup fills these in)</span></p>
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="sm:col-span-2">
        <label for="publisher" class="label">Publisher</label>
        <input type="text" class="input" name="publisher" id="publisher" value="{{ $field('publisher') }}">
        @error('publisher') <span class="error-text">{{ $message }}</span> @enderror
    </div>

    <div>
        <label for="published_year" class="label">Year Published</label>
        <input type="number" class="input" name="published_year" id="published_year"
            value="{{ $field('published_year') }}" min="1400" max="{{ now()->year + 1 }}" inputmode="numeric">
        @error('published_year') <span class="error-text">{{ $message }}</span> @enderror
    </div>

    <div>
        <label for="pages" class="label">Pages</label>
        <input type="number" class="input" name="pages" id="pages" value="{{ $field('pages') }}" min="1" inputmode="numeric">
        @error('pages') <span class="error-text">{{ $message }}</span> @enderror
    </div>

    <div>
        <label for="language" class="label">Language</label>
        <input type="text" class="input" name="language" id="language" value="{{ $field('language') }}"
            placeholder="e.g. English, Filipino">
        @error('language') <span class="error-text">{{ $message }}</span> @enderror
    </div>

    <div>
        <label for="book_type" class="label">Book Type</label>
        <select class="select" name="book_type" id="book_type">
            <option value="">— Select Type —</option>
            <option value="hardbound" {{ (string) $field('book_type') === 'hardbound' ? 'selected' : '' }}>Hardbound</option>
            <option value="paperback" {{ (string) $field('book_type') === 'paperback' ? 'selected' : '' }}>Paperback</option>
            <option value="spiral" {{ (string) $field('book_type') === 'spiral' ? 'selected' : '' }}>Spiral-bound</option>
            <option value="board" {{ (string) $field('book_type') === 'board' ? 'selected' : '' }}>Board book</option>
            <option value="leather" {{ (string) $field('book_type') === 'leather' ? 'selected' : '' }}>Leather-bound</option>
            <option value="other" {{ (string) $field('book_type') === 'other' ? 'selected' : '' }}>Other</option>
        </select>
        @error('book_type') <span class="error-text">{{ $message }}</span> @enderror
    </div>

    <div class="sm:col-span-2 lg:col-span-3">
        <label for="cover_url" class="label">Cover Image URL</label>
        <input type="url" class="input" name="cover_url" id="cover_url" value="{{ $field('cover_url') }}"
            placeholder="https://…">
        @error('cover_url') <span class="error-text">{{ $message }}</span> @enderror
    </div>
</div>

<div class="mt-4 max-w-xl">
    <label for="ebook_slug" class="label">Online reader</label>
    <select class="select" name="ebook_slug" id="ebook_slug">
        <option value="">— No online edition —</option>
        @foreach (\App\Support\EbookLibrary::options() as $slug => $label)
            <option value="{{ $slug }}" {{ (string) $field('ebook_slug') === $slug ? 'selected' : '' }}>
                {{ $label }}
            </option>
        @endforeach
    </select>
    <span class="field-hint">Attach an installed public-domain text so this title opens in the online reading room.</span>
    @error('ebook_slug') <span class="error-text">{{ $message }}</span> @enderror
</div>

<div class="divider"></div>

<p class="section-label">Inventory &amp; Categorization</p>
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    <div>
        <label for="category_id" class="label">Category</label>
        <select class="select" name="category_id" id="category_id" required>
            <option value="">— Select Category —</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" {{ (string) $field('category_id') === (string) $category->id ? 'selected' : '' }}>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
        @error('category_id') <span class="error-text">{{ $message }}</span> @enderror
    </div>

    <div>
        <label for="copies" class="label">Copies in Collection</label>
        <input type="number" class="input" name="copies" id="copies"
            value="{{ $field('copies', 1) }}" min="1" max="999" required>
        <span class="field-hint">How many physical copies of this title the library owns.</span>
        @error('copies') <span class="error-text">{{ $message }}</span> @enderror
    </div>

    <div>
        <label for="is_active" class="label">Availability Status</label>
        <select class="select" name="is_active" id="is_active" required>
            <option value="1" {{ (string) $field('is_active', 1) === '1' ? 'selected' : '' }}>Available (Yes)</option>
            <option value="0" {{ (string) $field('is_active', 1) === '0' ? 'selected' : '' }}>Not Available (No)</option>
        </select>
        @error('is_active') <span class="error-text">{{ $message }}</span> @enderror
    </div>
</div>

{{-- Camera scanner (progressive enhancement: shown by book-scan.js when the
     browser exposes the BarcodeDetector API). --}}
<div id="isbn-scanner" class="parchment-backdrop" hidden>
    <div class="parchment-dialog" role="dialog" aria-modal="true" aria-labelledby="isbn-scanner-title">
        <button type="button" class="dialog-close" data-scan-close aria-label="Close">&times;</button>

        <p class="dialog-kicker">Cataloging Desk</p>
        <h2 id="isbn-scanner-title">Scan the barcode</h2>
        <p class="dialog-lede">Hold the ISBN barcode inside the frame. The digits are read straight from the back cover.</p>

        <video data-scan-video class="mt-4 aspect-video w-full rounded-md bg-walnut-950 object-cover" playsinline muted></video>
        <p class="isbn-note mt-3 hidden" data-scan-status role="status" aria-live="polite"></p>

        <div class="mt-5 flex justify-end">
            <button type="button" class="btn-cancel" data-scan-close>Cancel</button>
        </div>
    </div>
</div>
