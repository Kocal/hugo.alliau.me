import { Controller } from "@hotwired/stimulus";
import { applyChartTheme } from "../chart/apply_chart_theme.js";
import { readChartTheme } from "../chart/read_chart_theme.js";
import { refreshChart } from "../chart/refresh_chart.js";

export default class extends Controller {
    chartInit({ detail: { Chart } }) {
        const theme = () =>
            applyChartTheme(
                Chart.defaults,
                readChartTheme(getComputedStyle(document.documentElement)),
            );

        theme();
        matchMedia("(prefers-color-scheme: dark)").addEventListener("change", () => {
            theme();
            Object.values(Chart.instances).forEach(refreshChart);
        });
    }
}
