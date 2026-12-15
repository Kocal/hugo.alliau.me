import { describe, expect, it } from "vitest";
import { applyReducedMotion } from "./apply_reduced_motion.js";

const createDefaults = () => ({
    animation: { duration: 1000, easing: "easeOutQuart" },
    transitions: { active: { animation: { duration: 400 } } },
});

describe("applyReducedMotion", () => {
    it("drops every animation duration to zero when the reader prefers reduced motion", () => {
        const defaults = createDefaults();

        applyReducedMotion(defaults, true);

        expect(defaults.animation).toEqual({ duration: 0, easing: "easeOutQuart" });
        expect(defaults.transitions.active.animation.duration).toBe(0);
    });

    it("keeps animations otherwise", () => {
        const defaults = createDefaults();

        applyReducedMotion(defaults, false);

        expect(defaults).toEqual(createDefaults());
    });
});
