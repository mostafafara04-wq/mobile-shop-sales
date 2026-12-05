<div
    id="screen-lock-overlay"
    class="screen-lock-overlay"
    data-user-id="{{ auth()->id() }}"
    data-initially-locked="{{ session('screen_locked') ? '1' : '0' }}"
    data-lock-url="{{ route('screen-lock.lock') }}"
    data-unlock-url="{{ route('screen-lock.unlock') }}"
    role="dialog"
    aria-modal="true"
    aria-labelledby="screen-lock-title"
    @if (! session('screen_locked')) hidden @endif
>
    <style>
        .screen-lock-overlay {
            position: fixed;
            inset: 0;
            z-index: 2147483647;
            display: grid;
            place-items: center;
            padding: 20px;
            background: color-mix(in srgb, var(--bg, #16181b) 92%, #000);
            color: var(--text, #e8eaed);
        }

        .screen-lock-overlay[hidden] {
            display: none;
        }

        .screen-lock-card {
            width: min(100%, 390px);
            padding: 30px;
            border: 1px solid var(--line, #31363d);
            border-radius: 16px;
            background: var(--panel, #1e2125);
            box-shadow: var(--sh, 0 8px 30px rgba(0, 0, 0, .3));
            text-align: center;
        }

        .screen-lock-icon {
            display: grid;
            width: 58px;
            height: 58px;
            margin: 0 auto 16px;
            place-items: center;
            border-radius: 16px;
            background: var(--hover, #2a2e35);
            color: var(--acc, #94a3b8);
            font-size: 26px;
        }

        .screen-lock-card h2 {
            margin: 0 0 8px;
            color: var(--text, #e8eaed);
            font-size: 21px;
        }

        .screen-lock-card p {
            margin: 0 0 20px;
            color: var(--mute, #8d96a1);
        }

        .screen-lock-card input {
            box-sizing: border-box;
            width: 100%;
            margin-bottom: 12px;
            padding: 11px 12px;
            border: 1px solid var(--line, #31363d);
            border-radius: 9px;
            outline-color: var(--acc, #94a3b8);
            background: var(--panel2, #252930);
            color: var(--text, #e8eaed);
            font: inherit;
        }

        .screen-lock-card button {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid var(--acc, #94a3b8);
            border-radius: 9px;
            background: var(--acc, #94a3b8);
            color: var(--accfg, #16181b);
            cursor: pointer;
            font: inherit;
            font-weight: 600;
        }

        .screen-lock-card button:disabled {
            cursor: wait;
            opacity: .7;
        }

        .screen-lock-error {
            min-height: 20px;
            margin: 0 0 10px !important;
            color: var(--bad, #c97b7b) !important;
            font-size: 13px;
        }
    </style>

    <div class="screen-lock-card">
        <div class="screen-lock-icon" aria-hidden="true"><i class="bi bi-lock-fill"></i></div>
        <h2 id="screen-lock-title">الشاشة مقفلة</h2>
        <p>أدخل كلمة مرور حسابك للعودة إلى الصفحة.</p>
        <form id="screen-lock-form">
            <input
                id="screen-lock-password"
                name="password"
                type="password"
                autocomplete="current-password"
                aria-label="كلمة المرور"
                placeholder="كلمة المرور"
                required
            >
            <p id="screen-lock-error" class="screen-lock-error" role="alert" aria-live="polite"></p>
            <button id="screen-lock-submit" type="submit">فتح القفل</button>
        </form>
    </div>
</div>

<script>
    (() => {
        const overlay = document.getElementById('screen-lock-overlay');
        if (!overlay) return;

        const form = document.getElementById('screen-lock-form');
        const password = document.getElementById('screen-lock-password');
        const submit = document.getElementById('screen-lock-submit');
        const error = document.getElementById('screen-lock-error');
        const app = document.querySelector('.app');
        const toasts = document.getElementById('toasts');
        const userId = overlay.dataset.userId;
        const stateKey = `fixpoint-screen-lock:${userId}:state`;
        const activityKey = `fixpoint-screen-lock:${userId}:activity`;
        const channel = 'BroadcastChannel' in window
            ? new BroadcastChannel(`fixpoint-screen-lock:${userId}`)
            : null;
        const idleMilliseconds = 5 * 60 * 1000;
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
        let locked = false;
        let timer = null;
        let lastActivity = Date.now();
        let lastActivityBroadcast = 0;
        let focusBeforeLock = null;

        function readState() {
            try {
                return JSON.parse(localStorage.getItem(stateKey) || 'null');
            } catch (_) {
                return null;
            }
        }

        function publishState(isLocked) {
            const message = { type: isLocked ? 'locked' : 'unlocked', at: Date.now() };
            try {
                localStorage.setItem(stateKey, JSON.stringify(message));
            } catch (_) {}
            channel?.postMessage(message);
        }

        function setLocked(isLocked) {
            if (locked === isLocked) return;

            if (isLocked) {
                focusBeforeLock = document.activeElement;
                locked = true;
                clearTimeout(timer);
                overlay.hidden = false;
                if (app) app.inert = true;
                if (toasts) toasts.inert = true;
                error.textContent = '';
                password.value = '';
                requestAnimationFrame(() => password.focus());
                return;
            }

            locked = false;
            overlay.hidden = true;
            if (app) app.inert = false;
            if (toasts) toasts.inert = false;
            error.textContent = '';
            password.value = '';
            if (focusBeforeLock?.isConnected && typeof focusBeforeLock.focus === 'function') {
                focusBeforeLock.focus({ preventScroll: true });
            }
            focusBeforeLock = null;
            recordActivity(true);
        }

        function scheduleLock() {
            clearTimeout(timer);
            if (locked) return;

            const elapsed = Date.now() - lastActivity;
            timer = setTimeout(() => {
                let sharedActivity = 0;
                try {
                    sharedActivity = Number(localStorage.getItem(activityKey) || 0);
                } catch (_) {}

                if (sharedActivity > lastActivity) lastActivity = sharedActivity;

                if (Date.now() - lastActivity >= idleMilliseconds) {
                    lockScreen();
                } else {
                    scheduleLock();
                }
            }, Math.max(0, idleMilliseconds - elapsed));
        }

        function recordActivity(broadcast) {
            if (locked) return;
            lastActivity = Date.now();
            scheduleLock();

            if (!broadcast || lastActivity - lastActivityBroadcast < 750) return;
            lastActivityBroadcast = lastActivity;
            const message = { type: 'activity', at: lastActivity };
            try {
                localStorage.setItem(activityKey, String(lastActivity));
            } catch (_) {}
            channel?.postMessage(message);
        }

        async function saveLockToServer() {
            try {
                await fetch(overlay.dataset.lockUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json',
                    },
                });
            } catch (_) {
                error.textContent = 'تعذر الاتصال بالخادم. سيظل القفل ظاهرًا، حاول فتحه عند عودة الاتصال.';
            }
        }

        function lockScreen() {
            if (locked) return;
            setLocked(true);
            publishState(true);
            saveLockToServer();
        }

        function receiveMessage(message) {
            if (!message || typeof message !== 'object') return;

            if (message.type === 'locked') {
                setLocked(true);
            } else if (message.type === 'unlocked') {
                setLocked(false);
            } else if (message.type === 'activity' && !locked && Number(message.at) > lastActivity) {
                lastActivity = Number(message.at);
                scheduleLock();
            }
        }

        window.addEventListener('storage', event => {
            if (event.key === stateKey) {
                try {
                    receiveMessage(JSON.parse(event.newValue || 'null'));
                } catch (_) {}
            } else if (event.key === activityKey && !locked) {
                const timestamp = Number(event.newValue || 0);
                if (timestamp > lastActivity) {
                    lastActivity = timestamp;
                    scheduleLock();
                }
            }
        });
        channel?.addEventListener('message', event => receiveMessage(event.data));

        document.addEventListener('keydown', event => {
            if (locked && !overlay.contains(event.target)) {
                event.preventDefault();
                event.stopImmediatePropagation();
                password.focus();
            }
        }, true);

        form.addEventListener('submit', async event => {
            event.preventDefault();
            error.textContent = '';
            submit.disabled = true;

            try {
                const response = await fetch(overlay.dataset.unlockUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ password: password.value }),
                });
                const result = await response.json();

                if (!response.ok) {
                    error.textContent = result.message || 'تعذر فتح القفل. تحقق من كلمة المرور.';
                    password.value = '';
                    password.focus();
                    return;
                }

                setLocked(false);
                publishState(false);
            } catch (_) {
                error.textContent = 'تعذر الاتصال بالخادم. حاول مرة أخرى.';
            } finally {
                submit.disabled = false;
            }
        });

        document.addEventListener('pointerdown', () => recordActivity(true), { passive: true });
        document.addEventListener('pointermove', () => recordActivity(true), { passive: true });
        document.addEventListener('keydown', () => recordActivity(true), { passive: true });
        document.addEventListener('click', () => recordActivity(true), { passive: true });
        document.addEventListener('input', () => recordActivity(true), { passive: true });
        document.addEventListener('scroll', () => recordActivity(true), { passive: true, capture: true });
        document.addEventListener('wheel', () => recordActivity(true), { passive: true });
        document.addEventListener('touchstart', () => recordActivity(true), { passive: true });
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden && !locked) scheduleLock();
        });

        const serverLocked = overlay.dataset.initiallyLocked === '1';
        const savedState = readState();

        if (serverLocked || savedState?.type === 'locked') {
            setLocked(true);
            publishState(true);
            if (!serverLocked) saveLockToServer();
        } else {
            recordActivity(true);
        }
    })();
</script>
