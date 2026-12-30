(() => {
    const notice = document.getElementById('cart-notice');
    let noticeTimeout;

    function showNotice(message, isError = false) {
        if (!notice) return;

        notice.textContent = message;
        notice.classList.toggle('is-error', isError);
        notice.hidden = false;
        window.clearTimeout(noticeTimeout);
        noticeTimeout = window.setTimeout(() => {
            notice.hidden = true;
        }, 3200);
    }

    document.addEventListener('submit', async event => {
        const form = event.target.closest('form[data-cart-add]');
        if (!form) return;

        event.preventDefault();
        const button = form.querySelector('button[type="submit"], button:not([type])');
        if (!button || button.disabled) return;

        const originalLabel = button.innerHTML;
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Không thể thêm sản phẩm vào giỏ hàng.');
            }

            const cartCount = document.querySelector('[data-cart-count]');
            if (cartCount) cartCount.textContent = String(result.cart_count);
            button.textContent = 'Đã thêm vào giỏ ✓';
            showNotice(result.message);
        } catch (error) {
            showNotice(error instanceof Error ? error.message : 'Không thể kết nối máy chủ.', true);
            console.error('Add-to-cart request failed:', error);
        } finally {
            window.setTimeout(() => {
                button.innerHTML = originalLabel;
                button.disabled = false;
                button.removeAttribute('aria-busy');
            }, 900);
        }
    });

    document.addEventListener('change', event => {
        if (event.target.matches('.catalog-tools select')) event.target.form.requestSubmit();
    });
})();
