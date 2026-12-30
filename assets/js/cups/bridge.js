(() => {
    const key = 'cup-scanner';
    const endpoint = 'index.php?action=cup-scanner';

    async function post(operation, fields) {
        const response = await fetch(endpoint, {
            method: 'POST',
            body: new URLSearchParams({operation, ...fields}),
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

    function desktop(form) {
        const button = document.querySelector('#connect-phone');
        const output = document.querySelector('#pair-code');
        const status = document.querySelector('#pair-status');
        const csrf = form.elements.csrf_token.value;
        const storage = key + '-desktop';
        let link = JSON.parse(sessionStorage.getItem(storage));
        let timer;

        function clear(message) {
            clearTimeout(timer);
            link = null;
            sessionStorage.removeItem(storage);
            output.replaceChildren();
            button.textContent = 'Kết nối điện thoại';
            status.textContent = message;
        }

        async function poll(current) {
            if (!current || link !== current) return;
            try {
                const data = await post('poll', {csrf, channel: current.channel});
                if (link !== current) return;
                if (Number(data.paired)) {
                    output.replaceChildren();
                    status.textContent = 'Đã kết nối điện thoại · Chọn thao tác rồi quét mã sinh viên.';
                    if (Number(data.revision) > current.revision) {
                        current.revision = Number(data.revision);
                        sessionStorage.setItem(storage, JSON.stringify(current));
                        form.elements.token.value = data.scan_code;
                        form.elements.cup.value = '';
                        form.elements.token.dispatchEvent(new Event('input', {bubbles: true}));
                        form.elements.token.scrollIntoView({block: 'center', behavior: 'smooth'});
                    }
                } else if (!output.childElementCount) {
                    clear('Hãy tạo lại mã ghép nối.');
                    return;
                }
            } catch (error) {
                if (link !== current) return;
                if (error.expired) return clear(error.message);
                status.textContent = 'Đang kết nối lại…';
            }
            timer = setTimeout(() => poll(current), 1500);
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
                output.innerHTML = qr.createSvgTag(5, 20);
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
        let timer;
        function stop() {
            clearTimeout(timer);
            video.srcObject?.getTracks().forEach(track => track.stop());
            video.srcObject = null;
            video.hidden = true;
            button.textContent = 'Quét tiếp';
        }

        async function read() {
            if (!video.srcObject) return;
            if (video.readyState >= 2 && video.videoWidth) {
                const scale = Math.min(1, 900 / Math.max(video.videoWidth, video.videoHeight));
                canvas.width = video.videoWidth * scale;
                canvas.height = video.videoHeight * scale;
                ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                const frame = ctx.getImageData(0, 0, canvas.width, canvas.height);
                const code = jsQR(frame.data, frame.width, frame.height)?.data?.trim().toUpperCase();
                if (code && /^[A-F0-9]{12}$/.test(code)) {
                    stop();
                    button.disabled = true;
                    status.textContent = 'Đang gửi mã…';
                    try {
                        await post('send', {...link, code});
                        status.textContent = 'Đã gửi mã. Hãy xác nhận trên máy tính trước khi quét tiếp.';
                        button.disabled = false;
                    } catch (error) {
                        status.textContent = error.message;
                        button.disabled = Boolean(error.expired);
                    }
                    return;
                }
                if (code) status.textContent = 'Hãy đưa mã QR của sinh viên vào khung hình.';
            }
            timer = setTimeout(read, 160);
        }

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
                button.textContent = 'Dừng quét';
                status.textContent = 'Đưa mã sinh viên vào khung hình.';
                read();
            } catch {
                stop();
                status.textContent = 'Không mở được camera. Hãy mở bằng Safari hoặc Chrome và cấp quyền camera.';
            } finally {
                button.disabled = false;
            }
        };
        window.addEventListener('pagehide', stop);
    }

    const form = document.querySelector('#station-form');
    if (form) desktop(form);
    else if (document.querySelector('#phone-status')) phone();
})();
