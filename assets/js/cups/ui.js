(() => {
    document.querySelectorAll('.cup-qr').forEach(box => {
        const qr = qrcode(0, 'M');
        qr.addData(box.dataset.qr || location.origin + location.pathname + '?action=cups&place=' + (new URLSearchParams(location.search).get('place') === '2' ? '2' : '1'));
        qr.make();
        box.innerHTML = qr.createSvgTag(5, 20);
        if (box.hasAttribute('data-station')) {
            const svg = box.querySelector('svg');
            svg.setAttribute('xmlns','http://www.w3.org/2000/svg');
            document.querySelector('#save-qr').href = URL.createObjectURL(new Blob([svg.outerHTML], {type:'image/svg+xml'}));
        }
    });
    const form = document.querySelector('#station-form');
    if (!form) return;
    const {op, cup, token, borrower_name: borrowerName, student_id: studentId, borrower_phone: borrowerPhone} = form.elements;
    const borrowerFields = form.querySelector('#borrower-fields');
    const video = form.querySelector('video');
    const scan = form.querySelector('#scan');
    const status = form.querySelector('#scan-status');
    function update() {
        cup.value = '';
        cup.disabled = document.querySelector('#pick-cup').hidden = op.value === 'redeem';
        const collectingBorrower = op.value === 'issue';
        borrowerFields.hidden = !collectingBorrower;
        borrowerName.required = collectingBorrower;
        studentId.required = collectingBorrower;
        borrowerPhone.required = collectingBorrower;
        for (const item of cup.options) {
            if (item.value) item.disabled = item.hidden = item.dataset.kind !== op.value;
        }
        document.querySelector('#confirm-cup').textContent = 'Xác nhận ' + op.selectedOptions[0].textContent.toLowerCase();
    }
    op.onchange = update;
    update();
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d', {willReadFrequently:true});
    function stop() {
        video.srcObject?.getTracks().forEach(track => track.stop());
        video.srcObject = null;
        video.hidden = true;
        scan.textContent = 'Quét mã QR';
    }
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
                status.textContent = 'Đã đọc mã. Kiểm tra trước khi xác nhận.';
                stop();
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
            video.srcObject = await navigator.mediaDevices.getUserMedia({video:{facingMode:'environment',width:{ideal:640}}});
            video.hidden = false;
            scan.textContent = 'Dừng quét';
            await video.play();
            read();
        } catch {
            stop();
            status.textContent = 'Không mở được camera. Hãy nhập mã bằng tay.';
        } finally { scan.disabled = false; }
    };
    window.addEventListener('pagehide',stop);
})();
