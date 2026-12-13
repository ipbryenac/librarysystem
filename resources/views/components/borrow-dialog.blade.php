@props(['action' => null])

@if (auth()->check() && auth()->user()->isStudent())
    {{--
        Vintage reservation dialog — a loose parchment leaf that replaces the
        browser's grey confirm() box. Opened by any element carrying
        data-borrow-trigger + data-book-id/data-book-title; behaviour lives in
        resources/js/borrow.js (loaded with app.js and the 3D catalog).
    --}}
    <div id="borrow-dialog" class="parchment-backdrop" hidden>
        <div class="parchment-dialog" role="dialog" aria-modal="true" aria-labelledby="borrow-dialog-title">
            <button type="button" class="dialog-close" data-borrow-close aria-label="Close">&times;</button>

            <p class="dialog-kicker">Borrowing Desk</p>
            <h2 id="borrow-dialog-title">Request to Borrow</h2>
            <p class="dialog-lede">
                &ldquo;<span data-borrow-book-title>this book</span>&rdquo; is available. Choose a loan length and when you can pick it up.
            </p>

            <div class="dialog-rule" aria-hidden="true"></div>

            <form method="POST" action="{{ $action ?? route('student.reservation.store') }}" data-borrow-form>
                @csrf
                <input type="hidden" name="book_id" value="">

                <fieldset>
                    <legend class="mb-2 text-sm font-semibold text-[#5a3d1e]">
                        How long would you like to borrow it?
                    </legend>

                    <div class="grid grid-cols-2 gap-2">
                        <label class="loan-option">
                            <input type="radio" name="loan_length" value="7">
                            <span>
                                <span class="loan-option-label">7 days</span>
                                <span class="loan-option-hint">A quick read</span>
                            </span>
                        </label>

                        <label class="loan-option">
                            <input type="radio" name="loan_length" value="14" checked>
                            <span>
                                <span class="loan-option-label">14 days</span>
                                <span class="loan-option-hint">The usual loan</span>
                            </span>
                        </label>

                        <label class="loan-option">
                            <input type="radio" name="loan_length" value="21">
                            <span>
                                <span class="loan-option-label">21 days</span>
                                <span class="loan-option-hint">A longer stay</span>
                            </span>
                        </label>

                        <label class="loan-option">
                            <input type="radio" name="loan_length" value="custom">
                            <span>
                                <span class="loan-option-label">Custom</span>
                                <span class="loan-option-hint">Choose your own</span>
                            </span>
                        </label>
                    </div>

                    <div class="mt-3 hidden items-center gap-2" data-borrow-custom>
                        <label for="borrow-custom-days" class="text-sm text-[#71552f]">Days</label>
                        <input id="borrow-custom-days" type="number" name="custom_days"
                            min="1" max="90" step="1" inputmode="numeric" placeholder="e.g. 30"
                            class="input w-28">
                        <span class="text-xs text-[#8a6a3e]">1&ndash;90 days</span>
                    </div>
                </fieldset>

                <fieldset class="mt-4">
                    <legend class="mb-2 text-sm font-semibold text-[#5a3d1e]">
                        When can you pick it up?
                    </legend>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="borrow-pickup-date" class="label">Date <span class="text-burgundy-500">*</span></label>
                            <input type="date" id="borrow-pickup-date" name="pickup_at"
                                min="{{ now()->toDateString() }}"
                                class="input w-full"
                                required>
                        </div>
                        <div>
                            <label for="borrow-pickup-time" class="label">Time (optional)</label>
                            <input type="time" id="borrow-pickup-time" name="pickup_time"
                                class="input w-full"
                                min="08:00" max="17:00" step="900">
                        </div>
                    </div>
                    <p class="mt-1 text-xs text-[#8a6a3e]">
                        The book will be held for 48 hours after your chosen pickup date.
                    </p>
                </fieldset>

                <p class="dialog-due mt-4">
                    Due back on <strong data-borrow-due>&mdash;</strong>
                </p>
                <p class="mt-1 text-xs text-[#8a6a3e]">
                    Estimated from your pickup date &mdash; the loan period starts when the librarian checks the book out at the desk.
                </p>

                <div class="mt-5 flex items-center justify-between gap-3">
                    <button type="button" class="btn-cancel" data-borrow-close>Never mind</button>
                    <button type="submit" class="btn-submit">
                        Request Book
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif