import { describe, expect, it } from "vitest";
import {
    analyticsCookieNames,
    cookieDomains,
    disableGoogleAnalytics,
    enableGoogleAnalytics,
} from "./google_analytics.js";

function fakeWindow({ cookie = "", hostname = "blog.example.com" } = {}) {
    const scripts = [];
    const writtenCookies = [];

    return {
        writtenCookies,
        location: { hostname },
        document: {
            scripts,
            createElement: () => ({}),
            head: { append: (script) => scripts.push(script) },
            get cookie() {
                return cookie;
            },
            set cookie(value) {
                writtenCookies.push(value);
            },
        },
    };
}

describe("enableGoogleAnalytics", () => {
    it("loads the script and configures the property", () => {
        const window = fakeWindow();

        enableGoogleAnalytics("G-TEST", window);

        expect(window.document.scripts.map((script) => script.src)).toEqual([
            "https://www.googletagmanager.com/gtag/js?id=G-TEST",
        ]);
        expect([...window.dataLayer[1]]).toEqual(["config", "G-TEST"]);
        expect(window["ga-disable-G-TEST"]).toBe(false);
    });

    it("loads the script only once", () => {
        const window = fakeWindow();
        enableGoogleAnalytics("G-TEST", window);

        enableGoogleAnalytics("G-TEST", window);

        expect(window.document.scripts).toHaveLength(1);
        expect(window.dataLayer).toHaveLength(2);
    });
});

describe("disableGoogleAnalytics", () => {
    it("stops the tracking and expires the cookies on every parent domain", () => {
        const window = fakeWindow({ cookie: "_ga=1; theme=dark" });

        disableGoogleAnalytics("G-TEST", window);

        expect(window["ga-disable-G-TEST"]).toBe(true);
        expect(window.writtenCookies).toEqual([
            "_ga=; Max-Age=0; Path=/; Domain=blog.example.com",
            "_ga=; Max-Age=0; Path=/; Domain=example.com",
            "_ga=; Max-Age=0; Path=/; Domain=com",
        ]);
    });
});

describe("analyticsCookieNames", () => {
    it("keeps only the Google Analytics cookies", () => {
        const cookie = "_ga=1; _ga_ABC=2; _gallery=3; session=4";

        const names = analyticsCookieNames(cookie);

        expect(names).toEqual(["_ga", "_ga_ABC"]);
    });
});

describe("cookieDomains", () => {
    it("lists the hostname and its parents", () => {
        const domains = cookieDomains("hugo.alliau.me");

        expect(domains).toEqual(["hugo.alliau.me", "alliau.me", "me"]);
    });
});
