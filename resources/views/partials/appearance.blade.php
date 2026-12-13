{{--
    Reader appearance boot: runs before paint so the saved paper texture,
    script flourishes, text size, motion preference and day/night theme are
    applied without a flash. Preferences live in localStorage `appearance`
    (written by resources/views/settings/_form.blade.php).
--}}
<script>
    (function () {
        try {
            var prefs = JSON.parse(localStorage.getItem('appearance') || '{}');
            var root = document.documentElement;

            if (prefs.texture === 'off') root.dataset.texture = 'off';
            if (prefs.script === 'off') root.dataset.script = 'off';
            if (prefs.textSize === 'large') root.dataset.textSize = 'large';
            if (prefs.motion === 'reduced') root.dataset.motion = 'reduced';

            if (prefs.theme === 'dark' || (!prefs.theme && localStorage.getItem('theme') === 'dark')) {
                root.classList.add('dark');
            } else if (prefs.theme === 'light') {
                root.classList.remove('dark');
            }
        } catch (e) {
            /* localStorage unavailable — keep the parchment defaults. */
        }
    })();
</script>
