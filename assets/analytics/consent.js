export const GRANTED = "granted";
export const DENIED = "denied";

const STORAGE_KEY = "analytics-consent";
const LIFETIME = 182 * 24 * 60 * 60 * 1000;

export function readConsent(window, now = Date.now()) {
    try {
        const { choice, savedAt } = JSON.parse(window.localStorage.getItem(STORAGE_KEY)) ?? {};
        const isKnown = choice === GRANTED || choice === DENIED;

        return isKnown && now - savedAt < LIFETIME ? choice : null;
    } catch {
        return null;
    }
}

export function writeConsent(window, choice, now = Date.now()) {
    try {
        window.localStorage.setItem(STORAGE_KEY, JSON.stringify({ choice, savedAt: now }));
    } catch {
        // Storage can be blocked or full: the choice then only applies to the current page.
    }
}
