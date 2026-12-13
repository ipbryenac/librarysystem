@php
    $isAdmin = auth()->user()->isAdmin();
@endphp

<div class="space-y-6">
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Your Reading Room</h2>
                <p class="card-subtitle">These choices are saved in this browser and apply to every page you visit.</p>
            </div>
        </div>

        <div class="card-body">
            <form data-appearance-form class="space-y-7">
                <fieldset>
                    <legend class="section-label">Light &amp; Shadow</legend>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <label class="pref-option">
                            <input type="radio" name="theme" value="light">
                            <span>
                                <span class="pref-title">Parchment day</span>
                                <span class="pref-hint">Warm paper, sepia ink and brass trim.</span>
                            </span>
                        </label>
                        <label class="pref-option">
                            <input type="radio" name="theme" value="dark">
                            <span>
                                <span class="pref-title">After-hours</span>
                                <span class="pref-hint">Deep walnut shelves with low lamplight.</span>
                            </span>
                        </label>
                    </div>
                </fieldset>

                <fieldset>
                    <legend class="section-label">Texture &amp; Flourish</legend>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <label class="pref-option">
                            <input type="radio" name="texture" value="on">
                            <span>
                                <span class="pref-title">Paper grain</span>
                                <span class="pref-hint">Show the mottled parchment ground and card texture.</span>
                            </span>
                        </label>
                        <label class="pref-option">
                            <input type="radio" name="texture" value="off">
                            <span>
                                <span class="pref-title">Clean paper</span>
                                <span class="pref-hint">A flatter, quieter page for easier reading.</span>
                            </span>
                        </label>
                    </div>

                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <label class="pref-option">
                            <input type="radio" name="script" value="on">
                            <span>
                                <span class="pref-title">Cursive flourishes</span>
                                <span class="pref-hint">Signatures, quotes and the borrow leaf in script.</span>
                            </span>
                        </label>
                        <label class="pref-option">
                            <input type="radio" name="script" value="off">
                            <span>
                                <span class="pref-title">Plain lettering</span>
                                <span class="pref-hint">Swap script for a crisp serif throughout.</span>
                            </span>
                        </label>
                    </div>
                </fieldset>

                <fieldset>
                    <legend class="section-label">Reading Comfort</legend>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <label class="pref-option">
                            <input type="radio" name="textSize" value="normal">
                            <span>
                                <span class="pref-title">Standard text</span>
                                <span class="pref-hint">The default book-like size.</span>
                            </span>
                        </label>
                        <label class="pref-option">
                            <input type="radio" name="textSize" value="large">
                            <span>
                                <span class="pref-title">Larger text</span>
                                <span class="pref-hint">A little more room between the lines.</span>
                            </span>
                        </label>
                    </div>

                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <label class="pref-option">
                            <input type="radio" name="motion" value="full">
                            <span>
                                <span class="pref-title">Gentle motion</span>
                                <span class="pref-hint">Fades, shelf drift and page transitions.</span>
                            </span>
                        </label>
                        <label class="pref-option">
                            <input type="radio" name="motion" value="reduced">
                            <span>
                                <span class="pref-title">Still pages</span>
                                <span class="pref-hint">Reduce animation, including the 3D shelf drift.</span>
                            </span>
                        </label>
                    </div>
                </fieldset>
            </form>

            <div class="mt-7 flex flex-wrap items-center gap-2 border-t border-parchment-200 pt-5 dark:border-walnut-800">
                <button type="button" data-appearance-reset class="btn btn-secondary btn-sm">
                    Restore defaults
                </button>
                <p class="text-xs text-walnut-400 dark:text-walnut-300">
                    Changes apply immediately. Nothing leaves this device.
                </p>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Preview</h2>
        </div>
        <div class="card-body">
            <div class="rounded-lg border border-parchment-300 bg-parchment-50/70 p-5 dark:border-walnut-700 dark:bg-walnut-900/60">
                <p class="font-script text-2xl leading-none text-ink dark:text-parchment-50">Keats' Library</p>
                <h3 class="mt-3 font-serif text-lg font-semibold text-ink dark:text-parchment-50">A quiet corner of the collection</h3>
                <p class="mt-1.5 text-sm text-walnut-500 dark:text-walnut-200">
                    The shelves are arranged by subject, with the newest arrivals nearest the reading desk.
                    Ask a librarian if you would like a title held for you.
                </p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <span class="badge badge-success">6 of 8 available</span>
                    <span class="badge badge-warning">2 on loan</span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        var form = document.querySelector('[data-appearance-form]');
        if (!form) return;

        var root = document.documentElement;
        var defaults = { theme: 'light', texture: 'on', script: 'on', textSize: 'normal', motion: 'full' };

        function read() {
            try {
                return Object.assign({}, defaults, JSON.parse(localStorage.getItem('appearance') || '{}'));
            } catch (e) {
                return Object.assign({}, defaults);
            }
        }

        function apply(prefs) {
            root.dataset.texture = prefs.texture === 'off' ? 'off' : '';
            root.dataset.script = prefs.script === 'off' ? 'off' : '';
            root.dataset.textSize = prefs.textSize === 'large' ? 'large' : '';
            root.dataset.motion = prefs.motion === 'reduced' ? 'reduced' : '';
            root.classList.toggle('dark', prefs.theme === 'dark');

            localStorage.setItem('appearance', JSON.stringify(prefs));
            localStorage.setItem('theme', prefs.theme === 'dark' ? 'dark' : 'light');
        }

        function fill(prefs) {
            ['theme', 'texture', 'script', 'textSize', 'motion'].forEach(function (key) {
                var input = form.querySelector('input[name="' + key + '"][value="' + prefs[key] + '"]');
                if (input) input.checked = true;
            });
        }

        function current() {
            var prefs = {};
            ['theme', 'texture', 'script', 'textSize', 'motion'].forEach(function (key) {
                var checked = form.querySelector('input[name="' + key + '"]:checked');
                prefs[key] = checked ? checked.value : defaults[key];
            });
            return prefs;
        }

        fill(read());

        form.addEventListener('change', function () {
            apply(current());
        });

        var reset = document.querySelector('[data-appearance-reset]');
        if (reset) {
            reset.addEventListener('click', function () {
                fill(defaults);
                apply(defaults);
            });
        }
    })();
</script>
