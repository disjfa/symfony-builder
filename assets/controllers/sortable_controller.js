import { Controller } from "@hotwired/stimulus";
import { getComponent } from "@symfony/ux-live-component";
import Sortable from "sortablejs";

export default class extends Controller {
    static values = { action: String, group: String };

    connect() {
        this.sortable = Sortable.create(this.element, {
            animation: 150,
            draggable: "[data-sortable-id]",
            forceFallback: true,
            ghostClass: "sortable-ghost",
            group: this.groupValue || undefined,
            handle: ".drag-handle",
            scrollSensitivity: 60,
            onEnd: (event) => this.drop(event),
        });
    }

    disconnect() {
        this.sortable.destroy();
    }

    async drop({ item, from, to, oldIndex, newIndex }) {
        if (from === to && oldIndex === newIndex) {
            return;
        }

        const component = await getComponent(this.element.closest('[data-controller~="live"]'));
        component.action(this.actionValue, {
            id: item.dataset.sortableId,
            list: to.dataset.sortableList,
            before: item.nextElementSibling?.dataset.sortableId,
        });
    }
}
