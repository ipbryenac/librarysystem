<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-light="warm">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#120b07">

    <title>{{ $book->name }} — Reading Room — {{ config('app.name', "Keats' Library Collection") }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700|playfair-display:500,600,700" rel="stylesheet" />

    @include('partials.appearance')

    @vite(['resources/css/app.css', 'resources/js/reader.js'])
</head>
<body class="reading-room">

    {{-- Ambient room: candle glow, wood grain, vignette. --}}
    <div class="room-glow" aria-hidden="true"></div>
    <div class="room-vignette" aria-hidden="true"></div>

    <header class="reader-bar">
        <a href="{{ route('catalog3d') }}" class="reader-back">
            <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M19 12H5" /><path d="m12 19-7-7 7-7" />
            </svg>
            <span class="reader-back__label">Catalog</span>
        </a>

        <div class="reader-heading">
            <h1>{{ $book->name }}</h1>
            <p>{{ $book->author }}</p>
        </div>

        <div class="reader-tools">
            <label class="sr-only" for="reader-chapter">Chapter</label>
            <select id="reader-chapter" class="reader-select" title="Chapter"></select>

            <div class="reader-font" role="group" aria-label="Text size">
                <button type="button" id="reader-smaller" aria-label="Smaller text" title="Smaller text"><span aria-hidden="true">A&minus;</span></button>
                <button type="button" id="reader-larger" aria-label="Larger text" title="Larger text"><span aria-hidden="true">A+</span></button>
            </div>
        </div>
    </header>

    <main class="reader-stage">
        <div class="reader-book" id="reader-book">
            <div class="book-page book-page--left" aria-hidden="true">
                <span class="page-folio" data-folio="left"></span>
            </div>
            <div class="book-page book-page--right" aria-hidden="true">
                <span class="page-folio" data-folio="right"></span>
            </div>

            {{-- Every chapter is paginated into columns that overflow to the
                 right; this viewport clips them and the flow is translated. --}}
            <div class="book-viewport" id="reader-viewport" tabindex="0" role="group" aria-label="Book text" aria-describedby="reader-keyboard-help">
                <article class="book-flow" id="reader-flow"></article>
            </div>
            <p id="reader-keyboard-help" class="sr-only">Use Left and Right Arrow, Page Up and Page Down, or the Previous and Next page buttons to turn pages.</p>

            <div class="book-spine" aria-hidden="true"></div>
            <div class="reader-turn-shade" aria-hidden="true"></div>
        </div>

        <div class="reader-status">
            <button type="button" id="reader-prev" class="reader-page-btn" aria-label="Previous page">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m15 18-6-6 6-6" />
                </svg>
            </button>

            <p id="reader-progress" class="reader-progress" aria-live="polite">Opening the book&hellip;</p>

            <button type="button" id="reader-next" class="reader-page-btn" aria-label="Next page">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m9 18 6-6-6-6" />
                </svg>
            </button>
        </div>
    </main>

    <button type="button" class="candle" id="candle" aria-label="Candlelight: warm. Tap to change.">
        <span class="candle-glow" aria-hidden="true"></span>
        <span class="candle-flame" aria-hidden="true"></span>
        <span class="candle-wick" aria-hidden="true"></span>
        <span class="candle-wax" aria-hidden="true"></span>
        <span class="candle-holder" aria-hidden="true"></span>
    </button>
    <p class="candle-hint" id="candle-hint">Tap the candle to change the light</p>

    {{-- Quiet provenance note: the text is public domain, sourced from a pack manifest. --}}
    <details class="reader-colophon">
        <summary title="Text: public domain. Source and license">
            <span class="reader-colophon__label reader-colophon__label--full">Text: public domain</span>
            <span class="reader-colophon__label reader-colophon__label--short">Credits</span>
        </summary>
        <div class="reader-colophon__panel">
            <p class="reader-colophon__license">{{ $manifest['license'] ?? 'Public domain' }}</p>
            @if (! empty($manifest['source']))
                <p class="reader-colophon__source">
                    Source:
                    @if (! empty($manifest['source_url']))
                        <a href="{{ $manifest['source_url'] }}" target="_blank" rel="noopener noreferrer">{{ $manifest['source'] }}</a>
                    @else
                        {{ $manifest['source'] }}
                    @endif
                </p>
            @endif
        </div>
    </details>

    <dialog id="reader-loading" class="reader-overlay" aria-label="Opening the book">
        <div class="reader-overlay__card">
            <span class="reader-spinner" aria-hidden="true"></span>
            <p role="status" aria-live="polite">Opening the book&hellip;</p>
        </div>
    </dialog>

    <dialog id="reader-error" class="reader-overlay" aria-labelledby="reader-error-title" closedby="none">
        <div class="reader-overlay__card">
            <p id="reader-error-title" class="reader-overlay__title">The pages would not turn.</p>
            <p id="reader-error-message" class="reader-overlay__text" role="alert">
                This book could not be opened just now.
            </p>
            <div class="reader-overlay__actions">
                <button type="button" id="reader-retry" class="reader-overlay__button" autofocus>Try again</button>
                <a href="{{ route('catalog3d') }}" class="reader-overlay__link">Back to the catalog</a>
            </div>
        </div>
    </dialog>

    @php
        $readerData = [
            'manifestUrl' => $manifestUrl,
            'bookId' => $book->id,
            'title' => $manifest['title'] ?? $book->name,
            'author' => $manifest['author'] ?? $book->author,
            'format' => $manifest['format'] ?? 'prose',
            'source' => $manifest['source'] ?? null,
            'sourceUrl' => $manifest['source_url'] ?? null,
            'license' => $manifest['license'] ?? null,
        ];
    @endphp

    <script id="reader-data" type="application/json">{!! json_encode($readerData, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
</body>
</html>
