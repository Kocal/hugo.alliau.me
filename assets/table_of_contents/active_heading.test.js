import { describe, expect, it } from "vitest";
import { findActiveHeadingId } from "./active_heading.js";

const headings = [
    { id: "intro", top: 300 },
    { id: "usage", top: 900 },
    { id: "conclusion", top: 1500 },
];

describe("findActiveHeadingId", () => {
    it("returns null before the first heading", () => {
        const offset = 100;
        const atBottom = false;

        const activeId = findActiveHeadingId(headings, offset, atBottom);

        expect(activeId).toBeNull();
    });

    it("returns the heading sitting exactly at the offset", () => {
        const offset = 300;
        const atBottom = false;

        const activeId = findActiveHeadingId(headings, offset, atBottom);

        expect(activeId).toBe("intro");
    });

    it("returns the last heading above the offset", () => {
        const offset = 1000;
        const atBottom = false;

        const activeId = findActiveHeadingId(headings, offset, atBottom);

        expect(activeId).toBe("usage");
    });

    it("returns the last heading once all are above the offset", () => {
        const offset = 2000;
        const atBottom = false;

        const activeId = findActiveHeadingId(headings, offset, atBottom);

        expect(activeId).toBe("conclusion");
    });

    it("returns the last heading at the bottom of the page even below the offset", () => {
        const offset = 1000;
        const atBottom = true;

        const activeId = findActiveHeadingId(headings, offset, atBottom);

        expect(activeId).toBe("conclusion");
    });

    it("returns null without headings", () => {
        const noHeadings = [];
        const offset = 1000;
        const atBottom = true;

        const activeId = findActiveHeadingId(noHeadings, offset, atBottom);

        expect(activeId).toBeNull();
    });
});
