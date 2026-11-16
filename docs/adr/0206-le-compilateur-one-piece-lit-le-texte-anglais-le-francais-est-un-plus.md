# ADR 0206 — Le compilateur One Piece lit le texte anglais, le français est un plus

**Date** : 2026-11-16
**Statut** : acceptée
**Décideur** : Raulnet, sur le ⚖️ E4-1 du cadrage de E4 — rédigé par Fable
**Task** : `docs/tasks/one-piece/E4-compilateur/CADRAGE.md`

## Contexte

Le cadrage de E4 recommandait de compiler d'abord les 1 761 textes français (la langue du règlement chargé), puis les
843 textes anglais. Le corpus ne porte aujourd'hui qu'**une** langue par carte : le français quand la liste française
sert la carte, l'anglais sinon ([ADR 0199](0199-les-sets-absents-de-la-liste-francaise-viennent-de-la-liste-officielle-anglaise.md),
[ADR 0203](0203-le-corpus-one-piece-fusionne-les-deux-listes-le-francais-gagne.md)). Il compte 4 661 impressions pour
2 941 numéros de carte : 1 720 impressions sont des doubles (illustrations alternatives, réimpressions).

## Décision

**La langue de référence du compilateur est l'anglais**, comme pour les autres jeux du dépôt ; le français est un
plus, qui vient après. **Une carte se compile une seule fois**, par numéro : une illustration alternative ne donne
jamais lieu à un second travail.

## Conséquences

- Le palier A de E4 compile le texte **anglais** de chaque numéro de carte ; le lexique français est le palier B.
- Le corpus doit porter la **face anglaise** de chaque carte (nom, types, texte, `[Trigger]`), y compris pour les
  1 948 cartes qu'il ne connaît qu'en français : la liste officielle anglaise sert tous les Sets, et seules 25 de ses
  pages sont en cache. La récolte complète et la montée du corpus normalisé sont les premières tasks de E4.
- Ce que l'écran affiche ne change pas par cette décision : `/cards`, la fiche et le constructeur gardent la règle
  « le français gagne » de l'ADR 0203.
- Une carte que la liste anglaise ne sert pas n'a pas de texte à compiler : elle est **rapportée**, jamais traduite.
- Le grain est le numéro de carte ([ADR 0191](0191-une-ligne-de-carte-one-piece-par-impression-les-sets-sont-ceux-du-selecteur.md)) ;
  une réimpression au texte divergent reste rapportée par le normaliseur, pas compilée à part.
- Le règlement chargé reste le document français : ses numéros sont ceux que le compilateur cite, et le dictionnaire
  des mots-clefs porte déjà la forme anglaise de chaque entrée
  ([ADR 0201](0201-le-dictionnaire-des-mots-clefs-one-piece-porte-la-forme-anglaise.md)).

## Corps

Raulnet, 2026-11-16, mot pour mot : « *De mon point de vue il faut rester sur la langue Anglaise, la langue Française
est un plus. Comme çà on reste raccord avec les autre jeux. Attention certe carte existe en Double (alt-art) ne pas
faire le travaille 2 fois* ».
