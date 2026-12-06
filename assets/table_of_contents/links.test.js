import { describe, expect, it } from "vitest";
import {
    isTargetCurrent,
    markCurrentLink,
    readLinkHeadingIds,
    supportsTargetCurrent,
} from "./links.js";

function fakeLink(attributes = {}, matching = []) {
    return {
        attributes: { ...attributes },
        getAttribute(name) {
            return this.attributes[name] ?? null;
        },
        setAttribute(name, value) {
            this.attributes[name] = value;
        },
        removeAttribute(name) {
            delete this.attributes[name];
        },
        matches: (selector) => matching.includes(selector),
    };
}

describe("readLinkHeadingIds", () => {
    it("returns the id each link points to, in link order", () => {
        const links = [
            fakeLink({ href: "#content-Intro" }),
            fakeLink({ href: "#content-50%" }),
            fakeLink({ href: "#content-Intro" }),
        ];

        const ids = readLinkHeadingIds(links);

        expect(ids).toEqual(["content-Intro", "content-50%", "content-Intro"]);
    });
});

describe("supportsTargetCurrent", () => {
    it("asks the browser for scroll-target-group support", () => {
        const css = { supports: (declaration) => declaration === "scroll-target-group: auto" };

        const supported = supportsTargetCurrent(css);

        expect(supported).toBe(true);
    });
});

describe("isTargetCurrent", () => {
    it("is true when the link matches :target-current", () => {
        const link = fakeLink({}, [":target-current"]);

        const current = isTargetCurrent(link);

        expect(current).toBe(true);
    });

    it("is false otherwise", () => {
        const link = fakeLink();

        const current = isTargetCurrent(link);

        expect(current).toBe(false);
    });
});

describe("markCurrentLink", () => {
    it("sets aria-current on the current link", () => {
        const link = fakeLink();
        const isCurrent = true;

        markCurrentLink(link, isCurrent);

        expect(link.getAttribute("aria-current")).toBe("true");
    });

    it("removes aria-current from a link that is no longer current", () => {
        const link = fakeLink({ "aria-current": "true" });
        const isCurrent = false;

        markCurrentLink(link, isCurrent);

        expect(link.getAttribute("aria-current")).toBeNull();
    });
});
