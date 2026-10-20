# Le livre découpé — *The Mathematics of Winning Positions* (M. Ferreira, 2026)

Même convention que le règlement Riftbound : **une source unique, des fichiers dérivés, des
scripts qui vérifient**. Rien ici n'est destiné au dépôt tant que la réflexion n'est pas
tranchée ; c'est un jeu de fichiers d'étude.

> Texte protégé par le droit d'auteur (© 2026 Mateo Ferreira). Copie de travail d'un exemplaire
> acheté, pour usage personnel : ne pas la publier ni la verser dans un dépôt partagé.

## Arborescence

```
document/
  MathematicsOfWinningPositions_en_EN.md   SOURCE UNIQUE (nettoyée du PDF) — ne se modifie qu'à la main, volontairement
  BOOK_INDEX.md                            GÉNÉRÉ — sommaire, pages, « Comment chercher », assemblage
  sections/NN-titre.md                     GÉNÉRÉS — une unité par fichier (19 fichiers)
tools/
  build-source.py   PDF (texte page par page) → source unique   (une fois par édition)
  split-book.py     source → sections/   (--write | --check | --assemble)
  index-book.py     source → BOOK_INDEX.md (--write | --check)
  test_split_book.py
```

## Étudier un cas à la fois

Ouvrir `BOOK_INDEX.md`, choisir une unité, lire son fichier seul. Ordre conseillé :
`02` (hypothèses) → chapitres `03`…`11` → cas Utrecht `12` (avec les listes en `13`).
Glossaire `14`, fiche de revue `15`, limites `16` : références transversales.

## Assembler

Les fichiers de `sections/` remis bout à bout, dans l'ordre des numéros, **sans leurs 4 premières
lignes** (en-tête généré), séparés par une ligne vide, redonnent la source octet pour octet :

```
python3 tools/split-book.py document/MathematicsOfWinningPositions_en_EN.md \
        --output document/sections --assemble livre-complet.md
```

La commande échoue si `livre-complet.md` diffère de la source. `--check` fait la même
vérification (et détecte fichiers manquants, en trop ou périmés) sans écrire.

## Régénérer / vérifier

```
python3 tools/split-book.py document/MathematicsOfWinningPositions_en_EN.md --output document/sections --write
python3 tools/split-book.py document/MathematicsOfWinningPositions_en_EN.md --output document/sections --check
python3 tools/index-book.py document/MathematicsOfWinningPositions_en_EN.md --output document/BOOK_INDEX.md --write
python3 -m unittest tools/test_split_book.py
```

## Ce que la source n'est pas (limites de la conversion PDF → Markdown)

- Les **marqueurs `<!-- p. N -->`** donnent la page (n° imprimé = n° PDF) ; le numéro imprimé en bas
  de page est retiré, les lignes ne sont **pas recoupées** (les retours à la ligne et les césures
  `uncer-/tainty` du PDF sont conservés).
- Les **formules** viennent de la couche de texte du PDF : indices, fractions et plafonds sont
  parfois dégradés (`Vp(S +r) — Vp(S)` pour `V_D(S+r) − V_D(S)`). Les pages concernées portent
  `<!-- formules … -->` et sont listées dans l'index : **pour toute formule, le PDF fait foi**.
  La page 9 (modèle de base, sa légende) est **retranscrite à la main** après lecture du rendu.
- Les **tableaux** (profil de qualité stratégique, matrice de référence, listes de decks) sont
  linéarisés ligne à ligne : l'ordre des cellules peut être à vérifier au PDF.
- Les **titres Markdown** (`##`, `###`) sont ajoutés ; le texte des titres est celui du livre.
