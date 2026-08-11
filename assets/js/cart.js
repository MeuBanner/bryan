(function () {
    'use strict';

    var csrfToken = document.querySelector('meta[name="csrf-token"]').content;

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

    function updateCartBadge(count) {
        var badge = document.getElementById('cart-count');
        if (!badge) return;

        badge.textContent = count;
        badge.dataset.count = count;
        badge.classList.remove('bump');
        void badge.offsetWidth;
        badge.classList.add('bump');
    }

    function postCart(url, params) {
        params.append('csrf_token', csrfToken);

        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            body: params,
        }).then(function (res) { return res.json(); });
    }

    function addToCart(productId, quantity, button) {
        if (button) {
            button.disabled = true;
            button.classList.add('is-loading');
        }

        var params = new URLSearchParams();
        params.append('product_id', productId);
        params.append('quantity', quantity || 1);

        postCart(window.CART_BASE_URL + '/carrinho/itens', params)
            .then(function (data) {
                toast(data.message, data.ok ? 'success' : 'error');
                if (data.ok) {
                    updateCartBadge(data.cart_count);
                }
            })
            .catch(function () {
                toast('Não foi possível adicionar o produto. Tente novamente.', 'error');
            })
            .finally(function () {
                if (button) {
                    button.disabled = false;
                    button.classList.remove('is-loading');
                }
            });
    }

    document.addEventListener('click', function (event) {
        var button = event.target.closest('.js-add-to-cart');
        if (!button) return;

        event.preventDefault();
        var productId = button.dataset.productId;
        var qtyInput = button.dataset.qtyInput ? document.querySelector(button.dataset.qtyInput) : null;
        var quantity = qtyInput ? parseInt(qtyInput.value, 10) || 1 : 1;

        addToCart(productId, quantity, button);
    });

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form.classList || !form.classList.contains('js-add-to-cart-form')) return;

        event.preventDefault();
        var productId = form.querySelector('[name="product_id"]').value;
        var qtyField = form.querySelector('[name="quantity"]');
        var quantity = qtyField ? parseInt(qtyField.value, 10) || 1 : 1;
        var button = form.querySelector('button[type="submit"]');

        addToCart(productId, quantity, button);
    });
})();
