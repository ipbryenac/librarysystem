<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Support\Isbn;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Resolves an ISBN to catalog metadata for the Add/Edit Book forms.
 *
 * The lookup runs on the server so the browser never has to deal with CORS,
 * and so the same code can report the registration group (the national ISBN
 * agency that issued the number) alongside the bibliographic details.
 */
class BookLookupController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $isbn = Isbn::normalize((string) $request->query('isbn', ''));
        $ignoreId = (int) $request->query('ignore', 0);

        if ($isbn === null) {
            return response()->json([
                'isbn' => null,
                'valid' => false,
                'exists' => false,
                'found' => false,
                'registration' => null,
                'message' => 'Enter or scan an ISBN first.',
            ]);
        }

        $valid = Isbn::isValid($isbn);

        $duplicate = Book::withTrashed()
            ->where('isbn', $isbn)
            ->when($ignoreId > 0, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->first();

        $payload = [
            'isbn' => $isbn,
            'valid' => $valid,
            'exists' => $duplicate !== null,
            'found' => false,
            'registration' => Isbn::registration($isbn),
            'book' => null,
            'message' => '',
        ];

        if ($duplicate !== null) {
            $payload['message'] = 'This ISBN is already cataloged as “'.$duplicate->name.'”.';

            return response()->json($payload);
        }

        // A malformed check digit cannot match a real registration, so stop
        // before calling any external service.
        if (! $valid) {
            $payload['message'] = 'That ISBN fails its check digit — re-check the digits under the barcode.';

            return response()->json($payload);
        }

        try {
            $metadata = $this->fromOpenLibrary($isbn) ?? $this->fromGoogleBooks($isbn);
        } catch (ConnectionException) {
            $payload['message'] = 'The lookup service is unreachable right now — fill the details in manually.';

            return response()->json($payload);
        } catch (\Throwable) {
            $metadata = null;
        }

        if ($metadata === null) {
            $payload['message'] = 'No published record found for this ISBN — you can still enter it manually.';

            return response()->json($payload);
        }

        $payload['found'] = true;
        $payload['book'] = $metadata;
        $payload['message'] = 'Details found. Check them before saving.';

        return response()->json($payload);
    }

    /**
     * @return array{title: ?string, author: ?string, publisher: ?string, published_year: ?int, pages: ?int, language: ?string, cover_url: ?string}|null
     */
    private function fromOpenLibrary(string $isbn): ?array
    {
        $response = Http::timeout(6)
            ->withHeaders(['User-Agent' => config('app.name').' catalog lookup'])
            ->acceptJson()
            ->get('https://openlibrary.org/api/books', [
                'bibkeys' => 'ISBN:'.$isbn,
                'format' => 'json',
                'jscmd' => 'data',
            ]);

        if (! $response->successful()) {
            return null;
        }

        $entry = $response->json('ISBN:'.$isbn);

        if (! is_array($entry) || empty($entry['title'])) {
            return null;
        }

        return [
            'title' => $this->clean($entry['title'] ?? null),
            'author' => $this->clean($entry['authors'][0]['name'] ?? null),
            'publisher' => $this->clean($entry['publishers'][0]['name'] ?? null),
            'published_year' => $this->year($entry['publish_date'] ?? null),
            'pages' => $this->integer($entry['number_of_pages'] ?? null),
            'language' => null,
            'cover_url' => $this->clean($entry['cover']['medium'] ?? $entry['cover']['small'] ?? null),
        ];
    }

    /**
     * @return array{title: ?string, author: ?string, publisher: ?string, published_year: ?int, pages: ?int, language: ?string, cover_url: ?string}|null
     */
    private function fromGoogleBooks(string $isbn): ?array
    {
        $response = Http::timeout(6)
            ->acceptJson()
            ->get('https://www.googleapis.com/books/v1/volumes', [
                'q' => 'isbn:'.$isbn,
                'maxResults' => 1,
            ]);

        if (! $response->successful()) {
            return null;
        }

        $info = $response->json('items.0.volumeInfo');

        if (! is_array($info) || empty($info['title'])) {
            return null;
        }

        $authors = is_array($info['authors'] ?? null) ? implode(', ', $info['authors']) : null;
        $thumbnail = $info['imageLinks']['thumbnail'] ?? null;

        return [
            'title' => $this->clean($info['title'] ?? null),
            'author' => $this->clean($authors),
            'publisher' => $this->clean($info['publisher'] ?? null),
            'published_year' => $this->year($info['publishedDate'] ?? null),
            'pages' => $this->integer($info['pageCount'] ?? null),
            'language' => $this->clean($info['language'] ?? null),
            'cover_url' => $thumbnail === null ? null : str_replace('http://', 'https://', $thumbnail),
        ];
    }

    private function clean(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : Str::limit($value, 255, '');
    }

    private function year(mixed $value): ?int
    {
        if (! is_string($value) || ! preg_match('/(\d{4})/', $value, $matches)) {
            return null;
        }

        $year = (int) $matches[1];

        return $year >= 1400 && $year <= (int) date('Y') + 1 ? $year : null;
    }

    private function integer(mixed $value): ?int
    {
        if (! is_numeric($value)) {
            return null;
        }

        $number = (int) $value;

        return $number > 0 ? $number : null;
    }
}
