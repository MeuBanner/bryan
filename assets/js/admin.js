(function () {
    'use strict';

    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    var csrfToken = csrfMeta ? csrfMeta.content : '';

    function toast(message, type) {
        var stack = document.getElementById('toast-stack');
        if (!stack || !message) return;

        var el = document.createElement('div');
        el.className = 'toast toast-' + (type === 'error' ? 'error' : 'success');
        el.textContent = message;
        stack.appendChild(el);

        requestAnimationFrame(function () { el.classList.add('show'); });

        setTimeout(function () {
            el.classList.remove('show');
            setTimeout(function () { el.remove(); }, 250);
        }, 2600);
    }

    function setLoading(form, loading) {
        var btn = form.querySelector('button[type="submit"]');
        if (!btn) return;
        btn.disabled = loading;
        btn.classList.toggle('is-loading', loading);
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form.classList || !form.classList.contains('js-ajax-form')) return;

        event.preventDefault();
        setLoading(form, true);

        var formData = new FormData(form);
        if (!formData.has('csrf_token') && csrfToken) {
            formData.append('csrf_token', csrfToken);
        }

        fetch(form.getAttribute('action') || window.location.href, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            body: formData,
        })
            .then(function (res) {
                return res.json().catch(function () { return null; });
            })
            .then(function (data) {
                if (!data) {
                    toast('Não foi possível salvar. Tente novamente.', 'error');
                    return;
                }

                toast(data.message, data.ok ? 'success' : 'error');

                if (!data.ok) return;

                form.querySelectorAll('input[type="password"]').forEach(function (input) {
                    input.value = '';
                });

                if (data.redirect) {
                    setTimeout(function () { window.location.href = data.redirect; }, 500);
                } else if (form.dataset.reloadOnSuccess) {
                    setTimeout(function () { window.location.reload(); }, 700);
                }
            })
            .catch(function () {
                toast('Não foi possível salvar. Tente novamente.', 'error');
            })
            .finally(function () {
                setLoading(form, false);
            });
    });
})();
