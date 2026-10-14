# ADR 0153 — Schéma 1.106 et CardAst 2.192 — un fait noté avant l'entrée, que le lecteur reçoit

**Date** : 2026-10-14
**Statut** : acceptée
**Décideur** : la task-230 (première du plan 34), sur deux ⚖️ tranchés par Raulnet — n°1 B précisé, n°2 A
(numérotation RUP5).
**Task** : `docs/tasks/task-230-les-refus-de-radiance-4-un-fait-note-avant-l-entree.md`

## Contexte

```
832.1.d.1.   The information referenced in this way is checked when the card/s in question are shown off during
             finalization. Any later changes to the shown off objects will not be considered.
369.3.       Replacement Effects that apply to a unit as it enters the Board can be identified by describing how the
             unit enters, or by describing a game action that occurs "as" a unit enters.
370.1.c.     Replacement Effects are applied before any qualifying event has actually occurred.
190.4.a.     If a player controls Units at a Battlefield, outside of Combat, they maintain Control of that Battlefield
             for as long as they have Units at that Battlefield.
355.10.c.    It is included only as part of a cost … (it is not a target).
420.4.a.     … abilities trigger when the act of playing the card has been completed by the resolution of the card.
```

Quatre impressions de Radiance relisaient un fait que la FINALISATION a noté et que son lecteur ne recevait pas :
`Incorrigible Construct` (« *I enter ready if you showed off* ») — le lecteur d'entrée évaluait sa condition sans les
faits de l'item ; `The Exile` ×2 (« *Units you play to battlefields you control enter ready* ») — la case où l'unité entre
n'atteignait pas le lecteur, et la grammaire ne lisait pas la proposition relative ; `Spirit of the Forge` (« *… give me
+[M] this turn equal to the Energy cost of the gear you returned* ») — le gear rendu pour payer n'était pas noté, et la
déclenchée de pose, un autre item, ne relit que la charge utile de son cri.

## Décision

**Une voie, écrite une fois** : `EntryStateResolver::writtenFor()` reçoit les faits de l'item (`ChainItem::playFacts()`,
`EventFacts::none()` pour une création) et la Location de l'entrée, depuis ses deux sites (`PlayCard::enterTheBoard()`,
`CreateToken::forSeat()`). La condition `showed_off` est lue à l'entrée par son lecteur unique (`ShowedOffShape`) ; une
passive d'entrée peut exiger une case que le contrôleur de sa SOURCE contrôle, relue à l'instant de l'entrée
(`FriendlyEntryState::$toControlledBattlefield`). Tout objet qu'un coût désigne en se payant — `kill`, `exhaust` et
désormais `return` — est noté (`ChainItem::PAID_DESIGNATION`) et relu par la déclenchée de pose de la carte sous le rang
du coût (`StepBinding::PAID_COST`) ; le cri `card_played` d'un permanent dont le play paie un tel coût part une fois
l'objet désigné, et porte le fait.

**CardAst 2.192** : la restriction de sujet `entry_origin: played` (« *units you PLAY* », 420), lue avec la `location:
controlled_battlefield` de la 2.165 sur un `entered_board` ; « *the Energy cost of the <objet> you <verbe>* » lu comme un
`stat_ref` dont l'`of` est une `target_binding` vers le `cost_binding` du coût additionnel de même verbe, résolue par
`AstAssembler::paidCostReferences()` — sans nouveau champ.

**Schéma d'état 1.106**, une clef : le fait `paid_designation` d'`EventFacts` (l'instance que le coût du play a désignée).
Nommé au relevé d'entrée avant l'écriture (`#schema-230-nomme`) : `PAID_DESIGNATION` suffisait pour l'item du play, pas
pour la déclenchée de pose (337.2). La clef de l'item ne change pas de forme.

**Les deux ⚖️** : n°1 B précisé — « *units you play* » couvre ce qui entre sous le contrôle du siège à cette case, carte
jouée ET token UNIT créé ; un token gear reste hors population par le TYPE, jamais par le verbe. n°2 A — la politique
existante des coûts additionnels optionnels s'applique telle quelle : l'offre porte la forme nue en tête, et le défaut de
`deck_plan` (`first_play_then_first_move`) la prend ; Spirit of the Forge entre alors épuisé, sans bonus.

## Conséquences

- Les quatre impressions entrent ; Radiance n'a plus que sept refusées (231, 232, Neeko 221).
- `Legion Quartermaster` crie désormais son `card_played` une fois le gear rendu (420.4.a), et non à la pose : rien ne
  l'écoute qui lise l'ordre, et la remesure Lux / Garen le dit.
- Un permanent résout à sa finalisation (337.2) : le contrôle qu'on relit est celui de cet instant, aucune réponse ne
  s'intercale. L'écran ne dessine ni le gear rendu à la pose, ni la Legend qui fait entrer prêt : deux remontées dans
  `plateau.md`.

## Corps

Voir le dossier de la task, sections `## Mesures` (`#ecarts-230`) et `## Journal des .agent`.

## Origine

`docs/tasks/task-230-les-refus-de-radiance-4-un-fait-note-avant-l-entree.md`, tranches T1 à T5.
