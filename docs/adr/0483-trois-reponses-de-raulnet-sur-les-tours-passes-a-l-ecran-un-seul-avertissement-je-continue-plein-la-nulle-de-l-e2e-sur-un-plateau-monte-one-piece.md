# ADR 0483 — Trois réponses de Raulnet sur les tours passés à l'écran : un seul avertissement, « Je continue » plein, la nulle de l'e2e sur un plateau monté (One Piece)

**Date** : 2026-11-30
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : fiche `4.38` de `docs/tasks/one-piece/E6-plateau/`

## Contexte

La E6/4.38 montre la part de tours passés de chaque joueur (sur trois), le bouton « Je continue » qui remet le compte à zéro, et la nulle. Sa livraison a enregistré trois questions, l'écran portant l'option A de chacune.

## Décision

Les trois questions, posées une par une le 2026-11-30, et les réponses de Raulnet :

1. **L'avertissement à « 2 / 3 » contre « 2 / 3 ».** A — deux textes, « Dernier tour avant la nulle » quand l'autre part est à sa limite, « Passé, ce tour fait 3 / 3 » sinon ; B — un seul avertissement, au seul vrai dernier tour (l'autre à sa limite), la part seule sans marque à 2 contre 2. Réponse : « B ».
2. **Le poids du bouton « Je continue ».** A — plein, le bouton le plus visible de la Demande, sans touche ; B — fantôme comme « Fin du tour », avec une touche. Réponse : « A ».
3. **La nulle de l'e2e.** A — elle tient à la graine 11 des deux listes de démonstration ; B — un plateau pré-monté nommé (`app:e2e:stage`), joué par le moteur à `make db-e2e` jusqu'au tour 6 de cette partie. Réponse : « B ».

## Conséquences

- L'écran ne garde qu'un avertissement, « Dernier tour avant la nulle », montré quand l'autre part est à sa limite ; le texte « Passé, ce tour fait 3 / 3 » disparaît.
- « Je continue » ne change pas.
- Le scénario e2e de la nulle part d'un plateau pré-monté, plus d'une graine ; One Piece se branche pour cela sur le mécanisme des plateaux pré-montés de l'e2e, par son propre outillage (ADR 0064).
- Une task E6 applique les points 1 et 3. Elle se cadre après la E5/4.36.2 (ADR 0481), qui change ce que le CPU fait face à un humain qui passe ses tours.

## Corps

*(décision dite en conversation : les citations de la section « Décision » sont le corps.)*

## Origine

Rédigé directement le 2026-11-30, sans texte antérieur à recopier.
