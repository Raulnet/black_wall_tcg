# ADR 0805 — Les deux cartes de Burn Bright attendent leurs règles

**Date** : 2026-12-13
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-13, puis précisée par lui) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/ROADMAP.md`

## Contexte

Le rafraîchissement du cache de la source (autorisé pour les images) a ramené deux cartes que le corpus suivi ne porte pas, du Set « Edgerunners: Burn Bright » : Wired Reaver (`[BREACH]`) et Zhuo: Maine's Answer (`[CHROME 2]`). Le règlement du dépôt (« NOV 17, 2026 ») ne définit ni l'un ni l'autre mot-clef.

## Décision

Les deux cartes ne sont pas intégrées tant que leurs règles ne sont pas sorties : ni `[CHROME X]` ni `[BREACH]` n'entrent dans le dictionnaire, le compilateur ou le moteur. Le corpus suivi reste à 154 cartes.

## Conséquences

- Le palier B d'E9 se ferme sans elles.
- Le cache local les porte déjà ; `cyberpunk:cards:fetch` n'est pas rejoué vers le corpus suivi avant la reprise, sans quoi elles y entreraient et le garde du vocabulaire rougirait.
- La reprise commence à la sortie des règles du Set, par un règlement mis à jour.

## Corps

La question posée par Fable :

> « Les deux nouvelles cartes Cyberpunk du Set « Edgerunners: Burn Bright » (Wired Reaver, Zhuo: Maine's Answer), avec leurs mots-clefs nouveaux [BREACH] et [CHROME 2] : quand les intègre-t-on ? »

La première réponse de Raulnet :

> « Maintenant, avant de fermer le palier B »

puis, le même jour :

> « Je viens de faire un point les régles pour les 2 cartes de l'extension Burn Bright ne sont pas sortie, donc on ne peu pas officelement intéger les mots clés "CHROME X" et "BREACH" »

## Origine

Conversation du 2026-12-13, sans texte antérieur à recopier.
