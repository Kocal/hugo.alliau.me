import { Controller } from "@hotwired/stimulus";
import { pickRandom } from "../shared/pick_random.js";

export default class extends Controller {
    static values = { quotes: Array };

    connect() {
        this.element.textContent = pickRandom(this.quotesValue);
    }
}
