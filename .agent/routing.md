# Routing et controllers

## Approche hybride Twig + API async

Le projet n'est pas une SPA. L'architecture est "thin shell" :
- Les controllers Twig rendent un shell HTML minimal avec les données d'initialisation
- Le JS charge les données dynamiques via des appels API asynchrones
- La session Symfony standard gère l'authentification (pas de JWT)

## Controllers Twig (`src/Controller/`)

Rendent uniquement la structure HTML et les données initiales via `data-*` attributes.
Aucune logique de jeu lourde — juste la récupération des données minimales pour le shell.

Le HTML rendu utilise Bootstrap 5.3 comme unique librairie de design — voir
`.agent/frontend.md`.

| Route              | Controller         | Description                    |
|--------------------|--------------------|--------------------------------|
| `GET /`            | HomeController     | Page d'accueil                 |
| `GET /deck`        | DeckController     | Shell du deck builder          |
| `GET /game/{id}`   | GameController     | Shell de la partie             |
| `GET /replay/{id}` | ReplayController   | Shell d'analyse de partie      |

## Controllers API (`src/Api/`)

Retournent exclusivement du JSON. Utilisés par le JS pour les interactions dynamiques.

| Route                                  | Méthode | Description                        |
|----------------------------------------|---------|------------------------------------|
| `/api/session`                         | POST    | Créer une partie                   |
| `/api/session/{id}/state`              | GET     | État courant de la partie          |
| `/api/session/{id}/action`             | POST    | Soumettre une action joueur        |
| `/api/session/{id}/decisions`          | GET     | Logs décisionnels IA               |
| `/api/deck/{id}/profile`              | GET     | Profil analysé d'un deck           |
| `/api/replay/{snapshotId}`            | GET     | Charger un snapshot                |
| `/api/replay/{snapshotId}/what-if`    | POST    | Simuler une décision alternative   |

## Format de réponse API

Succès :
```json
{
    "success": true, 
    "data": { ... }, 
    "meta": { ... }
}
```
Erreur :
```json
{ 
    "success": false, 
    "error": { 
        "code": "INVALID_ACTION", 
        "message": "..."
    }
}
```
## Règles

- Aucune logique de jeu dans les controllers — uniquement appel de services
- Les controllers API catchent les exceptions métier et les transforment en JSON
- Les routes API sont préfixées `/api/` et retournent toujours `application/json`
- Les routes Twig redirigent vers `/` si la session est expirée
- Les controllers respectent les limites de `.agent/conventions.md` (méthodes < 50
  lignes, lignes < 120 caractères, < 10 méthodes par classe, ≤ 10 dépendances par
  constructeur) — un controller trop chargé signale une action à déplacer dans un service

