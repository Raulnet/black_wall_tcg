# La FAQ officielle One Piece Card Game

Les réponses officielles de Bandai aux questions sur les cartes et sur les règles, publiées en PDF sur
<https://en.onepiece-cardgame.com/rules/faq/> : un PDF par Set ou groupe de Sets, un pour les promos
(`qa_promotion-cards`), un pour les règles (`qa_rules`). Chaque PDF est un tableau « Card No. / Card Name / Question /
Answer » — « Category / Question / Answer » pour les règles.

## Ce que le dépôt en garde

**Rien de suivi** ([ADR 0287](../../../../../docs/adr/0287-la-faq-officielle-one-piece-n-est-pas-suivie-seul-son-parsing-est-garde-hors-de-git.md)) :
`onepiece:faq:fetch` écrit un JSON par PDF dans `Resources/Knowledge/Faq/{pdf}.json`, que git ignore, et ne garde aucun
PDF. Un poste ou un worktree neuf n'a donc aucune FAQ tant qu'on ne l'a pas chargée. Rien n'entre en base, et `make db`
ne la charge pas.

Un fichier porte `pdf`, `title` (le titre de la tuile), `source` (l'URL avec son suffixe de révision), `revision` (le
`<time datetime>` de la tuile), `kind` (`cards` ou `rules`), `entries`, dans l'ordre du document, et `emptyRows`, les
lignes que le PDF imprime vides (`{card, name, page}` ou `{category, page}`) :

```json
{"card": "OP06-009", "name": "Shuraiya", "question": "…", "answer": "…", "page": 1}
{"category": "Basic Rules", "question": "…", "answer": "…", "page": 1}
```

Le schéma est `Resources/Schema/Faq.schema.json`, vérifié avant chaque écriture. Question et réponse sont **mot pour
mot** : seules les coupures de ligne du tableau deviennent une espace (aucune après un trait d'union en fin de ligne,
où le tableau coupe), et le `<br>` littéral que certains PDF impriment aussi. La mention « (Please see the official
website for this card's updated text.) » reste dans la réponse. Un numéro que le corpus ne connaît pas est gardé, et
la commande le compte et le liste.

## Mettre à jour

```bash
make onepiece-faq-fetch                          # réseau, ~1 min la première fois
make onepiece-faq-fetch ARGS="--dry-run"         # ce qui serait rechargé, de quelle révision à quelle, rien d'écrit
make onepiece-faq-fetch ARGS="--force"           # tout recharger
make onepiece-faq-fetch ARGS="--pdf=qa_op06"     # un PDF ; --delay=1 entre deux PDF par défaut
```

La commande lit la page, puis ne télécharge que les PDF **dont le JSON manque ou porte une autre révision** : un second
passage ne recharge rien. Chaque PDF passe par un fichier temporaire, supprimé quoi qu'il arrive. Un PDF dont le tableau
ne se lit pas entier n'écrit rien, est nommé avec sa page, et fait sortir la commande en erreur une fois les autres
écrits — il est donc redemandé à chaque passage tant qu'il est refusé. Les lignes que les PDF impriment vides sont
annoncées à chaque passage.

## Chercher

```bash
make onepiece-faq ARGS="--card=OP06-009"                 # toutes les entrées d'un numéro, tous PDF confondus
make onepiece-faq ARGS="--search='base power'"           # un texte dans la question ou la réponse, sans la casse
make onepiece-faq ARGS="--category='Basic Rules'"        # une catégorie du PDF des règles (contient, sans la casse)
make onepiece-faq ARGS="--card=OP06-009 --format=json"   # table (défaut), json ou markdown ; les critères s'ajoutent
make onepiece-faq                                        # sans critère : les PDF, leur révision, entrées et lignes vides
```

Sans aucun fichier importé, `onepiece:faq:show` le dit, nomme `make onepiece-faq-fetch` et sort en erreur.

## Ce que le découpage sait et ne sait pas

Le texte vient de `pdftotext -bbox-layout` (poppler, dans l'image PHP), qui donne la position de chaque mot ; le
`-layout` aligné coupe question et réponse en colonnes et place le numéro au milieu de sa ligne, il ne sert pas.

- **Les colonnes** : les titres de l'en-tête sont centrés, le texte des cellules aligné à gauche ; le bord gauche d'une
  colonne est l'abscisse la plus fréquente entre deux titres (`Service/Faq/FaqLayout.php`).
- **Les lignes du tableau** : aucun trait n'est lu ; une ligne commence après un écart de plus d'un interligne et demi,
  le libellé (numéro et nom, catégorie) tombe entre deux débuts (`FaqRows.php`). Une cellule qui remplit sa ligne
  ne laisse pas d'écart : le bloc a alors deux libellés, et il est coupé là où la géométrie de la ligne met le début de
  la suivante — le libellé est au milieu de sa ligne (`FaqRowGeometry.php`). Une entrée coupée par un saut de page est
  recousue quand l'un des deux morceaux n'a pas de libellé.
- **Un nom trop long** pour sa colonne déborde sur la question, à une espace près du mot précédent : il reste au
  libellé.
- **Refusé, jamais à moitié lu** : une question sans réponse, une réponse sans question, un texte sans libellé, une
  ligne sans exactement un numéro de carte (ou sans catégorie), ou un en-tête inconnu refuse le PDF entier en nommant
  sa page (`FaqTableUnreadable`).
- **Une ligne que le PDF imprime vide** — son libellé, ni question ni réponse — est écartée et nommée sans refuser le
  PDF : elle va dans `emptyRows`, `fetch` l'annonce, `show` la compte (aujourd'hui une seule : `qa_op14_eb04`, page 10,
  `EB04-038 Rosinante & Law`).

Ce qu'il ne sait pas :

- **Une ligne vide se reconnaît à son libellé seul** : un découpage qui perdrait tout le texte d'une ligne la ferait
  passer pour vide. Le cas reste borné — le texte perdu irait à une ligne voisine, qui aurait alors deux libellés et
  serait refusée — mais la liste `emptyRows` se relit contre le PDF.
- **La coupe d'un bloc à deux libellés suppose des cellules alignées en haut.** Certaines lignes centrent leur texte
  verticalement (`faq_op15-eb04`, page 15) : elles se lisent par les écarts, mais une cellule pleine centrée serait
  coupée sur la mauvaise ligne si une ligne tombait par hasard au point attendu.
- **Les retours à la ligne voulus** dans une cellule (avant « (Please see… ») deviennent une espace comme les autres.
- Seule la FAQ anglaise est lue.
