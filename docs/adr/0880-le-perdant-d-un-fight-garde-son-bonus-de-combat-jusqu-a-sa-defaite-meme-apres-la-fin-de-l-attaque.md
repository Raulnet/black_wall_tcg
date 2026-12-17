# ADR 0880 — Le perdant d'un fight garde son bonus de combat jusqu'à sa défaite, même après la fin de l'attaque

**Date** : 2026-12-17
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-17) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E11-moteur-rust/2.2.2-l-attaque-prend-fin-des-qu-une-de-ses-cartes-quitte-le-terrain.md`

## Contexte

La correction de la fin anticipée de l'attaque ([ADR 0879](0879-l-attaque-qui-survit-a-une-de-ses-cartes-se-corrige-dans-le-moteur-php-avant-le-port-du-combat.md))
ouvre un cas que ni le règlement ni la FAQ du dépôt ne tranchent en toutes lettres : un perdant dont la défaite attend
un remplacement, vaincu après que l'attaque a pris fin, et qui portait un bonus « while fighting » ou « while
attacking ». Aucune des 81 parties mesurées n'en dépend.

## Décision

La Power du perdant se lit **avec** son bonus de combat au moment de sa défaite. Le moteur retient donc ce qu'il faut
du fight après la fin de l'attaque, et le contrat d'état le porte.

## Conséquences

- La fiche 2.2.2 est reprise avant fusion ; le contrat d'état de Cyberpunk monte de version si la donnée retenue ne se
  redérive pas.
- Le Rust lit la nouvelle forme de l'état.

## Corps

Question posée à Raulnet le 2026-12-17 :

> « La correction de la fin d'attaque (règle 9.13) est prête, pas encore fusionnée. Elle laisse une question de règle.
> Cas : deux Units combattent, l'une perd, sa défaite attend la décision d'un remplacement (Jackie Welles: Mama's
> Favorite), et pendant ce temps l'Unit adverse quitte le terrain, donc l'attaque prend fin (9.13). Le perdant est
> ensuite vaincu quand même (11.4.2.3.1 : « Even if the opposing Unit is no longer on the field or removed from the
> game, it still defeats the loser. »). Si ce perdant portait un bonus de combat, par exemple Meredith Stout: Stone
> Cold Corpo (« This Unit has +2 power while fighting a Legend ») ou Saul Bright (« +2 power while attacking »), quelle
> Power lit-on au moment de sa défaite (11.23.3 : le {DEFEATED} lit la Power « from when the piece was last on the
> field ») ? Les textes : 11.4.2.4 « The fight ends. Remove effects that apply "while fighting" » ; 9.24 « After an
> attack ends and all effects and pending effects for the current timing window have resolved, remove effects that
> last "while attacking", "while fighting" ». La FAQ du dépôt ne dit rien de ce cas. Aucune des 81 parties mesurées
> n'en dépend. Le moteur d'avant la correction lisait la Power avec le bonus ; la correction, telle qu'écrite, la lit
> sans. »

Réponses proposées, sans recommandation : avec le bonus ; sans le bonus ; enregistrer le doute.

Réponse de Raulnet, mot pour mot :

> Avec le bonus

## Origine

Rapport de l'agent de la fiche E11/2.2.2.
