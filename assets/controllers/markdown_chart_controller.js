import { Controller } from "@hotwired/stimulus";
import { useIntersection } from "stimulus-use";
import { applyChartTheme } from "../chart/apply_chart_theme.js";
import { applyReducedMotion } from "../chart/apply_reduced_motion.js";
import { readChartTheme } from "../chart/read_chart_theme.js";
import { refreshChart } from "../chart/refresh_chart.js";

export default class extends Controller {
    static targets = ["chart"];

    connect() {
        [, this.unobserve] = useIntersection(this, { rootMargin: "200px 0px" });
    }

    appear() {
        this.unobserve();
        if (this.hasChartTarget) {
            this.chartTarget.replaceWith(this.chartTarget.content);
        }
    }

    chartInit({ detail: { Chart } }) {
        const theme = () =>
            applyChartTheme(
                Chart.defaults,
                readChartTheme(getComputedStyle(document.documentElement)),
            );

        theme();
        applyReducedMotion(Chart.defaults, matchMedia("(prefers-reduced-motion: reduce)").matches);
        matchMedia("(prefers-color-scheme: dark)").addEventListener("change", () => {
            theme();
            Object.values(Chart.instances).forEach(refreshChart);
        });
    }
}
