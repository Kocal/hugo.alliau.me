import { Controller } from "@hotwired/stimulus";
import { DENIED, GRANTED, readConsent, writeConsent } from "../analytics/consent.js";
import { disableGoogleAnalytics, enableGoogleAnalytics } from "../analytics/google_analytics.js";

export default class extends Controller {
    static targets = ["banner"];
    static values = { measurementId: String };

    connect() {
        this.apply(readConsent(window));
    }

    accept() {
        this.choose(GRANTED);
    }

    refuse() {
        this.choose(DENIED);
    }

    open({ currentTarget }) {
        this.opener = currentTarget;
        this.bannerTarget.hidden = false;
        this.bannerTarget.focus();
    }

    choose(choice) {
        writeConsent(window, choice);
        this.apply(choice);
        this.opener?.focus();
        this.opener = null;
    }

    apply(consent) {
        this.bannerTarget.hidden = consent !== null;

        if (consent === GRANTED) {
            enableGoogleAnalytics(this.measurementIdValue, window);
        } else {
            disableGoogleAnalytics(this.measurementIdValue, window);
        }
    }
}
