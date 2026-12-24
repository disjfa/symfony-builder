import { Controller } from "@hotwired/stimulus";
import { createCalendar, createSource } from "../calendar.js";

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = ["calendar", "error"];
    static values = { url: String };

    connect() {
        this.calendar = createCalendar(this.calendarTarget, {
            events: createSource(this.urlValue, this.errorTarget),
        });
        this.calendar.render();
    }

    disconnect() {
        this.calendar.destroy();
    }
}
