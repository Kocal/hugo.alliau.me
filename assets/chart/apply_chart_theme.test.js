import { describe, expect, it } from "vitest";
import { applyChartTheme } from "./apply_chart_theme.js";

function chartDefaults() {
    return {
        font: {},
        elements: { bar: {}, line: {}, point: {}, arc: {} },
        scales: { radialLinear: { ticks: {} } },
    };
}

const theme = {
    text: "#71717a",
    grid: "#e2e8f0",
    surface: "#fff",
    fontFamily: "Inter, sans-serif",
    palette: ["#e60076", "#155dfc", "#d97706"],
};

describe("applyChartTheme", () => {
    it("colors text, grid lines and the radial backdrop with the theme", () => {
        const defaults = chartDefaults();

        applyChartTheme(defaults, theme);

        expect(defaults).toMatchObject({
            color: "#71717a",
            borderColor: "#e2e8f0",
            font: { family: "Inter, sans-serif" },
            elements: { arc: { borderColor: "#fff" } },
            scales: { radialLinear: { ticks: { backdropColor: "#fff" } } },
        });
    });

    it("gives each dataset the palette color at its index", () => {
        const defaults = chartDefaults();

        applyChartTheme(defaults, theme);

        const colors = [
            defaults.backgroundColor({ datasetIndex: 1, dataIndex: 0 }),
            defaults.elements.line.borderColor({ datasetIndex: 1 }),
            defaults.elements.point.borderColor({ datasetIndex: 1, dataIndex: 2 }),
        ];
        expect(colors).toEqual(["#155dfc", "#155dfc", "#155dfc"]);
    });

    it("gives each slice of a pie, doughnut or polar area chart the palette color at its index", () => {
        const defaults = chartDefaults();

        applyChartTheme(defaults, theme);

        const color = defaults.elements.arc.backgroundColor({ datasetIndex: 0, dataIndex: 2 });
        expect(color).toBe("#d97706");
    });

    it("rounds bar ends and thins lines", () => {
        const defaults = chartDefaults();

        applyChartTheme(defaults, theme);

        expect(defaults.elements).toMatchObject({
            bar: { borderRadius: 4 },
            line: { borderWidth: 2 },
        });
    });
});
