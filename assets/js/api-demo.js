document.addEventListener('page:mount', ({detail: {signal}}) => {
    const form = document.getElementById('api-form');
    if (!form) return;
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const method = document.getElementById('api-method').value;
        const id = document.getElementById('api-id').value;
        const page = document.getElementById('api-page').value;
        const url = new URL('index.php', window.location.href);
        url.searchParams.set('action', 'api');
        if (id) url.searchParams.set('id', id);
        else if (method === 'GET' && page) url.searchParams.set('page', page);
        const options = { method, headers: { 'Accept': 'application/json', 'X-CSRF-Token': form.dataset.token } };
        if (method === 'POST' || method === 'PUT') {
            options.headers['Content-Type'] = 'application/json';
            options.body = document.getElementById('api-body').value;
        }
        const result = document.getElementById('api-result');
        const status = document.getElementById('api-status');
        status.textContent = 'Đang gửi...';
        try {
            const response = await fetch(url, options);
            const text = await response.text();
            status.textContent = `HTTP ${response.status}`;
            try { result.textContent = JSON.stringify(JSON.parse(text), null, 2); }
            catch { result.textContent = text; }
        } catch (error) {
            status.textContent = 'Lỗi kết nối';
            result.textContent = error.message;
        }
    });
});
