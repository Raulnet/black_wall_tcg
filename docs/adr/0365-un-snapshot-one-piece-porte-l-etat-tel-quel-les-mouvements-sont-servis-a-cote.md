# ADR 0365 — Un snapshot One Piece porte l'état tel quel ; les mouvements à animer sont servis à côté, jamais stockés

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : Raulnet, en conversation (« on stocke les valeurs telles quelles, pas besoin de stocker les dérivées ; si
besoin plus tard on pourra faire une mise à jour ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/1.4-le-contrat-d-etat-1-0-ce-qu-un-snapshot-porte.md`,
`docs/tasks/one-piece/E5-moteur/4.3-creer-une-partie-le-contrat-de-mise-en-place.md`

## Contexte

L'ADR 0364 fait écrire un snapshot par fait. Restait à dire ce qu'un snapshot porte, d'où l'écran tire ce qu'il anime,
ce qu'est le snapshot 0 et qui occupe les sièges. Les fiches E5/1.4 et E5/4.3 posaient ces quatre points à Raulnet.

## Décision

1. **Le snapshot porte l'état sérialisé du moteur tel quel** (`State/GameState::toArray()`), figé en version 1.0. Il ne
   porte **aucune valeur dérivée** — ni puissance ni coût courants, ni mots-clefs gagnés, ni comptes, ni actions légales,
   ni projection : le serveur les calcule à chaque lecture et les sert. Il ne porte ni le fait (qui va dans
   `session_decisions`) ni le tampon de paiement (ADR 0224). Si un besoin apparaît plus tard, le contrat montera de
   version.
2. **Ce que l'écran anime** : le serveur sert, à côté de l'état, la liste ordonnée des mouvements du fait. Elle n'entre
   pas dans le snapshot ; relire un ancien rang ne rejoue pas d'animation.
3. **Le snapshot 0 est l'état avant la mise en place** : les deux Leaders posés, les decks non mélangés, les DON!! au
   deck DON!!, ni main ni Vie. Le mélange, le tirage de qui choisit, la main de départ, le mulligan et la Vie sont les
   snapshots suivants.
4. **Les sièges** : `random_legal:kind` est le comportement par défaut du plugin et le seul offert (⚖️ 6 de la fiche
   E5/5.1) ; l'humain occupe toujours le siège 0.

## Conséquences

- La mise en place automatique (mélange, tirage, main, Vie) n'est pas un fait d'un siège : ses pas s'écrivent en
  snapshots par `advance`, sans ligne `session_decisions`. « Un snapshot par fait » (ADR 0364) se lit donc : un snapshot
  par fait et par pas imposé par les règles, comme Riftbound.
- La liste des mouvements est un contrat à écrire avec la task de `GameSessionPlayInterface`.

## Corps

Un snapshot One Piece porte l'état du moteur tel quel, sans valeur dérivée ; les mouvements à animer sont servis à côté
et jamais stockés ; le snapshot 0 précède la mise en place ; le siège CPU joue `random_legal:kind` et l'humain est le
siège 0.

## Origine

Réponses de Raulnet du 2026-11-23 aux questions des fiches E5/1.4 et E5/4.3.
