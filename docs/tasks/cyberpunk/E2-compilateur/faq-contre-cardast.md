# La FAQ officielle contre le CardAst — les 285 entrées de carte

Relevé de la [2.6](2.6-le-compilateur-suit-la-faq-officielle.md) : chaque entrée de carte de la FAQ officielle
(`src/Plugin/CyberpunkTCG/document/FAQ_Cyberpunk_TCG_EN.md`, Q26 à Q310), relue dans le texte par son numéro, contre
l'artefact compilé de **sa** carte (`Resources/Knowledge/CardAst/{slug}.json`) après la 2.6. Les entrées générales
(Q1 à Q25) parlent du jeu, aucune d'une carte : elles sont hors de ce relevé, comme dans la
[E0/1.2](../E0-reglement/1.2-la-faq-officielle-convertie-et-indexee-par-carte.md).

Quatre verdicts :

- **confirme** — la lecture compilée dit ce que la FAQ dit, et le champ nommé le porte ;
- **corrigé ici** — la lecture le dit depuis la 2.6 (un écart ou une règle de la E0/1.2) ;
- **muette** — la lecture ne dit rien qui contredise la FAQ, et rien qui la porte ;
- **relève du moteur** — une règle de jeu (l'ordre des effets en attente, jouer un Program sans cible, perdre un
  combat sans être vaincu…), pas une lecture de carte : elle attend le futur moteur.

Le champ se lit dans les `lines` de l'artefact, en chemin pointé ; `∅ clef` dit que le champ est **absent**, ce qui est
ce que l'entrée dit (une instruction sans `modality` est impérative). **Chaque ligne « confirme » ou « corrigé ici » est
un cas du test** `tests/Plugin/CyberpunkTCG/Ast/CardAstFaqFormsTest.php` (son registre `FaqLedger.php`), qui relit
l'entrée dans la FAQ, vérifie qu'elle est dans la section de sa carte (`FAQ_INDEX.md`) et lit le champ dans la
compilation du corpus. Une entrée qui porte sur un terme du dictionnaire (Q95 `even`, Q127… `first_time_each_turn`)
nomme le champ qui porte le terme ; l'entrée du dictionnaire (`faq`, `note`) dit le reste.

| verdict | entrées |
|---|---|
| confirme | 106 |
| corrigé ici | 18 |
| muette | 9 |
| relève du moteur | 152 |
| **total** | **285** |

| Q | carte | la question, la réponse | verdict | champ de l'artefact, ou ce dont il s'agit |
|---|---|---|---|---|
| Q26 | `6th-street-recruits` | If a friendly Unit steals two d6 simultaneously, can you trigger this effect for each d6 that is stolen? — **Yes.** | relève du moteur | un déclencheur joue une fois par événement (un d6 volé, un déclenchement) |
| Q27 | `adam-smasher-ender-of-legends` | When Adam Smasher is called or flipped to the face-up position, will the {Play} effect trigger? — **No.** | relève du moteur | ce qui compte comme « jouer » (Call, retournement) : 11.7 |
| Q28 | `adam-smasher-ender-of-legends` | When you activate the {Go Solo} effect and play your Adam Smasher to the field area will the {Play} effect … — **Yes.** | relève du moteur | jouer par {Go Solo} est jouer : 11.7 |
| Q29 | `adam-smasher-ender-of-legends` | If Adam Smasher is moved to an invalid area, will it be removed from the game? — **Yes.** | relève du moteur | le départ du jeu de {Go Solo} (ADR 0524), règle du mot-clef |
| Q30 | `adam-smasher-metal-over-meat` | If your Adam Smasher is played during your Rival's turn will the {Play} effect trigger? — **Yes.** | relève du moteur | {Play} joue au tour adverse : 10.16 |
| Q31 | `adrenaline-converter` | If your Rival controls exactly 2 more Gigs than you when you play Adrenaline Converter on a Unit you … — **No.** | confirme | `1.genre` = `persistent` |
| Q32 | `adrenaline-converter` | If a Unit or Legend is equipped with a Gear, does that Unit or Legend gain the Gear's tags? — **No.** | relève du moteur | un Gear ne lègue pas ses tags (4.11) |
| Q33 | `afterparty-at-lizzie-s` | When resolving this Program's effect, if you choose 0 when adjusting a Gig and control 2 or more Gigs with … — **Yes.** | confirme | `0.ability.effects.1.link` = `∅ link` |
| Q34 | `afterparty-at-lizzie-s` | Can you play this Program if there are no Gigs to adjust? — **Yes.** | relève du moteur | jouer un Program sans cible |
| Q35 | `all-is-lost` | When resolving the Program's effect, after you Trash 3, do you have to add a Unit from among the trashed … — **Yes.** | confirme | `0.ability.effects.1.modality` = `∅ modality` |
| Q36 | `all-is-lost` | When resolving the Program's effect, after you Trash 3, if you trash no Units, can you still add a Unit … — **No.** | confirme | `0.ability.effects.1.source.ref` = `among_them` |
| Q37 | `all-is-lost` | When resolving this Program's effect, if you have only two cards in your deck, do you still have to Trash 3? — **Yes.** | relève du moteur | l'action Trash sur un deck court (ADR 0536) |
| Q38 | `alt-cunningham-mother-of-daemons` | Will both effects of Alt Cunningham be able to trigger on both players' turns? — **Yes.** | relève du moteur | un déclencheur joue aux deux tours |
| Q39 | `alt-cunningham-soulkiller-architect` | After you resolve the first {Spend} effect of Alt Cunningham, if you play your next Program from the … — **Yes.** | muette | « your next Program » ne dit pas d’où il est joué |
| Q40 | `alt-cunningham-soulkiller-architect` | After you resolve the first {Spend} effect of Alt Cunningham, you then ready Alt Cunningham and resolve … — **Yes.** | relève du moteur | deux réductions se cumulent |
| Q41 | `alt-cunningham-soulkiller-architect` | After you resolve the first {Spend} icon effect of Alt Cunningham, you will reduce the next Program you … — **No.** | corrigé ici | `0.ability.effects.0.countedAt` = `resolution` |
| Q42 | `appetite-for-destruction` | When resolving this Program's effect, do you need to choose a friendly Unit currently in the field area? — **Yes.** | corrigé ici | `0.ability.effects.0.trigger.event.actor.chosenAt` = `resolution` |
| Q43 | `appetite-for-destruction` | If a Unit steals a Gig with the Appetite for Destruction effect, is that Unit the one stealing the Gig? — **Yes.** | confirme | `0.ability.effects.0.effects.0.actor.ref` = `it` |
| Q44 | `appetite-for-destruction` | If your friendly Unit wins a fight by 3+ power against a Unit, but that opposing Unit cannot be defeated … — **Yes.** | relève du moteur | gagner un combat sans vaincre (11.4) |
| Q45 | `arasaka-emergency-radioport` | A Unit's {Attack} trigger goes into pending at the same time as this Gear's "When this Unit or Legend is … — **Yes.** | relève du moteur | l'ordre des effets en attente |
| Q46 | `arasaka-emergency-radioport` | If a Unit or Legend is equipped with a Gear, does that Unit or Legend gain the Gear's tags? — **No.** | relève du moteur | un Gear ne lègue pas ses tags (4.11) |
| Q47 | `augmented-negotiators` | Can you activate {Blocker} on this Unit if your Rival has no cards in their hand? — **Yes.** | relève du moteur | {Blocker} sans main adverse |
| Q48 | `bonnie-and-clyde` | If a Rival controls at least 2 more Gigs than you, can you still choose to defeat only one Unit when … — **Yes.** | confirme | `0.ability.effects.1.modality` = `may` |
| Q49 | `bonnie-and-clyde` | Can you play this Program even if there are no rival Units? — **Yes.** | relève du moteur | jouer un Program sans cible |
| Q50 | `bootleg-black-sapphire-show` | When resolving this Program's effect, do you reveal the card being sold from the top of the deck? — **No.** | relève du moteur | l'action Sell (11.12) |
| Q51 | `bootleg-black-sapphire-show` | When resolving this Program's effect, can you look at the card being sold to confirm it has the sell tag? — **No.** | relève du moteur | l'action Sell (11.12) |
| Q52 | `bootleg-black-sapphire-show` | If you have already taken the "Sell for Turn" game action this turn, can you still sell a card when … — **Yes.** | confirme | `0.ability.effects.0.verb` = `sell` |
| Q53 | `bootleg-black-sapphire-show` | After resolving this Program's effect, can you still use your "Sell for Turn" game action on the same turn? — **Yes.** | confirme | `0.ability.effects.0.verb` = `sell` |
| Q54 | `caliber-totentanz-s-top-dog` | When resolving the {Play} effect of Caliber, do you have to defeat a rival Unit with cost 2 or less if … — **Yes.** | confirme | `0.ability.effects.0.modality` = `∅ modality` |
| Q55 | `caliber-totentanz-s-top-dog` | When resolving the {Defeated} effect, if the Rival discards 1 more and that card's cost equals the value … — **No.** | confirme | `1.ability.effects.1.condition.left.of.verb` = `discard` |
| Q56 | `carnage-at-the-colosseum` | When you play this Program the effect only reduces the €$ required to play the card; it does not change … — **Yes.** | confirme | `0.ability.costChanges.0.costChange` = `{"value":-1}` |
| Q57 | `chrome-fang` | Last turn, your rival resolved the {Play} effect of a Chrome Fang. Then, on your turn, you play a friendly … — **No.** | confirme | `0.ability.effects.0.modality` = `cannot` |
| Q58 | `chrome-fang` | If you resolve the effect of a Chrome Fang's {Play} effect and it is then defeated on the same turn, will … — **No.** | confirme | `0.ability.effects.0.duration` = `until_your_next_turn` |
| Q59 | `chrome-fang` | After resolving the {Play} effect, will rival Units be able to steal a friendly Gig with a value matching … — **Yes.** | confirme | `0.ability.effects.0.target.filters.0.comparison` = `gt` |
| Q60 | `chrome-fang` | After you resolve Chrome Fang's {Play} effect, can your rival Units still declare an attack on your … — **Yes.** | confirme | `0.ability.effects.0.verb` = `steal` |
| Q61 | `chrome-fang` | If a rival Unit has an effect "When this Unit steals a Gig, steal an additional Gig," can it steal a … — **No.** | confirme | `0.ability.effects.0.actor.allegiance` = `rival` |
| Q62 | `chrome-reverie` | If a rival Unit under the effect of Chrome Reverie is given the effect "Declare an attack on spent Units", … — **No.** | relève du moteur | « can’t » l’emporte (2.6) |
| Q63 | `chrome-reverie` | What is a min Gig? — **A Gig that is showing its minimum value or a value of 1.** | relève du moteur | définition du min Gig (6.3.1) |
| Q64 | `chrome-reverie` | If you do not Call a Legend for free when resolving the Program's effect. If you use the Call a Legend … — **No.** | muette | le Call gratuit vaut pour la résolution, la lecture ne dit pas plus |
| Q65 | `corporate-surveillance` | Can you play this Program without a rival Unit in the field area? — **Yes.** | relève du moteur | jouer un Program sans cible |
| Q66 | `corporate-surveillance` | When resolving this Program's effect can you choose a Unit that was already in the spent position before … — **Yes.** | relève du moteur | dépenser une Unit déjà dépensée |
| Q67 | `corpo-security` | When you play this Unit with {Adrenaline}, can it declare an attack this turn? — **No.** | relève du moteur | « can’t » l’emporte (2.6) |
| Q68 | `cyberpsychosis` | Can you choose an equipped rival Unit or an equipped friendly Unit when resolving this effect? — **Yes.** | confirme | `0.ability.effects.0.target.allegiance` = `∅ allegiance` |
| Q69 | `cyberpsychosis` | You play this Program and choose an attacking rival Unit with the effect during the React step; that Unit … — **Yes.** | confirme | `0.ability.effects.1.condition.since` = `resolution` |
| Q70 | `cyberpsychosis` | If a Unit with the effect of Cyberpsychosis attacks but does not manage to fight or steal. Will that Unit … — **No.** | confirme | `0.ability.effects.1.condition.event.verbs` = `["steal","fight"]` |
| Q71 | `cyberpsychosis` | If you've already stolen or fought with an equipped friendly Unit, then resolve Cyberpsychosis choosing … — **No.** | confirme | `0.ability.effects.1.condition.since` = `resolution` |
| Q72 | `deadman-transmitter` | When a Unit equipped with two Deadman Transmitters would be defeated, will only one Deadman Transmitter be … — **Yes.** | relève du moteur | deux remplacements identiques, un seul s’applique |
| Q73 | `deadman-transmitter` | When the Deadman Transmitter is defeated instead of the equipped Unit in a fight, does the equipped Unit … — **Yes.** | relève du moteur | perdre un combat sans être vaincu |
| Q74 | `deadman-transmitter` | If a Unit or Legend is equipped with a Gear, does that Unit or Legend gain the Gear's tags? — **No.** | relève du moteur | un Gear ne lègue pas ses tags (4.11) |
| Q75 | `delamain-cab` | If this Unit steals a Gig and is then defeated before your turn ends, can you still ready 1 Eddie at the … — **No.** | relève du moteur | un déclencheur de la carte disparaît avec elle |
| Q76 | `delamain-rideshare-ai` | When resolving the {Play} effect, do you have to draw 2? — **Yes.** | confirme | `0.ability.effects.0.modality` = `∅ modality` |
| Q77 | `detonate` | When resolving Detonate, can you choose a Gear equipped to a face-up Legend in the legends area or field area? — **Yes.** | relève du moteur | un Gear équipé à une Legend est une cible |
| Q78 | `detonate` | Can you play Detonate if there are no rival Gears in the field or the legends area to defeat? — **Yes.** | relève du moteur | jouer un Program sans cible |
| Q79 | `dexter-deshawn-off-the-grid` | When you are resolving the {Call} effect of Dexter Deshawn, can you choose "Give a friendly Unit +2 power … — **Yes.** | relève du moteur | choisir une option sans cible |
| Q80 | `dexter-deshawn-off-the-grid` | During the React step, you chose Draw 1 when resolving Dexter Deshawn's {Call}. If that card has the … — **Yes.** | relève du moteur | {Quick} au React step |
| Q81 | `dexter-deshawn-off-the-grid` | When resolving the {Spend} effect, can you increase a friendly or rival Gig by up to 2? — **Yes.** | confirme | `2.ability.effects.0.target.allegiance` = `∅ allegiance` |
| Q82 | `dexter-deshawn-one-last-chance` | When resolving the {Play} or {Attack} effect, if you choose 0 when adjusting a Gig, does that still count … — **No.** | relève du moteur | ajuster de 0 n’est pas ajuster |
| Q83 | `don-t-fear-the-reaper` | Can you play this Program if all rival Units are spent? — **Yes.** | relève du moteur | jouer un Program sans cible |
| Q84 | `don-t-fear-the-reaper` | When resolving this Program's effect, can you defeat a Unit already in the spent position before the … — **Yes.** | relève du moteur | vaincre une Unit déjà dépensée |
| Q85 | `dum-dum-maelstrom-triggerman` | When resolving the {Quick} 1 €$ {Spend} effect of Dum Dum, can you choose a friendly Unit that has no Gear … — **Yes.** | confirme | `1.ability.effects.0.target.states` = `∅ states` |
| Q86 | `dum-dum-maelstrom-triggerman` | Once you have resolved the {Quick} 1 €$, {Spend} effect of Dum Dum on a friendly Unit equipped with one … — **No.** | corrigé ici | `1.ability.effects.0.countedAt` = `resolution` |
| Q87 | `dying-night-v-s-pistol` | Your {Attack} effect on a V equipped with Dying Night resolves, and then that V is defeated. You end your … — **Yes.** | corrigé ici | `1.ability.effects.1.effects.0.condition.checkedAt` = `resolution` |
| Q88 | `dying-night-v-s-pistol` | If a Unit or Legend is equipped with a Gear, does that Unit or Legend gain the Gear's tags? — **No.** | relève du moteur | un Gear ne lègue pas ses tags (4.11) |
| Q89 | `el-sombrero-n-la-venganza-lenta` | When you resolve El Sombrerón's {Attack} effect, can you choose any max Gig if there are multiple? — **Yes.** | muette | plusieurs max Gigs : le choix n’est pas dit |
| Q90 | `el-sombrero-n-la-venganza-lenta` | After you resolve El Sombrerón's {Attack} effect, if the chosen max Gig's value changes, will the power … — **No.** | corrigé ici | `0.ability.effects.1.countedAt` = `resolution` |
| Q91 | `el-sombrero-n-la-venganza-lenta` | When resolving the {Attack} effect, can you choose not to pay 2 €$ even if you can? — **Yes.** | confirme | `0.ability.effects.0.modality` = `may` |
| Q92 | `evelyn-parker-beautiful-enigma` | If a Unit with Evelyn Parker's {Spend} effect makes an attack and is put into the ready position in the … — **Yes.** | confirme | `1.ability.effects.0.modality` = `must` |
| Q93 | `evelyn-parker-beautiful-enigma` | If you have a Unit affected by Evelyn Parker's {Spend} effect, do you have to attack with that Unit at the … — **No. - You may do other actions before declaring an …** | relève du moteur | quand l’obligation d’attaquer se tient |
| Q94 | `evelyn-parker-scheming-siren` | When resolving the {Attack} effect, do you have to draw 1? — **Yes.** | confirme | `0.ability.effects.0.modality` = `∅ modality` |
| Q95 | `field-operator` | If your ☆ (Street Cred) is 0, is that considered an even number? — **No.** | corrigé ici | `0.ability.condition.comparison` = `even` |
| Q96 | `floor-it` | Can you play this with no rival Units in play? — **Yes** | relève du moteur | jouer un Program sans cible |
| Q97 | `floor-it` | Can you choose a rival Unit with 0 power with this Program's effect? — **Yes.** | relève du moteur | une Unit à 0 de puissance est une cible |
| Q98 | `fool-on-the-hill` | When you reveal the top 2 cards of the deck, are they still considered part of the deck before you add … — **Yes.** | relève du moteur | les cartes révélées restent dans le deck |
| Q99 | `gilded-mato-n` | When resolving the {Play} effect, can you still defeat a friendly Gear even if there is no rival Unit with … — **Yes.** | confirme | `0.ability.effects.1.link` = `if_you_do` |
| Q100 | `gorilla-arms` | When you resolve Gorilla Arms' effect, does the Unit equipped with Gorilla Arms trigger and resolve its … — **Yes.** | confirme | `1.bearer.by` = `equipped_card` |
| Q101 | `gorilla-arms` | The first time a Unit steals 2 Gigs by attacking with 10 or more power while equipped with Gorilla Arms. … — **No.** | confirme | `1.ability.triggers.0.event.target.quantifier` = `at_least` |
| Q102 | `goro-takemura-hands-unclean` | Can you activate {Blocker} on Goro Takemura during the React step in the legends area? — **No.** | relève du moteur | {Blocker} depuis la zone des Legends |
| Q103 | `goro-takemura-losing-his-way` | After you resolve Goro Takemura's {Attack} effect with none of your friendly Legends face-up, will Goro … — **No.** | confirme | `0.ability.condition.test` = `is` |
| Q104 | `goro-takemura-losing-his-way` | During the same turn after the {Attack} effect on Goro Takemura resolves, if at any point a friendly … — **No.** | confirme | `0.ability.effects.0.duration` = `this_turn` |
| Q105 | `goro-takemura-losing-his-way` | During the same turn, after the {Attack} effect on Goro Takemura resolves when there are no face-up … — **No.** | confirme | `0.ability.condition.test` = `is` |
| Q106 | `goro-takemura-losing-his-way` | When resolving Goro Takemura's {Attack} effect, if there are no friendly Legends in the field or the … — **No. - If there are 0 friendly Legends, then there are no …** | corrigé ici | `0.ability.condition.whenNone` = `false` |
| Q107 | `goro-takemura-vengeful-bodyguard` | If you play a Unit during the React step and then give it {Blocker} with Goro Takemura's {Spend} effect, … — **Yes.** | relève du moteur | {Blocker} donné au React step |
| Q108 | `goro-takemura-vengeful-bodyguard` | When resolving Goro Takemura's second effect, do you have to discard 1? — **No.** | confirme | `1.ability.effects.0.modality` = `may` |
| Q109 | `goro-takemura-vengeful-bodyguard` | If you have no cards in your deck when resolving Goro Takemura's second effect, and you discard 1, do you … — **Yes.** | relève du moteur | piocher sur un deck vide fait perdre |
| Q110 | `goro-takemura-vengeful-bodyguard` | Does a friendly Unit have to use {Blocker} given to it by the {Quick} 1 €$,{Spend} effect from Goro … — **No.** | relève du moteur | ce qui déclenche « uses {Blocker} » |
| Q111 | `gunpoint-diplomacy` | When giving a friendly Unit these effects, can you choose to "Give this Unit +3 power this turn" before … — **No.** | confirme | `0.ability.effects.0.options.0.effects.0.verb` = `attack` |
| Q112 | `gunpoint-diplomacy` | When my Rival chooses the effect for Gunpoint Diplomacy, do they also choose the friendly Unit? — **No.** | confirme | `0.ability.effects.1.chooser.ref` = `they` |
| Q113 | `hanako-arasaka-daughter-of-the-emperor` | When resolving the {Spend} effect, if either you or a Rival controls 0 Gigs, can you swap? — **No.** | relève du moteur | échanger demande deux Gigs |
| Q114 | `hanako-arasaka-daughter-of-the-emperor` | When you swap a Gig, is it considered stealing a Gig? — **No.** | confirme | `0.ability.effects.0.verb` = `swap` |
| Q115 | `hanako-arasaka-daughter-of-the-emperor` | When you resolve the {Spend} effect, will you choose which Gigs are swapped? — **Yes.** | muette | qui choisit les Gigs échangés n’est pas dit |
| Q116 | `heywood-ripperdoc` | When resolving the {Play} effect, can you defeat a Gear even if the cost does not equal the value of a … — **Yes.** | confirme | `0.ability.effects.0.modality` = `may` |
| Q117 | `industrial-assembly` | When resolving the Program's effect, can you choose 0 when attempting to increase the Gig value? — **Yes.** | confirme | `0.ability.effects.0.amount.upTo` = `true` |
| Q118 | `industrial-assembly` | When resolving the Program's effect, can you choose a rival's Gig? — **Yes.** | confirme | `0.ability.effects.0.target.allegiance` = `∅ allegiance` |
| Q119 | `industrial-assembly` | Can you play this Program if there are no Gigs to increase? — **Yes.** | relève du moteur | jouer un Program sans cible |
| Q120 | `jacked-in-voodoo-boy` | If this Unit gains {Adrenaline} the turn it's played, but you have not played a Program yet. Can this Unit … — **No.** | relève du moteur | « can’t » l’emporte sur {Adrenaline} (2.6) |
| Q121 | `jacked-in-voodoo-boy` | On the same turn after you resolved playing a Program, you play a Jacked-In Voodoo Boy with {Adrenaline}. … — **Yes.** | confirme | `0.ability.effects.0.condition.negated` = `true` |
| Q122 | `jackie-welles-mama-s-favorite` | When Jackie Welles is defeated by his own effect instead of the friendly Unit, will that friendly Unit's … — **No.** | confirme | `1.genre` = `replacement` |
| Q123 | `jackie-welles-mama-s-favorite` | Will you be able to defeat Jackie Welles instead of a friendly Unit if Jackie Welles is currently in the … — **Yes.** | muette | la zone de la Legend n’est pas dite |
| Q124 | `jackie-welles-mama-s-favorite` | Will you be able to defeat Jackie Welles instead of a friendly Unit if Jackie Welles is currently in the … — **Yes.** | muette | la zone de la Legend n’est pas dite |
| Q125 | `jackie-welles-mama-s-favorite` | If Jackie Welles is the only friendly Unit in the field area and would be defeated by your rival's effect. … — **Yes.** | relève du moteur | remplacer sa propre défaite |
| Q126 | `jackie-welles-mama-s-favorite` | If your Jackie Welles is in the field Area with another friendly Unit, and your Rival resolves an effect … — **Yes.** | relève du moteur | remplacer une défaite parmi plusieurs |
| Q127 | `jackie-welles-pour-one-out-for-me` | If you've played a Blue Unit this turn, then Call a Legend and flip Jackie Welles face up in your legends … — **No.** | corrigé ici | `0.ability.triggers.0.timing` = `first_time_each_turn` |
| Q128 | `jackie-welles-pour-one-out-for-me` | When you play a Blue Legend from the legends area, does it trigger Jackie Welles' effect if it's the first … — **Yes.** | relève du moteur | une Legend jouée est une Unit jouée |
| Q129 | `jackie-welles-pour-one-out-for-me` | When resolving Jackie Welles's effect, if you choose a Gig already at its minimum value, you can't … — **No.** | confirme | `0.ability.effects.1.condition.test` = `becomes` |
| Q130 | `jackie-welles-ride-or-die-choom` | If Gig becomes odd after Jackie attacks, does Jackie lose the +2 power? — **No.** | corrigé ici | `0.ability.effects.0.countedAt` = `resolution` |
| Q131 | `jackie-welles-ride-or-die-choom` | If I acquire another friendly even Gig after Jackie Welles attacks, does Jackie Welles get another +2 … — **No.** | corrigé ici | `0.ability.effects.0.countedAt` = `resolution` |
| Q132 | `japantown-jonin` | When resolving the {Play} effect, can Japantown Jonin choose itself? — **Yes.** | confirme | `0.ability.effects.0.target.quantifier` = `a` |
| Q133 | `johnny-silverhand-never-stop-fighting` | What does the text "This Unit wins all fights against CORPO Units." mean? — **This applies when this Unit fights an opposing CORPO …** | relève du moteur | ce que veut dire « wins all fights » |
| Q134 | `johnny-silverhand-never-stop-fighting` | If your Johnny Silverhand wins a fight for the first time during your rival's turn. Will the first effect … — **Yes.** | relève du moteur | un déclencheur joue aux deux tours |
| Q135 | `johnny-silverhand-never-stop-fighting` | If Johnny Silverhand is in the ready position when the first effect resolves, will the first effect be … — **No.** | confirme | `0.ability.triggers.0.timing` = `first_time_each_turn` |
| Q136 | `johnny-silverhand-never-stop-fighting` | If Johnny Silverhand has a power of 0 when determining the winner of a fight against an opposing CORPO … — **No.** | relève du moteur | une Unit de puissance 0 ne vainc pas (11.4.2.3.2) |
| Q137 | `johnny-silverhand-rocking-renegade` | Can you activate the {Spend} for 0 €$ if you have 2 or more friendly Gigs with 8+ value? — **Yes.** | confirme | `0.ability.costChanges.0.minimum` = `∅ minimum` |
| Q138 | `johnny-silverhand-rocking-renegade` | When you resolve the {Spend} effect, can you choose a friendly Unit already in the field from a previous turn? — **Yes.** | confirme | `0.ability.effects.0.actor.states` = `∅ states` |
| Q139 | `johnny-silverhand-rocking-renegade` | When you resolve the {Spend} effect on a friendly Unit that was played on a previous turn. Will that … — **Yes.** | relève du moteur | une permission sur une Unit d’un tour antérieur |
| Q140 | `johnny-silverhand-rocking-renegade` | You activated Johnny Silverhand's {Spend} effect and chose a friendly ROCKER Unit you played this turn. … — **Yes. - Once you declare the attack, you can also choose …** | relève du moteur | deux permissions sur la même attaque (ADR 0543) |
| Q141 | `johnny-silverhand-rocking-renegade` | If a Unit with the effect "A friendly Unit can attack spent rival Units this turn it's played." from … — **Yes.** | relève du moteur | deux permissions sur la même attaque |
| Q142 | `judy-a-lvarez-braindance-maestro` | If you play a BRAINDANCE Program from your trash, will it trigger the first effect? — **Yes.** | relève du moteur | jouer depuis le trash est jouer |
| Q143 | `judy-a-lvarez-braindance-maestro` | Does the first effect trigger for each BRAINDANCE Program you play? — **Yes.** | relève du moteur | un déclencheur joue à chaque événement |
| Q144 | `judy-a-lvarez-braindance-maestro` | When resolving the first effect, can you choose a friendly Unit that you've already chosen for the same … — **Yes.** | relève du moteur | choisir deux fois la même Unit |
| Q145 | `judy-a-lvarez-braindance-maestro` | If you play a BRAINDANCE Program during your rival's turn, does the first effect of your face-up Judy … — **Yes.** | relève du moteur | un déclencheur joue aux deux tours |
| Q146 | `judy-a-lvarez-nothing-to-doubt` | Can you activate the {Spend} effect when your deck has no cards left? — **Yes.** | relève du moteur | activer sur un deck vide |
| Q147 | `kerry-eurodyne-axe-attitude-audience` | If you roll a min or max value on a friendly Gig and choose to reroll using Kerry Eurodyne's first effect, … — **No.** | confirme | `0.ability.effects.1.link` = `if_you_do` |
| Q148 | `kerry-eurodyne-the-last-rockerboy` | Can you activate the {Spend} effect the same turn you play Kerry Eurodyne? — **No.** | relève du moteur | {Spend} le tour où la carte arrive |
| Q149 | `kerry-eurodyne-the-last-rockerboy` | Can you activate the {Spend} even if you don't control a Gig with 8+ value? — **Yes. But if you do not have an 8+ value on resolution, …** | confirme | `0.ability.effects.0.condition.test` = `control` |
| Q150 | `kerry-eurodyne-the-last-rockerboy` | If you've already activated {Spend} effect once this turn and your Kerry Eurodyne is put back into the … — **Yes.** | relève du moteur | réactiver après avoir été redressé |
| Q151 | `kiroshi-optics` | When resolving the {Attack} effect, do you have to look at a friendly face-down Legend? — **Yes.** | confirme | `1.ability.effects.0.modality` = `∅ modality` |
| Q152 | `la-llorona-ghost-of-the-past` | When La Llorona uses {Blocker}, do I increase a Gig for her second effect before or after the ensuing fight? — **Before.** | relève du moteur | l’ordre du déclencheur et du combat |
| Q153 | `la-llorona-ghost-of-the-past` | If you already used {Blocker} on another Unit, can you activate {Blocker} again on La Llorona during the … — **Yes.** | relève du moteur | deux {Blocker} au même React step |
| Q154 | `la-llorona-ghost-of-the-past` | Can La Llorona increase a Gig by 0, 1, 2, or 3, or must it increase by exactly 3? — **Up to means 0, 1, 2, or 3.** | confirme | `1.ability.effects.0.amount.upTo` = `true` |
| Q155 | `les-e-le-mens` | If there are multiple, who chooses the unit for the bottom-deck? — **The player who played the Program and activated it's effect.** | muette | le rappel « (If there are multiple, choose 1.) » ne dit pas qui choisit |
| Q156 | `les-e-le-mens` | Can you play this card if there are no rival Units? — **Yes.** | relève du moteur | jouer un Program sans cible |
| Q157 | `live-with-the-aftermath` | Can you play this Program if you do not have a friendly Unit in the field area? — **Yes.** | relève du moteur | jouer un Program sans cible |
| Q158 | `live-with-the-aftermath` | Can you play this Program if there are no rival Units in the field area? — **Yes.** | relève du moteur | jouer un Program sans cible |
| Q159 | `live-with-the-aftermath` | Can you play this Program if neither player has any Units in their field area? — **Yes.** | relève du moteur | jouer un Program sans cible |
| Q160 | `lizzy-wizzy-delicate-weapon` | When you finish resolving the activated program's effect with Lizzy Wizzy's effect. Will you place the … — **No.** | relève du moteur | bottom-deck après avoir joué (11.15.3) |
| Q161 | `lizzy-wizzy-delicate-weapon` | If an effect triggers at the same time the {Play} effect from Lizzy Wizzy triggers and go into pending. … — **No.** | relève du moteur | l’ordre des effets en attente |
| Q162 | `maelstrom-goons` | Will this effect trigger for each Gig stolen when this Unit steals 2 or more Gigs in the Steal step of an … — **Yes.** | relève du moteur | un déclencheur joue une fois par Gig volé |
| Q163 | `maelstrom-zealots` | If this Unit has an effect, "This Unit cannot be defeated in a fight this turn," can it still lose the fight? — **Yes.** | relève du moteur | perdre un combat sans être vaincu |
| Q164 | `maelstrom-zealots` | When your Maelstrom Zealots' effect defeats the opposing rival Unit. Will your Maelstrom Zealots still be … — **Yes.** | relève du moteur | perdre un combat sans être vaincu |
| Q165 | `maman-brigitte-spirit-of-death` | When resolving the {Play} effect, can you discard 1 Program even if you do not get the rest of the effect? — **No.** | confirme | `0.ability.effects.0.target.count` = `2` |
| Q166 | `mantis-blades` | If a Unit or Legend is equipped with a Gear, does that Unit or Legend gain the Gear's tags? — **No.** | relève du moteur | un Gear ne lègue pas ses tags (4.11) |
| Q167 | `maxtac-av` | When you resolve the {Play} effect, do you have to swap a friendly Gig with a rival Gig? — **No.** | confirme | `0.ability.effects.0.modality` = `may` |
| Q168 | `maxtac-heavy` | When you play this Unit, the effect only reduces the €$ required to play the card; it does not change its … — **Yes.** | confirme | `0.ability.costChanges.0.costChange` = `{"value":-1}` |
| Q169 | `maxtac-squadron` | When resolving the first effect of Maxtac, if Maxtac is ready, can you ready a friendly-face-up Legend? — **No.** | confirme | `0.ability.condition.object.states` = `["spent"]` |
| Q170 | `maxtac-suppression-team` | If I played a Legend with {Go Solo}, can it declare an attack if my rival has a MaxTac Suppression Team? — **No.** | confirme | `0.ability.effects.0.duration` = `turn_played` |
| Q171 | `maxtac-suppression-team` | If you played a Unit with {Adrenaline} and then defeated a rival's MaxTac Suppression Team that was … — **Yes.** | relève du moteur | un effet continu cesse avec sa source |
| Q172 | `memory-relapse` | Can you choose a rival Unit that is already spent when resolving this effect? — **Yes.** | relève du moteur | dépenser une Unit déjà dépensée |
| Q173 | `memory-relapse` | Can you play this Program if there are no rival Units in play? — **Yes.** | relève du moteur | jouer un Program sans cible |
| Q174 | `meredith-stout-stone-cold-corpo` | If your Rival adjusts or swaps multiple friendly Gigs simultaneously, will the third effect of Meredith … — **No.** | relève du moteur | un déclencheur joue une fois par événement |
| Q175 | `minotaur` | When resolving the {Play} effect, do I have to choose a rival Unit to defeat if there is a valid target? — **Yes.** | confirme | `0.ability.effects.0.modality` = `∅ modality` |
| Q176 | `misty-olszewski-mender-of-broken-spirits` | At the end of your turn, when choosing a card type. Can you choose Legend as a valid card type? — **Yes.** | relève du moteur | les types de carte qu’on peut nommer |
| Q177 | `misty-olszewski-mender-of-broken-spirits` | If Misty has an effect that reads, "This Unit must attack if it can," Can you declare an attack with Misty? — **No.** | relève du moteur | « can’t » l’emporte (2.6) |
| Q178 | `modded-kusanagi` | Can this effect be used in the trash? — **No.** | relève du moteur | une capacité ne joue pas depuis le trash |
| Q179 | `modded-kusanagi` | At the end of your turn, Modded Kusanagi's effect triggers while it is under Cyberpsychosis. Can you … — **Yes.** | relève du moteur | l’ordre des effets en attente |
| Q180 | `modded-muramasa` | At the end of your turn, if you have less ☆ (Street Cred) than a Rival, do you have to ready this Unit if … — **Yes.** | confirme | `0.ability.effects.0.modality` = `∅ modality` |
| Q181 | `mox-inciters` | If you resolve the {Play} effect on a rival Unit that has the text "This Unit can't attack," will that … — **No.** | relève du moteur | « can’t » l’emporte (2.6) |
| Q182 | `mt0d12-flathead` | Can you choose this card to sell even if it is a Unit? — **Yes.** | relève du moteur | vendre une Unit (11.12) |
| Q183 | `mt0d12-flathead` | When you have less ☆ (Street Cred) than a Rival, you declare an attack on that Rival's Gig area. During … — **Yes.** | confirme | `0.genre` = `persistent` |
| Q184 | `muamar-reyes-el-capita-n` | When you are resolving the {Call} effect of Muamar Reyes, can you choose "A friendly Unit can't be … — **Yes. - There will be no Units to choose from at the time …** | relève du moteur | choisir une option sans cible |
| Q185 | `muamar-reyes-el-capita-n` | Does "A friendly Unit can't be defeated in a fight this turn." count for each time that Unit is in a fight … — **Yes.** | confirme | `0.ability.effects.0.options.0.effects.0.duration` = `this_turn` |
| Q186 | `muamar-reyes-el-capita-n` | If a Unit can't be defeated in a fight, can it still lose? — **Yes.** | relève du moteur | perdre un combat sans être vaincu |
| Q187 | `muamar-reyes-el-capita-n` | Will Muamar Reyes's effect, "A friendly Unit can't be defeated in a fight this turn," keep a friendly Unit … — **No.** | confirme | `0.ability.effects.0.options.0.effects.0.inFight` = `true` |
| Q188 | `nadia-fighting-through-grief` | If you played Nadia this turn while you controlled more Gigs than your rival, and during the same turn … — **Yes.** | confirme | `0.genre` = `persistent` |
| Q189 | `netwatch-netdriver` | When a friendly Unit equipped with a NetWatch Netdriver is spent when declaring an attack, can you resolve … — **Yes.** | relève du moteur | l’ordre des effets en attente |
| Q190 | `netwatch-netdriver` | When you spend a friendly Unit with the {Attack} keyword to declare an attack while equipped with NetWatch … — **Yes.** | relève du moteur | l’ordre des effets en attente |
| Q191 | `netwatch-netdriver` | When you choose to activate the {Spend} on a friendly Unit or Legend, the equipped NetWatch Netdriver's … — **No.** | relève du moteur | l’ordre des effets en attente |
| Q192 | `netwatch-netdriver` | When paying the cost to play a card or activate an effect, you spend a friendly face-up Legend, triggering … — **No.** | relève du moteur | l’ordre des effets en attente |
| Q193 | `nocturne-op55-n1` | When is the fixer area empty? — **When you no longer have a d4, d6, d8, d10, d12 or d20 in …** | relève du moteur | quand la zone du fixer est vide |
| Q194 | `nocturne-op55-n1` | When choosing an effect, can you select "A Unit can't attack until your next turn" even if there are no … — **Yes.** | relève du moteur | choisir une option sans cible |
| Q195 | `nocturne-op55-n1` | If your fixer area is empty, can you play this Program for 3 €$ instead of 1 €$? — **No.** | confirme | `0.ability.costChanges.0.modality` = `∅ modality` |
| Q196 | `octant` | When you play this Unit, the effect only reduces the €$ required to play the card; it does not change its … — **Yes.** | confirme | `0.ability.costChanges.0.costChange` = `{"value":-1}` |
| Q197 | `offduty-malfini` | When resolving the {Play} effect, will this Unit be spent even if there is no rival Unit? — **Yes.** | confirme | `0.ability.effects.0.target.ref` = `this` |
| Q198 | `over-the-edge` | When resolving this effect, can you defeat a Unit with 0 power without a friendly d20? — **No.** | relève du moteur | une comparaison à un d20 absent |
| Q199 | `over-the-edge` | Can you defeat a friendly Unit with this Program's effect? — **Yes.** | confirme | `0.ability.effects.0.target.allegiance` = `∅ allegiance` |
| Q200 | `over-the-edge` | If you don't control a friendly d20, can you play Over the Edge? — **Yes.** | relève du moteur | jouer un Program sans cible |
| Q201 | `over-the-edge` | Is a d20 in your Fixer area a friendly Gig? — **No.** | relève du moteur | un d20 du fixer n’est pas un Gig |
| Q202 | `overwatch-panam-s-gift` | Can you activate the {Spend} effect even if your hand is empty? — **Yes.** | relève du moteur | activer sans main |
| Q203 | `overwatch-panam-s-gift` | If an equipped Zetatech Faceplate is triggered and goes into pending when you activate the {Quick} 1 €$ … — **Yes. The effect went into pending from the Unit the …** | relève du moteur | un effet en attente survit au déplacement du Gear |
| Q204 | `pacifica-netrunner` | When resolving the {Play} effect, do you choose a rival Unit already in the Field area? — **Yes.** | muette | la zone de l’Unit rivale n’est pas dite |
| Q205 | `padre-man-of-the-cross` | When resolving Padre's {Call} effect, can you choose "Spend a rival Unit" even if there are no rival Units? — **Yes.** | relève du moteur | choisir une option sans cible |
| Q206 | `padre-man-of-the-cross` | Can you activate the {Spend} effect even if all Gigs are the same value? — **Yes.** | relève du moteur | activer sans effet visible |
| Q207 | `panam-palmer-nomad-cavalry` | When resolving the {Spend} effect, can you move a Gear from this Legend to an unequipped friendly Unit in … — **Yes.** | confirme | `0.ability.effects.0.object.states` = `["unequipped"]` |
| Q208 | `panam-palmer-nomad-cavalry` | For the second effect, do I need both Units and Legends equipped? — **No, a combination of any 5 equipped Units and equipped …** | confirme | `1.ability.condition.subject.types` = `["unit","legend"]` |
| Q209 | `panam-palmer-strength-through-family` | If you've already called a Legend this turn and then play Panam Palmer, can you call a Legend again for … — **No.** | relève du moteur | un Call par tour |
| Q210 | `panam-palmer-strength-through-family` | When resolving the {Attack} effect, do you count all friendly face-up Legends in the field and the Legends … — **Yes.** | confirme | `1.ability.effects.1.forEach.zone` = `∅ zone` |
| Q211 | `peace-offering` | When you choose a Gig's value to set, does it have to be part of the value pair you control to draw 1? — **No.** | confirme | `0.ability.effects.1.condition.object.quantifier` = `a` |
| Q212 | `peace-offering` | Can you play this Program even if you cannot set a Gig to another's value? — **Yes.** | relève du moteur | jouer un Program sans cible |
| Q213 | `pepe-najarro-working-doubles` | What is a value-pair? — **A value-pair is 2 dice with the same value in the same …** | relève du moteur | définition d’une value-pair |
| Q214 | `placide-voodoo-sentinel` | When resolving the {Play} or {Attack} effects, can you choose to discard 1 Program if there are no rival … — **Yes.** | confirme | `0.ability.effects.0.modality` = `may` |
| Q215 | `pyramid-song` | When choosing both effects, can you choose the order in which you do them? — **No.** | confirme | `0.ability.effects.1.options.0.effects.0.verb` = `give` |
| Q216 | `reboot-optics` | If Reboot Optics protects your Unit from being defeated in a fight, will it still lose? — **Yes.** | relève du moteur | perdre un combat sans être vaincu |
| Q217 | `riot-shield` | Does the effect of Riot Shield force my Rival to activate {Go Solo} on their turn if they can? — **No.** | corrigé ici | `2.ability.effects.0.modality` = `∅ modality` |
| Q218 | `rita-wheeler-no-stupid-questions` | When resolving the second effect of Rita Wheeler. If there are no cards left in your deck will you have to … — **Yes.** | relève du moteur | piocher sur un deck vide fait perdre |
| Q219 | `river-ward-detective-on-the-hunt` | Can you activate the {Quick}{Spend} effect on River Ward and fail to play a Gear from your hand? — **Yes.** | relève du moteur | activer sans cible |
| Q220 | `river-ward-detective-on-the-hunt` | When you play a Gear with cost 2 or less from your hand for free. Does it have to be played to this Legend? — **No.** | relève du moteur | où le Gear joué s’équipe (4.10) |
| Q221 | `river-ward-detective-on-the-hunt` | When resolving River Ward's second effect, do you have to trash 1? — **Yes.** | confirme | `1.ability.effects.1.target.count` = `1` |
| Q222 | `river-ward-detective-on-the-hunt` | When resolving the second effect of River Ward, will you put the card that wasn't trashed back on top of … — **Yes.** | confirme | `1.ability.effects.1.source.position` = `top` |
| Q223 | `rogue-amendiares-preem-solo` | When you steal a gig with Rogue Amendiares, does the second effect trigger? — **Yes.** | relève du moteur | une Legend jouée en Unit vole comme une Legend |
| Q224 | `rogue-amendiares-preem-solo` | When Rogue Amendiares is face-up in your Legends area and you steal a gig with a friendly Legend. Will you … — **Yes.** | relève du moteur | un déclencheur joue depuis la zone des Legends |
| Q225 | `rogue-amendiares-preem-solo` | What happens to a Gear equipped to a Legend when the Legend is defeated? — **When a Legend leaves the field or the legend's area, its …** | relève du moteur | le Gear d’une Legend qui part (4.12) |
| Q226 | `rogue-amendiares-queen-of-the-afterlife` | If you play Rogue Amendiares on your rival's turn during the React step. Will you be able to activate the … — **No.** | relève du moteur | {Spend} le tour où la carte arrive |
| Q227 | `rogue-amendiares-queen-of-the-afterlife` | If a friendly Unit steals a Gig with a value less than its power for the first time this turn, and then … — **No.** | corrigé ici | `0.ability.triggers.0.timing` = `first_time_each_turn` |
| Q228 | `rogue-amendiares-queen-of-the-afterlife` | The first effect of Rogue Amendiares has already resolved this turn from another friendly Unit stealing a … — **No.** | confirme | `0.ability.triggers.0.timing` = `first_time_each_turn` |
| Q229 | `rogue-amendiares-queen-of-the-afterlife` | During this turn, you've already resolved the first effect of a friendly Rogue Amendiares, Queen of the … — **No. - The first effect of Rogue Amendiares triggers only …** | corrigé ici | `0.ability.triggers.0.timing` = `first_time_each_turn` |
| Q230 | `royce-don-t-call-me-simon` | When you resolve the {Play} effect, do you have to defeat a rival Unit if there is a valid target? — **Yes.** | confirme | `0.ability.effects.0.modality` = `∅ modality` |
| Q231 | `royce-don-t-call-me-simon` | If a rival Unit's base power of 4 has been lowered by -2 through an effect. Can you defeat that rival Unit … — **Yes.** | relève du moteur | la puissance courante, pas imprimée |
| Q232 | `royce-psycho-on-the-edge` | Can you equip a Gear to your face-up Royce in the Legends area? — **Yes.** | relève du moteur | équiper une Legend face visible (4.10) |
| Q233 | `royce-psycho-on-the-edge` | During your turn, will your Royce have +2 power for each of its equipped while in the Legends area? — **Yes.** | relève du moteur | un effet continu vaut dans la zone des Legends |
| Q234 | `royce-psycho-on-the-edge` | What happens to a Gear equipped to a Legend when the Legend is defeated? — **When a Legend leaves the field or the legend's area, its …** | relève du moteur | le Gear d’une Legend qui part (4.12) |
| Q235 | `ruthless-lowlife` | If your Ruthless Lowlife has been given the effect "A rival Unit must attack next turn if it can," and … — **No.** | relève du moteur | « can only » l’emporte sur « must » |
| Q236 | `saburo-arasaka-stubborn-patriarch` | Do your friendly ARASAKA Units have +1 power during the Fight and Steal step when attacking? — **Yes.** | confirme | `0.ability.effects.0.while` = `while_attacking` |
| Q237 | `safety-override` | When you resolve the effect of Safety Override, do you need to choose a friendly Unit currently in the … — **Yes.** | corrigé ici | `0.ability.effects.0.trigger.event.actor.chosenAt` = `resolution` |
| Q238 | `safety-override` | When the Safety Override effect on a friendly Unit defeats an opposing Unit, will your friendly Unit still … — **Yes.** | relève du moteur | perdre un combat sans être vaincu |
| Q239 | `sandayu-oda-hanako-s-guardian` | Can this Unit attack ready Units with its effect? — **No.** | relève du moteur | une cible d’attaque doit être dépensée (9.3) |
| Q240 | `sandayu-oda-hanako-s-guardian` | Does "This Unit can attack rival Units the turn it's played" effect allow Oda to attack a ready rival Unit? — **No. You still need to attack a spent rival Unit to make …** | relève du moteur | une cible d’attaque doit être dépensée (9.3) |
| Q241 | `sandevistan` | If Sandevistan is equipped to a friendly Unit or Legend that is spent at the end of your turn, will you … — **Yes.** | confirme | `1.ability.effects.0.modality` = `∅ modality` |
| Q242 | `sasha-yakovleva-won-t-let-you-down` | During the steal step of an attack, if Sasha has a power of 0, will Sasha be able to steal a Gig? — **No.** | relève du moteur | une Unit de puissance 0 ne vole pas |
| Q243 | `sasha-yakovleva-won-t-let-you-down` | Will you be able to trigger and resolve the {Attack} effect before you declare a valid attack target with … — **No.** | relève du moteur | {Attack} après la déclaration |
| Q244 | `satori-sword-of-saburo` | Your Unit, equipped with Satori, loses a fight and is defeated, but the opposing Unit also loses and is … — **No.** | relève du moteur | qui gagne un combat (11.4) |
| Q245 | `satori-sword-of-saburo` | If a friendly Unit equipped with Satori wins a fight from an attack by a rival Unit. Will the Satori … — **Yes.** | relève du moteur | gagner un combat en défense |
| Q246 | `saul-bright-stormrider` | Will other friendly Units have +2 power during the attack's fight and steal steps? — **Yes.** | confirme | `0.ability.effects.0.while` = `while_attacking` |
| Q247 | `screw-lovelorn-fool` | Will you have to add another Unit from your trash when resolving the {Defeated} effect? — **Yes.** | confirme | `0.ability.effects.0.modality` = `∅ modality` |
| Q248 | `screw-lovelorn-fool` | When you resolve the {Defeated} effect, can you add another Screw, Lovelorn Fool from your trash to your hand? — **Yes.** | confirme | `0.ability.effects.0.target.quantifier` = `another` |
| Q249 | `shattered-memories` | Will you be able to play this Program if either player has no cards in their hand? — **Yes.** | relève du moteur | jouer un Program sans cible |
| Q250 | `sketchy-ripper` | When you search the top 3 cards of your deck with the {Attack} effect, can you choose not to reveal any … — **Yes.** | corrigé ici | `0.ability.effects.1.modality` = `may` ; `0.ability.effects.2.link` = `if_you_do` ; `0.ability.effects.3.order` = `random` |
| Q251 | `swordwise-huscle` | If the {Attack} effect has finished resolving with this Unit at 3 power and then, during the attack, this … — **No.** | confirme | `0.ability.condition.comparison` = `ge` |
| Q252 | `synapse-burnout` | When this friendly Unit is in a fight, does it have +1 power for each friendly face-up Legend in the … — **Yes.** | muette | q8 : la FAQ dit ce qui est compté, pas quand |
| Q253 | `synapse-burnout` | If you use this on a friendly face-up Legend that was played to the Field area, will that Legend get +1 … — **Yes.** | relève du moteur | une Legend jouée en Unit est une Unit amie |
| Q254 | `take-control` | When a rival Unit attempts to steal a Gig through an effect, it steals 1 fewer Gig this turn while under … — **Yes.** | confirme | `0.ability.effects.0.amount.fewer` = `true` |
| Q255 | `take-control` | When a friendly Unit equipped with a Gorilla Arms at 9 power attempts to steal a Gig from an attack but … — **No.** | relève du moteur | un vol de 0 Gig n’est pas un vol |
| Q256 | `t-bug-amateur-philosopher` | Do you have to reveal the friendly face-down Legend you look at when resolving this Unit's {Defeated} effect? — **No.** | relève du moteur | regarder n’est pas révéler |
| Q257 | `t-bug-amateur-philosopher` | When resolving this Unit's {Defeated} effect, do you have to look at all your friendly face-down Legends? — **Yes.** | confirme | `0.ability.effects.0.target.quantifier` = `all` |
| Q258 | `tetratronic-rippler` | When resolving the effect to search the top card of your deck. Is the card you're searching for still … — **Yes.** | relève du moteur | les cartes cherchées restent dans le deck (ADR 0536) |
| Q259 | `tetratronic-rippler` | When a friendly Unit equipped with a Tetratronic Rippler is spent when declaring an attack, can you … — **Yes.** | relève du moteur | l’ordre des effets en attente |
| Q260 | `tetratronic-rippler` | When you spend a friendly Unit with the {Attack} keyword to declare an attack while equipped with … — **Yes.** | relève du moteur | l’ordre des effets en attente |
| Q261 | `tetratronic-rippler` | When you choose to activate the {Spend} on a friendly Unit or Legend, the equipped Tetratronic Rippler's … — **No.** | relève du moteur | l’ordre des effets en attente |
| Q262 | `tetratronic-rippler` | When paying the cost to play a card or activate an effect, you spend a friendly face-up Legend, triggering … — **No.** | relève du moteur | l’ordre des effets en attente |
| Q263 | `the-heist` | When resolving this effect, you trash at least one Gear; can you choose not to add a Gear to your hand? — **No.** | confirme | `0.ability.effects.1.modality` = `∅ modality` |
| Q264 | `the-heist` | When you resolve this effect, you trash a Gear with a cost equal to the value of a friendly Gig. When you … — **No.** | confirme | `0.ability.effects.2.modality` = `may` |
| Q265 | `the-relic-experimental-biochip` | When you resolve the {Defeated} effect to bottom-deck the equipped Unit or Legend, will the Gear that … — **No.** | confirme | `0.ability.effects.1.target.designates` = `equipped_card` |
| Q266 | `three-mouths-one-desire` | While you are searching the top 3 cards of your deck with this Program's effect, do those cards still … — **Yes.** | relève du moteur | les cartes cherchées restent dans le deck (ADR 0536) |
| Q267 | `three-mouths-one-desire` | When resolving this Program's effect, if you have a min Gig, do you have to add 1 card from those searched … — **Yes.** | confirme | `0.ability.effects.1.modality` = `∅ modality` |
| Q268 | `towerfall` | If you have the same Street Cred value as your Rival, can you choose both options for the Program's effect? — **No.** | confirme | `0.ability.effects.1.condition.comparison` = `lt` |
| Q269 | `towerfall` | When you have to choose both effects of this Program instead of one, you must resolve the "Give all rival … — **Yes.** | confirme | `0.ability.effects.1.options.0.effects.0.verb` = `give` |
| Q270 | `trauma-team-operatives` | When you play this Unit, the effect only reduces the €$ required to play the card; it does not change its … — **Yes.** | confirme | `0.ability.costChanges.0.costChange` = `{"value":-1}` |
| Q271 | `trust-no-one` | Does the Gig you chose to decrease when resolving this effect have to be the min Gig required to draw 1? — **No.** | confirme | `0.ability.effects.1.condition.object.quantifier` = `a` |
| Q272 | `trust-no-one` | Can you play this Program if there are no Gigs to decrease? — **Yes.** | relève du moteur | jouer un Program sans cible |
| Q273 | `tyger-s-whisper` | If you do not Call a Legend for free when resolving the {Play} effect. If you use the Call a Legend game … — **No.** | relève du moteur | un Call gratuit vaut pour la résolution |
| Q274 | `tyger-s-whisper` | If you play this Unit on your rival's turn, will you be able to Call a Legend for free when resolving the … — **Yes.** | relève du moteur | un Call au tour adverse |
| Q275 | `tyger-s-whisper` | If you already Called a Legend once this turn, can you Call a Legend for free when resolving the {Play} … — **No.** | relève du moteur | un Call par tour |
| Q276 | `unlikely-bond` | When resolving this Program's effect, if there are no spent rival Units, do you have to bottom-deck a … — **Yes.** | confirme | `0.ability.effects.0.modality` = `∅ modality` |
| Q277 | `valentino-guerrera` | If your Valentino Guerra attacks a rival Unit with {Blocker} that is in the ready position, can the … — **No.** | relève du moteur | {Blocker} d’une Unit attaquée |
| Q278 | `valentino-street-racer` | If you play this Unit on your rival's turn and give another friendly Unit with cost 5 or less … — **No.** | relève du moteur | on n’attaque pas au tour adverse |
| Q279 | `v-corporate-exile` | Can you play this Legend to the Field area by paying its cost instead of paying the cost to activate the … — **Yes.** | relève du moteur | jouer une Legend par son coût (ADR 0560) |
| Q280 | `viktor-vektor-drop-your-illusions` | If you play a CYBERWARE Gear on your rival's turn, will you still get the -3 €$ effect? — **Yes.** | relève du moteur | un coût modifié au tour adverse |
| Q281 | `viktor-vektor-drop-your-illusions` | When playing your first CYBERWARE Gear this turn can you choose not to have the -3 €$ reduction? — **No.** | confirme | `0.ability.effects.0.modality` = `∅ modality` |
| Q282 | `viktor-vektor-drop-your-illusions` | When you play your first CYBERWARE Gear each turn for -3 €$, does it also reduce the cost value of the … — **No.** | confirme | `0.ability.effects.0.costChange` = `{"value":-3}` |
| Q283 | `viktor-vektor-sit-down-and-relax` | When you search the top 5 cards of your deck with the {Call} effect, can you choose not to reveal any … — **Yes.** | corrigé ici | `0.ability.effects.1.modality` = `may` ; `0.ability.effects.2.link` = `if_you_do` ; `0.ability.effects.3.order` = `random` |
| Q284 | `viktor-vektor-you-might-feel-a-little-pinch` | When you resolve the {Play} effect, can you choose not to play a CYBERWARE Gear costing 2 or less from … — **No.** | confirme | `0.ability.effects.0.modality` = `∅ modality` |
| Q285 | `v-roamer-of-the-badlands` | If your V with 10 or more power steals 2 Gigs through an attack, will the first effect of V trigger for … — **Yes.** | relève du moteur | un déclencheur joue une fois par Gig volé |
| Q286 | `v-streetkid` | After you Trash 3 with the {Call} effect will you be forced to add 1 BRAINDANCE Program from the trash to … — **Yes.** | confirme | `0.ability.effects.1.modality` = `∅ modality` |
| Q287 | `v-streetkid` | If you have only 2 cards left in your deck when you resolve the {Call} effect, will you be forced to trash … — **Yes.** | relève du moteur | l'action Trash sur un deck court (ADR 0536) |
| Q288 | `v-streetkid` | Can you add 1 for each BRAINDANCE Program that is trashed with the {Call} effect? — **No.** | confirme | `0.ability.effects.1.target.count` = `1` |
| Q289 | `wakako-okada-peace-and-harmony` | When you are resolving the {Call} effect of Wakako Okada, can you choose "Give a rival Unit -2 power this … — **Yes.** | relève du moteur | choisir une option sans cible |
| Q290 | `wakako-okada-peace-and-harmony` | When you resolve the {Spend} effect on Wakako Okada, can you choose a min Gig? — **Yes.** | relève du moteur | choisir un min Gig |
| Q291 | `we-gotta-live-together` | If you spend 3 €$ to play this Program, will the cost value change from 5 to 3? — **No.** | confirme | `0.ability.costChanges.0.amount` = `{"value":3}` |
| Q292 | `we-gotta-live-together` | Can you choose to spend 5 €$ instead of 3 €$ if your Rival controls at least 2 more gigs than you? — **No.** | confirme | `0.ability.costChanges.0.modality` = `∅ modality` |
| Q293 | `westbrook-netrunner` | If your Rival plays a Legend to the Field area after you played a Westbrook Netrunner, can the Rival … — **No.** | confirme | `0.ability.effects.0.actor.allegiance` = `rival` |
| Q294 | `westbrook-netrunner` | You played a Westbrook Netrunner, resolved its {Play} effect, and ended your turn. During your rival's … — **No.** | confirme | `0.ability.effects.0.duration` = `until_your_next_turn` |
| Q295 | `wild-in-the-streets` | Can you pay the cost to play this Program even if no Units are spent in the Field areas? — **Yes.** | relève du moteur | jouer un Program sans cible |
| Q296 | `wild-in-the-streets` | Can you choose a friendly Unit with the Wild in the Streets effect? — **Yes.** | confirme | `0.ability.effects.0.target.allegiance` = `∅ allegiance` |
| Q297 | `wild-in-the-streets` | If you play this Program and there is only a spent friendly Unit in the Field area. Will you then be … — **Yes.** | confirme | `0.ability.effects.0.modality` = `∅ modality` |
| Q298 | `wraith-marauders` | When you steal a Gig with a Wraith Marauders, does the effect force you to ready a friendly Unit with … — **Yes.** | confirme | `0.ability.effects.0.modality` = `∅ modality` |
| Q299 | `yorinobu-arasaka-embracing-destruction` | You've already attacked with a friendly ARASAKA Unit this turn and then called a friendly Yorinobu Arasaka … — **No.** | corrigé ici | `0.ability.triggers.0.timing` = `first_time_each_turn` |
| Q300 | `yorinobu-arasaka-embracing-destruction` | If you've already attacked with a friendly ARASAKA Unit this turn, will Yorinobu Arasaka's effect trigger … — **No.** | confirme | `0.ability.triggers.0.timing` = `first_time_each_turn` |
| Q301 | `yorinobu-arasaka-steel-dragon` | If the Unit Yorinobu is playing has {Adrenaline}, can it attack the rival Gig area this turn? — **Yes.** | relève du moteur | {Adrenaline} et la permission d’attaquer |
| Q302 | `yorinobu-arasaka-steel-dragon` | When Yorinobu Arasaka is defeated, if it's the first time an ARASAKA Unit is defeated this turn, will … — **Yes.** | relève du moteur | un déclencheur qui joue en quittant le jeu |
| Q303 | `yorinobu-arasaka-steel-dragon` | If an ARASAKA Unit was defeated this turn and you then play a Yorinobu Arasaka, will Yorinobu Arasaka's … — **No.** | corrigé ici | `1.ability.triggers.0.timing` = `first_time_each_turn` |
| Q304 | `yorinobu-arasaka-steel-dragon` | Does the {Play} effect of Yorinobu Arasaka, "It can attack rival Units this turn," allow the Unit to … — **No. You still need a spent rival Unit as a valid attack …** | relève du moteur | une cible d’attaque doit être dépensée (9.3) |
| Q305 | `zetatech-berserk` | When you play this Gear, the effect only reduces the €$ required to play the card; it does not change its … — **Yes.** | confirme | `0.ability.costChanges.0.costChange` = `{"value":-1}` |
| Q306 | `zetatech-berserk` | If a Unit or Legend is equipped with a Gear, does that Unit or Legend gain the Gear's tags? — **No.** | relève du moteur | un Gear ne lègue pas ses tags (4.11) |
| Q307 | `zetatech-faceplate` | When a friendly Unit equipped with a Zetatech Faceplate is spent when declaring an attack, can you resolve … — **Yes.** | relève du moteur | l’ordre des effets en attente |
| Q308 | `zetatech-faceplate` | When you spend a friendly Unit with the {Attack} keyword to declare an attack while equipped with Zetatech … — **Yes.** | relève du moteur | l’ordre des effets en attente |
| Q309 | `zetatech-faceplate` | When you choose to activate the {Spend} on a friendly Unit or Legend, the equipped Zetatech Faceplate's … — **No.** | relève du moteur | l’ordre des effets en attente |
| Q310 | `zetatech-faceplate` | When paying the cost to play a card or activate an effect, you spend a friendly face-up Legend, triggering … — **No.** | relève du moteur | l’ordre des effets en attente |
