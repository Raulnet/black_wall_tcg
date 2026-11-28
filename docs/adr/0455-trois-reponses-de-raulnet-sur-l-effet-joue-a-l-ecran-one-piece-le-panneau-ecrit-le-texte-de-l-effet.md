# ADR 0455 — Trois réponses de Raulnet sur l'effet joué à l'écran One Piece : le panneau écrit le texte de l'effet

**Date** : 2026-11-28
**Statut** : acceptée
**Décideur** : Raulnet, en conversation, question par question — rédigé par Fable
**Task** : `docs/tasks/one-piece/E6-plateau/4.12-l-effet-joue-a-l-ecran-la-carte-qui-agit-en-jeu-son-issue.md`

## Contexte

La E6/4.12 a enregistré trois questions, l'option A de chacune écrite dans le code ou relevée par l'agent.

## Décision

Raulnet retient l'option B de la première et l'option A des deux autres.

1. **Le panneau « En jeu » écrit le texte de l'effet sous la carte qui agit**, comme les démos B2, B9 et B17 de
   l'épreuve : le gabarit sert le texte imprimé dans le catalogue de la page, en anglais, la langue de référence des
   cartes ([ADR 0206](0206-le-compilateur-one-piece-lit-le-texte-anglais-le-francais-est-un-plus.md)). L'écrit (la fenêtre et la
   carte seules) est à reprendre.
2. **L'ordre de plusieurs effets simultanés se choisit dans la fenêtre de consultation**, comme la démo B9 : l'épreuve
   fait foi cas par cas.
3. **L'effet d'un Événement joué ou contré a son second temps** : la carte revient au panneau « En jeu » et s'illumine
   à la fenêtre de son effet, puis son issue, après sa présentation.

## Conséquences

- Le point 1 demande une reprise de l'écran : le texte imprimé servi dans `data-cards`, écrit au panneau. Elle fait
  l'objet d'une fiche insérée, E6/4.12.1.
- Le point 2 est livré par la E6/4.17, qui branche la fenêtre de consultation.
- Rien à reprendre pour le point 3.
