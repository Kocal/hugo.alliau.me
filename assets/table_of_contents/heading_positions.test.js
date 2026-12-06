import { describe, expect, it } from "vitest";
import { isAtBottom, readHeadingPositions, readScrollOffset } from "./heading_positions.js";

function fakeElement(top, scrollMarginTop) {
    return { top, scrollMarginTop, getBoundingClientRect: () => ({ top }) };
}

const getStyle = (element) => ({
    scrollMarginTop: element.scrollMarginTop,
    scrollPaddingTop: element.scrollPaddingTop,
});

describe("readHeadingPositions", () => {
    it("subtracts each heading scroll margin from its top", () => {
        const elements = { intro: fakeElement(500, "48px"), usage: fakeElement(900, "0px") };
        const root = { getElementById: (id) => elements[id] ?? null };

        const positions = readHeadingPositions(["intro", "usage"], root, getStyle);

        expect(positions).toEqual([
            { id: "intro", top: 452 },
            { id: "usage", top: 900 },
        ]);
    });

    it("reads a heading once when several links point to it", () => {
        const intro = fakeElement(500, "0px");
        const root = { getElementById: (id) => (id === "intro" ? intro : null) };
        const ids = ["intro", "intro"];

        const positions = readHeadingPositions(ids, root, getStyle);

        expect(positions).toEqual([{ id: "intro", top: 500 }]);
    });

    it("skips ids without a matching element", () => {
        const root = { getElementById: () => null };

        const positions = readHeadingPositions(["missing"], root, getStyle);

        expect(positions).toEqual([]);
    });
});

describe("readScrollOffset", () => {
    it("adds one pixel to the scroll padding", () => {
        const documentElement = { scrollPaddingTop: "92px" };

        const offset = readScrollOffset(documentElement, getStyle);

        expect(offset).toBe(93);
    });

    it("treats an auto scroll padding as zero", () => {
        const documentElement = { scrollPaddingTop: "auto" };

        const offset = readScrollOffset(documentElement, getStyle);

        expect(offset).toBe(1);
    });
});

describe("isAtBottom", () => {
    it("is true when the viewport reaches the end of the page", () => {
        const scrollY = 1155.5;
        const viewportHeight = 844;
        const scrollHeight = 2000;

        const atBottom = isAtBottom(scrollY, viewportHeight, scrollHeight);

        expect(atBottom).toBe(true);
    });

    it("is false while content remains below the viewport", () => {
        const scrollY = 1000;
        const viewportHeight = 844;
        const scrollHeight = 2000;

        const atBottom = isAtBottom(scrollY, viewportHeight, scrollHeight);

        expect(atBottom).toBe(false);
    });
});
