import { Controller } from "@hotwired/stimulus";

export default class extends Controller {
    connect() {
        this.scheme = window.matchMedia("(prefers-color-scheme: dark)");
        this.update = () => {
            if (this.chart) {
                this.chart.options = this.paint(this.chart.data);
                this.chart.update("none");
            }
        };
        this.scheme.addEventListener("change", this.update);
    }

    disconnect() {
        this.scheme.removeEventListener("change", this.update);
    }

    prepare({ detail: { config } }) {
        this.options = structuredClone(config.options);
        config.options = this.paint(config.data);
    }

    connected({ detail: { chart } }) {
        this.chart = chart;
    }

    paint(data) {
        const options = structuredClone(this.options);
        const text = this.color("--fg-2");
        const grid = this.color("--border-color");
        const bar = this.color("--primary-bg");

        for (const dataset of data.datasets) {
            dataset.backgroundColor = bar;
            dataset.hoverBackgroundColor = bar;
        }
        for (const scale of Object.values(options.scales)) {
            scale.ticks = { ...scale.ticks, color: text };
            scale.grid = { ...scale.grid, color: grid };
        }

        return options;
    }

    color(name) {
        const probe = document.createElement("span");
        probe.style.color = `var(${name})`;
        this.element.append(probe);
        const { color } = getComputedStyle(probe);
        probe.remove();

        return color;
    }
}
