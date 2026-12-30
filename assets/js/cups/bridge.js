(() => {
    const key = 'cup-scanner';
    const endpoint = 'index.php?action=cup-scanner';

    async function post(operation, fields) {
        const response = await fetch(endpoint, {
            method: 'POST',
            body: new URLSearchParams({operation, ...fields}),
            signal: typeof AbortSignal.timeout === 'function' ? AbortSignal.timeout(10000) : undefined,
            cache: 'no-store'
        });
        if (response.status >= 500) throw new Error('Mất kết nối với quầy. Hãy thử lại.');
        const data = await response.json();
        if (!response.ok) {
            const error = new Error(data.message);
            error.expired = true;
            throw error;
        }
        return data;
    }

    function desktop(form, signal) {
        const button = document.querySelector('#connect-phone');
        const output = document.querySelector('#pair-code');
        const status = document.querySelector('#pair-status');
        const state = document.querySelector('#pair-state');
        const csrf = form.elements.csrf_token.value;
        const storage = key + '-desktop';
        let link = JSON.parse(sessionStorage.getItem(storage));
        let timer;
        signal.addEventListener('abort', () => clearTimeout(timer));

        function clear(message) {
            clearTimeout(timer);
            link = null;
            state.textContent = 'CHƯA KẾT NỐI';
            sessionStorage.removeItem(storage);
            output.replaceChildren();
            button.textContent = 'Kết nối điện thoại';
            status.textContent = message;
        }

        async function poll(current) {
            if (signal.aborted || !current || link !== current) return;
            if (document.hidden || form.hasAttribute('aria-busy')) {
                timer = setTimeout(() => poll(current), 900);
                return;
            }
            try {
                const data = await post('poll', {csrf, channel: current.channel});
                if (signal.aborted) return;
                if (form.hasAttribute('aria-busy')) {
                    timer = setTimeout(() => poll(current), 900);
                    return;
                }
                if (link !== current) return;
                if (Number(data.paired)) {
                    state.textContent = '● ĐÃ KẾT NỐI';
                    output.replaceChildren();
                    status.textContent = 'Đã kết nối · Chọn thao tác, sau đó bấm Quét và gửi trên điện thoại.';
                    if (data.scan_code && Number(data.revision) > current.revision) {
                        current.revision = Number(data.revision);
                        sessionStorage.setItem(storage, JSON.stringify(current));
                        form.elements.token.value = data.scan_code;
                        form.elements.cup.value = '';
                        form.elements.token.dispatchEvent(new Event('input', {bubbles: true}));
                        form.elements.token.scrollIntoView({block: 'center', behavior: 'smooth'});
                    }
                    if (data.scan_code) {
                        await post('ack', {csrf, channel: current.channel, revision: data.revision});
                    }
                } else if (!output.childElementCount) {
                    clear('Hãy tạo lại mã ghép nối.');
                    return;
                }
            } catch (error) {
                if (signal.aborted || link !== current) return;
                if (error.expired) return clear(error.message);
                state.textContent = 'ĐANG KẾT NỐI LẠI';
                status.textContent = 'Đang kết nối lại…';
            }
            timer = setTimeout(() => poll(current), 900);
        }

        button.onclick = async () => {
            button.disabled = true;
            try {
                if (link) {
                    await post('close', {csrf, channel: link.channel});
                    return clear('Đã ngắt kết nối.');
                }
                if (location.protocol !== 'https:') {
                    status.textContent = 'Hãy mở quầy trên https://song-it-nhua.vercel.app bằng máy tính để ghép nối.';
                    return;
                }
                const {channel, secret} = await post('open', {csrf});
                const qr = qrcode(0, 'M');
                qr.addData(new URL(endpoint, location.href).href + '#' + channel + '.' + secret);
                qr.make();
                state.textContent = 'CHỜ GHÉP NỐI';
                output.innerHTML = qr.createSvgTag(5, 20);
                output.scrollIntoView({block: 'nearest'});
                status.textContent = 'Dùng camera điện thoại quét mã này trong 2 phút rồi mở liên kết. Phiên dùng được 1 giờ.';
                link = {channel, revision: 0};
                sessionStorage.setItem(storage, JSON.stringify(link));
                button.textContent = 'Ngắt kết nối';
                poll(link);
            } catch (error) {
                status.textContent = error.message;
            } finally {
                button.disabled = false;
            }
        };
        if (link) {
            button.textContent = 'Ngắt kết nối';
            poll(link);
        }
    }

    async function phone() {
        const status = document.querySelector('#phone-status');
        const video = document.querySelector('video');
        const button = document.querySelector('#camera');
        const storage = key + '-phone';
        let link = JSON.parse(sessionStorage.getItem(storage));
        if (location.hash) {
            const [channel, secret] = location.hash.slice(1).split('.');
            history.replaceState(null, '', endpoint);
            sessionStorage.removeItem(storage);
            try {
                const result = await post('pair', {channel, secret});
                link = {channel, secret: result.secret};
                sessionStorage.setItem(storage, JSON.stringify(link));
            } catch (error) {
                status.textContent = error.message;
                return;
            }
        }
        if (!link) {
            status.textContent = 'Quét mã ghép nối trên máy tính để bắt đầu.';
            return;
        }

        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d', {willReadFrequently: true});
        const send = document.querySelector('#send-code');

        function stop() {
            video.srcObject?.getTracks().forEach(track => track.stop());
            video.srcObject = null;
            video.hidden = true;
            send.hidden = true;
            button.textContent = 'Mở camera';
            button.classList.remove('plain');
        }

        function captureCode() {
            if (video.readyState < 2 || !video.videoWidth || video.paused) return;
            const fit = Math.max(video.clientWidth / video.videoWidth, video.clientHeight / video.videoHeight);
            if (!fit) return;
            const side = Math.min(video.clientWidth, video.clientHeight) / fit;
            canvas.width = canvas.height = Math.min(1080, Math.floor(side));
            ctx.drawImage(
                video,
                (video.videoWidth - side) / 2, (video.videoHeight - side) / 2,
                side, side, 0, 0, canvas.width, canvas.height
            );
            const frame = ctx.getImageData(0, 0, canvas.width, canvas.height);
            return jsQR(frame.data, frame.width, frame.height)?.data?.trim().toUpperCase();
        }

        send.onclick = async () => {
            if (send.disabled || !video.srcObject) return;
            send.disabled = true;
            button.disabled = true;
            try {
                const code = captureCode();
                if (!code || !/^[A-F0-9]{12}$/.test(code)) {
                    status.textContent = 'Chưa đọc được mã. Giữ QR trong khung rồi bấm Quét và gửi.';
                    return;
                }
                status.textContent = 'Đang gửi mã…';
                await post('send', {...link, code});
                status.textContent = 'Đang chờ máy tính nhận mã…';
                for (let attempt = 0; attempt < 6; attempt++) {
                    await new Promise(resolve => setTimeout(resolve, 650));
                    const receipt = await post('receipt', link);
                    if (receipt.received) {
                        status.textContent = 'Máy tính đã nhận mã …' + code.slice(-4) + '.';
                        return;
                    }
                }
                status.textContent = 'Chưa thấy máy tính xác nhận. Hãy mở lại tab quầy và kiểm tra mã.';
            } catch (error) {
                status.textContent = error.message;
                if (error.expired) {
                    stop();
                    sessionStorage.removeItem(storage);
                    button.hidden = true;
                }
            } finally {
                send.disabled = false;
                button.disabled = false;
            }
        };

        status.textContent = 'Đã ghép nối. Bấm mở camera và cho phép truy cập để quét mã sinh viên.';
        button.disabled = false;
        button.onclick = async () => {
            if (video.srcObject) {
                stop();
                status.textContent = 'Đã dừng camera.';
                return;
            }
            button.disabled = true;
            try {
                video.srcObject = await navigator.mediaDevices.getUserMedia({
                    video: {facingMode: {ideal: 'environment'}}, audio: false
                });
                video.hidden = false;
                await video.play();
                button.textContent = 'Tắt camera';
                button.classList.add('plain');
                send.hidden = false;
                status.textContent = 'Đưa QR sinh viên vào khung rồi bấm Quét và gửi.';
            } catch {
                stop();
                status.textContent = 'Không mở được camera. Hãy mở bằng Safari hoặc Chrome và cấp quyền camera.';
            } finally {
                button.disabled = false;
            }
        };
        window.addEventListener('pagehide', stop);
    }

    if (document.querySelector('#phone-status')) phone();
    document.addEventListener('page:mount', ({detail: {signal}}) => {
        const form = document.querySelector('#station-form');
        if (form) desktop(form, signal);
    });
})();
