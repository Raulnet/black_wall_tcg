/*
 * Les vignettes d'un deck sous son champ — la partie PURE de l'aperçu de l'écran de création (cyberpunk E9/3.3,
 * ADR 0791).
 *
 * Elle vit à part de `session-new.js` pour la raison de `session-new-payload.js` : `node --test` l'éprouve sans DOM
 * (`tests/js/unit/session-new-preview.test.js`).
 *
 * Une option de deck peut porter PLUSIEURS images (`data-preview-images`, une liste JSON de `{src, alt}` que le
 * SERVEUR a écrite : les trois Legends d'un deck Cyberpunk, dans l'ordre de ses lignes). Ce module la relit, rien de
 * plus : il ne choisit, ne trie ni ne complète aucune image. Une option qui n'en porte pas (One Piece, qui garde son
 * `data-preview-image` unique, et le chemin par défaut) rend une liste vide, et l'écran ne change pas pour elle.
 */

/**
 * @param {{previewImages?: string}} dataset le `dataset` de l'option sélectionnée
 *
 * @returns {Array<{src: string, alt: string}>}
 */
export function previewImages({ previewImages: served = '' } = {}) {
    if (served === '') {
        return [];
    }

    let images;
    try {
        images = JSON.parse(served);
    } catch {
        return [];
    }

    if (!Array.isArray(images)) {
        return [];
    }

    return images
        .filter((image) => typeof image?.src === 'string' && image.src !== '')
        .map((image) => ({ src: image.src, alt: typeof image.alt === 'string' ? image.alt : '' }));
}
