document.addEventListener('page:mount', ({detail: {signal}}) => {
    document.querySelectorAll('.cup-qr').forEach(box => {
        const qr = qrcode(0, 'M');
        qr.addData(box.dataset.qr || location.origin + location.pathname + '?action=cups&place=' + (new URLSearchParams(location.search).get('place') === '2' ? '2' : '1'));
        qr.make();
        box.innerHTML = qr.createSvgTag(5, 20);
        if (box.hasAttribute('data-station')) {
            const svg = box.querySelector('svg');
            svg.setAttribute('xmlns','http://www.w3.org/2000/svg');
            const url = URL.createObjectURL(new Blob([svg.outerHTML], {type:'image/svg+xml'}));
            document.querySelector('#save-qr').href = url;
            signal.addEventListener('abort', () => URL.revokeObjectURL(url));
        }
    });
    const form = document.querySelector('#station-form');
    if (!form) return;
    const {op, cup, token, borrower_name: borrowerName, student_id: studentId, borrower_phone: borrowerPhone} = form.elements;
    const borrowerFields = form.querySelector('#borrower-fields');
    const video = form.querySelector('video');
    const scan = form.querySelector('#scan');
    const status = form.querySelector('#scan-status');
    const confirmButton = form.querySelector('#confirm-cup');
    let lookupSequence = 0;
    let lookupTimer = null;
    function update() {
        cup.value = '';
        cup.disabled = document.querySelector('#pick-cup').hidden = op.value === 'redeem';
        const collectingBorrower = op.value === 'issue';
        borrowerFields.hidden = !collectingBorrower;
        borrowerFields.disabled = !collectingBorrower;
        borrowerName.required = collectingBorrower;
        studentId.required = collectingBorrower;
        borrowerPhone.required = collectingBorrower;
        for (const item of cup.options) {
            if (item.value) item.disabled = item.hidden = item.dataset.kind !== op.value;
        }
        document.querySelector('#confirm-cup').textContent = 'Xác nhận ' + op.selectedOptions[0].textContent.toLowerCase();
    }
    let stockMarkup = cup.innerHTML;
    form.addEventListener('stock:update', event => {
        const previous = cup.value;
        const choices = event.detail;
        if (stockMarkup === choices.innerHTML) return;
        stockMarkup = choices.innerHTML;
        cup.replaceChildren(...choices.children);
        update();
        if ([...cup.options].some(item => item.value === previous && !item.disabled)) {
            cup.value = previous;
        }
    });
    form.addEventListener('scan:clear', () => {
        token.value = '';
        token.dispatchEvent(new Event('input'));
        update();
    });
    const actions = form.querySelectorAll('[data-op]');
    actions.forEach(button => {
        button.onclick = () => {
            if (op.value === button.dataset.op) return;
            op.value = button.dataset.op;
            actions.forEach(item => item.setAttribute('aria-pressed', String(item === button)));
            op.dispatchEvent(new Event('change'));
        };
    });
    op.onchange = () => {
        clearTimeout(lookupTimer);
        update();
        lookupBorrower();
    };
    update();
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d', {willReadFrequently:true});
    function stop() {
        video.srcObject?.getTracks().forEach(track => track.stop());
        video.srcObject = null;
        video.hidden = true;
        scan.textContent = 'Mở camera';
    }

    async function lookupBorrower() {
        const code = token.value.trim().toUpperCase();
        const sequence = ++lookupSequence;
        confirmButton.disabled = true;
        if (!/^[A-F0-9]{12}$/.test(code)) {
            borrowerName.value = '';
            studentId.value = '';
            borrowerPhone.value = '';
            status.textContent = '';
            return;
        }

        token.value = code;
        if (!['issue', 'return'].includes(op.value)) {
            confirmButton.disabled = false;
            status.textContent = 'Đã đọc mã. Kiểm tra thao tác rồi xác nhận.';
            return;
        }
        status.textContent = 'Đang tìm hồ sơ sinh viên…';
        borrowerName.value = '';
        studentId.value = '';
        borrowerPhone.value = '';

        const place = new URLSearchParams(location.search).get('place') === '2' ? '2' : '1';
        const params = new URLSearchParams({action:'cup-borrower', place, token:code, op:op.value});
        try {
            const response = await fetch(`index.php?${params}`, {
                credentials:'same-origin',
                cache:'no-store',
                headers:{Accept:'application/json'}
            });
            const profile = await response.json();
            if (sequence !== lookupSequence || token.value !== code) return;
            if (!response.ok) throw new Error(profile.message || 'Không tìm thấy lượt mượn này.');

            borrowerName.value = profile.fullname || '';
            studentId.value = profile.student_id || '';
            borrowerPhone.value = profile.phone || '';
            confirmButton.disabled = false;
            if (op.value === 'return') {
                status.textContent = [profile.fullname, profile.student_id, 'Kiểm tra mã trên cốc trước khi nhận lại.'].filter(Boolean).join(' · ');
                return;
            }
            status.textContent = profile.complete
                ? `Đã tìm thấy hồ sơ: ${profile.fullname} · MSSV ${profile.student_id}. Kiểm tra thông tin trước khi giao cốc.`
                : 'Hồ sơ còn thiếu thông tin. Nhân viên nhập các mục còn trống để lưu vào tài khoản.';
        } catch (error) {
            if (sequence !== lookupSequence) return;
            status.textContent = error.message || 'Chưa tra được hồ sơ. Kiểm tra mã rồi thử lại.';
        }
    }

    token.addEventListener('input', () => {
        clearTimeout(lookupTimer);
        ++lookupSequence;
        confirmButton.disabled = true;
        borrowerName.value = studentId.value = borrowerPhone.value = '';
        status.textContent = '';
        lookupTimer = setTimeout(lookupBorrower, 120);
    });

    function read() {
        if (!video.srcObject) return;
        if (video.readyState >= 2 && video.videoWidth) {
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            ctx.drawImage(video,0,0);
            const frame = ctx.getImageData(0,0,canvas.width,canvas.height);
            const result = jsQR(frame.data,frame.width,frame.height);
            if (result && /^[A-F0-9]{12}$/i.test(result.data)) {
                token.value = result.data;
                stop();
                token.dispatchEvent(new Event('input', {bubbles:true}));
                return;
            }
        }
        setTimeout(read,180);
    }
    scan.onclick = async () => {
        if (video.srcObject) return stop();
        status.textContent = '';
        scan.disabled = true;
        try {
            if (!navigator.mediaDevices?.getUserMedia) {
                throw new Error('Trình duyệt này chưa hỗ trợ camera. Hãy mở trang bằng Safari hoặc Chrome qua HTTPS.');
            }
            video.srcObject = await navigator.mediaDevices.getUserMedia({
                audio:false,
                video:{facingMode:{ideal:'environment'},width:{ideal:1280},height:{ideal:720}}
            });
            if (signal.aborted) return stop();
            video.hidden = false;
            scan.textContent = 'Dừng quét';
            await video.play();
            read();
        } catch (error) {
            stop();
            status.textContent = error.message || 'Không mở được camera. Hãy cấp quyền camera cho trang này hoặc nhập mã bằng tay.';
        } finally { scan.disabled = false; }
    };
    window.addEventListener('pagehide', stop, {signal});
    signal.addEventListener('abort', () => {
        ++lookupSequence;
        clearTimeout(lookupTimer);
        stop();
    });
});
