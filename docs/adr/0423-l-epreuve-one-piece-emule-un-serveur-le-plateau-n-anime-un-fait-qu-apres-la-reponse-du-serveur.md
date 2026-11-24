# ADR 0423 — L'épreuve One Piece émule un serveur : le plateau n'anime un fait qu'après la réponse du serveur

**Date** : 2026-11-25
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E6-plateau/README.md`

## Contexte

L'épreuve `.local/design/onepiece/op-anim-kit.html` fait foi pour les gestes et les animations du plateau. Elle se joue
sans serveur : elle en émule un pour montrer les actions et leurs animations. Ses séquences enchaînent donc le geste du
joueur et sa conséquence sans attendre personne.

## Décision

Sur le plateau réel, **l'animation d'un fait ne se joue qu'après la validation du serveur**. Exemple : mon Personnage
attaque un autre Personnage ; l'animation du combat ne se fait qu'une fois la réponse du serveur reçue.

## Conséquences

- L'épreuve dit **quoi** jouer et **comment** ; le serveur dit **quand** et **si**. Une fiche d'écran lit dans l'épreuve
  la forme d'une animation, jamais son déclenchement.
- Ce qui se joue avant la réponse est ce qui n'engage rien : la sélection, le surlignage, la flèche qui suit le
  pointeur, la carte tenue au glisser, la question dans la Demande.
- Ce qui se joue après la réponse acceptée est tout ce qui change l'état : une carte qui s'épuise, se pose, part ; une
  valeur qui change ; le combat. Le plateau le joue depuis les mouvements servis (ADR 0375).
- Un refus du serveur défait le geste : la carte revient, la flèche se rétracte, la bulle dit la raison.
- Là où l'épreuve calcule elle-même (une carte trop chère qui s'éteint, une cible ouverte, un total de combat), le
  plateau lit la réponse du serveur à la place.

## Corps

Important : ce « template » .local/design/onepiece/op-anim-kit.html joue sans serveur, il émule un serveur pour afficher
les actions et les animations. Il faut bien le prendre en compte. Exemple, si mon Personnage attaque un autre
Personnage, l'animation de combat ne se fait qu'après validation du serveur.

## Origine

Décision de Raulnet du 2026-11-25, en conversation, après la lecture du tableau C de l'épreuve.
