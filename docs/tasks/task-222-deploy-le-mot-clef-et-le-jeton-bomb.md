# Task 222 — Deploy : le mot-clef, et le jeton Bomb

**Cadrée le 2026-10-10**, la première des trois tasks de mot-clef que la
[217](task-217-accompagner-rup5.md#t1-deploy) a annoncées (Deploy, puis Disarm, puis Show Off — « *une par mot-clef, dans
cet ordre* », [210 `#attend-le-reglement`](task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md#attend-le-reglement)).
Part au merge de la 220 (`main` `ff0a7070` : 258 / 1070 / 39, **RAD 25 · 113 · 39**, les cinq Sets publiés à 0 refusée ;
le reliquat du plan 32 est clos — [bilan](task-220-le-reliquat-de-rad-3-lady-of-clockwork-un-type-pose-par-un-effet.md)).
Numérotation **RUP5** partout (relue au `grep -nE "^NNN\."`). Règles inchangées : code générique (écrit pour X — le
mot-clef est écrit UNE fois, par sa règle, jamais par carte), relevé d'entrée refait au lancement, **une carte entre
entière ou pas du tout** (194 : « *faire entrer trois textes sur quatre n'est pas une option* ») et une carte qui n'entre pas
garde un refus nommé avec sa raison et son coût, ADR 0065 tenu, zéro ligne de JS (les remontées d'écran dans
`plateau.md`), `riftbound:playbook:derive` rejoué en T5.

**Le mot-clef est DÉCLARÉ, pas écrit** : la 216 l'a mis au `KeywordDictionary.json` (1.2, `deploy`, 830) et le jeton au
`TagDictionary.json` (1.1, `Bomb`, 187.12) ; `make keywords-discover` rend 0 terme inconnu. Le compilateur refuse par le
nom du mot-clef (`unsupported_keyword:deploy`) ou par ce que sa déclaration a ouvert (`grant_keyword:action`,
`filter.hasKeywordIds`, `create_token:destination:battlefield:non_unit`). Cette task écrit la mécanique.

## La règle (830, 830.1.b, 830.1.b.1-3, 830.2, 830.3, 187.12)

```
830.1.   Deploy is a Passive Ability and a Triggered Ability keyword.
830.1.a. Deploy is present on Gear.
830.1.b. Deploy is short for "This may be played or created to any battlefield," "Play or create this only to a
         battlefield," "If this is not a unit, it is not recalled in cleanups," and "When an opponent holds here, kill this."
830.1.b.1. Deploy grants permission for Gear to be played to any Battlefield, including enemy occupied and open battlefields.
830.1.b.2. Gear with Deploy can be Moved by appropriate effects.
830.1.b.3. Non-Unit Gear with Deploy are not recalled from Battlefields in step 5 of a Cleanup.
830.2.   Multiple instances of Deploy are redundant.
830.3.   Deploy, and whether or not a card has Deploy, is a characteristic of the card and may be checked or referenced
         by other Game Effects.
187.12.  A Bomb gear token is a domainless gear token with "[Deploy]" and "[Deathknell][>] Deal 2 to an enemy unit here
         and kill all other Bombs you control here."
```

**Quatre phrases courtes, et chacune est un site du moteur** :

1. **« *may be played or created to any battlefield* » / « *only to a battlefield* »** (830.1.b.1, 355.2.b, 440.2.b.1) :
   une permission de pose pour un GEAR (`GrantedPermission::PlayToAnyBattlefield` existe depuis la 218 — pour une unité,
   par une entrée retardée ; ici portée par le mot-clef IMPRIMÉ du gear, pour toute pose), ET une interdiction — jamais à
   la Base (l'offre d'un gear Deploy ne propose que des Battlefields, « *including enemy occupied and open* ») ; la même
   paire pour un jeton CRÉÉ (`CreateToken`, `ReplacementSite::TokenCreation` : la destination d'un jeton gear non-unité
   à un Battlefield, le refus `create_token:destination:battlefield:non_unit` — « *play a Bomb gear token to a
   battlefield* » est un **jeu** de jeton, 440.2.b.1 : la destination se CHOISIT).
2. **« *not recalled in cleanups* »** (830.1.b.3, 323.6 « *unless an effect would indicate otherwise* », 459.1 « *without
   deploy* ») : la 220 vient d'élargir le rappel de la 323.6 à tout gear non-unité non attaché à un Battlefield
   (`Cleanup` `#le-gear-qui-cesse-detre-une-unite`, écart n°7 de la 220) — **Deploy en est l'exception écrite dans la
   règle même** (459.1). Lire le mot-clef COURANT (830.3 : une caractéristique, donc à travers les couches — un gear qui
   gagnerait Deploy par un accord y échappe aussi).
3. **« *When an opponent holds here, kill this* »** (471.2, 383.4.d, 190.2.a, 170.11 — la 194.1.a renvoie à « *rule 469. Scoring* », dont le titre porte 470 : un défaut du document, comme 133.7.b) : une déclenchée du gear sur le Hold d'un
   ADVERSAIRE à sa Location (`GameEvent::Held` crie depuis la 209 ; le sujet est « *an opponent* » du contrôleur du gear,
   le lieu « *here* » = la Location du gear) ; un Kill de la source (429), qui fait crier le `[Deathknell]` du jeton Bomb
   (808.1.d).
4. **« *can be Moved by appropriate effects* »** (830.1.b.2) : un gear n'a pas de Standard Move (144 : les unités) mais un
   effet peut le déplacer — `Command: Attack` (« *Move a friendly gear with [Deploy] to a battlefield* »), `The Ball`
   (« *When you play or move this* »). Le `Move` d'un gear vers un Battlefield est à relire (421 : ce que Move accepte).

Et la **caractéristique** (830.3) : « *a gear with [Deploy]* » en filtre (`hasKeywordIds`, le refus de `Command: Attack`
et d'`Exemplar of Demacia`), « *While there's a friendly gear with [Deploy] at my battlefield* » (Overloaded Traveler,
une condition statique de population), « *Your gear with [Deploy] have [Action]* » (Jarvan IV : un accord de mot-clef à
une population en MAIN, 806.4 — la fenêtre de jeu d'un gear en Showdown, `grant_keyword` 211 / Syndra 206).

## Le fait — RELEVÉ (main `ff0a7070` ; à refaire au lancement)

**24 impressions, 17 noms.** Les 15 autres refusées de RAD sont Disarm (10 : Ahri ×2, Mysterious Chronomancer, Clanging
Sentry, Siren of the Shallows, Evelynn ×3, Kai'Sa ×2 dont rad-063 `unresolved`, Disposal Expert `replacement:…`), Show Off
(3 : The Empyrean, Primordial Roar, Rousing Display) et Neeko (221). Aucune n'entre ici.

| Carte | Rang | Type | Refus | Ce que la carte porte EN PLUS du mot-clef |
|---|---|---|---|---|
| Banner of Conquest | 2 | gear | `unsupported_keyword` · `deploy` | « *Friendly units here have [Assault]* » (`FriendlyGrant`, connu) |
| Detonation Amplifier | 17 | gear | `deploy` | « *you may kill another friendly unit or gear to draw 1* » (204.3, connu) ; **« *Friendly [Deathknell] effects here trigger an additional time* »** (808.2 : un déclencheur de plus — à tarifer) |
| Blossoming Dreamroot | 24 | gear | `deploy` | « *When you win a combat here, draw 1* » (le fait « combat gagné » : relever s'il crie) |
| Gravity Field | 62 | gear | `deploy` | **« *Opponents must pay [1][A] to move one or more units to this battlefield* »** (une TAXE sur le Move adverse — à tarifer) ; `[Deathknell] Draw 1` (connu) |
| Pillaged Armory | 73 | gear | `deploy` | « *When you play this or when you conquer here, [Buff] a friendly unit* » (connu) |
| Portable Portal | 87 | gear | `deploy` | « *you may pay [Body] to ready a unit here* » (208, connu) ; « *Friendly units here have [Ganking]* » (connu) |
| The Good Stuff | 106 | gear | `deploy` | « *discard 1, then draw 3* » ; « *When you hold here, return this to its owner's hand* » (Hold du contrôleur, connu) |
| Concert Poster | 116 | gear | `deploy` | « *you may pay [1] to play a 1 [M] Recruit unit token to your base* » (208 + 187.1, connu) |
| Dockside Lock-Up | 136 | gear | `deploy` | « *banish a unit here* » ; « *When you hold here, kill this to play the banished card, ignoring its cost* » (`playableFromBanishmentBy` 212 / 220, un coût en résolution 204.3) |
| The Ball | 146 | gear | `deploy` | « *[Ganking] (While this is a unit …)* » (le type posé de la 220 : Ganking ne vaut que si The Ball EST une unité) ; « *When you play or move this, choose one* » (355.3, connu — le Move d'un gear, n°4) |
| Demacian Standard | 156 | gear | `deploy` | « *When one or more friendly units attack here, give one of them +2 [M]* » (Attack Trigger, connu) ; « *When you hold here, you may return this* » (connu) |
| Jarvan IV, Martial Paragon ×2 | 91, 91★ | unité Champion | `unsupported_keyword` · `grant_keyword:action` | **« *Your gear with [Deploy] have [Action]* »** (806.4, un mot-clef accordé à des cartes en MAIN) ; « *When I conquer, if there is a friendly gear with [Deploy] here, channel 1 rune exhausted* » (connu + filtre) |
| Exemplar of Demacia ×2 | 155, 176 | légende | `unsupported_trigger` · `filter.hasKeywordIds` | « *When you play a gear with [Deploy], you may exhaust me and pay [A] to move a friendly unit to that battlefield* » (un filtre par mot-clef sur le fait ; « *that battlefield* » = la Location du gear joué ; un coût en résolution 204.3) |
| Overloaded Traveler | 72 | unité | `unsupported_ability` · `static:condition:unresolved` | « *While there's a friendly gear with [Deploy] at my battlefield, I have +1 [M]* » (une population filtrée par mot-clef, 479.3) |
| Command: Attack | 33 | sort | `unsupported_node` · `choice:mode:0:targeting_effect:move:filter:hasKeywordIds` | mode 1 : « *Move a friendly gear with [Deploy] to a battlefield* » (n°4) ; mode 2 connu |
| Amateur Demolitionist | 1 | unité | `unsupported_node` · `create_token:destination:battlefield:non_unit` | « *play a Bomb gear token to a battlefield* » (n°1, le jeton) |
| Ziggs, Short-Fused ×2 | 23, 23★ | unité Champion | `create_token:destination:battlefield:non_unit` | le jeton ; « *Abilities of friendly gear deal 1 Bonus Damage* » (713 — relever si c'est lu) |
| Satchel Charge | 96 | sort | `create_token:destination:battlefield:non_unit` | « *Move a friendly unit, then play a Bomb gear token to a battlefield* » |
| Hexplosives Expert ×2 | 141, 169 | légende | `create_token:destination:battlefield:non_unit` | « *[1][A], [exhaust]: Play a Bomb gear token to a battlefield* » |
| Hexplosive Minefield | 142 | sort | `unparsed_context` · `kill` | **« *Kill any number of friendly Bomb tokens. At end of turn, play that many Bomb tokens to a single battlefield* »** (un compte noté — 218 —, une retardée de fin de tour qui JOUE N jetons à un seul lieu) |

Aucune liste de référence ne joue l'une des 24 (à confirmer au lancement : `grep -il` sur `Resources/Decks/*.txt` et
`tests/js/e2e/scenarios/`) ; les paires CPU sont attendues identiques.

## Le jeton Bomb (187.12, 808, 808.2, 440.2.b.1)

Un gear token sans domaine, `[Deploy]` + `[Deathknell] Deal 2 to an enemy unit here and kill all other Bombs you control
here` : le texte du jeton vit dans `TagDictionary.json` (1.1, « Bomb », 187.12) et doit être compilé UNE fois comme un
objet nommé (le modèle du jeton Recruit, 187.1, `CreateToken`). Son Deathknell : un `deal_damage` à une unité ennemie
**ici** (la Location notée avant la mort, 808.1.d.3) puis un Kill des autres Bombs du contrôleur ici — ce qui fait crier
leurs Deathknell (808.2, chacun séparément, dans l'ordre choisi par le contrôleur 808.2.a). Sept impressions le jouent ;
`Detonation Amplifier` fait crier chaque Deathknell ami ici **une fois de plus** (808.2) — relever ce que le détecteur de
déclencheurs sait répéter, et tarifer ; `Hexplosive Minefield` tue N Bombs puis en joue N à la fin du tour (le compte noté
à la résolution, 218 ; la retardée de fin de tour, 391.2 ; la destination unique choisie).

## Ce qui existe (fichiers)

- `KeywordDictionary.json` (`deploy`, 830, `defined: true`), `TagDictionary.json` (`Bomb`, 187.12) ; le refus par
  mot-clef dans `RiftboundEffectCompiler` (`unsupported_keyword:…`, `hasKeywordIds` ligne du refus) ;
- `GrantedPermission::PlayToAnyBattlefield` (218), `PlayPermissions` (`#trois-origines`), `RiftboundPlayableCards`, les
  destinations offertes d'une pose (`PlayCard`, la question de case `RiftboundPlayCardAction::locationChoice()` 220) ;
- `CreateToken`, `ReplacementSite::TokenCreation`, la destination d'un jeton (compilateur `create_token:destination:…`,
  440.2.b.1) ;
- `Cleanup` (323.6, `#le-gear-qui-cesse-detre-une-unite` 220), `Recall` (`#rien-ne-tombe`), 459.1 ;
- `GameEvent::Held` / `Conquered` (209, 214), `TriggerListener`, le Deathknell (808, `DeathknellTrigger` ou son site —
  `grep -rn "808" Game/Trigger`), la Location notée (808.1.d.3) ;
- `grant_keyword` (211 ; Syndra 206 : un mot-clef accordé à des cartes en MAIN, `GrantedRepeat` — le modèle pour `[Action]`
  sur des gears en main, 806.4), les fenêtres de jeu (`[Action]` : 806, le Showdown) ;
- `FriendlyGrant` (`$superTypes` 215 — à côté : un filtre par mot-clef, 830.3), `Move` (421), `CardInstance::$playableFromBanishmentBy`.

## Tranches

- **T0** — le relevé d'entrée ; Lux / Garen « avant » graine par graine ; les listes et scénarios qui portent l'une des 24
  impressions ; ce que le détecteur sait d'un Deathknell répété et du fait « combat gagné ».
- **T1** — **le mot-clef, écrit une fois** : les quatre phrases de la 830.1.b (n°1 à n°4) et la caractéristique (830.3,
  le filtre par mot-clef), sans aucune carte spéciale ; les 11 gears Deploy dont le second texte est connu entrent par
  effet de bord — mesurer après T1 seul.
- **T2** — **le jeton Bomb** : sa compilation, sa création « *to a battlefield* », son Deathknell ; les sept impressions
  qui le jouent (Hexplosive Minefield en dernier : le compte noté et la retardée).
- **T3** — les cartes qui LISENT Deploy : Overloaded Traveler, Command: Attack (le Move d'un gear), Exemplar of Demacia,
  Jarvan IV (`[Action]` accordé en main, 806.4).
- **T4** — les seconds textes à tarifer : Gravity Field (la taxe sur le Move adverse), Detonation Amplifier (le Deathknell
  répété), Blossoming Dreamroot (le combat gagné) — chacun entre, ou garde un refus nommé avec son coût.
- **T5** — la mesure : couverture globale ET par Set ; Lux / Garen (**identique attendu**) ; 0 gel ; `make db-e2e` ;
  pas de `js-e2e`.
- **T6** — la documentation : Livrée (écarts nommés), Mesures, Journal des .agent, `riftbound:playbook:derive`, les
  remontées d'écran (la pose d'un gear à un Battlefield, le jeton sur un lieu) dans `plateau.md` ; **le relevé d'entrée
  de la task Disarm** (831 : les 10 impressions, leurs refus, ce qu'elles portent en plus) ; ligne de `database.md` si le
  schéma monte.

## Sortie attendue

−17 textes RAD (24 impressions) : **RAD 25 · 113 · 39 → ~30 · 132 · 15** si tout entre (les sorts Command: Attack, Satchel
Charge, Hexplosive Minefield « avec effet » ; Jarvan, Ziggs, Overloaded Traveler, Amateur Demolitionist et les gears
« sans effet » ; le compte exact dépend de ce que la mesure appelle « avec effet »). Schéma d'état **1.100** probable (le
jeton Bomb n'est qu'un objet nommé — mais une taxe sur le Move ou un Deathknell répété peuvent porter un état : un
numéro si un payload porte du neuf), **ADR 0145**, CardAst **2.187** (le mot-clef lu, le filtre par mot-clef, le jeton
nommé). Aucun ⚖️ : chaque phrase suit la 830 ou la 187.12. Une carte dont un second texte coûte plus que la task reste
refusée nommément, avec son coût, pour une task de suite — jamais entrée à moitié.
