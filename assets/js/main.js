// Mobile menus, show/hide password, forms, live search, and the five-minute session limit.
(function () {
    'use strict';

    // ---------- Menus on small screens ----------
    document.querySelectorAll('[data-menu]').forEach(function (button) {
        const menu = document.getElementById(button.dataset.menu);
        const openLabel = button.getAttribute('aria-label');

        function setOpen(open) {
            menu.classList.toggle('is-open', open);
            button.setAttribute('aria-expanded', String(open));
            button.setAttribute('aria-label', open ? openLabel.replace('Open', 'Close') : openLabel);
        }

        button.addEventListener('click', function () {
            setOpen(!menu.classList.contains('is-open'));
        });
        menu.addEventListener('click', function (event) {
            if (event.target.closest('a')) setOpen(false);
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && menu.classList.contains('is-open')) {
                setOpen(false);
                button.focus();
            }
        });
    });

    // ---------- Show or hide a password ----------
    document.querySelectorAll('.password-toggle').forEach(function (button) {
        const input = button.parentElement.querySelector('input');
        button.addEventListener('click', function () {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(show));
        });
    });

    // ---------- Forms: ask before deleting, and send only once ----------
    document.querySelectorAll('form[method="post"]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            const question = form.dataset.confirm;
            if (form.dataset.sent || (question && !window.confirm(question))) {
                event.preventDefault();
                return;
            }
            form.dataset.sent = 'yes';
        });
        // The browser's Back button can show the page again as it was.
        window.addEventListener('pageshow', function () { delete form.dataset.sent; });
    });

    // ---------- Reset button that empties the form ----------
    // A normal reset brings back the values the page was opened with. After an
    // error these are the values the user typed, so this empties the fields instead.
    document.querySelectorAll('form[data-clear-on-reset]').forEach(function (form) {
        form.addEventListener('reset', function (event) {
            event.preventDefault();
            form.querySelectorAll('input:not([type="hidden"]):not(:disabled), select, textarea').forEach(function (field) {
                field.value = '';
                field.removeAttribute('aria-invalid');
                field.removeAttribute('aria-describedby');
            });
            form.querySelectorAll('.password-toggle[aria-pressed="true"]').forEach(function (button) {
                button.click(); // hide the password again
            });
            form.querySelectorAll('.has-error').forEach(function (field) {
                field.classList.remove('has-error');
                field.querySelector('.field-note').remove();
            });
            form.parentElement.querySelectorAll('.alert').forEach(function (alert) { alert.remove(); });
            form.querySelector('input:not([type="hidden"]):not(:disabled)').focus();
        });
    });

    // ---------- Search results that update while typing ----------
    document.querySelectorAll('[data-live-results]').forEach(function (form) {
        const resultsId = form.dataset.liveResults;
        let timer = null;
        let request = null;

        function update() {
            clearTimeout(timer);
            if (request) request.abort();
            request = new AbortController();

            const query = new URLSearchParams(new FormData(form));
            const address = window.location.pathname + '?' + query;

            fetch(address, { signal: request.signal })
                .then(function (response) { return response.text(); })
                .then(function (html) {
                    const results = new DOMParser().parseFromString(html, 'text/html').getElementById(resultsId);
                    if (!results) { // for example, the session has ended
                        window.location.reload();
                        return;
                    }
                    document.getElementById(resultsId).replaceWith(results);
                    window.history.replaceState(null, '', address);
                })
                .catch(function (error) {
                    if (error.name !== 'AbortError') form.submit();
                });
        }

        form.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(update, 300);
        });
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            update();
        });
    });

    // ---------- Session limit ----------
    // The server decides when the session ends. This warns the user first,
    // and tells the server when the user is active without changing page.
    const page = document.body.dataset;
    if (!page.sessionUrl) return;

    const warningSeconds = Number(page.warningSeconds);
    let endsAt = Date.now() + Number(page.secondsLeft) * 1000;
    let lastReport = Date.now();
    let busy = false;
    let warning = null;

    function removeWarning() {
        if (warning) warning.remove();
        warning = null;
    }

    function showWarning() {
        if (warning) return;
        warning = document.createElement('div');
        warning.className = 'session-warning';
        warning.setAttribute('role', 'alert');

        const text = document.createElement('p');
        text.textContent = 'You will be logged out in less than a minute because of inactivity.';
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'button';
        button.textContent = 'Stay logged in';
        button.addEventListener('click', function () { askServer('POST'); });

        warning.append(text, button);
        document.body.append(warning);
    }

    function askServer(method) {
        if (busy) return;
        busy = true;
        fetch(page.sessionUrl, { method: method, cache: 'no-store' })
            .then(function (response) { return response.json(); })
            .then(function (data) {
                if (data.secondsLeft <= 0) {
                    window.location.href = page.loginUrl;
                    return;
                }
                endsAt = Date.now() + data.secondsLeft * 1000;
                if (data.secondsLeft > warningSeconds) removeWarning();
                else showWarning();
            })
            .catch(function () { /* No connection: the next check tries again. */ })
            .finally(function () { busy = false; });
    }

    ['keydown', 'pointerdown', 'input'].forEach(function (type) {
        document.addEventListener(type, function () {
            // At most one report every 30 seconds, or at once when the warning is open.
            if (warning || Date.now() - lastReport > 30000) {
                lastReport = Date.now();
                askServer('POST');
            }
        });
    });

    setInterval(function () {
        const secondsLeft = (endsAt - Date.now()) / 1000;
        // Ask before warning: another tab may have kept the session alive.
        if (secondsLeft < -1 || (secondsLeft <= warningSeconds && !warning)) {
            askServer('GET');
        }
    }, 1000);
})();
