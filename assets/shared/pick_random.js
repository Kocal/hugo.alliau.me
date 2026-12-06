export function pickRandom(items, random = Math.random) {
    return items[Math.floor(random() * items.length)];
}
