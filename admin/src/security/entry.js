/**
 * AqTide admin tab-entry credential helpers.
 *
 * The credential is an opaque, short-lived server-issued token kept in
 * sessionStorage. It intentionally does not use localStorage: a new tab or
 * window must start the entry check again, while account logout keeps the
 * current tab trusted until the server-side TTL expires.
 */
export const ENTRY_STORAGE_KEY = 'aqtide.admin.entry.v1';
export const ENTRY_CONTEXT_KEY = 'aqtide.admin.context.v1';
export const ENTRY_HEADER = 'X-AqTide-Admin-Entry';

const WINDOW_PREFIX = 'aqtide-admin-tab:';

function storage() {
    try {
        return window.sessionStorage;
    } catch {
        return null;
    }
}

function windowContext() {
    if (typeof window === 'undefined') return '';
    return window.name.startsWith(WINDOW_PREFIX) ? window.name : '';
}

function newContext() {
    const random = typeof crypto?.randomUUID === 'function'
        ? crypto.randomUUID()
        : `${Date.now()}-${Math.random().toString(36).slice(2)}`;
    return `${WINDOW_PREFIX}${random}`;
}

export function getEntryToken() {
    const store = storage();
    if (store === null) return '';

    const token = store.getItem(ENTRY_STORAGE_KEY) || '';
    const savedContext = store.getItem(ENTRY_CONTEXT_KEY) || '';
    if (token !== '' && (windowContext() === '' || savedContext !== windowContext())) {
        clearEntryToken();
        return '';
    }

    return token;
}

export function rememberEntryToken(token) {
    const value = String(token || '');
    const store = storage();
    if (store === null || value === '') return false;

    if (windowContext() === '') window.name = newContext();
    store.setItem(ENTRY_STORAGE_KEY, value);
    store.setItem(ENTRY_CONTEXT_KEY, window.name);
    return true;
}

export function clearEntryToken() {
    const store = storage();
    if (store !== null) {
        store.removeItem(ENTRY_STORAGE_KEY);
        store.removeItem(ENTRY_CONTEXT_KEY);
    }
    if (windowContext() !== '') window.name = '';
}
