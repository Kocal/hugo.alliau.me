export function readHeadingPositions(ids, root, getStyle) {
    const positions = [];

    for (const id of new Set(ids)) {
        const element = root.getElementById(id);
        if (element === null) {
            continue;
        }

        const scrollMarginTop = Number.parseFloat(getStyle(element).scrollMarginTop) || 0;
        positions.push({ id, top: element.getBoundingClientRect().top - scrollMarginTop });
    }

    return positions;
}

export function readScrollOffset(documentElement, getStyle) {
    return (Number.parseFloat(getStyle(documentElement).scrollPaddingTop) || 0) + 1;
}

export function isAtBottom(scrollY, viewportHeight, scrollHeight) {
    return scrollY + viewportHeight >= scrollHeight - 1;
}
