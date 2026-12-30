(() => {
    const main = () => document.querySelector('main.page-shell');
    const version = root => root.querySelector('#live-version')?.dataset.version;
    let lifecycle;
    let pending;
    let writing = false;
    let dirty = false;
    let timer;
    let warning;

    function mount() {
        lifecycle = new AbortController();
        dirty = Boolean(main().querySelector('.green-form [role="alert"]'));
        document.dispatchEvent(new CustomEvent('page:mount', {detail: {signal: lifecycle.signal}}));
    }

    function notify(message) {
        const box = document.querySelector('#cart-notice');
        box.classList.remove('is-error');
        box.textContent = message;
        box.hidden = false;
        clearTimeout(warning);
        warning = setTimeout(() => box.hidden = true, 4500);
    }

    function refreshCounter(next, submitted) {
        const station = document.querySelector('#station-form');
        const fresh = next.querySelector('#station-form');
        if (!station || !fresh || station.getAttribute('action') !== fresh.getAttribute('action')) return false;

        const current = main();
        current.querySelector('.cup-places').replaceWith(next.querySelector('.cup-places'));
        current.querySelectorAll('.cups > article').forEach(row => row.remove());
        current.querySelector('.cups').append(...next.querySelectorAll('.cups > article'));
        station.dispatchEvent(new CustomEvent('stock:update', {detail: fresh.elements.cup}));
        if (submitted) {
            current.querySelector(':scope > .flash')?.remove();
            const flash = next.querySelector(':scope > .flash');
            if (flash) {
                current.prepend(flash);
                notify(flash.textContent.trim());
                if (submitted === station && flash.classList.contains('success')) {
                    station.dispatchEvent(new Event('scan:clear'));
                }
            }
        }
        current.querySelector('#live-version').dataset.version = version(next);
        return true;
    }

    function render(doc, url, mode, form) {
        const current = main();
        const next = doc.querySelector('main.page-shell');
        if (!next || !version(next)) throw new Error('Không đọc được dữ liệu từ máy chủ.');
        const sync = mode === 'sync';
        const sameUser = current.dataset.user === next.dataset.user;
        const samePage = sameUser && current.dataset.action === next.dataset.action;
        const nextCount = doc.querySelector('[data-cart-count]');
        if (sameUser && nextCount) {
            document.querySelector('[data-cart-count]').textContent = nextCount.textContent;
        }
        if (sync && samePage && version(current) === version(next)) return;
        if (sync && !samePage) return request(url, 'back');

        if (samePage && refreshCounter(next, form)) return;
        if (sync && samePage) {
            const partial = {
                checkout: '.order-summary',
                categories: '.category-list-card'
            }[current.dataset.action];
            if (partial && current.querySelector(partial) && next.querySelector(partial)) {
                current.querySelector(partial).replaceWith(next.querySelector(partial));
                current.querySelector('#live-version').dataset.version = version(next);
                return;
            }
            if (dirty || document.activeElement?.matches('input, textarea, select')) return;
        }

        if (form && samePage && current.dataset.action === 'checkout') {
            for (const input of form.querySelectorAll('input:not([type="hidden"]), textarea, select')) {
                const replacement = next.querySelector('[name="' + CSS.escape(input.name) + '"]');
                if (!replacement) continue;
                if (input.type === 'radio') {
                    if (input.checked) {
                        const choice = next.querySelector('input[type="radio"][value="' + CSS.escape(input.value) + '"]');
                        if (choice) choice.checked = true;
                    }
                } else {
                    replacement.value = input.value;
                }
            }
        }
        const hash = url.hash;
        if (mode === 'push' && url.href !== location.href) history.pushState(null, '', url);
        else if (url.href !== location.href) history.replaceState(null, '', url);
        lifecycle.abort();
        document.title = doc.title;
        for (const selector of ['.site-header', 'main.page-shell', '.site-footer']) {
            document.querySelector(selector).replaceWith(doc.querySelector(selector));
        }
        mount();
        if (sync && samePage) return;
        const message = next.querySelector('.flash, [role="alert"]');
        if (message) notify(message.textContent.trim());
        if (form && next.dataset.action === 'green' && form.elements.operation?.value !== 'checkin') {
            next.scrollIntoView({block: 'start'});
        } else if (hash) document.getElementById(hash.slice(1))?.scrollIntoView();
        else if (!samePage || mode === 'push') window.scrollTo(0, 0);
    }

    function schedule() {
        clearTimeout(timer);
        if (!main() || document.hidden) return;
        const action = main().dataset.action;
        if (['success', 'my-order'].includes(action)) return;
        timer = setTimeout(sync, action === 'cups' ? 3000 : 6000);
    }

    function sync() {
        if (document.hidden || pending || writing || !main()) return;
        if (document.querySelector('[data-cart-add] [aria-busy]')) return schedule();
        request(new URL(location.href), 'sync');
    }

    async function request(url, mode, form, submitter) {
        if (writing) return;
        clearTimeout(timer);
        pending?.abort();
        const controller = new AbortController();
        pending = controller;
        writing = Boolean(form);
        form?.setAttribute('aria-busy', 'true');
        try {
            const options = {
                signal: controller.signal,
                headers: {'X-Page-Update': mode},
                cache: 'no-store'
            };
            if (mode === 'sync') {
                options.headers['X-View-Version'] = version(main());
                options.headers['X-View-User'] = main().dataset.user;
            }
            if (form) {
                options.method = 'POST';
                options.body = new FormData(form);
                if (submitter?.name) options.body.append(submitter.name, submitter.value);
            }
            const response = await fetch(url, options);
            if (response.status === 204) {
                const count = response.headers.get('X-Cart-Count');
                if (count !== null && !controller.signal.aborted) {
                    document.querySelector('[data-cart-count]').textContent = count;
                }
                return;
            }
            if (response.status === 419) {
                notify('Phiên đã hết hạn. Hãy đăng nhập lại.');
                return;
            }
            if (!response.ok && response.status !== 403 && response.status !== 404) {
                throw new Error('Máy chủ chưa phản hồi. Hãy kiểm tra lại trước khi gửi tiếp.');
            }
            const html = await response.text();
            if (controller.signal.aborted) return;
            const destination = new URL(response.url);
            if (!response.redirected) destination.hash = url.hash;
            const doc = new DOMParser().parseFromString(html, 'text/html');
            render(doc, destination, mode, form);
        } catch (error) {
            if (!controller.signal.aborted && mode !== 'sync') {
                if (!form) location.assign(url);
                else notify('Chưa nhận được xác nhận. Hãy kiểm tra dữ liệu trước khi gửi lại.');
            }
        } finally {
            form?.removeAttribute('aria-busy');
            if (pending === controller) {
                pending = null;
                writing = false;
                schedule();
            }
        }
    }

    document.addEventListener('input', event => {
        if (event.target.closest('main form')) dirty = true;
    });
    document.addEventListener('change', event => {
        if (event.target.closest('main form')) dirty = true;
    });
    document.addEventListener('submit', event => {
        const form = event.target;
        if (event.defaultPrevented || form.matches('#api-form, [data-cart-add]')) return;
        if (form.matches('.role-editor')) {
            const name = form.dataset.person;
            const role = form.elements.new_role.selectedOptions[0].textContent.trim();
            const message = event.submitter?.value === 'delete'
                ? 'Xóa tài khoản @' + name + '? Hồ sơ và giỏ hàng sẽ bị xóa. Lịch sử giao dịch được giữ lại.'
                : 'Đổi quyền của @' + name + ' thành ' + role + '? Người dùng sẽ cần đăng nhập lại.';
            if (!confirm(message)) {
                event.preventDefault();
                return;
            }
        }
        const url = new URL(form.getAttribute('action') || location.href, location.href);
        if (url.origin !== location.origin || !url.pathname.endsWith('/index.php')) return;
        event.preventDefault();
        if (form.method === 'post') {
            request(url, 'submit', form, event.submitter);
        } else {
            url.search = new URLSearchParams(new FormData(form));
            if (form.matches('.catalog-tools')) url.hash = 'products';
            request(url, 'push');
        }
    });
    document.addEventListener('click', event => {
        const link = event.target.closest('a[href]');
        if (!link || event.defaultPrevented || event.button !== 0 || link.target ||
            link.hasAttribute('download') || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const url = new URL(link.href);
        if (url.origin !== location.origin || !url.pathname.endsWith('/index.php')) return;
        if (url.hash && url.pathname === location.pathname && url.search === location.search) return;
        event.preventDefault();
        request(url, 'push');
    });
    window.addEventListener('popstate', () => request(new URL(location.href), 'back'));
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) clearTimeout(timer);
        else sync();
    });
    window.addEventListener('online', sync);
    if (main()) {
        mount();
        schedule();
    }
})();
