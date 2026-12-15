export function readChartTheme(styles) {
    const token = (name) => styles.getPropertyValue(`--${name}`).trim();

    return {
        text: token("colors-fg-muted"),
        grid: token("colors-border"),
        surface: token("colors-bg-surface"),
        fontFamily: token("fonts-sans"),
        palette: readPalette(token),
    };
}

function readPalette(token) {
    const palette = [];
    let color;
    while ((color = token(`colors-chart-${palette.length + 1}`)) !== "") {
        palette.push(color);
    }

    return palette;
}
