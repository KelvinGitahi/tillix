<!-- Login Screen — PIN Pad -->
<div class="login-screen">
    <div class="login-card">
        <div class="login-logo">VT</div>
        <h1 class="login-title">Viva Trends</h1>
        <p class="login-subtitle">Enter your PIN to continue</p>

        <div class="pin-display" id="pinDisplay">
            <div class="pin-dot" data-index="0"></div>
            <div class="pin-dot" data-index="1"></div>
            <div class="pin-dot" data-index="2"></div>
            <div class="pin-dot" data-index="3"></div>
            <div class="pin-dot" data-index="4"></div>
            <div class="pin-dot" data-index="5"></div>
        </div>

        <div class="pin-pad" id="pinPad">
            <button class="pin-key" data-key="1">1</button>
            <button class="pin-key" data-key="2">2</button>
            <button class="pin-key" data-key="3">3</button>
            <button class="pin-key" data-key="4">4</button>
            <button class="pin-key" data-key="5">5</button>
            <button class="pin-key" data-key="6">6</button>
            <button class="pin-key" data-key="7">7</button>
            <button class="pin-key" data-key="8">8</button>
            <button class="pin-key" data-key="9">9</button>
            <button class="pin-key key-clear" data-key="clear">Clear</button>
            <button class="pin-key" data-key="0">0</button>
            <button class="pin-key key-enter" data-key="enter"><i class="bi bi-arrow-right"></i></button>
        </div>

        <div class="login-error" id="loginError"></div>
    </div>
</div>

<script>
(function() {
    let pin = '';
    const maxLen = 6;
    const dots = document.querySelectorAll('#pinDisplay .pin-dot');
    const errorEl = document.getElementById('loginError');

    function updateDots() {
        dots.forEach((dot, i) => {
            dot.classList.toggle('filled', i < pin.length);
            dot.classList.remove('error');
        });
    }

    function showError(msg) {
        errorEl.textContent = msg;
        dots.forEach(d => d.classList.add('error'));
        setTimeout(() => {
            pin = '';
            updateDots();
            errorEl.textContent = '';
        }, 1200);
    }

    async function submitPin() {
        if (pin.length < 4) {
            showError('PIN must be at least 4 digits');
            return;
        }

        try {
            const resp = await App.api('auth', { action: 'login', pin: pin }, 'POST');
            if (resp.success) {
                App.onLogin(resp.user);
            } else {
                showError(resp.error || 'Invalid PIN');
            }
        } catch (e) {
            showError('Connection error');
        }
    }

    // Click handlers
    document.getElementById('pinPad').addEventListener('click', (e) => {
        const btn = e.target.closest('.pin-key');
        if (!btn) return;

        const key = btn.dataset.key;

        if (key === 'clear') {
            pin = '';
            updateDots();
            errorEl.textContent = '';
        } else if (key === 'enter') {
            submitPin();
        } else {
            if (pin.length < maxLen) {
                pin += key;
                updateDots();
                // Auto-submit at 6 digits
                if (pin.length === maxLen) {
                    setTimeout(submitPin, 200);
                }
            }
        }
    });

    // Keyboard support
    document.addEventListener('keydown', (e) => {
        if (App.currentPage !== 'login') return;
        if (e.key >= '0' && e.key <= '9') {
            if (pin.length < maxLen) {
                pin += e.key;
                updateDots();
                if (pin.length === maxLen) setTimeout(submitPin, 200);
            }
        } else if (e.key === 'Backspace') {
            pin = pin.slice(0, -1);
            updateDots();
        } else if (e.key === 'Enter') {
            submitPin();
        }
    });
})();
</script>
