export const PLACE_FIELDS = [
    "displayName",
    "formattedAddress",
    "location",
    "addressComponents",
    "googleMapsURI",
    "svgIconMaskURI",
    "types",
];

export function loadPlacesLibrary() {
    return google.maps.importLibrary("places");
}

export async function fetchPlacePayload(placePrediction) {
    const place = placePrediction.toPlace();
    await place.fetchFields({ fields: PLACE_FIELDS });

    return {
        displayName: place.displayName,
        formattedAddress: place.formattedAddress ?? null,
        location: { lat: place.location.lat(), lng: place.location.lng() },
        addressComponents: place.addressComponents.map(({ longText, shortText, types }) => ({
            longText,
            shortText,
            types,
        })),
        googleMapsURI: place.googleMapsURI,
        svgIconMaskURI: place.svgIconMaskURI,
        types: place.types,
    };
}
