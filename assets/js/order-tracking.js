document.addEventListener('page:mount', ({detail: {signal}}) => {
    const tracker = document.querySelector('[data-order-tracking]');
    if (!tracker) return;

    const statusDetails = {
        pending: {
            label: 'Chờ shop xác nhận',
            title: 'Đơn hàng đã được đặt',
            description: 'Shop đã nhận được thông tin đơn hàng của bạn.',
            icon: '<path d="M7 3.75h10a2 2 0 0 1 2 2v14.5H5V5.75a2 2 0 0 1 2-2Z"/><path d="M9 3.75v3m6-3v3M8.5 11h7m-7 4h5"/>',
        },
        confirmed: {
            label: 'Shop đã xác nhận',
            title: 'Shop đã xác nhận đơn hàng',
            description: 'Đơn hàng đã được shop tiếp nhận và xác nhận.',
            icon: '<path d="M4 7.5 12 3l8 4.5v9L12 21l-8-4.5v-9Z"/><path d="m8.5 12 2.2 2.2 4.8-4.8M4.5 7.8 12 12l7.5-4.2"/>',
        },
        shipping: {
            label: 'Đang vận chuyển',
            title: 'Đơn hàng đang được vận chuyển',
            description: 'Đơn hàng đang trên đường giao đến bạn.',
            icon: '<path d="M3 6h11v11H3zM14 10h4l3 3v4h-7z"/><circle cx="7.5" cy="18" r="1.8"/><circle cx="18" cy="18" r="1.8"/>',
        },
        completed: {
            label: 'Giao hàng thành công',
            title: 'Đã giao hàng thành công',
            description: 'Đơn hàng đã được giao đến bạn.',
            icon: '<path d="M3.5 11 12 4l8.5 7v9h-17z"/><path d="m8.5 14 2.2 2.2 4.8-4.8"/>',
        },
        cancelled: {
            label: 'Đã hủy',
            title: 'Đơn hàng đã bị hủy',
            description: 'Đơn hàng đã được cập nhật sang trạng thái đã hủy.',
            icon: '<circle cx="12" cy="12" r="9"/><path d="m9 9 6 6m0-6-6 6"/>',
        },
    };
    const currentLabel = document.querySelector('[data-order-current]');
    const currentDescription = tracker.querySelector('[data-current-description]');
    const trackingSummary = tracker.querySelector('.tracking-summary');
    const lastUpdate = tracker.querySelector('[data-last-update]');
    const syncStatus = tracker.querySelector('[data-sync-status]');
    const trackingEvents = tracker.querySelector('[data-tracking-events]');
    const trackingCount = tracker.querySelector('[data-tracking-count]');
    let isRefreshing = false;
    let hasLoggedError = false;
    let renderedHistorySignature = '';

    function formatDate(value) {
        if (typeof value !== 'string' || value === '') return 'Chưa cập nhật';
        const date = new Date(value.replace(' ', 'T'));
        if (Number.isNaN(date.getTime())) return 'Chưa cập nhật';

        return new Intl.DateTimeFormat('vi-VN', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        }).format(date);
    }

    function renderHistory(events) {
        if (!trackingEvents) return;

        const newestFirst = [...events].reverse();
        trackingEvents.replaceChildren();

        newestFirst.forEach((event, index) => {
            const details = statusDetails[event.status];
            const item = document.createElement('li');
            item.className = `tracking-event${index === 0 ? ' is-latest' : ''}${event.status === 'cancelled' ? ' is-cancelled' : ''}`;
            item.dataset.statusEvent = event.status;

            const marker = document.createElement('span');
            marker.className = 'tracking-event-marker';
            marker.setAttribute('aria-hidden', 'true');
            marker.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">${details.icon}</svg>`;

            const copy = document.createElement('span');
            copy.className = 'tracking-event-copy';

            const titleRow = document.createElement('span');
            titleRow.className = 'tracking-event-title';
            const title = document.createElement('b');
            title.dataset.statusTitle = '';
            title.textContent = details.title;
            titleRow.append(title);

            if (index === 0) {
                const latestTag = document.createElement('small');
                latestTag.dataset.latestTag = '';
                latestTag.textContent = 'Mới nhất';
                titleRow.append(latestTag);
            }

            const description = document.createElement('p');
            description.dataset.statusDescription = '';
            description.textContent = details.description;

            const time = document.createElement('time');
            time.dataset.statusTime = '';
            time.textContent = formatDate(event.created_at);

            copy.append(titleRow, description, time);
            item.append(marker, copy);
            trackingEvents.append(item);
        });

        if (trackingCount) trackingCount.textContent = `${events.length} mốc cập nhật`;
    }

    function renderStatus(data) {
        if (!statusDetails[data.status] || !Array.isArray(data.history)) return;

        const events = data.history.filter(event => (
            event
            && statusDetails[event.status]
            && typeof event.created_at === 'string'
        ));
        if (!events.some(event => event.status === 'pending') && typeof data.created_at === 'string') {
            events.unshift({ status: 'pending', created_at: data.created_at });
        }

        if (currentLabel) {
            currentLabel.textContent = statusDetails[data.status].label;
            currentLabel.className = `status-badge status-${data.status} large-status`;
        }
        if (currentDescription) currentDescription.textContent = statusDetails[data.status].description;
        if (trackingSummary) {
            trackingSummary.classList.toggle('is-cancelled', data.status === 'cancelled');
        }

        const latestEvent = events[events.length - 1];
        if (lastUpdate) lastUpdate.textContent = latestEvent
            ? formatDate(latestEvent.created_at)
            : 'Đang đồng bộ';

        const historySignature = events
            .map(event => `${event.status}:${event.created_at}`)
            .join('|');
        if (historySignature !== renderedHistorySignature) {
            renderHistory(events);
            renderedHistorySignature = historySignature;
        }

        if (syncStatus) syncStatus.textContent = 'Shop cập nhật · đồng bộ mỗi 4 giây';
    }

    async function refreshStatus() {
        if (isRefreshing || document.hidden) return;
        isRefreshing = true;

        try {
            const response = await fetch(tracker.dataset.statusUrl, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            const data = await response.json();
            if (!response.ok) throw new Error(data.message || 'Không thể cập nhật trạng thái.');

            if (!signal.aborted) renderStatus(data);
            hasLoggedError = false;
        } catch (error) {
            if (!hasLoggedError) {
                console.error('Order status refresh failed:', error);
                hasLoggedError = true;
            }
            if (syncStatus) syncStatus.textContent = 'Chưa thể đồng bộ; hệ thống sẽ thử lại.';
        } finally {
            isRefreshing = false;
        }
    }

    refreshStatus();
    const timer = window.setInterval(refreshStatus, 4000);
    signal.addEventListener('abort', () => clearInterval(timer));
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) refreshStatus();
    }, {signal});
});
