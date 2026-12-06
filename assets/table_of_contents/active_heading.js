export function findActiveHeadingId(headings, offset, atBottom) {
    if (headings.length === 0) {
        return null;
    }

    if (atBottom) {
        return headings.at(-1).id;
    }

    let activeId = null;
    for (const heading of headings) {
        if (heading.top > offset) {
            break;
        }

        activeId = heading.id;
    }

    return activeId;
}
