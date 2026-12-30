document.addEventListener('page:mount', ({ detail }) => {
    const target = document.getElementById(location.hash.slice(1));
    if (target?.matches('.commission-row details')) {
        target.open = true;
    }

    const filters = document.querySelector('.commission-filters');
    if (filters) {
        filters.addEventListener('change', event => {
            if (event.target.matches('select')) filters.requestSubmit();
        }, { signal: detail.signal });
    }

    const output = document.querySelector('[data-commission-preview]');
    if (!output) return;

    const { price, commission_rate: rate } = output.form.elements;
    const format = new Intl.NumberFormat('vi-VN');

    function preview() {
        if (!price.validity.valid || !rate.validity.valid) {
            output.value = 'Nhập giá và tỷ lệ để xem hoa hồng mỗi sản phẩm.';
            return;
        }

        const basisPoints = Math.round(rate.valueAsNumber * 100);
        const amount = Math.round(price.valueAsNumber * basisPoints / 10000);
        output.value = 'Hoa hồng mỗi sản phẩm · ' + format.format(amount) + '₫';
    }

    output.form.addEventListener('input', preview, { signal: detail.signal });
    preview();
});
