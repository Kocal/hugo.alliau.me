import { describe, expect, it } from "vitest";
import { filterPlaces } from "./filter_places.js";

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
