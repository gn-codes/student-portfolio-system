// Loaded in <head> so the saved theme applies before the page is drawn. Preferences stay in this browser.
(function () {
    const root = document.documentElement;
    const media = window.matchMedia('(prefers-color-scheme: dark)');
    const read = (key) => { try { return localStorage.getItem(key); } catch (e) { return null; } };
    const write = (key, value) => { try { localStorage.setItem(key, value); } catch (e) { /* storage blocked */ } };
    let choice = ['light', 'dark', 'system'].includes(read('theme')) ? read('theme') : 'system';

    const apply = () => root.setAttribute('data-bs-theme', choice === 'system' ? (media.matches ? 'dark' : 'light') : choice);

    apply();
    media.addEventListener('change', apply);
    if (read('sidebar') === 'mini') root.classList.add('sidebar-mini');

    window.preferences = {
        theme: () => choice,
        setTheme: (value) => { choice = value; write('theme', value); apply(); },
        toggleSidebar: () => write('sidebar', root.classList.toggle('sidebar-mini') ? 'mini' : 'full'),
    };
})();
