export function applyChartTheme(defaults, { text, grid, surface, fontFamily, palette }) {
    const datasetColor = ({ datasetIndex }) => palette[datasetIndex];
    const dataColor = ({ dataIndex }) => palette[dataIndex];

    defaults.color = text;
    defaults.borderColor = grid;
    defaults.backgroundColor = datasetColor;
    defaults.font.family = fontFamily;

    defaults.elements.bar.borderRadius = 4;
    defaults.elements.line.borderColor = datasetColor;
    defaults.elements.line.borderWidth = 2;
    defaults.elements.point.borderColor = datasetColor;
    defaults.elements.arc.backgroundColor = dataColor;
    defaults.elements.arc.borderColor = surface;

    defaults.scales.radialLinear.ticks.backdropColor = surface;
}
