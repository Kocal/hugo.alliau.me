import { describe, expect, it } from "vitest";
import { filterPlaces, placesToFit } from "./filter_places.js";

const louvre = { country: "France", category: "museum" };
const bistro = { country: "France", category: "restaurant" };
const ramen = { country: "Japon", category: "restaurant" };
const places = [louvre, bistro, ramen];

describe("filterPlaces", () => {
    it.each([
        ["every place without a filter", {}, [louvre, bistro, ramen]],
        ["every place with empty filters", { country: "", category: "" }, [louvre, bistro, ramen]],
        ["the places of a country", { country: "France" }, [louvre, bistro]],
        ["the places of a category", { category: "restaurant" }, [bistro, ramen]],
        [
            "the places matching both filters",
            { country: "France", category: "restaurant" },
            [bistro],
        ],
        ["nothing when no place matches", { country: "Japon", category: "museum" }, []],
    ])("returns %s", (_label, filters, expected) => {
        const filtered = filterPlaces(places, filters);

        expect(filtered).toEqual(expected);
    });
});

describe("placesToFit", () => {
    it.each([
        [
            "the places matching both filters",
            { country: "France", category: "restaurant" },
            [bistro],
        ],
        [
            "the places of the country when none has the category",
            { country: "Japon", category: "museum" },
            [ramen],
        ],
        ["nothing when the country has no place", { country: "Italie", category: "museum" }, []],
    ])("returns %s", (_label, filters, expected) => {
        const fitted = placesToFit(places, filters);

        expect(fitted).toEqual(expected);
    });
});
