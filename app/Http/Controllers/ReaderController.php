<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Support\EbookLibrary;

class ReaderController extends Controller
{
    /**
     * The reading room for a book that has an installed ebook pack.
     *
     * The chapter text itself is served as static files; this action only
     * renders the room and points it at the pack manifest.
     */
    public function show(Book $book)
    {
        $manifest = EbookLibrary::manifest($book->ebook_slug);

        abort_if($manifest === null, 404);

        return view('reader.show', [
            'book' => $book,
            'manifest' => $manifest,
            'manifestUrl' => EbookLibrary::manifestUrl($book->ebook_slug),
        ]);
    }
}
