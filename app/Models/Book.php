<?php

namespace App\Models;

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
        'author',
        'category_id',
        'copies',
        'is_active',
        'updated_at',
    ];
    // Relationship with Category
    public function category()
    {
        return $this->belongsTo(Category::class);
    }
    //with Transaction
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
}
