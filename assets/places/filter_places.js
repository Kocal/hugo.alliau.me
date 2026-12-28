export function filterPlaces(places, { country = "", category = "" }) {
    return places.filter(
        (place) =>
            (!country || place.country === country) && (!category || place.category === category),
    );
}

export function placesToFit(places, { country, category }) {
    const matching = filterPlaces(places, { country, category });

    return matching.length > 0 ? matching : filterPlaces(places, { country });
}
