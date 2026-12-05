<div id="global-operation-loader" class="global-operation-loader" role="status" aria-live="polite" aria-label="جاري تنفيذ العملية..." hidden>
    <div class="global-operation-loader__card">
        <span class="global-operation-loader__spinner" aria-hidden="true"></span>
        <span class="global-operation-loader__message">جاري تنفيذ العملية...</span>
    </div>
</div>

<style>
    .global-operation-loader {
        position: fixed;
        inset: 0;
        z-index: 2147483000;
        display: grid;
        place-items: center;
        padding: 20px;
        background: rgba(12, 15, 19, .58);
        -webkit-backdrop-filter: blur(7px);
        backdrop-filter: blur(7px);
    }

    .global-operation-loader[hidden] {
        display: none;
    }

    .global-operation-loader__card {
        display: flex;
        min-width: min(260px, 100%);
        flex-direction: column;
        align-items: center;
        gap: 18px;
        padding: 28px 34px;
        border: 1px solid color-mix(in srgb, var(--line, #31363d) 75%, transparent);
        border-radius: 18px;
        background: color-mix(in srgb, var(--panel, #1e2125) 82%, transparent);
        box-shadow: 0 18px 60px rgba(0, 0, 0, .35);
        -webkit-backdrop-filter: blur(18px);
        backdrop-filter: blur(18px);
        color: var(--text, #e8eaed);
        text-align: center;
    }

    .global-operation-loader__spinner {
        width: 48px;
        height: 48px;
        border: 4px solid color-mix(in srgb, var(--acc, #94a3b8) 24%, transparent);
        border-top-color: var(--acc, #94a3b8);
        border-radius: 50%;
        animation: global-operation-loader-spin .8s linear infinite;
    }

    .global-operation-loader__message {
        font-size: 15px;
        font-weight: 600;
        letter-spacing: .1px;
    }

    @keyframes global-operation-loader-spin {
        to { transform: rotate(360deg); }
    }

    @media (prefers-reduced-motion: reduce) {
        .global-operation-loader__spinner {
            animation-duration: 1.8s;
        }
    }
</style>

<script>
    (() => {
        const loader = document.getElementById('global-operation-loader');
        if (!loader) return;

        let activeAjaxRequests = 0;
        let activeNativeForm = false;
        const disabledSubmitButtons = new Set();

        function updateVisibility() {
            loader.hidden = !activeNativeForm && activeAjaxRequests === 0;
        }

        function startAjaxOperation() {
            activeAjaxRequests += 1;
            updateVisibility();
        }

        function finishAjaxOperation() {
            activeAjaxRequests = Math.max(0, activeAjaxRequests - 1);
            updateVisibility();
        }

        function isReadOnlyMethod(method) {
            return ['GET', 'HEAD', 'OPTIONS'].includes(String(method || 'GET').toUpperCase());
        }

        function isLockRequest(url) {
            try {
                return /\/screen-lock\/(lock|unlock)$/.test(new URL(url, window.location.href).pathname);
            } catch (_) {
                return false;
            }
        }

        document.addEventListener('submit', event => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || event.defaultPrevented) return;
            if (form.id === 'screen-lock-form' || form.hasAttribute('data-no-loader')) return;
            if (form.getAttribute('action')?.trim() === '#') return;

            const methodOverride = form.querySelector('input[name="_method"]')?.value;
            const method = methodOverride || form.method;
            if (isReadOnlyMethod(method)) return;
            if (form.dataset.globalLoaderSubmitting === 'true') {
                event.preventDefault();
                return;
            }

            form.dataset.globalLoaderSubmitting = 'true';
            activeNativeForm = true;
            updateVisibility();

            const submitButtons = event.submitter
                ? [event.submitter]
                : form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]');

            for (const button of submitButtons) {
                if (!button.disabled) {
                    button.disabled = true;
                    disabledSubmitButtons.add(button);
                }
            }

            setTimeout(() => {
                if (event.defaultPrevented) {
                    form.dataset.globalLoaderSubmitting = 'false';
                    activeNativeForm = false;
                    for (const button of disabledSubmitButtons) button.disabled = false;
                    disabledSubmitButtons.clear();
                    updateVisibility();
                }
            }, 0);
        });

        if (typeof window.fetch === 'function') {
            const originalFetch = window.fetch.bind(window);
            window.fetch = (input, init = {}) => {
                const method = init.method || input?.method || 'GET';
                const url = typeof input === 'string' ? input : input?.url || '';
                if (isReadOnlyMethod(method) || isLockRequest(url)) {
                    return originalFetch(input, init);
                }

                startAjaxOperation();
                try {
                    return Promise.resolve(originalFetch(input, init)).finally(finishAjaxOperation);
                } catch (error) {
                    finishAjaxOperation();
                    throw error;
                }
            };
        }

        if (window.jQuery) {
            window.jQuery(document)
                .on('ajaxSend.globalOperationLoader', (event, xhr, settings) => {
                    if (isReadOnlyMethod(settings.type) || isLockRequest(settings.url)) return;
                    xhr.globalOperationLoaderActive = true;
                    startAjaxOperation();
                })
                .on('ajaxComplete.globalOperationLoader', (event, xhr) => {
                    if (!xhr.globalOperationLoaderActive) return;
                    xhr.globalOperationLoaderActive = false;
                    finishAjaxOperation();
                });
        }

        window.AppLoading = {
            show: startAjaxOperation,
            hide: finishAjaxOperation,
        };

        window.addEventListener('pageshow', () => {
            activeNativeForm = false;
            for (const button of disabledSubmitButtons) button.disabled = false;
            disabledSubmitButtons.clear();
            updateVisibility();
        });
    })();
</script>
