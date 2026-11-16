# ADR 0213 — L'e2e de fermeture d'une étape ne rejoue que les specs du plugin de l'étape

**Date** : 2026-11-16
**Statut** : acceptée
**Décideur** : Raulnet (en conversation, les 23 fiches de one-piece/E4 livrées, avant la fermeture du palier)
**Task** : `docs/tasks/one-piece/E4-compilateur/README.md`

## Contexte

Depuis le 2026-11-07, l'e2e ne se joue plus à chaque merge mais à la fermeture de chaque étape, par `make js-e2e-full`
— la suite entière, une demi-heure, dont presque toutes les specs jouent une partie de Riftbound. Les étapes E0 à E3 du
chantier `one-piece` l'ont rejouée en entier à chaque fermeture, pour retrouver chaque fois le même rouge connu d'une
spec de Riftbound.

## Décision

À la fermeture d'une étape d'un jeu, on ne rejoue pas la suite e2e de toute la plateforme : uniquement la partie de ce
jeu, parce que le développement de chaque jeu est découplé dans son plugin.

## Conséquences

- La fermeture d'une étape du chantier `one-piece` joue les specs e2e de One Piece (`make js-e2e-full ARGS=…` sur ses
  fichiers), pas celles de Riftbound ; et réciproquement pour une étape de la phase 3.
- Le résultat se consigne comme avant, dans le README de l'étape et dans `.claude/SUIVI.md`, en nommant les specs jouées.
- **Réserve proposée par Fable, confirmée par Raulnet le 2026-11-16** (« *ok, garde la reserve* ») : le découplage est celui des plugins, il ne couvre pas le code commun.
  Une étape dont les merges ont touché `src/Core/`, `src/Api/`, `src/Controller/`, `templates/` ou `public/` hors du
  dossier du jeu a pu déplacer l'autre jeu ; la suite entière reste alors le signal, une fois, à la fermeture.

## Corps

Raulnet, 2026-11-16 :

> Important dans notre cas de figures Ils ne faut pas rejouer la suite de Test E2E pour toute la platform uniquement la
> partie OnePiece, car le dev de chaque jeux est decoupler dans cahque plugin ?!

## Origine

Dit en conversation ; consigné en ADR seul ([ADR 0158](0158-le-cpu-refuse-par-defaut-une-reponse-optionnelle-au-resultat-negatif.md) pour la forme).
