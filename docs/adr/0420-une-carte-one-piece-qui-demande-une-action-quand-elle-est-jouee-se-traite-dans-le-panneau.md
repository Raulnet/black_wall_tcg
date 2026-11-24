# ADR 0420 — Une carte One Piece qui demande une action quand elle est jouée se traite dans le panneau

**Date** : 2026-11-25
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E6-plateau/4.16-les-demandes-d-effet-a-l-ecran-cibler-ne-rien-choisir-oui-ou-non-choisir-une-option.md`

## Contexte

Les effets des cartes se montent en dernier (ADR 0419). Leurs demandes au joueur — cibler, choisir une option, payer un
coût, appliquer ou non, choisir lequel de plusieurs effets — sont cadrées dans les fiches E6/4.16, 4.17 et 4.18.
Le plateau a un panneau latéral : le journal, « En jeu », la Demande.

## Décision

Toute carte qui demande une action au moment où elle est jouée est traitée **dans le panneau** : la carte y est
montrée, la question y est posée, la réponse s'y donne. C'est vrai aussi d'une carte qui a plusieurs effets : le choix
ou l'ordre de ses effets se fait dans le panneau.

## Conséquences

- Le plateau reste lisible en entier pendant une question : rien ne s'ouvre par-dessus lui pour ces demandes.
- Les cartes à désigner sur le plateau restent surlignées sur le plateau ; la question, le compte, la validation et le
  refus sont dans le panneau.
- Les fiches E6/4.16, 4.17 et 4.18 suivent cette décision ; là où l'épreuve ouvre une fenêtre pour une de ces demandes,
  l'agent le relève et le nomme avant de coder.

## Corps

Toutes les cartes qui demanderont une action au moment où elles sont jouées seront traitées dans le Panel, si une carte
a plusieurs effets, etc.

## Origine

Décision de Raulnet du 2026-11-25, en conversation, en validant les fiches du premier temps du montage du plateau.
