// The light or dark theme: the visitor's last choice, else the one of their
// computer. Loaded in the <head> without defer, so the page is never drawn in
// the wrong colours first. Bootstrap and style.css read data-bs-theme.
(function () {
    var root = document.documentElement;
    var system = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    root.setAttribute('data-bs-theme', localStorage.getItem('theme') || system);

    document.addEventListener('click', function (event) {
        if (!event.target.closest('[data-theme-toggle]')) {
            return;
        }
        var theme = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
        localStorage.setItem('theme', theme);
        root.setAttribute('data-bs-theme', theme);
        // Charts are drawn with the colours read when the page opened.
        if (document.querySelector('canvas')) {
            window.location.reload();
        }
    });
}());
