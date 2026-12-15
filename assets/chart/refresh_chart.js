const VIEW_ATTRIBUTE = "data-symfony--ux-chartjs--chart-view-value";

export function refreshChart(chart) {
    chart.options = JSON.parse(chart.canvas.getAttribute(VIEW_ATTRIBUTE)).options;
    chart.update();
}
