# ADR 0967 — Les dix lectures du contrat du parcours sont validées, un counter d'une seule carte peut être nommé à une campagne

**Date** : 2026-12-30
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-30) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/1.1-le-contrat-du-parcours.md`](../tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/1.1-le-contrat-du-parcours.md)

## Contexte

La fiche E18/1.1 écrit le contrat du parcours : pour un siège dans une partie, la suite des plays nommés qu'il a joués. Son agent a posé dix lectures. Les deux premières étaient des lectures de Fable que l'[ADR 0963](0963-les-plays-sont-indexes-par-leurs-cartes-le-parcours-releve-tous-les-plays-et-un-plan-hors-de-portee-est-une-croyance-de-plan.md) marquait comme non confirmées. La sixième contredit la lecture 5 de l'[ADR 0950](0950-les-dix-lectures-des-plays-nommes-a-une-campagne-sont-validees.md), qui refusait de nommer un play d'une seule carte. Raulnet les a gardées toutes.

## Décision

Les dix lectures sont gardées :

1. Un pas du parcours est un pool et son intention, et non le play précis.
2. Une partie écrit, depuis chaque carte, le play le plus long reconnu, et un même pas une seule fois.
3. Une carte peut servir à deux pas, rangés par la place de leur première carte.
4. La fenêtre d'un début se compte depuis la première carte de son dernier pas.
5. Un pas venu après la fermeture prolonge quand même le parcours.
6. Un counter d'une seule carte peut être nommé à une campagne ; il n'est un pas que s'il a agi.
7. Les plays se nomment par pools entiers, les plus joués d'abord dans le playbook de la liste.
8. Un play peut être nommé pour le parcours seul, sans forcer sa ligne de chaîne, et la limite de 200 monte pour ceux-là.
9. La coupe garde les parcours les plus joués, et non ceux de plus grande value.
10. L'adversaire est lu avec les plays nommés de la liste étudiée.

## Conséquences

- **Les deux lectures de Fable de l'ADR 0963 sont confirmées** (lectures 1 et 2).
- **La lecture 5 de l'ADR 0950 est remplacée** pour un counter d'une seule carte (lecture 6). La fiche 2.1 lève les quatre refus du code (schéma de configuration, garde PHP, moteur, livre) et envoie l'intention avec le nom.
- **Le retour à un plan quitté ne se lit pas dans le parcours** (lecture 2) : la fiche 1.2 le relève à part.
- **Les values des pas ne s'additionnent pas** (lecture 3), et la même partie peut être dans « interrompu » d'un début et dans la ligne de sa suite (lecture 5).
- **Il y a deux sortes de noms** (lecture 8) : ceux qui forcent une ligne de chaîne, 200 au plus, et ceux du parcours seul.
- **Un plan est ce qui revient** (lecture 9) : un parcours rare qui rapporte beaucoup peut être coupé.
- **Le parcours d'un adversaire se lit dans la campagne où il est la liste étudiée** (lecture 10).
- **Tous les noms d'un parcours vont dans une seule campagne** : la série actuelle les coupe en tranches de 200, ce que la 2.1 et la 4.3 reprennent.
- **Non vérifié à la validation** : la suite entière, les tests Rust ; les mesures sur les dix listes sortent de scripts hors dépôt. Seule une campagne dira combien de parcours différents se jouent et ce que coûte la reconnaissance.

## Corps

Raulnet, 2026-12-30 :

> « oui aux dix lectures, merge la 1.1, écris l'ADR et commit »

## Origine

Rédigé le 2026-12-30 depuis la conversation ; les lectures sont celles de la section « Livrée » de la fiche, où chacune porte ce qu'elle fait perdre. Les conséquences sont une lecture de Fable ; les comptes sont ceux du rapport de l'agent, que Fable n'a pas recomptés.
