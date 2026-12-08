# ADR 0661 — Cyberpunk et One Piece reçoivent une IA ; Cyberpunk commence par son moteur et le démarrage d'une partie

**Date** : 2026-12-08
**Statut** : acceptée
**Décideur** : Raulnet (« *Ok il va donc falloir prévoir une IA aussi pour cyberpunk et OnePiece* », puis : « *oui, consigne l'ADR et rédige la feuille de route Cyberpunk, en premier il faut le moteur et démarer une partie* ») — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/ROADMAP.md` (la feuille de route du chantier, écrite le même jour)

## Contexte

La phase 3 (`docs/tasks/phase-3/`) ne construit une IA que pour Riftbound, seul jeu dont un siège CPU décide par la
chaîne à quatre étages ([ADR 0163](0163-la-decision-du-cpu-est-une-chaine-a-quatre-etages-pas-un-arbre.md)). One Piece
a un moteur et un plateau, et sa feuille de route décrit une étape E7 « IA » non ouverte. Cyberpunk a son règlement,
son corpus, son compilateur, la construction et l'analyse de ses decks (E0 → E7), ni moteur, ni plateau jouable, et
aucune feuille de route : ses étapes se sont ouvertes une à une, sur demande.

## Décision

Cyberpunk TCG et One Piece Card Game auront chacun une IA. Pour Cyberpunk, le chantier reçoit une feuille de route
qui y mène, et **le moteur vient en premier, en commençant par le démarrage d'une partie**.

## Conséquences

- **One Piece** : l'IA est l'étape E7 de `docs/tasks/one-piece/ROADMAP.md`, déjà décrite. Cet ADR ne l'ouvre pas et
  ne change ni son objectif, ni son critère de sortie, ni sa dépendance à la fermeture de la phase 3.
- **Cyberpunk, la feuille de route** : `docs/tasks/cyberpunk/ROADMAP.md` existe et décrit trois étapes après les huit
  livrées — **E8 Moteur**, **E9 Plateau**, **E10 IA** —, dans cet ordre.
- **Cyberpunk, l'ordre dans le moteur** : le premier état livrable de E8 est une partie **démarrée** — la mise en
  place du règlement jouée sur deux listes de decks importées, jusqu'aux mains de départ. Le tour, le combat et les
  effets viennent après.
- **Rien n'est cadré en tasks** : E8 se cadre avec Raulnet au moment de la démarrer, comme toute étape
  (`.claude/DECOUPAGE.md`) ; les ⚖️ que la feuille de route nomme (`CP-1` → `CP-5`) portent une recommandation de
  Fable et ne sont pas tranchés.
- **Aucun outil n'est partagé** ([ADR 0064](0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)) : le moteur de
  Cyberpunk s'écrit dans son plugin et ne reprend aucune classe de celui de Riftbound ni de celui de One Piece.
- **Ce que cet ADR ne tranche pas** : le moment où la chaîne de décision, qui vit aujourd'hui dans le plugin
  Riftbound, devient un contrat du Core qu'un second jeu peut servir.

## Corps

Voir `docs/tasks/cyberpunk/ROADMAP.md` (sections « Les étapes à venir », « ⚖️ du chantier »).

## Origine

Décision dite en conversation le 2026-12-08, sans texte antérieur à recopier.
