<?php

namespace App\Rules;

use App\Support\Isbn;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Accepts a blank ISBN and any legacy local code, but rejects a number that is
 * shaped like an ISBN and fails its check digit — the common transcription
 * error a scanner or a librarian makes.
 */
class IsbnCode implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || trim((string) $value) === '') {
            return;
        }

        $normalized = Isbn::normalize((string) $value);

        if (Isbn::looksLikeIsbn($normalized) && ! Isbn::isValid($normalized)) {
            $fail('This looks like an ISBN but its check digit is wrong. Re-check the digits printed under the barcode.');
        }
    }
}
