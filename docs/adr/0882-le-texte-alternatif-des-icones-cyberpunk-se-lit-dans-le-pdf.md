# ADR 0882 — Le texte alternatif des icônes Cyberpunk se lit dans le PDF, pas dans la sortie de `pdfinfo`

**Date** : 2026-12-20
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Opus, supervisé par Fable
**Task** : aucune — décision dite hors d'une fiche, après un `make rules-check` rouge sur Cyberpunk

## Contexte

`make rules-check` rougissait sur Cyberpunk : le règlement et la FAQ suivis n'étaient plus la conversion de leurs PDF. `poppler-utils` de l'hôte était passé de 22.02.0-2ubuntu0.13 à 0.15, et depuis `pdfinfo -struct-text` imprime chaque élément `Figure` de l'arbre balisé nu, sans son texte alternatif, là où les deux convertisseurs le lisaient (`Figure ["BLOCKER"]`). La conversion fraîche perdait les jetons `{…}` de ses icônes et les huit titres du glossaire qui ne sont qu'une icône, sans échouer ; les documents suivis, eux, étaient justes.

## Décision

Raulnet, le 2026-12-20, après ce constat : « oui lance un opus pour lire le texte alternatif dans le PDF ».

## Conséquences

- Lecture d'Opus : `tools/rules/cyberpunk/pdf_figures.py` lit le `/Alt` de chaque `/Figure` dans les objets du PDF, en parcourant l'arbre balisé depuis `/StructTreeRoot` en profondeur et dans l'ordre de chaque `/K` ; `convert-rulebook.py` et `convert-faq.py` gardent la structure et le texte de `pdfinfo -struct-text` et posent la n-ième valeur sur la n-ième `Figure`. La version de poppler ne décide plus des icônes.
- Lecture d'Opus : un désaccord arrête la conversion (sortie 2) en le nommant — un compte de `Figure` différent entre l'arbre de `pdfinfo` et le PDF, un texte que poppler imprime encore et qui diffère de celui du PDF, un objet introuvable. Une icône perdue ou décalée ne s'écrit plus en silence.
- Lecture d'Opus : le lecteur lit ce que les PDF suivis emploient — une table `xref` classique, des objets hors flux, une chaîne littérale avec ses échappements ou hexadécimale, en ASCII ou en UTF-16BE avec sa marque. Ce qu'il ne lit pas (table d'objets en flux, mise à jour incrémentale, `/Alt` hors ASCII sans marque UTF-16) est refusé en le nommant, jamais deviné. Une `Figure` sans `/Alt` reste `Figure` nu, que les convertisseurs ne lisent pas comme une icône.
- Lecture d'Opus : mesuré sur les PDF suivis, 70 `Figure` au règlement (66 `/Alt` littéraux, 4 en UTF-16BE hexadécimal — les quatre schémas, dont le titre porte un tiret cadratin), 166 à la FAQ, chacune avec son `/Alt`. Les deux documents suivis sont la conversion de leur PDF à l'octet, sans avoir été réécrits.
- Lecture d'Opus : les deux convertisseurs partagent ce module à l'intérieur de `tools/rules/cyberpunk/` ; ADR 0064 interdit le partage entre plugins, pas entre deux outils d'un même plugin.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-20, sans texte antérieur à recopier.
