@if (auth()->check())
    {{--
        Parchment confirmation dialog — replaces the browser's native
        confirm() box. Any form carrying data-confirm="message" (and an
        optional data-confirm-ok="label") is intercepted by
        resources/js/parchment-confirm.js (loaded with app.js) and only
        submitted when the reader confirms here.
    --}}
    <div id="parchment-confirm" class="parchment-backdrop" hidden>
        <div class="parchment-dialog" role="alertdialog" aria-modal="true" aria-labelledby="parchment-confirm-title">
            <button type="button" class="dialog-close" data-confirm-close aria-label="Close">&times;</button>

            <p class="dialog-kicker">At the Desk</p>
            <h2 id="parchment-confirm-title">Please confirm</h2>
            <p class="dialog-lede" data-confirm-message></p>

            <div class="dialog-rule" aria-hidden="true"></div>

            <div class="mt-5 flex items-center justify-between gap-3">
                <button type="button" class="btn-cancel" data-confirm-cancel>Never mind</button>
                <button type="button" class="btn-submit" data-confirm-ok>Confirm</button>
            </div>
        </div>
    </div>
@endif
