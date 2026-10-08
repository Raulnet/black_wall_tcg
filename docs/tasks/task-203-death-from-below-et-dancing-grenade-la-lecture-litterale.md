# Task 203 — Death from Below et Dancing Grenade : la lecture littérale (A)

**Cadrée le 2026-10-08**, première du **plan 31** — le plan des regroupements transversaux qui ferment ce que les cinq
Sets publiés laissent (25 impressions, 19 noms — [bilan de la 201](task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md#bilan-cinq-sets)).
Elle part en premier parce qu'elle est la moins chère et qu'elle attendait une **décision Raulnet, prise le 2026-10-08 :
lecture A, littérale** ([ADR à écrire par la task](#sortie-attendue)). Règles du plan inchangées : code générique,
numéros **relus dans le texte** au `grep -nE "^NNN\."`, relevé d'entrée refait au lancement, ADR 0065 tenu, zéro ligne
de JS, `riftbound:playbook:derive` rejoué en T5.

## Le fait

| Carte | Set / rang | Refus | Laissé par |
|---|---|---|---|
| Death from Below (`unl-186-219`) | UNL 186 | `unsupported_node: conditional:comparison:stat:might:target_binding` | 191 (écart n°2) |
| Dancing Grenade (`unl-020-219`) | UNL 20 | `unsupported_effect: play:source:controller_of_binding` | 193 (écart n°5) |

> **Death from Below** — *Kill a unit at a battlefield. Then, if it had 3 [M] or less, you may play this from your trash
> for [A].*
>
> **Dancing Grenade** — *Deal 2 to a unit. Its controller may play this spell again for [A]. If they do, this deals 1
> additional Bonus Damage for each time this spell has dealt damage this turn.*

## La décision, et ce qu'elle vaut pour les deux cartes

La question est posée mot pour mot dans la 193
([`#la-question-de-death-from-below`](task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md#la-question-de-death-from-below)) :
quand l'instruction « *play this from your trash* » s'exécute, le sort est **encore sur la Chain** (359.3.d « *from top
to bottom … and THEN place the card in the Trash* », 351.2, 108.2.b). **Lecture A, retenue** : l'instruction est vérifiée
à son exécution (359.3.f.2) ; la carte n'est pas au Trash, il n'y a rien à jouer « *from your trash* », l'instruction est
ignorée (359.3.e.6, 419.3.c). Pour **Dancing Grenade**, le sort n'est dans aucune zone d'où l'on joue (419.1.a) : « *play
this spell again* » ne fait rien, et le compte « *each time this spell has dealt damage this turn* » ne monte jamais
au-delà de un dans une partie du moteur.

**Ce que la carte devient** : les deux entrent VRAIES selon la lecture A — leur première phrase se joue, la seconde est
une instruction **inerte à la résolution**, consignée comme telle (la stance des « 4 exécutables parce qu'un
déclencheur est inerte » de `effects-coverage` : le verdict doit dire que c'est l'instruction qui est inerte, pas la
carte). Aucun schéma : rien ne se mémorise, rien ne se rejoue.

Ce que la task n'écrit PAS, et nomme dans son dossier : la lecture B (rejeu différé une fois au Trash), ce qu'elle
coûterait (une attente sur l'instance — schéma —, une politique CPU, l'offre au contrôleur de la cible pour Dancing
Grenade), et le jour où elle redeviendrait une question (une errata ou une règle de rejeu depuis la Chain dans une
révision du règlement — `make rules-diff` la trouvera).

## Les pièces

1. **Death from Below** — la condition « *if it had 3 [M] or less* » lit la Might **notée** de la cible tuée
   (`StepBinding::notedMight()`, déjà lue — 191) ; la grammaire doit cesser de refuser `comparison:stat:might` sur un
   binding de pas antérieur quand la Might est notée. Puis l'instruction `play:this:from:trash` sous lecture A : un
   `ExecutableEffect` qui, à l'exécution, constate que la source est sur la Chain et **ne fait rien** (359.3.e.6), en le
   criant au journal (`detail.inert_instruction`) pour que la mesure le voie.
2. **Dancing Grenade** — `play:source:controller_of_binding` sous lecture A : la même inertie, pour un sort qui n'est pas
   dans une zone de jeu ; le compte des dégâts du tour (417.4, 713) n'a pas à être porté puisqu'il ne peut valoir
   qu'un — le nommer, ne pas l'écrire.
3. **Le verdict** : `effects-coverage` doit classer ces deux cartes « exécutables, instruction inerte » et non
   « jouables avec effet » — la ligne « dont N exécutables parce qu'un déclencheur est inerte » gagne sa sœur pour
   l'instruction.

## Ce qui existe (fichiers)

- `StepBinding::notedMight()`, `Kill` (428), la Might notée au Kill (191) ;
- `PlayCard`, `RiftboundPlayableCards::fromTrash()`, `AlternatePlayCost::Flow` / `TrashPermission` (198, 202 : le jeu
  depuis le Trash existe — ici il ne doit justement PAS s'offrir) ;
- `LeaveChain::leave()` passe par `ZoneTransfer` (202) : la carte va au Trash APRÈS son texte, ce que la lecture A exige ;
- `RiftboundEffectsCoverageCommand`, le compte des déclencheurs inertes ;
- `UnleashedRemainderPlayAndDamageTest::test_what_unleashed_leaves_open_keeps_its_named_refusal` (193) : retirer les deux
  noms de la liste tenue.

## Tranches

- **T1 — Death from Below** : la Might notée dans la grammaire, l'instruction inerte au moteur, son test (une partie
  scénarisée : le Kill d'une unité à 3 [M], rien ne se rejoue, le journal le dit).
- **T2 — Dancing Grenade** : la même inertie pour `play:source:controller_of_binding` ; le verdict de coverage.
- **T3 — la mesure** : couverture globale ET par Set ; les listes qui jouent les deux cartes (`grep -l` dans
  `Resources/Decks/*.txt`, MainDeck), 30 parties contre Garen, « avant » graine par graine ; Lux / Garen identique
  attendu ; 0 gel.
- **T4 — la documentation** : Livrée, écarts, Mesures, Journal des .agent, **l'ADR de la lecture A** (une décision
  Raulnet, datée, avec la lecture B nommée), `riftbound:playbook:derive` rejoué.

<a id="sortie-attendue"></a>
## Sortie attendue

−2 UNL (UNL 14 → 12). Aucun schéma. **Un ADR** (la lecture A — le prochain numéro au lancement). Aucun ⚖️ : la seule
question est tranchée.
