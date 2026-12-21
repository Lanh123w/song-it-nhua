(() => {
    const wrapper = document.getElementById('pixel-pet-wrapper');
    const sprite = document.getElementById('pixel-pet-sprite');
    const shadow = document.getElementById('pixel-pet-shadow');
    const pointer = document.getElementById('pixel-pet-pointer');
    const controls = document.getElementById('pixel-pet-controls');
    const toggle = document.getElementById('pixel-pet-toggle');
    const panel = document.getElementById('pixel-pet-size-panel');
    const sizeInput = document.getElementById('pixel-pet-size');
    const sizeValue = document.getElementById('pixel-pet-size-value');
    const visibilityButton = document.getElementById('pixel-pet-visibility');
    const switcher = document.getElementById('pixel-pet-switcher');
    const chibiPets = window.PIXEL_PET_CHIBI || {};
    const bunnyPet = window.PIXEL_PET_BUNNY || '';

    if (!wrapper || !sprite || !controls || !toggle || !panel || !sizeInput || !switcher) return;

    const petTypes = ['panda', 'mushroom', 'chick', 'fox', 'fluffy', 'bunny'];
    const originalPetSvg = sprite.querySelector('svg')?.outerHTML || '';
    let width = window.innerWidth;
    let height = window.innerHeight;
    let size = readNumber('pixelPetSize', 60, 36, 180);
    let visible = localStorage.getItem('pixelPetVisible') !== 'false';
    let currentPet = localStorage.getItem('pixelPetCharacter') || 'fluffy';
    if (!petTypes.includes(currentPet)) currentPet = 'fluffy';

    let x = width * 0.25;
    let y = Math.min(height * 0.45, 270);
    let targetX = x;
    let targetY = y;
    let velocityX = 0;
    let velocityY = 0;
    let jumping = false;
    let jumpStart = 0;
    let jumpDuration = 560;
    let jumpFromX = x;
    let jumpFromY = y;
    let jumpToX = x;
    let jumpToY = y;
    let jumpArc = 90;
    let facing = 1;
    let walkPhase = 0;
    let lastTime = performance.now();
    let pointerX = null;
    let pointerY = null;

    function readNumber(key, fallback, minimum, maximum) {
        const storedValue = Number(localStorage.getItem(key));
        return Number.isFinite(storedValue) && storedValue >= minimum && storedValue <= maximum
            ? storedValue
            : fallback;
    }

    function renderPet(type) {
        currentPet = petTypes.includes(type) ? type : 'fluffy';
        sprite.classList.toggle('is-original-pet', currentPet === 'fluffy');
        sprite.classList.toggle('is-bunny-pet', currentPet === 'bunny');
        ['panda', 'mushroom', 'chick', 'fox'].forEach(pet => {
            sprite.classList.toggle(`is-${pet}-pet`, currentPet === pet);
        });

        if (currentPet === 'fluffy' && originalPetSvg) {
            sprite.innerHTML = originalPetSvg;
            const svg = sprite.querySelector('svg');
            svg.setAttribute('viewBox', '0 -5 24 26');
            svg.setAttribute('preserveAspectRatio', 'xMidYMax meet');
        } else if (currentPet === 'bunny') {
            sprite.innerHTML = bunnyPet;
        } else {
            sprite.innerHTML = chibiPets[currentPet] || chibiPets.panda || '';
        }

        localStorage.setItem('pixelPetCharacter', currentPet);
        updatePetButtons();
        updateSize();
    }

    function updatePetButtons() {
        switcher.querySelectorAll('[data-pet]').forEach(button => {
            const selected = button.dataset.pet === currentPet;
            button.classList.toggle('is-selected', selected);
            button.setAttribute('aria-pressed', String(selected));
        });
    }

    function updateSize() {
        const isOriginal = currentPet === 'fluffy';
        const isBunny = currentPet === 'bunny';
        const displayHeight = size * (isOriginal ? 26 / 24 : isBunny ? 130 / 140 : 1);
        sprite.style.width = `${size}px`;
        sprite.style.height = `${displayHeight}px`;
        wrapper.style.setProperty('--pixel-pet-size', `${size}px`);
        sizeInput.value = String(size);
        sizeValue.value = String(size);
        sizeValue.textContent = String(size);
        localStorage.setItem('pixelPetSize', String(size));
    }

    function updateVisibility() {
        wrapper.hidden = !visible;
        visibilityButton.textContent = visible ? 'Tắt pet' : 'Bật pet';
        visibilityButton.setAttribute('aria-pressed', String(visible));
        if (!visible) document.documentElement.classList.remove('pet-pointer-under');
    }

    function syncPointerLayer(jumpHeight = 0) {
        if (!pointer || !visible || pointerX === null || pointerY === null) {
            document.documentElement.classList.remove('pet-pointer-under');
            return;
        }

        const petHeight = size * (currentPet === 'fluffy' ? 26 / 24 : currentPet === 'bunny' ? 130 / 140 : 1);
        const pointerOverPet = Math.abs(pointerX - x) <= size / 2
            && Math.abs(pointerY - (y - jumpHeight)) <= petHeight / 2;
        pointer.style.left = `${pointerX}px`;
        pointer.style.top = `${pointerY}px`;
        document.documentElement.classList.toggle('pet-pointer-under', pointerOverPet);
    }

    function jumpTo(clientX, clientY, duration = 560, arc = 90) {
        jumping = true;
        jumpStart = performance.now();
        jumpDuration = duration;
        jumpFromX = x;
        jumpFromY = y;
        jumpToX = Math.max(size / 2, Math.min(width - size / 2, clientX));
        jumpToY = Math.max(size / 2, Math.min(height - size / 2, clientY));
        jumpArc = arc;
        if (jumpToX < x) facing = -1;
        if (jumpToX > x) facing = 1;
        wrapper.classList.add('pet-moving');
    }

    renderPet(currentPet);
    updateVisibility();
    if (shadow) {
        shadow.hidden = false;
        shadow.style.display = 'block';
    }

    visibilityButton.addEventListener('click', () => {
        visible = !visible;
        localStorage.setItem('pixelPetVisible', String(visible));
        updateVisibility();
    });

    switcher.addEventListener('click', event => {
        const button = event.target.closest('[data-pet]');
        if (!button) return;
        renderPet(button.dataset.pet);
        jumpTo(x + width / 2, y, 430, 48);
    });

    toggle.addEventListener('click', () => {
        const isOpen = toggle.getAttribute('aria-expanded') === 'true';
        toggle.setAttribute('aria-expanded', String(!isOpen));
        panel.hidden = isOpen;
    });

    sizeInput.addEventListener('input', event => {
        size = Math.max(36, Math.min(180, Number(event.currentTarget.value) || 60));
        updateSize();
    });

    document.addEventListener('pointermove', event => {
        if (event.pointerType === 'mouse' || event.pointerType === 'pen') {
            pointerX = event.clientX;
            pointerY = event.clientY;
            syncPointerLayer();
        } else {
            pointerX = null;
            pointerY = null;
            document.documentElement.classList.remove('pet-pointer-under');
        }

        if (!visible || controls.contains(event.target)) return;
        targetX = Math.max(size / 2, Math.min(width - size / 2, event.clientX));
        targetY = Math.max(size / 2, Math.min(height - size / 2, event.clientY));

        // Cursor movement takes priority over a click jump so the pet never
        // continues toward an outdated destination after the pointer moves.
        if (jumping) {
            jumping = false;
            if (shadow) {
                shadow.style.transform = 'translateX(-50%) scale(1)';
                shadow.style.opacity = '0.22';
            }
        }
    });

    document.addEventListener('pointerout', event => {
        if (event.relatedTarget !== null) return;
        pointerX = null;
        pointerY = null;
        document.documentElement.classList.remove('pet-pointer-under');
    });

    window.addEventListener('blur', () => {
        pointerX = null;
        pointerY = null;
        document.documentElement.classList.remove('pet-pointer-under');
    });

    document.addEventListener('click', event => {
        if (!visible || controls.contains(event.target)) return;
        if (event.target.closest('a, button, input, textarea, select, label')) return;
        jumpTo(event.clientX, event.clientY, 500, Math.min(95, size * 1.5));
    });

    window.addEventListener('resize', () => {
        width = window.innerWidth;
        height = window.innerHeight;
        x = Math.max(size / 2, Math.min(width - size / 2, x));
        y = Math.max(size / 2, Math.min(height - size / 2, y));
        targetX = Math.max(size / 2, Math.min(width - size / 2, targetX));
        targetY = Math.max(size / 2, Math.min(height - size / 2, targetY));
    });

    window.addEventListener('load', () => jumpTo(width * 0.28, Math.min(height * 0.45, 270), 700, 60), { once: true });
    if (document.readyState === 'complete') {
        jumpTo(width * 0.28, Math.min(height * 0.45, 270), 700, 60);
    }

    function animate(now) {
        requestAnimationFrame(animate);
        if (!visible) return;

        const dt = Math.min(0.04, Math.max(0.001, (now - lastTime) / 1000));
        lastTime = now;
        let jumpHeight = 0;
        let moveX = 0;
        let moveY = 0;

        if (jumping) {
            const progress = Math.min(1, (now - jumpStart) / jumpDuration);
            const eased = progress * progress * (3 - 2 * progress);
            const previousX = x;
            const previousY = y;
            x = jumpFromX + (jumpToX - jumpFromX) * eased;
            y = jumpFromY + (jumpToY - jumpFromY) * eased;
            jumpHeight = 4 * jumpArc * progress * (1 - progress);
            moveX = (x - previousX) / dt;
            moveY = (y - previousY) / dt;

            if (shadow) {
                const shadowScale = Math.max(0.42, 1 - jumpHeight / 190);
                shadow.style.transform = `translateX(-50%) scale(${shadowScale})`;
                shadow.style.opacity = String(Math.max(0.28, 1 - jumpHeight / 180));
            }
            if (progress >= 1) jumping = false;
        } else {
            const dx = targetX - x;
            const dy = targetY - y;
            const distance = Math.hypot(dx, dy);
            if (distance > 2) {
                const easing = 1 - Math.exp(-dt * 24);
                const nextX = x + dx * easing;
                const nextY = y + dy * easing;
                moveX = (nextX - x) / dt;
                moveY = (nextY - y) / dt;
                x = nextX;
                y = nextY;
                walkPhase += dt * Math.min(18, 7 + distance * 0.035);
            }
        }

        if (moveX < -4) facing = -1;
        if (moveX > 4) facing = 1;
        const isMoving = jumping || Math.hypot(moveX, moveY) > 4;
        wrapper.classList.toggle('pet-moving', isMoving);
        wrapper.classList.toggle('is-walking', isMoving);

        const isOriginal = currentPet === 'fluffy';
        const isBunny = currentPet === 'bunny';
        const petHeight = size * (isOriginal ? 26 / 24 : isBunny ? 130 / 140 : 1);
        const top = y - jumpHeight - petHeight / 2;
        sprite.style.left = `${x}px`;
        sprite.style.top = `${top}px`;
        sprite.style.transform = `translateX(-50%) scaleX(${facing}) rotate(${Math.sin(walkPhase) * (isMoving ? 2 : 0.4)}deg)`;
        syncPointerLayer(jumpHeight);

        if (shadow) {
            shadow.style.left = `${x}px`;
            shadow.style.top = `${y + size * 0.38}px`;
            if (!jumping) {
                shadow.style.transform = `translateX(-50%) scale(${isMoving ? 0.9 : 1})`;
                shadow.style.opacity = isMoving ? '0.17' : '0.22';
            }
        }
    }

    requestAnimationFrame(animate);
})();
