<?php

use App\Models\Book;
use App\Models\Reservation;
use App\Models\Transaction;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;

return new class extends Migration
{
    /**
     * Collapse records that were catalogued twice for the same title.
     *
     * Online availability now lives on the book itself (`ebook_slug`), so a
     * title must be a single record: one shelf copy, one catalogue entry and,
     * when available, one reading room. This keeps every borrow and hold
     * attached to the record readers and librarians actually see.
     */
    public function up(): void
    {
        Book::withTrashed()
            ->selectRaw('LOWER(TRIM(name)) as duplicate_name, LOWER(TRIM(author)) as duplicate_author')
            ->groupBy('duplicate_name', 'duplicate_author')
            ->havingRaw('COUNT(*) > 1')
            ->get()
            ->each(function (Book $group): void {
                $books = Book::withTrashed()
                    ->whereRaw('LOWER(TRIM(name)) = ?', [$group->duplicate_name])
                    ->whereRaw('LOWER(TRIM(author)) = ?', [$group->duplicate_author])
                    ->get();

                $survivor = $this->survivor($books);

                if ($survivor === null) {
                    return;
                }

                $slug = $books->pluck('ebook_slug')->filter()->first();

                if ($slug !== null && $survivor->ebook_slug === null) {
                    $survivor->forceFill(['ebook_slug' => $slug])->save();
                }

                $duplicateIds = $books
                    ->pluck('id')
                    ->reject(fn (int $id) => $id === $survivor->id)
                    ->values();

                Transaction::query()
                    ->whereIn('book_id', $duplicateIds)
                    ->update(['book_id' => $survivor->id]);

                Reservation::query()
                    ->whereIn('book_id', $duplicateIds)
                    ->update(['book_id' => $survivor->id]);

                Book::withTrashed()->whereIn('id', $duplicateIds)->forceDelete();
            });
    }

    /**
     * Keep the record with the most activity, preferring a catalogued ISBN
     * over a demo placeholder, and make sure the online edition is preserved.
     *
     * @param  Collection<int, Book>  $books
     */
    private function survivor(Collection $books): ?Book
    {
        return $books->sortByDesc(fn (Book $book): array => [
            $book->transactions()->count() + $book->reservations()->count(),
            str_starts_with((string) $book->isbn, 'ISBN-') ? 0 : 1,
            $book->ebook_slug === null ? 0 : 1,
            -$book->id,
        ])->first();
    }

    public function down(): void
    {
        // Merged duplicates cannot be restored.
    }
};
