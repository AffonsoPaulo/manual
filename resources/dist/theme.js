/* Applies the theme chosen by the reader before the page is painted. */
(function () {
    try {
        var theme = localStorage.getItem('manual-theme');
        if (theme === 'light' || theme === 'dark') { document.documentElement.setAttribute('data-theme', theme); }
    } catch (e) { /* Storage may be blocked: the default theme applies. */ }
}());
