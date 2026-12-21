(() => {
    const notice = document.getElementById('cart-notice');
    const cartCount = document.querySelector('[data-cart-count]');
    let noticeTimeout;
    let catalogRequest;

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

    async function loadCatalog(url, updateHistory = true) {
        if (catalogRequest) catalogRequest.abort();

        const request = new AbortController();
        catalogRequest = request;
        document.querySelector('.products-section')?.classList.add('is-loading');

        try {
            const response = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: request.signal,
            });
            if (!response.ok) throw new Error('Không thể tải danh sách sản phẩm.');

            const html = await response.text();
            const documentFragment = new DOMParser().parseFromString(html, 'text/html');
            const updatedSection = documentFragment.querySelector('.products-section');
            const currentSection = document.querySelector('.products-section');
            if (!updatedSection || !currentSection) {
                throw new Error('Phản hồi bộ lọc không hợp lệ.');
            }

            currentSection.replaceWith(updatedSection);
            if (updateHistory) window.history.pushState({ catalog: true }, '', url);
        } catch (error) {
            if (!(error instanceof DOMException && error.name === 'AbortError')) {
                showNotice(error instanceof Error ? error.message : 'Không thể tải sản phẩm.', true);
                console.error('Catalog filter request failed:', error);
            }
        } finally {
            if (catalogRequest === request) {
                catalogRequest = null;
                document.querySelector('.products-section')?.classList.remove('is-loading');
            }
        }
    }

    document.addEventListener('submit', event => {
        const form = event.target.closest('.catalog-tools');
        if (!form) return;

        event.preventDefault();
        const url = new URL(form.getAttribute('action') || window.location.href, window.location.href);
        url.search = new URLSearchParams(new FormData(form)).toString();
        url.hash = 'products';
        loadCatalog(url);
    });

    document.addEventListener('change', event => {
        const select = event.target;
        if (
            select instanceof HTMLSelectElement
            && select.closest('.catalog-tools')
            && ['category', 'sort'].includes(select.name)
        ) {
            select.form.requestSubmit();
        }
    });

    document.addEventListener('click', event => {
        const link = event.target.closest('.catalog-pagination a, .clear-filters');
        if (!link) return;

        event.preventDefault();
        loadCatalog(new URL(link.href, window.location.href));
    });

    window.addEventListener('popstate', () => {
        loadCatalog(new URL(window.location.href), false);
    });
})();
