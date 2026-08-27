/**
 * PDF -> markdown BRUT, et rien d'autre : la mise en forme est le travail de
 * `convert-rulebook.py`, qui la COMPTE marque par marque.
 *
 * C'est le seul JavaScript de ce dossier, et il est aussi court que possible pour une raison de
 * doctrine : `@opendocsg/pdf2md` lit le PDF, ce que Python 3 standard ne sait pas faire, et tout
 * le reste de l'outillage du règlement reste sur l'hôte en Python. Un post-traitement écrit ici
 * serait un second endroit où le document peut changer, dans un langage que `make rules-check`
 * n'éprouve pas.
 *
 * ⚠️ Il n'est PAS servi au navigateur et n'a rien à voir avec `public/js/` — `.agent/frontend.md`
 * reste entier : ce dépôt n'a toujours aucune chaîne d'assets, et ce fichier ne tourne que sous
 * `make rules-convert`, deux fois par an.
 *
 *     node convert.mjs ENTREE.pdf SORTIE.raw.md
 */
import fs from 'node:fs';
import pdf2md from '@opendocsg/pdf2md';

const [, , input, output] = process.argv;

if (!input || !output) {
    console.error('usage : node convert.mjs ENTREE.pdf SORTIE.raw.md');
    process.exit(2);
}

// `Uint8Array` et non le `Buffer` que `readFileSync` rend : pdf.js, sous le capot, refuse un
// Buffer Node depuis sa version 4 et le dit par une erreur qui ne nomme pas la cause.
const markdown = await pdf2md(new Uint8Array(fs.readFileSync(input)));

fs.writeFileSync(output, markdown);
console.error(`écrit : ${output} (${markdown.length} octets)`);
