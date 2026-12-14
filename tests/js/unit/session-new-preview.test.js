/*
 * `public/js/session-new-preview.js` — les vignettes qu'une option de deck porte (cyberpunk E9/3.3, ADR 0791).
 *
 * Ce qu'on éprouve : la liste servie est relue telle quelle, dans son ordre, et une option qui n'en porte pas (One
 * Piece, Riftbound) rend une liste vide — l'écran de ces jeux ne change pas. Le geste lui-même (les trois vignettes
 * sous le champ) se garde par `session-new-cyberpunk-legends.spec.js`.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { previewImages } from '../../../public/js/session-new-preview.js';

test('the images the server wrote on the option are read back in their order', () => {
    const served = JSON.stringify([
        { src: '/images/a.webp', alt: 'Hanako Arasaka' },
        { src: '/images/b.webp', alt: 'Kerry Eurodyne' },
        { src: '/images/c.webp', alt: 'Padre' },
    ]);

    assert.deepEqual(previewImages({ previewImages: served }), [
        { src: '/images/a.webp', alt: 'Hanako Arasaka' },
        { src: '/images/b.webp', alt: 'Kerry Eurodyne' },
        { src: '/images/c.webp', alt: 'Padre' },
    ]);
});

test('an option without images — One Piece, Riftbound — gives none', () => {
    assert.deepEqual(previewImages({ previewImage: '/images/leader.webp', previewText: 'Leader — X' }), []);
    assert.deepEqual(previewImages({}), []);
    assert.deepEqual(previewImages(), []);
});

test('a payload that is not a list of images gives none, and an entry without a source is not drawn', () => {
    assert.deepEqual(previewImages({ previewImages: 'not json' }), []);
    assert.deepEqual(previewImages({ previewImages: '{"src":"/a.webp"}' }), []);
    assert.deepEqual(
        previewImages({ previewImages: JSON.stringify([{ src: '', alt: 'A' }, null, { src: '/b.webp' }]) }),
        [{ src: '/b.webp', alt: '' }],
    );
});
