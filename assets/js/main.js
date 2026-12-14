(function () {
    'use strict';

    const savedTheme = localStorage.getItem('medibook-theme');
    if (savedTheme === 'dark') document.documentElement.dataset.theme = 'dark';

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'btn btn-sm btn-outline-primary position-fixed bottom-0 end-0 m-3';
    button.setAttribute('aria-label', 'Toggle color theme');
    button.innerHTML = '<i class="bi bi-moon-stars"></i>';
    button.addEventListener('click', function () {
        const dark = document.documentElement.dataset.theme === 'dark';
        document.documentElement.dataset.theme = dark ? 'light' : 'dark';
        localStorage.setItem('medibook-theme', dark ? 'light' : 'dark');
        button.innerHTML = dark ? '<i class="bi bi-moon-stars"></i>' : '<i class="bi bi-sun"></i>';
    });
    document.body.appendChild(button);
})();
