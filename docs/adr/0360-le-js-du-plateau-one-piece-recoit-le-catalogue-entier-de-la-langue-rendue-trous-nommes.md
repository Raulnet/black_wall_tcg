# ADR 0360 — Le JS du plateau One Piece reçoit le catalogue entier de la langue rendue, trous nommés

**Date** : 2026-11-24
**Statut** : acceptée
**Décideur** : l'agent de la task, dans le cadre de l'ADR 0370 — à confirmer par Raulnet
**Task** : `docs/tasks/one-piece/E6-plateau/4.2.1-le-plateau-en-deux-langues.md`

## Contexte

L'ADR 0370 met les textes du plateau One Piece dans un pool propre au jeu (`onepiece_board`), traduit par Symfony. Le
plateau est dessiné en grande partie par des modules JS statiques (pas de chaîne d'assets), qui n'ont pas accès au
traducteur. Il fallait dire sous quelle forme le JS reçoit ses textes, et comment il remplit un texte à trou
(« Turn 3 », « Opponent's hand · 5 ») sans composer de phrase.

## Décision

- Le gabarit de partie sert au JS le **catalogue entier** du domaine `onepiece_board` dans la langue de la requête,
  en un attribut `data-texts` (JSON, clef → texte), à côté de `data-cards`.
- Chaque trou y reste **nommé** (`{n}`, `{turn}`) : le gabarit traduit chaque clef en passant chaque trou à son propre
  nom. Le JS (`board-text.js`) remplit les trous ; `text()` rend du texte, `html()` échappe le texte puis pose le
  balisage donné dans ses trous (un `<b>`, un `<span class="op-num">`).
- Une clef porte une **phrase entière** : quand deux sujets donneraient deux phrases (« You won » / « L'adversaire a
  gagné »), il y a deux clefs, jamais un sujet collé à un verbe. Une clef absente du catalogue lève, la clef pour
  message.
- La liste des clefs servies et celle des trous sont écrites dans le gabarit ; un test les tient égales aux fichiers
  de traduction, et les deux fichiers égaux entre eux.

## Conséquences

- Une task d'action qui ajoute un texte au plateau l'ajoute aux deux fichiers et à la liste du gabarit ; le test le
  rappelle si elle en oublie un.
- Le catalogue entier est servi, même les clefs que seul le gabarit lit : une centaine de chaînes, sans tri à tenir.
- Un trou ICU reste du texte brut : ni pluriel ni format de nombre côté JS. Un pluriel demanderait une clef par
  forme, ou une autre décision.

## Corps

Le gabarit sert au JS du plateau One Piece le catalogue entier de la langue rendue, chaque trou laissé nommé ; le JS
remplit les trous et ne compose aucune phrase.

## Origine

Implémentation de la fiche E6/4.2.1, le 2026-11-24.
