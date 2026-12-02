# ADR 0503 — Les mots-clefs d'une carte Cyberpunk se lisent dans son texte anglais : le champ `keywords` de la source est vide

**Date** : 2026-12-02
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E1-corpus/1.1-le-corpus-cyberpunk-ses-sets-et-ses-images.md`

## Contexte

La fiche cyberpunk E1/1.1 range parmi les caractéristiques d'une carte les « mots-clefs imprimés », que la source sert dans un champ `keywords`.

## Décision

Raulnet, le 2026-12-02, pendant que la task s'écrit : « Il y à un default dans l'api cyberpunk TCG, le champ keywords est toujours vide, mais le "official_rules_text_en" contient bien un keyword entre crochet. example carte 021 "Valentino Guerrera" > "If you have more ☆ (Street Cred) than a Rival, this Unit can attack ready Units with {Blocker}." le keywords est bloqueurs ».

## Conséquences

- Les mots-clefs d'une carte ne viennent pas du champ `keywords` de la source : ils se lisent dans `official_rules_text_en`, où un mot-clef est imprimé entre accolades (`{Blocker}`).
- Le corpus et la ligne de la carte portent les termes ainsi lus.
- Relevé de Fable sur la première page (20 cartes) : `keywords` vide partout ; les accolades portent aussi d'autres termes que `{Blocker}` (`{Call}`, `{Go Solo}`, …). Lesquels sont des mots-clefs au sens du règlement reste à relever : la task publie le recensement de chaque terme entre accolades avec son compte, sans dictionnaire fermé.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-02, sans texte antérieur à recopier.
