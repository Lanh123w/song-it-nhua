document.addEventListener('page:mount', ({detail: {signal}}) => {
    const form = document.getElementById('cart-update-form');
    const quantityInputs = document.querySelectorAll('.quantity-input[data-unit-price]');
    const subtotalElement = document.getElementById('cart-subtotal');
    const grandTotalElement = document.getElementById('cart-grand-total');

    if (!form || !quantityInputs.length || !subtotalElement || !grandTotalElement) return;

    const currencyFormatter = new Intl.NumberFormat('vi-VN', {
        maximumFractionDigits: 0,
    });

    function formatPrice(amount) {
        return currencyFormatter.format(amount) + '\u20ab';
    }

    function updateCartPrices() {
        let subtotal = 0;

        quantityInputs.forEach(input => {
            const min = Number(input.min) || 1;
            const max = Number(input.max) || Number.MAX_SAFE_INTEGER;
            let quantity = Number.parseInt(input.value, 10);

            if (!Number.isFinite(quantity)) quantity = min;
            quantity = Math.min(max, Math.max(min, quantity));
            input.value = String(quantity);

            const lineTotal = Number(input.dataset.unitPrice) * quantity;
            const lineTotalElement = input.closest('.cart-row')?.querySelector('.cart-line-total');
            if (lineTotalElement) lineTotalElement.textContent = formatPrice(lineTotal);
            subtotal += lineTotal;
        });

        subtotalElement.textContent = formatPrice(subtotal);
        grandTotalElement.textContent = formatPrice(subtotal);
    }

    quantityInputs.forEach(input => {
        input.addEventListener('input', updateCartPrices);
        input.addEventListener('change', updateCartPrices);
    });
});
