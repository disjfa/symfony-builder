import { Controller } from "@hotwired/stimulus";
import { getComponent } from "@symfony/ux-live-component";
import { Dialog } from "bootstrap";

export default class extends Controller {
    static targets = ["body"];

    async connect() {
        this.removeOldForm = (html) => {
            const form = this.hasBodyTarget ? this.bodyTarget.firstElementChild : null;
            if (form?.id && !html.includes(`id="${form.id}"`)) {
                form.remove();
            }
        };

        const root = this.element.closest('[data-controller~="live"]');
        if (root) {
            this.component = await getComponent(root);
            this.component.on("render:started", this.removeOldForm);
        }
    }

    disconnect() {
        this.component?.off("render:started", this.removeOldForm);
    }

    show() {
        Dialog.getOrCreateInstance(this.element).show();
    }

    hide() {
        Dialog.getOrCreateInstance(this.element).hide();
    }
}
