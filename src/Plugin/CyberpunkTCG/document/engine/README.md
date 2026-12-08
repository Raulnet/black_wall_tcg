# Le moteur de Cyberpunk TCG

Le point d'entrée du moteur de ce plugin : ce qui existe, où le lire, et ce qu'il ne fait pas encore. Le chantier est
[cyberpunk E8](../../../../../docs/tasks/cyberpunk/E8-moteur/README.md) ; chaque fiche livrée y garde son récit et ses
mesures, celui-ci ne garde que l'état courant.

## Deux couches, un seul sens d'import

`Game/` est le moteur **pur** : des objets immuables, testables sans base, qui n'importent ni Doctrine, ni Symfony, ni
le Core, ni un autre plugin ([ADR 0662](../../../../../docs/adr/0662-le-moteur-cyberpunk-est-pur-et-sa-partie-est-en-base-des-le-palier-a.md),
[ADR 0064](../../../../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)). Le branchement sur les
sessions du Core vivra sous `Service/GameSetup/` et importera `Game/`, jamais l'inverse. Le garde est un test,
`tests/Plugin/CyberpunkTCG/Game/GameLayerGuardTest.php`, qui lit les jetons de chaque fichier de `Game/`.

Une partie : deux joueurs, une manche, sans side deck ([ADR 0664](../../../../../docs/adr/0664-le-moteur-cyberpunk-joue-une-manche-a-deux-joueurs-sans-side-deck.md)).

<a id="l-etat"></a>
## L'état d'une partie — `Game/State/`

| Objet | Ce qu'il porte | Règles |
|---|---|---|
| `GameState` | les deux sièges, le tour, le siège actif, la phase, le premier joueur, la graine et le compteur de hasard | 7.5.2, 8.1 |
| `SeatState` | les neuf zones d'un siège, sept de cartes et deux de dés, chacune une liste ordonnée | chapitre 05 |
| `ZoneKind` | une zone : sa règle, publique ou cachée, de cartes ou de dés, contrôlée ou non, ready/spent ou non | 1.7.2, 5.3, 8.6.3 |
| `CardInstance` | une carte de la partie : son identité, la carte du corpus, son propriétaire, ready ou spent, sa face | 1.7, 5.6 → 5.9 |
| `GigDie` | un dé de Gig : son propriétaire, sa forme, sa valeur quand il est dans un Gig area | 6.1, 6.3 |
| `GameStateInvariants` | le vérificateur : six dés par siège, une identité une fois, les cartes d'un deck conservées d'un état à l'autre | 6.1.1, 7.2, 1.7.3 |

**L'état ne stocke que ce que rien ne redérive** : ni Street Cred, ni nombre d'Eddies, ni compte de cartes, ni
contrôleur — ils se lisent des zones ([`GameState`](../../Game/State/GameState.php)). L'index 0 d'une zone a un sens par
zone : le dessus d'une pile, la Legend la plus à gauche ([`ZoneKind`](../../Game/State/ZoneKind.php)).

**La graine est nullable** : une partie déclarée n'en a pas, ses tirages sont déclarés
([ADR 0665](../../../../../docs/adr/0665-les-tests-cyberpunk-suivent-la-forme-de-one-piece-parties-declarees-fixtures-enregistrees-plusieurs-workers.md)).

## Ce que le moteur ne fait pas encore

Aucune règle ne change l'état : la mise en place, le tour, l'attaque et les effets viennent par les fiches de E8. Ce que
l'état ne porte pas encore est nommé là où il entrera — sur la carte (Lag, Gear équipé, Legend connue, effet en attente :
[`CardInstance`](../../Game/State/CardInstance.php)) et sur la partie (la demande ouverte, l'overtime, les « une fois
par tour » : [`GameState`](../../Game/State/GameState.php)) —, chacun par une version du contrat d'état.
