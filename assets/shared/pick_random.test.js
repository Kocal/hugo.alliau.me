import { describe, expect, it } from "vitest";
import { pickRandom } from "./pick_random.js";

describe("pickRandom", () => {
    it("returns the item at the position drawn by the random source", () => {
        const items = ["first", "second", "third"];
        const random = () => 0.5;

        const item = pickRandom(items, random);

        expect(item).toBe("second");
    });

    it("returns the last item when the draw is just below one", () => {
        const items = ["first", "second", "third"];
        const random = () => 0.999;

        const item = pickRandom(items, random);

        expect(item).toBe("third");
    });
});
