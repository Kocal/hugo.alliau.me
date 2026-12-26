import { copyFile, readFile, writeFile } from "node:fs/promises";
import subsetFont from "subset-font";

const SOURCE = new URL("../node_modules/inter-ui/", import.meta.url);
const TARGET = new URL("../assets/fonts/", import.meta.url);

const characters = [
    range(0x20, 0x7e),
    range(0xa0, 0x17f),
    range(0x2010, 0x2027),
    range(0x2190, 0x2199),
    "\u2002\u2009\u200B\u202F‰′″‹›⁄€™−≈≠≤≥∞✓✗",
].join("");

const options = {
    targetFormat: "woff2",
    variationAxes: { wght: { min: 400, max: 800 } },
    keepFeatures: [
        "calt",
        "ccmp",
        "kern",
        "liga",
        "locl",
        "mark",
        "mkmk",
        "rlig",
        "rvrn",
        "tnum",
        "cv02",
        "cv03",
        "cv04",
        "cv11",
    ],
};

for (const name of ["InterVariable", "InterVariable-Italic"]) {
    const font = await readFile(new URL(`variable/${name}.woff2`, SOURCE));
    const subset = await subsetFont(font, characters, options);

    await writeFile(new URL(`${name}.subset.woff2`, TARGET), subset);
    console.log(`${name}: ${font.length} → ${subset.length} bytes`);
}

await copyFile(new URL("LICENSE.txt", SOURCE), new URL("LICENSE.txt", TARGET));

function range(first, last) {
    return String.fromCodePoint(
        ...Array.from({ length: last - first + 1 }, (_, index) => first + index),
    );
}
