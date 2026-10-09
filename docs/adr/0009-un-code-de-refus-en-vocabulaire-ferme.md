# ADR 0009 — Un code de refus en vocabulaire fermé, à côté du numéro de règle

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-08-12
**Statut** : acceptée
**Décideur** : Raulnet
**Task** : `docs/tasks/task-01-vocabulaire-et-contrats.md`

## Contexte

Un refus de règle ne portait que sa phrase et son numéro, donc rien ne pouvait le compter.

## Décision

`RefusalCode` — quinze valeurs DÉRIVÉES des sites de `throw` existants, aucune inventée d'avance.

## Conséquences

- Le code ne remplace pas le numéro de règle : le `rule` dit QUI a refusé, le code dit CE QUI n'allait pas.
- Le `422` rend le code fermé dans `error.code`, et `session_decisions.refused_code` le consigne.
- Le lexique du chantier (Command / Game Action / Action / Reaction) est écrit une fois, sur `RefusalCode`.

## Corps

- [x] **Un code de refus en vocabulaire fermé, à côté du numéro de règle** — `RefusalCode`
      (`docs/tasks/task-01`). Quinze valeurs, **dérivées** des dix-neuf sites de `throw` qui
      existaient, aucune inventée d'avance : `RefusalCodeTest` recense les sites et refuse les
      deux sens, pas de site sans code et pas de code sans site. Les tranches 02→06 ajoutent les
      leurs au moment où elles créent le refus, dans le même commit.

      **Le code ne remplace pas le numéro de règle, il répond à l'autre question.** Le `rule` dit
      *qui* a refusé, le code dit *ce qui* n'allait pas — d'où deux codes que la 415.1 fonde tous
      les deux (« déjà épuisée », « déjà prête ») et deux règles derrière un même code
      (`not_your_seat`, pour la 117 et la 316.5.b). C'est aussi pourquoi les tests s'accrochent
      désormais au code et jamais à la phrase, qui cite l'action et bouge avec elle.

      Trois conséquences : le `422` de `/action` et de `/advance` rend le code fermé dans
      `error.code` **à la place** des `ILLEGAL_ACTION` / `CANNOT_ADVANCE` génériques (les codes en
      majuscules restent ceux du transport — authentification, payload, `409` de concurrence — qui
      sont décidés par le contrôleur et non par une règle) ; `session_decisions.refused_code`
      consigne le code à côté de `refused_reason`, la phrase pour la lire et le code pour la
      compter ; et le **lexique** du chantier (Command / Game Action / Action / Reaction) est
      écrit une fois, sur `RefusalCode`, sans qu'aucune route ni aucun champ existant ne soit
      renommé.

## Origine

`.agent/moteur.md` (lignes 2147–2166), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
