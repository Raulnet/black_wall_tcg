# Scripting Lua

Le code PHP qui entoure Lua (`LuaScriptLoader`, `LuaSanitizer`, `GameContext`) respecte
les mêmes limites que le reste du projet, définies dans `.agent/conventions.md`
(méthodes < 50 lignes, lignes < 120 caractères, < 10 méthodes par classe, ≤ 10
dépendances par constructeur). Ces limites ne s'appliquent pas au contenu des scripts
Lua eux-mêmes.

## Rôle de Lua dans le projet

Lua permet de définir des effets de cartes et des combos custom sans modifier le code PHP.
C'est le mécanisme d'extension principal pour les comportements uniques par carte.

## Localisation des scripts
```markdown
resources/lua/
├── cards/
│ ├── magic/{card_id}.lua
│ ├── riftbound/{card_id}.lua
│ └── flesh_and_blood/{card_id}.lua
└── combos/
    ├── magic/{combo_name}.lua 
    └── riftbound/{combo_name}.lua
```
## Structure d'un script de carte
```
lua -- resources/lua/cards/riftbound/042.lua

-- Appelé quand la carte est jouée function onPlay(game, caster) if game.myHp < 10 then game.heal(caster, 5) else game.draw(caster, 1) end end

-- Appelé quand la créature meurt (optionnel) function onDeath(game, caster) game.dealDamage(game.opponent, 2) end

-- Appelé quand la créature attaque (optionnel) function onAttack(game, caster, target) game.buff(caster, 1, 0) -- +1 attaque, +0 défense end
```
## Fonctions disponibles dans GameContext

Ces fonctions sont les SEULES accessibles depuis Lua.
Ne jamais exposer d'accès direct aux entités Doctrine.
```markdown
game.dealDamage(target, amount)
game.heal(target, amount) 
game.draw(player, count) 
game.buff(creature, attack, defense) 
game.destroy(creature) game.myHp 
game.opponentHp game.myBoard
-- tableau des créatures du joueur game.opponentBoard
-- tableau des créatures adverses game.opponent
-- référence au joueur adverse
```

## Sécurité — LuaSanitizer

Avant toute persistance d'un script Lua, `LuaSanitizer` vérifie l'absence de fonctions interdites.

Fonctions interdites (liste noire) :
- `os`, `io`, `file`, `dofile`, `loadfile`
- `require`, `load`, `loadstring`
- `rawget`, `rawset`, `setfenv`, `getfenv`
- `debug.*`

Si une fonction interdite est détectée, une `LuaSecurityException` est levée et le script est rejeté.

## Performances

Les scripts Lua sont mis en cache après le premier chargement (`LuaScriptLoader`).
L'optimiseur N'UTILISE PAS les scripts Lua — il utilise des effets PHP pré-compilés
pour pouvoir simuler des milliers de parties sans le coût d'interprétation Lua.
