import { describe, expect, it } from "vitest";
import { DENIED, GRANTED, readConsent, writeConsent } from "./consent.js";

const DAY = 24 * 60 * 60 * 1000;

function fakeWindow(entries = {}) {
    const items = new Map(Object.entries(entries));

    return {
        localStorage: {
            getItem: (key) => items.get(key) ?? null,
            setItem: (key, value) => items.set(key, value),
        },
    };
}

function windowWithBlockedStorage() {
    return {
        get localStorage() {
            throw new Error("blocked");
        },
    };
}

describe("consent", () => {
    it("has no choice by default", () => {
        const window = fakeWindow();

        const consent = readConsent(window);

        expect(consent).toBeNull();
    });

    it.each([GRANTED, DENIED])("remembers the %s choice", (choice) => {
        const window = fakeWindow();
        writeConsent(window, choice, 0);

        const consent = readConsent(window, 181 * DAY);

        expect(consent).toBe(choice);
    });

    it("forgets the choice after six months", () => {
        const window = fakeWindow();
        writeConsent(window, GRANTED, 0);

        const consent = readConsent(window, 183 * DAY);

        expect(consent).toBeNull();
    });

    it.each(["not json", '{"choice":"maybe","savedAt":0}', '{"choice":"granted"}', "null"])(
        "ignores the invalid stored value %s",
        (value) => {
            const window = fakeWindow({ "analytics-consent": value });

            const consent = readConsent(window, 0);

            expect(consent).toBeNull();
        },
    );

    it("has no choice when the storage is blocked", () => {
        const window = windowWithBlockedStorage();

        const consent = readConsent(window);

        expect(consent).toBeNull();
    });

    it("does not fail when the choice cannot be saved", () => {
        const window = windowWithBlockedStorage();

        const write = () => writeConsent(window, GRANTED);

        expect(write).not.toThrow();
    });
});
