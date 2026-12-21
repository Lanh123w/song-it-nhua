(() => {
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const progress = document.createElement('div');
    progress.className = 'scroll-progress';
    progress.setAttribute('aria-hidden', 'true');
    document.body.append(progress);

    let ticking = false;
    const updateProgress = () => {
        const maxScroll = document.documentElement.scrollHeight - window.innerHeight;
        const percentage = maxScroll > 0 ? (window.scrollY / maxScroll) * 100 : 0;
        progress.style.transform = `scaleX(${Math.min(100, Math.max(0, percentage)) / 100})`;
        ticking = false;
    };
    window.addEventListener('scroll', () => {
        if (!ticking) {
            window.requestAnimationFrame(updateProgress);
            ticking = true;
        }
    }, { passive: true });
    updateProgress();

    if (reduceMotion) return;

    const revealTargets = document.querySelectorAll(
        '.hero-copy, .hero-art, .hero-note, .values-strip, .values-strip span, .section-heading, .catalog-tools, .product-card, .product-image, .product-meta, .product-actions, .catalog-admin, .quote-banner, .page-heading, .cart-row, .order-summary, .checkout-form, .checkout-form label, .checkout-item, .detail-image, .detail-copy, .detail-perks span, .admin-heading, .category-create-card, .category-list-card, .category-row, .orders-table tbody tr, .order-detail-card, .order-detail-row, .success-card, .footer-main, .footer-bottom span'
    );

    if ('IntersectionObserver' in window) {
        const revealObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                } else {
                    entry.target.classList.remove('is-visible');
                }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -35px 0px' });

        const staggerGroups = [
            '.values-strip span', '.product-card', '.product-image', '.product-meta', '.product-actions',
            '.cart-row', '.checkout-form label', '.checkout-item', '.detail-perks span', '.category-row',
            '.orders-table tbody tr', '.order-detail-row', '.footer-bottom span'
        ];
        const staggerOffsets = new Map([
            ['.product-image', 45], ['.product-meta', 105], ['.product-actions', 165],
            ['.checkout-form label', 55], ['.checkout-item', 55], ['.detail-perks span', 65]
        ]);
        const groupIndexes = new Map();
        staggerGroups.forEach((selector) => {
            document.querySelectorAll(selector).forEach((element, index) => {
                groupIndexes.set(element, index);
            });
        });

        revealTargets.forEach((element) => {
            element.classList.add('will-reveal');
            if (element.matches('.hero-copy, .section-heading, .page-heading, .admin-heading, .footer-main, .detail-copy')) element.classList.add('reveal-left');
            if (element.matches('.order-summary, .category-list-card')) element.classList.add('reveal-right');
            if (element.matches('.quote-banner, .success-card, .detail-image, .category-create-card')) element.classList.add('reveal-zoom');
            const groupIndex = groupIndexes.get(element);
            if (groupIndex !== undefined) {
                const offset = [...staggerOffsets].find(([selector]) => element.matches(selector))?.[1] ?? 0;
                element.style.setProperty('--reveal-delay', `${Math.min(groupIndex, 6) * 65 + offset}ms`);
            }
            revealObserver.observe(element);
        });
    }

    if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
        document.querySelectorAll('.product-card').forEach((card) => {
            card.addEventListener('pointermove', (event) => {
                const bounds = card.getBoundingClientRect();
                card.style.setProperty('--pointer-x', `${event.clientX - bounds.left}px`);
                card.style.setProperty('--pointer-y', `${event.clientY - bounds.top}px`);
            });
            card.addEventListener('pointerleave', () => {
                card.style.removeProperty('--pointer-x');
                card.style.removeProperty('--pointer-y');
            });
        });

        const hero = document.querySelector('.hero');
        const art = document.querySelector('.hero-art');
        if (hero && art) {
            hero.addEventListener('pointermove', (event) => {
                const bounds = hero.getBoundingClientRect();
                const x = (event.clientX - bounds.left) / bounds.width - 0.5;
                const y = (event.clientY - bounds.top) / bounds.height - 0.5;
                art.style.setProperty('--hero-x', `${x * 9}px`);
                art.style.setProperty('--hero-y', `${y * 7}px`);
            });
            hero.addEventListener('pointerleave', () => {
                art.style.setProperty('--hero-x', '0px');
                art.style.setProperty('--hero-y', '0px');
            });
        }
    }
})();
