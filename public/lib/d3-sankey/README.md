# d3-sankey, en local

Bibliothèque tierce servie par le dépôt, sans CDN ([ADR 0646](../../../docs/adr/0646-d3-sankey-est-servi-en-local-le-sankey-se-dessine-au-navigateur.md)). Fichiers UMD minifiés, tels que publiés sur npm, non modifiés ; ils posent un global `d3`.

Ordre de chargement : `d3-array`, `d3-path`, `d3-shape`, `d3-sankey`.

| Fichier | Version | Licence | sha256 |
|---|---|---|---|
| `d3-array.min.js` | 2.12.1 | BSD-3-Clause | `9e752e57b8b956e5b326000fa8c0a77a172e5701e84c5f54ece8b225fbb23e9a` |
| `d3-path.min.js` | 1.0.9 | BSD-3-Clause | `35d6c296a68e9af977a3ba0806b9105a031b4365dbd097261be32f884d25578a` |
| `d3-shape.min.js` | 1.3.7 | BSD-3-Clause | `3a5efc850c8c157b42687a9a7872c37977ca250c07e4111d82bb3a4dce2b91e3` |
| `d3-sankey.min.js` | 0.12.3 | BSD-3-Clause | `8286db5d6aa049cc6e8a546708943b79dfb4daaefb0ccf42af674ec0ee4c86be` |

Téléchargés le 2026-12-07 depuis `https://cdn.jsdelivr.net/npm/{paquet}@{version}/dist/{paquet}.min.js`. Une mise à jour est un geste manuel : retélécharger, remplacer, mettre ce tableau à jour.
