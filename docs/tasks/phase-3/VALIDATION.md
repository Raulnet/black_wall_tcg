# Validation manuelle — phase 3

Fiche du chantier `phase-3`, cochée par Raulnet : dans le navigateur par `make checklist`, ou dans l'éditeur. Gabarit :
[`.claude/DECOUPAGE.md`](../../../.claude/DECOUPAGE.md#gabarit-validation). Une section par scénario, numérotée, avec
l'étape qui le livre ; **une observation par ligne**. Aucun scénario de la phase 3 n'est encore écrit : chacun arrive
avec la task de vague V5 qui le livre.

## 0. Exemple — une partie Lux contre Garen démarre (outil)

Référence : task-235, T3 — la section prouve l'outil sur l'existant ; elle n'appartient à aucune étape et se retire
quand le premier scénario de la phase 3 arrive.

```console
make start
docker compose exec php php bin/console riftbound:game:init --deck1="Lux Proving Grounds" --deck2="Garen Proving Grounds"
```

- [ ] **La commande crée une session**
  - Étant donné la stack démarrée et la base chargée (`make db`)
  - Quand je lance la commande ci-dessus
  - Alors elle rend un identifiant de session
- [ ] **La session s'ouvre dans le navigateur**
  - Quand j'ouvre la vue de la session créée
  - Alors le plateau affiche les deux sièges
- [ ] **Les deux decks sont ceux demandés**
  - Alors le siège 1 joue Lux Proving Grounds
  - Et le siège 2 joue Garen Proving Grounds

## Limites connues, qui ne sont pas des écarts

- La section 0 est un exemple d'outil, pas un scénario de la phase 3.

## Écarts constatés
