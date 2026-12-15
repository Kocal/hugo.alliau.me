import { describe, expect, it, vi } from "vitest";
import { refreshChart } from "./refresh_chart.js";

describe("refreshChart", () => {
    it("restores the server options, so Chart.js merges them again with the current defaults", () => {
        const view = { type: "bar", options: { indexAxis: "y", maintainAspectRatio: false } };
        const chart = {
            canvas: {
                getAttribute: (name) =>
                    name === "data-symfony--ux-chartjs--chart-view-value"
                        ? JSON.stringify(view)
                        : null,
            },
            options: { indexAxis: "y", scales: { x: { grid: { color: "#e2e8f0" } } } },
            update: vi.fn(),
        };

        refreshChart(chart);

        expect(chart.options).toEqual({ indexAxis: "y", maintainAspectRatio: false });
        expect(chart.update).toHaveBeenCalledOnce();
    });
});
