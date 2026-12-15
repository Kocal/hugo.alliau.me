import { describe, expect, it } from "vitest";
import { readChartTheme } from "./read_chart_theme.js";

function stylesWith(properties) {
    return {
        getPropertyValue: (name) => properties[name] ?? "",
    };
}

describe("readChartTheme", () => {
    it("reads the text, grid, surface and font from the UX CSS tokens", () => {
        const styles = stylesWith({
            "--colors-fg-muted": "oklch(55.2% .016 285.938)",
            "--colors-border": " oklch(92.9% .013 255.508)",
            "--colors-bg-surface": "#fff",
            "--fonts-sans": '"Inter var", sans-serif',
        });

        const theme = readChartTheme(styles);

        expect(theme).toEqual({
            text: "oklch(55.2% .016 285.938)",
            grid: "oklch(92.9% .013 255.508)",
            surface: "#fff",
            fontFamily: '"Inter var", sans-serif',
            palette: [],
        });
    });

    it("reads the series colors from the chart tokens, in order, up to the first missing one", () => {
        const styles = stylesWith({
            "--colors-chart-1": " oklch(59.2% .249 .584)",
            "--colors-chart-2": "oklch(54.6% .245 262.881)",
            "--colors-chart-3": "#d97706",
            "--colors-chart-5": "#7c3aed",
        });

        const theme = readChartTheme(styles);

        expect(theme.palette).toEqual([
            "oklch(59.2% .249 .584)",
            "oklch(54.6% .245 262.881)",
            "#d97706",
        ]);
    });
});
