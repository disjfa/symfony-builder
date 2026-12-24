import { Controller } from "@hotwired/stimulus";
import { Datepicker } from "bootstrap";

export default class extends Controller {
    static targets = ["value", "display"];

    connect() {
        this.datepicker = new Datepicker(this.displayTarget, {
            selectedDates: this.valueTarget.value ? [this.valueTarget.value] : [],
        });
        this.save = () => this.updateValue();
        this.displayTarget.addEventListener("change.bs.datepicker", this.save);
        this.displayTarget.addEventListener("input", this.save);
        this.skipErrorOnBlur = (event) => event.stopPropagation();
        this.element.addEventListener("blur", this.skipErrorOnBlur, true);
    }

    disconnect() {
        this.element.removeEventListener("blur", this.skipErrorOnBlur, true);
        this.displayTarget.removeEventListener("change.bs.datepicker", this.save);
        this.displayTarget.removeEventListener("input", this.save);
        this.datepicker.dispose();
    }

    updateValue() {
        const value = this.datepicker.getSelectedDates()[0] ?? "";
        if (value === this.valueTarget.value) {
            return;
        }

        this.valueTarget.value = value;
        this.valueTarget.dispatchEvent(new Event("change", { bubbles: true }));
    }
}
