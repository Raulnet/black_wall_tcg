# Le plan d'un deck — la doctrine commune

**Ce fichier porte ce qu'un plan de deck tient pour TOUT jeu**, sans un numéro de règle. L'état
courant du plan Riftbound — combien de decks en portent un, les motifs qui écartent une chaîne, ce
qui reste à écrire — vit dans son plugin,
[`src/Plugin/Riftbound/.agent/plan-de-deck.md`](../src/Plugin/Riftbound/.agent/plan-de-deck.md),
qui n'est pas `@`-importé et se consulte **par ancre, jamais entier**
([ADR 0076](../docs/adr/0076-la-doctrine-du-moteur-riftbound-vit-dans-son-plugin.md)).

## Le cycle du plan

**Un plan est DÉRIVÉ de l'étude du deck, puis CONFRONTÉ** — à la simulation d'abord, aux parties
réelles ensuite — et **tout écart corrige l'ÉTUDE**, jamais les résultats
([ADR 0037](../docs/adr/0037-le-cycle-du-plan.md),
[Riftbound](../src/Plugin/Riftbound/.agent/plan-de-deck.md#le-cycle-du-plan)). Quatre garde-fous :

- **un plan dérivé est une hypothèse, pas un verdict** — il cite les mesures qui le fondent ;
- **aucun seuil choisi** — chaque valeur se trace à une mesure, jamais à un poids au goût ;
- **la provenance compte** — le journal dit quel plan ET quelle version a réellement joué ;
- **un plan nommé se résout ou refuse**, jamais de repli silencieux.

**Ce qu'un deck joue est MESURÉ, jamais choisi**
([ADR 0038](../docs/adr/0038-le-critere-qui-nomme-la-chaine.md)), et un deck sans plan dérivé le
dit — c'est un aveu nommé, pas un plan par défaut. **Le plan dit ce qu'on cherche, le profil d'IA
dit jusqu'où creuser** : deux profils lisant le même plan doivent pouvoir décider différemment sur
la même main.
