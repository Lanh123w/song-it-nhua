document.addEventListener('page:mount', ({detail: {signal}}) => {
    document.querySelectorAll('[data-status-toggle]').forEach(button => {
        const order = button.closest('[data-order-id]');
        const panelId = button.getAttribute('aria-controls');
        const panel = panelId ? document.getElementById(panelId) : null;
        if (!order || !panel) return;

        const key = `moc-mau-order-progress:${order.dataset.orderId}:${button.dataset.statusToggle}`;
        let isHidden = false;
        try {
            isHidden = window.localStorage.getItem(key) === 'hidden';
        } catch (error) {
            console.warn('Order progress preference could not be loaded:', error);
        }

        const update = () => {
            panel.hidden = isHidden;
            button.setAttribute('aria-expanded', String(!isHidden));
            button.textContent = isHidden ? button.dataset.showLabel : button.dataset.hideLabel;
        };

        button.addEventListener('click', () => {
            isHidden = !isHidden;
            update();
            try {
                window.localStorage.setItem(key, isHidden ? 'hidden' : 'visible');
            } catch (error) {
                console.warn('Order progress preference could not be saved:', error);
            }
        });

        update();
    });
});
