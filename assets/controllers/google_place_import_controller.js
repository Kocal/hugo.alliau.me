/* stimulusFetch: 'lazy' */
import { Controller } from "@hotwired/stimulus";
import { fetchPlacePayload, loadPlacesLibrary } from "../places/google_place.js";

export default class extends Controller {
    static targets = ["place"];

    connect() {
        loadPlacesLibrary();
    }

    async select({ placePrediction }) {
        this.placeTarget.value = JSON.stringify(await fetchPlacePayload(placePrediction));
    }
}
