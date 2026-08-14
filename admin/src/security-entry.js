import {
    ENTRY_HEADER,
    clearEntryToken,
    getEntryToken,
    rememberEntryToken,
} from './security/entry';

const body = document.body;
const form = document.querySelector('#aq-admin-security-form');
const message = document.querySelector('.aq-admin-security-message');
const button = form?.querySelector('button[type="submit"]');
const transition = document.querySelector('[data-security-transition]');
const transitionPercent = transition?.querySelector('[data-security-transition-percent]');
const transitionFill = transition?.querySelector('[data-security-transition-fill]');
const transitionBar = transition?.querySelector('[role="progressbar"]');
const entryPath = body?.dataset.entryPath || '/aq-admin';
let progressFrame = 0;
let transitionStartedAt = 0;

function returnPath() {
    const requested = new URLSearchParams(window.location.search).get('return') || '';
    if (requested === '') return entryPath;

    try {
        const url = new URL(requested, window.location.origin);
        const isSameOrigin = url.origin === window.location.origin;
        const isEntryPath = url.pathname === entryPath || url.pathname.startsWith(`${entryPath}/`);
        const isSecurityPath = url.pathname === `${entryPath}/security`
            || url.pathname === `${entryPath}/security/session`;
        if (!isSameOrigin || !isEntryPath || isSecurityPath) return entryPath;

        return `${url.pathname}${url.search}${url.hash}`;
    } catch {
        return entryPath;
    }
}

function ready() {
    hideTransition();
    body?.classList.remove('is-restoring');
    body?.classList.add('is-ready');
}

function renderTransitionProgress(value) {
    const progress = Math.max(0, Math.min(100, Math.round(value)));
    if (transitionPercent) transitionPercent.textContent = `${progress}%`;
    if (transitionFill) transitionFill.style.transform = `scaleX(${progress / 100})`;
    if (transitionBar) transitionBar.setAttribute('aria-valuenow', String(progress));
}

function stopTransitionProgress() {
    if (progressFrame !== 0) window.cancelAnimationFrame(progressFrame);
    progressFrame = 0;
}

function startTransitionProgress() {
    stopTransitionProgress();
    transitionStartedAt = window.performance.now();

    const tick = (now) => {
        const progress = Math.min(94, ((now - transitionStartedAt) / 900) * 94);
        renderTransitionProgress(progress);
        if (progress < 94) progressFrame = window.requestAnimationFrame(tick);
    };

    progressFrame = window.requestAnimationFrame(tick);
}

function showTransition() {
    if (!transition) return;
    transition.setAttribute('aria-hidden', 'false');
    body?.classList.add('is-transitioning');
    renderTransitionProgress(0);
    startTransitionProgress();
}

function hideTransition() {
    stopTransitionProgress();
    body?.classList.remove('is-transitioning');
    transition?.setAttribute('aria-hidden', 'true');
    renderTransitionProgress(0);
}

function completeTransition(callback) {
    stopTransitionProgress();
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const elapsed = window.performance.now() - transitionStartedAt;
    const minimumDuration = reducedMotion ? 0 : 360;
    const wait = Math.max(0, minimumDuration - elapsed);

    window.setTimeout(() => {
        renderTransitionProgress(100);
        window.setTimeout(callback, reducedMotion ? 0 : 180);
    }, wait);
}

async function restoreTab() {
    const token = getEntryToken();
    if (token === '') {
        ready();
        return;
    }

    body?.classList.add('is-restoring');
    try {
        const response = await fetch(`${entryPath}/security/session`, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json', [ENTRY_HEADER]: token },
        });
        if (response.ok) {
            window.location.replace(returnPath());
            return;
        }
    } catch {
        // The regular entry UI is shown below so a transient network failure is retryable.
    }

    clearEntryToken();
    ready();
}

form?.addEventListener('submit', async (event) => {
    event.preventDefault();
    body?.classList.add('is-restoring');
    showTransition();
    if (button) button.disabled = true;

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
            body: new URLSearchParams(new FormData(form)),
        });
        const payload = await response.json();
        if (!response.ok || payload.verified !== true || typeof payload.token !== 'string') {
            throw new Error(payload.message || '安全验证未通过，请稍后重试。');
        }

        rememberEntryToken(payload.token);
        completeTransition(() => window.location.replace(returnPath()));
    } catch (error) {
        if (message) message.textContent = error instanceof Error ? error.message : '安全验证未通过，请稍后重试。';
        if (button) button.disabled = false;
        ready();
    }
});

restoreTab();
