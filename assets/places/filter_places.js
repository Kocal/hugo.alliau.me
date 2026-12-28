export function filterPlaces(places, { country = "", category = "" }) {
    return places.filter(
        (place) =>
            (!country || place.country === country) && (!category || place.category === category),
    );
}
