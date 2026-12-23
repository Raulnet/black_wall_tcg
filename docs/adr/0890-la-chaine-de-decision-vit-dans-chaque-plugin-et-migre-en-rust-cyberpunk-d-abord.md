# ADR 0890 — La chaîne de décision vit dans chaque plugin et migre en Rust, Cyberpunk d'abord

**Date** : 2026-12-23
**Statut** : acceptée
**Décideur** : Raulnet (trois réponses du 2026-12-23, en discutant de l'étape E10 de Cyberpunk)
**Task** : `docs/tasks/cyberpunk/ROADMAP.md` (E10, non cadrée)

## Contexte

L'ADR 0163 fixe la forme de la décision du CPU — une chaîne à quatre étages — et `.agent/plugin.md` la disait « générique » ; la feuille de route de Cyberpunk faisait attendre à E10 « que la chaîne de décision soit servie par le Core », alors qu'elle vit dans le plugin Riftbound. E11 vient de montrer qu'une partie se joue en Rust : une chaîne restée en PHP ferait un aller-retour par décision.

## Décision

Chaque plugin a son moteur de décision ; le Core ne porte que des interfaces ; les chaînes de décision migrent en Rust pour tous les plugins, en commençant par Cyberpunk, dont la chaîne s'écrit directement en Rust.

## Conséquences

- **Aucun moteur de décision partagé** : la chaîne de Riftbound n'est pas extraite au Core pour servir un second jeu. La forme à quatre étages de l'ADR 0163 reste la doctrine ; ce qui cesse d'être vrai est qu'une même implémentation la serve à tous les jeux.
- **Le Core ne reçoit aucune « décision de base » aujourd'hui** : il porte des interfaces, et rien n'y est ajouté par anticipation. Il pourra en recevoir si une décision se révèle commune.
- **La chaîne de Cyberpunk n'a pas de version PHP** : elle s'écrit en Rust, sans passer par un PHP porté ensuite.
- **Les chaînes des autres plugins migrent en Rust après celle de Cyberpunk** : celle de Riftbound, écrite en PHP, est à porter ; ni l'ordre ni la date ne sont fixés.
- **Une partie jouée par le moteur PHP ne peut pas faire décider son CPU par une chaîne écrite en Rust seul** sans un pont : tant que le plateau de Cyberpunk joue sur le PHP (E12), le cadrage d'E10 doit dire comment son siège CPU décide.
- Amende l'objectif et l'attente d'E10 dans `docs/tasks/cyberpunk/ROADMAP.md`, et la ligne « la chaîne de décision est générique » de `.agent/plugin.md`. Précise l'ADR 0163, dont le corps ne bouge pas.

## Corps

Les réponses de Raulnet, mot pour mot, dans l'ordre :

> De mon point de vue oui les moteur de descision doivent être séparer par plugin, le core de devrait avoir que les descsion de base et les interface. Et oui on va migrer les chaine de descision en Rust pour tout les plugin en Commencant par cyberpunk

> directement en Rust pour la chaine cyberpunk

> Pour le moment aucun décisions de base. mais on pourrais en trouver plustard

Elles répondent à deux questions de Fable : où vit la chaîne de décision qu'un second jeu doit servir, et faut-il la porter en Rust ; puis à deux précisions demandées — la chaîne de Cyberpunk s'écrit-elle d'abord en PHP, et quelles sont les « décisions de base » du Core.

## Origine

Rédigé le 2026-12-23 depuis la conversation, sans texte antérieur à recopier.
