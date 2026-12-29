# ADR — journal des décisions de conception

Index **généré**, jamais tenu à la main (`tools/docs/adr_index.py`, `make adr-index`). Un ADR par décision, numéroté chronologiquement par date de décision, corps mot pour mot — la forme est décrite dans [0000](0000-format-des-adr.md).

**866 ADR.**

| N° | Date | Statut | Titre |
|---|---|---|---|
| [0000](0000-format-des-adr.md) | 2026-09-04 | acceptée | Format des ADR |
| [0001](0001-le-decoupage-de-moteur-md.md) | 2026-09-01 | remplacée par ADR 0000 | Le découpage de `.agent/moteur.md` |
| [0002](0002-winnerindex-et-conclude-ne-sont-plus-ecartes.md) | 2026-08-15 | acceptée | `winnerIndex` et `conclude` ne sont plus écartés |
| [0003](0003-le-retrait-de-legalactions.md) | 2026-08-20 | acceptée | Le retrait de `legalActions` |
| [0004](0004-les-runes-qui-reviennent-d-une-reprise.md) | 2026-08-19 | acceptée | Les runes qui reviennent d'une reprise |
| [0005](0005-le-smart-pass.md) | 2026-08-14 | acceptée | Le Smart Pass |
| [0006](0006-hidden-n-est-plus-un-motif-d-exclusion.md) | 2026-08-13 | acceptée | `[Hidden]` n'est plus un motif d'exclusion |
| [0007](0007-la-472-n-est-pas-la-seule-fin-de-partie.md) | 2026-08-12 | acceptée | La 472 n'est pas la seule fin de partie |
| [0008](0008-le-critere-de-decoupe-d-une-tache.md) | 2026-08-12 | acceptée | Le critère de découpe d'une tâche |
| [0009](0009-un-code-de-refus-en-vocabulaire-ferme.md) | 2026-08-12 | acceptée | Un code de refus en vocabulaire fermé, à côté du numéro de règle |
| [0010](0010-le-test-de-scenario-rejouable.md) | 2026-08-12 | acceptée | Le test de scénario rejouable |
| [0011](0011-la-retention-des-snapshots.md) | 2026-08-12 | acceptée | La rétention des snapshots — ne rien élaguer |
| [0012](0012-state-reste-servi-tel-quel.md) | 2026-08-12 | acceptée | `state` reste servi tel quel à côté de `projection` |
| [0013](0013-chain-items-source.md) | 2026-08-25 | acceptée | `chain.items[].source` — nommer la carte qui porte une capacité |
| [0014](0014-le-js-du-plateau-est-supprime-et-repris.md) | 2026-08-16 | acceptée | Le JS de la vue de partie est supprimé et repris interaction par interaction |
| [0015](0015-pas-de-mode-lecture-seule-de-sequence.md) | 2026-08-24 | acceptée | Pas de mode lecture seule de `?sequence=` |
| [0016](0016-le-cleanup-n-est-pas-un-case-de-phase.md) | 2026-08-12 | acceptée | `Cleanup` (318) n'est pas un `case` de `Phase` |
| [0017](0017-schema-1-12-units-et-contestedby.md) | 2026-08-15 | acceptée | Schéma Boardgame 1.12 — `units` et `contestedBy` sur le Battlefield |
| [0018](0018-schema-1-13-showdown-et-scoredthisturn.md) | 2026-08-15 | acceptée | Schéma Boardgame 1.13 — `showdown` et `scoredThisTurn` |
| [0019](0019-schema-1-14-origin-du-chain-item.md) | 2026-08-19 | acceptée | Schéma Boardgame 1.14 — `origin` sur le Chain Item |
| [0020](0020-schema-1-15-suspended.md) | 2026-08-24 | acceptée | Schéma Boardgame 1.15 — `suspended`, la résolution qui s'arrête pour demander |
| [0021](0021-schema-1-16-activeeffects.md) | 2026-08-25 | acceptée | Schéma Boardgame 1.16 — `activeEffects`, et l'ordre qui EST le timestamp de la 480 |
| [0022](0022-schema-1-17-buffed.md) | 2026-08-25 | acceptée | Schéma Boardgame 1.17 — `buffed`, un booléen parce que la 702.3 borne le compte à un |
| [0023](0023-schema-1-18-keyword-accorde.md) | 2026-08-25 | acceptée | Schéma Boardgame 1.18 — `keyword` sur une entrée d'`activeEffects` |
| [0024](0024-la-task-30-ne-fait-pas-monter-la-version.md) | 2026-08-25 | acceptée | La task-30 ne fait PAS monter la version — une version dit ce qu'un payload peut PORTER |
| [0025](0025-schema-1-23-stage-de-la-suspension.md) | 2026-08-26 | acceptée | Schéma Boardgame 1.23 — `stage` : à quel moment du parcours la question a été posée |
| [0026](0026-schema-1-24-pendingtriggers.md) | 2026-08-26 | acceptée | Schéma Boardgame 1.24 — `pendingTriggers`, l'instant entre « parti » et « sur la Chain » |
| [0027](0027-schema-1-25-stage-target.md) | 2026-08-27 | acceptée | Schéma Boardgame 1.25 — `stage` peut porter `target`, et les deux axes d'un arrêt |
| [0028](0028-schema-1-26-empowered.md) | 2026-08-27 | acceptée | Schéma Boardgame 1.26 — `empowered`, le seul champ dont la RÈGLE écrit le type |
| [0029](0029-schema-1-27-stage-optional-cost.md) | 2026-08-31 | acceptée | Schéma Boardgame 1.27 — `stage` peut porter `optional_cost` |
| [0030](0030-schema-1-28-istoken-et-tokenscreated.md) | 2026-08-31 | acceptée | Schéma Boardgame 1.28 — `isToken` et `tokensCreated` |
| [0031](0031-schema-1-29-sourcekeyword.md) | 2026-09-03 | acceptée | Schéma Boardgame 1.29 — `sourceKeyword`, une capacité que le RÈGLEMENT écrit |
| [0032](0032-schema-1-19-lastobservedmight.md) | 2026-08-25 | acceptée | Schéma Boardgame 1.19 — `lastObservedMight`, une MÉMOIRE et non une caractéristique |
| [0033](0033-schema-1-20-ganking-accorde.md) | 2026-08-25 | acceptée | Schéma Boardgame 1.20 — le TYPE d'un mot-clef accordé l'empêche d'être compté deux fois |
| [0034](0034-schema-1-21-awaitscontroller.md) | 2026-08-25 | acceptée | Schéma Boardgame 1.21 — `awaitsController`, et un nom généralisable |
| [0035](0035-schema-1-22-sourceabilitysection.md) | 2026-08-25 | acceptée | Schéma Boardgame 1.22 — un rang seul a cessé d'être une ADRESSE |
| [0036](0036-tout-le-bloc-session-demande-un-compte.md) | 2026-08-16 | acceptée | Tout le bloc « session » demande un compte — lectures comprises |
| [0037](0037-le-cycle-du-plan.md) | 2026-08-14 | acceptée | Le cycle du plan — un plan est DÉRIVÉ de l'étude, puis confronté |
| [0038](0038-le-critere-qui-nomme-la-chaine.md) | 2026-08-15 | acceptée | Le critère qui nomme LA chaîne d'un deck |
| [0039](0039-le-decoupage-de-roadmap-md.md) | 2026-08-20 | acceptée | Le découpage de `.agent/roadmap.md` § « Mis de côté » |
| [0040](0040-le-grain-d-un-refus-est-l-action.md) | 2026-08-16 | acceptée | Le grain d'un refus est l'ACTION, jamais la carte |
| [0041](0041-l-ordre-d-affichage-des-battlefields.md) | 2026-08-29 | acceptée | L'ordre d'affichage des Battlefields est l'ordre PHYSIQUE |
| [0042](0042-une-bande-de-battlefield-a-deux-blocs.md) | 2026-08-29 | acceptée | Une bande de Battlefield a DEUX blocs — « Garnison » et « BF + HiddingZone » |
| [0043](0043-schema-1-32-alternate-play-cost.md) | 2026-09-04 | acceptée | Schéma Boardgame 1.32 — `alternateCost`, POUR QUOI une carte a été jouée |
| [0044](0044-le-defaut-de-main-phase-active.md) | 2026-09-05 | acceptée | Le défaut de Main Phase ACTIVE : `first_play_activate_move` |
| [0045](0045-schema-1-33-stunned.md) | 2026-09-05 | acceptée | Schéma Boardgame 1.33 — `stunned`, l'état binaire de la 423 |
| [0046](0046-schema-1-34-location-en-resolution.md) | 2026-09-05 | acceptée | Schéma Boardgame 1.34 — `suspended.stage` gagne `location`, l'arrêt de la 449.1 |
| [0047](0047-la-definition-lemporte-sur-la-forme.md) | 2026-09-05 | acceptée | La définition l'emporte sur la forme : un texte qui égale la définition d'un mot-clef EST ce mot-clef |
| [0048](0048-schema-1-35-le-registre-du-tour.md) | 2026-09-06 | acceptée | Schéma Boardgame 1.35 — `turnLedger`, le registre des faits du tour (383.1.b) |
| [0049](0049-schema-1-36-la-permission-retiree.md) | 2026-09-06 | acceptée | Schéma Boardgame 1.36 — `permission`, le droit qu'un effet RETIRE (144) |
| [0050](0050-schema-1-37-le-cout-en-resolution.md) | 2026-09-06 | acceptée | Schéma Boardgame 1.37 — `resolution_cost`, le HUITIÈME arrêt (383.3.a.3) |
| [0051](0051-schema-1-38-les-capacites-retardees.md) | 2026-09-06 | acceptée | Schéma Boardgame 1.38 — `delayedAbilities`, une capacité SANS SOURCE que le plateau porte (390) |
| [0052](0052-unless-est-une-condition-niee.md) | 2026-09-07 | acceptée | « *unless* » est une condition NIÉE, et le schéma CardAst ne monte pas |
| [0053](0053-schema-2-158-le-instead-d-un-retarde.md) | 2026-09-07 | acceptée | Schéma CardAst 2.158 — `replacesEvent`, le « *instead* » qui sépare la 390.2 de la 390.3 |
| [0054](0054-schema-1-39-un-chain-item-sans-source.md) | 2026-09-07 | acceptée | Schéma Boardgame 1.39 — un Chain Item SANS source, la capacité retardée qui part (390.2, 392) |
| [0055](0055-schema-1-40-le-deflect-accorde.md) | 2026-09-07 | acceptée | Schéma Boardgame 1.40 — `deflect` est une valeur de `activeEffects[].keyword` (809.2, 809.3) |
| [0056](0056-schema-1-41-le-bannissement-comme-origine.md) | 2026-09-07 | acceptée | Schéma Boardgame 1.41 — `banishment` est une valeur de `chain.items[].origin` (427, 419.1.a) |
| [0057](0057-schema-cardast-2-159-les-conditions-composees.md) | 2026-09-07 | acceptée | Schéma CardAst 2.159 — `TriggerNode.alternatives`, UNE capacité et N conditions (383.2.a) |
| [0058](0058-schema-cardast-2-160-le-role-du-joueur-choisi.md) | 2026-09-07 | acceptée | Schéma CardAst 2.160 — `TargetNode.playerRole`, « *a player* » n'est pas « *an opponent* » (355.9.a) |
| [0059](0059-schema-1-42-la-charge-utile-dun-fait.md) | 2026-09-07 | acceptée | Schéma Boardgame 1.42 — un fait porte une CHARGE UTILE (`EmittedEvent.facts`) |
| [0060](0060-schema-1-43-deux-droits-retires-par-un-effet.md) | 2026-09-07 | acceptée | Schéma Boardgame 1.43 — deux droits de plus retirés par un EFFET (`activeEffects[].permission`) |
| [0061](0061-schema-1-44-le-cout-dactivation-qui-designe.md) | 2026-09-08 | acceptée | Schéma Boardgame 1.44 — le coût d'activation qui DÉSIGNE (`suspended.stage: activation_cost`) |
| [0062](0062-schema-cardast-2-161-une-representation-pour-deux-grammaires.md) | 2026-09-12 | acceptée | Schéma CardAst 2.161 — une REPRÉSENTATION pour deux grammaires, et `purposes[].window` (377.2.b, 429.1, 002) |
| [0063](0063-schema-1-45-les-poches-flechees-du-rune-pool.md) | 2026-09-12 | acceptée | Schéma 1.45 — les POCHES FLÉCHÉES du Rune Pool (377.2.b, 429.1, 316.3, 002) |
| [0064](0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md) | 2026-09-13 | acceptée | Un plugin ne partage aucun outil avec un autre : seul le Core, par ses interfaces |
| [0065](0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md) | 2026-09-14 | acceptée | La mécanique de jeu et la prise de décision de l'IA sont deux choses, découplées et balisées |
| [0066](0066-schema-1-46-le-fait-de-la-finalisation-et-le-legion.md) | 2026-09-14 | acceptée | Schéma 1.46 — le FAIT de la finalisation, et l'item né d'un `[Legion]` (329.3, 812) |
| [0067](0067-schema-1-47-le-power-universel-du-rune-pool.md) | 2026-09-14 | acceptée | Schéma 1.47 — le Power UNIVERSEL du Rune Pool (163.2.b) |
| [0068](0068-schema-cardast-2-162-all-locations.md) | 2026-09-14 | acceptée | Schéma CardAst 2.162 — `ZoneRefNode.allLocations` : « *at battlefields* » n'est pas « *at a battlefield* » (355.10.b, 141.1.a.1) |
| [0069](0069-schema-1-48-un-token-sans-carte-de-corpus.md) | 2026-09-15 | acceptée | Schéma 1.48 — un token SANS carte de corpus (439.2, 187) |
| [0070](0070-schema-1-49-la-pile-de-continuations.md) | 2026-09-15 | acceptée | Schéma 1.49 — la PILE de continuations (419.3, 359.3, 340.1) |
| [0071](0071-schema-1-50-le-tour-ou-une-carte-a-ete-cachee.md) | 2026-09-16 | acceptée | Schéma 1.50 — le TOUR où une carte a été cachée (421, 811.1.b) |
| [0072](0072-schema-1-51-la-face-cachee-comme-origine.md) | 2026-09-16 | acceptée | Schéma 1.51 — la FACE CACHÉE comme origine d'un acte de jeu (811.1.b, 419.1.a) |
| [0073](0073-schema-1-52-lidentite-du-fait.md) | 2026-09-16 | acceptée | Schéma 1.52 — l'IDENTITÉ d'un fait, portée jusqu'à la résolution (411.1, 383.4.a) |
| [0074](0074-les-chantiers-se-depilent-dans-lordre-des-sets.md) | 2026-09-22 | acceptée | Les chantiers du moteur se DÉPILENT dans l'ordre des Sets, carte par carte, sans en écarter une |
| [0075](0075-schema-1-53-le-cout-additionnel-declare.md) | 2026-09-22 | acceptée | Schéma 1.53 — la DÉCISION de payer un coût additionnel, portée jusqu'à la capacité qui la lit (356.4.f.1) |
| [0076](0076-la-doctrine-du-moteur-riftbound-vit-dans-son-plugin.md) | 2026-09-22 | acceptée | La doctrine du moteur Riftbound vit dans son plugin, et `.agent/` ne porte que le générique |
| [0077](0077-schema-1-54-un-droit-retire-a-un-joueur.md) | 2026-09-23 | acceptée | Schéma 1.54 — un droit retiré à un JOUEUR, pour le tour (054.1) |
| [0078](0078-schema-1-55-la-repartition-dun-split.md) | 2026-09-23 | acceptée | Schéma 1.55 — la répartition d'un SPLIT est un dixième arrêt (355.14.e) |
| [0079](0079-schema-1-56-la-cible-dune-capacite-retardee.md) | 2026-09-23 | acceptée | Schéma 1.56 — la cible d'une capacité RETARDÉE s'arrête sans source (355.5.b, 392) |
| [0080](0080-schema-1-57-letat-lu-au-moment-du-fait.md) | 2026-09-23 | acceptée | Schéma 1.57 — l'état Stunned lu au moment du fait (423.1.a, 359.3.e.13) |
| [0081](0081-schema-1-58-plusieurs-buffs.md) | 2026-09-23 | acceptée | Schéma 1.58 — plusieurs Buffs sur une unité (426.1.b.2, 703) |
| [0082](0082-schema-1-59-la-couche-trait.md) | 2026-09-23 | acceptée | Schéma 1.59 — la couche Trait : une Might POSÉE (477.1) |
| [0083](0083-schema-1-60-les-capacites-empruntees.md) | 2026-09-23 | acceptée | Schéma 1.60 — les capacités EMPRUNTÉES (477.2) |
| [0084](0084-schema-1-61-la-file-des-tours.md) | 2026-09-24 | acceptée | Schéma 1.61 — la file des tours (735-738) |
| [0085](0085-la-revision-du-reglement-est-sur-game.md) | 2026-08-26 | acceptée | La révision du règlement servie est sur `game`, pas sur `game_rules` |
| [0086](0086-cyberpunk-tcg-n-est-plus-importe.md) | 2026-09-04 | acceptée | Cyberpunk TCG n'est plus importé en base |
| [0087](0087-un-behaviour-designe-un-profil-complet.md) | 2026-08-15 | acceptée | Un `behaviour` désigne un PROFIL COMPLET, pas la politique d'une seule décision |
| [0088](0088-rolled-back-from-est-une-provenance-d-etat.md) | 2026-08-15 | acceptée | `rolled_back_from` : un retour arrière est la provenance d'un état, pas une décision ni un fait du jeu |
| [0089](0089-advance-fait-un-seul-pas.md) | 2026-08-11 | acceptée | `/advance` fait UN seul pas : le navigateur donne le rythme, jamais la décision |
| [0090](0090-le-defaut-ne-nomme-pas-un-profil-measured.md) | 2026-08-30 | acceptée | Le défaut du plugin ne nomme pas un profil `measured`, même quand il bat l'aveu |
| [0091](0091-l-optimiseur-est-synchrone-et-joue-contre-le-defaut.md) | 2026-08-26 | acceptée | L'optimiseur est synchrone, joue contre le défaut du plugin, trie au taux de victoire seul |
| [0092](0092-le-contexte-se-charge-par-domaine-de-travail.md) | 2026-09-24 | acceptée | Le contexte auto-chargé se découpe par domaine de travail : le socle à la racine, le reste où il sert |
| [0093](0093-schema-1-62-le-prevent-value.md) | 2026-09-24 | acceptée | Schéma 1.62 — le Prevent Value (437) |
| [0094](0094-schema-1-63-dou-part-un-move-et-les-modes-deja-choisis.md) | 2026-09-24 | acceptée | Schéma 1.63 — d'où part un Move, les modes déjà choisis, et la désignation par siège |
| [0095](0095-schema-1-64-les-objets-tues-pour-payer.md) | 2026-09-24 | acceptée | Schéma 1.64 — les objets tués pour payer un coût additionnel « any number », et le Trash qu'on désigne en résolution |
| [0096](0096-schema-1-65-letat-buffe-lu-au-moment-du-fait.md) | 2026-09-24 | acceptée | Schéma 1.65 — l'état Buffed noté au moment de la mort, et les dégâts infligés comme fait du tour |
| [0097](0097-schema-1-66-ce-combat-le-chosen-champion-et-le-lieu-dun-choix.md) | 2026-09-25 | acceptée | Schéma 1.66 — les effets « ce Combat », le Chosen Champion, et le lieu d'un choix |
| [0098](0098-schema-1-67-le-remplacement-optionnel-et-les-buffs-depenses-pour-payer.md) | 2026-09-25 | acceptée | Schéma 1.67 — le Replacement optionnel, et les buffs dépensés pour payer |
| [0099](0099-schema-1-68-la-branche-reflexe-et-le-controle-d-un-sort.md) | 2026-09-29 | acceptée | Schéma 1.68 — la branche réflexe, le contrôle d'un sort et ses nouveaux choix |
| [0100](0100-schema-1-69-la-note-prise-au-depart.md) | 2026-09-29 | acceptée | Schéma 1.69 — la note prise au départ, et les capacités utilisées une fois par tour |
| [0101](0101-awaiting-detail-sert-les-reponses-sans-objet.md) | 2026-09-30 | acceptée | `awaiting.detail` sert les réponses sans objet, jamais leur identifiant |
| [0102](0102-schema-1-70-les-regles-partielles-d-ogs-et-d-ogn.md) | 2026-09-30 | acceptée | Schéma 1.70 — les règles partielles d'OGS et d'OGN |
| [0103](0103-un-profil-regarde-un-pas-plus-loin-sur-une-copie.md) | 2026-09-30 | acceptée | Un profil de plus regarde un pas plus loin, sur une copie de la partie |
| [0104](0104-schema-1-71-ce-que-le-pas-a-montre.md) | 2026-09-30 | acceptée | Schéma 1.71 — ce que le pas a montré, et le « * » d'un tour inséré |
| [0105](0105-le-comportement-du-cpu-se-choisit-a-la-creation.md) | 2026-09-30 | acceptée | Le comportement du CPU se choisit à la création d'une partie |
| [0106](0106-schema-1-72-le-power-depense-ce-tour.md) | 2026-10-01 | acceptée | Schéma 1.72 — le Power dépensé ce tour |
| [0107](0107-schema-1-73-le-controle-borne-par-la-source-et-la-capacite-accordee.md) | 2026-10-01 | acceptée | Schéma 1.73 — le contrôle borné par la source et la capacité accordée |
| [0108](0108-schema-1-74-banni-avec-et-la-capacite-d-une-unite.md) | 2026-10-01 | acceptée | Schéma 1.74 — banni avec, et la capacité d'une unité |
| [0109](0109-schema-1-75-la-capacite-activee-utilisee-et-le-oui-de-chaque-siege.md) | 2026-10-01 | acceptée | Schéma 1.75 — la capacité activée utilisée, et le oui de chaque siège |
| [0110](0110-schema-1-76-replace-et-le-trash-ouvert-par-legion.md) | 2026-10-05 | acceptée | Schéma 1.76 — Replace, et le Trash ouvert par une Legion Ability |
| [0111](0111-schema-1-77-la-phase-d-un-fait-du-tour.md) | 2026-10-06 | acceptée | Schéma 1.77 — la phase d'un fait du tour (et CardAst 2.168, le « instead » d'un accord) |
| [0112](0112-schema-1-78-le-regard-avant-de-reveler.md) | 2026-10-06 | acceptée | Schéma 1.78 — le regard avant de révéler |
| [0113](0113-une-impression-par-nom-et-un-corpus-en-anglais.md) | 2026-10-06 | acceptée | Une impression par nom, et un corpus en anglais |
| [0114](0114-schema-1-79-le-lieu-du-fait-la-carte-defaussee-et-la-copie.md) | 2026-10-06 | acceptée | Schéma 1.79 — le lieu d'un fait, la carte défaussée et la copie |
| [0115](0115-schema-1-80-l-xp-gagnee-ce-tour.md) | 2026-10-06 | acceptée | Schéma 1.80 — l'XP gagnée ce tour |
| [0116](0116-schema-1-81-un-battlefield-ajoute-en-partie.md) | 2026-10-06 | acceptée | Schéma 1.81 — un Battlefield ajouté en partie |
| [0117](0117-schema-1-82-le-lieu-du-tue-et-le-tag-choisi.md) | 2026-10-06 | acceptée | Schéma 1.82 — le lieu du tué, le tag gagné et la fenêtre d'une capacité liée |
| [0118](0118-le-split-se-repartit-en-resolution-et-tue-dans-l-ordre.md) | 2026-10-07 | acceptée | Le Split se répartit en résolution, et le CPU tue dans l'ordre des cibles |
| [0119](0119-schema-1-83-le-lieu-d-un-jeu-et-le-lieu-d-un-retour.md) | 2026-10-07 | acceptée | Schéma 1.83 — le lieu d'un jeu, le lieu d'un retour, et le joueur qui choisit contrôle |
| [0120](0120-schema-1-84-la-liaison-de-pas.md) | 2026-10-08 | acceptée | Schéma 1.84 — la liaison de pas : ce qu'un pas lit d'un pas antérieur qui n'est pas une cible |
| [0121](0121-schema-1-85-la-provenance-des-degats-et-les-replacements.md) | 2026-10-08 | acceptée | Schéma 1.85 — la provenance des dégâts marqués, et le doublement des dégâts reçus |
| [0122](0122-schema-cardast-2-172-la-portee-dun-mot-clef-ignore.md) | 2026-10-08 | acceptée | Schéma CardAst 2.172 — la portée « here » d'un mot-clef ignoré |
| [0123](0123-schema-1-86-la-remise-jusqua-son-usage.md) | 2026-10-08 | acceptée | Schéma 1.86 — la remise retardée qui dure jusqu'à son usage |
| [0124](0124-schema-1-87-un-flow-accorde-au-trash.md) | 2026-10-08 | acceptée | Schéma 1.87 et CardAst 2.173 — un `[Flow]` accordé au Trash, les cartes brûlées notées |
| [0125](0125-cardast-2-174-la-population-dun-lieu-et-le-do-this.md) | 2026-10-08 | acceptée | CardAst 2.174 — la population exacte d'un lieu, et le « *do this* » d'un Reflexive Trigger |
| [0126](0126-schema-1-88-plusieurs-empowerments.md) | 2026-10-08 | acceptée | Schéma 1.88 et CardAst 2.175 — un objet Empowered plusieurs fois, sous permission |
| [0127](0127-schema-1-89-jouer-depuis-le-trash-au-cout-imprime.md) | 2026-10-08 | acceptée | Schéma 1.89 — jouer depuis le Trash au coût imprimé, sous une permission du Board |
| [0128](0128-cardast-2-176-la-zone-d-ou-une-carte-remisee-est-jouee.md) | 2026-10-08 | acceptée | CardAst 2.176 — la zone d'où une carte remisée est jouée |
| [0129](0129-la-lecture-litterale-d-un-sort-rejoue-depuis-la-chain.md) | 2026-10-08 | acceptée | Un sort qui s'ordonne de se rejouer pendant qu'il résout : la lecture littérale (A) |
| [0130](0130-schema-1-90-nommer-en-resolution-memorise-sur-l-instance.md) | 2026-10-08 | acceptée | Schéma 1.90 — nommer en résolution, mémorisé sur l'instance |
| [0131](0131-schema-1-91-le-cout-de-base-d-une-capacite-activee.md) | 2026-10-08 | acceptée | Schéma 1.91 — le coût de base d'une capacité activée, porté par son fait |
| [0132](0132-schema-1-92-la-provenance-d-une-forme-du-geste-de-jeu.md) | 2026-10-08 | acceptée | Schéma 1.92 — la provenance d'une forme du geste de jeu |
| [0133](0133-cardast-2-177-les-instances-de-repeat-et-l-idiome-qui-les-borne.md) | 2026-10-08 | acceptée | CardAst 2.177 — les instances de `[Repeat]` et l'idiome qui les borne |
| [0134](0134-schema-1-93-la-branche-reflexe-d-un-sort.md) | 2026-10-09 | acceptée | Schéma 1.93 — la branche réflexe d'un sort |
| [0135](0135-cardast-2-178-le-declencheur-lie-et-la-disjonction-de-relations.md) | 2026-10-09 | acceptée | CardAst 2.178 — la déclenchée liée à un jeu, et la disjonction de relations sur une cible |
| [0136](0136-schema-1-94-la-creation-remplacee-et-l-identite-d-un-retarde.md) | 2026-10-09 | acceptée | Schéma 1.94 — la création remplacée et l'identité d'un retardé |
| [0137](0137-schema-1-95-jouer-depuis-le-bannissement-et-la-question-a-l-entree.md) | 2026-10-09 | acceptée | Schéma 1.95 — jouer depuis le Bannissement, et la question à l'entrée |
| [0138](0138-schema-1-96-l-epuisement-crie-et-la-retardee-a-n-occurrences.md) | 2026-10-09 | acceptée | Schéma 1.96 — l'épuisement crié, et la retardée à N occurrences |
| [0139](0139-cardast-2-181-deux-faits-nommes-et-trois-lectures-du-cout-dans-l-instruction.md) | 2026-10-09 | acceptée | CardAst 2.181 — deux faits nommés, et trois lectures du coût dans l'instruction |
| [0140](0140-la-revision-rup5-du-reglement-est-installee.md) | 2026-10-10 | acceptée | La révision RUP5 du règlement est installée : ses décalages, ses disparues, trois mots-clefs déclarés |
| [0141](0141-schema-1-97-et-cardast-2-183-un-x-lu-sur-un-autre-mot-clef-et-le-controle-d-avant.md) | 2026-10-10 | acceptée | Schéma 1.97 et CardAst 2.183 — un X lu sur un autre mot-clef, et le contrôle d'avant un Conquer |
| [0142](0142-cardast-2-184-chaque-joueur-nomme-par-un-battlefield-et-le-supertype.md) | 2026-10-10 | acceptée | CardAst 2.184 — chaque joueur nommé par un battlefield, et le supertype d'une population |
| [0143](0143-schema-1-98-et-cardast-2-185-ce-qu-un-pas-note-pour-plus-tard.md) | 2026-10-10 | acceptée | Schéma 1.98 et CardAst 2.185 — ce qu'un pas note pour plus tard |
| [0144](0144-schema-1-99-et-cardast-2-186-un-type-pose-par-un-effet.md) | 2026-10-10 | acceptée | Schéma 1.99 et CardAst 2.186 — un type posé par un effet, et un montant choisi à l'étape 2 |
| [0145](0145-schema-1-100-deploy-et-le-jeton-bomb.md) | 2026-10-10 | acceptée | Schéma 1.100 — `[Deploy]`, et le jeton Bomb compilé une fois depuis le règlement |
| [0146](0146-schema-1-101-et-cardast-2-187-disarm-et-la-might-reduite.md) | 2026-10-11 | acceptée | Schéma 1.101 et CardAst 2.187 — `[Disarm]`, et la Might réduite comme fait |
| [0147](0147-schema-1-102-et-cardast-2-188-show-off-la-note-de-lobjet-montre.md) | 2026-10-11 | acceptée | Schéma 1.102 et CardAst 2.188 — `[Show Off]`, la note de l'objet montré |
| [0148](0148-les-textes-changes-de-rup5.md) | 2026-10-11 | acceptée | Les textes changés de RUP5 : la seconde voie du Combat crie, « ignored » se scinde, le sous-ensemble est maximal, `[Reaction]` le tour suivant |
| [0149](0149-les-nouveaux-choix-se-refont-tous.md) | 2026-10-11 | acceptée | Les nouveaux choix se refont TOUS : « garder » disparaît, aucun choix légal nie l'instruction |
| [0150](0150-schema-1-103-et-cardast-2-189-un-mode-garde-et-le-lot-du-fait.md) | 2026-10-11 | acceptée | Schéma 1.103 et CardAst 2.189 — un mode gardé, le lot du fait et la case de la source |
| [0151](0151-schema-1-104-et-cardast-2-190-des-sources-et-des-comptes.md) | 2026-10-12 | acceptée | Schéma 1.104 et CardAst 2.190 — une troisième source de Bonus Damage, un coût « kill this », un compte noté et un type deviné |
| [0152](0152-schema-1-105-et-cardast-2-191-deux-couts-hors-chain.md) | 2026-10-12 | acceptée | Schéma 1.105 et CardAst 2.191 — un Replacement payé par un Kill une fois par tour, un coût appliqué que le moteur paie |
| [0153](0153-schema-1-106-et-cardast-2-192-un-fait-note-avant-lentree.md) | 2026-10-14 | acceptée | Schéma 1.106 et CardAst 2.192 — un fait noté avant l'entrée, que le lecteur reçoit |
| [0154](0154-cardast-2-193-trois-grammaires-sur-des-mecaniques-pretes.md) | 2026-10-15 | acceptée | CardAst 2.193 — trois grammaires sur des mécaniques prêtes, sans schéma d'état |
| [0155](0155-cardast-2-194-un-acte-d-epuisement-le-move-simultane-et-le-channel-remplace.md) | 2026-10-15 | acceptée | CardAst 2.194 — un acte d'épuisement, le Move simultané et le Channel remplacé, sans schéma d'état |
| [0156](0156-le-rejeu-d-une-carte-une-trajectoire-d-entite.md) | 2026-10-15 | acceptée | Le rejeu d'une carte : une trajectoire d'entité, la sixième nature, index 1.1 |
| [0157](0157-le-filtre-par-mecanique-une-facette-de-l-index.md) | 2026-10-15 | acceptée | Le filtre par mécanique : une facette de l'index, des dimensions fermées, le deck builder seul |
| [0158](0158-le-cpu-refuse-par-defaut-une-reponse-optionnelle-au-resultat-negatif.md) | 2026-10-15 | acceptée | Le CPU refuse par défaut, s'il le peut, une action au résultat négatif |
| [0159](0159-la-phase-3-suit-la-guideline-ia-et-coach.md) | 2026-11-01 | acceptée | La phase 3 de la roadmap suit la guideline de l'IA et du coach ; le BehaviorTree n'est pas construit |
| [0160](0160-le-decoupage-d-une-feature-suit-etape-task-tranche.md) | 2026-11-01 | acceptée — son point « les tasks restent plates » est remplacé par [ADR 0161](0161-une-task-vit-dans-le-dossier-de-son-etape.md) ; ses ⚖️ n°1 (« un livrable sans *et* » sur la tranche) et n°5 (le contenu des vagues) sont remplacés par [ADR 0167](0167-une-task-est-un-service-numerote-dans-sa-vague.md) | Le découpage d'une feature suit étape → task → tranche, l'index se génère, la fiche s'écrit |
| [0161](0161-une-task-vit-dans-le-dossier-de-son-etape.md) | 2026-11-01 | acceptée — la numérotation `task-NNN` des tasks cadrées après le 2026-11-07 est remplacée par [ADR 0167](0167-une-task-est-un-service-numerote-dans-sa-vague.md) (`{vague}.{position}` dans l'étape) | Une task qui porte un en-tête vit dans le dossier de son étape |
| [0162](0162-make-db-analyse-les-decks-qu-il-importe.md) | 2026-11-01 | acceptée | `make db` analyse les decks qu'il importe |
| [0163](0163-la-decision-du-cpu-est-une-chaine-a-quatre-etages-pas-un-arbre.md) | 2026-11-01 | acceptée | La décision du CPU est une chaîne à quatre étages, pas un arbre de comportement |
| [0164](0164-le-plan-d-un-deck-est-une-hypothese-avec-plausibilite.md) | 2026-11-01 | acceptée | Le plan d'un deck est une hypothèse avec plausibilité, pas un profil de poids ni une matrice interpolée |
| [0165](0165-profondeur-1-par-defaut.md) | 2026-11-01 | acceptée | Profondeur 1 par défaut ; une recherche plus profonde n'entre qu'après la confrontation et par une fiche |
| [0166](0166-le-decoupage-de-e1-est-valide-utrecht-en-pause.md) | 2026-11-06 | acceptée | Le découpage de E1 est validé A → D sur ses recommandations, Utrecht-A et Utrecht-B sont en pause |
| [0167](0167-une-task-est-un-service-numerote-dans-sa-vague.md) | 2026-11-07 | acceptée — remplace les ⚖️ n°1 (« un livrable sans *et* » sur la tranche) et n°5 (le contenu des vagues) de l'[ADR 0160](0160-le-decoupage-d-une-feature-suit-etape-task-tranche.md), et le point « la numérotation `task-NNN` reste unique » de l'[ADR 0161](0161-une-task-vit-dans-le-dossier-de-son-etape.md) pour les tasks cadrées après ce jour | Une task est un contrat ou un service avec sa logique, numérotée dans sa vague ; les vagues disent la composition |
| [0168](0168-le-decoupage-de-e2-est-valide-sur-ses-recommandations.md) | 2026-11-08 | acceptée | Le découpage de E2 est validé A → D, ses neuf ⚖️ sur leur recommandation |
| [0169](0169-le-decoupage-de-e3-est-valide-sur-ses-recommandations.md) | 2026-11-10 | acceptée | Le découpage de E3 est validé A → F, ses treize ⚖️ sur leur recommandation |
| [0170](0170-schema-1-107-l-horloge-du-mode-dans-l-etat.md) | 2026-11-10 | acceptée | Schéma 1.107 — l'horloge du mode dans l'état, déclarée et jamais mesurée |
| [0171](0171-play-schema-2-les-variables-derivees-de-e3.md) | 2026-11-10 | acceptée | `Play.schema.json` 2 — les sept variables dérivées de E3, leur case et leur lecteur |
| [0172](0172-scenario-schema-2-la-position-gelee-et-la-bande-de-reference.md) | 2026-11-10 | acceptée | `Scenario.schema.json` 2 — la position gelée et la bande de référence |
| [0173](0173-schema-1-108-la-regle-d-overtime-et-le-fait-de-fin.md) | 2026-11-11 | acceptée | Schéma 1.108 — la règle d'overtime et le fait de fin dans l'horloge |
| [0174](0174-le-balayage-terminal-a-un-budget-de-copies-par-decision-dit-dans-la-trace.md) | 2026-11-11 | acceptée | Le balayage terminal a un budget de copies par décision, dit dans la trace |
| [0175](0175-le-fait-enregistre-est-le-jeu-avec-son-paiement-un-geste-de-rune-n-est-une-decision-pour-personne.md) | 2026-11-11 | acceptée | Le fait enregistré est le jeu avec son paiement ; un geste de rune n'est une décision pour personne |
| [0176](0176-le-decoupage-de-e4-est-valide-sur-ses-recommandations.md) | 2026-11-13 | acceptée | Le découpage de E4 est validé A → F, ses neuf ⚖️ sur leur recommandation |
| [0177](0177-la-5-3-de-e3-se-joue-apres-la-tranche-de-moteur.md) | 2026-11-13 | acceptée | La 5.3 de E3 se joue après la tranche de moteur : aucune position « porte 1 ouverte » honnête n'existe avant |
| [0178](0178-le-chantier-one-piece-est-ouvert-en-parallele-de-la-phase-3-borne-a-e0-e2.md) | 2026-11-14 | acceptée | Le chantier `one-piece` est ouvert en parallèle de la phase 3, borné à E0 → E2 |
| [0179](0179-le-plugin-one-piece-vit-dans-src-plugin-onepiececardgame.md) | 2026-11-14 | acceptée | Le plugin One Piece vit dans `src/Plugin/OnePieceCardGame/` |
| [0180](0180-la-locale-de-reference-d-un-reglement-est-sur-game.md) | 2026-11-14 | acceptée | La locale de référence d'un règlement est sur `game` |
| [0181](0181-la-grammaire-des-renvois-d-un-reglement-appartient-au-plugin.md) | 2026-11-14 | acceptée | La grammaire des renvois d'un règlement appartient au plugin |
| [0182](0182-la-source-des-cartes-one-piece-est-la-liste-officielle-francaise.md) | 2026-11-14 | acceptée | La source des cartes de One Piece Card Game est la liste officielle française |
| [0183](0183-les-numeros-du-reglement-one-piece-s-ecrivent-a-points.md) | 2026-11-14 | acceptée | Les numéros du règlement One Piece s'écrivent à points |
| [0184](0184-ink-panel-n-habille-que-le-plateau-one-piece-en-partie.md) | 2026-11-15 | acceptée | Ink Panel n'habille que le plateau One Piece, en partie |
| [0185](0185-card-legality-porte-restreinte-et-paire-interdite.md) | 2026-11-15 | acceptée | `card_legality` porte « restreinte » et « paire interdite » |
| [0186](0186-le-schema-du-corpus-one-piece-passe-en-1-1.md) | 2026-11-15 | acceptée | Le schéma du corpus One Piece passe en 1.1 |
| [0187](0187-le-brut-one-piece-passe-en-1-1.md) | 2026-11-15 | acceptée | Le brut One Piece passe en 1.1 |
| [0188](0188-le-schema-du-corpus-one-piece-passe-en-1-2.md) | 2026-11-15 | acceptée | Le schéma du corpus One Piece passe en 1.2 |
| [0189](0189-le-catalogue-de-cartes-d-un-jeu-est-un-contrat-optionnel.md) | 2026-11-15 | acceptée | Le catalogue de cartes d'un jeu est un contrat optionnel |
| [0190](0190-make-db-telecharge-les-images-one-piece-en-local.md) | 2026-11-15 | acceptée | `make db` télécharge les images One Piece en local |
| [0191](0191-une-ligne-de-carte-one-piece-par-impression-les-sets-sont-ceux-du-selecteur.md) | 2026-11-15 | acceptée | Une ligne de carte One Piece par impression ; les Sets sont ceux du sélecteur |
| [0192](0192-le-schema-du-corpus-one-piece-passe-en-1-3.md) | 2026-11-15 | acceptée | Le schéma du corpus One Piece passe en 1.3 |
| [0193](0193-e2-one-piece-s-ouvre-sur-le-palier-a-importer-un-deck-et-le-dire-legal.md) | 2026-11-15 | acceptée | E2 de One Piece s'ouvre sur le palier A : importer un deck et le dire légal |
| [0194](0194-la-legalite-d-un-deck-est-un-contrat-optionnel-resolu-par-jeu.md) | 2026-11-15 | acceptée | La légalité d'un deck est un contrat optionnel, résolu par jeu |
| [0195](0195-la-liste-des-cartes-qui-modifient-la-construction-passe-en-1-1.md) | 2026-11-15 | acceptée | La liste des cartes qui modifient la construction passe en 1.1 |
| [0196](0196-le-palier-b-de-e2-one-piece-est-ouvert-un-constructeur-de-deck-propre-au-jeu.md) | 2026-11-15 | acceptée | Le palier B de E2 One Piece est ouvert : un constructeur de deck propre au jeu |
| [0197](0197-le-constructeur-de-deck-d-un-jeu-est-un-contrat-optionnel.md) | 2026-11-15 | acceptée | Le constructeur de deck d'un jeu est un contrat optionnel |
| [0198](0198-le-format-de-liste-one-piece-est-celui-de-onepiecetopdecks.md) | 2026-11-15 | acceptée | Le format de liste One Piece est celui de onepiecetopdecks |
| [0199](0199-les-sets-absents-de-la-liste-francaise-viennent-de-la-liste-officielle-anglaise.md) | 2026-11-15 | acceptée | Les Sets absents de la liste française viennent de la liste officielle anglaise |
| [0200](0200-le-corpus-one-piece-dit-la-langue-d-une-carte.md) | 2026-11-15 | acceptée | Le corpus One Piece dit la langue d'une carte : brut 1.2, normalisé 1.4 |
| [0201](0201-le-dictionnaire-des-mots-clefs-one-piece-porte-la-forme-anglaise.md) | 2026-11-15 | acceptée | Le dictionnaire des mots-clefs One Piece porte la forme anglaise, et l'extracteur lit la langue de la carte |
| [0202](0202-les-schemas-du-corpus-one-piece-lisent-la-liste-anglaise.md) | 2026-11-15 | acceptée | Les schémas du corpus One Piece lisent la liste anglaise : une note à plusieurs liens, l'intitulé `[Trigger]` |
| [0203](0203-le-corpus-one-piece-fusionne-les-deux-listes-le-francais-gagne.md) | 2026-11-15 | acceptée | Le corpus One Piece fusionne les deux listes : le français gagne, brut 1.3, normalisé 1.5 |
| [0204](0204-e3-one-piece-s-ouvre-avant-e4-l-analyse-de-deck-sans-compilateur.md) | 2026-11-15 | acceptée | E3 de One Piece s'ouvre avant E4 : l'analyse de deck, sans compilateur |
| [0205](0205-deckanalyseresult-porte-un-champ-opaque-payloads-pour-un-second-jeu.md) | 2026-11-15 | acceptée | `DeckAnalyseResult` porte un champ opaque `payloads` pour un second jeu |
| [0206](0206-le-compilateur-one-piece-lit-le-texte-anglais-le-francais-est-un-plus.md) | 2026-11-16 | acceptée | Le compilateur One Piece lit le texte anglais, le français est un plus |
| [0207](0207-e4-one-piece-s-ouvre-le-compilateur-du-texte-anglais-palier-a.md) | 2026-11-16 | acceptée | E4 de One Piece s'ouvre : le compilateur du texte anglais, palier A |
| [0208](0208-le-corpus-one-piece-porte-la-face-anglaise-de-chaque-carte.md) | 2026-11-16 | acceptée | Le corpus One Piece porte la face anglaise de chaque carte : brut 1.4, normalisé 1.6 |
| [0209](0209-les-dictionnaires-du-compilateur-one-piece-se-referent-aux-mots-clefs-par-role.md) | 2026-11-16 | acceptée | Les dictionnaires du compilateur One Piece nomment sans forme imprimée, et se réfèrent aux mots-clefs par leur rôle |
| [0210](0210-les-dictionnaires-du-compilateur-one-piece-remis-d-accord-avec-le-schema-et-le-lexique.md) | 2026-11-16 | acceptée | Les dictionnaires du compilateur One Piece remis d'accord avec le schéma et le lexique |
| [0211](0211-le-lexique-du-compilateur-one-piece-porte-les-connecteurs-la-negation-et-les-valeurs.md) | 2026-11-16 | acceptée | Le lexique du compilateur One Piece porte les connecteurs, la négation et les valeurs |
| [0212](0212-le-lexique-du-compilateur-one-piece-porte-la-negation-d-un-predicat-et-les-mots-qui-valent-un-nombre.md) | 2026-11-16 | acceptée | Le lexique du compilateur One Piece porte la négation d'un prédicat, `next`, et les mots qui valent un nombre |
| [0213](0213-l-e2e-de-fermeture-d-une-etape-ne-rejoue-que-les-specs-du-plugin-de-l-etape.md) | 2026-11-16 | acceptée | L'e2e de fermeture d'une étape ne rejoue que les specs du plugin de l'étape |
| [0214](0214-le-schema-cardast-one-piece-monte-en-1-2-une-seule-montee-dix-familles.md) | 2026-11-16 | acceptée | Le schéma `CardAst` de One Piece monte en 1.2 : une seule montée, les familles que le Set témoin a nommées |
| [0215](0215-chaque-carte-one-piece-a-une-ligne-dans-un-registre-suivi-traitee-partielle-ou-non.md) | 2026-11-16 | acceptée | Chaque carte One Piece a une ligne dans un registre suivi : traitée, partielle ou non |
| [0216](0216-le-schema-cardast-one-piece-1-2-permet-les-familles-du-set-temoin.md) | 2026-11-16 | acceptée | Le schéma `CardAst` de One Piece 1.2 permet les familles du Set témoin, avant qu'un parseur les produise |
| [0217](0217-le-lexique-du-compilateur-one-piece-apres-le-schema-1-2.md) | 2026-11-16 | acceptée | Le lexique du compilateur One Piece reçoit les formes du schéma 1.2, et `attack` devient un verbe |
| [0218](0218-le-lexique-du-compilateur-one-piece-apres-le-parseur-de-selecteurs-1-2.md) | 2026-11-16 | acceptée | Le lexique du compilateur One Piece reçoit les formes que le parseur de sélecteurs 1.2 lit en entier |
| [0219](0219-leave-et-also-entrent-dans-le-schema-cardast-one-piece-1-4.md) | 2026-11-16 | acceptée | `leave` et `also` entrent dans le schéma `CardAst` One Piece 1.4 |
| [0220](0220-le-schema-cardast-one-piece-1-5-l-alternative-reprise-et-l-evenement-qui-change-de-zone.md) | 2026-11-16 | acceptée | Le schéma `CardAst` One Piece 1.5 : une anaphore reprend l'alternative, l'événement change de zone |
| [0221](0221-une-forme-longue-qui-dit-la-meme-chose-qu-un-mot-clef-one-piece-se-compile-en-ce-mot-clef.md) | 2026-11-16 | acceptée | Une forme longue qui dit la même chose qu'un mot-clef One Piece se compile en ce mot-clef |
| [0222](0222-le-schema-cardast-one-piece-1-6-la-circonstance-l-exception-et-la-forme-longue.md) | 2026-11-17 | acceptée | Le schéma `CardAst` One Piece 1.6 : la circonstance, l'exception et la forme longue |
| [0223](0223-le-moteur-one-piece-commence-en-draft-sur-les-decks-en-place-pendant-que-l-ast-se-termine.md) | 2026-11-17 | acceptée | Le moteur One Piece commence en Draft, sur les decks en place, pendant que l'AST se termine |
| [0224](0224-le-moteur-one-piece-n-enregistre-pas-un-mouvement-de-don-le-fait-enregistre-est-le-jeu-avec-son-paiement.md) | 2026-11-17 | acceptée | Le moteur One Piece n'enregistre pas un mouvement de DON!! : le fait enregistré est le jeu avec son paiement |
| [0225](0225-le-lexique-du-compilateur-one-piece-1-9-as-active-une-liste-de-noms-et-negate-the-effect-of.md) | 2026-11-17 | acceptée | Le lexique du compilateur One Piece 1.9 : « as active », une liste de trois noms et « negate the effect of » |
| [0226](0226-le-schema-cardast-one-piece-monte-en-1-7-cinq-familles.md) | 2026-11-21 | acceptée | Le schéma `CardAst` de One Piece monte en 1.7 : cinq familles |
| [0227](0227-le-schema-cardast-one-piece-monte-en-1-8.md) | 2026-11-21 | acceptée | Le schéma `CardAst` de One Piece monte en 1.8 |
| [0228](0228-un-complement-entre-virgules-apres-deux-descriptions-one-piece-vaut-pour-les-deux.md) | 2026-11-21 | acceptée | Un complément entre virgules après deux descriptions One Piece vaut pour les deux |
| [0229](0229-un-cout-total-sans-quantite-imprimee-one-piece-le-joueur-choisit-les-cartes.md) | 2026-11-21 | acceptée | « Un coût total de N ou moins » sans quantité imprimée One Piece : le joueur choisit les cartes |
| [0230](0230-les-don-du-terrain-one-piece-comprennent-les-don-donnees.md) | 2026-11-21 | acceptée | « Les DON!! de votre terrain » One Piece comprennent les DON!! données |
| [0231](0231-le-lexique-du-compilateur-one-piece-1-12-your-own-so-that-et-card-s.md) | 2026-11-18 | acceptée | Le lexique du compilateur One Piece 1.12 : « your own », « so that » et « card(s) » ; cinq familles du registre |
| [0232](0232-le-lexique-du-compilateur-one-piece-1-13-less-than-et-attacked.md) | 2026-11-18 | acceptée | Le lexique du compilateur One Piece 1.13 : « less … than » et « attacked » ; quatre familles du registre |
| [0233](0233-le-registre-du-compilateur-one-piece-1-5-will-not-become-active-et-cinq-familles.md) | 2026-11-18 | acceptée | Le registre du compilateur One Piece 1.5 : « will not become active » se lit, cinq familles entrent |
| [0234](0234-le-lexique-du-compilateur-one-piece-1-14-un-filtre-compare-a-un-compte-more-than-et-neuf-familles.md) | 2026-11-18 | acceptée | Le lexique du compilateur One Piece 1.14 : un filtre comparé à un compte, « more … than », neuf familles |
| [0235](0235-le-lexique-du-compilateur-one-piece-1-15-la-puissance-de-base-une-plage-de-puissance-must-et-distinct-selection.md) | 2026-11-18 | acceptée | Le lexique du compilateur One Piece 1.15 : la puissance de base, une plage de puissance, « must », et `distinct_selection` |
| [0236](0236-le-lexique-du-compilateur-one-piece-1-16-removed-est-un-participe-et-deux-familles.md) | 2026-11-18 | acceptée | Le lexique du compilateur One Piece 1.16 : « removed » est un participe, et deux familles |
| [0237](0237-le-lexique-du-compilateur-one-piece-1-17-a-cost-of-number-of-et-quatre-familles.md) | 2026-11-18 | acceptée | Le lexique du compilateur One Piece 1.17 : « a cost of », « number of », et quatre familles |
| [0238](0238-le-lexique-du-compilateur-one-piece-1-18-either-et-deux-familles.md) | 2026-11-18 | acceptée | Le lexique du compilateur One Piece 1.18 : « either », et deux familles |
| [0239](0239-le-lexique-du-compilateur-one-piece-1-19-une-coquille-une-relative-et-deux-familles.md) | 2026-11-18 | acceptée | Le lexique du compilateur One Piece 1.19 : une coquille, une relative, et deux familles |
| [0240](0240-le-lexique-du-compilateur-one-piece-1-20-colors-include-effects-of-et-quatre-familles.md) | 2026-11-18 | acceptée | Le lexique du compilateur One Piece 1.20 : « colors include », « effects of », et quatre familles |
| [0241](0241-le-lexique-du-compilateur-one-piece-1-21-only-have-et-trois-familles.md) | 2026-11-18 | acceptée | Le lexique du compilateur One Piece 1.21 : « only have », et trois familles |
| [0242](0242-le-lexique-du-compilateur-one-piece-1-22-trois-noms-sans-virgule-a-total-of-et-trois-familles.md) | 2026-11-18 | acceptée | Le lexique du compilateur One Piece 1.22 : trois noms sans virgule, « a total of », et trois familles |
| [0243](0243-le-lexique-du-compilateur-one-piece-1-23-le-cout-avant-la-categorie-et-une-famille.md) | 2026-11-18 | acceptée | Le lexique du compilateur One Piece 1.23 : le coût avant la catégorie, et une famille |
| [0244](0244-le-lexique-du-compilateur-one-piece-1-24-a-power-of-et-huit-familles.md) | 2026-11-18 | acceptée | Le lexique du compilateur One Piece 1.24 : « with a power of », et huit familles |
| [0245](0245-le-lexique-du-compilateur-one-piece-1-25-change-the-target-of-the-attack-et-deux-familles.md) | 2026-11-18 | acceptée | Le lexique du compilateur One Piece 1.25 : « change the target of the attack », et deux familles |
| [0246](0246-le-lexique-du-compilateur-one-piece-1-26-monocolored-une-coquille-et-trois-familles.md) | 2026-11-18 | acceptée | Le lexique du compilateur One Piece 1.26 : « monocolored », une coquille, et trois familles |
| [0247](0247-le-registre-du-compilateur-one-piece-1-19-don-moins-x-comme-action-et-une-coquille-d-accolades.md) | 2026-11-18 | acceptée | Le registre du compilateur One Piece 1.19 : « DON!! −X » comme action, et une coquille d'accolades |
| [0248](0248-le-registre-du-compilateur-one-piece-1-20-battles-and-ko-s-lu-et-trois-familles-hors-des-sets-principaux.md) | 2026-11-18 | acceptée | Le registre du compilateur One Piece 1.20 : « battles and K.O.'s » lu, et trois familles hors des Sets principaux |
| [0249](0249-le-registre-du-compilateur-one-piece-1-21-une-precision-imprimee-une-fois-lue.md) | 2026-11-18 | acceptée | Le registre du compilateur One Piece 1.21 : une précision imprimée une fois lue |
| [0250](0250-e5-one-piece-s-ouvre-en-draft-un-moteur-en-memoire-sur-les-quatre-decks-en-place.md) | 2026-11-17 | acceptée | E5 de One Piece s'ouvre en Draft : un moteur en mémoire, sur les quatre decks en place |
| [0251](0251-l-effet-automatique-one-piece-a-cout-don-x-est-facultatif-son-cout-ne-l-est-pas.md) | 2026-11-17 | acceptée | Un effet automatique de One Piece à coût `DON!! −X` est facultatif ; son coût ne l'est pas |
| [0252](0252-une-carte-one-piece-jouee-par-un-effet-ne-paie-pas-son-cout.md) | 2026-11-17 | acceptée | Une carte One Piece jouée par un effet ne paie pas son coût |
| [0253](0253-une-puissance-ou-un-cout-one-piece-imprime-tiret-vaut-zero.md) | 2026-11-17 | acceptée | Une puissance ou un coût One Piece imprimé « - » vaut zéro |
| [0254](0254-play-1-card-one-piece-designe-une-carte-de-toute-categorie.md) | 2026-11-17 | acceptée | « Play 1 card » d'un effet One Piece désigne une carte de toute catégorie |
| [0255](0255-jouer-un-evenement-one-piece-engage-le-cout-de-l-effet-joue-main-ou-counter.md) | 2026-11-17 | acceptée | Jouer un Événement One Piece engage le coût de l'effet joué, `[Main]` ou `[Counter]` |
| [0256](0256-une-carte-one-piece-designee-par-son-seul-nom-se-lit-sur-le-terrain.md) | 2026-11-21 | acceptée | Une carte One Piece désignée par son seul nom se lit sur le terrain |
| [0257](0257-un-effet-one-piece-qui-peut-etre-active-quand-est-une-action-facultative.md) | 2026-11-21 | acceptée | Un effet One Piece qui « peut être activé quand … » est une action facultative |
| [0258](0258-un-compte-de-noms-differents-one-piece-compte-les-noms-la-carte-comprise.md) | 2026-11-21 | acceptée | Un compte de « noms de carte différents » One Piece compte les noms, la carte comprise |
| [0259](0259-deux-actions-liees-par-and-sous-un-si-one-piece-forment-une-seule-clause.md) | 2026-11-21 | acceptée | Deux actions liées par « and » sous un « si » One Piece forment une seule clause |
| [0260](0260-un-degat-de-double-attack-one-piece-est-un-seul-degat-de-deux-remplace-en-entier.md) | 2026-11-21 | acceptée | Le dégât d'une `[Double Attack]` One Piece est un seul dégât de 2, remplacé en entier |
| [0261](0261-une-carte-one-piece-qui-ne-peut-pas-etre-epuisee-ne-peut-ni-attaquer-ni-bloquer.md) | 2026-11-21 | acceptée | Une carte One Piece qui « ne peut pas être épuisée » ne peut ni attaquer ni bloquer |
| [0262](0262-les-seuls-personnages-one-piece-sur-un-terrain-sans-personnage-la-condition-est-fausse.md) | 2026-11-21 | acceptée | « Les seuls Personnages … » One Piece : sur un terrain sans Personnage, la condition est fausse |
| [0263](0263-un-effet-one-piece-dont-le-si-est-faux-n-est-pas-propose.md) | 2026-11-21 | remplacée par ADR 0309 | Un effet One Piece dont le « si » est faux n'est pas proposé |
| [0264](0264-le-cout-d-un-effet-one-piece-se-propose-avant-son-si-qui-se-lit-apres-le-cout.md) | 2026-11-21 | acceptée | Le coût d'un effet One Piece se propose avant son « si », qui se lit après le coût |
| [0265](0265-battles-and-ko-s-one-piece-est-un-seul-evenement-le-ko-par-ce-combat.md) | 2026-11-21 | acceptée | « Battles and K.O.'s » One Piece est un seul événement : le K.O. par ce combat |
| [0266](0266-infliger-ou-subir-un-degat-one-piece-sans-precision-couvre-tout-degat.md) | 2026-11-21 | acceptée | « Infliger » ou « subir un dégât » One Piece, sans précision, couvre tout dégât |
| [0267](0267-l-effet-de-nami-remplace-la-regle-de-defaite-par-deck-vide-one-piece.md) | 2026-11-21 | acceptée | L'effet de Nami remplace la règle de défaite par deck vide One Piece |
| [0268](0268-une-precision-imprimee-une-fois-one-piece-vaut-pour-tous-les-groupes-qu-elle-accompagne.md) | 2026-11-21 | acceptée | Une précision imprimée une fois One Piece vaut pour tous les groupes qu'elle accompagne |
| [0269](0269-instead-dans-une-instruction-one-piece-est-une-variante-pas-un-remplacement.md) | 2026-11-21 | acceptée | « Instead » dans une instruction One Piece est une variante, pas un effet de remplacement |
| [0270](0270-la-reduction-du-cout-pour-jouer-one-piece-porte-sur-le-paiement.md) | 2026-11-21 | acceptée | « The cost of playing … will be reduced » One Piece porte sur le paiement, pas sur le coût de la carte |
| [0271](0271-la-defausse-de-edward-newgate-one-piece-se-paie-a-chaque-attaque.md) | 2026-11-21 | acceptée | « unless your opponent trashes 2 cards … whenever they attack » One Piece se paie à chaque attaque |
| [0272](0272-la-protection-une-fois-par-tour-one-piece-s-applique-d-office.md) | 2026-11-21 | acceptée | « Once per turn, this Character cannot be K.O.'d » One Piece s'applique d'office au premier K.O. |
| [0273](0273-removed-from-the-field-by-your-opponent-one-piece-couvre-les-effets-et-le-combat.md) | 2026-11-21 | acceptée | « removed from the field by your opponent » One Piece couvre les effets adverses et le combat |
| [0274](0274-that-character-de-krieg-one-piece-est-le-personnage-adverse-qui-a-recu-les-don.md) | 2026-11-22 | acceptée | « that Character » de Krieg One Piece est le Personnage adverse qui a reçu les DON!!, et le compte est ce qu'il porte |
| [0275](0275-there-are-no-other-oars-cards-one-piece-regarde-ton-terrain.md) | 2026-11-22 | acceptée | « there are no other [Oars] cards » One Piece regarde ton terrain |
| [0276](0276-you-only-have-characters-one-piece-est-faux-sans-personnage.md) | 2026-11-22 | acceptée | « If you only have Characters … » One Piece est faux sans Personnage, comme l'ADR 0262 |
| [0277](0277-reorganize-them-and-place-them-at-the-top-or-bottom-one-piece-se-fait-carte-par-carte.md) | 2026-11-22 | acceptée | « reorganize them … and place them at the top or bottom of your deck » One Piece se fait carte par carte |
| [0278](0278-le-cout-apres-don-cards-or-characters-one-piece-ne-borne-que-les-personnages.md) | 2026-11-22 | acceptée | « DON!! cards or Characters with a cost of 4 or less » One Piece : le coût ne borne que les Personnages |
| [0279](0279-if-this-character-battles-de-basil-hawkins-one-piece-est-un-declenchement.md) | 2026-11-22 | acceptée | « If this Character battles … » de Basil Hawkins One Piece est un déclenchement, au moment où le combat s'engage |
| [0280](0280-place-them-at-the-top-or-bottom-of-the-deck-in-any-order-one-piece-se-lit-comme-l-adr-0277.md) | 2026-11-22 | acceptée | « place them at the top or bottom of the deck in any order » One Piece se lit comme l'ADR 0277, pour tout nombre de cartes |
| [0281](0281-le-schema-cardast-one-piece-monte-en-1-9.md) | 2026-11-22 | acceptée | Le schéma `CardAst` de One Piece monte en 1.9 |
| [0282](0282-le-registre-et-les-dictionnaires-du-compilateur-one-piece-apres-la-montee-1-9.md) | 2026-11-22 | acceptée | Le registre et les dictionnaires du compilateur One Piece après la montée 1.9 |
| [0283](0283-le-registre-et-les-dictionnaires-du-compilateur-one-piece-apres-la-seconde-part-de-la-montee-1-9.md) | 2026-11-22 | acceptée | Le registre et les dictionnaires du compilateur One Piece après la seconde part de la montée 1.9 |
| [0284](0284-le-registre-et-les-dictionnaires-du-compilateur-one-piece-apres-la-troisieme-part-de-la-montee-1-9.md) | 2026-11-22 | acceptée | Le registre et les dictionnaires du compilateur One Piece après la troisième part de la montée 1.9 |
| [0285](0285-le-registre-et-les-dictionnaires-du-compilateur-one-piece-apres-la-derniere-part-de-la-montee-1-9.md) | 2026-11-22 | acceptée | Le registre et les dictionnaires du compilateur One Piece après la dernière part de la montée 1.9 |
| [0286](0286-le-registre-du-compilateur-one-piece-1-26-les-formes-lisibles-sans-montee.md) | 2026-11-22 | acceptée | Le registre du compilateur One Piece 1.26 : les formes lisibles sans montée |
| [0287](0287-la-faq-officielle-one-piece-n-est-pas-suivie-seul-son-parsing-est-garde-hors-de-git.md) | 2026-11-22 | acceptée | La FAQ officielle One Piece n'est pas suivie : seul son parsing est gardé, hors de git |
| [0290](0290-un-evenement-one-piece-au-cout-d-effet-impayable-reste-offert.md) | 2026-11-22 | acceptée | Un Événement One Piece dont le coût « You may » de l'effet ne peut pas être réglé reste offert |
| [0291](0291-une-somme-sans-up-to-one-piece-demande-au-moins-une-carte.md) | 2026-11-22 | acceptée | Une somme sans « up to » One Piece demande au moins une carte, tant qu'une carte est désignable |
| [0292](0292-une-instruction-differee-one-piece-s-applique-meme-si-la-carte-a-quitte-le-terrain.md) | 2026-11-22 | acceptée | Une instruction différée One Piece s'applique même si la carte a quitté le terrain |
| [0293](0293-une-carte-one-piece-posee-du-deck-en-vie-n-est-pas-revelee.md) | 2026-11-22 | acceptée | Une carte One Piece posée du dessus du deck en Vie n'est pas révélée |
| [0294](0294-le-symbole-de-don-one-piece-devant-un-effet-automatique-est-un-cout-facultatif.md) | 2026-11-22 | acceptée | Le symbole ① One Piece devant un effet automatique est un coût facultatif |
| [0295](0295-deux-joueurs-one-piece-qui-perdent-ensemble-perdent-tous-les-deux-ce-n-est-pas-un-match-nul.md) | 2026-11-22 | acceptée | Deux joueurs One Piece qui perdent au même traitement perdent tous les deux, ce n'est pas un match nul |
| [0296](0296-le-joueur-one-piece-resout-ses-effets-ouverts-ensemble-dans-l-ordre-qu-il-veut.md) | 2026-11-22 | acceptée | Un joueur One Piece résout ses effets ouverts ensemble dans l'ordre qu'il veut, le joueur actif d'abord |
| [0297](0297-all-of-your-characters-gain-one-piece-se-fixe-a-la-resolution.md) | 2026-11-22 | acceptée | « All of your Characters gain … during this turn » One Piece se fixe à la résolution |
| [0298](0298-les-cartes-de-vie-one-piece-s-empilent-dernier-arrive-premier-sorti.md) | 2026-11-22 | acceptée | Les cartes de Vie One Piece s'empilent dernier arrivé, premier sorti |
| [0299](0299-un-declenchement-one-piece-revele-dont-le-cout-est-refuse-va-a-la-defausse.md) | 2026-11-22 | acceptée | Un [Déclenchement] One Piece révélé dont le coût est refusé va à la Défausse |
| [0300](0300-une-duree-one-piece-jusqu-a-la-fin-du-prochain-tour-adverse-tombe-a-la-premiere-phase-de-fin-adverse-qui-vient.md) | 2026-11-22 | acceptée | Une durée One Piece « jusqu'à la fin du prochain tour adverse » tombe à la première phase de Fin adverse qui vient |
| [0301](0301-l-ordre-de-plusieurs-cartes-one-piece-se-donne-dans-un-seul-panneau-valide-une-fois.md) | 2026-11-22 | acceptée | L'ordre de plusieurs cartes One Piece se donne dans un seul panneau, validé une fois |
| [0302](0302-les-cartes-one-piece-defaussees-ensemble-s-empilent-dans-l-ordre-de-leur-selection.md) | 2026-11-22 | acceptée | Les cartes One Piece défaussées ensemble s'empilent dans l'ordre de leur sélection |
| [0303](0303-set-the-power-to-0-one-piece-est-une-baisse-fixe-calculee-a-la-resolution.md) | 2026-11-22 | acceptée | « Set the power to 0 » One Piece est une baisse fixe, calculée à la résolution |
| [0304](0304-un-effet-automatique-one-piece-dont-le-si-de-tete-est-faux-ne-se-declenche-pas.md) | 2026-11-22 | remplacée par ADR 0309 | Un effet automatique One Piece dont le « si » de tête est faux ne se déclenche pas |
| [0305](0305-becomes-the-same-as-your-opponent-s-leader-one-piece-copie-la-puissance-actuelle.md) | 2026-11-22 | acceptée | « Base power becomes the same as your opponent's Leader » One Piece copie la puissance actuelle du Leader |
| [0306](0306-if-this-leader-battles-during-this-turn-one-piece-est-un-fait-deja-arrive.md) | 2026-11-22 | acceptée | « If this Leader battles your opponent's Character during this turn » One Piece est un fait déjà arrivé |
| [0307](0307-brook-one-piece-la-defaite-reportee-a-la-fin-du-tour-est-acquise-quoi-qu-il-arrive.md) | 2026-11-22 | acceptée | Brook `OP15-022` : la défaite reportée à la fin du tour est acquise quoi qu'il arrive |
| [0308](0308-place-2-cards-from-your-hand-at-the-top-or-bottom-one-piece-se-lit-carte-par-carte.md) | 2026-11-22 | acceptée | « Place 2 cards from your hand at the top or bottom of your deck in any order » One Piece se lit carte par carte |
| [0309](0309-un-effet-one-piece-dont-le-si-est-faux-peut-etre-active-son-cout-se-paie-pour-rien.md) | 2026-11-22 | acceptée | Un effet One Piece dont le « si » est faux peut être activé : son coût se paie, rien ne se passe |
| [0310](0310-une-reponse-one-piece-qui-range-des-cartes-est-decrite-par-l-offre-et-verifiee-par-le-moteur.md) | 2026-11-22 | acceptée | Une réponse One Piece qui range des cartes est décrite par l'offre et vérifiée par le moteur, jamais énumérée |
| [0311](0311-les-effets-one-piece-ouverts-ensemble-sont-ceux-d-un-meme-evenement-le-groupe-se-range-a-sa-place-dans-la-file.md) | 2026-11-22 | acceptée | Les effets One Piece ouverts ensemble sont ceux d'un même événement ; leur groupe se range à sa place dans la file |
| [0313](0313-le-lexique-1-31-et-le-registre-1-27-du-compilateur-one-piece-les-reponses-du-22-novembre.md) | 2026-11-22 | acceptée | Le lexique 1.31 et le registre 1.27 du compilateur One Piece : les réponses du 22 novembre |
| [0314](0314-le-corpus-one-piece-prend-a-la-liste-asia-en-les-numeros-qu-aucune-autre-ne-sert.md) | 2026-11-22 | acceptée | Le corpus One Piece prend à la liste asia-en les numéros qu'aucune autre ne sert |
| [0315](0315-une-carte-one-piece-dont-la-seule-impression-francaise-est-illisible-entre-par-sa-base-anglaise.md) | 2026-11-22 | acceptée | Une carte One Piece dont la seule impression française est illisible entre au corpus par sa base anglaise |
| [0316](0316-les-cartes-one-piece-servies-par-la-liste-asia-en-gardent-leurs-propres-sets.md) | 2026-11-22 | acceptée | Les cartes One Piece servies par la liste asia-en gardent leurs propres Sets |
| [0317](0317-le-registre-1-28-du-compilateur-one-piece-les-cartes-entrees-le-22-novembre.md) | 2026-11-22 | acceptée | Le registre 1.28 du compilateur One Piece : les cartes entrées le 22 novembre |
| [0318](0318-lilith-p-118-one-piece-le-cout-apres-la-virgule-borne-les-deux-descriptions.md) | 2026-11-22 | acceptée | Lilith `P-118` : le coût imprimé après la virgule borne les deux descriptions jointes par « or » |
| [0319](0319-fin-de-votre-tour-one-piece-une-fois-par-effet-les-instructions-differees-apres.md) | 2026-11-23 | acceptée | `[Fin de votre tour]` One Piece s'ouvre une fois par effet ; les instructions différées se résolvent après |
| [0320](0320-un-effet-one-piece-qui-renvoie-une-carte-du-terrain-est-saute-devant-une-protection-de-leave.md) | 2026-11-23 | remplacée par ADR 0331 | Un effet One Piece qui renvoie une carte du terrain est sauté devant une protection de `leave` en jeu |
| [0322](0322-l-analyse-de-deck-one-piece-ouvre-les-kpi-qui-lisent-l-effet-compile.md) | 2026-11-22 | acceptée | L'analyse de deck One Piece ouvre les KPI qui lisent l'effet compilé |
| [0323](0323-un-kpi-one-piece-qui-lit-l-effet-compile-dit-non-mesure-sans-artefacts.md) | 2026-11-23 | acceptée | Un KPI One Piece qui lit l'effet compilé dit « non mesuré » sans artefacts |
| [0324](0324-la-condition-d-un-si-one-piece-porte-sur-les-instructions-qui-la-suivent.md) | 2026-11-23 | acceptée | La condition d'un « si » One Piece porte sur les instructions qui la suivent dans l'effet |
| [0325](0325-la-couverture-d-un-deck-one-piece-par-le-moteur-se-lit-dans-son-registre-suivi.md) | 2026-11-23 | acceptée | La couverture d'un deck One Piece par le moteur se lit dans son registre suivi |
| [0326](0326-une-instruction-one-piece-que-l-adversaire-fait-est-la-sienne-il-choisit-et-decide-de-son-may.md) | 2026-11-23 | acceptée | Une instruction One Piece que l'adversaire fait est la sienne : il choisit ce qu'elle désigne et décide de son « may » |
| [0327](0327-choose-a-cost-one-piece-le-joueur-annonce-un-cout-de-0-a-10.md) | 2026-11-23 | acceptée | « Choose a cost » One Piece : le joueur annonce un coût de 0 à 10 |
| [0328](0328-le-kpi-vie-one-piece-lit-le-declenchement-sur-la-face-anglaise.md) | 2026-11-23 | acceptée | Le KPI Vie One Piece lit le [Déclenchement] sur la face anglaise de la carte |
| [0329](0329-une-description-de-carte-one-piece-se-decide-sur-les-caracteristiques-imprimees.md) | 2026-11-23 | acceptée | Une description de carte One Piece se décide sur les caractéristiques imprimées de sa face anglaise |
| [0330](0330-will-not-become-active-one-piece-tombe-a-la-premiere-phase-de-recharge-du-proprietaire.md) | 2026-11-23 | acceptée | « Will not become active in your opponent's next Refresh Phase » One Piece tombe à la première phase de Recharge du propriétaire |
| [0331](0331-une-protection-de-leave-one-piece-s-applique-au-renvoi-comme-au-ko.md) | 2026-11-23 | acceptée | Une protection de `leave` One Piece s'applique au renvoi d'une carte du terrain comme au K.O. |
| [0333](0333-une-description-de-carte-one-piece-lit-le-cout-modifie-par-le-permanent-de-la-carte.md) | 2026-11-23 | acceptée | Une description de carte One Piece lit le coût modifié par l'effet permanent de la carte elle-même |
| [0334](0334-les-effets-permanents-one-piece-sortent-du-total-de-la-defense-par-effet.md) | 2026-11-23 | acceptée | Les effets permanents One Piece sortent du total de la défense par effet |
| [0336](0336-la-valeur-modifiee-d-une-carte-one-piece-ne-se-lit-que-sur-le-terrain.md) | 2026-11-23 | acceptée | La valeur modifiée d'une carte One Piece par son propre permanent ne se lit que sur le terrain |
| [0337](0337-une-carte-one-piece-revelee-sans-demande-est-nommee-par-l-etat-qui-suit-le-fait.md) | 2026-11-23 | acceptée | Une carte One Piece révélée sans demande est nommée par l'état qui suit le fait |
| [0338](0338-un-remplacement-one-piece-applique-une-fois-garde-tous-les-personnages-qui-quittent-ensemble.md) | 2026-11-23 | acceptée | Un remplacement One Piece appliqué une fois garde tous les Personnages qui quittent le terrain ensemble |
| [0341](0341-un-permis-one-piece-de-permanent-est-une-modification-can-jamais-stockee.md) | 2026-11-23 | acceptée | Un permis One Piece de permanent est une modification `can`, jamais stockée |
| [0342](0342-un-melange-one-piece-d-effet-tire-sur-le-generateur-de-la-partie.md) | 2026-11-23 | acceptée | Un mélange One Piece d'effet tire sur le générateur de la partie |
| [0343](0343-un-play-one-piece-de-plusieurs-cartes-pose-la-limite-de-cinq-au-milieu-de-l-instruction.md) | 2026-11-23 | acceptée | Un `play` One Piece de plusieurs cartes pose la limite de cinq au milieu de l'instruction |
| [0344](0344-la-fenetre-one-piece-devient-epuise-s-ouvre-ou-la-carte-passe-de-redressee-a-epuisee.md) | 2026-11-23 | acceptée | La fenêtre One Piece « devient épuisé » s'ouvre où la carte passe de redressée à épuisée |
| [0345](0345-un-remplacement-one-piece-refuse-pour-un-personnage-est-encore-demande-pour-le-suivant.md) | 2026-11-23 | acceptée | Un remplacement One Piece refusé pour un Personnage est encore demandé pour le suivant |
| [0346](0346-le-ko-one-piece-d-un-lieu-est-un-placement-a-la-defausse.md) | 2026-11-23 | acceptée | Le « K.O. » One Piece d'un Lieu est un placement à la Défausse |
| [0347](0347-un-remplacement-one-piece-dont-l-action-est-up-to-1-peut-n-en-designer-aucun.md) | 2026-11-23 | acceptée | Un remplacement One Piece dont l'action est « up to 1 » peut n'en désigner aucun |
| [0348](0348-in-any-order-dans-un-cout-one-piece-laisse-le-joueur-ordonner-toutes-les-cartes-placees.md) | 2026-11-23 | acceptée | « in any order » dans un coût One Piece laisse le joueur ordonner toutes les cartes placées |
| [0349](0349-un-evenement-one-piece-joue-par-un-effet-est-active.md) | 2026-11-23 | acceptée | Un Événement One Piece joué par un effet est activé |
| [0350](0350-une-carte-one-piece-qui-arrive-epuisee-ne-devient-pas-epuisee.md) | 2026-11-23 | acceptée | Une carte One Piece qui arrive épuisée ne « devient » pas épuisée |
| [0351](0351-le-lexique-1-32-du-compilateur-one-piece-trois-formes-lues-sans-montee.md) | 2026-11-23 | acceptée | Le lexique 1.32 du compilateur One Piece : trois formes lues sans montée |
| [0352](0352-le-schema-cardast-one-piece-monte-en-1-10.md) | 2026-11-23 | acceptée | Le schéma `CardAst` de One Piece monte en 1.10 |
| [0353](0353-les-cinq-champs-du-schema-cardast-one-piece-1-10.md) | 2026-11-23 | acceptée | Les cinq champs du schéma `CardAst` One Piece 1.10, leur nom et leur forme |
| [0354](0354-le-registre-et-les-dictionnaires-du-compilateur-one-piece-apres-la-montee-1-10.md) | 2026-11-23 | acceptée | Le registre et les dictionnaires du compilateur One Piece après la montée 1.10 |
| [0355](0355-une-reponse-verifiee-one-piece-peut-exiger-des-cartes.md) | 2026-11-23 | acceptée | Une réponse vérifiée One Piece peut exiger des cartes |
| [0356](0356-un-renvoi-one-piece-a-la-vie-garde-le-dessus-et-la-face-dans-le-ko-en-attente.md) | 2026-11-23 | acceptée | Un renvoi One Piece à la Vie garde le dessus et la face dans le K.O. en attente |
| [0357](0357-une-interdiction-one-piece-faite-au-joueur-est-un-effet-en-cours-sur-ce-joueur.md) | 2026-11-23 | acceptée | Une interdiction One Piece faite au joueur est un effet en cours sur ce joueur |
| [0358](0358-le-moteur-one-piece-lit-les-champs-1-10-par-les-formes-existantes.md) | 2026-11-23 | acceptée | Le moteur One Piece lit les champs 1.10 par les formes qu'il a déjà |
| [0359](0359-le-personnage-sans-proprietaire-d-op13-044-one-piece-est-un-des-votres.md) | 2026-11-23 | acceptée | Le « 1 Character » sans propriétaire d'`OP13-044` (One Piece) est un de vos Personnages |
| [0360](0360-le-js-du-plateau-one-piece-recoit-le-catalogue-entier-de-la-langue-rendue-trous-nommes.md) | 2026-11-24 | acceptée | Le JS du plateau One Piece reçoit le catalogue entier de la langue rendue, trous nommés |
| [0363](0363-le-tampon-de-paiement-one-piece-d-un-humain-vit-dans-une-ligne-en-base-sans-historique.md) | 2026-11-24 | acceptée | Le tampon de paiement One Piece d'un humain vit dans une ligne en base, sans historique |
| [0364](0364-le-moteur-one-piece-sort-du-draft-par-les-contrats-du-core-un-snapshot-par-fait-e6-s-ouvre.md) | 2026-11-23 | acceptée | Le moteur One Piece sort du Draft par les contrats du Core, un snapshot par fait ; E6 s'ouvre, une task par action |
| [0365](0365-un-snapshot-one-piece-porte-l-etat-tel-quel-les-mouvements-sont-servis-a-cote.md) | 2026-11-23 | acceptée | Un snapshot One Piece porte l'état tel quel ; les mouvements à animer sont servis à côté, jamais stockés |
| [0366](0366-le-contrat-d-etat-one-piece-1-0-garde-outcomes-revealed-et-number-et-nomme-la-version-des-artefacts.md) | 2026-11-23 | acceptée | Le contrat d'état One Piece 1.0 garde `outcomes`, `revealed` et `number`, et chaque snapshot nomme la version des artefacts `CardAst` |
| [0367](0367-la-fenetre-one-piece-deals-damage-s-ouvre-au-dernier-degat-d-une-double-attaque.md) | 2026-11-23 | acceptée | La fenêtre One Piece « deals damage to your opponent's Life » s'ouvre au dernier dégât d'une `[Double attaque]` |
| [0368](0368-un-ko-one-piece-paye-comme-cout-est-un-ko.md) | 2026-11-23 | acceptée | Un K.O. One Piece payé comme coût est un K.O. |
| [0369](0369-la-mise-en-place-one-piece-s-ecrit-en-trois-snapshots-la-clef-artefacts-porte-le-numero-du-schema.md) | 2026-11-23 | acceptée | La mise en place One Piece s'écrit en trois snapshots ; la clef `artefacts` porte le numéro du schéma ; la route accepte CPU contre CPU |
| [0370](0370-le-plateau-one-piece-est-traduit-en-anglais-et-en-francais-comme-son-journal.md) | 2026-11-24 | acceptée | Le plateau One Piece est traduit en anglais et en français, comme son journal |
| [0371](0371-le-journal-leger-one-piece-s-ecrit-en-phrases-a-gabarit-facon-cucumber.md) | 2026-11-23 | acceptée | Le journal léger One Piece s'écrit en phrases à gabarit, façon Cucumber |
| [0372](0372-un-enchainement-de-phases-one-piece-ecrit-un-snapshot-le-compteur-de-hasard-du-cpu-vit-dans-l-etat.md) | 2026-11-24 | acceptée | Un enchaînement de phases One Piece écrit un seul snapshot ; le compteur de hasard du siège CPU vit dans l'état |
| [0373](0373-la-carte-en-cours-de-paiement-one-piece-reste-cachee-a-l-adversaire-jusqu-au-paiement.md) | 2026-11-25 | acceptée | La carte en cours de paiement One Piece reste cachée à l'adversaire jusqu'au paiement |
| [0374](0374-le-sujet-d-une-ligne-du-journal-one-piece-est-le-nom-du-siege.md) | 2026-11-24 | acceptée | Le sujet d'une ligne du journal One Piece est le nom du siège, et la mise en place a neuf gabarits |
| [0375](0375-le-plateau-one-piece-joue-un-pas-servi-puis-repose-le-rang-par-son-rendu-direct.md) | 2026-11-24 | acceptée | Le plateau One Piece joue un pas servi, puis repose le rang par son rendu direct |
| [0384](0384-une-attaque-one-piece-se-vise-puis-se-valide-a-l-ecran-les-cibles-sont-servies-avec-l-offre.md) | 2026-11-25 | acceptée | Une attaque One Piece se vise puis se valide à l'écran : les cibles sont servies avec l'offre |
| [0387](0387-le-bouton-du-journal-one-piece-est-traduit-par-le-plateau-sans-editer-l-epreuve.md) | 2026-11-25 | acceptée | Le bouton du journal One Piece est traduit par le plateau, sans éditer l'épreuve |
| [0419](0419-le-plateau-one-piece-se-monte-par-la-manipulation-des-cartes-d-abord-les-effets-en-dernier.md) | 2026-11-25 | acceptée | Le plateau One Piece se monte par la manipulation des cartes d'abord, les effets en dernier |
| [0420](0420-une-carte-one-piece-qui-demande-une-action-quand-elle-est-jouee-se-traite-dans-le-panneau.md) | 2026-11-25 | acceptée | Une carte One Piece qui demande une action quand elle est jouée se traite dans le panneau |
| [0423](0423-l-epreuve-one-piece-emule-un-serveur-le-plateau-n-anime-un-fait-qu-apres-la-reponse-du-serveur.md) | 2026-11-25 | acceptée | L'épreuve One Piece émule un serveur : le plateau n'anime un fait qu'après la réponse du serveur |
| [0424](0424-une-carte-one-piece-se-paie-par-deux-chemins-incliner-ses-don-puis-jouer-ou-jouer-puis-payer-dans-le-panneau.md) | 2026-11-25 | acceptée | Une carte One Piece se paie par deux chemins : incliner ses DON!! puis jouer, ou jouer puis payer dans le panneau |
| [0425](0425-la-concession-passe-par-une-route-du-core-utilisable-a-tout-moment.md) | 2026-11-26 | acceptée | La concession passe par une route du Core, utilisable à tout moment |
| [0426](0426-le-journal-one-piece-sert-ses-six-dernieres-lignes-et-le-reste-a-la-demande-quand-le-joueur-remonte.md) | 2026-11-26 | acceptée | Le journal One Piece sert ses six dernières lignes et le reste à la demande, quand le joueur remonte |
| [0427](0427-le-tampon-de-paiement-one-piece-s-ouvre-aussi-au-contre-par-un-evenement.md) | 2026-11-26 | acceptée | Le tampon de paiement One Piece s'ouvre aussi au contre par un Événement |
| [0428](0428-un-contre-one-piece-se-joue-au-double-clic-et-va-directement-a-la-carte-attaquee.md) | 2026-11-26 | acceptée | Un contre One Piece se joue au double clic et va directement à la carte attaquée |
| [0429](0429-le-sixieme-personnage-one-piece-est-montre-dans-le-panneau-aux-deux-joueurs-pendant-qu-on-demande-la-defausse.md) | 2026-11-26 | acceptée | Le sixième Personnage One Piece est montré dans le panneau aux deux joueurs pendant qu'on demande la défausse |
| [0430](0430-un-combat-one-piece-sans-blocage-ni-contre-offerts-est-servi-comme-les-autres.md) | 2026-11-26 | acceptée | Un combat One Piece sans blocage ni contre offerts est servi comme les autres |
| [0431](0431-le-journal-one-piece-ecrit-le-degat-puis-le-declenchement-active.md) | 2026-11-26 | acceptée | Le journal One Piece écrit le dégât, puis le [Déclenchement] activé |
| [0432](0432-le-journal-one-piece-donne-les-puissances-de-chaque-combat.md) | 2026-11-26 | acceptée | Le journal One Piece donne les puissances de chaque combat |
| [0433](0433-une-carte-one-piece-porte-le-meme-nom-dans-le-panneau-et-dans-le-journal-dans-la-langue-de-la-page.md) | 2026-11-26 | acceptée | Une carte One Piece porte le même nom dans le panneau et dans le journal, dans la langue de la page |
| [0434](0434-sur-le-plateau-one-piece-echap-refuse-et-entree-accepte.md) | 2026-11-26 | acceptée | Sur le plateau One Piece, Échap refuse et Entrée accepte |
| [0435](0435-les-don-one-piece-inclinees-d-avance-se-voient-des-deux-joueurs-durent-la-phase-principale-et-paient-les-premieres.md) | 2026-11-26 | acceptée | Les DON!! One Piece inclinées d'avance se voient des deux joueurs, durent la phase Principale, et les premières inclinées paient |
| [0446](0446-un-evenement-one-piece-dont-l-effet-n-applique-rien-ne-montre-rien-de-plus-a-l-ecran.md) | 2026-11-26 | acceptée | Un Événement One Piece dont l'effet n'applique rien ne montre rien de plus à l'écran |
| [0447](0447-le-panneau-one-piece-etiquette-un-evenement-et-un-contre-par-leur-genre-seul.md) | 2026-11-26 | acceptée | Le panneau One Piece étiquette un Événement et un Contre par leur genre seul |
| [0448](0448-un-evenement-one-piece-a-cout-d-effet-se-joue-dans-le-panneau-qui-demande-ensuite-de-completer-le-cout.md) | 2026-11-26 | acceptée | Un Événement One Piece à coût d'effet se joue dans le panneau, qui demande ensuite de compléter le coût |
| [0449](0449-la-puissance-changee-par-un-contre-d-evenement-one-piece-est-posee-sans-animation-jusqu-aux-effets-servis.md) | 2026-11-26 | acceptée | La puissance changée par un Contre d'Événement One Piece est posée sans animation jusqu'aux effets servis |
| [0450](0450-cinq-reponses-de-raulnet-sur-le-contre-paye-au-tampon-et-le-combat-direct-one-piece-l-ecrit-tient.md) | 2026-11-26 | acceptée | Cinq réponses de Raulnet sur le contre payé au tampon et le combat direct One Piece : l'écrit tient |
| [0451](0451-sept-reponses-de-raulnet-sur-incliner-ses-don-a-l-ecran-et-le-sixieme-personnage-one-piece-l-ecrit-tient.md) | 2026-11-26 | acceptée | Sept réponses de Raulnet sur incliner ses DON!! à l'écran et le sixième Personnage One Piece : l'écrit tient |
| [0452](0452-le-journal-one-piece-redit-les-puissances-a-l-echec-d-une-attaque-et-ecrit-le-degat-du-coup-final.md) | 2026-11-27 | acceptée | Le journal One Piece redit les puissances à l'échec d'une attaque et écrit le dégât du coup final |
| [0453](0453-trois-reponses-de-raulnet-sur-le-contre-one-piece-a-l-ecran-l-ecrit-tient.md) | 2026-11-27 | acceptée | Trois réponses de Raulnet sur le contre One Piece à l'écran : l'écrit tient |
| [0454](0454-quatre-reponses-de-raulnet-sur-les-cartes-deplacees-par-un-effet-one-piece-la-carte-revelee-par-une-recherche-se-montre.md) | 2026-11-28 | acceptée | Quatre réponses de Raulnet sur les cartes déplacées par un effet One Piece : la carte révélée par une recherche se montre |
| [0455](0455-trois-reponses-de-raulnet-sur-l-effet-joue-a-l-ecran-one-piece-le-panneau-ecrit-le-texte-de-l-effet.md) | 2026-11-28 | acceptée | Trois réponses de Raulnet sur l'effet joué à l'écran One Piece : le panneau écrit le texte de l'effet |
| [0456](0456-six-reponses-de-raulnet-sur-les-etats-et-les-valeurs-poses-par-un-effet-one-piece-la-ligne-ecrit-la-duree.md) | 2026-11-29 | acceptée | Six réponses de Raulnet sur les états et les valeurs posés par un effet One Piece : la ligne écrit la durée |
| [0457](0457-trois-reponses-de-raulnet-sur-les-cartes-deplacees-par-un-effet-a-l-ecran-one-piece-le-reveal-dit-d-ou-part-la-carte-et-ou-elle-va.md) | 2026-11-29 | acceptée | Trois réponses de Raulnet sur les cartes déplacées par un effet à l'écran One Piece : le `reveal` dit d'où part la carte et où elle va |
| [0458](0458-deux-reponses-de-raulnet-sur-le-texte-de-l-effet-au-panneau-one-piece-le-texte-entier-ses-mots-clefs-en-pastilles.md) | 2026-11-29 | acceptée | Deux réponses de Raulnet sur le texte de l'effet au panneau One Piece : le texte entier, ses mots-clefs en pastilles |
| [0459](0459-un-test-libere-dans-teardown-tout-ce-qu-il-tient-et-le-recree-dans-setup.md) | 2026-11-29 | acceptée | Un test libère dans `tearDown` tout ce qu'il tient, et le recrée dans `setUp` |
| [0460](0460-trois-reponses-de-raulnet-sur-les-dos-le-mulligan-et-le-bouton-games-du-plateau-one-piece.md) | 2026-11-29 | acceptée | Trois réponses de Raulnet sur les dos, le mulligan et le bouton « Games » du plateau One Piece |
| [0461](0461-le-detail-d-une-carte-du-plateau-one-piece-le-survol-au-panneau-et-le-clic-droit-qui-ouvre-une-fenetre-au-centre.md) | 2026-11-29 | acceptée | Le détail d'une carte du plateau One Piece : le survol au panneau, et le clic droit qui ouvre une fenêtre au centre |
| [0462](0462-une-partie-one-piece-est-nulle-quand-les-deux-joueurs-passent-leur-tour-trois-fois-de-suite.md) | 2026-11-29 | acceptée | Une partie One Piece est nulle quand les deux joueurs passent leur tour trois fois de suite |
| [0463](0463-trois-reponses-de-raulnet-sur-la-partie-nulle-one-piece-une-don-donnee-ne-compte-pas-un-compte-commun-le-compte-montre.md) | 2026-11-29 | acceptée | Trois réponses de Raulnet sur la partie nulle One Piece : une DON!! donnée ne compte pas, un compte commun, le compte montré |
| [0464](0464-deux-reponses-de-raulnet-sur-le-detail-d-une-carte-en-fenetre-one-piece-la-carte-a-sa-hauteur-maximale-un-menu-sans-contour.md) | 2026-11-29 | acceptée — son point 1 est remplacé par l'ADR 0465 | Deux réponses de Raulnet sur le détail d'une carte en fenêtre One Piece : la carte à sa hauteur maximale, un menu sans contour |
| [0465](0465-la-fenetre-de-detail-one-piece-la-carte-a-300-px-a-gauche-le-texte-a-droite-le-retour-aux-parties-en-premier-fleche-a-gauche.md) | 2026-11-29 | acceptée — remplace le point 1 de l'ADR 0464 | La fenêtre de détail One Piece : la carte à 300 px à gauche, le texte à droite ; le retour aux parties en premier, flèche à gauche |
| [0466](0466-le-teardown-s-ecrit-dans-chaque-classe-de-test.md) | 2026-11-29 | remplacée par ADR-0468 | Le `tearDown` s'écrit dans chaque classe de test |
| [0467](0467-un-test-unitaire-ne-partage-aucune-valeur-avec-un-autre.md) | 2026-11-29 | acceptée | Un test unitaire ne partage aucune valeur avec un autre |
| [0468](0468-le-teardown-par-classe-est-abandonne-les-releves-des-parties-simulees-s-ecrivent-dans-un-json-compare-a-la-fin.md) | 2026-11-30 | acceptée | Le `tearDown` par classe est abandonné ; les relevés des parties simulées s'écrivent dans un JSON, comparé à la fin |
| [0469](0469-quatre-reponses-de-raulnet-sur-la-partie-nulle-one-piece-et-une-action-qui-remet-le-compte-des-tours-passes-a-zero.md) | 2026-11-30 | acceptée — complète l'ADR 0463 | Quatre réponses de Raulnet sur la partie nulle One Piece, et une action qui remet le compte des tours passés à zéro |
| [0470](0470-la-fenetre-de-detail-one-piece-la-carte-a-30-pour-cent-de-la-hauteur-le-texte-toujours-a-droite-le-menu-au-trait-fin.md) | 2026-11-30 | acceptée — remplace le point 1 de l'ADR 0465 | La fenêtre de détail One Piece : la carte à 30 % de la hauteur, le texte toujours à droite, le menu au trait fin |
| [0471](0471-trois-reponses-de-raulnet-sur-la-fenetre-de-detail-one-piece-l-ecran-etroit-laisse-le-jeton-du-trait-garde-le-texte-suit-la-hauteur.md) | 2026-11-30 | acceptée | Trois réponses de Raulnet sur la fenêtre de détail One Piece : l'écran étroit laissé, le jeton du trait gardé, le texte suit la hauteur |
| [0472](0472-quatre-reponses-de-raulnet-sur-les-tours-passes-a-l-ecran-one-piece-la-part-de-chacun-le-bouton-pres-de-la-fin-de-phase-je-continue.md) | 2026-11-30 | acceptée | Quatre réponses de Raulnet sur les tours passés à l'écran One Piece : la part de chacun, le bouton près de la fin de phase, « Je continue » |
| [0474](0474-deux-reponses-de-raulnet-sur-la-fenetre-de-detail-one-piece-la-croissance-amortie-de-moitie-l-en-tete-grandit-aussi.md) | 2026-11-30 | acceptée | Deux réponses de Raulnet sur la fenêtre de détail One Piece : la croissance amortie de moitié, l'en-tête grandit aussi |
| [0475](0475-deux-reponses-de-raulnet-sur-la-mesure-de-cloture-one-piece-le-rang-qui-ne-pose-qu-une-demande-est-servi-par-une-liste-vide-le-genre-du-garde-se-lit-dans-les-etats.md) | 2026-11-30 | acceptée | Deux réponses de Raulnet sur la mesure de clôture One Piece : le rang qui ne pose qu'une demande est servi par une liste vide, le genre du garde se lit dans les états |
| [0476](0476-les-familles-de-rangs-partial-que-la-mesure-de-cloture-one-piece-nomme-s-ouvrent-toutes-dans-l-ordre-du-compte.md) | 2026-11-30 | acceptée | Les familles de rangs `partial` que la mesure de clôture One Piece nomme s'ouvrent toutes, dans l'ordre du compte |
| [0477](0477-l-etape-du-combat-franchie-est-servie-par-un-genre-de-mouvement-nouveau-battle-step-one-piece.md) | 2026-11-30 | acceptée | L'étape du combat franchie est servie par un genre de mouvement nouveau, `battle_step` (One Piece) |
| [0478](0478-le-static-setupgames-corpus-reste-comme-exception-nommee-et-le-garde-des-static-de-donnee-entre.md) | 2026-11-30 | acceptée | Le `static` `SetupGames::$corpus` reste, comme exception nommée ; le garde des `static` de donnée entre |
| [0479](0479-defausser-n-cartes-de-sa-main-par-un-effet-se-designe-dans-la-fenetre-de-defausse-one-piece.md) | 2026-11-30 | acceptée | Défausser N cartes de sa main par un effet se désigne dans la fenêtre de défausse (One Piece) |
| [0480](0480-le-bouton-d-une-option-d-effet-porte-le-texte-de-cette-option-servi-par-la-projection-one-piece.md) | 2026-11-30 | acceptée | Le bouton d'une option d'effet porte le texte de cette option, servi par la projection (One Piece) |
| [0481](0481-trois-reponses-de-raulnet-sur-la-remise-a-zero-du-compte-des-tours-passes-one-piece.md) | 2026-11-30 | acceptée | Trois réponses de Raulnet sur la remise à zéro du compte des tours passés (One Piece) |
| [0482](0482-les-espacements-de-la-fenetre-d-une-carte-grandissent-avec-l-ecran-comme-son-texte-one-piece.md) | 2026-11-30 | acceptée | Les espacements de la fenêtre d'une carte grandissent avec l'écran, comme son texte (One Piece) |
| [0483](0483-trois-reponses-de-raulnet-sur-les-tours-passes-a-l-ecran-un-seul-avertissement-je-continue-plein-la-nulle-de-l-e2e-sur-un-plateau-monte-one-piece.md) | 2026-11-30 | acceptée | Trois réponses de Raulnet sur les tours passés à l'écran : un seul avertissement, « Je continue » plein, la nulle de l'e2e sur un plateau monté (One Piece) |
| [0484](0484-six-reponses-de-raulnet-sur-le-cout-d-un-effet-paye-par-un-humain-one-piece.md) | 2026-11-30 | acceptée | Six réponses de Raulnet sur le coût d'un effet payé par un humain (One Piece) |
| [0485](0485-trois-reponses-de-raulnet-sur-la-fenetre-de-consultation-une-seule-fenetre-la-carte-non-dessinee-posee-la-destination-ecrite-one-piece.md) | 2026-11-30 | acceptée | Trois réponses de Raulnet sur la fenêtre de consultation : une seule fenêtre, la carte non dessinée posée, la destination écrite (One Piece) |
| [0486](0486-cinq-reponses-de-raulnet-sur-les-remplacements-et-la-protection-qui-joue-one-piece.md) | 2026-11-30 | acceptée | Cinq réponses de Raulnet sur les remplacements et la protection qui joue (One Piece) |
| [0487](0487-trois-reponses-de-raulnet-sur-l-activation-et-le-cout-a-l-ecran-le-menu-de-la-carte-le-menu-de-la-don-pay-one-piece.md) | 2026-11-30 | acceptée | Trois réponses de Raulnet sur l'activation et le coût à l'écran : le menu de la carte, le menu de la DON!!, « Pay ①? » (One Piece) |
| [0488](0488-trois-reponses-de-raulnet-sur-la-duree-ecrite-au-journal-et-ses-six-libelles-valides-one-piece.md) | 2026-11-30 | acceptée | Trois réponses de Raulnet sur la durée écrite au journal, et ses six libellés validés (One Piece) |
| [0489](0489-trois-reponses-de-raulnet-sur-les-mots-clefs-en-pastilles-partout-barrees-quand-le-texte-est-annule-le-seuil-de-don-en-multiplication-one-piece.md) | 2026-11-30 | acceptée | Trois réponses de Raulnet sur les mots-clefs en pastilles : partout, barrées quand le texte est annulé, le seuil de DON!! en « × » (One Piece) |
| [0490](0490-trois-reponses-de-raulnet-sur-les-don-par-effet-a-l-ecran-le-seuil-atteint-s-illumine-la-languette-descend-la-don-redressee-devant-les-epuisees-one-piece.md) | 2026-11-30 | acceptée | Trois réponses de Raulnet sur les DON!! par effet à l'écran : le seuil atteint s'illumine, la languette descend, la DON!! redressée devant les épuisées (One Piece) |
| [0491](0491-trois-reponses-de-raulnet-sur-les-remplacements-a-l-ecran-le-demi-trajet-anime-par-le-plateau-le-verdict-protege-le-degat-remplace-one-piece.md) | 2026-11-30 | acceptée | Trois réponses de Raulnet sur les remplacements à l'écran : le demi-trajet animé par le plateau, le verdict « Protégé », le dégât remplacé (One Piece) |
| [0492](0492-un-scenario-e2e-part-d-un-snapshot-enregistre-en-fixture-cree-par-une-partie-reelle-il-ne-rejoue-pas-la-partie.md) | 2026-12-02 | acceptée | Un scénario e2e part d'un snapshot enregistré en fixture, créé par une partie réelle ; il ne rejoue pas la partie |
| [0493](0493-une-partie-one-piece-se-cree-sous-une-graine-nulle-avec-des-pioches-declarees-pour-les-fixtures-des-tests.md) | 2026-12-02 | acceptée | Une partie One Piece se crée sous une graine nulle, avec des pioches déclarées, pour les fixtures des tests |
| [0494](0494-les-scenarios-e2e-reviennent-par-retour-arriere-a-un-point-d-une-partie-de-fixture-partagee-un-minimum-de-snapshots.md) | 2026-12-02 | acceptée | Les scénarios e2e reviennent par retour arrière à un point d'une partie de fixture partagée : un minimum de snapshots |
| [0495](0495-la-graine-nulle-one-piece-est-null-contrat-d-etat-1-2-et-rng-seed-nullable-dans-le-core.md) | 2026-12-01 | acceptée | La graine nulle One Piece est `null` : contrat d'état 1.2 et `rng_seed` nullable dans le Core ; les cinq réponses de la fiche E5/5.4 |
| [0496](0496-un-effet-refuse-s-illumine-au-panneau-one-piece-les-rangs-partial-des-parties-humain-contre-cpu-vont-a-une-task-moteur.md) | 2026-12-01 | acceptée | Un effet refusé s'illumine au panneau One Piece ; les rangs `partial` des parties humain contre CPU vont à une task moteur |
| [0497](0497-un-ordre-declare-peut-ne-fixer-que-le-dessus-du-deck-behaviour-garde-un-comportement-offert-la-task-242-releve-d-abord-les-reponses-cpu-apres-le-point.md) | 2026-12-02 | acceptée | Un ordre déclaré peut ne fixer que le dessus du deck ; `behaviour` garde un comportement offert ; la task 242 relève d'abord les réponses CPU attendues après le point |
| [0498](0498-une-partie-de-fixture-one-piece-porte-sa-declaration-le-serveur-de-l-e2e-la-relit.md) | 2026-12-02 | acceptée — amende la réponse 3 de l'[ADR 0495](0495-la-graine-nulle-one-piece-est-null-contrat-d-etat-1-2-et-rng-seed-nullable-dans-le-core.md) | Une partie de fixture One Piece porte sa déclaration, et le serveur de l'e2e la relit |
| [0499](0499-l-e2e-one-piece-ne-joue-qu-une-partie-en-entier-tout-le-reste-part-d-un-snapshot.md) | 2026-12-02 | acceptée | L'e2e ne joue qu'une partie en entier ; tout le reste part d'un snapshot |
| [0500](0500-la-partie-e2e-jouee-en-entier-part-d-une-graine-dediee-du-mulligan-a-la-victoire-son-nombre-de-tours-borne.md) | 2026-12-02 | acceptée — précise l'[ADR 0499](0499-l-e2e-one-piece-ne-joue-qu-une-partie-en-entier-tout-le-reste-part-d-un-snapshot.md) | La partie e2e jouée en entier part d'une graine dédiée, du mulligan à la victoire, son nombre de tours borné |
| [0501](0501-la-partie-e2e-entiere-deux-sieges-cpu-deux-decks-definis-une-graine-moins-de-quinze-tours-par-joueur.md) | 2026-12-02 | acceptée — précise l'[ADR 0500](0500-la-partie-e2e-jouee-en-entier-part-d-une-graine-dediee-du-mulligan-a-la-victoire-son-nombre-de-tours-borne.md) | La partie e2e entière : deux sièges CPU, deux decks définis, une graine, moins de quinze tours par joueur |
| [0502](0502-le-corpus-cyberpunk-recupere-toutes-les-versions-d-une-carte-vf-et-vo.md) | 2026-12-02 | acceptée | Le corpus Cyberpunk récupère toutes les versions d'une carte, VF et VO |
| [0503](0503-les-mots-clefs-d-une-carte-cyberpunk-se-lisent-dans-son-texte-anglais-le-champ-keywords-de-la-source-est-vide.md) | 2026-12-02 | acceptée | Les mots-clefs d'une carte Cyberpunk se lisent dans son texte anglais : le champ `keywords` de la source est vide |
| [0504](0504-tout-terme-entre-accolades-d-une-carte-cyberpunk-est-un-mot-clef.md) | 2026-12-02 | acceptée — précise l'[ADR 0503](0503-les-mots-clefs-d-une-carte-cyberpunk-se-lisent-dans-son-texte-anglais-le-champ-keywords-de-la-source-est-vide.md) | Tout terme entre accolades d'une carte Cyberpunk est un mot-clef |
| [0505](0505-une-suite-declaree-par-partie-de-fixture-la-copie-d-une-fixture-passe-par-une-porte-reservee-a-l-e2e.md) | 2026-12-02 | acceptée | Une suite déclarée par partie de fixture ; la copie d'une fixture passe par une porte réservée à l'e2e |
| [0506](0506-la-reponse-de-l-api-cyberpunk-est-gardee-en-cache-gitignore-une-option-refresh-l-ecrase.md) | 2026-12-02 | acceptée | La réponse de l'API Cyberpunk est gardée en cache gitignoré ; une option `refresh` l'écrase |
| [0507](0507-quatre-reponses-sur-le-corpus-cyberpunk-spend-nom-francais-absent-rarete-sets-beta.md) | 2026-12-02 | acceptée | Quatre réponses sur le corpus Cyberpunk : `{Spend}`, le nom français absent, la rareté, les Sets Beta |
| [0508](0508-task-242-un-point-une-session-la-porte-par-le-nom-de-la-base-la-regeneration-a-la-main-la-tranche-2-d-un-coup.md) | 2026-12-02 | acceptée — amende l'[ADR 0494](0494-les-scenarios-e2e-reviennent-par-retour-arriere-a-un-point-d-une-partie-de-fixture-partagee-un-minimum-de-snapshots.md) | Task 242 : un point est une session, la porte se réserve par le nom de la base, les fixtures se régénèrent à la main, la tranche 2 se fait d'un coup |
| [0509](0509-une-carte-cyberpunk-a-une-impression-par-defaut-et-des-variantes-son-origin-id-est-le-numero-de-collection.md) | 2026-12-02 | acceptée | Une carte Cyberpunk a une impression par défaut et des variantes ; son `originId` est le numéro de collection, pas l'identifiant d'impression |
| [0510](0510-l-origin-id-d-une-impression-cyberpunk-porte-son-set-et-son-numero-de-collection-le-numero-reste-sur-cardcyberpunk.md) | 2026-12-02 | acceptée — précise l'[ADR 0509](0509-une-carte-cyberpunk-a-une-impression-par-defaut-et-des-variantes-son-origin-id-est-le-numero-de-collection.md) | L'`originId` d'une impression Cyberpunk porte son Set et son numéro de collection ; le numéro seul reste sur `CardCyberpunk` |
| [0511](0511-les-classifications-d-une-carte-cyberpunk-sont-importees-en-base.md) | 2026-12-02 | acceptée | Les classifications d'une carte Cyberpunk sont importées en base |
| [0512](0512-classification-recoit-un-game-id-chaque-jeu-a-son-vocabulaire.md) | 2026-12-02 | acceptée | `classification` reçoit un `game_id` : chaque jeu a son vocabulaire |
| [0513](0513-le-reglement-cyberpunk-recoit-son-parseur-et-revient-en-base.md) | 2026-12-03 | acceptée | Le règlement Cyberpunk reçoit son parseur et revient en base |
| [0514](0514-la-langue-choisie-tient-sur-tout-le-site-retenue-en-session.md) | 2026-12-03 | acceptée | La langue choisie tient sur tout le site, retenue en session |
| [0515](0515-le-selecteur-de-langue-est-dans-la-barre-d-outils-du-plateau.md) | 2026-12-03 | acceptée | Le sélecteur de langue est dans la barre d'outils du plateau |
| [0516](0516-cyberpunk-e2-s-ouvre-le-compilateur-du-texte-anglais-commence-par-son-recensement.md) | 2026-12-03 | acceptée | Cyberpunk E2 s'ouvre : le compilateur du texte anglais commence par son recensement |
| [0517](0517-la-liste-des-actions-du-plateau-cyberpunk-a-animer-s-ecrit-pour-le-designer.md) | 2026-12-03 | acceptée | La liste des actions du plateau Cyberpunk à animer s'écrit pour le designer, au format de celle de One Piece |
| [0518](0518-play-et-attack-entre-accolades-sont-des-declencheurs.md) | 2026-12-03 | acceptée | Cyberpunk : `{Play}` et `{Attack}` entre accolades sont des déclencheurs |
| [0519](0519-spend-avec-ou-sans-deux-points-est-le-meme-terme.md) | 2026-12-03 | acceptée | Cyberpunk : `{Spend}` avec ou sans deux-points est le même terme |
| [0520](0520-defeat-et-discard-envoient-au-trash-defeat-depuis-le-board-discard-depuis-la-main.md) | 2026-12-03 | acceptée | Cyberpunk : `defeat` et `discard` envoient au trash, `defeat` depuis le board, `discard` depuis la main |
| [0521](0521-can-t-be-blocked-l-adversaire-ne-peut-pas-utiliser-blocker.md) | 2026-12-03 | acceptée | Cyberpunk : « can't be blocked », l'adversaire ne peut pas utiliser `{Blocker}` |
| [0522](0522-gagner-un-gig-c-est-lancer-un-de-du-fixer-vers-sa-zone-de-gigs-en-start-phase-et-le-reroll-le-relance.md) | 2026-12-03 | acceptée | Cyberpunk : gagner un Gig, c'est lancer un dé du fixer vers sa zone de Gigs, en Start Phase ; le reroll le relance |
| [0523](0523-un-jet-ignore-par-la-relance-ne-declenche-rien.md) | 2026-12-03 | acceptée | Cyberpunk : un jet ignoré par la relance ne déclenche rien |
| [0524](0524-le-rappel-de-go-solo-if-ou-when-dit-la-meme-chose.md) | 2026-12-03 | acceptée | Cyberpunk : le rappel de `{Go Solo}`, « If » ou « When », dit la même chose |
| [0525](0525-une-unit-ou-une-legend-arrive-toujours-ready-sur-le-field-et-n-attaque-pas-ce-tour-sauf-go-solo.md) | 2026-12-03 | acceptée | Cyberpunk : une Unit ou une Legend arrive toujours ready sur le field, et n'attaque pas ce tour sauf `{Go Solo}` |
| [0526](0526-une-vente-par-effet-ne-consomme-pas-la-vente-du-tour.md) | 2026-12-03 | acceptée | Cyberpunk : une vente par effet ne consomme pas la vente du tour |
| [0527](0527-une-carte-vaincue-va-dans-le-trash-de-son-proprietaire.md) | 2026-12-03 | acceptée | Cyberpunk : une carte vaincue va dans le trash de son propriétaire |
| [0528](0528-une-protection-contre-le-vol-annule-le-deplacement-du-de-au-moment-ou-il-bougerait.md) | 2026-12-03 | acceptée | Cyberpunk : une protection contre le vol annule le déplacement du dé, au moment où il bougerait |
| [0529](0529-le-deux-points-apres-call-est-retire-a-l-affichage.md) | 2026-12-03 | acceptée | Cyberpunk : le deux-points après `{Call}` est retiré à l'affichage |
| [0530](0530-un-sous-titre-du-reglement-cyberpunk-est-un-titre-de-sommaire-qui-englobe-ses-regles.md) | 2026-12-03 | acceptée | Cyberpunk : un sous-titre du règlement est un titre de sommaire qui englobe ses règles |
| [0531](0531-game-rules-porte-le-titre-de-sommaire-d-une-regle.md) | 2026-12-04 | acceptée | `game_rules` porte le titre de sommaire d'une règle |
| [0532](0532-le-rappel-de-blocker-est-une-explication-du-mot-clef-pas-un-texte-a-part.md) | 2026-12-04 | acceptée | Cyberpunk : le rappel de `{Blocker}` est une explication du mot-clef, pas un texte à part |
| [0533](0533-le-symbole-street-cred-entre-au-dictionnaire.md) | 2026-12-04 | acceptée | Cyberpunk : le symbole ☆ (Street Cred) entre au dictionnaire |
| [0534](0534-le-cardast-cyberpunk-se-lance-le-set-welcome-to-night-city-retail-d-abord.md) | 2026-12-04 | acceptée | Le CardAst Cyberpunk se lance, le Set « Welcome to Night City — Retail » d'abord |
| [0535](0535-un-renvoi-vers-un-sous-titre-sans-numero-mene-au-titre-de-sommaire.md) | 2026-12-04 | acceptée | Cyberpunk : un renvoi vers un sous-titre sans numéro mène au titre de sommaire |
| [0536](0536-search-regarde-le-dessus-du-deck-trash-x-revele-x-cartes-et-les-pose-au-trash.md) | 2026-12-04 | acceptée | Cyberpunk : Search regarde le dessus du deck, Trash X révèle X cartes du deck et les pose au trash |
| [0537](0537-river-ward-on-regarde-deux-cartes-on-en-trash-une-on-repose-l-autre.md) | 2026-12-04 | acceptée | Cyberpunk : « search the top 2 … and trash 1 », on regarde deux cartes, on en met une au trash, on repose l'autre |
| [0538](0538-shattered-memories-compte-les-cartes-defaussees-par-les-deux-joueurs.md) | 2026-12-04 | acceptée | Cyberpunk : Shattered Memories compte les cartes défaussées par les deux joueurs |
| [0539](0539-dying-night-la-fin-de-tour-fait-partie-de-l-effet-d-attaque.md) | 2026-12-04 | acceptée | Cyberpunk : Dying Night, la fin de tour fait partie de l'effet d'attaque |
| [0540](0540-le-symbole-des-eddies-entre-au-dictionnaire.md) | 2026-12-04 | acceptée | Cyberpunk : le symbole `€$` entre au dictionnaire, il correspond au mot Eddies |
| [0541](0541-plus-n-donne-un-bonus-n-plus-veut-dire-a-partir-de-n.md) | 2026-12-04 | acceptée | Cyberpunk : `+N` donne un bonus, `N+` veut dire « à partir de N » |
| [0542](0542-chercher-des-regles-par-titre-de-sommaire-demande-toujours-le-chapitre.md) | 2026-12-04 | acceptée | Chercher des règles par titre de sommaire demande toujours le chapitre |
| [0543](0543-gunpoint-diplomacy-une-permission-pour-la-prochaine-attaque.md) | 2026-12-04 | acceptée | Cyberpunk : « The next time this Unit attacks this turn, it may attack ready Units » est une permission |
| [0544](0544-cyberpsychosis-seuls-un-vol-ou-un-combat-posterieurs-a-la-carte-comptent.md) | 2026-12-04 | acceptée | Cyberpunk : Cyberpsychosis, seuls un vol ou un combat postérieurs à la résolution de la carte comptent |
| [0545](0545-caliber-the-card-est-la-carte-defaussee.md) | 2026-12-04 | acceptée | Cyberpunk : sur Caliber, « the card » est la carte défaussée |
| [0546](0546-les-filtres-de-cards-pour-cyberpunk-un-selecteur-multiple-plutot-que-des-cases.md) | 2026-12-04 | acceptée | Les filtres de `/cards` pour Cyberpunk : enrichis par le corpus et l'AST, un sélecteur multiple plutôt que des cases à cocher |
| [0547](0547-le-total-d-un-catalogue-de-cartes-suit-ce-que-le-filtre-regarde.md) | 2026-12-04 | acceptée | Le total d'un catalogue de cartes suit ce que le filtre regarde |
| [0548](0548-une-carte-une-fois-par-la-meilleure-impression-qui-correspond-au-filtre.md) | 2026-12-04 | acceptée | Cyberpunk : une carte une fois, par la meilleure impression qui correspond au filtre |
| [0549](0549-le-filtre-mot-clef-rend-les-cartes-qui-le-portent-un-effet-sur-un-mot-clef-se-filtre-dans-ce-que-fait-la-carte.md) | 2026-12-04 | acceptée | Cyberpunk : le filtre « mot-clef » rend les cartes qui le portent ; un effet sur un mot-clef se filtre dans « ce que fait la carte » |
| [0550](0550-un-filtre-par-groupe-d-effets-s-ajoute-a-celui-des-verbes-choisir-un-groupe-choisit-ses-verbes.md) | 2026-12-04 | acceptée | Cyberpunk : un filtre par groupe d'effets s'ajoute à celui des verbes ; choisir un groupe choisit ses verbes |
| [0551](0551-the-relic-l-effet-est-celui-de-l-unit-equipee-qui-part-sous-le-deck-avec-la-relic.md) | 2026-12-05 | acceptée | Cyberpunk : The Relic, l'effet est celui de l'Unit équipée, qui part sous le deck avec The Relic |
| [0552](0552-johnny-silverhand-l-effet-peut-couter-zero-la-faq-officielle-est-a-parser.md) | 2026-12-05 | acceptée | Cyberpunk : l'effet de Johnny Silverhand peut coûter 0 €$ ; la FAQ officielle est à parser |
| [0553](0553-gains-power-equal-to-x-est-un-bonus-de-x.md) | 2026-12-05 | acceptée | Cyberpunk : « gains power equal to X » est un bonus de +X |
| [0554](0554-un-texte-entre-parentheses-peut-etre-ignore.md) | 2026-12-05 | acceptée | Cyberpunk : sur un Gear comme ailleurs, un texte entre parenthèses peut être ignoré |
| [0555](0555-zetatech-berserk-une-condition-de-cout-du-gear-le-texte-d-un-gear-est-herite-sauf-ce-qui-parle-du-gear.md) | 2026-12-05 | acceptée | Cyberpunk : Zetatech Berserk porte une condition de coût du Gear ; le reste du texte d'un Gear est hérité par la carte équipée |
| [0556](0556-l-unit-herite-du-texte-d-un-gear-quand-ce-texte-dit-this-unit.md) | 2026-12-05 | acceptée | Cyberpunk : l'Unit hérite du texte d'un Gear quand ce texte dit « this Unit… » |
| [0557](0557-un-texte-de-decoration-peut-etre-ignore.md) | 2026-12-05 | acceptée | Cyberpunk : un texte de décoration peut être ignoré |
| [0558](0558-le-declencheur-d-un-gear-joue-quand-l-unit-qui-le-porte-agit.md) | 2026-12-05 | acceptée | Cyberpunk : le déclencheur d'un Gear joue quand l'Unit qui le porte agit |
| [0559](0559-overwatch-c-est-la-carte-equipee-qui-se-depense-pas-le-gear-seul.md) | 2026-12-05 | acceptée | Cyberpunk : sur Overwatch, c'est l'Unit ou la Legend équipée qui se dépense, pas le Gear seul |
| [0560](0560-une-legend-jouee-sans-go-solo-garde-son-orientation-la-faq-le-dit.md) | 2026-12-05 | acceptée | Cyberpunk : une Legend jouée depuis sa zone sans `{Go Solo}` garde son orientation, la FAQ le dit |
| [0561](0561-the-relic-reste-au-trash-seule-l-unit-part-sous-le-deck-la-faq-le-dit.md) | 2026-12-05 | acceptée | Cyberpunk : The Relic reste au trash, seule l'Unit part sous le deck, la FAQ le dit |
| [0562](0562-la-faq-officielle-fait-foi-pour-le-compilateur-cyberpunk.md) | 2026-12-05 | acceptée | Cyberpunk : la FAQ officielle fait foi pour le compilateur |
| [0563](0563-le-constructeur-de-deck-cyberpunk-l-ecran-tout-de-suite-standard-sideboard-la-carte-seule-le-constructeur-commun.md) | 2026-12-05 | acceptée | Le constructeur de deck Cyberpunk : l'écran tout de suite, standard par défaut, le sideboard gardé, la carte seule, le constructeur commun, pas de dés |
| [0564](0564-le-constructeur-de-deck-a-une-base-commune-au-core-et-des-vues-assets-controleurs-et-services-dedies-par-jeu.md) | 2026-12-05 | acceptée | Le constructeur de deck a une base commune au Core, et des vues, assets, contrôleurs et services dédiés par jeu |
| [0565](0565-l-analyse-de-deck-vient-ensuite-pour-cyberpunk-et-one-piece.md) | 2026-12-05 | acceptée | L'analyse de deck vient ensuite, pour Cyberpunk et pour One Piece |
| [0566](0566-une-legend-n-entre-pas-au-sideboard-d-un-deck-cyberpunk.md) | 2026-12-06 | acceptée | Une Legend n'entre pas au sideboard d'un deck Cyberpunk |
| [0567](0567-un-geste-qui-rend-le-deck-cyberpunk-illegal-est-accepte-la-checklist-le-dit.md) | 2026-12-06 | acceptée | Un geste qui rend le deck Cyberpunk illégal est accepté, la checklist le dit |
| [0568](0568-la-ligne-format-de-la-checklist-cyberpunk-lit-la-source-et-l-interdiction-saisie-a-la-main.md) | 2026-12-06 | acceptée | La ligne « Format » de la checklist Cyberpunk lit la source et l'interdiction saisie à la main |
| [0569](0569-les-trois-exemplaires-se-comptent-sur-le-main-deck-et-le-sideboard-reunis.md) | 2026-12-06 | acceptée | Les trois exemplaires se comptent sur le main deck et le sideboard réunis |
| [0570](0570-le-sideboard-d-un-deck-cyberpunk-contient-de-0-a-7-cartes.md) | 2026-12-06 | acceptée | Le sideboard d'un deck Cyberpunk contient de 0 à 7 cartes |
| [0571](0571-une-carte-sans-ram-est-refusee-ce-sont-des-promos-inutilisables.md) | 2026-12-06 | acceptée | Une carte sans RAM est refusée : ce sont des cartes promo inutilisables |
| [0572](0572-riot-shield-l-unit-equipee-obtient-blocker-et-l-effet-passif-sur-go-solo.md) | 2026-12-06 | acceptée | Riot Shield : l'Unit équipée obtient Blocker et l'effet passif sur Go Solo |
| [0573](0573-reboot-optics-l-unit-rivale-est-choisie-a-la-resolution.md) | 2026-12-06 | acceptée | Reboot Optics : l'Unit rivale est choisie à la résolution |
| [0574](0574-synapse-burnout-les-legends-sont-comptees-a-la-resolution.md) | 2026-12-06 | acceptée | Synapse Burnout : les Legends face visible sont comptées à la résolution |
| [0575](0575-le-bouton-reset-des-filtres-de-cards-vaut-pour-tous-les-jeux.md) | 2026-12-06 | acceptée | Le bouton « Reset » des filtres de `/cards` vaut pour tous les jeux |
| [0576](0576-la-protection-contre-le-vol-se-joue-apres-le-choix-de-tous-les-gigs.md) | 2026-12-06 | acceptée | La protection contre le vol se joue après le choix de tous les Gigs |
| [0577](0577-un-effet-sur-un-mot-clef-se-filtre-par-mot-clef.md) | 2026-12-06 | acceptée | Un effet sur un mot-clef se filtre par mot-clef |
| [0578](0578-les-dix-verbes-ranges-par-l-agent-restent-dans-leur-groupe-d-effets.md) | 2026-12-06 | acceptée | Les dix verbes rangés par l'agent restent dans leur groupe d'effets |
| [0579](0579-l-etape-d-analyse-de-deck-de-cyberpunk-s-ouvre.md) | 2026-12-06 | acceptée | L'étape d'analyse de deck de Cyberpunk s'ouvre |
| [0580](0580-l-analyse-cyberpunk-publie-le-budget-par-tour-sous-l-hypothese-d-une-vente-par-tour.md) | 2026-12-06 | acceptée | L'analyse Cyberpunk publie le €$ par tour sous l'hypothèse d'une vente par tour |
| [0581](0581-une-legend-qui-peut-rejoindre-le-field-fait-perdre-une-ressource-le-de-ramp-est-a-prendre-en-compte.md) | 2026-12-06 | acceptée | Une Legend qui peut rejoindre le field fait perdre une ressource : le « de-ramp » est à prendre en compte |
| [0582](0582-le-de-ramp-se-publie-en-deux-tables-cote-a-cote.md) | 2026-12-06 | acceptée | Le « de-ramp » se publie en deux tables côte à côte |
| [0583](0583-l-appel-d-une-legend-n-est-pas-compte-dans-le-budget-par-tour.md) | 2026-12-06 | acceptée | L'appel d'une Legend n'est pas compté dans le €$ par tour |
| [0584](0584-l-analyse-cyberpunk-lit-le-cardast-complet-recompile-en-memoire.md) | 2026-12-06 | acceptée | L'analyse Cyberpunk lit le CardAst complet, recompilé en mémoire |
| [0585](0585-l-analyse-cyberpunk-analyse-tout-deck-lisible-meme-illegal.md) | 2026-12-06 | acceptée | L'analyse Cyberpunk analyse tout deck lisible, même illégal |
| [0586](0586-l-analyse-cyberpunk-se-montre-dans-le-tiroir-de-son-constructeur-seul.md) | 2026-12-06 | acceptée | L'analyse Cyberpunk se montre dans le tiroir de son constructeur seul |
| [0587](0587-la-street-cred-par-tour-se-publie-en-esperance-les-deux-ordres-de-des-cote-a-cote.md) | 2026-12-06 | acceptée | La Street Cred par tour se publie en espérance, les deux ordres de dés côte à côte |
| [0588](0588-l-analyse-prend-en-compte-les-cartes-qui-modifient-la-valeur-d-un-gig.md) | 2026-12-06 | acceptée | L'analyse prend en compte les cartes qui modifient la valeur d'un Gig, même au-delà du tour 7 |
| [0589](0589-l-analyse-cyberpunk-calcule-les-tours-1-a-10.md) | 2026-12-06 | acceptée | L'analyse Cyberpunk calcule les tours 1 à 10 |
| [0590](0590-l-analyse-cyberpunk-compte-par-groupe-d-effets-et-par-verbe-et-mot-clef.md) | 2026-12-06 | acceptée | L'analyse Cyberpunk compte par groupe d'effets, et par verbe et mot-clef |
| [0591](0591-l-analyse-cyberpunk-publie-les-deux-sieges-cote-a-cote.md) | 2026-12-06 | acceptée | L'analyse Cyberpunk publie les deux sièges côte à côte |
| [0592](0592-le-sideboard-est-hors-de-l-analyse-cyberpunk.md) | 2026-12-06 | acceptée | Le sideboard est hors de l'analyse Cyberpunk |
| [0593](0593-le-premier-joueur-pioche-a-son-premier-tour.md) | 2026-12-06 | acceptée | Cyberpunk : le premier joueur pioche à son premier tour |
| [0594](0594-cyberpunk-recoit-la-vue-avec-l-arbre-d-interaction-comme-riftbound.md) | 2026-12-06 | acceptée | Cyberpunk reçoit la vue avec l'arbre d'interaction, comme Riftbound |
| [0595](0595-le-graphe-d-interaction-d-un-deck-cyberpunk-se-voit-dans-le-tiroir-d-analyse-de-son-constructeur.md) | 2026-12-06 | acceptée | Le graphe d'interaction d'un deck Cyberpunk se voit dans le tiroir d'analyse de son constructeur |
| [0596](0596-la-donnee-du-graphe-d-interaction-cyberpunk-passe-par-une-route-du-plugin.md) | 2026-12-06 | acceptée | La donnée du graphe d'interaction Cyberpunk passe par une route du plugin |
| [0597](0597-la-regle-compte-comme-fournisseur-dans-le-graphe-d-interaction-cyberpunk.md) | 2026-12-06 | acceptée | La règle compte comme fournisseur dans le graphe d'interaction Cyberpunk |
| [0598](0598-une-caracteristique-imprimee-compte-comme-fournisseur-dans-le-graphe-d-interaction-cyberpunk.md) | 2026-12-06 | acceptée | Une caractéristique imprimée compte comme fournisseur dans le graphe d'interaction Cyberpunk |
| [0599](0599-la-valeur-d-un-gig-est-une-sous-clef-par-facon-de-lire-dans-le-graphe-d-interaction.md) | 2026-12-06 | acceptée | La valeur d'un Gig est une sous-clef par façon de lire dans le graphe d'interaction |
| [0600](0600-une-carte-qui-se-nourrit-elle-meme-est-dans-le-graphe-nourrie-par-la-regle.md) | 2026-12-06 | acceptée | Une carte qui se nourrit elle-même est dans le graphe d'interaction, nourrie par la règle |
| [0601](0601-les-demandes-sur-l-adversaire-forment-une-famille-a-part-dans-le-graphe-d-interaction.md) | 2026-12-06 | acceptée | Les demandes sur l'adversaire forment une famille à part dans le graphe d'interaction |
| [0602](0602-le-compilateur-cyberpunk-apprend-les-formes-non-lues-aucune-carte-ne-reste-incomplete.md) | 2026-12-06 | acceptée | Le compilateur Cyberpunk apprend les formes non lues : aucune carte ne reste incomplète |
| [0603](0603-le-cardast-cyberpunk-1-6-resout-les-pronoms-et-le-cote-d-une-cible-d-attaque.md) | 2026-12-06 | acceptée | CardAst Cyberpunk 1.6 — l'antécédent d'un pronom, le côté de la cible d'une attaque, le « all » de « all other » |
| [0604](0604-one-piece-recoit-son-graphe-d-interaction.md) | 2026-12-06 | acceptée | One Piece reçoit son graphe d'interaction |
| [0605](0605-le-graphe-d-interaction-cyberpunk-garde-son-dessin-svg.md) | 2026-12-06 | acceptée | Le graphe d'interaction Cyberpunk garde son dessin SVG |
| [0606](0606-le-seuil-de-repli-du-graphe-d-interaction-cyberpunk-reste-a-six.md) | 2026-12-06 | acceptée | Le seuil de repli du graphe d'interaction Cyberpunk reste à six |
| [0607](0607-le-constructeur-cyberpunk-recoit-l-apercu-de-carte.md) | 2026-12-06 | acceptée | Le constructeur Cyberpunk reçoit l'aperçu de carte |
| [0608](0608-le-graphe-d-interaction-d-un-deck-one-piece-se-voit-dans-son-constructeur-a-cote-de-son-analyse.md) | 2026-12-06 | acceptée | Le graphe d'interaction d'un deck One Piece se voit dans son constructeur, à côté de son analyse |
| [0609](0609-le-graphe-d-interaction-one-piece-est-servi-par-une-route-du-plugin.md) | 2026-12-06 | acceptée | Le graphe d'interaction One Piece est servi par une route du plugin |
| [0610](0610-la-regle-du-jeu-compte-comme-fournisseur-dans-le-graphe-d-interaction-one-piece.md) | 2026-12-06 | acceptée | La règle du jeu compte comme fournisseur dans le graphe d'interaction One Piece |
| [0611](0611-une-caracteristique-imprimee-compte-comme-fournisseur-dans-le-graphe-d-interaction-one-piece-le-leader-aussi.md) | 2026-12-06 | acceptée | Une caractéristique imprimée compte comme fournisseur dans le graphe d'interaction One Piece, le Leader aussi |
| [0612](0612-une-clef-du-graphe-d-interaction-one-piece-porte-la-description-complete.md) | 2026-12-06 | acceptée | Une clef du graphe d'interaction One Piece porte la description complète |
| [0613](0613-les-conditions-de-leader-entrent-au-graphe-d-interaction-one-piece-le-leader-en-est-le-fournisseur.md) | 2026-12-06 | acceptée | Les conditions de Leader entrent au graphe d'interaction One Piece, le Leader en est le fournisseur |
| [0614](0614-une-carte-one-piece-qui-se-nourrit-elle-meme-entre-au-graphe-nourrie-par-la-regle.md) | 2026-12-06 | acceptée | Une carte One Piece qui se nourrit elle-même entre au graphe, nourrie par la règle |
| [0615](0615-les-demandes-sur-l-adversaire-forment-une-famille-a-part-dans-le-graphe-d-interaction-one-piece.md) | 2026-12-06 | acceptée | Les demandes sur l'adversaire forment une famille à part dans le graphe d'interaction One Piece |
| [0616](0616-une-description-sans-cote-porte-une-marque-l-adversaire-peut-aussi-la-remplir-dans-le-graphe-one-piece.md) | 2026-12-06 | acceptée | Une description sans côté porte une marque « l'adversaire peut aussi la remplir » dans le graphe One Piece |
| [0617](0617-le-graphe-d-interaction-one-piece-se-calcule-a-chaque-ouverture.md) | 2026-12-06 | acceptée | Le graphe d'interaction One Piece se calcule à chaque ouverture |
| [0618](0618-l-index-d-interactions-one-piece-s-ecrit-par-clef-a-cote-du-kpi-effect-chains.md) | 2026-12-06 | acceptée | L'index d'interactions One Piece s'écrit par clef, à côté du KPI `effect_chains` |
| [0619](0619-retirer-sa-propre-vie-fournit-la-clef-vie-basse-dans-le-graphe-one-piece.md) | 2026-12-06 | acceptée | Retirer sa propre Vie fournit la clef « Vie basse » dans le graphe One Piece |
| [0620](0620-les-onglets-du-tiroir-d-analyse-one-piece-se-regroupent-en-cinq-ou-six.md) | 2026-12-06 | acceptée | Les onglets du tiroir d'analyse One Piece se regroupent en cinq ou six |
| [0621](0621-une-condition-de-leader-a-moitie-lue-entre-au-graphe-par-sa-part-lue.md) | 2026-12-06 | acceptée | Une condition de Leader à moitié lue entre au graphe par sa part lue |
| [0622](0622-l-analyse-d-un-deck-se-trouve-aussi-dans-la-vue-du-deck.md) | 2026-12-06 | acceptée | L'analyse d'un deck se trouve aussi dans la vue du deck |
| [0623](0623-la-vue-d-un-deck-recoit-un-bouton-edit-pour-le-modifier.md) | 2026-12-06 | acceptée | La vue d'un deck reçoit un bouton « Edit » pour le modifier |
| [0624](0624-sur-la-fiche-d-un-deck-l-analyse-s-ouvre-dans-le-meme-panneau-que-dans-le-constructeur.md) | 2026-12-06 | acceptée | Sur la fiche d'un deck, l'analyse s'ouvre dans le même panneau que dans le constructeur |
| [0625](0625-la-colonne-de-la-fiche-d-un-deck-dit-seulement-que-l-analyse-existe-et-ou-la-lire.md) | 2026-12-06 | acceptée | La colonne de la fiche d'un deck dit seulement que l'analyse existe et où la lire |
| [0626](0626-l-onglet-interactions-est-partout-ou-l-analyse-se-voit.md) | 2026-12-06 | acceptée | L'onglet « Interactions » est partout où l'analyse se voit |
| [0627](0627-depuis-la-fiche-l-analyse-se-relance-par-la-meme-regle-que-dans-le-constructeur.md) | 2026-12-06 | acceptée | Depuis la fiche, l'analyse se relance par la même règle que dans le constructeur |
| [0628](0628-l-analyse-d-un-deck-cyberpunk-suit-le-design-depose-fiche-du-deck-et-tiroir-du-constructeur.md) | 2026-12-06 | acceptée | L'analyse d'un deck Cyberpunk suit le design déposé : fiche du deck et tiroir du constructeur |
| [0629](0629-sur-la-fiche-d-un-deck-cyberpunk-l-analyse-s-affiche-dans-la-page-comme-le-design.md) | 2026-12-06 | acceptée | Sur la fiche d'un deck Cyberpunk, l'analyse s'affiche dans la page, comme le design |
| [0630](0630-la-colonne-de-la-fiche-d-un-deck-cyberpunk-montre-des-chiffres-comme-le-design.md) | 2026-12-06 | acceptée | La colonne de la fiche d'un deck Cyberpunk montre des chiffres, comme le design |
| [0631](0631-one-piece-attend-son-propre-design-pour-l-analyse-sur-la-fiche-du-deck.md) | 2026-12-06 | acceptée | One Piece attend son propre design pour l'analyse sur la fiche du deck |
| [0632](0632-un-jeu-fournit-des-morceaux-de-la-fiche-commune-d-un-deck-pas-toute-sa-fiche.md) | 2026-12-06 | acceptée | Un jeu fournit des morceaux de la fiche commune d'un deck, pas toute sa fiche |
| [0633](0633-l-analyse-d-un-deck-cyberpunk-se-dessine-sur-le-serveur.md) | 2026-12-06 | acceptée | L'analyse d'un deck Cyberpunk se dessine sur le serveur |
| [0634](0634-la-fiche-commune-d-un-deck-recoit-les-morceaux-d-un-jeu-par-un-contrat-optionnel.md) | 2026-12-07 | acceptée | La fiche commune d'un deck reçoit les morceaux d'un jeu par un contrat optionnel |
| [0635](0635-what-stands-out-est-une-liste-courte-de-faits-choisie-une-fois-pour-toutes.md) | 2026-12-06 | acceptée | « What stands out » est une liste courte de faits, choisie une fois pour toutes |
| [0636](0636-la-liste-des-faits-de-what-stands-out.md) | 2026-12-07 | acceptée | La liste des faits de « What stands out » |
| [0637](0637-l-onglet-interactions-cyberpunk-montre-la-table-le-graphe-s-ouvre-par-un-bouton.md) | 2026-12-07 | acceptée | L'onglet « Interactions » de Cyberpunk montre la table, le graphe s'ouvre par un bouton |
| [0638](0638-interactions-est-la-septieme-famille-de-l-analyse-d-un-deck-cyberpunk.md) | 2026-12-07 | acceptée | « Interactions » est la septième famille de l'analyse d'un deck Cyberpunk |
| [0639](0639-le-bloc-composition-de-l-analyse-cyberpunk-disparait-comme-le-design.md) | 2026-12-07 | acceptée | Le bloc « composition » de l'analyse Cyberpunk disparaît, comme le design |
| [0640](0640-une-valeur-egale-sur-toutes-les-listes-du-corpus-s-ecrit-all-8-comme-le-design.md) | 2026-12-07 | acceptée | Une valeur égale sur toutes les listes du corpus s'écrit « ＝ all 8 », comme le design |
| [0641](0641-la-checklist-de-legalite-d-un-deck-cyberpunk-passe-en-anglais.md) | 2026-12-07 | acceptée | La checklist de légalité d'un deck Cyberpunk passe en anglais |
| [0642](0642-les-chiffres-servis-font-foi-le-gabarit-du-design-illustre-la-forme.md) | 2026-12-07 | acceptée | Les chiffres servis font foi, le gabarit du design illustre la forme |
| [0643](0643-la-legalite-se-replie-sur-la-fiche-d-un-deck-cyberpunk-comme-le-design.md) | 2026-12-07 | acceptée | La légalité se replie sur la fiche d'un deck Cyberpunk, comme le design |
| [0644](0644-le-graphe-d-interaction-en-svg-est-remplace-par-la-matrice-puis-le-sankey.md) | 2026-12-07 | acceptée | Le graphe d'interaction en SVG est remplacé par la matrice puis le Sankey |
| [0645](0645-les-composants-d-ecran-communs-a-deux-jeux-vivent-dans-une-feuille-du-socle.md) | 2026-12-07 | acceptée | Les composants d'écran communs à deux jeux vivent dans une feuille du socle |
| [0646](0646-d3-sankey-est-servi-en-local-le-sankey-se-dessine-au-navigateur.md) | 2026-12-07 | acceptée | `d3-sankey` est servi en local, le Sankey se dessine au navigateur |
| [0647](0647-les-nouvelles-vues-des-interactions-commencent-par-cyberpunk.md) | 2026-12-07 | acceptée | Les nouvelles vues des interactions commencent par Cyberpunk |
| [0648](0648-la-matrice-et-le-sankey-ont-chacun-leur-bouton-et-s-ouvrent-seuls.md) | 2026-12-08 | acceptée | La matrice et le Sankey ont chacun leur bouton et s'ouvrent seuls |
| [0649](0649-la-matrice-des-interactions-liste-les-cartes-reliees-les-clefs-a-la-suite.md) | 2026-12-08 | acceptée | La matrice des interactions liste les cartes reliées, les clefs à la suite |
| [0650](0650-une-case-de-la-matrice-dit-le-sens-le-detail-se-lit-au-survol.md) | 2026-12-08 | acceptée | Une case de la matrice dit le sens, le détail se lit au survol |
| [0651](0651-chaque-lien-du-sankey-a-la-meme-epaisseur-les-exemplaires-s-ecrivent.md) | 2026-12-08 | acceptée | Chaque lien du Sankey a la même épaisseur, les exemplaires s'écrivent |
| [0652](0652-la-regle-et-les-caracteristiques-imprimees-qui-fournissent-se-dessinent-dans-la-matrice-et-le-sankey.md) | 2026-12-08 | acceptée | La règle et les caractéristiques imprimées qui fournissent se dessinent dans la matrice et le Sankey |
| [0653](0653-les-clefs-sans-fournisseur-et-celles-qui-visent-l-adversaire-sont-dans-le-sankey.md) | 2026-12-08 | acceptée | Les clefs sans fournisseur et celles qui visent l'adversaire sont dans le Sankey |
| [0654](0654-la-matrice-des-interactions-defile-a-l-horizontale-noms-et-en-tetes-colles.md) | 2026-12-08 | acceptée | La matrice des interactions défile à l'horizontale, noms et en-têtes collés |
| [0655](0655-le-serveur-envoie-le-sankey-pret-le-navigateur-ne-fait-que-placer.md) | 2026-12-08 | acceptée | Le serveur envoie le Sankey prêt, le navigateur ne fait que placer |
| [0656](0656-le-sankey-n-a-pas-de-tableau-de-chiffres-la-table-et-la-matrice-en-tiennent-lieu.md) | 2026-12-08 | acceptée | Le Sankey n'a pas de tableau de chiffres, la table et la matrice en tiennent lieu |
| [0657](0657-le-graphe-en-svg-quitte-l-ecran-des-la-matrice-livree.md) | 2026-12-08 | acceptée | Le graphe en SVG quitte l'écran dès la matrice livrée |
| [0658](0658-un-releve-s-ouvre-pour-les-chaines-de-one-piece-et-de-cyberpunk.md) | 2026-12-08 | acceptée | Un relevé s'ouvre pour les chaînes de One Piece et de Cyberpunk |
| [0659](0659-le-releve-du-design-de-l-analyse-one-piece-part-sans-attendre.md) | 2026-12-08 | acceptée | Le relevé du design de l'analyse One Piece part sans attendre |
| [0660](0660-one-piece-reprend-le-design-de-l-analyse-cyberpunk-avec-ses-propres-kpi.md) | 2026-12-08 | acceptée | One Piece reprend le design de l'analyse Cyberpunk, avec ses propres KPI |
| [0661](0661-cyberpunk-et-one-piece-recoivent-une-ia-cyberpunk-commence-par-son-moteur-et-le-demarrage-d-une-partie.md) | 2026-12-08 | acceptée | Cyberpunk et One Piece reçoivent une IA ; Cyberpunk commence par son moteur et le démarrage d'une partie |
| [0662](0662-le-moteur-cyberpunk-est-pur-et-sa-partie-est-en-base-des-le-palier-a.md) | 2026-12-08 | acceptée | Le moteur Cyberpunk est pur, et sa partie est en base dès le palier A |
| [0663](0663-qui-commence-et-le-mulligan-cyberpunk-sont-deux-decisions-de-siege.md) | 2026-12-08 | acceptée | Qui commence et le mulligan, à Cyberpunk, sont deux décisions de siège |
| [0664](0664-le-moteur-cyberpunk-joue-une-manche-a-deux-joueurs-sans-side-deck.md) | 2026-12-08 | acceptée | Le moteur Cyberpunk joue une manche à deux joueurs, sans side deck |
| [0665](0665-les-tests-cyberpunk-suivent-la-forme-de-one-piece-parties-declarees-fixtures-enregistrees-plusieurs-workers.md) | 2026-12-08 | acceptée | Les tests de Cyberpunk suivent la forme de One Piece : parties déclarées, fixtures enregistrées, plusieurs workers |
| [0666](0666-un-de-de-gig-au-fixer-montre-sa-valeur-maximale.md) | 2026-12-08 | acceptée | Un dé de Gig au Fixer montre sa valeur maximale |
| [0667](0667-une-carte-vendue-reste-face-visible-jusqu-a-la-fin-du-tour-de-son-joueur.md) | 2026-12-08 | acceptée | Une carte vendue reste face visible jusqu'à la fin du tour de son joueur |
| [0668](0668-trois-lectures-de-l-etat-cyberpunk-confirmees-fixer-trash-pile-retiree.md) | 2026-12-08 | acceptée | Trois lectures de l'état Cyberpunk confirmées : le Fixer, le trash, la pile retirée |
| [0669](0669-le-snapshot-0-d-une-partie-cyberpunk-a-ses-pieces-deja-posees.md) | 2026-12-08 | acceptée | Le snapshot 0 d'une partie Cyberpunk a ses pièces déjà posées |
| [0670](0670-le-joueur-qui-choisit-se-tire-a-deux-d20-avec-relance-sur-egalite.md) | 2026-12-08 | acceptée | Le joueur qui choisit se tire à deux d20, avec relance sur égalité |
| [0671](0671-la-mise-en-place-cyberpunk-ne-propose-pas-la-coupe-de-l-adversaire.md) | 2026-12-08 | acceptée | La mise en place Cyberpunk ne propose pas la coupe de l'adversaire |
| [0672](0672-la-mise-en-place-cyberpunk-s-arrete-au-tour-1-phase-de-debut-le-joueur-designe-actif.md) | 2026-12-09 | acceptée | La mise en place Cyberpunk s'arrête au tour 1, phase de début, le joueur désigné actif |
| [0673](0673-les-deux-joueurs-melangent-en-meme-temps-l-ordre-du-moteur-est-technique.md) | 2026-12-09 | acceptée | Les deux joueurs mélangent en même temps, l'ordre du moteur est technique |
| [0674](0674-le-premier-joueur-depense-ses-deux-legends-apres-les-mulligans.md) | 2026-12-09 | acceptée | Le premier joueur dépense ses deux Legends après les mulligans |
| [0675](0675-les-deux-joueurs-declarent-leur-mulligan-le-premier-joueur-d-abord.md) | 2026-12-09 | acceptée | Les deux joueurs déclarent leur mulligan, le premier joueur d'abord |
| [0676](0676-la-limite-d-exemplaires-compte-le-deck-principal-et-le-sideboard-dans-le-moteur-comme-dans-le-constructeur.md) | 2026-12-09 | acceptée | La limite d'exemplaires compte le deck principal et le sideboard, dans le moteur comme dans le constructeur |
| [0677](0677-le-comportement-cpu-par-defaut-de-cyberpunk-garde-le-nom-baseline.md) | 2026-12-09 | acceptée | Le comportement CPU par défaut de Cyberpunk garde le nom baseline |
| [0678](0678-un-siege-omis-de-cyberpunk-game-init-est-un-cpu-baseline.md) | 2026-12-09 | acceptée | Un siège omis de cyberpunk:game:init est un CPU baseline |
| [0679](0679-le-dry-run-de-cyberpunk-game-init-passe-par-une-transaction-annulee.md) | 2026-12-09 | acceptée | Le dry-run de cyberpunk:game:init passe par une transaction annulée |
| [0680](0680-une-carte-face-cachee-de-l-eddies-area-est-cachee-a-tous-son-vendeur-compris.md) | 2026-12-09 | acceptée | Une carte face cachée de l'Eddies area est cachée à tous, son vendeur compris |
| [0681](0681-la-nature-de-la-demande-posee-a-l-autre-siege-est-publique-ses-choix-restent-caches.md) | 2026-12-09 | acceptée | La nature de la demande posée à l'autre siège est publique, ses choix restent cachés |
| [0682](0682-une-carte-face-cachee-du-field-est-cachee-aux-deux-sieges.md) | 2026-12-09 | acceptée | Une carte face cachée du field est cachée aux deux sièges |
| [0683](0683-un-appelant-sans-siege-recoit-l-etat-entier-d-une-partie-cyberpunk.md) | 2026-12-09 | acceptée | Un appelant sans siège reçoit l'état entier d'une partie Cyberpunk |
| [0684](0684-la-declaration-d-une-fixture-cyberpunk-repete-les-reponses-du-siege-humain.md) | 2026-12-09 | acceptée | La déclaration d'une fixture Cyberpunk répète les réponses du siège humain |
| [0685](0685-le-rang-de-la-prochaine-reponse-declaree-se-rederive-des-faits-il-n-entre-pas-dans-l-etat.md) | 2026-12-09 | acceptée | Le rang de la prochaine réponse déclarée se redérive des faits, il n'entre pas dans l'état |
| [0686](0686-new-game-est-masque-pour-cyberpunk-jusqu-a-son-plateau.md) | 2026-12-09 | remplacée par ADR-0703 | New game est masqué pour Cyberpunk jusqu'à son plateau |
| [0687](0687-un-gig-se-lance-a-la-start-phase.md) | 2026-12-09 | acceptée | Un Gig se lance à la Start Phase |
| [0688](0688-les-jets-de-des-cyberpunk-se-tirent-de-la-graine-de-la-partie.md) | 2026-12-09 | acceptée | Les jets de dés Cyberpunk se tirent de la graine de la partie |
| [0689](0689-une-carte-vendue-paie-des-le-tour-de-sa-vente.md) | 2026-12-09 | acceptée | Une carte vendue paie dès le tour de sa vente |
| [0690](0690-une-carte-mise-en-eddies-par-un-effet-entre-face-cachee.md) | 2026-12-09 | acceptée | Une carte mise en Eddies par un effet entre face cachée |
| [0691](0691-le-premier-joueur-fait-sa-start-phase-entiere-au-tour-1.md) | 2026-12-09 | acceptée | Le premier joueur fait sa Start Phase entière au tour 1 |
| [0692](0692-le-palier-b-joue-chaque-carte-son-effet-saute-et-compte.md) | 2026-12-09 | acceptée | Le palier B joue chaque carte, son effet sauté et compté |
| [0693](0693-baseline-joue-la-premiere-action-legale-dans-un-ordre-ecrit.md) | 2026-12-09 | acceptée | baseline joue la première action légale dans un ordre écrit |
| [0694](0694-une-legend-ne-se-joue-sur-le-field-que-face-visible.md) | 2026-12-09 | acceptée | Une Legend ne se joue sur le field que face visible |
| [0695](0695-une-legend-appelee-peut-payer-son-propre-appel.md) | 2026-12-09 | acceptée | Une Legend appelée peut payer son propre appel |
| [0696](0696-la-concession-cyberpunk-est-refusee-pendant-la-mise-en-place.md) | 2026-12-10 | acceptée | La concession Cyberpunk est refusée pendant la mise en place |
| [0697](0697-le-palier-c-cyberpunk-execute-tout-le-corpus-set-par-set.md) | 2026-12-10 | acceptée | Le palier C Cyberpunk exécute tout le corpus, Set par Set |
| [0698](0698-baseline-applique-tout-effet-facultatif-et-prend-le-premier-choix.md) | 2026-12-10 | acceptée | `baseline` applique tout effet facultatif et prend le premier choix |
| [0699](0699-baseline-appelle-une-legend-et-active-un-effet.md) | 2026-12-10 | acceptée | `baseline` appelle une Legend et active un effet |
| [0700](0700-le-moteur-cyberpunk-sera-remplace-par-du-cpp-pour-la-vitesse-des-simulations.md) | 2026-12-12 | acceptée, amendée par ADR-0709 | Le moteur Cyberpunk sera remplacé par du C++, pour la vitesse des simulations |
| [0701](0701-la-recherche-par-arbre-ne-sert-qu-aux-simulations-de-decouverte.md) | 2026-12-12 | acceptée ; amendée par l'[ADR 0896](0896-le-mcts-peut-jouer-contre-un-humain-a-la-place-de-baseline.md) — le MCTS peut aussi jouer contre un humain, à la place de `baseline` | La recherche par arbre ne sert qu'aux simulations de découverte |
| [0702](0702-reboot-optics-interdit-la-defaite-au-prochain-combat-du-tour.md) | 2026-12-12 | acceptée | Reboot Optics interdit la défaite au prochain combat du tour |
| [0703](0703-new-game-est-rouvert-pour-cyberpunk-son-plateau-reste-ouvert.md) | 2026-12-12 | acceptée | New game est rouvert pour Cyberpunk, son plateau reste ouvert |
| [0704](0704-nocturne-la-legend-de-la-remise-go-solo-est-choisie-a-la-resolution.md) | 2026-12-12 | acceptée | Nocturne : la Legend de la remise {Go Solo} est choisie à la résolution |
| [0705](0705-la-recherche-par-arbre-sert-aussi-le-what-if-et-l-analyse-brute-d-un-deck.md) | 2026-12-12 | acceptée ; amendée par l'[ADR 0896](0896-le-mcts-peut-jouer-contre-un-humain-a-la-place-de-baseline.md) — le MCTS peut aussi jouer contre un humain, à la place de `baseline` | La recherche par arbre sert aussi le « What if » et l'analyse brute d'un deck |
| [0706](0706-une-analyse-par-recherche-compare-plusieurs-scenarios-d-une-meme-partie.md) | 2026-12-12 | acceptée | Une analyse par recherche compare plusieurs scénarios d'une même partie |
| [0707](0707-alt-cunningham-n-offre-que-les-programs-payables.md) | 2026-12-13 | acceptée | Alt Cunningham n'offre que les Programs payables |
| [0708](0708-le-plateau-cyberpunk-est-repris-de-zero-en-night-city-dans-le-dossier-du-jeu.md) | 2026-12-13 | acceptée | Le plateau Cyberpunk est repris de zéro, en Night City, dans le dossier du jeu |
| [0709](0709-le-moteur-natif-s-ecrit-en-rust-et-remplace-le-php-jeu-par-jeu.md) | 2026-12-13 | acceptée | Le moteur natif s'écrit en Rust et remplace le PHP, jeu par jeu |
| [0710](0710-l-ordre-des-remplacements-d-une-action-se-demande-au-joueur-affecte.md) | 2026-12-12 | acceptée | L'ordre des remplacements d'une action se demande au joueur affecté |
| [0711](0711-le-porteur-d-un-gear-vaincu-et-le-program-envoye-sous-le-deck-sont-deux-places-du-contrat-1-14.md) | 2026-12-13 | acceptée | Le porteur d'un Gear vaincu et le Program envoyé sous le deck sont deux places du contrat 1.14 |
| [0725](0725-l-ordre-cyberpunk-moteur-php-plateau-migration-rust-action-par-action-comparaison.md) | 2026-12-13 | acceptée | L'ordre Cyberpunk : moteur PHP, plateau, migration Rust action par action, comparaison |
| [0726](0726-une-task-ne-teste-et-ne-valide-que-son-action.md) | 2026-12-13 | acceptée | Une task ne teste et ne valide que son action |
| [0727](0727-l-overtime-cyberpunk-s-annonce-par-un-bandeau-et-par-la-barre-du-tour.md) | 2026-12-13 | acceptée | L'overtime Cyberpunk s'annonce par un bandeau et par la barre du tour |
| [0728](0728-la-concession-cyberpunk-passe-par-un-bouton-et-une-confirmation.md) | 2026-12-13 | acceptée | La concession Cyberpunk passe par un bouton et une confirmation |
| [0729](0729-alt-cunningham-soulkiller-architect-paie-son-cout-puis-choisit-son-program.md) | 2026-12-13 | acceptée | Alt Cunningham Soulkiller Architect paie son coût puis choisit son Program |
| [0730](0730-le-journal-d-une-partie-cyberpunk-montre-l-action-publique-et-masque-ce-qui-est-prive.md) | 2026-12-13 | acceptée | Le journal d'une partie Cyberpunk montre l'action publique et masque ce qui est privé |
| [0731](0731-les-images-des-cartes-cyberpunk-sont-telechargees-sur-le-poste.md) | 2026-12-13 | acceptée | Les images des cartes Cyberpunk sont téléchargées sur le poste |
| [0732](0732-les-libelles-du-plateau-cyberpunk-sont-ceux-que-le-serveur-sert.md) | 2026-12-13 | acceptée | Les libellés du plateau Cyberpunk sont ceux que le serveur sert |
| [0733](0733-lancer-un-gig-reste-deux-gestes-choisir-le-de-puis-confirmer.md) | 2026-12-13 | acceptée | Lancer un Gig reste deux gestes : choisir le dé puis confirmer |
| [0734](0734-une-action-a-deux-cibles-s-offre-par-une-entree-de-menu-par-cible.md) | 2026-12-13 | acceptée | Une action à deux cibles s'offre par une entrée de menu par cible |
| [0735](0735-le-de-vole-reste-ou-l-etat-de-fin-le-sert.md) | 2026-12-13 | acceptée | Le dé volé reste où l'état de fin le sert |
| [0736](0736-l-entree-attaquer-eteinte-est-gardee-et-la-carte-dit-sa-raison-au-survol.md) | 2026-12-13 | acceptée | L'entrée « Attaquer » éteinte est gardée et la carte dit sa raison au survol |
| [0737](0737-gamesessiononepieceeffecttest-tourne-dans-son-propre-processus.md) | 2026-12-13 | acceptée | GameSessionOnePieceEffectTest tourne dans son propre processus |
| [0738](0738-le-dossier-e11-en-c-et-native-sont-remplaces-au-recadrage-rust.md) | 2026-12-13 | acceptée | Le dossier E11 en C++ et native/ sont remplacés au recadrage Rust |
| [0739](0739-le-tour-du-cpu-affiche-la-barre-d-attente-l-adversaire-joue.md) | 2026-12-13 | acceptée | Le tour du CPU affiche la barre d'attente « L'adversaire joue » |
| [0740](0740-au-palier-c-la-react-step-repond-par-le-menu-des-cartes-et-un-bouton-de-cloture.md) | 2026-12-13 | acceptée | Au palier C, la React Step répond par le menu des cartes et un bouton de clôture |
| [0741](0741-le-serveur-sert-un-message-de-refus-lisible.md) | 2026-12-13 | acceptée | Le serveur sert un message de refus lisible |
| [0742](0742-la-carte-glissee-reste-ou-elle-est-lachee-pendant-la-requete.md) | 2026-12-13 | acceptée | La carte glissée reste où elle est lâchée pendant la requête |
| [0743](0743-le-gain-d-une-vente-est-servi-et-affiche.md) | 2026-12-13 | acceptée | Le gain d'une vente est servi et affiché |
| [0744](0744-min-et-max-d-un-gig-se-lisent-par-un-interrupteur-detail-des-des.md) | 2026-12-13 | acceptée | MIN et MAX d'un Gig se lisent par un interrupteur « Détail des dés » |
| [0745](0745-le-cout-d-une-carte-en-main-n-a-de-pastille-que-s-il-differe-de-l-imprime.md) | 2026-12-13 | acceptée | Le coût d'une carte en main n'a de pastille que s'il diffère de l'imprimé |
| [0746](0746-le-bandeau-d-overtime-garde-le-compte-des-gigs-en-sous-titre.md) | 2026-12-13 | acceptée | Le bandeau d'overtime garde le compte des Gigs en sous-titre |
| [0747](0747-le-bouton-qui-confirme-une-concession-est-rouge-d-alerte.md) | 2026-12-13 | acceptée | Le bouton qui confirme une concession est rouge d'alerte |
| [0748](0748-la-demande-ne-repete-pas-a-vous-de-repondre.md) | 2026-12-13 | acceptée | La Demande ne répète pas « À vous de répondre » |
| [0749](0749-called-est-un-nom-d-action-et-ne-vaut-que-pour-l-appel-du-tour.md) | 2026-12-13 | acceptée | « Called » est un nom d'action et ne vaut que pour l'appel du tour |
| [0750](0750-une-partie-cyberpunk-finit-sur-une-cause-unique.md) | 2026-12-13 | acceptée | Une partie Cyberpunk finit sur une cause unique |
| [0751](0751-le-choix-des-des-a-voler-attend-les-effets-en-attente.md) | 2026-12-13 | acceptée | Le choix des dés à voler attend les effets en attente |
| [0752](0752-during-your-turn-est-une-condition-relue-a-chaque-lecture.md) | 2026-12-13 | acceptée | « During your turn » est une condition relue à chaque lecture |
| [0753](0753-le-joueur-qui-resout-ses-effets-garde-la-main.md) | 2026-12-13 | acceptée | Le joueur qui résout ses effets garde la main |
| [0754](0754-la-cible-d-un-effet-active-se-choisit-a-la-resolution.md) | 2026-12-13 | acceptée | La cible d'un effet activé se choisit à la résolution |
| [0755](0755-shattered-memories-chaque-joueur-decide-de-sa-pioche.md) | 2026-12-13 | acceptée | Shattered Memories : chaque joueur décide de sa pioche |
| [0756](0756-une-legend-sans-power-imprimee-a-0-plus-ses-gears.md) | 2026-12-13 | acceptée | Une Legend sans Power imprimée a 0 plus ses Gears |
| [0757](0757-les-trois-promos-sans-texte-et-le-sell-tag-de-flathead-sont-classes.md) | 2026-12-13 | acceptée | Les trois promos sans texte et le Sell Tag de Flathead sont classés |
| [0758](0758-le-controle-des-sept-gigs-est-un-pas-avant-les-effets-de-debut-de-tour.md) | 2026-12-13 | acceptée | Le contrôle des sept Gigs est un pas avant les effets de début de tour |
| [0759](0759-un-tour-commence-fixers-vides-se-compte-au-debut-du-tour.md) | 2026-12-13 | acceptée | Un tour « commencé Fixers vides » se compte au début du tour |
| [0760](0760-les-gigs-voles-comptent-dans-les-sept.md) | 2026-12-13 | acceptée | Les Gigs volés comptent dans les sept |
| [0761](0761-un-cout-se-paie-dans-l-ordre-de-l-eddies-area-la-carte-vendue-en-dernier.md) | 2026-12-13 | acceptée | Un coût se paie dans l'ordre de l'Eddies area, la carte vendue en dernier |
| [0762](0762-une-legend-jouee-au-field-declenche-son-play.md) | 2026-12-13 | acceptée | Une Legend jouée au field déclenche son {Play} |
| [0763](0763-le-defeated-d-un-gear-ne-se-declenche-que-si-le-gear-est-vise.md) | 2026-12-13 | remplacée par ADR-0798 | Le {Defeated} d'un Gear ne se déclenche que si le Gear est visé |
| [0764](0764-l-overtime-a-la-fin-du-tour-la-condition-lue-a-la-resolution-et-null-ni-pair-ni-impair-sont-classes.md) | 2026-12-13 | acceptée | L'overtime à la fin du tour, la condition lue à la résolution et Null ni pair ni impair sont classés |
| [0765](0765-une-instruction-sans-cible-valide-est-faite-avec-zero-cible.md) | 2026-12-13 | acceptée | Une instruction sans cible valide est faite avec zéro cible |
| [0766](0766-un-may-instead-refuse-laisse-la-premiere-phrase-se-resoudre.md) | 2026-12-13 | acceptée | Un « may … instead » refusé laisse la première phrase se résoudre |
| [0767](0767-la-power-de-la-source-est-la-courante-puis-la-derniere-connue.md) | 2026-12-13 | acceptée | La Power de la source est la courante, puis la dernière connue |
| [0768](0768-caliber-sans-carte-defaussee-la-condition-de-cout-est-fausse.md) | 2026-12-13 | acceptée | Caliber : sans carte défaussée, la condition de coût est fausse |
| [0769](0769-cinq-doutes-sans-carte-au-corpus-restent-enregistres.md) | 2026-12-13 | acceptée | Cinq doutes sans carte au corpus restent enregistrés |
| [0770](0770-une-piece-rejouee-est-un-nouvel-objet-et-perd-son-bonus.md) | 2026-12-13 | acceptée | Une pièce rejouée est un nouvel objet et perd son bonus |
| [0771](0771-offduty-malfini-ne-peut-choisir-qu-une-unit-rivale-prete.md) | 2026-12-13 | remplacée par ADR-0803 | Offduty Malfini ne peut choisir qu'une Unit rivale prête |
| [0772](0772-heywood-ripperdoc-its-cost-est-le-cout-du-gear-vaincu.md) | 2026-12-13 | acceptée | Heywood Ripperdoc : « its cost » est le coût du Gear vaincu |
| [0773](0773-un-effet-active-sans-aucune-cible-n-est-pas-offert.md) | 2026-12-13 | acceptée | Un effet activé sans aucune cible n'est pas offert |
| [0774](0774-l-ordre-des-remplacements-reste-demande-au-joueur-affecte.md) | 2026-12-13 | acceptée | L'ordre des remplacements reste demandé au joueur affecté |
| [0775](0775-rien-n-est-remplace-a-l-interieur-d-un-remplacement.md) | 2026-12-13 | acceptée | Rien n'est remplacé à l'intérieur d'un remplacement |
| [0776](0776-le-quick-d-une-legend-du-legends-area-ne-s-active-pas-en-react-step.md) | 2026-12-13 | remplacée par ADR-0801 | Le {Quick} d'une Legend du Legends area ne s'active pas en React Step |
| [0777](0777-une-legend-en-go-solo-qui-bloque-n-est-pas-une-unit-qui-bloque.md) | 2026-12-13 | remplacée par ADR-0802 | Une Legend en {Go Solo} qui bloque n'est pas une Unit qui bloque |
| [0778](0778-une-legend-ne-paie-son-propre-go-solo-qu-avec-un-sell-tag.md) | 2026-12-13 | acceptée | Une Legend ne paie son propre {Go Solo} qu'avec un Sell Tag |
| [0779](0779-the-turn-it-s-played-se-lit-du-lag.md) | 2026-12-13 | acceptée | « The turn it's played » se lit du Lag |
| [0780](0780-while-fighting-ne-vaut-que-pendant-le-fight-step.md) | 2026-12-13 | acceptée | « While fighting » ne vaut que pendant le Fight Step |
| [0781](0781-le-compteur-d-eddies-de-l-ecran-compte-les-seuls-eddies.md) | 2026-12-13 | acceptée | Le compteur d'€$ de l'écran compte les seuls Eddies |
| [0782](0782-le-tour-du-cpu-tient-entre-deux-pas-et-joue-ses-gestes-a-1-5.md) | 2026-12-13 | acceptée | Le tour du CPU tient entre deux pas et joue ses gestes à 1,5 |
| [0783](0783-le-clic-sur-le-plateau-suffit-a-passer-une-animation.md) | 2026-12-13 | acceptée | Le clic sur le plateau suffit à passer une animation |
| [0784](0784-le-panneau-recoit-la-section-en-jeu-et-son-compte-des-gigs.md) | 2026-12-13 | acceptée | Le panneau reçoit la section « En jeu » et son compte des Gigs |
| [0785](0785-la-banniere-de-fin-se-ferme-au-clic.md) | 2026-12-13 | acceptée | La bannière de fin se ferme au clic |
| [0786](0786-la-main-grise-les-cartes-qui-ne-peuvent-pas-repondre-en-react-step.md) | 2026-12-13 | acceptée | La main grise les cartes qui ne peuvent pas répondre en React Step |
| [0787](0787-la-ligne-du-refus-reste-jusqu-au-prochain-envoi.md) | 2026-12-13 | acceptée | La ligne du refus reste jusqu'au prochain envoi |
| [0788](0788-un-mot-clef-est-servi-avec-sa-definition-et-sa-regle.md) | 2026-12-13 | acceptée | Un mot-clef est servi avec sa définition et sa règle |
| [0789](0789-le-lancer-du-cpu-n-a-pas-d-annonce-propre.md) | 2026-12-13 | acceptée | Le lancer du CPU n'a pas d'annonce propre |
| [0790](0790-une-egalite-des-d20-s-ecrit-egalite-on-relance.md) | 2026-12-13 | acceptée | Une égalité des d20 s'écrit « Égalité · on relance » |
| [0791](0791-l-apercu-d-un-deck-cyberpunk-montre-ses-trois-legends-en-vignettes.md) | 2026-12-13 | acceptée | L'aperçu d'un deck Cyberpunk montre ses trois Legends en vignettes |
| [0792](0792-le-message-d-un-envoi-non-abouti-reste-tel-quel.md) | 2026-12-13 | acceptée | Le message d'un envoi non abouti reste tel quel |
| [0793](0793-l-etat-d-overtime-de-la-barre-du-tour-reste-jaune.md) | 2026-12-13 | acceptée | L'état d'overtime de la barre du tour reste jaune |
| [0794](0794-les-rouges-connus-hors-cyberpunk-restent-notes.md) | 2026-12-13 | acceptée | Les rouges connus hors Cyberpunk restent notés |
| [0795](0795-le-bouton-abandonner-est-peint-du-rouge-vif-cc-red.md) | 2026-12-13 | acceptée | Le bouton « Abandonner » est peint du rouge vif `--cc-red` |
| [0796](0796-la-banniere-de-fin-se-ferme-sans-croix-et-ne-se-rouvre-pas.md) | 2026-12-13 | acceptée | La bannière de fin se ferme sans croix et ne se rouvre pas |
| [0797](0797-la-carte-lachee-reste-droite-et-immobile.md) | 2026-12-13 | acceptée | La carte lâchée reste droite et immobile |
| [0798](0798-le-defeated-de-the-relic-se-declenche-quand-son-porteur-est-vaincu-la-faq-fait-foi.md) | 2026-12-13 | acceptée | Le {Defeated} de The Relic se déclenche quand son porteur est vaincu : la FAQ fait foi |
| [0799](0799-memory-relapse-peut-choisir-une-unit-deja-depensee-offduty-malfini-seulement-une-prete.md) | 2026-12-13 | remplacée par ADR-0803 | Memory Relapse peut choisir une Unit déjà dépensée, Offduty Malfini seulement une prête |
| [0800](0800-les-gestes-du-cpu-jouent-a-la-vitesse-du-joueur.md) | 2026-12-13 | acceptée | Les gestes du CPU jouent à la vitesse du joueur |
| [0801](0801-le-quick-d-une-legend-du-legends-area-s-offre-en-react-step-la-faq-fait-foi.md) | 2026-12-13 | acceptée | Le {Quick} d'une Legend du Legends area s'offre en React Step : la FAQ fait foi |
| [0802](0802-une-legend-sur-le-field-est-aussi-une-unit.md) | 2026-12-13 | acceptée | Une Legend sur le field est aussi une Unit |
| [0803](0803-spend-a-rival-unit-peut-choisir-une-unit-deja-depensee.md) | 2026-12-13 | acceptée | « Spend a rival Unit » peut choisir une Unit déjà dépensée |
| [0804](0804-la-demande-garde-le-texte-servi-pendant-le-tour-du-cpu.md) | 2026-12-13 | acceptée | La Demande garde le texte servi pendant le tour du CPU |
| [0805](0805-les-deux-cartes-de-burn-bright-attendent-leurs-regles.md) | 2026-12-13 | acceptée | Les deux cartes de Burn Bright attendent leurs règles |
| [0806](0806-les-deux-cartes-de-burn-bright-s-importent-avec-leur-set-sans-etre-jouables.md) | 2026-12-13 | acceptée | Les deux cartes de Burn Bright s'importent avec leur Set, sans être jouables |
| [0807](0807-les-deux-cartes-de-burn-bright-sont-interdites-par-la-banlist.md) | 2026-12-13 | remplacée par ADR-0809 | Les deux cartes de Burn Bright sont interdites par la banlist |
| [0808](0808-une-legend-rivale-du-field-reduit-le-cout-de-maxtac-heavy.md) | 2026-12-13 | acceptée | Une Legend rivale du field réduit le coût de MaxTac Heavy |
| [0809](0809-la-legalite-declaree-par-la-source-suffit-a-refuser-les-deux-cartes-de-burn-bright.md) | 2026-12-13 | acceptée | La légalité déclarée par la source suffit à refuser les deux cartes de Burn Bright |
| [0810](0810-le-quick-d-un-gear-equipe-a-une-legend-du-legends-area-s-offre-en-react-step.md) | 2026-12-13 | acceptée | Le {Quick} d'un Gear équipé à une Legend du Legends area s'offre en React Step |
| [0811](0811-river-ward-s-active-sans-gear-jouable-en-main-la-faq-fait-foi.md) | 2026-12-13 | acceptée | River Ward s'active sans Gear jouable en main : la FAQ fait foi |
| [0812](0812-le-moteur-rust-est-un-service-qui-tourne-a-cote-du-php.md) | 2026-12-14 | acceptée | Le moteur Rust est un service qui tourne à côté du PHP |
| [0813](0813-le-moteur-rust-lit-les-cardast-du-compilateur-php.md) | 2026-12-14 | acceptée | Le moteur Rust lit les CardAst du compilateur PHP |
| [0814](0814-le-moteur-rust-est-valide-par-quatre-criteres-cumules.md) | 2026-12-14 | acceptée ; précisée par l'[ADR 0898](0898-le-retrait-du-moteur-php-de-cyberpunk-la-vue-en-rust-un-gel-puis-le-rust-fait-foi.md) — 81 parties, le nombre de graines et ce qui remplace la référence | Le moteur Rust est validé par quatre critères cumulés |
| [0815](0815-le-moteur-rust-est-compile-par-son-conteneur-jamais-suivi.md) | 2026-12-14 | acceptée | Le moteur Rust est compilé par son conteneur, jamais suivi |
| [0816](0816-baseline-est-portee-en-rust-a-l-identique.md) | 2026-12-14 | acceptée | `baseline` est portée en Rust, à l'identique |
| [0817](0817-la-migration-rust-suit-l-ordre-d-une-partie.md) | 2026-12-14 | acceptée | La migration Rust suit l'ordre d'une partie |
| [0818](0818-le-moteur-rust-a-un-core-que-php-appelle-et-qui-adresse-le-moteur-du-jeu.md) | 2026-12-14 | acceptée | Le moteur Rust a un core que PHP appelle et qui adresse le moteur du jeu |
| [0819](0819-le-journal-d-une-partie-traverse-le-plugin-par-un-contrat-optionnel-du-core.md) | 2026-12-14 | acceptée | Le journal d'une partie traverse le plugin par un contrat optionnel du Core |
| [0820](0820-un-effet-sans-piece-a-choisir-ne-s-active-pas-la-regle-10-20-1-reste.md) | 2026-12-14 | acceptée | Un effet sans pièce à choisir ne s'active pas : la règle 10.20.1 reste |
| [0821](0821-une-ligne-du-journal-garde-ce-que-le-siege-voyait-a-ce-moment.md) | 2026-12-14 | acceptée | Une ligne du journal garde ce que le siège voyait à ce moment |
| [0822](0822-le-refus-d-un-siege-n-est-pas-servi-a-l-autre.md) | 2026-12-14 | acceptée | Le refus d'un siège n'est pas servi à l'autre |
| [0823](0823-le-journal-a-l-ecran-tire-les-pas-imposes-de-la-projection.md) | 2026-12-14 | remplacée par l'ADR 0835 | Le journal à l'écran tire les pas imposés de la projection |
| [0824](0824-l-etat-brut-de-state-est-un-outil-de-debogage-son-acces-n-est-pas-une-priorite.md) | 2026-12-14 | acceptée | L'état brut de `/state` est un outil de débogage, son accès n'est pas une priorité |
| [0825](0825-la-barre-laterale-du-plateau-cyberpunk-porte-le-journal-ce-qui-est-en-jeu-et-les-gestes.md) | 2026-12-14 | acceptée | La barre latérale du plateau Cyberpunk porte le journal, ce qui est en jeu et les gestes |
| [0826](0826-le-serveur-sert-les-comptes-des-boutons-de-vos-gestes.md) | 2026-12-14 | acceptée | Le serveur sert les comptes des boutons de VOS GESTES |
| [0827](0827-vos-gestes-peint-un-bouton-par-effet-activable.md) | 2026-12-14 | acceptée | VOS GESTES peint un bouton par effet activable |
| [0828](0828-la-boite-du-bas-n-a-que-terminer-le-tour-les-declenchements-passent-par-une-modale.md) | 2026-12-14 | acceptée | La boîte du bas n'a que « Terminer le tour », les déclenchements passent par une modale |
| [0829](0829-le-kit-d-animation-cyberpunk-evolue-il-recoit-la-modale-de-reaction-en-sequence-b15.md) | 2026-12-14 | acceptée | Le kit d'animation Cyberpunk évolue : il reçoit la modale de réaction, en séquence B15 |
| [0830](0830-le-serveur-sert-la-raison-pour-laquelle-une-unit-ne-peut-pas-attaquer.md) | 2026-12-14 | acceptée | Le serveur sert la raison pour laquelle une Unit ne peut pas attaquer |
| [0831](0831-trois-formes-des-lectures-du-plateau-cyberpunk-restent-telles-que-livrees.md) | 2026-12-14 | acceptée | Trois formes des lectures du plateau Cyberpunk restent telles que livrées |
| [0832](0832-le-journal-du-plateau-cyberpunk-a-les-memes-specifications-que-celui-de-one-piece.md) | 2026-12-14 | acceptée | Le journal du plateau Cyberpunk a les mêmes spécifications que celui de One Piece |
| [0833](0833-make-test-enchaine-les-quatre-suites-chacune-dans-son-processus.md) | 2026-12-14 | acceptée | `make test` enchaîne les quatre suites, chacune dans son processus |
| [0834](0834-le-journal-a-l-ecran-cyberpunk-n-ecrit-aucune-ligne-de-refus.md) | 2026-12-14 | acceptée | Le journal à l'écran Cyberpunk n'écrit aucune ligne de refus |
| [0835](0835-le-journal-cyberpunk-sert-les-pas-imposes-comme-one-piece.md) | 2026-12-14 | acceptée | Le journal Cyberpunk sert les pas imposés, comme One Piece |
| [0836](0836-une-ligne-du-journal-cyberpunk-ecrit-le-nom-du-joueur.md) | 2026-12-14 | acceptée | Une ligne du journal Cyberpunk écrit le nom du joueur |
| [0837](0837-la-touche-e-des-boutons-d-effet-et-le-libelle-espace-restent-tels-quels.md) | 2026-12-14 | acceptée | La touche `E` des boutons d'effet et le libellé « Espace » restent tels quels |
| [0838](0838-une-legend-s-appelle-au-clic-gauche-par-une-mini-modale-sur-la-carte.md) | 2026-12-14 | remplacée par l'ADR 0839 | Une Legend s'appelle au clic gauche, par une mini-modale sur la carte |
| [0839](0839-une-legend-s-appelle-au-clic-droit-par-la-fenetre-d-action-avec-son-bouton-et-son-prix.md) | 2026-12-14 | acceptée | Une Legend s'appelle au clic droit, par la fenêtre d'action, avec son bouton et son prix |
| [0840](0840-ne-pas-reagir-est-une-entree-de-la-modale-de-reaction.md) | 2026-12-14 | acceptée | « Ne pas réagir » est une entrée de la modale de réaction |
| [0841](0841-l-ajustement-d-un-gig-passe-par-une-modale-plus-moins-ok-annuler.md) | 2026-12-14 | acceptée | L'ajustement d'un Gig passe par une modale : plus, moins, OK, annuler |
| [0842](0842-chaque-action-du-menu-d-une-carte-prend-la-forme-d-un-bouton-de-vos-gestes.md) | 2026-12-14 | acceptée | Chaque action du menu d'une carte prend la forme d'un bouton de VOS GESTES |
| [0843](0843-annuler-dans-la-modale-d-ajustement-d-un-gig-envoie-zero.md) | 2026-12-14 | acceptée | « Annuler », dans la modale d'ajustement d'un Gig, envoie 0 |
| [0844](0844-une-entree-du-menu-sans-symbole-reserve-la-place-du-symbole.md) | 2026-12-14 | acceptée | Une entrée du menu sans symbole réserve la place du symbole |
| [0845](0845-la-modale-des-declenchements-reste-au-centre-et-seule-sa-derniere-entree-a-une-touche.md) | 2026-12-14 | acceptée | La modale des déclenchements reste au centre, et seule sa dernière entrée a une touche |
| [0846](0846-une-cible-parmi-des-cartes-se-choisit-dans-la-modale.md) | 2026-12-14 | acceptée | Une cible parmi des cartes se choisit dans la modale |
| [0847](0847-un-choix-de-plusieurs-cibles-montre-une-entree-par-combinaison.md) | 2026-12-14 | acceptée | Un choix de plusieurs cibles montre une entrée par combinaison |
| [0848](0848-ne-choisir-aucune-cible-n-a-pas-de-touche-et-l-etat-d-une-cible-s-ecrit-ready-ou-spent.md) | 2026-12-14 | acceptée | « Ne choisir aucune cible » n'a pas de touche, et l'état d'une cible s'écrit Ready ou Spent |
| [0849](0849-dans-la-modale-un-gig-s-ecrit-d4-valeur-2-et-sa-zone-votre-gig-area-ou-gig-area-adverse.md) | 2026-12-15 | acceptée | Dans la modale, un Gig s'écrit « d4, valeur 2 » et sa zone « Votre Gig area » ou « Gig area adverse » |
| [0850](0850-la-modale-d-ordre-des-effets-prend-le-libelle-servi-pour-titre.md) | 2026-12-15 | acceptée | La modale d'ordre des effets prend le libellé servi pour titre |
| [0851](0851-un-program-joue-s-efface-du-centre-puis-revient-pour-partir-au-trash.md) | 2026-12-15 | acceptée | Un Program joué s'efface du centre puis revient pour partir au trash |
| [0852](0852-le-bouton-effet-de-vos-gestes-envoie-l-activation-au-premier-clic.md) | 2026-12-15 | acceptée | Le bouton « Effet » de VOS GESTES envoie l'activation au premier clic |
| [0853](0853-la-modale-d-ajustement-ecrit-la-valeur-d-arrivee-et-le-street-cred-obtenu.md) | 2026-12-15 | acceptée | La modale d'ajustement écrit la valeur d'arrivée et le Street Cred obtenu |
| [0854](0854-une-option-garde-la-sous-ligne-choisir-cet-effet.md) | 2026-12-15 | acceptée | Une option garde la sous-ligne « Choisir cet effet » |
| [0855](0855-la-marque-cible-blocker-dure-le-temps-du-geste-et-l-entree-d-un-bloqueur-s-intitule-bloquer-nom.md) | 2026-12-15 | acceptée | La marque « CIBLE · BLOCKER » dure le temps du geste, et l'entrée d'un bloqueur s'intitule « Bloquer · nom » |
| [0856](0856-la-modale-de-l-effet-facultatif-prend-le-libelle-servi-pour-titre.md) | 2026-12-15 | acceptée | La modale de l'effet facultatif prend le libellé servi pour titre |
| [0857](0857-en-reaction-chaque-legend-face-cachee-a-son-entree-call-a-legend.md) | 2026-12-15 | acceptée | En réaction, chaque Legend face cachée a son entrée « Call a Legend » |
| [0858](0858-la-place-d-une-legend-retiree-du-jeu-reste-et-dit-hors-du-jeu.md) | 2026-12-15 | acceptée | La place d'une Legend retirée du jeu reste et dit « hors du jeu » |
| [0859](0859-la-modale-d-ajustement-ecrit-le-street-cred-obtenu-dans-la-ligne-valeur.md) | 2026-12-15 | acceptée | La modale d'ajustement écrit le Street Cred obtenu dans la ligne « Valeur » |
| [0860](0860-des-cartes-vues-sans-demande-se-montrent-dans-la-fenetre-de-consultation-sur-la-table.md) | 2026-12-15 | acceptée | Des cartes vues sans demande se montrent dans la fenêtre de consultation, sur la table |
| [0861](0861-les-remplacements-recoivent-une-neuvieme-liste-et-une-sixieme-partie-enregistree.md) | 2026-12-15 | acceptée | Les remplacements reçoivent une neuvième liste de deck et une sixième partie enregistrée |
| [0862](0862-l-action-remplacee-se-lit-au-lieu-de-la-defaite-de-dans-la-demande-d-un-remplacement.md) | 2026-12-16 | acceptée | L'action remplacée se lit « Au lieu de la défaite de … » dans la demande d'un remplacement |
| [0863](0863-deux-remplacements-identiques-se-montrent-en-deux-entrees-identiques.md) | 2026-12-16 | acceptée | Deux remplacements identiques se montrent en deux entrées identiques |
| [0864](0864-l-entree-appliquer-d-un-remplacement-facultatif-garde-la-vignette-et-la-sous-ligne-servie.md) | 2026-12-16 | acceptée | L'entrée « Appliquer » d'un remplacement facultatif garde la vignette et la sous-ligne servie |
| [0865](0865-l-effet-qu-un-remplacement-interrompt-se-marque-en-suspens-dans-la-file.md) | 2026-12-16 | acceptée | L'effet qu'un remplacement interrompt se marque « EN SUSPENS » dans la file |
| [0866](0866-la-fenetre-de-l-ordre-des-remplacements-ne-porte-ni-entree-ni-focus-a-l-ouverture.md) | 2026-12-16 | acceptée | La fenêtre de l'ordre des remplacements ne porte ni Entrée ni focus à l'ouverture |
| [0867](0867-la-partie-d-effets-jouee-en-entier-part-du-premier-point-nomme-pas-de-la-mise-en-place.md) | 2026-12-16 | acceptée | La partie d'effets jouée en entier part du premier point nommé, pas de la mise en place |
| [0868](0868-un-clic-recu-avant-la-fin-de-la-lecture-reste-ignore-le-scenario-attend-l-etat-peint.md) | 2026-12-16 | acceptée | Un clic reçu avant la fin de la lecture reste ignoré, le scénario attend l'état peint |
| [0869](0869-make-js-e2e-cyberpunk-joue-aussi-les-scenarios-long.md) | 2026-12-16 | acceptée | `make js-e2e-cyberpunk` joue aussi les scénarios `@long` |
| [0870](0870-les-questions-de-forme-des-fiches-5-du-plateau-cyberpunk-suivent-la-recommandation-de-fable.md) | 2026-12-16 | acceptée | Les questions de forme des fiches 5.* du plateau Cyberpunk suivent la recommandation de Fable |
| [0871](0871-un-rouge-riftbound-de-la-suite-complete-ne-retient-pas-une-fermeture-cyberpunk.md) | 2026-12-16 | acceptée | Un rouge Riftbound de la suite complète ne retient pas une fermeture Cyberpunk |
| [0872](0872-les-telechargements-de-rust-sont-autorises-pour-toute-e11.md) | 2026-12-16 | acceptée | Les téléchargements de Rust sont autorisés pour toute E11 |
| [0873](0873-les-choix-techniques-d-e11-sont-tranches-par-fable-et-consignes.md) | 2026-12-17 | acceptée | Les choix techniques d'E11 sont tranchés par Fable et consignés |
| [0874](0874-fable-corrige-au-fil-de-l-eau-les-phrases-de-claude-md-et-des-agent-qu-une-livraison-rend-fausses.md) | 2026-12-17 | acceptée | Fable corrige au fil de l'eau les phrases de `CLAUDE.md` et des `.agent/` qu'une livraison rend fausses |
| [0875](0875-un-agent-peut-lancer-make-js-install-dans-son-worktree.md) | 2026-12-17 | acceptée | Un agent peut lancer `make js-install` dans son worktree |
| [0876](0876-make-db-est-rejoue-une-fois-sur-la-base-de-dev-pour-la-neuvieme-liste.md) | 2026-12-17 | acceptée | `make db` est rejoué une fois sur la base de dev pour la neuvième liste |
| [0877](0877-les-composants-officiels-de-rust-et-les-images-docker-officielles-de-base-sont-autorises-pour-e11.md) | 2026-12-17 | acceptée | Les composants officiels de Rust et les images Docker officielles de base sont autorisés pour E11 |
| [0878](0878-la-legend-perdue-sous-le-deck-se-corrige-dans-le-moteur-php-avant-son-port-en-rust.md) | 2026-12-17 | acceptée | La Legend perdue sous le deck se corrige dans le moteur PHP avant son port en Rust |
| [0879](0879-l-attaque-qui-survit-a-une-de-ses-cartes-se-corrige-dans-le-moteur-php-avant-le-port-du-combat.md) | 2026-12-17 | acceptée | L'attaque qui survit à une de ses cartes se corrige dans le moteur PHP avant le port du combat |
| [0880](0880-le-perdant-d-un-fight-garde-son-bonus-de-combat-jusqu-a-sa-defaite-meme-apres-la-fin-de-l-attaque.md) | 2026-12-17 | acceptée | Le perdant d'un fight garde son bonus de combat jusqu'à sa défaite, même après la fin de l'attaque |
| [0881](0881-un-import-de-cartes-telecharge-les-images-absentes-refresh-ecrase-les-existantes.md) | 2026-12-20 | acceptée | Un import de cartes télécharge les images absentes ; `refresh` écrase les existantes |
| [0882](0882-le-texte-alternatif-des-icones-cyberpunk-se-lit-dans-le-pdf.md) | 2026-12-20 | acceptée | Le texte alternatif des icônes Cyberpunk se lit dans le PDF, pas dans la sortie de `pdfinfo` |
| [0883](0883-le-plan-d-un-deck-a-une-racine-au-core-et-une-entite-enfant-par-plugin.md) | 2026-12-20 | acceptée | Le plan d'un deck a une racine au Core et une entité enfant par plugin |
| [0884](0884-aucun-llm-dans-le-depot-un-llm-exterieur-peut-interpreter-les-resultats-publies.md) | 2026-12-20 | acceptée | Aucun LLM dans le dépôt ; un LLM extérieur peut interpréter les résultats publiés |
| [0885](0885-le-kpi-brut-d-un-deck-et-le-kpi-d-un-deck-sur-x-parties-sont-deux-choses.md) | 2026-12-20 | acceptée | Le KPI brut d'un deck et le KPI d'un deck sur X parties sont deux choses |
| [0886](0886-un-deck-a-plusieurs-plans-de-jeu-selon-l-archetype-rencontre.md) | 2026-12-20 | acceptée ; amendée par l'[ADR 0924](0924-un-plan-de-jeu-decouvert-par-simulation-vaut-par-sa-decouverte-et-un-deck-en-a-un-par-archetype-adverse-et-par-main-de-depart.md) — la main de départ entre dans ce qui choisit un plan | Un deck a plusieurs plans de jeu, selon l'archétype rencontré |
| [0887](0887-la-circularite-arrete-la-simulation-et-la-recherche-sans-plan-la-confirme.md) | 2026-12-20 | acceptée ; amendée par l'[ADR 0896](0896-le-mcts-peut-jouer-contre-un-humain-a-la-place-de-baseline.md) — le MCTS peut aussi jouer contre un humain, à la place de `baseline` | La circularité arrête la simulation, et la recherche sans plan la confirme |
| [0888](0888-le-moteur-natif-d-un-jeu-est-un-contrat-optionnel-du-core.md) | 2026-12-23 | acceptée | Le moteur natif d'un jeu est un contrat optionnel du Core |
| [0889](0889-le-moteur-natif-annonce-ses-durees-a-cote-de-sa-reponse.md) | 2026-12-23 | acceptée | Le moteur natif annonce ses durées à côté de sa réponse |
| [0890](0890-la-chaine-de-decision-vit-dans-chaque-plugin-et-migre-en-rust-cyberpunk-d-abord.md) | 2026-12-23 | acceptée | La chaîne de décision vit dans chaque plugin et migre en Rust, Cyberpunk d'abord |
| [0891](0891-la-migration-rust-de-cyberpunk-sert-de-reference-aux-autres-jeux-sa-vitesse-recoit-une-etape.md) | 2026-12-23 | acceptée | La migration Rust de Cyberpunk sert de référence aux autres jeux, sa vitesse reçoit une étape |
| [0892](0892-un-moteur-natif-fournit-ses-parties-de-reference-au-banc-du-core.md) | 2026-12-23 | acceptée | Un moteur natif fournit ses parties de référence au banc du core |
| [0893](0893-le-service-natif-alloue-par-mimalloc.md) | 2026-12-23 | acceptée | Le service natif alloue par mimalloc |
| [0894](0894-une-simulation-refuse-l-empreinte-d-une-partie-par-un-champ-de-la-requete.md) | 2026-12-23 | acceptée ; le numéro de version tranché par Raulnet le 2026-12-23 ([le conflit](#version)) | Une simulation refuse l'empreinte d'une partie par un champ de la requête |
| [0895](0895-le-service-natif-sert-plusieurs-requetes-a-la-fois.md) | 2026-12-23 | acceptée ; la copie corrigée de `tiny_http` confirmée par Raulnet le 2026-12-23 — « Oui on garde la copie corrigée » ([le choix](#copie)) | Le service natif sert plusieurs requêtes à la fois, sur une copie corrigée de `tiny_http` |
| [0896](0896-le-mcts-peut-jouer-contre-un-humain-a-la-place-de-baseline.md) | 2026-12-23 | acceptée | Le MCTS peut jouer contre un humain, à la place de `baseline` |
| [0897](0897-les-simulations-se-cadrent-en-deux-etapes-apres-le-retrait-du-php-synthese-par-campagne-rien-de-brut.md) | 2026-12-23 | acceptée | Les simulations se cadrent en deux étapes après le retrait du PHP : une synthèse par campagne, rien de brut |
| [0898](0898-le-retrait-du-moteur-php-de-cyberpunk-la-vue-en-rust-un-gel-puis-le-rust-fait-foi.md) | 2026-12-23 | acceptée | Le retrait du moteur PHP de Cyberpunk : la vue en Rust, un gel, puis le Rust fait foi |
| [0899](0899-chaque-chantier-a-son-index-des-tasks-dans-son-dossier.md) | 2026-12-23 | acceptée | Chaque chantier a son index des tasks, dans son dossier |
| [0900](0900-les-simulations-ont-un-hasard-par-source-des-variantes-imposees-et-une-synthese-par-adversaire-position-et-main.md) | 2026-12-24 | acceptée | Les simulations ont un hasard par source, des variantes imposées et une synthèse par adversaire, position et main de départ |
| [0901](0901-les-decks-de-la-communaute-cyberpunk-se-recoltent-sans-auteur-par-leur-uuid.md) | 2026-12-24 | acceptée | Les decks de la communauté Cyberpunk se récoltent sans auteur, par leur UUID |
| [0902](0902-le-gel-du-moteur-php-cyberpunk-valide-la-transition-et-ne-laisse-aucune-reference-figee.md) | 2026-12-24 | acceptée | Le gel du moteur PHP Cyberpunk valide la transition et ne laisse aucune référence figée |
| [0903](0903-avant-le-gel-les-listes-portent-leurs-domaines-apres-e12-trois-fiches-precedent-e14.md) | 2026-12-24 | acceptée | Avant le gel les listes portent leurs domaines ; après E12, trois fiches précèdent E14 |
| [0904](0904-un-gig-interdit-de-vol-n-est-pas-offert-douze-fils-au-plafond-la-forme-d-une-main-par-types.md) | 2026-12-25 | acceptée | Un Gig interdit de vol n'est pas offert ; douze fils au plafond ; la forme d'une main par types |
| [0905](0905-un-worker-joue-les-campagnes-les-eddies-d-un-may-pay-comptent-le-contrat-reste-en-1-3-une-graine-pour-tous-les-adversaires.md) | 2026-12-25 | acceptée | Un worker joue les campagnes ; les €$ d'un « may pay » comptent ; le contrat reste en 1.3 ; une graine pour tous les adversaires |
| [0906](0906-le-vol-d-un-effet-garde-pour-voleur-l-unit-partie-gorilla-arms-s-aligne-sur-la-regle.md) | 2026-12-25 | acceptée | Le vol d'un effet garde pour voleur l'Unit partie : Gorilla Arms s'aligne sur la règle |
| [0907](0907-la-derniere-power-et-la-zone-du-voleur-parti-se-stockent-l-etat-monte-en-1-17.md) | 2026-12-25 | acceptée | La dernière Power et la zone du voleur parti se stockent : l'état monte en 1.17 |
| [0908](0908-la-value-se-decompose-en-ressources-un-document-du-core-et-un-dossier-par-jeu.md) | 2026-12-25 | acceptée | La « value » se décompose en ressources : un document du Core et un dossier par jeu |
| [0909](0909-les-values-se-situent-contre-leur-reference-la-courbe-fait-foi-et-un-combo-a-les-siennes.md) | 2026-12-26 | acceptée — complète l'[ADR 0908](0908-la-value-se-decompose-en-ressources-un-document-du-core-et-un-dossier-par-jeu.md) et corrige deux de ses réserves | Les values se situent contre leur référence, la courbe fait foi, et un combo a les siennes |
| [0910](0910-les-values-de-cyberpunk-se-relevent-a-la-fin-du-tour-quatre-entrent-dans-la-courbe-agregee.md) | 2026-12-26 | acceptée — complète l'[ADR 0909](0909-les-values-se-situent-contre-leur-reference-la-courbe-fait-foi-et-un-combo-a-les-siennes.md) | Les values de Cyberpunk se relèvent à la fin du tour, quatre entrent dans la courbe agrégée |
| [0911](0911-une-structure-versionnee-est-compatible-ou-change-de-version-majeure.md) | 2026-12-26 | acceptée | Une structure versionnée est compatible, ou elle change de version majeure |
| [0912](0912-le-siege-mcts-imagine-un-adversaire-qui-cherche-note-un-tirage-par-la-fin-de-partie-et-se-publie-contre-baseline.md) | 2026-12-26 | acceptée | Le siège MCTS imagine un adversaire qui cherche, note un tirage par la fin de partie, et se publie contre `baseline` |
| [0913](0913-la-recherche-de-cyberpunk-est-sans-memoire-tire-au-hasard-descend-par-ucb1-dans-un-arbre-partage-et-une-combo-est-une-suite-de-cartes-jouees.md) | 2026-12-26 | acceptée | La recherche de Cyberpunk est sans mémoire, tire au hasard, descend par UCB1 dans un arbre partagé, et une combo est une suite de cartes jouées |
| [0914](0914-une-suite-de-combo-ecrit-le-tour-entier-et-les-suites-du-graphe-ont-la-meme-limite-que-les-autres.md) | 2026-12-26 | acceptée ; amende le point 10 de l'[ADR 0913](0913-la-recherche-de-cyberpunk-est-sans-memoire-tire-au-hasard-descend-par-ucb1-dans-un-arbre-partage-et-une-combo-est-une-suite-de-cartes-jouees.md) | Une suite de combo écrit le tour entier, et les suites du graphe ont la même limite que les autres |
| [0915](0915-une-combo-appartient-a-ses-cartes-tout-deck-qui-les-a-y-a-acces-son-identite-est-ses-cartes-liees.md) | 2026-12-26 | acceptée ; amende le point 1 de l'[ADR 0914](0914-une-suite-de-combo-ecrit-le-tour-entier-et-les-suites-du-graphe-ont-la-meme-limite-que-les-autres.md) | Une combo appartient à ses cartes : tout deck qui les a y a accès, et son identité est ses cartes liées |
| [0916](0916-l-ecart-entre-deux-cartes-ne-change-pas-une-combo.md) | 2026-12-26 | acceptée | L'écart entre deux cartes ne change pas une combo |
| [0917](0917-les-cinq-lectures-du-contrat-des-combos-sont-validees.md) | 2026-12-26 | acceptée | Les cinq lectures du contrat des combos sont validées |
| [0918](0918-une-combo-se-classe-par-la-value-qu-elle-creuse-et-deux-cartes-du-meme-tour-en-font-une.md) | 2026-12-26 | acceptée ; amende le point 10 de l'[ADR 0913](0913-la-recherche-de-cyberpunk-est-sans-memoire-tire-au-hasard-descend-par-ucb1-dans-un-arbre-partage-et-une-combo-est-une-suite-de-cartes-jouees.md) et le point 2 de l'[ADR 0914](0914-une-suite-de-combo-ecrit-le-tour-entier-et-les-suites-du-graphe-ont-la-meme-limite-que-les-autres.md) | Une combo se classe par la value qu'elle creuse, et deux cartes du même tour en font une |
| [0919](0919-la-value-d-une-combo-se-compte-en-points-d-avance-l-adversaire-releve-apres-sa-reponse.md) | 2026-12-27 | acceptée | La value d'une combo se compte en points d'avance, l'adversaire relevé après sa réponse |
| [0920](0920-le-volume-de-la-mesure-du-budget-est-un-reglage-de-native-config-moyen-par-defaut.md) | 2026-12-27 | acceptée | Le volume de la mesure du budget est un réglage de `native_config.json`, moyen par défaut |
| [0921](0921-mcts-cherche-a-1-000-tirages-au-plateau-et-200-en-campagne-reunit-les-exemplaires-en-main-et-une-legend-face-cachee-n-a-pas-de-classification.md) | 2026-12-27 | acceptée | `mcts` cherche à 1 000 tirages au plateau et 200 en campagne, réunit les exemplaires en main, et une Legend face cachée n'a pas de classification |
| [0922](0922-l-etude-du-siege-mcts-a-32-parties-par-paire-par-defaut-reglables-et-se-livre-sur-trois-parties.md) | 2026-12-27 | acceptée | L'étude du siège MCTS a 32 parties par paire par défaut, réglables, et se livre sur trois parties |
| [0923](0923-riftbound-est-un-prototype-cyberpunk-recoit-le-plan-de-jeu-et-le-playbook-que-la-recherche-decouvre.md) | 2026-12-27 | acceptée ; précisée par l'[ADR 0926](0926-le-raccord-entre-la-recherche-et-le-playbook-recoit-ses-etapes-dans-la-feuille-de-route-de-cyberpunk-cadrees-avant-e10.md) — le raccord reçoit ses étapes, cadrées avant E10 | Riftbound est un prototype : Cyberpunk reçoit le plan de jeu et le playbook, que la recherche découvre |
| [0924](0924-un-plan-de-jeu-decouvert-par-simulation-vaut-par-sa-decouverte-et-un-deck-en-a-un-par-archetype-adverse-et-par-main-de-depart.md) | 2026-12-27 | acceptée ; amende l'[ADR 0886](0886-un-deck-a-plusieurs-plans-de-jeu-selon-l-archetype-rencontre.md) — la main de départ entre dans ce qui choisit un plan | Un plan de jeu découvert par simulation vaut par sa découverte, et un deck en a un par archétype adverse et par main de départ |
| [0925](0925-la-decouverte-produit-aussi-les-mains-de-depart-et-le-mulligan-se-decide-par-la-chance-d-une-main-meilleure.md) | 2026-12-27 | acceptée | La découverte produit aussi les mains de départ, et le mulligan se décide par la chance d'une main meilleure |
| [0926](0926-le-raccord-entre-la-recherche-et-le-playbook-recoit-ses-etapes-dans-la-feuille-de-route-de-cyberpunk-cadrees-avant-e10.md) | 2026-12-27 | acceptée ; précise l'[ADR 0923](0923-riftbound-est-un-prototype-cyberpunk-recoit-le-plan-de-jeu-et-le-playbook-que-la-recherche-decouvre.md) — l'étape qui porte le raccord n'y était pas tranchée | Le raccord entre la recherche et le playbook reçoit ses étapes dans la feuille de route de Cyberpunk, cadrées avant E10 |
| [0927](0927-un-plan-une-chaine-ou-une-combo-qui-change-en-route-est-un-drift-interrompu-sans-chemin-valide-un-break.md) | 2026-12-27 | acceptée ; précisée par l'[ADR 0929](0929-deux-plays-de-meme-premiere-carte-sont-des-drifts-mutuels-et-un-drift-peut-etre-choisi-pour-une-meilleure-value.md) — un DRIFT peut aussi être choisi, pour une meilleure value | Un plan, une chaîne ou une combo qui change en route est un DRIFT ; interrompu sans chemin valide, un BREAK |
| [0928](0928-le-play-de-cyberpunk-est-la-suite-qui-creuse-le-plus-de-value-il-vit-dans-une-bibliotheque-et-se-pese-par-matchup.md) | 2026-12-27 | acceptée ; son point 15 est tranché par l'[ADR 0929](0929-deux-plays-de-meme-premiere-carte-sont-des-drifts-mutuels-et-un-drift-peut-etre-choisi-pour-une-meilleure-value.md) — deux plays de même première carte sont des DRIFT mutuels | Le play de Cyberpunk est la suite qui creuse le plus de value ; il vit dans une bibliothèque et se pèse par matchup |
| [0929](0929-deux-plays-de-meme-premiere-carte-sont-des-drifts-mutuels-et-un-drift-peut-etre-choisi-pour-une-meilleure-value.md) | 2026-12-28 | acceptée ; précise l'[ADR 0927](0927-un-plan-une-chaine-ou-une-combo-qui-change-en-route-est-un-drift-interrompu-sans-chemin-valide-un-break.md) et tranche le point 15 de l'[ADR 0928](0928-le-play-de-cyberpunk-est-la-suite-qui-creuse-le-plus-de-value-il-vit-dans-une-bibliotheque-et-se-pese-par-matchup.md) | Deux plays de même première carte sont des DRIFT mutuels, et un DRIFT peut être choisi pour une meilleure value |
| [0930](0930-un-plan-de-jeu-est-une-suite-de-plays-dans-le-temps-decouverte-par-le-parcours-des-parties-et-le-mulligan-se-calcule-des-poids-des-cartes.md) | 2026-12-28 | acceptée | Un plan de jeu est une suite de plays dans le temps, découverte par le parcours des parties, et le mulligan se calcule des poids des cartes |
| [0931](0931-les-neuf-lectures-du-contrat-des-issues-d-un-debut-sont-validees.md) | 2026-12-28 | acceptée | Les neuf lectures du contrat des issues d'un début sont validées |
| [0932](0932-les-huit-lectures-du-contrat-d-un-play-sont-validees.md) | 2026-12-28 | acceptée | Les huit lectures du contrat d'un play sont validées |
| [0933](0933-une-campagne-garde-ses-cent-combos-les-plus-fortes-par-siege-et-par-position-aucune-sans-value-et-leurs-resultats-s-indexent-par-combo.md) | 2026-12-28 | acceptée ; amende l'[ADR 0918](0918-une-combo-se-classe-par-la-value-qu-elle-creuse-et-deux-cartes-du-meme-tour-en-font-une.md) (le grain de la limite) et le point 9 de l'[ADR 0928](0928-le-play-de-cyberpunk-est-la-suite-qui-creuse-le-plus-de-value-il-vit-dans-une-bibliotheque-et-se-pese-par-matchup.md) | Une campagne garde ses cent combos les plus fortes par siège et par position, aucune sans value, et leurs résultats s'indexent par combo |
| [0934](0934-la-commande-qui-lance-une-campagne-affiche-la-memoire-qu-elle-a-prise-rien-n-en-est-stocke.md) | 2026-12-28 | acceptée | La commande qui lance une campagne affiche la mémoire qu'elle a prise, rien n'en est stocké |
| [0935](0935-les-vingt-et-une-lectures-du-contrat-d-un-playbook-de-la-coupe-des-combos-et-de-leur-index-sont-validees.md) | 2026-12-28 | acceptée | Les vingt et une lectures du contrat d'un playbook, de la coupe des combos et de leur index sont validées |
| [0936](0936-une-chaine-est-une-suite-de-cartes-qui-ont-reellement-agi-l-une-sur-l-autre-sa-premiere-carte-est-la-racine-d-un-arbre-dont-elle-suit-une-branche.md) | 2026-12-28 | acceptée ; amende l'[ADR 0913](0913-la-recherche-de-cyberpunk-est-sans-memoire-tire-au-hasard-descend-par-ucb1-dans-un-arbre-partage-et-une-combo-est-une-suite-de-cartes-jouees.md) (ce qu'est une combo) et l'[ADR 0915](0915-une-combo-appartient-a-ses-cartes-tout-deck-qui-les-a-y-a-acces-son-identite-est-ses-cartes-liees.md) (le lien entre deux cartes) | Une chaîne est une suite de cartes qui ont réellement agi l'une sur l'autre, sa première carte est la racine d'un arbre dont elle suit une branche |
| [0937](0937-les-quatre-lectures-de-la-memoire-d-une-campagne-affichee-sont-validees.md) | 2026-12-28 | acceptée ; précise l'[ADR 0934](0934-la-commande-qui-lance-une-campagne-affiche-la-memoire-qu-elle-a-prise-rien-n-en-est-stocke.md) (« rien au Core ») | Les quatre lectures de la mémoire d'une campagne affichée sont validées |
| [0938](0938-les-quinze-lectures-du-contrat-d-une-chaine-sont-validees.md) | 2026-12-29 | acceptée ; précise l'[ADR 0936](0936-une-chaine-est-une-suite-de-cartes-qui-ont-reellement-agi-l-une-sur-l-autre-sa-premiere-carte-est-la-racine-d-un-arbre-dont-elle-suit-une-branche.md) | Les quinze lectures du contrat d'une chaîne sont validées |
| [0939](0939-une-carte-jouee-pendant-le-tour-adverse-est-un-play-et-peut-commencer-une-chaine.md) | 2026-12-29 | acceptée ; modifie la section « Les tours qui comptent » du contrat des chaînes, que l'[ADR 0938](0938-les-quinze-lectures-du-contrat-d-une-chaine-sont-validees.md) avait laissée telle quelle | Une carte jouée pendant le tour adverse est un play et peut commencer une chaîne |
| [0940](0940-le-siege-choisit-entre-un-play-fort-mais-sensible-au-contre-et-un-play-moins-fort-qui-garde-plusieurs-drift.md) | 2026-12-29 | acceptée ; consigne pour le cadrage d'E18 et d'E19 | Le siège choisit entre un play fort mais sensible au contre et un play moins fort qui garde plusieurs DRIFT |
| [0941](0941-un-counter-est-une-categorie-de-play-un-play-en-porte-une-ou-deux.md) | 2026-12-29 | acceptée ; consigne pour le contrat d'un play (fiche 1.2), le relevé du contre (fiche 2.2) et le cadrage d'E18 et d'E19 | Un counter est une catégorie de play ; un play en porte une ou deux |
| [0942](0942-le-siege-lit-le-contexte-et-tient-un-livre-de-croyance-sur-son-adversaire.md) | 2026-12-29 | acceptée ; consigne pour le cadrage d'E18 et d'E19 | Le siège lit le contexte et tient un livre de croyance sur son adversaire |
