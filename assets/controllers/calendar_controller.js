import { Controller } from "@hotwired/stimulus";
import { getComponent } from "@symfony/ux-live-component";
import { createCalendar, createSource } from "../calendar.js";

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = ["calendar", "error"];
    static values = { url: String, month: String };

    connect() {
        this.calendar = createCalendar(this.calendarTarget, {
            initialDate: `${this.monthValue}-01`,
            eventResizableFromStart: true,
            longPressDelay: 300,
            events: createSource(this.urlValue, this.errorTarget),
            datesSet: ({ view }) => this.showMonth(view.currentStart),
            dateClick: ({ dateStr }) => this.call("openForm", { date: dateStr }),
            eventClick: ({ event, jsEvent }) => this.open(event, jsEvent),
            eventChange: ({ event }) =>
                this.call("reschedule", {
                    id: event.id,
                    start: event.startStr,
                    end: this.lastDay(event),
                }),
        });
        this.calendar.render();
        this.url = this.urlValue;
        this.update = () => this.refresh();
        this.component = getComponent(this.element.closest('[data-controller~="live"]'));
        this.component.then((component) => component.on("render:finished", this.update));
    }

    disconnect() {
        this.component.then((component) => component.off("render:finished", this.update));
        this.calendar.destroy();
    }

    refresh() {
        if (this.url === this.urlValue) {
            this.calendar.refetchEvents();

            return;
        }

        this.url = this.urlValue;
        this.calendar.setOption("events", createSource(this.url, this.errorTarget));
    }

    showMonth(date) {
        const month = this.format(date).slice(0, 7);
        if (month !== this.monthValue) {
            this.call("showMonth", { month });
        }
    }

    open(event, jsEvent) {
        if (!event.startEditable || jsEvent.ctrlKey || jsEvent.metaKey || jsEvent.shiftKey) {
            return;
        }

        jsEvent.preventDefault();
        this.call("openForm", { task: event.id });
    }

    lastDay({ start, end }) {
        const day = new Date(end ?? start);
        if (end) {
            day.setDate(day.getDate() - 1);
        }

        return this.format(day);
    }

    format(date) {
        const pad = (number, length) => String(number).padStart(length, "0");

        return `${pad(date.getFullYear(), 4)}-${pad(date.getMonth() + 1, 2)}-${pad(date.getDate(), 2)}`;
    }

    async call(action, parameters) {
        (await this.component).action(action, parameters);
    }
}
