import { afterEach, describe, expect, it, vi } from "vitest";
import { fetchPlacePayload, loadPlacesLibrary, PLACE_FIELDS } from "./google_place.js";

function createSeoulTowerPlace() {
    return {
        displayName: "N Seoul Tower",
        formattedAddress: "105 Namsangongwon-gil, Yongsan District, Seoul, Corée du Sud",
        location: { lat: () => 37.5511694, lng: () => 126.9882266 },
        addressComponents: [
            { longText: "Corée du Sud", shortText: "KR", types: ["country", "political"] },
        ],
        googleMapsURI: "https://maps.google.com/?cid=6699200636580889253",
        svgIconMaskURI: "https://maps.gstatic.com/mapfiles/place_api/icons/v2/generic_pinlet.svg",
        types: ["tourist_attraction"],
        fetchFields: vi.fn().mockResolvedValue(undefined),
    };
}

describe("loadPlacesLibrary", () => {
    afterEach(() => {
        vi.unstubAllGlobals();
    });

    it("imports the Google Maps places library", async () => {
        const importLibrary = vi.fn().mockResolvedValue({});
        vi.stubGlobal("google", { maps: { importLibrary } });

        await loadPlacesLibrary();

        expect(importLibrary).toHaveBeenCalledWith("places");
    });
});

describe("fetchPlacePayload", () => {
    it("fetches the fields the import needs", async () => {
        const place = createSeoulTowerPlace();
        const placePrediction = { toPlace: () => place };

        await fetchPlacePayload(placePrediction);

        expect(place.fetchFields).toHaveBeenCalledWith({ fields: PLACE_FIELDS });
    });

    it("serializes the place for the import form", async () => {
        const placePrediction = { toPlace: () => createSeoulTowerPlace() };

        const payload = await fetchPlacePayload(placePrediction);

        expect(payload).toEqual({
            displayName: "N Seoul Tower",
            formattedAddress: "105 Namsangongwon-gil, Yongsan District, Seoul, Corée du Sud",
            location: { lat: 37.5511694, lng: 126.9882266 },
            addressComponents: [
                { longText: "Corée du Sud", shortText: "KR", types: ["country", "political"] },
            ],
            googleMapsURI: "https://maps.google.com/?cid=6699200636580889253",
            svgIconMaskURI:
                "https://maps.gstatic.com/mapfiles/place_api/icons/v2/generic_pinlet.svg",
            types: ["tourist_attraction"],
        });
    });

    it("sends a null formatted address when the place has none", async () => {
        const place = { ...createSeoulTowerPlace(), formattedAddress: undefined };
        const placePrediction = { toPlace: () => place };

        const payload = await fetchPlacePayload(placePrediction);

        expect(payload.formattedAddress).toBeNull();
    });
});
