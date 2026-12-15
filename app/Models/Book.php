<?php

namespace App\Models;

use App\Support\EbookLibrary;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Book extends Model
{
    use HasFactory, SoftDeletes;

    const CREATED_AT = 'date_added';

    const UPDATED_AT = 'updated_at';

    protected $fillable = [
        'name',
        'isbn',
        'isbn_country',
        'author',
        'publisher',
        'published_year',
        'pages',
        'language',
        'book_type',
        'ebook_slug',
        'cover_url',
        'category_id',
        'copies',
        'is_active',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'published_year' => 'integer',
            'pages' => 'integer',
        ];
    }

    // Relationship with Category
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    // with Transaction
    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'book_id');
    }

    public function activeTransactions()
    {
        return $this->hasMany(Transaction::class, 'book_id')->whereNull('return_date');
    }

    /**
     * Number of copies currently out on loan.
     */
    public function activeLoansCount(): int
    {
        if (array_key_exists('active_transactions_count', $this->attributes)) {
            return (int) $this->attributes['active_transactions_count'];
        }

        return (int) $this->activeTransactions()->count();
    }

    /**
     * Copies on the shelf right now (never negative, even if the recorded
     * copy count was lowered below the number of open loans).
     */
    public function availableCopies(): int
    {
        return max(0, (int) $this->copies - $this->activeLoansCount());
    }

    public function isBorrowed(): bool
    {
        return $this->availableCopies() === 0;
    }

    /**
     * True when the title can be checked out: active and at least one copy
     * is not already with a borrower.
     */
    public function isAvailableForBorrowing(): bool
    {
        return (bool) $this->is_active && $this->availableCopies() > 0;
    }

    /**
     * True when an online-reading pack is installed for this title.
     */
    public function hasEbook(): bool
    {
        return EbookLibrary::exists($this->ebook_slug);
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class, 'book_id');
    }

    public function pendingReservations()
    {
        return $this->hasMany(Reservation::class, 'book_id')
            ->where('status', 'pending')
            ->where('expires_at', '>', now());
    }

    /**
     * Number of copies currently held by pending reservations.
     */
    public function pendingHoldsCount(): int
    {
        if (array_key_exists('pending_reservations_count', $this->attributes)) {
            return (int) $this->attributes['pending_reservations_count'];
        }

        return (int) $this->pendingReservations()->count();
    }

    /**
     * Copies available for new reservations (physical copies minus active loans minus pending holds).
     * Never negative.
     */
    public function availableForReservation(): int
    {
        return max(0, $this->availableCopies() - $this->pendingHoldsCount());
    }

    /**
     * True when at least one copy can be reserved.
     */
    public function isAvailableForReservation(): bool
    {
        return (bool) $this->is_active && $this->availableForReservation() > 0;
    }

    /**
     * True when the title has pending reservations by the given student.
     */
    public function hasPendingReservationBy(int $studentId): bool
    {
        return $this->pendingReservations()->where('student_id', $studentId)->exists();
    }
}
