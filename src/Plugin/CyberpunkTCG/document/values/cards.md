# Les cartes qui modulent une règle, et les values qu'elles font bouger

> **Généré** par `make cyberpunk-values-cards`, jamais édité à la main ; `make cyberpunk-values-cards-check` rougit quand il n'est
> plus celui du corpus. Ce que chaque table veut dire est dans [le dossier des values](README.md#conversions). Le détail de chaque
> carte est dans [l'artefact](../../../../../resources/card-conversions/cyberpunk_tcg.json).

| Cartes | Rattachées à un défaut | Non rangées | Sans capacité | Instructions sans ligne | Passages non lus |
|---|---|---|---|---|---|
| 156 | 147 | 3 | 6 | 26 | 2 |

<a id="defauts"></a>
## Les défauts

### `sell_for_turn` — 1

Vendre : une fois par tour, une carte de la main qui porte un Sell Tag devient un Eddie, prêt tout de suite.

- *vend une carte en plus de la vente du tour* (1) : `bootleg-black-sapphire-show`

### `legend_pays` — 4

Une Legend paie 1 €$ par tour depuis sa zone.

- *redresse une Legend* (4) : `maxtac-squadron`, `panam-palmer-nomad-cavalry`, `pepe-najarro-working-doubles`, `sandevistan`

### `face_up_legend_without_sell_tag` — 2

Une Legend face visible sans Sell Tag ne paie plus.

- *imprimée sans Sell Tag* (2) : `david-martinez-built-different`, `rebecca-having-a-moment`

### `legend_spent_for_its_effect` — 4

Une Legend épuisée pour son effet n'a pas payé : on l'épuise pour l'un ou pour l'autre.

- *redresse une Legend, qui ressert* (4) : `maxtac-squadron`, `panam-palmer-nomad-cavalry`, `pepe-najarro-working-doubles`, `sandevistan`

### `eddie_pays` — 5

Un Eddie paie 1 €$ par tour.

- *redresse des Eddies* (5) : `delamain-cab`, `dying-night-v-s-pistol`, `evelyn-parker-beautiful-enigma`, `misty-olszewski-mender-of-broken-spirits`, `rogue-amendiares-queen-of-the-afterlife`

### `first_player_legends` — 0

Le premier joueur commence avec 2 Legends épuisées, qui ne se redressent pas à son premier tour.

**Aucune carte.**

### `play_cost` — 9

Jouer une carte coûte son coût en €$.

- *change le prix d'une carte* (7) : `alt-cunningham-soulkiller-architect`, `carnage-at-the-colosseum`, `maxtac-heavy`, `octant`, `trauma-team-operatives`, `viktor-vektor-drop-your-illusions`, `zetatech-berserk`
- *remplace son prix* (2) : `nocturne-op55-n1`, `we-gotta-live-together`

### `cost_reduction_floor` — 8

Une réduction ne descend pas sous 1 €$ ; « for free » ne paie rien.

- *fait jouer gratuitement* (8) : `judy-a-lvarez-nothing-to-doubt`, `lizzy-wizzy-delicate-weapon`, `river-ward-detective-on-the-hunt`, `the-heist`, `the-relic-experimental-biochip`, `viktor-vektor-you-might-feel-a-little-pinch`, `we-gotta-live-together`, `yorinobu-arasaka-steel-dragon`

### `play_from_hand` — 8

On joue depuis sa main.

- *fait jouer depuis le trash* (7) : `alt-cunningham-soulkiller-architect`, `lizzy-wizzy-delicate-weapon`, `the-heist`, `the-relic-experimental-biochip`, `viktor-vektor-you-might-feel-a-little-pinch`, `we-gotta-live-together`, `yorinobu-arasaka-steel-dragon`
- *fait jouer depuis le deck* (1) : `judy-a-lvarez-nothing-to-doubt`

### `program_to_trash` — 2

Un Program joué part au trash.

- *met sous le deck le Program joué* (2) : `alt-cunningham-soulkiller-architect`, `lizzy-wizzy-delicate-weapon`

### `activation_cost` — 1

Activer un effet coûte son coût d'activation.

- *change le coût d'un effet* (1) : `johnny-silverhand-rocking-renegade`

### `call_a_legend` — 5

Appeler une Legend coûte 1 €$, une fois par tour, y compris pendant le tour adverse.

- *fait appeler une Legend gratuitement* (5) : `arasaka-emergency-radioport`, `chrome-reverie`, `panam-palmer-strength-through-family`, `t-bug-amateur-philosopher`, `tyger-s-whisper`

### `legend_to_field` — 10

Une Legend part au field en payant son coût : elle devient une Unit et cesse de payer 1 €$. Quitter ensuite le field l'enlève de la partie, sauf vers la zone des Legends.

- *part au field par {Go Solo}, prête et capable d'attaquer* (8) : `adam-smasher-ender-of-legends`, `goro-takemura-hands-unclean`, `jackie-welles-mama-s-favorite`, `rogue-amendiares-preem-solo`, `royce-psycho-on-the-edge`, `sasha-yakovleva-won-t-let-you-down`, `v-corporate-exile`, `v-streetkid`
- *change le prix de {Go Solo}* (2) : `nocturne-op55-n1`, `riot-shield`

### `opening_hand` — 0

Main de départ de 6 cartes, un mulligan au plus.

**Aucune carte.**

### `draw_for_turn` — 53

Piocher 1 carte au début de son tour.

- *fait piocher en plus* (39) : `afterparty-at-lizzie-s`, `alt-cunningham-mother-of-daemons`, `bootleg-black-sapphire-show`, `delamain-rideshare-ai`, `dexter-deshawn-off-the-grid`, `dexter-deshawn-one-last-chance`, `dum-dum-maelstrom-triggerman`, `evelyn-parker-scheming-siren`, `field-operator`, `floor-it`, `fool-on-the-hill`, `goro-takemura-vengeful-bodyguard`, `hanako-arasaka-daughter-of-the-emperor`, `heywood-ripperdoc`, `industrial-assembly`, `jackie-welles-pour-one-out-for-me`, `jackie-welles-ride-or-die-choom`, `kerry-eurodyne-axe-attitude-audience`, `kerry-eurodyne-the-last-rockerboy`, `lucyna-kushinada-fresh-beginnings`, `memory-relapse`, `muamar-reyes-el-capita-n`, `netwatch-netdriver`, `nocturne-op55-n1`, `padre-man-of-the-cross`, `panam-palmer-strength-through-family`, `peace-offering`, `rita-wheeler-no-stupid-questions`, `rogue-amendiares-preem-solo`, `satori-sword-of-saburo`, `shattered-memories`, `swordwise-huscle`, `take-control`, `trust-no-one`, `v-roamer-of-the-badlands`, `wakako-okada-peace-and-harmony`, `yorinobu-arasaka-embracing-destruction`, `yorinobu-arasaka-steel-dragon`, `zetatech-faceplate`
- *ajoute une carte à la main sans piocher* (15) : `all-is-lost`, `fool-on-the-hill`, `hacked-corpo`, `hanako-arasaka-in-a-gilded-cage`, `judy-a-lvarez-braindance-maestro`, `judy-a-lvarez-nothing-to-doubt`, `meredith-stout-stone-cold-corpo`, `misty-olszewski-mender-of-broken-spirits`, `sasha-yakovleva-won-t-let-you-down`, `screw-lovelorn-fool`, `sketchy-ripper`, `the-heist`, `three-mouths-one-desire`, `v-streetkid`, `viktor-vektor-sit-down-and-relax`

### `no_hand_limit` — 16

Rien ne fait défausser : la main n'a pas de limite.

- *fait défausser son propre joueur* (9) : `alt-cunningham-mother-of-daemons`, `evelyn-parker-scheming-siren`, `goro-takemura-vengeful-bodyguard`, `maman-brigitte-spirit-of-death`, `overwatch-panam-s-gift`, `panam-palmer-strength-through-family`, `placide-voodoo-sentinel`, `rita-wheeler-no-stupid-questions`, `yorinobu-arasaka-embracing-destruction`
- *fait défausser l'adversaire* (6) : `augmented-negotiators`, `caliber-totentanz-s-top-dog`, `maelstrom-goons`, `rogue-amendiares-preem-solo`, `sasha-yakovleva-won-t-let-you-down`, `wired-reaver`
- *fait défausser les deux joueurs* (1) : `shattered-memories`

### `empty_deck_loses` — 53

Devoir piocher dans un deck vide fait perdre.

- *vide le deck plus vite, en piochant* (39) : `afterparty-at-lizzie-s`, `alt-cunningham-mother-of-daemons`, `bootleg-black-sapphire-show`, `delamain-rideshare-ai`, `dexter-deshawn-off-the-grid`, `dexter-deshawn-one-last-chance`, `dum-dum-maelstrom-triggerman`, `evelyn-parker-scheming-siren`, `field-operator`, `floor-it`, `fool-on-the-hill`, `goro-takemura-vengeful-bodyguard`, `hanako-arasaka-daughter-of-the-emperor`, `heywood-ripperdoc`, `industrial-assembly`, `jackie-welles-pour-one-out-for-me`, `jackie-welles-ride-or-die-choom`, `kerry-eurodyne-axe-attitude-audience`, `kerry-eurodyne-the-last-rockerboy`, `lucyna-kushinada-fresh-beginnings`, `memory-relapse`, `muamar-reyes-el-capita-n`, `netwatch-netdriver`, `nocturne-op55-n1`, `padre-man-of-the-cross`, `panam-palmer-strength-through-family`, `peace-offering`, `rita-wheeler-no-stupid-questions`, `rogue-amendiares-preem-solo`, `satori-sword-of-saburo`, `shattered-memories`, `swordwise-huscle`, `take-control`, `trust-no-one`, `v-roamer-of-the-badlands`, `wakako-okada-peace-and-harmony`, `yorinobu-arasaka-embracing-destruction`, `yorinobu-arasaka-steel-dragon`, `zetatech-faceplate`
- *vide le deck plus vite, par le trash* (9) : `all-is-lost`, `fool-on-the-hill`, `hacked-corpo`, `judy-a-lvarez-braindance-maestro`, `misty-olszewski-mender-of-broken-spirits`, `river-ward-detective-on-the-hunt`, `tetratronic-rippler`, `the-heist`, `v-streetkid`
- *vide le deck plus vite, en vendant* (1) : `bootleg-black-sapphire-show`
- *vide le deck plus vite, en ajoutant à la main* (8) : `fool-on-the-hill`, `hanako-arasaka-in-a-gilded-cage`, `judy-a-lvarez-nothing-to-doubt`, `misty-olszewski-mender-of-broken-spirits`, `sasha-yakovleva-won-t-let-you-down`, `sketchy-ripper`, `three-mouths-one-desire`, `viktor-vektor-sit-down-and-relax`
- *vide le deck plus vite, en jouant* (1) : `judy-a-lvarez-nothing-to-doubt`

### `unit_power` — 22

La Power d'une Unit est l'imprimée, plus celle de ses Gears, plus les effets en cours.

- *ajoute de la Power* (17) : `cyberpsychosis`, `dexter-deshawn-off-the-grid`, `dum-dum-maelstrom-triggerman`, `el-sombrero-n-la-venganza-lenta`, `goro-takemura-losing-his-way`, `goro-takemura-vengeful-bodyguard`, `gunpoint-diplomacy`, `jackie-welles-ride-or-die-choom`, `japantown-jonin`, `johnny-silverhand-rocking-renegade`, `judy-a-lvarez-braindance-maestro`, `meredith-stout-stone-cold-corpo`, `royce-psycho-on-the-edge`, `saburo-arasaka-stubborn-patriarch`, `sasha-yakovleva-won-t-let-you-down`, `saul-bright-stormrider`, `synapse-burnout`
- *retire de la Power* (5) : `floor-it`, `pyramid-song`, `rogue-amendiares-queen-of-the-afterlife`, `towerfall`, `wakako-okada-peace-and-harmony`

### `lag` — 16

Une Unit n'attaque pas le tour où elle entre (Lag).

- *{Go Solo}* (8) : `adam-smasher-ender-of-legends`, `goro-takemura-hands-unclean`, `jackie-welles-mama-s-favorite`, `rogue-amendiares-preem-solo`, `royce-psycho-on-the-edge`, `sasha-yakovleva-won-t-let-you-down`, `v-corporate-exile`, `v-streetkid`
- *donne {Adrenaline}* (2) : `adrenaline-converter`, `valentino-street-racer`
- *permet d'attaquer le tour où elle est jouée* (3) : `johnny-silverhand-rocking-renegade`, `nadia-fighting-through-grief`, `sandayu-oda-hanako-s-guardian`
- *{Adrenaline}* (2) : `modded-kusanagi`, `riding-nomad`
- *permet d'attaquer à l'Unit qu'elle vient de faire jouer* (1) : `yorinobu-arasaka-steel-dragon`

### `attack_spends` — 8

Attaquer épuise l'Unit ; elle se redresse au début de son tour.

- *redresse une Unit* (6) : `johnny-silverhand-never-stop-fighting`, `modded-muramasa`, `panam-palmer-nomad-cavalry`, `sandevistan`, `saul-bright-stormrider`, `wraith-marauders`
- *empêche une Unit de se redresser* (2) : `memory-relapse`, `pacifica-netrunner`

### `attack_targets` — 9

On attaque une Unit épuisée ou la zone de Gigs.

- *épuise une Unit adverse, qui devient une cible* (6) : `corporate-surveillance`, `don-t-fear-the-reaper`, `memory-relapse`, `offduty-malfini`, `padre-man-of-the-cross`, `sandayu-oda-hanako-s-guardian`
- *permet d'attaquer une Unit prête* (2) : `gunpoint-diplomacy`, `valentino-guerrera`
- *n'attaque que des Units* (1) : `ruthless-lowlife`

### `attack_is_optional` — 8

Attaquer est un choix.

- *interdit d'attaquer* (6) : `chrome-reverie`, `corpo-security`, `jacked-in-voodoo-boy`, `maxtac-suppression-team`, `misty-olszewski-mender-of-broken-spirits`, `nocturne-op55-n1`
- *oblige à attaquer* (2) : `evelyn-parker-beautiful-enigma`, `mox-inciters`

### `attack_keeps_its_target` — 13

L'attaque touche la cible choisie.

- *{Blocker}* (11) : `augmented-negotiators`, `corpo-security`, `goro-takemura-hands-unclean`, `la-llorona-ghost-of-the-past`, `lizzy-wizzy-delicate-weapon`, `mandibular-upgrade`, `meredith-stout-stone-cold-corpo`, `mox-inciters`, `riot-shield`, `rita-wheeler-no-stupid-questions`, `secondhand-bombus`
- *donne {Blocker}* (1) : `goro-takemura-vengeful-bodyguard`
- *ne peut pas être bloquée* (1) : `mt0d12-flathead`

### `fight` — 7

La Power la plus haute gagne le combat ; le perdant est vaincu, les deux en cas d'égalité.

- *remplace la défaite d'une Unit* (2) : `deadman-transmitter`, `jackie-welles-mama-s-favorite`
- *gagne ses combats sans comparer la Power* (1) : `johnny-silverhand-never-stop-fighting`
- *vainc l'Unit qui l'a emporté* (2) : `maelstrom-zealots`, `safety-override`
- *épargne l'Unit qui a perdu* (2) : `muamar-reyes-el-capita-n`, `reboot-optics`

### `unit_stays` — 21

Une Unit reste au field, sans nombre maximum.

- *vainc une Unit hors combat* (14) : `adam-smasher-ender-of-legends`, `adam-smasher-metal-over-meat`, `bonnie-and-clyde`, `caliber-totentanz-s-top-dog`, `carnage-at-the-colosseum`, `cyberpsychosis`, `don-t-fear-the-reaper`, `gilded-mato-n`, `live-with-the-aftermath`, `minotaur`, `over-the-edge`, `overwatch-panam-s-gift`, `royce-don-t-call-me-simon`, `wild-in-the-streets`
- *met une Unit sous le deck* (6) : `les-e-le-mens`, `maman-brigitte-spirit-of-death`, `placide-voodoo-sentinel`, `pyramid-song`, `towerfall`, `unlikely-bond`
- *rend une Unit à la main* (1) : `modded-kusanagi`

### `roll_in_a_gig` — 0

Un Gig entre à chaque début de tour, tant que la zone de fixer en a ; elle en porte 6.

**Aucune carte.**

### `steal` — 6

Voler : une attaque sur la zone de Gigs, jusqu'au bout, prend ⌊Power ÷ 10⌋ + 1 Gigs ; 0 avec une Power de 0.

- *empêche de voler un Gig* (3) : `alt-cunningham-mother-of-daemons`, `chrome-fang`, `westbrook-netrunner`
- *vole un Gig en plus* (2) : `appetite-for-destruction`, `gorilla-arms`
- *fait voler un Gig de moins* (1) : `take-control`

### `gig_changes_player` — 2

Un Gig ne change de joueur que par un vol.

- *échange un Gig contre un autre* (2) : `hanako-arasaka-daughter-of-the-emperor`, `maxtac-av`

### `gig_value` — 16

La valeur d'un Gig est celle du dé lancé ; elle ne compte ni pour la victoire, ni pour payer.

- *change la valeur d'un Gig* (15) : `6th-street-recruits`, `afterparty-at-lizzie-s`, `dexter-deshawn-off-the-grid`, `dexter-deshawn-one-last-chance`, `dying-night-v-s-pistol`, `industrial-assembly`, `jackie-welles-pour-one-out-for-me`, `la-llorona-ghost-of-the-past`, `muamar-reyes-el-capita-n`, `padre-man-of-the-cross`, `peace-offering`, `trust-no-one`, `v-roamer-of-the-badlands`, `wakako-okada-peace-and-harmony`, `zetatech-faceplate`
- *relance le dé d'un Gig* (1) : `kerry-eurodyne-axe-attitude-audience`

### `win` — 0

7 Gigs au début de son tour font gagner ; en overtime, à tout moment.

**Aucune carte.**

<a id="values"></a>
## Les values que le texte d'une carte fait bouger

### `value_resource`

- *baisse celle du joueur, sans condition* (13) : `alt-cunningham-soulkiller-architect`, `dexter-deshawn-off-the-grid`, `dum-dum-maelstrom-triggerman`, `evelyn-parker-beautiful-enigma`, `goro-takemura-vengeful-bodyguard`, `hanako-arasaka-daughter-of-the-emperor`, `johnny-silverhand-rocking-renegade`, `judy-a-lvarez-braindance-maestro`, `muamar-reyes-el-capita-n`, `padre-man-of-the-cross`, `panam-palmer-nomad-cavalry`, `river-ward-detective-on-the-hunt`, `wakako-okada-peace-and-harmony`
- *monte celle du joueur, sous condition* (7) : `delamain-cab`, `dying-night-v-s-pistol`, `maxtac-squadron`, `misty-olszewski-mender-of-broken-spirits`, `panam-palmer-nomad-cavalry`, `pepe-najarro-working-doubles`, `sandevistan`
- *monte celle du joueur, sans condition* (3) : `bootleg-black-sapphire-show`, `evelyn-parker-beautiful-enigma`, `rogue-amendiares-queen-of-the-afterlife`

### `value_card`

- *monte celle des deux joueurs, sous condition* (1) : `shattered-memories`
- *monte celle du joueur, sous condition* (33) : `afterparty-at-lizzie-s`, `bootleg-black-sapphire-show`, `dexter-deshawn-off-the-grid`, `dexter-deshawn-one-last-chance`, `dum-dum-maelstrom-triggerman`, `field-operator`, `fool-on-the-hill`, `goro-takemura-vengeful-bodyguard`, `hanako-arasaka-in-a-gilded-cage`, `heywood-ripperdoc`, `industrial-assembly`, `jackie-welles-pour-one-out-for-me`, `judy-a-lvarez-braindance-maestro`, `judy-a-lvarez-nothing-to-doubt`, `kerry-eurodyne-the-last-rockerboy`, `memory-relapse`, `meredith-stout-stone-cold-corpo`, `misty-olszewski-mender-of-broken-spirits`, `muamar-reyes-el-capita-n`, `nocturne-op55-n1`, `padre-man-of-the-cross`, `panam-palmer-strength-through-family`, `peace-offering`, `rogue-amendiares-preem-solo`, `shattered-memories`, `sketchy-ripper`, `swordwise-huscle`, `take-control`, `trust-no-one`, `v-roamer-of-the-badlands`, `viktor-vektor-sit-down-and-relax`, `wakako-okada-peace-and-harmony`, `zetatech-faceplate`
- *monte celle du joueur, sans condition* (21) : `all-is-lost`, `alt-cunningham-mother-of-daemons`, `delamain-rideshare-ai`, `evelyn-parker-scheming-siren`, `floor-it`, `hacked-corpo`, `hanako-arasaka-daughter-of-the-emperor`, `jackie-welles-ride-or-die-choom`, `kerry-eurodyne-axe-attitude-audience`, `lucyna-kushinada-fresh-beginnings`, `modded-kusanagi`, `netwatch-netdriver`, `rita-wheeler-no-stupid-questions`, `sasha-yakovleva-won-t-let-you-down`, `satori-sword-of-saburo`, `screw-lovelorn-fool`, `the-heist`, `three-mouths-one-desire`, `v-streetkid`, `yorinobu-arasaka-embracing-destruction`, `yorinobu-arasaka-steel-dragon`

### `value_power`

- *baisse celle de l'adversaire, sous condition* (12) : `detonate`, `floor-it`, `gilded-mato-n`, `maman-brigitte-spirit-of-death`, `minotaur`, `pacifica-netrunner`, `placide-voodoo-sentinel`, `pyramid-song`, `rogue-amendiares-queen-of-the-afterlife`, `towerfall`, `unlikely-bond`, `wakako-okada-peace-and-harmony`
- *baisse celle de l'adversaire, sans condition* (12) : `adam-smasher-ender-of-legends`, `bonnie-and-clyde`, `caliber-totentanz-s-top-dog`, `carnage-at-the-colosseum`, `chrome-reverie`, `les-e-le-mens`, `maelstrom-zealots`, `maxtac-suppression-team`, `memory-relapse`, `overwatch-panam-s-gift`, `royce-don-t-call-me-simon`, `safety-override`
- *baisse celle de l'un des deux, que le texte ne dit pas, sous condition* (3) : `cyberpsychosis`, `heywood-ripperdoc`, `nocturne-op55-n1`
- *baisse celle de l'un des deux, que le texte ne dit pas, sans condition* (3) : `don-t-fear-the-reaper`, `over-the-edge`, `wild-in-the-streets`
- *baisse celle des deux joueurs, sans condition* (2) : `adam-smasher-metal-over-meat`, `live-with-the-aftermath`
- *baisse celle du joueur, sous condition* (2) : `dum-dum-maelstrom-triggerman`, `gilded-mato-n`
- *baisse celle du joueur, sans condition* (2) : `modded-kusanagi`, `unlikely-bond`
- *monte celle de l'un des deux, que le texte ne dit pas, sans condition* (1) : `cyberpsychosis`
- *monte celle du joueur, sous condition* (8) : `adrenaline-converter`, `dexter-deshawn-off-the-grid`, `el-sombrero-n-la-venganza-lenta`, `goro-takemura-losing-his-way`, `goro-takemura-vengeful-bodyguard`, `river-ward-detective-on-the-hunt`, `the-heist`, `viktor-vektor-you-might-feel-a-little-pinch`
- *monte celle du joueur, sans condition* (14) : `dum-dum-maelstrom-triggerman`, `gunpoint-diplomacy`, `jackie-welles-ride-or-die-choom`, `japantown-jonin`, `johnny-silverhand-rocking-renegade`, `judy-a-lvarez-braindance-maestro`, `royce-psycho-on-the-edge`, `saburo-arasaka-stubborn-patriarch`, `sasha-yakovleva-won-t-let-you-down`, `saul-bright-stormrider`, `the-relic-experimental-biochip`, `valentino-street-racer`, `we-gotta-live-together`, `yorinobu-arasaka-steel-dragon`

### `value_gig`

- *baisse celle de l'adversaire, sans condition* (2) : `appetite-for-destruction`, `gorilla-arms`
- *monte celle du joueur, sans condition* (2) : `appetite-for-destruction`, `gorilla-arms`

<a id="reste"></a>
## Le reste

**Cartes non rangées** : `detonate`, `kiroshi-optics`, `zhuo-maine-s-answer`.

**Cartes sans capacité** : `animals-wrecker`, `emergency-atlus`, `guts-rebecca-s-carnage`, `mantis-blades`, `psycho-squad`, `rockn-rockerboy`.

**Passages que le compilateur ne lit pas :**

| Carte | Ligne | Texte |
|---|---|---|
| `wired-reaver` | 0 | [BREACH] If you do, a Rival discards 1 |
| `zhuo-maine-s-answer` | 1 | [CHROME 2] When you play "ZHUO: MAINE'S ANSWER" to this Unit or Legend, this Unit may attack ready Units the first time it attacks this turn |

**Instructions qu'aucune ligne de [`marks.json`](../../Resources/Values/marks.json) ne reconnaît :**

| Verbe | Combien | Où |
|---|---|---|
| `bottom_deck` | 4 | `hanako-arasaka-in-a-gilded-cage` (« Bottom-deck the rest »), `sketchy-ripper` (« Bottom-deck the rest »), `three-mouths-one-desire` (« Bottom-deck the rest »), `viktor-vektor-sit-down-and-relax` (« Bottom-deck the rest in a random order ») |
| `choose` | 1 | `misty-olszewski-mender-of-broken-spirits` (« choose a card type ») |
| `equip` | 1 | `viktor-vektor-you-might-feel-a-little-pinch` (« Equip it only to another friendly Unit ») |
| `give` | 1 | `gunpoint-diplomacy` (« Give a friendly Unit these effects ») |
| `ignore` | 1 | `kerry-eurodyne-axe-attitude-audience` (« you may ignore the result ») |
| `look_at` | 3 | `arasaka-emergency-radioport` (« you may look at a friendly face-down Legend »), `kiroshi-optics` (« Look at a friendly face-down Legend »), `t-bug-amateur-philosopher` (« Look at all friendly face-down Legends ») |
| `move` | 1 | `panam-palmer-nomad-cavalry` (« Move a Gear from this Legend to an unequipped friendly Unit ») |
| `reveal` | 7 | `fool-on-the-hill` (« Reveal the top 2 cards of your deck »), `hanako-arasaka-in-a-gilded-cage` (« Reveal any number of cards with cost equal to any friendly Gig values »), `judy-a-lvarez-nothing-to-doubt` (« Reveal the top card of your deck »), `misty-olszewski-mender-of-broken-spirits` (« reveal the top card of your deck »), `sasha-yakovleva-won-t-let-you-down` (« Reveal the top card of your deck »), `sketchy-ripper` (« Reveal a Gear »), `viktor-vektor-sit-down-and-relax` (« Reveal up to 2 Gears with cost 2 or less ») |
| `search` | 6 | `hanako-arasaka-in-a-gilded-cage` (« Search the top 4 cards of your deck »), `river-ward-detective-on-the-hunt` (« search the top 2 cards of your deck »), `sketchy-ripper` (« Search the top 3 cards of your deck »), `tetratronic-rippler` (« search the top card of your deck »), `three-mouths-one-desire` (« Search the top 3 cards of your deck »), `viktor-vektor-sit-down-and-relax` (« Search the top 5 cards of your deck ») |
| `spend` | 1 | `offduty-malfini` (« Spend this Unit ») |
