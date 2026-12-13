<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Student extends Model
{
    //
    use HasFactory;

    protected $fillable = [
        'user_id',
        'student_id',
        'firstname',
        'lastname',
        'middlename',
        'email',
        'course',
        'year_level',
        'document_path',
        'document_name',
        'document_mime',
        'document_size',
        'verification_status',
        'verified_at',
        'verified_by',
        'verification_note',
    ];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
        ];
    }

    // relationship with User
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // relationship with Transaction
    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    // relationship with Reservation
    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }

    public function pendingReservations()
    {
        return $this->hasMany(Reservation::class)->where('status', 'pending');
    }

    public function hasRegistrationDocument(): bool
    {
        return filled($this->document_path);
    }

    /**
     * Remove the private identity document when the profile is deleted.
     */
    public function deleteRegistrationDocument(): void
    {
        if ($this->hasRegistrationDocument()) {
            Storage::disk('local')->delete($this->document_path);
        }
    }

    /**
     * A verified self-registered reader who changes their identity details
     * must be reviewed again against the uploaded document.
     */
    public function resetVerificationForIdentityChange(): void
    {
        if (! $this->hasRegistrationDocument()) {
            return;
        }

        $this->update([
            'verification_status' => 'pending',
            'verified_at' => null,
            'verified_by' => null,
            'verification_note' => 'Identity details changed; librarian re-review required.',
        ]);
    }

    public function isVerified(): bool
    {
        return $this->verification_status === 'verified';
    }

    public function isPendingVerification(): bool
    {
        return $this->verification_status === 'pending';
    }

    public function isRejected(): bool
    {
        return $this->verification_status === 'rejected';
    }

    public function isDocumentImage(): bool
    {
        return $this->document_mime !== null
            && str_starts_with((string) $this->document_mime, 'image/');
    }
}
