# ADR 0040 — Le grain d'un refus est l'ACTION, jamais la carte

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 5 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-08-16
**Statut** : acceptée
**Décideur** : Raulnet
**Task** : `docs/tasks/task-04-effets-et-triggers.md`

## Contexte

« Jamais silencieusement faux » faisait refuser la CARTE ENTIÈRE dès qu'une de ses capacités promettait un texte inexécutable — et Raulnet a trouvé `Traveling Merchant` injouable en partie 95 alors que le JOUER ne ment sur rien.

## Décision

Le refus se pose sur **la plus petite action qui mentirait**, jamais sur la carte.

## Conséquences

- La classification est CALCULÉE et jamais devinée : `UnemittedEvent` est la table fermée des événements écoutés et non émis, chacun avec son producteur et sa règle.
- Trois cas, et l'issue diffère : vacuité (la capacité est inerte, la carte redevient jouable), auto-produit (la carte est jouable et son Move refusé), hétéro-produit (la carte reste refusée).
- Le compte des déclencheurs neutralisés n'a pas à descendre, il a à être RELU : c'est la seule ligne du dossier dont un chiffre qui REMONTE soit une bonne nouvelle.

## Corps

### Le grain d'un refus est l'ACTION, jamais la carte — décision Raulnet du 2026-08-16

**La doctrine ne change pas, son grain change.** « Jamais silencieusement faux » reste le principe :
une carte ne doit pas être jouable en promettant un texte qui ne s'exécutera jamais, sans erreur et
sans trace. Ce qui était faux est d'en avoir tiré « donc la carte entière est refusée ». Le refus se
pose désormais sur **la plus petite action qui mentirait**.

Elle est née d'une partie : Raulnet a trouvé `Traveling Merchant` (ogn-185-298) injouable en partie
95. Or **jouer** cette unité ne ment sur rien — elle entre sur le Board (359.2.c), ce que ce moteur
fait depuis la task-03. Ce qui mentirait est de la laisser **bouger**, parce que le Move produirait
le fait de la 453 dont personne ne crie l'événement.

La classification est calculée, jamais devinée : `UnemittedEvent` est la table fermée des 31
événements que le corpus écoute et que `GameEvent` n'émet pas, chacun avec son producteur
(`EventProducer`) et sa règle. `UnemittedEventTest` la tient fermée **sur les artefacts** — pas
d'événement sans verdict, pas de verdict sans carte qui l'écoute.

| Cas | Ce que la table constate | Issue | Corpus |
|---|---|---|---|
| **1 — vacuité** | aucune action ni handler ne produit le fait (`stun` 423.2.a, `card_seen_while_looking`… toutes des Limited Actions sans handler) | la capacité est inerte, la carte redevient **jouable** | **5** capacités |
| ~~**2 — auto-produit**~~ | seul le Standard Move de l'unité **elle-même** produirait le fait, et le sujet du déclenchement est `self` | la carte était jouable et **son Move refusé** | **0 depuis le 2026-08-25** |
| | *(la neuvième du cas 1 est arrivée le 2026-08-25 : `Nocturne, Horrifying` (ogn-194-298) entre avec Ganking, et son `card_seen_while_looking` n'a aucun émetteur — `#ganking-remesure`)* | | |
| **3 — hétéro-produit** | le fait se produit et personne ne peut décliner ce qui le produit (Conquer 469.1, désignations 464.2.c, pioche 413.2.a…) | la carte **reste refusée** | 103 cartes |
**Ce compte n'a pas à descendre, il a à être RELU.** `riftbound:effects:coverage` compte désormais
les déclencheurs neutralisés dans une section à eux, et un `no_producer` est **daté du moteur qui le
porte** : le jour où un émetteur ou un handler naît, ces cartes redeviennent refusées et la liste
jouable raccourcit. C'est la seule ligne de ce document dont un chiffre qui **remonte** soit une
bonne nouvelle. La task-40 l'a fait le 2026-08-26 pour les deux désignations de Combat, et ce
compte-là n'a **pas** bougé (6) : leurs 65 écoutantes étaient refusées et le restent
(`#designations-sans-auditeur`).

> Remesure : [.agent/mesures.md#7b-remesure](../.agent/mesures.md#7b-remesure) — et les cinq
> remesures d'émetteur qui la suivent, jusqu'à `#cout-de-base-remesure` (déménagées le 2026-09-02).

### Les déclenchements ont été bloqués par la grammaire, pas par le moteur (task-04 tranche 2)

## Origine

`.agent/moteur.md` (lignes 1414–1436, lignes 1493–1504), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
