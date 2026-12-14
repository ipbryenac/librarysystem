<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    /** Overdue fine charged per day per book, in Philippine pesos. */
    public const FINE_PER_DAY = 10.00;

    //
    use HasFactory;

    protected $table = 'transaction';

    protected $fillable = [
        'txn_no',
        'student_id',
        'book_id',
        'date_borrowed',
        'by',
        'date_added',
        'due_date',
        'return_date',
    ];

    protected function casts(): array
    {
        return [
            'date_borrowed' => 'datetime',
            'due_date' => 'date',
            'return_date' => 'datetime',
            'date_added' => 'datetime',
        ];
    }

    // relationship with student
    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    // with book
    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    // the reservation that produced this loan (if it came through the request flow)
    public function reservation()
    {
        return $this->hasOne(Reservation::class, 'completed_transaction_id');
    }

    public function isReturned(): bool
    {
        return $this->return_date !== null;
    }

    public function isOverdue(): bool
    {
        // The due date is the final day of the loan: a book returned or seen
        // on its due date is still on time; it only becomes overdue the day
        // after (matching the `< today` filters used in the register).
        return ! $this->isReturned()
            && $this->due_date !== null
            && $this->due_date->lt(today());
    }

    /**
     * Whole days past the due date — measured to the return date for
     * returned loans, or to today while the book is still out.
     */
    public function overdueDays(): int
    {
        if ($this->due_date === null) {
            return 0;
        }

        $due = $this->due_date->copy()->startOfDay();
        $reference = $this->return_date
            ? $this->return_date->copy()->startOfDay()
            : now()->startOfDay();

        return $reference->greaterThan($due)
            ? (int) $due->diffInDays($reference)
            : 0;
    }

    /** Total overdue fine in pesos (days overdue × daily rate). */
    public function fineAmount(): float
    {
        return $this->overdueDays() * self::FINE_PER_DAY;
    }

    /** The fine formatted for display, e.g. "₱30.00". */
    public function formattedFine(): string
    {
        return '₱'.number_format($this->fineAmount(), 2);
    }

    public function getStatusAttribute(): string
    {
        if ($this->isReturned()) {
            return 'Returned';
        }

        return $this->isOverdue() ? 'Overdue' : 'Borrowed';
    }
}
