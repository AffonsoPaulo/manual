/* Applies the choices of the reader before the page is painted. */
(function () {
    var root = document.documentElement;

    function apply(key, attribute, accepted) {
        var value = localStorage.getItem(key);
        if (accepted.indexOf(value) !== -1) { root.setAttribute(attribute, value); }
    }

    root.setAttribute('data-default-theme', root.getAttribute('data-theme') || '');
    root.setAttribute('data-script', '');

    try {
        if (!document.currentScript.hasAttribute('data-no-theme')) {
            apply('manual-theme', 'data-theme', ['light', 'dark']);
            if (localStorage.getItem('manual-theme') === 'system') { root.removeAttribute('data-theme'); }
        }
        apply('manual-menu', 'data-menu', ['closed']);
        apply('manual-width', 'data-width', ['wide', 'centered']);
        apply('manual-text-size', 'data-text-size', ['small', 'large']);
    } catch (e) { /* Storage may be blocked: the choices of the manual apply. */ }
}());
