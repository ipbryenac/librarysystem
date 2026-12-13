<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reservation extends Model
{
    use HasFactory;

    protected $table = 'reservations';

    protected $fillable = [
        'res_no',
        'student_id',
        'book_id',
        'loan_length',
        'custom_days',
        'pickup_at',
        'qr_token',
        'status',
        'completed_by',
        'completed_transaction_id',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'pickup_at' => 'datetime',
            'expires_at' => 'datetime',
            'loan_length' => 'integer',
            'custom_days' => 'integer',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'completed_transaction_id');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function isExpired(): bool
    {
        return $this->status === 'pending' && now()->gt($this->expires_at);
    }

    public function effectiveLoanDays(): int
    {
        return $this->loan_length === 255 ? ($this->custom_days ?? 14) : $this->loan_length;
    }

    public function computedDueDate(): Carbon
    {
        return now()->addDays($this->effectiveLoanDays());
    }

    public function verificationUrl(): string
    {
        return route('reservation.verify', ['token' => $this->qr_token]);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'Pending',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
            'expired' => 'Expired',
            default => ucfirst($this->status),
        };
    }

    public function getLoanLengthLabelAttribute(): string
    {
        if ($this->loan_length === 255) {
            return 'Custom ('.($this->custom_days ?? '?').' days)';
        }

        return $this->loan_length.' days';
    }

    /**
     * Human label for the pickup slot: includes the time when the student
     * picked one, date-only for the "any time that day" (end-of-day) default.
     */
    public function getPickupLabelAttribute(): string
    {
        if (! $this->pickup_at) {
            return '—';
        }

        $isEndOfDay = $this->pickup_at->hour === 23 && $this->pickup_at->minute === 59;

        return $isEndOfDay
            ? $this->pickup_at->format('M d, Y')
            : $this->pickup_at->format('M d, Y h:i A');
    }
}
