# ADR 0946 — Les seize lectures du contrat d'un counter sont validées

**Date** : 2026-12-29
**Statut** : acceptée ; précise l'[ADR 0945](0945-un-counter-stoppe-ou-reduit-un-kpi-de-l-adversaire-il-defend-attaque-ou-controle-et-un-play-relatif-reste-hors-du-livre.md)
**Décideur** : Raulnet (conversation du 2026-12-29) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E17-playbook/1.5-le-contrat-d-un-counter.md`](../tasks/cyberpunk/E17-playbook/1.5-le-contrat-d-un-counter.md)

## Contexte

La fiche E17/1.5 a écrit le contrat d'un counter (`counters.md`), son exemple relevé à la main et la catégorie d'un play. Son agent a posé quinze lectures, dont quatre reprenaient des lectures de Fable que l'ADR 0945 laissait à confirmer. Raulnet les a gardées en inversant la douzième ; l'inversion a ouvert une seizième.

## Décision

Les seize lectures sont gardées, dans leur dernier texte :

1. Une attaque ordinaire n'est un counter que si elle casse une chaîne adverse.
2. La carte adverse touchée reste sans nom.
3. Les counters d'une seule carte ont leur liste et leur limite, cent places.
4. Trois fiches séparées : le contrat (1.5), le relevé (2.9), le contre (2.2).
5. Le tempo relevé est la Power qu'une interdiction a empêchée d'attaquer.
6. Un contrôle ne compte que les tours où il retient une Unit.
7. Un blocker compte quand il bloque, pas quand il est posé.
8. Un blocage prend les Gigs que l'attaque aurait volés selon la règle.
9. Une chaîne adverse est cassée quand un acte fait quitter le jeu à un maillon de deux ou trois cartes déjà liées, et que rien ne la prolonge.
10. Plusieurs cibles font une seule ligne.
11. Un counter se classe par ce qu'il a pris, sa value écrite à côté.
12. La fenêtre va de la carte jouée à son dernier acte, quatre tours au plus ; ce qui arrive pendant le tour adverse se range au propre tour suivant du siège.
13. Une chaîne qui est aussi un counter est une seule ligne, coupée par sa seule value.
14. La forme se lit dans l'ordre : pendant une attaque adverse, défendre ; une interdiction, contrôler ; le reste, attaquer.
15. « Counter » et « contre » restent deux mots.
16. Si la partie finit avant que ce tour suivant ait une Main Phase, l'acte se range au dernier propre tour du siège.

## Conséquences

- **La lecture de Fable sur l'attaque ordinaire est écartée** (lecture 1) : « le relevé compte tout, la coupe choisit » donnait 38 counters dont 27 attaques sur l'exemple, sans que la coupe en écarte un. La première réponse de Raulnet tient : play relatif, sauf BREAK de la chaîne adverse.
- **Le rangement d'un acte du tour adverse est le même que pour les chaînes** (lecture 12, ADR 0939), à une exception près (lecture 16) : la partie qui finit avant la Main Phase du tour suivant. Sans elle, le blocage qui garde sept Gigs ne serait jamais compté. Les chaînes gardent leur règle (ADR 0943, lecture 16).
- **La value d'un contrôle le sous-estime** : rangé un tour plus loin, elle ne voit plus le tempo qu'il a pris. Son classement n'en dépend pas (lecture 11).
- **Une chaîne qui est aussi un counter, à value nulle ou négative, n'est pas écrite comme chaîne** (lecture 13) ; sa carte garde sa ligne à part. Fable recommandait de la garder par l'un ou l'autre classement ; Raulnet a gardé la lecture de l'agent.
- **La dissuasion n'est pas relevée** (lectures 6 et 7) : la carte que l'adversaire n'a pas jouée, l'attaque qu'il n'a pas tentée. C'est une croyance, pour E19.
- **La fiche 2.9 relève ce contrat**, et prouve sur le moteur ce que l'exemple a relevé à la main ; aucune partie de l'exemple ne montre « défendre », ni une cible Gigs, cartes ou chaîne : elle les couvre par des tests.

## Corps

Raulnet, 2026-12-29, aux quinze lectures :

> « oui aux quinze lectures, tour suivant pour la 12, merge la 1.5 »

Puis, à la seizième :

> « oui à la lecture 16, merge la 1.5 »

## Origine

Rédigé le 2026-12-29 depuis la conversation ; les lectures sont celles de la section « Livrée » de la fiche, où chacune porte ce qu'elle fait perdre.
