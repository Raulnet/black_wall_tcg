# ADR 0156 — Le rejeu d'une carte : une trajectoire d'entité, la sixième nature, index 1.1

**Date** : 2026-10-15
**Statut** : acceptée
**Décideur** : Raulnet — les cinq ⚖️ de la task-233 tranchés le 2026-10-15 au merge de la 232 (n°1 A, n°2 A, n°3 C
précisé, n°4 A, n°5 C), puis le concept précisé au lancement (« *ici on a toujours la même carte, qui change de zone* »,
commit `47340691`) ; numérotation RUP5.
**Task** : `docs/tasks/task-233-le-rejeu-d-une-carte-ce-que-le-deriveur-ne-voit-pas.md`

## Contexte

```
124.     A Game Object that changes zones to or from a Non-Board Zone becomes a new object for the purposes of
         tracking that object.
351.2.   Spells create game effects that are executed, then the card is placed in the trash after resolving.
359.3.d. Otherwise, execute the game effect of the spell, from top to bottom of the rules text of the card and then
         place the card in the Trash of the owning player.
383.2.c.3. If a Game Object has a Triggered Ability whose condition is the Game Object leaving the board, such a
         Triggered Ability is processed immediately before the Game Object changes zones.
417.1.   Recycling cards is the action in which a player takes one or more cards from a specific zone and then puts it
         on the bottom of the corresponding deck.
417.5.   If 2 or more cards are Recycled to the Main Deck simultaneously, they are placed on the bottom of that deck in
         a random order.
420.3.   Game effects may result in cards being Played as part of their resolution.
```

Le dériveur de chaînes apparie deux cartes sur une **clef commune** de l'index inversé (étape 12). `ziggs_full_control`
n'en dérivait aucune, alors que son guide décrit son plan en toutes lettres (Pack of Wonders rend une unité d'entrée,
qu'on rejoue ; Fizz rejoue un sort) ; `lux_infinite_combo` n'en voyait que la moitié (la mort d'Ekko, pas son retour par
le deck). Le lien de ces chaînes passe par un **geste** — rejouer la carte — qu'aucune clef ne représentait.

## Décision

**Le concept est une TRAJECTOIRE D'ENTITÉ** (Raulnet, 2026-10-15) : « *ici on a toujours la même carte, qui change de
zone* ». Une carte quitte une zone jouable — la main, ou le plateau après son jeu — et y revient, donc son effet se
refait ; elle peut être jouée et repiochée plusieurs fois dans un même tour (la mécanique du Lux Combo). Ce qui varie
n'est pas le concept mais **qui la déplace** :

- **une AUTRE carte** — Ekko Ingenious déplace Scuttle Crab, Pack of Wonders déplace Bewitching Spirit, Fizz déplace un
  sort, Forge of the Future déplace quatre cartes. Le dériveur ne pose qu'une question — *quelles cartes faut-il tenir
  ensemble pour que ça arrive ?* — donc il **assemble** : une clef `replay:`, une chaîne au sens de l'étape 12 ;
- **elle-même** — Ekko Recurrent se recycle, un sort `[Flow]` se rejoue depuis la trash. Rien n'est à assembler : le fait
  tient sur **la carte seule** (`selfReplays` de l'index, ⚖️ n°5 C), le dériveur de chaînes ne le touche pas, et
  `degenerate` n'a plus à se poser puisqu'aucune chaîne n'est tentée.

**Une sixième nature, `replay`** (⚖️ n°1 A), préfixe `replay:`, éligible comme plan au même titre que
`trigger_enabling` ; `PROJECT_GUIDELINES.md` §5.2 gagne sa ligne, ancrée sur 124 et 359.3.d. **Les trois routes sont
trois zones de PASSAGE de la trajectoire, pas trois concepts** : la clef nomme la zone par laquelle la carte transite —
`replay:hand:{self|either}` (un `return` vers la main, en effet ou payé en coût), `replay:trash:spell` (un sort y va par
règle, 351.2), `replay:trash:{unit|gear}:{discard|kill|burn}` (un permanent y va par le **chemin** que le deck écrit,
⚖️ n°3 C précisé : les clefs `fills:` que l'index portait déjà, jamais une intention), `replay:deck` (un `recycle` d'une
autre carte depuis la trash ou le plateau, et le « *banish the top card … you may play that card* » de Runeblade Anvil).
Le côté déplaceur suit la règle : il FOURNIT sur la main et le deck, il DEMANDE sur la trash.

**Un `return` sans contrôleur se publie `either`, jamais un plan** (⚖️ n°2 A, motif `either_side`). **La route deck est
un plafond sans assemblage** (⚖️ n°4 A, 417.5, motif `no_assembly`) : ni KPI 6 ni plan.

**Deux pertes annexes réparées d'abord** : `kill`, `banish` et `return` d'un objet SUR le plateau produisent `left_board`
(383.2.c.3, `origin: board` sur la ligne de `EffectEventMap.json`, lu par nœud) ; les `alternatives` d'un déclencheur
sont des `requires` (`TriggerListening`, lu par l'index, le rendement et le lien).

**`InteractionIndexBuilder::SCHEMA_VERSION` 1.0 → 1.1** (une famille de clefs et le champ `selfReplays`). **CardAst
inchangé, aucun schéma d'état.** Le plafond compte les gestes du déplaceur (`ReplayChain#plafond`), le lien confronte ce
que le déplaceur accepte à ce que la carte déplacée est (`#lien`), le rendement compte ce qui se refait et le coût repayé
(420.3, `#rendement`) — `null` quand la carte rejouée n'est pas nommée.

## Conséquences

- `ziggs_full_control` dérive un plan (`replay:hand:self`, Pack of Wonders + Star-Crossed) ; `endless_riches_jinx` et
  `ornn_fire_below_the_mountain` aussi (`replay:trash:spell`, `replay:trash:gear:kill`) ; `rumble_champion_deck` change
  de plan (`event:card_played` → `replay:trash:spell`, à plafond égal, départagé par l'assemblage).
- Onze plans gardent leur chaîne et changent de version : `contestedBy` compte les candidates éligibles, et le rejeu en
  ajoute.
- Le texte de provenance des plans `trigger_enabling` reste mot pour mot celui d'avant (il dit encore « bornées à la
  nature trigger_enabling ») : le réécrire aurait changé la version de plans dont rien n'a bougé — écart nommé.
- Le motif `degenerate` refuse toujours Pack of Wonders → Runeblade Anvil / Treasure Trove sur `event:left_board` (les
  deux écouteurs se tuent eux-mêmes, donc fournissent aussi) : hors du ⚖️ n°5, qui ne porte que sur le rejeu de soi.

## Corps

Voir le dossier de la task, sections `## Mesures` et `## Journal des .agent`.

## Origine

`docs/tasks/task-233-le-rejeu-d-une-carte-ce-que-le-deriveur-ne-voit-pas.md`, tranches T0 à T5.
