// Runs before the page is drawn, so that it never flashes in the wrong colours.
(function () {
    var saved = null;
    try { saved = localStorage.getItem('darkMode'); } catch (e) { /* storage is off */ }
    var dark = saved ? saved === 'enabled' : matchMedia('(prefers-color-scheme: dark)').matches;
    document.documentElement.dataset.theme = dark ? 'dark' : 'light';
})();
