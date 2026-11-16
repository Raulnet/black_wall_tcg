# ADR 0208 — Le corpus One Piece porte la face anglaise de chaque carte : brut 1.4, normalisé 1.6

**Date** : 2026-11-16
**Statut** : acceptée
**Décideur** : l'agent de la fiche E4/1.1, appliquant l'[ADR 0206](0206-le-compilateur-one-piece-lit-le-texte-anglais-le-francais-est-un-plus.md) sur le cadrage de Fable — à relire par Fable
**Task** : `docs/tasks/one-piece/E4-compilateur/1.1-le-corpus-porte-la-face-anglaise-de-chaque-carte.md`

## Contexte

L'ADR 0206 fait de l'anglais la langue de référence du compilateur, une carte se compilant une fois par numéro ; or
le corpus ne portait qu'une langue par carte — le français quand la liste française la sert ([ADR 0203](0203-le-corpus-one-piece-fusionne-les-deux-listes-le-francais-gagne.md)) — et le brut
suivi ne gardait de la liste anglaise que le supplément (25 pages sur 62). La 0.1 a récolté les 62 pages : l'anglais
sert les 2 969 numéros, dont chacun de ceux que le français imprime.

## Décision

**Le brut passe en 1.4, sans changer de forme** : sa partie anglaise est la liste anglaise **entière** — les 62 Sets
de son sélecteur et toutes les impressions de leurs pages —, et plus seulement le supplément. Le normaliseur lit donc
les deux récoltes depuis le brut seul et reste pur ; `onepiece:cards:fetch --from-cache=… --from-cache-en=…` rejoue
les 62 pages et rend les fichiers suivis à l'octet. Ce que le corpus prend en cartes et en impressions ne change
pas : `OnePieceEnglishSupplement::fold()` garde sa règle. Une page hors du supplément qui rapporte un bloc ne l'écrit
pas dans le brut (`ST14-010_r1`, page `ST-26`) et fait sortir la commande en erreur une fois le corpus écrit ;
`--fetch-en`, qui ne lit que le supplément, ne remplace jamais les fichiers suivis.

**Le normalisé passe en 1.6** : chaque carte porte **`english`**, après `block`, sa face anglaise —
`{name, types, text, triggerText}` lus par les règles de `PrintedCharacteristics` (`PrintedCharacteristics::face()`)
sur l'impression de base anglaise du numéro, sinon sur sa première impression anglaise dans l'ordre naturel —, ou
`null` quand la liste anglaise ne sert pas le numéro. **Une seule forme pour toute carte** : pour une carte `en`,
`english` recopie ses propres `name`, `types`, `text` et `triggerText`. La copie coûte ≈ 276 Ko sur 5,8 Mo, et elle
achète qu'un lecteur — le compilateur — lise `card.english` sans jamais brancher sur `language`. Une impression
anglaise dont la face diffère de la référence est rapportée (`OnePieceEnglishFaceReport`, champ par champ, comme une
réimpression divergente de l'E1/2.1.4) ; un même identifiant servi avec deux faces laisse le numéro sans face, nommé.

**`card_one_piece` gagne quatre colonnes nullables** — `english_name`, `english_types` (JSON), `english_text`,
`english_trigger_text` —, la même face sur chaque impression du numéro (ADR 0191) ; `english_name` est `null`
exactement quand la carte n'a pas de face. L'importeur les compare et les écrit comme tout autre champ ; son rapport
compte les numéros avec et sans face.

## Conséquences

- **L'affichage ne change pas** : `/cards`, la fiche, le constructeur, les mots-clefs et la langue affichée lisent
  les champs de la carte, et la règle « le français gagne » de l'ADR 0203 n'est pas touchée.
- **Ce qu'un document de la version précédente signifie** : un brut 1.3 ne porte de l'anglais que le supplément —
  ses cartes françaises n'y ont aucune impression anglaise d'un Set que le français sert, et un normaliseur 1.6 qui le
  lirait leur donnerait une face `null` qui veut dire « non lue », pas « non servie » ; un normalisé 1.5 n'a aucune
  face, et l'importeur, qui ne lit que la 1.6, le refuse entier. Une base importée en 1.5 reçoit les quatre colonnes
  vides par la migration et les remplit au prochain import.
- Les deux fichiers suivis sont réécrits depuis le cache, sans requête : le brut de 4 936 742 à 7 682 532 octets
  (+ 55,6 %), le normalisé de 4 594 044 à 5 810 383 (+ 26,5 %).
- La face anglaise est ce que le compilateur (E4/3.1) lit ; elle ne s'affiche nulle part.

## Origine

La fiche E4/1.1 et ses mesures (`#mesures-e4-1-1`).
