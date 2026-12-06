export function readLinkHeadingIds(links) {
    return links.map((link) => link.getAttribute("href").slice(1));
}

export function supportsTargetCurrent(css) {
    return css.supports("scroll-target-group: auto");
}

export function isTargetCurrent(link) {
    return link.matches(":target-current");
}

export function markCurrentLink(link, isCurrent) {
    if (isCurrent) {
        link.setAttribute("aria-current", "true");
    } else {
        link.removeAttribute("aria-current");
    }
}
