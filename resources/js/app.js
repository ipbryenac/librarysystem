import Alpine from 'alpinejs';

// Parchment borrow dialog (student portal + 3D catalog).
import './borrow';

// Parchment confirmation dialog (replaces native confirm() boxes).
import './parchment-confirm';

// Camera / upload scanner for the registration document.
import './document-scanner';


/**
 * Light / dark theme toggle ("day library" / "night library").
 * The initial class is applied by an inline <head> script in each layout to
 * avoid a flash; this component only handles switching + persistence.
 */
Alpine.data('theme', () => ({
    dark: document.documentElement.classList.contains('dark'),
    setTheme(dark) {
        this.dark = dark;
        document.documentElement.classList.toggle('dark', dark);
        localStorage.setItem('theme', dark ? 'dark' : 'light');

        // Keep the Settings page in sync with the topbar toggle.
        try {
            const prefs = JSON.parse(localStorage.getItem('appearance') || '{}');
            prefs.theme = dark ? 'dark' : 'light';
            localStorage.setItem('appearance', JSON.stringify(prefs));
        } catch {
            /* ignore malformed prefs */
        }
    },
    toggle() {
        this.setTheme(!this.dark);
    },
}));

/** Generic click-outside dropdown (profile menu, mobile search). */
Alpine.data('dropdown', () => ({
    open: false,
    toggle() {
        this.open = !this.open;
    },
    close() {
        this.open = false;
    },
}));

/** Shared UI state: the admin sidebar drawer on small screens. */
Alpine.store('ui', {
    sidebarOpen: false,
});

// If the viewport grows to the desktop breakpoint while the drawer is open,
// close it — otherwise its body scroll lock would freeze the desktop page.
const desktopViewport = window.matchMedia('(min-width: 1024px)');
const closeDrawerOnDesktop = () => {
    if (desktopViewport.matches) {
        Alpine.store('ui').sidebarOpen = false;
    }
};
desktopViewport.addEventListener('change', closeDrawerOnDesktop);

window.Alpine = Alpine;

Alpine.start();
closeDrawerOnDesktop();
