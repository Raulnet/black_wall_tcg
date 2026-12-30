# ADR 0968 — Les dix lectures du contrat de la suite d'un BREAK sont validées

**Date** : 2026-12-30
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-30) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/1.2-le-contrat-de-la-suite-d-un-break.md`](../tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/1.2-le-contrat-de-la-suite-d-un-break.md)

## Contexte

La fiche E18/1.2 écrit le contrat de ce qui suit un BREAK : deux faits indépendants, relevés jusqu'à la fin de la partie, selon l'[ADR 0963](0963-les-plays-sont-indexes-par-leurs-cartes-le-parcours-releve-tous-les-plays-et-un-plan-hors-de-portee-est-une-croyance-de-plan.md). Son agent a posé dix lectures. Fable a mergé la fiche sur la consigne d'enchaîner E18 et les a retenues en attendant ; Raulnet les a gardées toutes.

## Décision

Les dix lectures sont gardées :

1. La suite d'un BREAK se relève sur un parcours et aussi sur un début de chaîne.
2. Le BREAK est daté de la fin de la fenêtre, et non de la dernière carte jouée du plan.
3. Le nouveau plan est le premier pas nouveau du parcours ; un plan déjà joué plus tôt n'est jamais nouveau.
4. « Là où la ligne a été quittée » veut dire qu'une carte se lie pour de vrai à une carte du dernier pas ou du début, ou que ce dernier pas est rejoué.
5. « Depuis sa première carte » veut dire que le premier pas, ou le début, est rejoué tout entier.
6. Une partie n'écrit que le premier retour.
7. La value va du tour qui suit le BREAK au dernier tour du nouveau plan ou du retour.
8. Le pont est une liste de cartes, sans ordre, comme le contre.
9. Les écarts s'écrivent un par un, et non en une somme comme chez les chaînes.
10. Au même tour, l'ordre est celui de la première carte jouée, le retour passant devant quand une seule carte fait les deux.

## Conséquences

- **Un BREAK se lit après les tours d'attente** (lecture 2) : un plan abandonné dès le tour 2 a son BREAK au tour 4. La dérivation des plans (3.1) et le siège d'E19 le lisent ainsi.
- **Le retour à un autre plan quitté n'est que sur la ligne de cet autre plan** (lecture 3).
- **Une Legend activée à chaque tour se lit comme un retour** quand le début est une carte seule (lecture 5).
- **Un pont ne se rejoue pas tel quel** (lecture 8).
- **Un pas attendu mais venu trop tard se lit comme un nouveau plan** : la synthèse ne connaît aucun plan, c'est la 3.1 qui y verra un retour sur la ligne.
- **La garde PHP d'une synthèse ne connaît ni le `3.6` ni le `3.7`** : à la 2.1 et à la 2.2.
- **Non vérifié à la validation** : la suite entière, les tests Rust. Les mesures sortent d'un calcul hors dépôt, comparé au moteur sur 3 parties sur 24 ; aucun retour au-delà de quatre tours n'y apparaît, et seule une campagne `mcts` le dira. Une des quatre parties de l'exemple est écrite à la main.

## Corps

Raulnet, 2026-12-30 :

> « oui aux dix lectures, écris l'ADR et commit, il faut quelle volume de simualtion MCTS ? »

## Origine

Rédigé le 2026-12-30 depuis la conversation ; les lectures sont celles de la section « Livrée » de la fiche, où chacune porte ce qu'elle fait perdre. Les conséquences sont une lecture de Fable ; les comptes sont ceux du rapport de l'agent, que Fable n'a pas recomptés.
