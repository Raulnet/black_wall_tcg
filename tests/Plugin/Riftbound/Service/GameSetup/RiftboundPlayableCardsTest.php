<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Effect\CompiledInstruction;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\AdditionalCost;
use App\Plugin\Riftbound\Game\Play\AlternatePlayCost;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Trigger\UnemittedEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundBaseView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayableCards;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView;
use App\Plugin\Riftbound\Service\GameSetup\UnplayableLayer;
use App\Plugin\Riftbound\Service\GameSetup\UnplayableReason;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Ce que ce moteur sait jouer, mesuré sur le corpus réel** — pas déclaré, mesuré.
 *
 * C'est le seul endroit où le périmètre de la tranche est *une mesure*, et c'est pour ça qu'il vit
 * dans un test plutôt que dans un tableau du code : les listes ci-dessous sont ce que le corpus
 * rend aujourd'hui, et le jour où un set arrive elles doivent bouger visiblement — même rôle que
 * `resources/deck-baseline/` pour les distributions de KPI.
 *
 * <a id="balayage"></a>
 * ## Le test qui manquait, et pourquoi il manquait
 *
 * La task-03 affirmait mesurer « exactement cinq unités vanilla » avec un test qui tenait une main
 * contenant *exactement ces cinq cartes*. Il prouvait qu'elles étaient offertes, jamais qu'aucune
 * sixième n'existait — et il est resté vert quand la task-04 en a fait entrer une. Le balayage du
 * corpus entier (`test_the_corpus_yields_exactly_this_playable_list`) est ce qui répond enfin à la
 * question posée, et `riftbound:effects:coverage` publie la même mesure hors des tests.
 *
 * <a id="liste"></a>
 * ## Les onze cartes que ce moteur sait jouer
 *
 * | Carte | Identifiant | Coût | Ce qu'elle exécute |
 * |---|---|---|---|
 * | Shipyard Skulker | `ogn-175-298` | 3 Energy | — |
 * | Pakaa Cub | `ogn-135-298` | 3 Energy | — (`[Hidden]` seul, 811.3) |
 * | Vanguard Sergeant | `ogn-219-298` | 4 Energy | — |
 * | Playful Phantom | `ogn-049-298` | 5 Energy | — |
 * | Mega-Mech | `ogn-088-298` | 7 Energy | — |
 * | Mountain Drake | `ogn-142-298` | 9 Energy | — |
 * | **Yordle Explorer** | `sfd-100-221` | 4 Energy | — en résolvant ; « when you play a card with Power cost 🌈🌈 or more, draw 1 » |
 * | **Cloud Drake** | `ven-048-166` | 6 Energy | — en résolvant ; « when you play me, draw 1 » (383.4.a) |
 * | Consult the Past | `ogn-083-298` | 4 Energy | Draw 2 |
 * | Premonition | `sfd-087-221` | 2 Energy + 3 Power | Draw 3 |
 * | Progress Day | `ogn-114-298` | 6 Energy + 1 Power | Draw 4 |
 *
 * **Les deux sorts à Power sont ce que la task-03 n'avait pas** : ses cinq unités étaient toutes en
 * Energy pure, si bien que le paiement en Power (164.2.b, un Recycle) était écrit et éprouvé en
 * unitaire sans jamais être atteint par une partie réelle. `Premonition` demande 3 Power Mind.
 *
 * **Les deux unités en gras sont ce que la tranche 2 a fait entrer**, et leur colonne « exécute »
 * est vide à dessein : une capacité déclenchée ne s'exécute pas quand sa carte résout (383.3), donc
 * `RiftboundPlayableCard::$effect` est `null` pour elles deux. Ce qu'elles exécutent est dans
 * `RiftboundEffectCompiler::compileAbility()`, et il part quand la condition est remplie.
 *
 * **Deux autres cartes du corpus écoutent sans être jouables**, et c'est le point de la tranche :
 * `Grove of the God-Willow` (`ogn-280-298`, un battlefield) et `Lady of Luminosity - Starter`
 * (`ogs-021-024`, une Legend) ne se jouent pas depuis une main, et leurs capacités partent quand
 * même — c'est le montage qui les a posées.
 *
 * <a id="ecartes"></a>
 * ## Ce qui est écarté, et pourquoi
 *
 * - **cinq unités de plus ont un artefact vide et sont des tokens** (`Recruit` ×4, `Reflection`) :
 *   la 179 en fait des non-cartes, jamais présentes dans une main ;
 * - **trente-six unités n'ont QUE des mots-clefs**, et elles restent dehors parce que les leurs
 *   agissent à l'entrée : `accelerate` est un coût additionnel optionnel (355.1.a), `shield`,
 *   `temporary` et `ambush` changent ce qui arrive sur le plateau. `hidden` a quitté cette liste —
 *   la 811.3 dit qu'une carte qui le porte se joue normalement sans rien changer ;
 * - **230 sorts sur 233**, chacun sous un motif que `riftbound:effects:coverage` compte ;
 * - **les déclenchements qui restent refusés**, et ils le sont sous trois motifs distincts :
 *   `unemitted_event` (l'événement n'arrive pas dans ce moteur — `conquered` attend le combat),
 *   `unsupported_trigger` (une logique, un filtre, un rôle, ou un champ de sujet non évalué) et
 *   `trigger_subject_unknown` (la grammaire a consommé une restriction sans la représenter — un
 *   trou de pipeline, tarifé dans `report-gaps`, pas une limite du moteur).
 *
 * <a id="inertes"></a>
 * ## Douze cartes de plus depuis le 2026-08-16, et elles ne s'ajoutent pas de la même façon
 *
 * La décision de Raulnet (`EventProducer` `#grain`) pose un refus sur **la plus petite action qui
 * mentirait**, jamais sur la carte entière. Une capacité déclenchée qui ne peut pas partir dans ce
 * moteur n'est donc plus un motif de refus, et douze cartes entrent dans la liste par ce chemin —
 * sous deux régimes qu'il ne faut pas confondre :
 *
 * | Régime | Cartes | Ce qui garantit qu'elles ne mentent pas |
 * |---|---|---|
 * | **inerte par vacuité** | `Flame Chompers`, `Mask Mother` (« when you discard me »), `Fiora, Worthy` ×2 (« when a unit becomes Mighty ») | rien ne défausse, rien ne change une Might — le fait ne peut pas arriver |
 * | ~~**Move retenu**~~ | les huit « *When I move* », dont `Traveling Merchant` | leur Standard Move était **refusé** (`RefusalCode::ListenerEventUnemitted`) — **fini le 2026-08-25** |
 *
 * **La colonne de gauche est vide aujourd'hui, et c'est la prédiction de la ligne du dessous qui
 * s'est réalisée deux fois** : `Flame Chompers` et `Mask Mother` sont retournées au refus le
 * 2026-08-24 (l'émetteur `card_discarded` de la 7b), les deux `Fiora, Worthy` le 2026-08-25
 * (l'émetteur `became_mighty` de la task-25, `#became-mighty-referme`). Les deux lignes sont
 * gardées telles quelles : ce sont les seules du dépôt dont une **baisse** soit une bonne nouvelle,
 * et effacer la table effacerait ce qu'elle a servi à mesurer.
 *
 * **ET LA SECONDE LIGNE EST VIDE DEPUIS LE 2026-08-25 (task-37), donc la table entière l'est.** Le
 * second régime disait ceci, et c'était vrai neuf jours :
 *
 * > Le second régime est le seul du dépôt où une carte est jouable *parce qu'*une action lui est
 * > retirée. `RiftboundMoveViewTest` tient l'autre bout : ces huit unités n'apparaissent dans aucune
 * > offre de Move, et les autres bougent toujours.
 *
 * `move_completed` (455) a son émetteur, donc le **cas 2** de `EventProducer` `#grain` n'a plus
 * d'exemple : les huit sortent de cette liste (`#huit-de-moins`), le code de refus est retiré, et
 * `RiftboundMoveViewTest` affirme désormais l'inverse — **les deux unités sont offertes**.
 *
 * **La prédiction s'est donc réalisée TROIS fois, et la troisième a emporté un cas entier.** C'est
 * ce que la table existe pour montrer, et c'est pourquoi elle est barrée plutôt qu'effacée.
 *
 * **Ces douze-là n'étaient pas acquises**, et c'est la différence avec les douze premières : un
 * `no_producer` est daté du moteur (`UnemittedEvent` `#date`). Le jour où la task-18 livre les
 * émetteurs de combat, les cartes qui restent redeviennent refusées et cette liste raccourcit
 * encore — ce qui est le comportement voulu, pas une régression.
 */
final class RiftboundPlayableCardsTest extends KernelTestCase
{
    /**
     * **709 — les quatre capacités du corpus qui écoutent `became_mighty`**, deux cartes en deux
     * impressions chacune.
     *
     * `Fiora, Worthy` est une **Unit Champion** (donc une main peut la tenir, et elle sortait de
     * `PLAYABLE` en même temps que cette liste est née) ; `Grand Duelist` est une **Legend**, que le
     * montage pose et qu'aucune main ne tient — d'où deux cartes qui bougent et quatre capacités qui
     * se referment.
     */
    private const BECAME_MIGHTY_LISTENERS = [
        'sfd-180-221',   // Fiora, Worthy — « when a unit you control becomes [Mighty], you may pay… »
        'sfd-180a-221',  // Fiora, Worthy — seconde impression
        'sfd-205-221',   // Grand Duelist — « when one of your units becomes [Mighty], you may exhaust me… »
        'sfd-251-221',   // Grand Duelist — seconde impression
    ];

    /**
     * **466.2.c.3 — les QUATRE capacités du corpus dont le sujet est `role: controller`**, et le
     * motif qui les refuse aujourd'hui (`#le-here-attend-la-tranche-2`).
     *
     * Les trois premières sont des **Battlefields** qui disent « *When you defend **here*** » ; la
     * quatrième dit « *at a battlefield* » et bute plus tôt, sur un sujet que la grammaire n'a pas
     * enregistré. Elles sont nommées plutôt que comptées parce que ce sont elles, et elles seules,
     * que le `participantInstanceIds` de la tranche 2 rendra audibles.
     */
    /**
     * **466.2.c.3 — les cartes du corpus qui ENTENDENT une désignation, mesurées**
     * (`#les-designations-ont-deux-auditeurs`).
     *
     * Elle a valu `[]` du 2026-08-26 au 2026-08-27, et c'est ce vide-là que la tranche 1 de la
     * task-40 avait publié : un émetteur écrit et sans auditeur, le quatrième du dépôt. Le
     * remplacer par une liste plutôt que de relever le zéro est ce qui garde le test vrai quand
     * elle grandira.
     *
     * **ELLE DOUBLE LE 2026-09-02 (task-56) — 4 → 8**, et c'est le plus gros mouvement qu'elle ait
     * connu. Aucun émetteur n'a été écrit : ce que les quatre entrantes avaient en commun est un
     * effet qui **agit sur la source du déclenchement** (« *give **me** +2 [M]* », « *ready
     * **me*** ») ou qui **balaie un ensemble** (« *deal 3 to all enemy units here* »), c'est-à-dire
     * les deux formes que la 355.10.d déclare non choisies. Un Attack Trigger n'avait donc pas
     * besoin d'une cible pour entrer — il lui suffisait de ne plus en demander une qui n'existe pas.
     */
    private const DESIGNATION_LISTENERS_THAT_COMPILE = [
        // 355.14 (task-145) — `Volibear, Furious` : « *deal 5 damage split among any number of
        // enemy units here* », la répartition est le dixième arrêt.
        'ogn-041-298',
        'ogn-041a-298',
        // 740.2.a (task-145) — `Mask of Foresight` : « *attacks or defends ALONE* ».
        'ogn-060-298',
        'ogn-076-298',
        'ogn-076a-298',
        // 359.3.f.1 (task-149) — `Ava Achiever` : « *play a card with [Hidden] from your hand here* ».
        'ogn-107-298',
        'ogn-119-298',
        'ogn-119a-298',
        'ogn-121-298',
        'ogn-121a-298',
        'ogn-130-298',
        'ogn-131-298',
        'ogn-148-298',
        // task-154 T1 — `Warwick, Hunter` (« *When I attack, kill all damaged enemy units here* ») :
        // le filtre `is_damaged` (142.2) se lit, donc la carte entre.
        'ogn-159-298',
        'ogn-200-298',
        'ogn-238-298',
        'ogn-238a-298',
        // 190.2.b (task-160) — `Nine-Tailed Fox` ×3 : « *When an enemy unit attacks a battlefield you
        // control* », le lieu contrôlé se lit (`TriggerListener` `#un-battlefield-que-tu-controles`).
        'ogn-255-298',
        // 468.7.c (task-159) — `Fortified Position` : « *When you defend here, … this combat* ».
        'ogn-279-298',
        'ogn-285-298',
        'ogn-303-298',
        'ogn-303-star-298',
        'rad-045-167', // task-211 — `K'Sante, Dauntless` : « *When I attack or defend, double the [Shield] …* »
        'rad-045a-167', // task-211 — `K'Sante, Dauntless` : « *When I attack or defend, double the [Shield] …* »
        'rad-085-167', // task-188 : entrée avec le Set
        'rad-112-167', // corpus 2026-10-11 : 15 cartes Radiance révélées après la 223
        'rad-112a-167', // corpus 2026-10-11 : 15 cartes Radiance révélées après la 223
        'rad-133-167', // corpus 2026-10-11 : 15 cartes Radiance révélées après la 223
        'rad-133a-167', // corpus 2026-10-11 : 15 cartes Radiance révélées après la 223
        'rad-137-167', // task-188 : entrée avec le Set
        'rad-137a-167', // task-188 : entrée avec le Set
        'rad-156-167', // task-227 : « one or more friendly units attack here », un déclencheur de groupe (383.4.e.2.a)
        'rad-161-167', // task-188 : entrée avec le Set
        'rad-180-167', // task-188 : entrée avec le Set
        'sfd-016-221',
        'sfd-020-221',
        'sfd-020a-221',
        'sfd-024-221',
        'sfd-028-221',
        'sfd-028a-221',
        'sfd-082-221',
        'sfd-082a-221',
        // 468.7.c (task-159) — `Fiora, Peerless` : « *When I attack or defend one on one, … this combat* ».
        'sfd-110-221',
        'sfd-110a-221',
        'sfd-126-221',
        'sfd-128-221',
        // 425 / 437.1 (task-136) — `Rek'Sai, Swarm Queen` : « *When I attack, you may reveal the
        // top 2 … You may play one … If the played card is a unit, you may play it here.* » Sa
        // case « *here* » (359.3.f.1) est la SEULE du corpus sur un `play` en résolution.
        'sfd-170-221',
        'sfd-170a-221',
        // 355.13 (task-161) — `Azir, Sovereign` ×2 : « *you may move any number of your token units* ».
        'sfd-177-221',
        'sfd-177a-221',
        'sfd-190-221', // task-169 — 825.4, [Unique] sans effet
        'sfd-215-221',
        'sfd-227-221',
        'sfd-227-star-221',
        'sfd-230-221',
        'sfd-230-star-221',
        'unl-056-219',
        'unl-065-219',
        'unl-119-219',
        'unl-119a-219',
        'unl-137-219',
        'unl-143-219',
        'unl-143a-219',
        // task-185 — Atakhan : « the defender must kill one of their units here » (412.1).
        'unl-170-219',
        'unl-176-219',
        'unl-176a-219',
        // task-186 — Daisy! : « *When I attack while your units have all 4 tags* » (383.2.a, un `and`).
        'unl-196-219',
        'ven-009-166',
        'ven-019-166',
        'ven-019a-166',
        'ven-020-166',
        // 479.2 (task-149) — `Dame the Despoiler` : « *set my Might to the Might of a unit at my battlefield* ».
        'ven-041-166',
        'ven-079-166',
        // 355.13 (task-197) — `Corrupted Dragon` : « *you may move any number of enemy units here …* ».
        'ven-091-166',
        'ven-135-166',
        'ven-135a-166',
        'ven-136-166',
        'ven-136a-166',
        'ven-171-166',
        'ven-180-166',
        'ven-184-166',
        'ven-187-166',
        'ven-sp3-006',
    ];

    /** @var array<string, string> vide depuis la task-159 — la table reste pour le jour où un refus y revient */
    private const DESIGNATION_HERE_LISTENERS = [
        // **Task-159 : `Fortified Position` (ogn-279-298) a quitté cette table et ENTRE** — la durée
        // « *this combat* » est une valeur d'`EffectDuration` (468.7.c, schéma 1.66).
        // **Task-129 : `Ravenbloom Conservatory` (sfd-215-221) a quitté cette table et ENTRE** — le
        // `place_in_zone` qu'elle nommait est écrit (124), donc « *If it's a spell, put it in your
        // hand* » résout. Elle est désormais dans `DESIGNATION_LISTENERS_THAT_COMPILE`, le même
        // mouvement que `Loyal Pup` juste en dessous : un refus nommé, puis fermé.
        // **Task-125 : `Loyal Pup` (sfd-126-221) a quitté cette table et ENTRE** — le troisième
        // motif qu'elle traverse est tombé, « *move me there* » lisant le Battlefield du Showdown
        // courant (466.2.c). Elle est désormais dans `DESIGNATION_LISTENERS_THAT_COMPILE`, et
        // c'est le mouvement que ce tableau existe pour rendre visible : un trou de pipeline
        // devenu une limite de moteur, puis fermé.
    ];

    /** Voir `#liste` — la mesure, pas une déclaration. */
    private const VANILLA_UNITS = [
        'ogn-175-298' => 3,
        'ogn-219-298' => 4,
        'ogn-049-298' => 5,
        'ogn-088-298' => 7,
        'ogn-142-298' => 9,
    ];

    /**
     * Toute la liste, sorts compris — voir `#liste`.
     *
     * Séparée de `VANILLA_UNITS` parce que les deux répondent à des questions différentes : celle-ci
     * borne le corpus (« et rien d'autre »), l'autre vérifie les coûts d'une main précise.
     */
    /**
     * <a id="plateau-vide"></a>
     * **Cette liste est celle d'un plateau SANS unité, et depuis la task-16 c'est une précision qui
     * compte.** La 355.8 fait dépendre la jouabilité d'un sort ciblé de l'état du plateau : « Deal 3
     * to a unit » n'a aucune cible légale quand il n'y a pas d'unité, donc la carte n'est pas
     * offerte — et le lendemain, elle l'est. La liste jouable a cessé d'être une fonction du seul
     * corpus, ce que {@see self::PLAYABLE_WITH_A_UNIT_ON_THE_BOARD} mesure de l'autre côté.
     */
    /**
     * <a id="six-de-plus"></a>
     * **Elle s'est ALLONGÉE le 2026-08-25, de 22 à 28, et c'est le résultat de la tranche 1 de la
     * task-23.** `[Assault X]` (807) et `[Shield X]` (814) cessent de refuser une carte, parce
     * qu'ils sont désormais **appliqués** par le `LayersResolver` : la Might d'une unité désignée
     * attaquante ou défenseure vaut son imprimée plus X, donc la 142.4.b compare le bon nombre.
     *
     * Six cartes entrent — `Chemtech Enforcer`, `Stalwart Poro`, `Daring Poro` ×2, `Petty Officer`,
     * `Laurent Duelist` —, et deux autres deviennent exécutables **sans** entrer ici : `Zephyr
     * Sage` et `Garen, Rugged` coûtent 6 Energy + 1 Power d'un domaine que les runes **Mind** de ce
     * balayage ne produisent pas (`TARGETED_SPELLS` `#trois-et-pas-sept` décrit la même limite du
     * montage, vue depuis les sorts).
     *
     * **`Chemtech Enforcer` est la seule des six à faire quelque chose**, et c'est la carte que la
     * tranche 7b de la task-19 avait désignée comme son cas canonique en se trompant sur ce qui la
     * bloquait : son `[Assault 2]` la refusait, pas son effet. Elle porte « *when you play me,
     * discard 1* », donc elle est le **premier producteur de corpus** de l'attente `choice`
     * (423.1.a) — écrite et inatteignable depuis le 2026-08-24
     * (`docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md#7b-sans-carte`).
     *
     * <a id="deux-de-moins"></a>
     * **Elle avait RACCOURCI le 2026-08-24, de 24 à 22, et c'était le résultat de la tranche 7b.**
     * `Flame Chompers` (ogn-006-298) et `Mask Mother` (ven-094-166) écoutent `card_discarded` : le
     * fait n'avait aucun producteur, donc leur déclencheur était inerte et la carte jouable par
     * vacuité (cas 1 de `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action`). La 7b a écrit le handler `discard` (423)
     * et son émetteur — le déclencheur part désormais, et son effet (`cost_gated` pour l'une, un
     * `modifier` pour l'autre) n'est pas exécutable, donc les deux cartes sont **retournées au
     * refus**.
     *
     * C'est le mouvement que `EventProducer` `#vacuite` annonce mot pour mot — « une capacité
     * inerte redevient bloquante le jour où un émetteur ou un handler naît » — et le seul chiffre
     * de ce dépôt dont une **baisse** est une bonne nouvelle.
     *
     * <a id="deux-de-moins-encore"></a>
     * **Et elle a RACCOURCI une seconde fois le 2026-08-25, de 28 à 26** (task-25) — même mouvement,
     * même raison, troisième occurrence. Les deux `Fiora, Worthy` (sfd-180-221, sfd-180a-221)
     * écoutent `became_mighty` (709) : le fait arrivait depuis la task-23 et personne ne le criait,
     * donc leur déclencheur était inerte et la carte jouable par vacuité. `Cleanup::observeMight()`
     * le crie désormais, le déclencheur part, et son effet — un paiement optionnel en résolution
     * (`unsupported_node: cost_gated`, la 420.3 de `Death from Below`) — n'est pas exécutable :
     * les deux cartes sont **retournées au refus**.
     *
     * Les deux autres écoutantes de la 709, `Grand Duelist` (sfd-205-221, sfd-251-221), n'ont jamais
     * figuré ici et n'en sortent donc pas : ce sont des **Legends**, que le montage pose et
     * qu'aucune main ne tient (`RiftboundEffectCompiler::listeners()` `#ecouter-n-est-pas-jouer`).
     */
    /**
     * <a id="ganking-une-seule"></a>
     * **Elle a gagné UNE carte le 2026-08-25** — `Laurent Bladekeeper` (sfd-096-221), et c'est la
     * tranche 1 de la task-28 : `[Ganking]` (810) cesse de refuser une carte parce que
     * `StandardMove` l'applique enfin (144.4.c.1).
     *
     * **UNE sur les seize que le mot-clef retenait**, et c'est le renseignement. Trois cartes
     * seulement quittent le refus au corpus entier — les quinze autres sont refusées **plus
     * profond**, chacune par sa propre capacité (`unsupported_ability: activated`, `static`,
     * `replacement`, `unsupported_trigger: filters`, `unemitted_event: conquered`…). Un mot-clef qui
     * refusait une carte n'était pas son seul obstacle : c'était simplement le premier rencontré.
     *
     * Des deux autres entrantes, **aucune n'est ici**, et le motif est le **paiement** et jamais le
     * mot-clef : `Nocturne, Horrifying` (ogn-194-298) coûte 4 Energy + 1 Power **Chaos** et
     * `Vault Breaker` (unl-010-219) 1 Energy + 1 Power **Fury**, deux domaines que les runes
     * **Mind** de ce balayage ne produisent pas (164.2.b). C'est le même motif que les six sorts
     * ciblés absents de la seconde liste (`#trois-et-pas-sept`).
     *
     * <a id="huit-de-moins"></a>
     * **ET ELLE A RACCOURCI DE HUIT LE 2026-08-25, de 29 à 21 — la plus grosse baisse jamais
     * mesurée ici, et la QUATRIÈME occurrence du même mouvement** (task-37). `move_completed` (455)
     * a son émetteur : `StandardMove` le crie, donc les huit cartes dont le déclencheur écoutait
     * leur **propre Move** cessent d'être inertes et retournent au refus.
     *
     * | Carte | Ce qui la refuse maintenant |
     * |---|---|
     * | `Traveling Merchant` (ogn-185-298) | `unsupported_trigger: role:none`, puis son effet `cost_gated` |
     * | `Apprentice Smith` (sfd-041-221), `Stellacorn Herder` (sfd-048-221) | `unsupported_trigger: role:none` |
     * | `Treasure Hunter` (sfd-130-221), `Imposing Challenger` (unl-105-219) | idem |
     * | `Hwei, Brooding Painter` (unl-080-219) | idem — et c'était un **Chosen Champion** exécutable |
     * | `Pakaa Protector` (ven-033-166), `Shadow Order Disciple` (ven-095-166) | idem |
     *
     * **Ce n'est PAS le cas 1 de `#grain-action` cette fois, c'est le cas 2 — et il DISPARAÎT avec
     * elles.** Les trois baisses précédentes levaient une inertie « gratuite » ; celle-ci lève la
     * seule inertie qui se **payait** — ces huit cartes étaient jouables *parce que* leur Move était
     * retenu, et la retenue est partie avec le verdict (`EventProducer` `#le-cas-2-est-vide`). Elles
     * y gagnent leur Move et y perdent leur place ici : c'est le même échange, vu des deux côtés.
     *
     * **Aucune n'entre dans la colonne des jouables avec effet**, et c'est mesuré : les 44
     * écoutantes de `move_completed` du corpus sont **toutes** refusées, 41 sur leur
     * `reference.role` et les trois autres sur leur rôle ou leur effet
     * (`.agent/mesures.md#move-completed-remesure`).
     */
    /**
     * <a id="vingt-quatre-gear"></a>
     * **ELLE A DOUBLÉ LE 2026-08-26 — de 24 à 48, et c'est le plus gros gain jamais mesuré ici**
     * (task-38). La 337.2 met le Gear dans la même phrase que l'unité et la 359.2.d dit où il
     * arrive ; `kindOf()` ne les classait pas, donc **aucun des 115 Gear du corpus** n'était offert
     * depuis une main — la 25e ligne d'une liste jouable qui en comptait 24.
     *
     * **VINGT-QUATRE entrent, sur les 27 qui compilent** (`riftbound:effects:coverage` : les 25
     * Equipment de la task-30, plus `Doran's Ring` et `Eye of the Herald`). Les trois absentes le
     * sont pour le motif du **paiement** et jamais du type — `Poro Snax` (1 Energy + 1 Power
     * **Calm**), `Heart of Dark Ice` (3 + 1 Calm), `Sacred Shears` (2 + 1 **Order**) demandent un
     * Power d'un domaine que les runes **Mind** de ce balayage ne produisent pas (164.2.b). C'est
     * le motif des six sorts ciblés absents (`#trois-et-pas-sept`), pour la sixième fois.
     *
     * **Les 88 autres Gear restent refusés par leur TEXTE**, groupés par motif :
     * `unsupported_ability` 24, `unsupported_effect` 21, `unsupported_keyword` 11 (dont les quatre
     * `[Quick-Draw]` de la 819, `MightKeyword` ne l'appliquant pas), `unsupported_node` 10,
     * `unsupported_trigger` 9, `unemitted_event` 8, `trigger_subject_unknown` 3,
     * `targeting_effect` 2. Un Gear n'entre donc pas « parce que c'est un Gear » — il entre par la
     * même porte que tout le monde, la 340.1 (`#jouable`).
     *
     * **L'ÉCART entre les deux listes reste 6**, ce qui est la lecture qui compte : aucun de ces
     * vingt-quatre ne cible à la pose (un `[Equip]` est une capacité **activée**, 818.1), donc ils
     * entrent des deux côtés — comme `[Ganking]` et `[Ambush]` avant eux, et pour la même raison.
     *
     * <a id="scrapheap"></a>
     * **ELLE GAGNE UNE LIGNE LE 2026-08-26 — 48 → 49 (task-40, tranche 1), et l'entrante n'est pas
     * celle qu'on attendait.** La tranche livre les deux émetteurs de désignation (466.2.c.3), et
     * son cadrage annonçait **zéro** entrée de ce côté ; c'est vrai des désignations — aucune des 65
     * capacités qui les écoutent ne compile. Ce qui entre vient de l'autre moitié de la tranche :
     * `Scrapheap` (ogn-182-298), « *When this is played, discarded, or killed, draw 1* », dont les
     * **trois** événements ont un émetteur depuis longtemps et que seul le refus en bloc du
     * `trigger.logic` retenait (`RiftboundEffectCompiler::assertEventLogic()`
     * `#or-nest-pas-une-logique`).
     *
     * **L'ÉCART reste 6** : `Scrapheap` ne cible pas, donc elle entre des deux côtés — pour la
     * quatrième fois de suite, ce qui est ce qui distingue une capacité qui écoute d'une capacité
     * qui vise.
     *
     * <a id="cinq-declenchees-qui-ciblent"></a>
     * **ET ELLE GAGNE CINQ LIGNES LE 2026-08-27 — 49 → 54 (task-40, tranche 3)**, la cible d'une
     * capacité **déclenchée** (355.5.b). Les cinq sont des unités dont le texte vise quelqu'un
     * quand leur capacité part, et que `assertNoTarget()` refusait **entières** jusque-là :
     *
     * | Carte | Ce qu'elle imprime |
     * |---|---|
     * | `Crackshot Corsair` (ogn-130-298) | « *When I attack, deal 1 to an enemy unit **here*** » |
     * | `Riptide Rex` (ogn-092-298) | « *When you play me, deal 6 to an enemy unit at a battlefield* » |
     * | `Ruined Rex` (unl-067-219) | « *[Deathknell] — Deal 4 to an enemy unit* » |
     * | `Gem Jammer` (sfd-007-221) | « *When you play me, give a unit [Ganking] this turn* » |
     * | `Field Musicians` (ven-026-166) | « *When you play me, give a unit +3 [M] this turn* » |
     *
     * **QUATRE des NEUF cartes que la tranche ouvre n'entrent PAS ici**, et les deux motifs sont
     * mesurés : `Navori Fighting Pit` (ogn-283-298) est un **Battlefield**, que le montage pose et
     * qu'aucune main ne tient ; `Whiteflame Protector` (2 **Calm**), `Harnessed Dragon` (2
     * **Order**) et `Inviolus Vox` (2 **Fury**) demandent un Power d'un domaine que les runes
     * **Mind** de ce balayage ne produisent pas (164.2.b) — le motif du paiement, pour la neuvième
     * fois. C'est la distinction que ce fichier énonce depuis la task-16, une fois de plus : cette
     * liste compte ce qu'une **main** peut offrir, `riftbound:effects:coverage` compte des
     * **compilations**.
     *
     * <a id="six-empowered"></a>
     * **ET ELLE GAGNE SIX LIGNES LE 2026-08-27 — 54 → 60 (task-41, tranche 3)**, l'Empowered
     * Ability (828.1.b.1). Les six sont des unités de Vendetta dont le `[Empowered] >` accorde ce
     * que ce moteur sait appliquer, et dont le coût du `[Empower]` est servi par la tranche 2 :
     *
     * | Carte | Ce que son `[Empowered] >` accorde | Couche |
     * |---|---|---|
     * | `Shadow Fiend` (ven-014-166) | « *I have [Assault 3]* » | 479.3 |
     * | `Covert Informant` (ven-057-166) | « *When I move, draw 1* » | 828.1.d — un écouteur |
     * | `Ambessa, The Wolf` (ven-084-166, ven-084a-166) | « *I have +3 [M]* » | 479.4 |
     * | `Kinkou Lifeblade` (ven-093-166) | « *I have +1 [M] et [Ganking]* » | les DEUX |
     * | `Solari Sunhawk` (ven-122-166) | « *I have +1 [M]* » | 479.4 |
     *
     * **UNE SEPTIÈME entre dans la couverture et PAS ici** — `Brutal Hunter` (ven-070-166), dont le
     * `[Empowered] >` accorde exactement ce que `Kinkou Lifeblade` accorde : elle coûte **3 Energy
     * + 1 Power Body** à la pose, et les runes **Mind** de ce balayage ne produisent pas ce
     * domaine (164.2.b). C'est le motif du **paiement** pour la dixième fois, et c'est la
     * distinction que ce fichier énonce depuis la task-16 : cette liste compte ce qu'une **main**
     * peut offrir, `riftbound:effects:coverage` compte des **compilations**.
     *
     * **L'ÉCART reste 7** : aucune des six ne cible à la pose — un `[Empower]` est une capacité
     * **activée** (827.1) et une Dependent Ability est une **passive** (363), donc elles entrent
     * des deux côtés. C'est la cinquième fois de suite, et c'est ce qui distingue une permission
     * d'un ciblage.
     *
     * **L'ÉCART reste 7**, et il faut lire pourquoi : les cinq entrantes ciblent toutes, et aucune
     * n'entre pour autant dans la seule liste du bas. La 355.8 gouverne la mise sur la Chain de
     * l'**item**, or ce sont leurs **capacités** qui visent — la carte, elle, n'exécute rien en
     * résolvant (`compileAbility()` `#une-capacite`), donc sa jouabilité ne dépend d'aucun plateau.
     * Ce qui arrive quand la capacité part sur un plateau vide est écrit ailleurs, et c'est un
     * refus et non un silence : `PlayCard` `#retiree` retire l'item (355.8, 383.3.a.2).
     *
     * <a id="six-accelerate"></a>
     * **ET ELLE GAGNE SIX LIGNES LE 2026-08-27 — 60 → 66 (task-42, tranche 1)**, `[Accelerate]`
     * (805). Le mot-clef cesse de refuser une carte parce qu'il a enfin un **applicateur** — le
     * Total Cost de la 356 et le remplacement de la 805.6 —, donc les six entrent par la porte de
     * tout le monde, la 340.1 :
     *
     * | Carte | Ce qu'elle porte en plus d'`[Accelerate]` |
     * |---|---|
     * | `Blazing Scorcher` (ogn-001-298) | **rien** — les deux seules du corpus à n'avoir que ce mot-clef |
     * | `Legion Rearguard` (ogn-010-298) | idem |
     * | `Kai'Sa, Survivor` (ogn-039-298, ogn-039a-298, ven-sp1-006) | « *When I conquer, draw 1* », que la task-40 a rendu audible |
     * | `Sharkling` (unl-006-219) | `[Assault 4]`, que le résolveur applique depuis la task-23 |
     *
     * **TRENTE-TROIS des 39 porteuses sont refusées PLUS PROFOND** et n'entrent donc ni ici ni dans
     * la couverture — un mot-clef qui refusait une carte n'était pas son seul obstacle, c'était le
     * premier rencontré (`.agent/mesures.md#ganking-remesure`, pour la quatrième fois).
     *
     * **L'ÉCART reste 7 pour la sixième fois de suite** : un coût additionnel ne cible rien, donc
     * les six entrent des deux côtés. C'est ce qui distingue un **coût** d'un ciblage, exactement
     * comme une permission s'en distinguait à la task-28.
     *
     * <a id="quatre-deflect"></a>
     * **ET ELLE GAGNE QUATRE LIGNES LE 2026-08-29 — 66 → 70 (task-42, tranche 2)**, `[Deflect]`
     * (809). Le même mouvement que ci-dessus et pour la même raison, à un renversement près : ce
     * mot-clef ne coûte rien à **qui le porte**, il renchérit ce qui le **vise** (809.1.c). Il entre
     * donc parce que la 356.2.a.2 a un lecteur, pas parce qu'on l'ignore.
     *
     * | Carte | Ce qu'elle porte en plus de `[Deflect]` |
     * |---|---|
     * | `Pouty Poro` (ogn-013-298, unl-220-219) | **rien** |
     * | `Navori Scout` (sfd-037-221) | idem |
     * | `Steel Paws` (ven-043-166) | un `[Empower]` (827) et une Empowered Ability (828), les deux ouverts par la task-41 |
     *
     * **TRENTE-DEUX des 39 porteuses sont refusées PLUS PROFOND** — dont **trois** par un AUTRE
     * mot-clef de leur propre texte (`tank`, `weaponmaster`). C'est la cinquième fois que ce dossier
     * l'écrit, et `Steel Paws` en est la lecture inverse : elle attendait **trois** tranches, et
     * c'est celle-ci qui a levé son dernier obstacle.
     *
     * **DEUX entrent dans la couverture et PAS ici** — `Rengar, Unseen` (unl-024-219, unl-024a-219),
     * qui coûte 3 Energy **+ 1 Power Chaos** là où le balayage ne produit que des runes Mind, le
     * motif du paiement pour la onzième fois — et une **troisième** est un token (`Bird`, unl-t02),
     * qu'aucune main ne tient (179).
     *
     * **L'ÉCART reste 7 pour la dixième fois de suite** : un `[Deflect]` imprimé ne cible rien —
     * il **est** ciblé —, donc les quatre entrent des deux côtés. Ce que la tranche retire, elle,
     * ne se lit dans aucune de ces deux listes : c'est une **cible** offerte ou non
     * (`RiftboundTargetViewTest`).
     *
     * <a id="quatre-add-resource"></a>
     * **ET ELLE GAGNE QUATRE LIGNES DE PLUS LE 2026-08-31 (task-51, tranche 1) — 70 → 74**, sans
     * qu'aucune de ces quatre cartes n'ADD elle-même une seule ressource sur ce plateau. La cause
     * n'est pas leur EFFET DE JOUE mais leur **capacité activée** : `compile()` `#compile-toutes-
     * les-capacites` refusait la carte ENTIÈRE dès qu'UNE de ses capacités — activée comprise —
     * échouait à compiler (`fromAbilities()` lève sur la première qui refuse), donc
     * `unsupported_effect: add_resource` sur un `[Exhaust]: [Add] …` bloquait aussi le simple fait
     * d'entrer sur le plateau. La 430.1/430.2 étant lue depuis la tranche 1, la carte ENTIÈRE
     * redevient compilable — pas seulement l'activation.
     *
     * | Carte | Ce qu'elle porte |
     * |---|---|
     * | `ogn-098-298`, `ogn-120-298`, `unl-093-219` | `[Exhaust]: [Add] {Energy/Power}` — rien d'autre |
     * | `sfd-229-221` | idem |
     *
     * **TREIZE des dix-sept ne sont PAS ici**, et c'est exact : elles ne sont ni au main deck de ce
     * balayage, ni offertes par un coût que des runes **Mind** peuvent payer, ou elles ne sont pas
     * des Units/Gear/sorts jouables depuis une main (Legend, `[Assault]`/`[Ambush]` sans autre
     * porte…). Ce n'est pas une régression de cette liste : c'est la même distinction que le
     * dossier répète depuis la task-16 — cette commande compte des cartes **offertes depuis une
     * main**, `riftbound:effects:coverage` compte des **compilations**.
     *
     * **L'ÉCART reste 7 pour la onzième fois de suite** : une capacité `[Add]` ne cible rien, donc
     * les quatre entrent des deux côtés — le mouvement d'une permission ou d'un coût, pour la
     * cinquième fois.
     *
     * <a id="cinq-create-token"></a>
     * **ET ELLE GAGNE CINQ LIGNES LE 2026-08-31 — 81 → 86 (task-55)**, `create_token` (180-187).
     * Le handler `create_object` (440) fait entrer des cartes qui **posent un objet sur le Board**
     * sans qu'aucune main ne le tienne, et les cinq qui arrivent ici sont exactement celles dont le
     * token était le seul obstacle :
     *
     * | Carte | Ce qu'elle crée |
     * |---|---|
     * | `Plundering Poro` (sfd-069-221, unl-222-219) | « *when I conquer, play a Gold gear token **exhausted*** » (187.5) |
     * | `Treasure Hunter` (sfd-130-221) | le même Gold, sur un Move |
     * | `Honest Broker` (sfd-155-221) | le même Gold, sur un `[Deathknell]` |
     * | `Carrion Dredger` (unl-153-219) | « *play a 1 [M] Bird unit token with [Deflect] to your base* » (187.7) |
     *
     * **L'ÉCART passe de 7 à 8… puis à 9, et c'est la SECONDE moitié du mouvement** : une SIXIÈME
     * entrante, `Wages of Pain` (sfd-070-221), **cible** — elle crée un Gold puis inflige 3 — donc
     * elle n'entre que dans {@see self::PLAYABLE_WITH_A_UNIT_ON_THE_BOARD}. C'est le troisième
     * mouvement de cet écart en quinze mesures, après `En Garde` (task-35) et `Block` (task-54), et
     * **toujours pour la même raison** (`TARGETED_SPELLS` `#une-de-plus-encore`).
     *
     * **L'ÉTAT D'ENTRÉE EST CELUI QUE LA CARTE ÉCRIT, et c'est ce qui rend ces cinq lignes
     * honnêtes** : quatre d'entre elles impriment « *exhausted* », que la 184.1 autorise à
     * contredire le défaut de la 359.2.d (un gear entre PRÊT). Le dériver du type aurait rendu ce
     * Gold tapable le tour même — plus que la carte (`CreatedToken` `#le-descripteur-ecrit-letat`).
     *
     * <a id="cinq-weaponmaster"></a>
     * **ET ELLE GAGNE CINQ LIGNES LE 2026-09-04 — 107 → 112 (task-63, tranche 1)**,
     * `[Weaponmaster]` (821). Ce sont **cinq unités** — `Sentinel Adept` (sfd-008-221),
     * `Combat Chef` (sfd-092-221), `Veteran Poro` (sfd-099-221 et unl-223-219) et
     * `Master Bingwen` (sfd-127-221) — dont le mot-clef était le SEUL obstacle : il refusait la
     * carte par son nom (`unsupported_keyword: weaponmaster`) tant qu'aucune famille ne le
     * connaissait. `Combat Chef` est la plus nue des cinq, la 821 étant sa seule capacité.
     *
     * **Le mot-clef couvrait 18 cartes imprimées et 2 accordées, et seules CINQ entrent** : les
     * treize autres portent une seconde capacité que ce moteur refuse encore, et elles tombent
     * désormais à cette couche-là — la mesure complète (20 refus levés, 6 cartes vers
     * `effectFree`, 14 redistribuées) est dans `docs/tasks/task-63-weaponmaster.md`.
     *
     * **L'ÉCART reste 11** : `[Weaponmaster]` fait désigner un Equipment **du Board**, pas à la
     * pose — la carte est jouable qu'il y en ait un ou non, et la 383.3.a.2 retire la capacité si
     * aucun ne se trouve. C'est la stance de `[Quick-Draw]` mot pour mot.
     *
     * <a id="quatre-level"></a>
     * **ET ELLE GAGNE QUATRE LIGNES LE 2026-09-04 — 112 → 116 (task-64)**, `[Level]` (824). La
     * grammaire ayant DÉSUCRÉ le mot-clef, ces quatre-là ne portaient aucun
     * `unsupported_keyword: level` : elles tombaient sous la FORME de leur condition
     * (`static:condition:comparison`) ou de leur remise (`static:cost_modifier:condition:logical`),
     * c'est-à-dire sous un motif qui disait la tête du nœud et jamais le travail qu'il demandait.
     *
     * | Carte | Ce que son niveau lui donne |
     * |---|---|
     * | `Concentrate` (unl-091-219) | une REMISE sur son propre coût (356.4), entrée en tranche 1 |
     * | `Gustwalker` (unl-075-219) | « *[Level 3] I have +1 [M] and [Ganking]* » — les deux couches de la 479 dans un seul nœud |
     * | `Gemhand Hunter` (unl-094-219) | « *[Level 6] I have +1 [M]* » |
     * | `Targonian Visionary` (unl-098-219) | « *[Level 11] I have +3 [M]* » |
     *
     * **QUINZE des dix-neuf cartes de Level n'entrent PAS, et c'est le résultat attendu** : une
     * carte n'entre que si TOUS ses nœuds compilent, et douze des vingt-neuf nœuds de niveau du
     * corpus ont pour corps une **NATURE** (`replacement`, `activated`, `action`, `triggered`,
     * `restrict_permission`) plutôt qu'un modificateur — une capacité GAGNÉE sous condition, que le
     * hors-périmètre de la task-64 nomme. Elles se comptent désormais sous `static:level:{sorte}`,
     * là où on les cherche.
     *
     * **L'ÉCART reste 11** : un accord de niveau ne cible rien, donc les quatre entrent des deux
     * côtés — le mouvement d'une passive, pour la sixième fois.
     *
     * <a id="quatre-xp"></a>
     * **ET ELLE GAGNE QUATRE LIGNES DE PLUS LE 2026-09-04 — 116 → 120 (task-64, tranche 3)**,
     * l'XP qui se DÉPENSE (730.2). `Crowd Favorite` (unl-102-219), `Megatusk` (unl-126-219),
     * `Shepherd's Heirloom` (unl-158-219) et `Enthralling Protector` (unl-162-219) écrivent
     * « *Spend N XP:* » et tombaient sous `activated_cost:xp` — la 163 ne connaît que l'Energy et
     * le Power, et rien ne comptait la troisième ressource que la 729 nomme.
     *
     * **DOUZE cartes du corpus l'écrivent en coût d'activation et SEPT quittent la colonne des
     * refusées** (`riftbound:effects:coverage` : 937 → 930) ; quatre seulement entrent ICI, les
     * trois autres — `Keeper of the Hammer` ×3 — n'étant offertes depuis aucune main de ce
     * balayage. **L'ÉCART reste 11** : dépenser de l'XP ne cible rien, donc les quatre entrent des
     * deux côtés — le mouvement d'un COÛT, pour la troisième fois après `[Accelerate]` et
     * `[Weaponmaster]`.
     *
     * <a id="sept-sujets"></a>
     * **ET ELLE GAGNE SEPT LIGNES LE 2026-09-06 — 131 → 138 (task-80)**, le SUJET d'un
     * déclenchement lu comme un objet filtré. Une à la tranche 1 (`unl-085-219`, un
     * `reference.role: opponent`) et **six à la tranche 2**, réparties sur les trois champs
     * qu'elle ouvre :
     *
     * | Carte | Ce que la tranche a lu |
     * |---|---|
     * | `Pit Crew` (ogn-091-298) | un `matches_filter` qui redit le sujet (`#matches-filter`) |
     * | `Ravenbloom Student` (ogn-103-298) | idem |
     * | `Blood Rose` (unl-109-219) | idem |
     * | `Cithria of Cloudfield` (ogn-139-298) | `filter.excludes: {role: self}` — « *another* » (740.1.a) |
     * | `Spectral Centaur` (unl-068-219) | `excludes` **et** `filter.controller: friendly` |
     * | `Vicious Snapjaws` (unl-129-219) | idem |
     *
     * **L'ÉCART reste 13** : un sujet de déclenchement ne cible rien, donc les sept entrent des
     * deux côtés — le mouvement d'une passive, pour la septième fois. C'est la SECONDE fois que ce
     * compteur bouge à cause du sujet et non de l'effet, après la task-71.
     *
     * <a id="letat-dentree"></a>
     * **ET ELLE GAGNE TROIS LIGNES LE 2026-09-06 — 138 → 141 (task-85, tranche 1)**, l'ÉTAT
     * D'ENTRÉE qu'une carte écrit sur elle-même (359.2.c/d). `Arena Kingpin` (unl-001-219),
     * `Iron Ballista` (ogn-017-298) et `Scryer's Bloom` (unl-136-219) portaient un
     * `unsupported_ability: replacement` qui n'était pas un Replacement de la 370.
     *
     * **SIX cartes du corpus quittent la colonne des refusées** (`riftbound:effects:coverage` :
     * 841 → 835) et **trois seulement entrent ICI** : `Eager Drakehound` (sfd-006-221),
     * `Vanguard Attendant` (ogs-016-024) et `Master Yi, Honed` (ogs-009-024) demandent un Power d'un
     * domaine que ce balayage n'a pas — le motif d'absence le plus fréquent de cette liste
     * (`src/Plugin/Riftbound/.agent/moteur/06-sieges-cpu-et-offre.md#liste-jouable-plateau`).
     *
     * **L'ÉCART reste 13** : un état d'entrée ne cible rien, donc les trois entrent des deux
     * côtés — le mouvement d'une caractéristique imprimée, et la première fois que ce compteur
     * bouge pour ce qu'une carte **EST** plutôt que pour ce qu'elle fait ou ce qu'elle coûte.
     *
     * <a id="letat-dentree-conditionnel"></a>
     * **ET ELLE GAGNE UNE LIGNE À LA TRANCHE 2 — 141 → 142**, l'état d'entrée CONDITIONNEL.
     * `Monch` (unl-035-219) écrit « *If an opponent controls a stunned unit, I cost 2 less and
     * enter ready* », et sa condition est lue par les mêmes trois lecteurs que la task-84 a écrits
     * pour une passive.
     *
     * **CINQ cartes quittent la colonne des refusées** (835 → **830**) et **une seule** entre ici :
     * `Dunebreaker` (sfd-027-221) demande un Power d'un autre domaine, et les trois passives amies
     * — `Magma Wurm` (ogn-011-298), `Renata Glasc` ×2 — aussi. **L'ÉCART reste 13.**
     *
     * <a id="huit-deflect-accorde"></a>
     * **ET ELLE GAGNE HUIT LIGNES À LA TASK-91 — 169 → 177**, le `[Deflect]` ACCORDÉ (809.3) :
     * `Allay` et `Petricite Monument` par une passive amie (363), `Master Yi, Tempered` ×2 par un
     * `[Level N]` (824), `Renekton, Brute` ×3 et `Serene Ascetic` par un `[Empowered] >` (828). Les
     * huit entrent dans **les deux** listes — aucune ne cible —, donc **l'écart reste 18**, ce qui
     * est la onzième fois que seul le ciblage le déplace.
     *
     * <a id="sept-tokens-sans-carte"></a>
     * **ET ELLE GAGNE SEPT LIGNES À LA TASK-123 — le token qu'aucune carte du corpus ne décrit**
     * (440.2) : `Assembly Rig` (sfd-019-221), `Rumble, Scrapper` ×2 (sfd-089, -a),
     * `Iterative Design` (ven-051-166), `Desert's Call` (sfd-031-221), `Royal Guard`
     * (sfd-157-221) et `Up from the Deep` (ven-100-166). Les sept entrent dans **les deux**
     * listes — aucune ne cible —, donc **l'écart ne bouge pas**, ce qui est la douzième fois que
     * seul le ciblage le déplace. `Ferrous Forerunner`, `Hextech Disc` et les quatre
     * `Shadow Clone` entrent à la COUVERTURE et pas ici : leur Power n'est pas Mind
     * (164.2.b, `#liste-jouable-plateau`).
     *
     * <a id="un-cout-composite"></a>
     * **ET UNE LIGNE À LA TASK-126 — le coût COMPOSÉ d'un « you may »** (356.7) : `Spirit Wheel`
     * (sfd-144-221, « *you may pay [1] and exhaust this to draw 1* »). Elle entre dans **les
     * deux** listes — elle ne cible pas —, donc **l'écart ne bouge pas**, la treizième fois que
     * seul le ciblage le déplace. Les **quatre** autres entrantes de la tranche n'y sont pas, et
     * chacune pour un motif déjà nommé : `Power Nexus` (sfd-214-221) et `Emperor's Dais`
     * (sfd-207-221) sont des **Battlefields**, qu'aucune main ne tient ; `Mistfall` (ogn-152-298)
     * restait refusée **jusqu'à la task-138**, qui fait voyager l'objet du FAIT jusqu'à la
     * résolution (schéma 1.52) et l'ajoute aux deux listes ; `Immortal Phoenix` (ogn-037-298) imprime un Power **Fury**, que douze runes
     * Mind ne paient pas (164.2.b, `#liste-jouable-plateau`).
     *
     * <a id="deux-remises-de-la-carte-jouee"></a>
     * **ET DEUX LIGNES À LA TASK-140 — un sort qui remise son PROPRE coût** (356.4.a) :
     * `Find Your Center` (ogn-047-298) et `Production Surge` (sfd-076-221). Toutes deux entrent dans
     * les **deux** listes — la remise ne cible rien —, donc l'écart ne bouge pas. Les trois autres
     * entrantes de la task n'y sont pas, chacune pour un motif déjà nommé : `Sky Splitter`
     * (ogn-014-298) imprime un Power **Fury** et CIBLE, `Drag Under` (sfd-164-221) imprime un Power
     * **Order**, et `Vaults of Helia` (unl-219-219) est un **Battlefield**, qu'aucune main ne tient.
     *
     * <a id="le-power-bi-domaine"></a>
     * **ET DEUX LIGNES À LA TASK-163 — le Power d'une carte BI-DOMAINE** (135.2.e.6.c, « *any power
     * of that card's Domains* ») : `Guerilla Warfare` (ogn-264-298, Mind / Chaos) et
     * `Acceleration Gate` (ven-150-166, Mind / Body) entrent dans les **deux** listes, leur `[C]` se
     * payant en Mind ; `Icathian Rain` (ogn-248-298, Fury / Mind) entre dans la **seconde** seule,
     * parce qu'elle CIBLE — la VINGT-CINQUIÈME de cet écart. Les autres bi-domaines exécutables n'y
     * sont pas, et le motif est déjà nommé : aucun de leurs domaines n'est Mind (164.2.b,
     * `#liste-jouable-plateau`), ou leur cible manque sur ce plateau.
     */
    private const PLAYABLE = [
        'ogn-001-298',
        // **356.2 / 423 (task-143)** — `Brazen Buccaneer` : « *you may discard 1 as an additional
        // cost. If you do, reduce my cost by [2]* ». Sa forme NUE n'a aucune cible, donc elle
        // entre dans les deux listes ; sa forme DÉCLARÉE est une seconde entrée d'offre.
        'ogn-002-298',
        'ogn-003-298',
        'ogn-006-298',
        'ogn-010-298',
        // **812.1.c (task-144)** — `Noxus Hopeful` : « *[Legion] — I cost [2] less* ». La remise
        // se lit au registre du tour ; sans carte finalisée elle coûte son imprimé, que le
        // balayage paie.
        'ogn-012-298',
        'ogn-013-298',
        'ogn-016-298',
        'ogn-017-298',
        // **054.1 / 811.1.b (task-144)** — `Noxus Saboteur` : « *Your opponents' [Hidden] cards
        // can't be revealed here* », lu comme le retrait du jeu depuis la face cachée (⚖️ n°3).
        'ogn-018-298',
        // **383.1.b / 363 (task-144)** — `Raging Soul` : « *If you've discarded a card this turn, I
        // have [Assault] and [Ganking]* », une passive de SOI que `KeywordsResolver` relit.
        'ogn-019-298',
        // 371.2 / 391 (task-160) — `Unlicensed Armory` : son Replacement retardé optionnel se lit.
        'ogn-023-298',
        // **054.1 (task-145, schéma 1.54)** — `Brynhir Thundersong` : « *opponents can't play cards
        // this turn* », un droit retiré à un JOUEUR.
        'ogn-026-298',
        // 713 / 391.4 — `Ravenborn Tome` (task-142) : « *[Exhaust]: The next spell you play this
        // turn deals 1 Bonus Damage* ». Une PERMISSION, donc elle grandit les DEUX listes — sa
        // capacité activée ne cible rien.
        'ogn-032-298',
        'ogn-039-298',
        'ogn-039a-298',
        // **356.4.f.1 / 359.2.b (task-156)** — `Clockwork Keeper` : un coût optionnel en ressource
        // dont la conséquence s'exécute quand l'unité résout.
        'ogn-044-298',
        // **356.4.a / 471.1 (task-140)** — `Find Your Center` : « *this costs [2] less* » quand un
        // adversaire approche du Victory Score. La remise se lit au site du coût et ne cible rien,
        // donc elle entre dans les DEUX listes — au prix imprimé, sur ce plateau.
        'ogn-047-298',
        // **415.4 (task-156)** — `Meditation` : sa forme nue se joue, sa forme déclarée désigne.
        'ogn-048-298',
        'ogn-049-298',
        'ogn-051-298',
        'ogn-052-298',
        'ogn-054-298',
        'ogn-055-298',
        'ogn-056-298',
        // **740.2.a (task-145)** — `Mask of Foresight` : sa circonstance « *alone* » se lit à la
        // détection (`TriggerDesignation`).
        'ogn-060-298',
        // **428 / 420.3 (task-145)** — `Reinforce` : la prise du lot bannit, puis joue.
        'ogn-062-298',
        'ogn-065-298',
        'ogn-071-298', // task-148
        'ogn-072-298', // task-148
        'ogn-075-298',
        'ogn-077-298',
        'ogn-083-298',
        'ogn-084-298',
        'ogn-086-298',
        'ogn-087-298',
        'ogn-088-298',
        'ogn-090-298',
        'ogn-091-298',
        'ogn-092-298',
        'ogn-094-298',
        'ogn-096-298',
        'ogn-097-298',
        'ogn-098-298',
        'ogn-099-298',
        'ogn-100-298',
        'ogn-101-298',
        'ogn-103-298',
        'ogn-105-298',
        'ogn-106-298',
        'ogn-107-298',
        // **417.6 (task-156)** — `Dr. Mundo, Expert` : « *recycle 3 from your trash* », l'arrêt `trash_choice`.
        'ogn-109-298',
        'ogn-110-298',
        'ogn-111-298',
        // 420.3 / 359.3 (task-161) — `Kai'Sa, Evolutionary` ×2 : un sort joué en résolution.
        'ogn-112-298',
        'ogn-112a-298',
        'ogn-113-298',
        'ogn-114-298',
        'ogn-115-298',
        'ogn-116-298',
        'ogn-117-298',
        'ogn-117a-298',
        'ogn-118-298',
        'ogn-119-298',
        'ogn-119a-298',
        'ogn-120-298',
        'ogn-121-298',
        'ogn-121a-298',
        'ogn-122-298',
        'ogn-123-298',
        'ogn-124-298',
        // **363 (task-144)** — `Bilgewater Bully` : « *While I'm buffed, I have [Ganking]* ». La
        // boucle que `Raging Soul` a fait écrire dans `KeywordsResolver` la lit aussi.
        'ogn-125-298',
        'ogn-129-298',
        'ogn-130-298',
        'ogn-131-298',
        'ogn-132-298',
        'ogn-133-298',
        'ogn-134-298',
        'ogn-135-298',
        'ogn-136-298',
        'ogn-137-298',
        'ogn-138-298',
        'ogn-139-298',
        // task-151 — `Herald of Scales` : une remise par TAG (150.2), sans cible.
        'ogn-140-298',
        'ogn-142-298',
        // task-151 — `Pirate's Haven` : « *it* » = l'objet du fait (`event_param: object`, 383.4.a).
        'ogn-143-298',
        // task-151 — `Wildclaw Shaman` : « *you may spend a buff to buff me and ready me* » (702.2.b).
        'ogn-147-298',
        // **704 (task-145)** — une population de passive bornée par un ÉTAT (`FriendlyGrant` `#un-etat`).
        'ogn-151-298',
        'ogn-151a-298',
        // 383.4.a (task-138) — « *When you buff a friendly unit, … ready **it*** » : l'objet du
        // FAIT voyage jusqu'à la résolution (schéma 1.52).
        'ogn-152-298',
        'ogn-167-298',
        'ogn-171-298',
        'ogn-174-298',
        'ogn-175-298',
        'ogn-176-298',
        // 412.1 / 355.10.e (task-154) — `Acceptable Losses` : « *Each player kills one of their
        // gear* », une désignation par siège en résolution et jamais une cible.
        'ogn-179-298',
        'ogn-181-298',
        'ogn-182-298',
        // 425 / 437.1 (task-136) — `Stacked Deck` : « *Look at the top 3. Put 1 into your hand and
        // recycle the rest.* » Le regard, la prise et le reste tiennent sur UN rang, et sa prise
        // est la seule du corpus qui ne soit pas un acte de jeu.
        'ogn-183-298',
        'ogn-184-298',
        'ogn-185-298',
        'ogn-186-298',
        'ogn-191-298',
        'ogn-197-298',
        'ogn-197a-298',
        'ogn-199-298',
        'ogn-200-298',
        'ogn-210-298',
        'ogn-211-298',
        // **417.1.c / 108.2 (task-156)** — `Forge of the Future` : « *up to 4 cards from trashes* ».
        'ogn-212-298',
        'ogn-215-298',
        'ogn-216-298',
        'ogn-217-298',
        'ogn-219-298',
        'ogn-222-298',
        // 740.3.a / 468.1.a.2 (task-157) — `Symbol of the Solari` : « *ends in a tie, recall ALL units instead* ».
        'ogn-227-298',
        // 705 / 359.3.f.3 (task-157) — `Vanguard Helm` : « *When a buffed friendly unit dies* ».
        'ogn-228-298',
        // 702.2.b / 702.3 / 355.13 (task-158) — `Albus Ferros` : « *spend any number of buffs* ».
        'ogn-230-298',
        // 478.4 (task-158) — `Fiora, Victorious` : « *While I'm [Mighty], I have …* ».
        'ogn-232-298',
        // 428 / 711 (task-158) — `Baited Hook` : « *Might up to 1 more than the killed unit* ».
        'ogn-242-298',
        // 355.13 / 355.11 (task-161) — « *any number* » se lit (`TargetRequirement` `#nimporte-quel-nombre`).
        'ogn-256-298',
        'ogn-264-298',   // task-163 — bi-domaine, payée dans l'un ou l'autre (135.2.e.6.c)
        'ogs-006-024',
        'ogs-011-024',
        'ogs-014-024',
        'ogs-015-024',
        'rad-001-167', // task-222 : `[Deploy]` (830) et le jeton Bomb (187.12)
        'rad-003-167', // task-188 : entrée avec le Set
        'rad-005-167', // task-188 : entrée avec le Set
        'rad-008-167', // corpus 2026-10-08 : Radiance, 29 cartes révélées après la 188
        'rad-011-167', // task-230 : « I enter ready if you showed off » (832.1.d.1)
        'rad-012-167', // task-210 : Radiance au vocabulaire connu, rangs 6-34
        'rad-014-167', // task-188 : entrée avec le Set
        'rad-016-167', // task-210 : Radiance au vocabulaire connu, rangs 6-34
        'rad-026-167', // task-210 : Radiance au vocabulaire connu, rangs 6-34
        'rad-027-167', // task-210 : Radiance au vocabulaire connu, rangs 6-34
        'rad-030-167', // corpus 2026-10-11 : 15 cartes Radiance révélées après la 223
        'rad-031-167', // corpus 2026-10-14 : 27 cartes Radiance, la galerie complète
        'rad-035-167', // task-191 : `Invigorating Bloom` (RAD), l'Exhaust désignant d'une activée (415.4)
        'rad-036-167', // task-188 : entrée avec le Set
        'rad-042-167', // corpus 2026-10-14 : 27 cartes Radiance, la galerie complète
        'rad-042a-167', // corpus 2026-10-14 : 27 cartes Radiance, la galerie complète
        'rad-043-167', // task-211 : Radiance au vocabulaire connu, rangs 37-69
        'rad-043a-167', // task-211 : Radiance au vocabulaire connu, rangs 37-69
        'rad-047-167', // task-211 : Radiance au vocabulaire connu, rangs 37-69
        'rad-049-167', // task-188 : entrée avec le Set
        'rad-050-167', // task-223 : [Disarm]
        'rad-053-167', // corpus 2026-10-14 : 27 cartes Radiance, la galerie complète
        'rad-054-167', // corpus 2026-10-14 : 27 cartes Radiance, la galerie complète
        'rad-055-167', // task-223 : [Disarm]
        'rad-057-167', // task-211 : Radiance au vocabulaire connu, rangs 37-69
        'rad-058-167', // task-188 : entrée avec le Set
        'rad-060-167', // task-224 : [Show Off]
        'rad-063-167', // task-223 : [Disarm]
        'rad-064-167', // task-228 : « They guess a card type » (760), un gear à capacité activée
        'rad-065-167', // task-232 : l'acte d'épuisement (144.3.c), « you may » inscrit à l'acceptation (383.3.e.2.a)
        'rad-065a-167', // task-232 : l'acte d'épuisement (144.3.c), « you may » inscrit à l'acceptation (383.3.e.2.a)
        'rad-066-167', // task-230 : l'objet rendu en coût relu par la déclenchée de pose (355.10.c)
        'rad-068-167', // task-219 : le reliquat de RAD (2/3), la forme remisée (356.4.a)
        'rad-068a-167', // task-219 : le reliquat de RAD (2/3), la forme remisée (356.4.a)
        'rad-069-167', // task-218 : le reliquat de RAD (1/3), l'acte de pioche (414.1)
        'rad-071-167', // task-188 : entrée avec le Set
        'rad-072-167', // task-222 : `[Deploy]` (830) et le jeton Bomb (187.12)
        'rad-074-167', // task-212 : Radiance au vocabulaire connu, rangs 70-107
        'rad-075-167', // corpus 2026-10-08 : Radiance, 29 cartes révélées après la 188
        'rad-076-167', // corpus 2026-10-08 : Radiance, 29 cartes révélées après la 188
        'rad-077-167', // corpus 2026-10-11 : 15 cartes Radiance révélées après la 223
        'rad-081-167', // task-188 : entrée avec le Set
        'rad-083-167', // task-188 : entrée avec le Set
        'rad-086-167', // task-188 : entrée avec le Set
        'rad-086a-167', // task-188 : entrée avec le Set
        'rad-089-167', // task-212 : Radiance au vocabulaire connu, rangs 70-107
        'rad-092-167', // task-232 : tout Channel du contrôleur remplacé en un point (431, 370.1.b)
        'rad-093-167', // task-223 : [Disarm]
        'rad-094-167', // corpus 2026-10-14 : 27 cartes Radiance, la galerie complète
        'rad-095-167', // task-212 : Radiance au vocabulaire connu, rangs 70-107
        'rad-097-167', // task-223 : [Disarm]
        'rad-099-167', // task-212 : Radiance au vocabulaire connu, rangs 70-107
        'rad-100-167', // task-212 : Radiance au vocabulaire connu, rangs 70-107
        'rad-103-167', // corpus 2026-10-14 : 27 cartes Radiance, la galerie complète
        'rad-105-167', // task-212 : Radiance au vocabulaire connu, rangs 70-107
        'rad-107-167', // task-212 : Radiance au vocabulaire connu, rangs 70-107
        'rad-110-167', // task-211 : Radiance au vocabulaire connu, rangs 37-69
        'rad-112-167', // corpus 2026-10-11 : 15 cartes Radiance révélées après la 223
        'rad-112a-167', // corpus 2026-10-11 : 15 cartes Radiance révélées après la 223
        'rad-113-167', // task-231 : Angler Wyrm, « *They must move a unit they control to my battlefield* »
        'rad-115-167', // task-218 : le reliquat de RAD (1/3), la Might notée (711)
        'rad-118-167', // task-188 : entrée avec le Set
        'rad-119-167', // task-188 : entrée avec le Set
        'rad-120-167', // task-212 : Radiance au vocabulaire connu, rangs 70-107
        'rad-126-167', // task-188 : entrée avec le Set
        'rad-127-167', // task-224 : [Show Off]
        'rad-128-167', // task-188 : entrée avec le Set
        'rad-129-167', // task-213 : « reveal from among them » et les deux plafonds de coût
        'rad-130-167', // task-213 : le gear mort à un Battlefield, rendu depuis le Trash
        'rad-140-167', // task-220 : le reliquat de RAD (3/3), un montant choisi à l'étape 2 (204.2)
        'rad-152-167', // task-214 : « Choose two », les paires de modes (355.3)
        'rad-154-167', // task-218 : le reliquat de RAD (1/3), un droit de Location retardé (355.2.b)
        'rad-178-167', // task-188 : entrée avec le Set
        'rad-180-167', // task-188 : entrée avec le Set
        'rad-sp4-005', // task-223 : [Disarm]
        'sfd-007-221',
        'sfd-008-221',
        'sfd-009-221',
        'sfd-010-221',
        'sfd-012-221',
        'sfd-013-221',
        'sfd-014-221',
        'sfd-016-221',
        'sfd-018-221',
        'sfd-019-221',
        'sfd-020-221',
        'sfd-020a-221',
        'sfd-024-221',
        // **355.5 / 420.3 (task-166)** — `Rumble, Hotheaded` : le Mech à jouer est désigné au rang
        // d'avant sa porte (`RiftboundEffectCompiler` `#la-seconde-designation`).
        'sfd-026-221',
        'sfd-026a-221',
        'sfd-028-221',
        'sfd-028a-221',
        'sfd-029-221',
        'sfd-029a-221',
        'sfd-030-221',
        'sfd-031-221',
        'sfd-033-221',
        'sfd-035-221',
        'sfd-036-221',
        'sfd-037-221',
        'sfd-038-221',
        'sfd-041-221',
        'sfd-042-221',
        // 355.13 / 355.11 (task-161) — « *any number* » se lit (`TargetRequirement` `#nimporte-quel-nombre`).
        'sfd-043-221',
        'sfd-048-221',
        'sfd-051-221',
        'sfd-057-221',
        'sfd-057a-221',
        'sfd-061-221',
        'sfd-062-221',
        'sfd-063-221',
        'sfd-064-221',
        'sfd-065-221',
        'sfd-067-221',
        // **137.3 / 206 (task-166)** — `Gearhead` (le Might Bonus doublé) et `Pickpocket` (le Kill
        // borné par le coût imprimé) : ni l'un ni l'autre ne cible en jouant.
        'sfd-068-221',
        'sfd-069-221',
        'sfd-071-221',
        'sfd-072-221',
        'sfd-073-221',
        'sfd-074-221',
        'sfd-075-221',
        // **356.4.a / 150.2 (task-140)** — `Production Surge` : « *[2] less if you control a Mech* ».
        // Le Mech n'est pas là, donc elle est offerte au prix imprimé ; elle ne cible rien.
        'sfd-076-221',
        // **820.1.c / 356.1.b.2 (task-166)** — `Temporal Portal` et `Jayce, Man of Progress` : deux
        // fenêtres du tour (`DelayedInstruction` `#un-repeat-a-son-cout`, `#jouer-sans-lenergie`).
        'sfd-078-221',
        'sfd-079-221', // task-169
        'sfd-080-221',
        'sfd-081-221',
        'sfd-082-221',
        'sfd-082a-221',
        // 204.3.a (task-158) — `Hextech Anomaly` : « *Pay any amount of [A] to [Add] that much* ».
        'sfd-083-221',
        'sfd-084-221',
        'sfd-085-221',
        'sfd-085a-221',
        'sfd-086-221',
        'sfd-087-221',
        'sfd-088-221',
        'sfd-088a-221',
        'sfd-089-221',
        'sfd-089a-221',
        // 428.3 (task-170) — `The Zero Drive`.
        'sfd-090-221',
        'sfd-092-221',
        'sfd-094-221',
        'sfd-095-221',
        'sfd-096-221',
        // **356.2 / 356.4.f.1 (task-143)** — les TROIS cartes dont le coût additionnel écrit sur
        // la carte se lit, et dont le « *if you paid* » se lit avec lui : `Poro Snax` (sfd-098),
        // `Trifarian Assessor` (unl-028) et son tirage. Elles n'ont **aucune cible** — leur
        // conséquence est une pioche ou une remise —, donc elles entrent dans les DEUX listes.
        'sfd-098-221',
        'sfd-099-221',
        'sfd-100-221',
        'sfd-102-221',
        'sfd-104-221',
        'sfd-105-221',
        'sfd-108-221',
        'sfd-109-221', // task-169
        'sfd-113-221',
        'sfd-113a-221',
        'sfd-115-221',
        'sfd-118-221',
        'sfd-121-221',
        'sfd-124-221',
        'sfd-125-221',
        'sfd-126-221',
        'sfd-127-221',
        'sfd-128-221',
        'sfd-130-221',
        'sfd-131-221',
        'sfd-133-221',
        'sfd-134-221',
        'sfd-137-221',
        'sfd-138-221',
        'sfd-139-221',
        'sfd-144-221',
        'sfd-150-221',
        'sfd-152-221',
        'sfd-153-221',
        'sfd-154-221',
        'sfd-155-221',
        'sfd-156-221',
        'sfd-157-221',
        'sfd-159-221',
        'sfd-160-221',
        'sfd-161-221',
        'sfd-166-221', // task-169
        'sfd-167-221',
        'sfd-169-221',
        // 355.13 / 355.11 (task-161) — « *any number* » se lit (`TargetRequirement` `#nimporte-quel-nombre`).
        'sfd-177-221',
        'sfd-177a-221',
        // 383.4.a (task-138) — « *When a unit you control becomes [Mighty], … ready **it*** ».
        'sfd-180-221',
        'sfd-180a-221',
        'sfd-182-221',
        'sfd-190-221', // task-169
        'sfd-191-221', // task-169
        'sfd-192-221', // task-169
        'sfd-225-221',
        'sfd-225-star-221',
        'sfd-227-221',
        'sfd-227-star-221',
        'sfd-228-221', // task-169
        'sfd-228-star-221', // task-169
        'sfd-229-221',
        'sfd-230-221',
        'sfd-230-star-221',
        'unl-001-219',
        'unl-002-219',
        'unl-003-219',
        'unl-004-219',
        'unl-006-219',
        'unl-008-219', // task-179
        'unl-011-219',
        'unl-018-219',
        'unl-019-219',
        'unl-021-219',
        'unl-025-219', // task-179
        'unl-026-219', // task-148
        'unl-028-219',
        'unl-028a-219',
        'unl-030-219',
        'unl-030a-219',
        'unl-032-219',
        'unl-033-219',
        'unl-035-219',
        'unl-036-219',
        'unl-039-219',
        'unl-040-219', // task-180
        'unl-041-219',
        'unl-043-219', // task-148
        'unl-045-219', // task-191
        'unl-048-219',
        'unl-049-219', // task-180
        'unl-052-219', // task-169
        // **185.1 (task-145)** — `Lillia` : « *Your token units have [Tank]* », `is_token` lu comme état.
        'unl-053-219', // task-181
        'unl-058-219',
        'unl-058a-219',
        'unl-061-219',
        'unl-062-219',
        'unl-064-219', // task-181
        'unl-065-219',
        'unl-067-219',
        'unl-068-219',
        'unl-069-219',
        'unl-071-219',
        'unl-074-219',
        'unl-075-219',
        'unl-076-219',
        // **185.1 (task-145)** — la compagne de `Lillia`, même population.
        'unl-077-219',
        'unl-078-219', // task-181
        'unl-079-219', // task-181
        'unl-079a-219', // task-181
        'unl-080-219', // task-181
        'unl-081-219', // task-181
        'unl-082-219', // task-181
        'unl-082a-219', // task-181
        'unl-084-219',
        'unl-085-219',
        'unl-086-219',
        'unl-087-219',
        'unl-087a-219',
        'unl-088-219', // task-182
        'unl-089-219', // task-206 — 356.1.a, un coût que le tour ouvre (`Jhin`)
        'unl-089a-219', // task-206
        'unl-090-219', // task-182
        'unl-090a-219', // task-182
        'unl-091-219',
        'unl-092-219',
        'unl-093-219',
        'unl-094-219',
        'unl-096-219',
        'unl-097-219',
        'unl-098-219',
        'unl-099-219',
        'unl-100-219',
        'unl-102-219',
        'unl-103-219', // task-182
        'unl-104-219', // task-182
        'unl-105-219',
        'unl-108-219', // task-182
        'unl-109-219',
        'unl-111-219',
        'unl-112-219',
        'unl-113-219',
        'unl-113a-219',
        'unl-116-219',
        'unl-116a-219',
        'unl-121-219',
        'unl-122-219',
        'unl-123-219',
        'unl-125-219',
        'unl-126-219',
        'unl-127-219',
        'unl-129-219',
        'unl-130-219',
        'unl-135-219',
        'unl-136-219',
        'unl-138-219',   // task-204 — The List (763)
        'unl-141-219',
        'unl-145-219',
        'unl-145a-219',
        'unl-150-219',
        'unl-150a-219',
        'unl-152-219',
        'unl-153-219',
        'unl-154-219',
        'unl-156-219',
        'unl-157-219',
        'unl-158-219',
        'unl-160-219', // task-148
        'unl-161-219',
        'unl-162-219',
        'unl-163-219',
        // task-185 — Ivern, Friend to All ×2 : le tag choisi (355.3 / 479.2.a) et le Score de la couverture.
        // task-185 — Shard of Undoing : le rang borné à la Beginning Phase (383.1 / 315).
        'unl-174-219',
        'unl-177-219',
        'unl-177a-219',
        'unl-182-219', // task-206 — 820.1.c.2, trois instances de [Repeat] (`Curtain Call`)
        'unl-188-219',
        'unl-194-219',
        'unl-220-219',
        'unl-221-219',
        'unl-222-219',
        'unl-223-219',
        'unl-224-219',
        'unl-225-219',
        'ven-001-166',
        'ven-002-166',
        'ven-004-166',
        'ven-005-166',
        'ven-006-166',
        'ven-007-166',
        'ven-011-166',
        'ven-013-166',
        'ven-014-166',
        'ven-016-166',
        'ven-019-166',
        'ven-019a-166',
        'ven-020-166',
        // 421.1 (task-157) — `Akali, Deadly Weapon` : « *a unit at a battlefield I moved to or from* ».
        'ven-021-166',
        'ven-021a-166',
        'ven-024-166',
        'ven-025-166',
        'ven-026-166',
        'ven-027-166',
        'ven-028-166',
        'ven-030-166',
        'ven-032-166',
        'ven-033-166',
        'ven-037-166',
        'ven-043-166',
        'ven-044-166',
        'ven-047-166',
        'ven-048-166',
        'ven-049-166',
        'ven-050-166',
        'ven-051-166',
        'ven-053-166',
        'ven-054-166',
        'ven-055-166',
        'ven-056-166',
        'ven-057-166',
        'ven-058-166',
        'ven-060-166',
        'ven-062-166',
        'ven-063-166',
        'ven-063a-166',
        'ven-064-166',
        // 185.1 (task-187) — `Jayce, Brilliant Inventor` ×2, « *a non-token gear* » (`TriggerListener` `#sans-cet-etat`).
        'ven-065-166',
        'ven-067-166',
        'ven-068-166',
        'ven-068a-166',
        // 426.1 / 370.1.b (task-207) — `Mel, Newly Awakened` ×2, ses deux populations sous `[Empowered]`
        // (`EmpoweredAbility` `#deux-populations-sous-lenveloppe`).
        'ven-069-166',
        'ven-069a-166',
        'ven-071-166',
        'ven-073-166',
        'ven-074-166',
        'ven-075-166',
        'ven-076-166',
        // 359.3.e.14 (task-170) — `Tools of Empire`, « *that unit* » (`#le-type-qui-departage`).
        'ven-077-166',
        'ven-078-166',
        'ven-079-166',
        'ven-080-166',
        // task-197 — `Profiteer`, `Gangplank, Naval` ×2, `Shadow Order Disciple`, `Spiderling`.
        'ven-082-166',
        'ven-084-166',
        'ven-084a-166',
        'ven-086-166',
        'ven-092-166',
        'ven-092a-166',
        'ven-093-166',
        'ven-094-166',
        'ven-095-166',
        'ven-096-166',
        'ven-097-166',
        'ven-098-166',
        'ven-099-166',
        'ven-100-166',
        'ven-101-166',
        // 428.2 (task-170) — `Ravenbloom Prefect`, « *you may banish me* » (`ActivationCost::Banish`).
        'ven-102-166',
        'ven-104-166',
        'ven-108-166',
        // **185.1 (task-145)** — `is_token` entre dans `TargetState` : deux entrantes par ricochet.
        'ven-109-166',
        'ven-110-166',
        'ven-110a-166',
        'ven-112-166',
        'ven-112a-166',
        'ven-114-166',
        'ven-117-166',
        'ven-118-166',
        'ven-120-166',
        'ven-122-166',
        'ven-123-166',
        'ven-124-166',
        'ven-125-166',
        'ven-128-166',
        'ven-130-166',
        'ven-133-166',
        'ven-134-166',   // task-200 — Kayle, Justified (442.1.c.1)
        'ven-135-166',
        'ven-135a-166',
        'ven-136-166',
        'ven-136a-166',
        'ven-137-166',   // task-204 — Shady Spectacles (718, 479.1)
        'ven-150-166',   // task-163 — bi-domaine, payée dans l'un ou l'autre (135.2.e.6.c)
        'ven-156-166',   // task-200 — Lightning Rush, le reste du lot au Trash (124)
        'ven-173-166',
        'ven-174-166',
        'ven-175-166',
        'ven-176-166',
        'ven-177-166',
        'ven-178-166',
        'ven-181-166',
        'ven-182-166',
        'ven-185-166',   // task-200 — Kayle, Justified (Signature)
        'ven-187-166',
        'ven-188-166',
        'ven-sp1-006',
        'ven-sp3-006',
        'ven-sp6-006',
    ];

    /**
     * **355.8 — la même liste, sur un plateau qui porte UNE unité** (`#plateau-vide`).
     *
     * Trois sorts de plus, tous `deal_damage` : les quatre handlers de cible existaient depuis la
     * task-04 et étaient inatteignables faute d'un producteur pour la 355.8. Pourquoi trois et non
     * les sept que le corpus compile : voir {@see self::TARGETED_SPELLS} `#trois-et-pas-sept`.
     */
    /**
     * <a id="trois-modifier"></a>
     * **Elle a gagné TROIS sorts le 2026-08-25** — `En Garde`, `Discipline` et `Moonlight
     * Affliction` — et c'est la tranche 2 de la task-23 : un `modifier` arithmétique à durée
     * (« *Give a unit +2 [M] this turn* », 479.4) est désormais une instruction que ce moteur
     * exécute. La 355.8 n'a pas bougé d'une ligne ; ce qui a changé est **ce qu'on peut demander à
     * une cible une fois choisie**.
     *
     * **Et de 34 à 35 le même soir** (task-23 tranche 4) : la couche **Ability** (479.3) fait entrer
     * `Cleave` (ogn-004-298), « *Give a unit [Assault 3] this turn* ». La liste du plateau **vide**
     * ne bouge pas — comme les cinq `modifier` de la tranche 2, ce sort cible, donc il n'a rien à
     * viser sans unité (`TARGETED_SPELLS` `#une-de-plus`).
     *
     * <a id="en-garde"></a>
     * **ET DE 35 À 34 LE LENDEMAIN (task-27, 2026-08-25) : `En Garde` (ogn-046-298) SORT, et
     * c'est le résultat correct.** Elle était entrée à la tranche 2 avec un artefact INCOMPLET —
     * son texte lit « *Give a friendly unit +1 [M] this turn, **then an additional +1 [M] this turn
     * if it is the only unit you control there*** » et l'artefact ne portait que le premier `+1`,
     * avec **zéro diagnostic** et un `_unparsedContext` vide, le piège que `docs/CARDAST.md` décrit
     * en toutes lettres. Le moteur jouait donc une carte à moitié.
     *
     * La grammaire porte désormais les deux instructions (`ModifierGrantParser`
     * `#tryStripAdditionalConditionalGrant`) : une `sequence` dont le second pas est un
     * `conditional`. **Et le compilateur refuse tout `conditional`**, donc la carte redevient
     * refusée sous `unsupported_node: conditional` (26 → 27 nœuds). C'est la seule direction qu'un
     * artefact RÉPARÉ puisse donner ici, et elle vaut mieux que l'inverse : le moteur cesse de
     * promettre un texte qu'il n'exécute pas.
     *
     * Trois choses, dans l'ordre où elles comptent :
     *
     * - **c'était un trou de GRAMMAIRE, pas de moteur**, et il a été corrigé côté pipeline —
     *   pas par une exclusion par nom ici, que ce dépôt refuse partout
     *   (`ExecutableEffect` `#pas-le-vocabulaire`). `RiftboundEffectCompiler` n'a pas bougé
     *   d'une ligne ;
     * - **le moteur appliquait MOINS que la carte, jamais plus**, donc l'écart était du côté
     *   sûr — c'est ce qui a permis de le laisser ouvert une tranche sans rien casser ;
     * - **elle n'était PAS seule, et le cadrage se trompait**. La phrase « *une seule carte du
     *   corpus porte « then an additional », donc rien d'autre n'y est perdu en silence* » lisait
     *   un IDIOME là où la perte était STRUCTURELLE : le site
     *   `ModifierGrantParser::trailingClause`, posé pour la mesurer, en compte **14** au moment
     *   où il naît (dix idiomes distincts), et **13** après ce correctif. Cinq d'entre elles
     *   (`Darius, Executioner` ×4, `Garen, Commander`) perdent un « *here* » et lisent donc un
     *   bonus GLOBAL là où la carte le borne à un battlefield — l'élargissement, c'est-à-dire le
     *   côté NON sûr. Détail : `.agent/mesures.md#en-garde-incomplet`.
     *
     * <a id="les-memes-huit"></a>
     * **ET DE 35 À 27 LE 2026-08-25 (task-37) — exactement les MÊMES huit cartes que la liste du
     * plateau vide** (`PLAYABLE` `#huit-de-moins`), donc **l'écart entre les deux listes ne bouge
     * pas** : il reste à **6**.
     *
     * C'est la lecture qui compte et elle est gratuite : les huit sont des **unités** qui ne ciblent
     * rien, donc elles étaient offertes des deux côtés et sortent des deux côtés. Un mouvement qui
     * n'aurait touché qu'une seule des deux listes aurait dit quelque chose du **ciblage** (355.8) ;
     * celui-ci ne dit rien d'autre que ce que la première liste dit déjà — c'est la même cause, vue
     * deux fois.
     *
     * <a id="les-memes-six"></a>
     * **ET DE 67 À 73 LE 2026-08-27 (task-42, tranche 1) — exactement les MÊMES six cartes que la
     * liste du plateau vide** (`PLAYABLE` `#six-accelerate`), donc l'écart reste à **7**.
     *
     * C'est la lecture de `#les-memes-huit` lue dans l'autre sens, et elle est gratuite : un coût
     * additionnel se paie, il ne vise rien. Une carte qui entre par son **coût** entre des deux
     * côtés, exactement comme une carte qui entrait par une **permission** (Ganking, Ambush) ; les
     * seuls mouvements qui aient jamais déplacé l'écart sont ceux du **ciblage** (355.8).
     *
     * <a id="les-memes-quatre"></a>
     * **ET DE 73 À 77 LE 2026-08-29 (task-42, tranche 2) — exactement les MÊMES quatre cartes**
     * (`PLAYABLE` `#quatre-deflect`), donc l'écart reste à **7** pour la dixième fois.
     *
     * ⚠️ **Et cette fois-ci l'invariant a failli ne PAS tenir**, ce qui vaut d'être écrit : cette
     * tranche touche le ciblage pour de bon — elle décide quelles cibles sont offertes (355.8 +
     * 358.2). Il tient parce que ce que le mot-clef fait entrer et ce qu'il retire sont deux
     * populations **disjointes** : `[Deflect]` entre sur des cartes qui le **portent**, et il
     * retire des cibles à des cartes qui **visent**. La seconde liste ne compte pas les cibles,
     * donc elle ne peut pas voir le retrait — et c'est `RiftboundTargetViewTest` qui le mesure.
     *
     * <a id="les-memes-huit"></a>
     * **ET DE 187 À 195 LE 2026-09-07 (task-91) — exactement les MÊMES huit cartes**
     * (`PLAYABLE` `#huit-deflect-accorde`), donc l'écart reste à **18**. Le raisonnement de
     * `#les-memes-quatre` tient au mot près une seconde fois, sur le `[Deflect]` **accordé** cette
     * fois : ce qu'un mot-clef fait entrer (des cartes qui le portent ou l'accordent) et ce qu'il
     * retire (des cibles à des cartes qui visent) restent deux populations disjointes.
     *
     * <a id="retreat-deplace-lecart"></a>
     * **ET L'ÉCART BOUGE LE 2026-09-12 (task-107) — 18 → 19**, pour la première fois depuis la
     * task-101, et exactement pour la raison que cette série répète : `Retreat` entre par son
     * `channel` (431.1, 412.1) et **CIBLE** l'unité qu'elle rend (355.8). Les cinq entrantes de la
     * tranche 1 n'avaient déplacé l'écart d'aucun cran, ne ciblant rien ; celle-ci le déplace
     * seule. Le seul mouvement qui compte reste le ciblage.
     *
     * <a id="les-memes-sept"></a>
     * **ET SEPT DE PLUS LE 2026-09-15 (task-123) — exactement les MÊMES sept cartes**
     * (`PLAYABLE` `#sept-tokens-sans-carte`), donc l'écart ne bouge pas. Le raisonnement de
     * `#les-memes-huit` tient au mot près : un token créé n'est la cible de personne, donc rien
     * de ce que ces cartes apportent ne dépend d'une unité au plateau.
     *
     * <a id="les-memes-deux-140"></a>
     * **ET DEUX DE PLUS À LA TASK-140 — exactement les MÊMES deux cartes** (`PLAYABLE`
     * `#deux-remises-de-la-carte-jouee`), donc l'écart ne bouge pas : une remise que le sort écrit
     * sur lui-même se lit au site du COÛT et ne cible personne.
     */
    private const PLAYABLE_WITH_A_UNIT_ON_THE_BOARD = [
        'ogn-001-298',
        // **356.2 / 423 (task-143)** — `Brazen Buccaneer` : « *you may discard 1 as an additional
        // cost. If you do, reduce my cost by [2]* ». Sa forme NUE n'a aucune cible, donc elle
        // entre dans les deux listes ; sa forme DÉCLARÉE est une seconde entrée d'offre.
        'ogn-002-298',
        'ogn-003-298',
        'ogn-004-298',
        // **323.4 / 359.3.e.14 (task-144)** — `Disintegrate` : « *Deal 3 to a unit at a battlefield.
        // If this kills it, draw 1.* ». Elle CIBLE, donc elle n'entre que dans cette liste.
        'ogn-005-298',
        'ogn-006-298',
        'ogn-010-298',
        // **812.1.c (task-144)** — `Noxus Hopeful` : « *[Legion] — I cost [2] less* ». La remise
        // se lit au registre du tour ; sans carte finalisée elle coûte son imprimé, que le
        // balayage paie.
        'ogn-012-298',
        'ogn-013-298',
        'ogn-016-298',
        'ogn-017-298',
        // **054.1 / 811.1.b (task-144)** — `Noxus Saboteur` : « *Your opponents' [Hidden] cards
        // can't be revealed here* », lu comme le retrait du jeu depuis la face cachée (⚖️ n°3).
        'ogn-018-298',
        // **383.1.b / 363 (task-144)** — `Raging Soul` : « *If you've discarded a card this turn, I
        // have [Assault] and [Ganking]* », une passive de SOI que `KeywordsResolver` relit.
        'ogn-019-298',
        'ogn-023-298',
        // **054.1 (task-145, schéma 1.54)** — `Brynhir Thundersong` : « *opponents can't play cards
        // this turn* », un droit retiré à un JOUEUR.
        'ogn-026-298',
        // 713 / 391.4 — `Ravenborn Tome` (task-142) : « *[Exhaust]: The next spell you play this
        // turn deals 1 Bonus Damage* ». Une PERMISSION, donc elle grandit les DEUX listes — sa
        // capacité activée ne cible rien.
        'ogn-032-298',
        'ogn-039-298',
        'ogn-039a-298',
        'ogn-044-298',
        'ogn-046-298',
        // **356.4.a / 471.1 (task-140)** — `Find Your Center` : « *this costs [2] less* » quand un
        // adversaire approche du Victory Score. La remise se lit au site du coût et ne cible rien,
        // donc elle entre dans les DEUX listes — au prix imprimé, sur ce plateau.
        'ogn-047-298',
        // **415.4 (task-156)** — `Meditation` : sa forme nue se joue, sa forme déclarée désigne.
        'ogn-048-298',
        'ogn-049-298',
        'ogn-051-298',
        'ogn-052-298',
        'ogn-053-298',
        'ogn-054-298',
        'ogn-055-298',
        'ogn-056-298',
        'ogn-057-298',
        'ogn-058-298',
        // task-145 — les neuf entrantes de la liste nue, aucune ne cible.
        'ogn-060-298',
        'ogn-062-298',
        'ogn-065-298',
        'ogn-071-298', // task-148
        'ogn-072-298', // task-148
        'ogn-075-298',
        'ogn-077-298',
        'ogn-083-298',
        'ogn-084-298',
        'ogn-085-298',
        'ogn-086-298',
        'ogn-087-298',
        'ogn-088-298',
        'ogn-090-298',
        'ogn-091-298',
        'ogn-092-298',
        'ogn-093-298',
        'ogn-094-298',
        'ogn-095-298',
        'ogn-096-298',
        'ogn-097-298',
        'ogn-098-298',
        'ogn-099-298',
        'ogn-100-298',
        'ogn-101-298',
        'ogn-102-298',
        'ogn-103-298',
        'ogn-104-298',
        'ogn-105-298',
        'ogn-106-298',
        'ogn-107-298',
        // **355.16 (task-169)** — `Convergent Mutation` (ogn-108-298) a QUITTÉ cette liste : « *the Might of
        // ANOTHER friendly unit* » lie le premier rang (`TargetRequirement` `#lautre-que-celui-la`), et une
        // seule unité amie ne lui laisse personne. Elle était offerte, et son item restait Pending.
        // **417.6 (task-156)** — `Dr. Mundo, Expert` : « *recycle 3 from your trash* », l'arrêt `trash_choice`.
        'ogn-109-298',
        'ogn-110-298',
        'ogn-111-298',
        // 420.3 / 359.3 (task-161) — `Kai'Sa, Evolutionary` ×2 : un sort joué en résolution.
        'ogn-112-298',
        'ogn-112a-298',
        'ogn-113-298',
        'ogn-114-298',
        'ogn-115-298',
        'ogn-116-298',
        'ogn-117-298',
        'ogn-117a-298',
        'ogn-118-298',
        'ogn-119-298',
        'ogn-119a-298',
        'ogn-120-298',
        'ogn-121-298',
        'ogn-121a-298',
        'ogn-122-298',
        'ogn-123-298',
        'ogn-124-298',
        // **363 (task-144)** — `Bilgewater Bully` : « *While I'm buffed, I have [Ganking]* ». La
        // boucle que `Raging Soul` a fait écrire dans `KeywordsResolver` la lit aussi.
        'ogn-125-298',
        'ogn-129-298',
        'ogn-130-298',
        'ogn-131-298',
        'ogn-132-298',
        'ogn-133-298',
        'ogn-134-298',
        'ogn-135-298',
        'ogn-136-298',
        'ogn-137-298',
        'ogn-138-298',
        'ogn-139-298',
        // task-151 — `Herald of Scales` : une remise par TAG (150.2), sans cible.
        'ogn-140-298',
        'ogn-142-298',
        // task-151 — `Pirate's Haven` : « *it* » = l'objet du fait (`event_param: object`, 383.4.a).
        'ogn-143-298',
        // task-151 — `Wallop` : « *Ready a unit* », coût additionnel « *spend a buff* » (356.2.b).
        'ogn-146-298',
        // task-151 — `Wildclaw Shaman` : « *you may spend a buff to buff me and ready me* » (702.2.b).
        'ogn-147-298',
        'ogn-151-298',
        'ogn-151a-298',
        // 383.4.a (task-138) — « *When you buff a friendly unit, … ready **it*** » : l'objet du
        // FAIT voyage jusqu'à la résolution (schéma 1.52).
        'ogn-152-298',
        'ogn-167-298',
        'ogn-168-298',
        'ogn-171-298',
        'ogn-174-298',
        'ogn-175-298',
        'ogn-176-298',
        // 412.1 / 355.10.e (task-154) — `Acceptable Losses` : « *Each player kills one of their
        // gear* », une désignation par siège en résolution et jamais une cible.
        'ogn-179-298',
        'ogn-181-298',
        'ogn-182-298',
        // 425 / 437.1 (task-136) — `Stacked Deck` : « *Look at the top 3. Put 1 into your hand and
        // recycle the rest.* » Le regard, la prise et le reste tiennent sur UN rang, et sa prise
        // est la seule du corpus qui ne soit pas un acte de jeu.
        'ogn-183-298',
        'ogn-184-298',
        'ogn-185-298',
        'ogn-186-298',
        'ogn-191-298',
        'ogn-197-298',
        'ogn-197a-298',
        'ogn-199-298',
        'ogn-200-298',
        // task-151 — `Call to Glory` : même forme que `Wallop`, « *+3 [M]* ».
        'ogn-207-298',
        // **204.2.a / 429.1.a (task-156)** — `Cruel Patron` : son Kill OBLIGATOIRE demande une unité
        // amie, donc il n'entre que dans la liste où une unité est posée.
        'ogn-208-298',
        'ogn-210-298',
        'ogn-211-298',
        // **417.1.c / 108.2 (task-156)** — `Forge of the Future` : « *up to 4 cards from trashes* ».
        'ogn-212-298',
        'ogn-215-298',
        'ogn-216-298',
        'ogn-217-298',
        'ogn-219-298',
        'ogn-222-298',
        // 740.3.a / 468.1.a.2 (task-157) — `Symbol of the Solari` : « *ends in a tie, recall ALL units instead* ».
        'ogn-227-298',
        // 705 / 359.3.f.3 (task-157) — `Vanguard Helm` : « *When a buffed friendly unit dies* ».
        'ogn-228-298',
        // 702.2.b / 702.3 / 355.13 (task-158) — `Albus Ferros` : « *spend any number of buffs* ».
        'ogn-230-298',
        // 478.4 (task-158) — `Fiora, Victorious` : « *While I'm [Mighty], I have …* ».
        'ogn-232-298',
        // 428 / 711 (task-158) — `Baited Hook` : « *Might up to 1 more than the killed unit* ».
        'ogn-242-298',
        // 355.13 / 355.11 (task-161) — « *any number* » se lit (`TargetRequirement` `#nimporte-quel-nombre`).
        'ogn-248-298',   // task-163 — bi-domaine, payée dans l'un ou l'autre (135.2.e.6.c)
        'ogn-256-298',
        'ogn-264-298',   // task-163 — bi-domaine, payée dans l'un ou l'autre (135.2.e.6.c)
        'ogs-003-024',
        'ogs-006-024',
        'ogs-011-024',
        'ogs-014-024',
        'ogs-015-024',
        // **391.3 (task-142)** — les DEUX Replacements RETARDÉS : `Highlander` (« *The next time
        // it dies this turn, recall it exhausted instead* ») et `Tactical Retreat`. Les deux
        // CIBLENT l'unité qu'elles protègent (355.8), donc elles n'entrent que dans cette liste.
        'ogs-020-024',
        'ogs-022-024',
        'rad-001-167', // task-222 : `[Deploy]` (830) et le jeton Bomb (187.12)
        'rad-003-167', // task-188 : entrée avec le Set
        'rad-005-167', // task-188 : entrée avec le Set
        'rad-008-167', // corpus 2026-10-08 : Radiance, 29 cartes révélées après la 188
        'rad-010-167', // corpus 2026-10-14 : 27 cartes Radiance, la galerie complète
        'rad-011-167', // task-230 : « I enter ready if you showed off » (832.1.d.1)
        'rad-012-167', // task-210 : Radiance au vocabulaire connu, rangs 6-34
        'rad-014-167', // task-188 : entrée avec le Set
        'rad-016-167', // task-210 : Radiance au vocabulaire connu, rangs 6-34
        'rad-024-167', // task-222 : `[Deploy]` (830) et le jeton Bomb (187.12)
        'rad-025-167', // task-188 : entrée avec le Set
        'rad-026-167', // task-210 : Radiance au vocabulaire connu, rangs 6-34
        'rad-027-167', // task-210 : Radiance au vocabulaire connu, rangs 6-34
        'rad-028-167', // corpus 2026-10-08 : Radiance, 29 cartes révélées après la 188
        'rad-029-167', // corpus 2026-10-08 : Radiance, 29 cartes révélées après la 188
        'rad-030-167', // corpus 2026-10-11 : 15 cartes Radiance révélées après la 223
        'rad-031-167', // corpus 2026-10-14 : 27 cartes Radiance, la galerie complète
        'rad-032-167', // corpus 2026-10-14 : 27 cartes Radiance, la galerie complète
        'rad-034-167', // task-210 : Radiance au vocabulaire connu, rangs 6-34
        'rad-035-167', // task-191 : `Invigorating Bloom` (RAD), l'Exhaust désignant d'une activée (415.4)
        'rad-036-167', // task-188 : entrée avec le Set
        'rad-042-167', // corpus 2026-10-14 : 27 cartes Radiance, la galerie complète
        'rad-042a-167', // corpus 2026-10-14 : 27 cartes Radiance, la galerie complète
        'rad-043-167', // task-211 : Radiance au vocabulaire connu, rangs 37-69
        'rad-043a-167', // task-211 : Radiance au vocabulaire connu, rangs 37-69
        'rad-047-167', // task-211 : Radiance au vocabulaire connu, rangs 37-69
        'rad-048-167', // task-211 : Radiance au vocabulaire connu, rangs 37-69
        'rad-049-167', // task-188 : entrée avec le Set
        'rad-050-167', // task-223 : [Disarm]
        'rad-051-167', // corpus 2026-10-08 : Radiance, 29 cartes révélées après la 188
        'rad-052-167', // task-227 : « if you control this battlefield » (190.4.a), un gear [Deploy]
        'rad-053-167', // corpus 2026-10-14 : 27 cartes Radiance, la galerie complète
        'rad-054-167', // corpus 2026-10-14 : 27 cartes Radiance, la galerie complète
        'rad-055-167', // task-223 : [Disarm]
        'rad-057-167', // task-211 : Radiance au vocabulaire connu, rangs 37-69
        'rad-058-167', // task-188 : entrée avec le Set
        'rad-060-167', // task-224 : [Show Off]
        'rad-061-167', // task-188 : entrée avec le Set
        'rad-061a-167', // task-188 : entrée avec le Set
        'rad-063-167', // task-223 : [Disarm]
        'rad-064-167', // task-228 : « They guess a card type » (760), un gear à capacité activée
        'rad-065-167', // task-232 : l'acte d'épuisement (144.3.c), « you may » inscrit à l'acceptation (383.3.e.2.a)
        'rad-065a-167', // task-232 : l'acte d'épuisement (144.3.c), « you may » inscrit à l'acceptation (383.3.e.2.a)
        'rad-066-167', // task-230 : l'objet rendu en coût relu par la déclenchée de pose (355.10.c)
        'rad-068-167', // task-219 : le reliquat de RAD (2/3), la forme remisée (356.4.a)
        'rad-068a-167', // task-219 : le reliquat de RAD (2/3), la forme remisée (356.4.a)
        'rad-069-167', // task-218 : le reliquat de RAD (1/3), l'acte de pioche (414.1)
        'rad-070-167', // task-212 : Radiance au vocabulaire connu, rangs 70-107
        'rad-071-167', // task-188 : entrée avec le Set
        'rad-072-167', // task-222 : `[Deploy]` (830) et le jeton Bomb (187.12)
        'rad-073-167', // task-222 : `[Deploy]` (830) et le jeton Bomb (187.12)
        'rad-074-167', // task-212 : Radiance au vocabulaire connu, rangs 70-107
        'rad-075-167', // corpus 2026-10-08 : Radiance, 29 cartes révélées après la 188
        'rad-076-167', // corpus 2026-10-08 : Radiance, 29 cartes révélées après la 188
        'rad-077-167', // corpus 2026-10-11 : 15 cartes Radiance révélées après la 223
        'rad-081-167', // task-188 : entrée avec le Set
        'rad-083-167', // task-188 : entrée avec le Set
        'rad-086-167', // task-188 : entrée avec le Set
        'rad-086a-167', // task-188 : entrée avec le Set
        'rad-087-167', // task-222 : `[Deploy]` (830) et le jeton Bomb (187.12)
        'rad-089-167', // task-212 : Radiance au vocabulaire connu, rangs 70-107
        'rad-092-167', // task-232 : tout Channel du contrôleur remplacé en un point (431, 370.1.b)
        'rad-093-167', // task-223 : [Disarm]
        'rad-094-167', // corpus 2026-10-14 : 27 cartes Radiance, la galerie complète
        'rad-095-167', // task-212 : Radiance au vocabulaire connu, rangs 70-107
        'rad-097-167', // task-223 : [Disarm]
        'rad-099-167', // task-212 : Radiance au vocabulaire connu, rangs 70-107
        'rad-100-167', // task-212 : Radiance au vocabulaire connu, rangs 70-107
        'rad-102-167', // task-227 : une désignation suivie de modes, un mode gardé (355.3)
        'rad-103-167', // corpus 2026-10-14 : 27 cartes Radiance, la galerie complète
        'rad-105-167', // task-212 : Radiance au vocabulaire connu, rangs 70-107
        'rad-107-167', // task-212 : Radiance au vocabulaire connu, rangs 70-107
        'rad-108-167', // task-227 : une cachée de plus sous condition (107.3.b.1), un gear [Deploy]
        'rad-110-167', // task-211 : Radiance au vocabulaire connu, rangs 37-69
        'rad-112-167', // corpus 2026-10-11 : 15 cartes Radiance révélées après la 223
        'rad-112a-167', // corpus 2026-10-11 : 15 cartes Radiance révélées après la 223
        'rad-113-167', // task-231 : Angler Wyrm, « *They must move a unit they control to my battlefield* »
        'rad-115-167', // task-218 : le reliquat de RAD (1/3), la Might notée (711)
        'rad-116-167', // task-222 : `[Deploy]` (830) et le jeton Bomb (187.12)
        'rad-118-167', // task-188 : entrée avec le Set
        'rad-119-167', // task-188 : entrée avec le Set
        'rad-120-167', // task-212 : Radiance au vocabulaire connu, rangs 70-107
        'rad-126-167', // task-188 : entrée avec le Set
        'rad-127-167', // task-224 : [Show Off]
        'rad-128-167', // task-188 : entrée avec le Set
        'rad-129-167', // task-213 : « reveal from among them » et les deux plafonds de coût
        'rad-130-167', // task-213 : le gear mort à un Battlefield, rendu depuis le Trash
        'rad-140-167', // task-220 : le reliquat de RAD (3/3), un montant choisi à l'étape 2 (204.2)
        'rad-146-167', // task-222 : `[Deploy]` (830) et le jeton Bomb (187.12)
        'rad-152-167', // task-214 : « Choose two », les paires de modes (355.3)
        'rad-154-167', // task-218 : le reliquat de RAD (1/3), un droit de Location retardé (355.2.b)
        'rad-178-167', // task-188 : entrée avec le Set
        'rad-180-167', // task-188 : entrée avec le Set
        'rad-sp4-005', // task-223 : [Disarm]
        'sfd-001-221',
        'sfd-003-221',
        'sfd-007-221',
        'sfd-008-221',
        'sfd-009-221',
        'sfd-010-221',
        'sfd-012-221',
        'sfd-013-221',
        'sfd-014-221',
        'sfd-016-221',
        'sfd-017-221',
        'sfd-018-221',
        'sfd-019-221',
        'sfd-020-221',
        'sfd-020a-221',
        'sfd-024-221',
        // **355.5 / 420.3 (task-166)** — `Rumble, Hotheaded` : le Mech à jouer est désigné au rang
        // d'avant sa porte (`RiftboundEffectCompiler` `#la-seconde-designation`).
        'sfd-026-221',
        'sfd-026a-221',
        'sfd-028-221',
        'sfd-028a-221',
        'sfd-029-221',
        'sfd-029a-221',
        'sfd-030-221',
        'sfd-031-221',
        'sfd-033-221',
        'sfd-034-221',
        'sfd-035-221',
        'sfd-036-221',
        'sfd-037-221',
        'sfd-038-221',
        'sfd-041-221',
        'sfd-042-221',
        // 355.13 / 355.11 (task-161) — « *any number* » se lit (`TargetRequirement` `#nimporte-quel-nombre`).
        'sfd-043-221',
        'sfd-048-221',
        'sfd-051-221',
        'sfd-057-221',
        'sfd-057a-221',
        'sfd-061-221',
        'sfd-062-221',
        'sfd-063-221',
        'sfd-064-221',
        'sfd-065-221',
        'sfd-066-221',
        'sfd-067-221',
        'sfd-068-221',
        'sfd-069-221',
        'sfd-070-221',
        'sfd-071-221',
        'sfd-072-221',
        'sfd-073-221',
        'sfd-074-221',
        'sfd-075-221',
        // **356.4.a / 150.2 (task-140)** — `Production Surge` : « *[2] less if you control a Mech* ».
        // Le Mech n'est pas là, donc elle est offerte au prix imprimé ; elle ne cible rien.
        'sfd-076-221',
        // **820.1.c / 356.1.b.2 (task-166)** — `Temporal Portal` et `Jayce, Man of Progress` : deux
        // fenêtres du tour (`DelayedInstruction` `#un-repeat-a-son-cout`, `#jouer-sans-lenergie`).
        'sfd-078-221',
        'sfd-079-221', // task-169
        'sfd-080-221',
        'sfd-081-221',
        'sfd-082-221',
        'sfd-082a-221',
        // 204.3.a (task-158) — `Hextech Anomaly` : « *Pay any amount of [A] to [Add] that much* ».
        'sfd-083-221',
        'sfd-084-221',
        'sfd-085-221',
        'sfd-085a-221',
        'sfd-086-221',
        'sfd-087-221',
        'sfd-088-221',
        'sfd-088a-221',
        'sfd-089-221',
        'sfd-089a-221',
        // 428.3 (task-170) — `The Zero Drive`.
        'sfd-090-221',
        'sfd-092-221',
        'sfd-094-221',
        'sfd-095-221',
        'sfd-096-221',
        // **356.2 / 356.4.f.1 (task-143)** — les TROIS cartes dont le coût additionnel écrit sur
        // la carte se lit, et dont le « *if you paid* » se lit avec lui : `Poro Snax` (sfd-098),
        // `Trifarian Assessor` (unl-028) et son tirage. Elles n'ont **aucune cible** — leur
        // conséquence est une pioche ou une remise —, donc elles entrent dans les DEUX listes.
        'sfd-098-221',
        'sfd-099-221',
        'sfd-100-221',
        'sfd-102-221',
        'sfd-104-221',
        'sfd-105-221',
        'sfd-108-221',
        'sfd-109-221', // task-169
        'sfd-113-221',
        'sfd-113a-221',
        'sfd-115-221',
        'sfd-118-221',
        'sfd-121-221',
        'sfd-124-221',
        'sfd-125-221',
        'sfd-126-221',
        'sfd-127-221',
        'sfd-128-221',
        'sfd-130-221',
        'sfd-131-221',
        'sfd-133-221',
        'sfd-134-221',
        'sfd-137-221',
        'sfd-138-221',
        'sfd-139-221',
        'sfd-144-221',
        'sfd-150-221',
        'sfd-152-221',
        'sfd-153-221',
        'sfd-154-221',
        'sfd-155-221',
        'sfd-156-221',
        'sfd-157-221',
        'sfd-159-221',
        'sfd-160-221',
        'sfd-161-221',
        // `Deathgrip` (sfd-163-221, task-169) n'y entre pas : il lui faut DEUX unités amies (355.16).
        'sfd-166-221', // task-169
        'sfd-167-221',
        'sfd-169-221',
        // 355.13 / 355.11 (task-161) — « *any number* » se lit (`TargetRequirement` `#nimporte-quel-nombre`).
        'sfd-177-221',
        'sfd-177a-221',
        // 383.4.a (task-138) — « *When a unit you control becomes [Mighty], … ready **it*** ».
        'sfd-180-221',
        'sfd-180a-221',
        'sfd-182-221',
        'sfd-190-221', // task-169
        'sfd-191-221', // task-169
        'sfd-192-221', // task-169
        'sfd-225-221',
        'sfd-225-star-221',
        'sfd-227-221',
        'sfd-227-star-221',
        'sfd-228-221', // task-169
        'sfd-228-star-221', // task-169
        'sfd-229-221',
        'sfd-230-221',
        'sfd-230-star-221',
        'unl-001-219',
        'unl-002-219',
        'unl-003-219',
        'unl-004-219',
        'unl-006-219',
        'unl-008-219', // task-179
        'unl-009-219',
        'unl-011-219',
        'unl-013-219', // Lotus Trap — task-193
        'unl-017-219', // task-191
        'unl-018-219',
        'unl-019-219',
        'unl-021-219',
        'unl-025-219', // task-179
        'unl-026-219', // task-148
        'unl-028-219',
        'unl-028a-219',
        'unl-030-219',
        'unl-030a-219',
        'unl-031-219', // task-180
        'unl-032-219',
        'unl-033-219',
        'unl-035-219',
        'unl-036-219',
        'unl-039-219',
        'unl-040-219', // task-180
        'unl-041-219',
        'unl-042-219', // task-180
        'unl-043-219', // task-148
        'unl-045-219', // task-191
        'unl-046-219', // task-180
        'unl-048-219',
        'unl-049-219', // task-180
        'unl-052-219', // task-169
        'unl-053-219', // task-181
        'unl-058-219',
        'unl-058a-219',
        'unl-061-219',
        'unl-062-219',
        'unl-063-219',
        'unl-064-219', // task-181
        'unl-065-219',
        'unl-066-219',
        'unl-067-219',
        'unl-068-219',
        'unl-069-219',
        'unl-071-219',
        'unl-074-219',
        'unl-075-219',
        'unl-076-219',
        'unl-077-219',
        'unl-078-219', // task-181
        'unl-079-219', // task-181
        'unl-079a-219', // task-181
        'unl-080-219', // task-181
        'unl-081-219', // task-181
        'unl-082-219', // task-181
        'unl-082a-219', // task-181
        'unl-084-219',
        'unl-085-219',
        'unl-086-219',
        'unl-087-219',
        'unl-087a-219',
        'unl-088-219', // task-182
        'unl-089-219', // task-206 — 356.1.a, un coût que le tour ouvre (`Jhin`)
        'unl-089a-219', // task-206
        'unl-090-219', // task-182
        'unl-090a-219', // task-182
        'unl-091-219',
        'unl-092-219',
        'unl-093-219',
        'unl-094-219',
        'unl-095-219',
        'unl-096-219',
        'unl-097-219',
        'unl-098-219',
        'unl-099-219',
        'unl-100-219',
        'unl-101-219', // task-192 — Call to Battle (451.1, `LocationFilter`)
        'unl-102-219',
        'unl-103-219', // task-182
        'unl-104-219', // task-182
        'unl-105-219',
        'unl-108-219', // task-182
        'unl-109-219',
        'unl-111-219',
        'unl-112-219',
        'unl-113-219',
        'unl-113a-219',
        'unl-116-219',
        'unl-116a-219',
        'unl-121-219',
        'unl-122-219',
        'unl-123-219',
        'unl-125-219',
        'unl-126-219',
        'unl-127-219',
        'unl-129-219',
        'unl-130-219',
        'unl-135-219',
        'unl-136-219',
        'unl-138-219',   // task-204 — The List (763)
        'unl-141-219',
        'unl-145-219',
        'unl-145a-219',
        'unl-150-219',
        'unl-150a-219',
        'unl-152-219',
        'unl-153-219',
        'unl-154-219',
        'unl-156-219',
        'unl-157-219',
        'unl-158-219',
        'unl-160-219', // task-148
        'unl-161-219',
        'unl-162-219',
        'unl-163-219',
        // task-185 — Sacrifice : son coût tue une unité amie [Mighty] (708), et l'unité posée en est une.
        // task-185 — Shadow's Call : une unité amie sans [Temporary] (816.3).
        'unl-165-219',
        'unl-173-219',
        // task-185 — Shard of Undoing.
        'unl-174-219',
        'unl-175-219',
        // task-185 — Ivern, Friend to All ×2.
        'unl-177-219',
        'unl-177a-219',
        'unl-182-219', // task-206 — 820.1.c.2, trois instances de [Repeat] (`Curtain Call`)
        'unl-188-219',
        'unl-194-219',
        // task-186 — Mirror Image : « *a copy of that unit* » (479.1), une unité à choisir.
        'unl-200-219',
        'unl-220-219',
        'unl-221-219',
        'unl-222-219',
        'unl-223-219',
        'unl-224-219',
        'unl-225-219',
        'ven-001-166',
        'ven-002-166',
        'ven-004-166',
        'ven-005-166',
        'ven-006-166',
        'ven-007-166',
        // **356.2 / 423 (task-143)** — `Boom!` : le même coût additionnel, sur un sort qui CIBLE
        // (« *Deal 3 to a unit* »), donc elle n'entre que dans cette liste-ci.
        'ven-008-166',
        'ven-010-166',
        'ven-011-166',
        'ven-013-166',
        'ven-014-166',
        'ven-016-166',
        'ven-019-166',
        'ven-019a-166',
        'ven-020-166',
        // 421.1 (task-157) — `Akali, Deadly Weapon` : « *a unit at a battlefield I moved to or from* ».
        'ven-021-166',
        'ven-021a-166',
        'ven-024-166',
        'ven-025-166',
        'ven-026-166',
        'ven-027-166',
        'ven-028-166',
        'ven-030-166',
        'ven-031-166',
        'ven-032-166',
        'ven-033-166',
        'ven-037-166',
        'ven-043-166',
        'ven-044-166',
        'ven-047-166',
        'ven-048-166',
        'ven-049-166',
        'ven-050-166',
        'ven-051-166',
        'ven-052-166',
        'ven-053-166',
        'ven-054-166',
        'ven-055-166',
        'ven-056-166',
        'ven-057-166',
        'ven-058-166',
        'ven-059-166',
        'ven-060-166',
        'ven-062-166',
        'ven-063-166',
        'ven-063a-166',
        'ven-064-166',
        'ven-065-166',
        'ven-066-166',
        // 185.1 (task-187) — `Jayce, Brilliant Inventor` ×2, « *a non-token gear* » (`TriggerListener` `#sans-cet-etat`).
        'ven-067-166',
        'ven-068-166',
        'ven-068a-166',
        // 426.1 / 370.1.b (task-207) — `Mel, Newly Awakened` ×2, ses deux populations sous `[Empowered]`
        // (`EmpoweredAbility` `#deux-populations-sous-lenveloppe`).
        'ven-069-166',
        'ven-069a-166',
        'ven-071-166',
        'ven-072-166',
        'ven-073-166',
        'ven-074-166',
        'ven-075-166',
        'ven-076-166',
        // 359.3.e.14 (task-170) — `Tools of Empire`, « *that unit* » (`#le-type-qui-departage`).
        'ven-077-166',
        'ven-078-166',
        'ven-079-166',
        'ven-080-166',
        'ven-081-166',
        // task-197 — `Profiteer`, `Gangplank, Naval` ×2, `Shadow Order Disciple`, `Spiderling`.
        'ven-082-166',
        'ven-084-166',
        'ven-084a-166',
        'ven-086-166',
        'ven-092-166',
        'ven-092a-166',
        'ven-093-166',
        'ven-094-166',
        'ven-095-166',
        'ven-096-166',
        'ven-097-166',
        'ven-098-166',
        'ven-099-166',
        'ven-100-166',
        'ven-101-166',
        'ven-102-166',
        'ven-104-166',
        'ven-108-166',
        'ven-109-166',
        'ven-110-166',
        'ven-110a-166',
        'ven-112-166',
        'ven-112a-166',
        'ven-114-166',
        'ven-116-166',
        'ven-117-166',
        'ven-118-166',
        'ven-120-166',
        'ven-122-166',
        'ven-123-166',
        'ven-124-166',
        'ven-125-166',
        'ven-128-166',
        'ven-130-166',
        'ven-133-166',
        'ven-134-166',   // task-200 — Kayle, Justified (442.1.c.1)
        'ven-135-166',
        'ven-135a-166',
        'ven-136-166',
        'ven-136a-166',
        'ven-137-166',   // task-204 — Shady Spectacles (718, 479.1)
        'ven-142-166',   // task-200 — Dominus, une activée accordée (479.3.a)
        'ven-146-166',
        'ven-150-166',   // task-163 — bi-domaine, payée dans l'un ou l'autre (135.2.e.6.c)
        'ven-156-166',   // task-200 — Lightning Rush
        'ven-173-166',
        'ven-174-166',
        'ven-175-166',
        'ven-176-166',
        'ven-177-166',
        'ven-178-166',
        'ven-181-166',
        'ven-182-166',
        'ven-185-166',   // task-200 — Kayle, Justified (Signature)
        'ven-187-166',
        'ven-188-166',
        'ven-sp1-006',
        'ven-sp3-006',
        'ven-sp6-006',
    ];

    /**
     * L'écart entre les deux listes ci-dessus — ce que le producteur de la 355.8 a ouvert **sur ce
     * plateau-ci**.
     *
     * <a id="trois-et-pas-sept"></a>
     * **Six et non les douze que le corpus compile**, et la différence est un fait du montage et
     * non une limite du ciblage : les six autres (`Hextech Ray`, `Void Seeker`, `Falling Star`,
     * `Icathian Rain`, `Primal Strength`, `Punch First`) demandent du Power d'un domaine que les
     * runes **Mind** de ce balayage ne produisent pas (164.2.b). Leur absence relève du paiement
     * (445), pas de la 355.8, et `riftbound:effects:coverage` les compte bien parmi les cartes
     * compilées avec un effet.
     *
     * <a id="trois-de-plus"></a>
     * **Elle est passée de trois à six le 2026-08-25**, et les trois entrantes ne ciblent pas pour
     * blesser : `En Garde`, `Discipline` et `Moonlight Affliction` posent un effet à durée (479.4,
     * task-23 tranche 2). C'est la seconde fois que cette liste s'allonge sans que la 355.8 bouge
     * d'une ligne — le producteur de cible existait, il manquait une instruction à lui donner.
     *
     * <a id="une-de-plus"></a>
     * **Et de six à sept le même soir** (task-23 tranche 4) : `Cleave` (ogn-004-298) accorde
     * `[Assault 3]`, donc elle **cible** comme les six autres et rejoint la seconde liste seule.
     * C'est la troisième fois que l'écart grandit sans que la 355.8 change, et cette carte-là ajoute
     * deux choses qu'aucune des six ne portait : elle est la première du corpus dont l'effet vive
     * sur la couche **Ability** (479.3), et la première carte exécutable à porter `[Action]`
     * **seul** (806.1) — donc la première qu'un **Showdown** puisse offrir
     * (`RiftboundSeatOfferTest` `#une-action-enfin`).
     *
     * <a id="une-de-plus-encore"></a>
     * **Et de huit à NEUF le 2026-08-31** (task-55) : `Wages of Pain` (sfd-070-221) crée un token
     * Gold (187.5) **puis** inflige 3 à une unité, donc elle rejoint la seconde liste seule là où
     * les cinq autres entrantes de la task — des unités qui posent un Gold ou un Bird — entrent des
     * deux côtés. C'est le TROISIÈME mouvement de cet écart après `En Garde` (task-35, 6 → 7) et
     * `Block` (task-54, 7 → 8), et **toujours pour la même raison** : une entrante qui CIBLE
     * grandit la seconde liste sans grandir la première.
     *
     * C'est la limite que `#faux-balayage` décrit sous un autre angle : une main entière et un
     * plateau donné ne mesurent que ce que ce plateau-là permet.
     */
    /** task-222 — les gears `[Deploy]` jouables : ils n'entrent qu'à un Battlefield (830.1.b), donc au seul second plateau. */
    private const DEPLOY_GEARS = ['rad-024-167', 'rad-052-167', 'rad-073-167', 'rad-087-167', 'rad-108-167', 'rad-116-167', 'rad-146-167'];

    private const TARGETED_SPELLS = [
        'ogn-004-298',   // Cleave — `grant_keyword` [Assault 3], task-23 tranche 4
        'ogn-005-298',   // Disintegrate — `deal_damage` puis « *If this kills it* » (323.4), task-144
        'ogn-046-298',   // En Garde — `modifier` +1, puis +1 de plus si elle est seule (740.2.a)
        // **704 (task-101)** — `Stand United` : son `each` sur les unités **buffées** compile, et
        // son premier pas cible une unité amie. Elle est la VINGT-QUATRIÈME de cet écart.
        'ogn-053-298',
        'ogn-057-298',   // Block — `grant_keyword` [Shield 3] et [Tank], task-54
        'ogn-058-298',   // Discipline — `modifier` +2, puis Draw 1
        'ogn-085-298',   // Falling Comet — `deal_damage`
        // 355.10.b (task-73 T2) — Fight or Flight : « *Move a unit from a battlefield to its
        // controller's base* ». Elle CIBLE, donc elle n'entre que dans la seconde liste, et
        // elle entre parce que son `fromZone` se lit désormais en restriction de cible.
        // **479.4.b (task-92)** — `Smoke Screen` et `Stupefy`, les DEUX SEULES des dix que le
        // snapshotting fasse entrer ici sans entrer dans la liste d'au-dessus : ce sont des sorts
        // qui CIBLENT (355.8), donc ils demandent une unité sur le plateau.
        'ogn-093-298',
        'ogn-095-298',
        // **428 + 420.3 (task-94)** — `Portal Rescue` : « *Banish a friendly unit, then play it to
        // base, ignoring its cost* ». Elle CIBLE l'unité qu'elle bannit, donc elle n'entre que
        // dans la seconde liste.
        'ogn-102-298',
        // **412.1 (task-107)** — `Retreat` : « *Its owner channels 1 rune exhausted* ». Elle cible
        // l'unité qu'elle rend, donc elle est la VINGT-CINQUIÈME de cet écart.
        'ogn-104-298',
        // `Convergent Mutation` (ogn-108-298) sort avec la task-169 (355.16, `PLAYABLE_WITH_A_UNIT_ON_THE_BOARD`).
        'ogn-146-298',   // Wallop — `ready`, task-151
        'ogn-168-298',
        'ogn-207-298',   // Call to Glory — `modifier` +3, task-151
        'ogn-208-298',   // Cruel Patron — un Kill de coût OBLIGATOIRE, task-156 (pas un sort : son coût désigne)
        'ogn-248-298',   // task-163 — bi-domaine, payée dans l'un ou l'autre (135.2.e.6.c)
        'ogs-003-024',   // Incinerate — `deal_damage`
        // **391.3 (task-142)** — les DEUX Replacements RETARDÉS : `Highlander` (« *The next time
        // it dies this turn, recall it exhausted instead* ») et `Tactical Retreat`. Les deux
        // CIBLENT l'unité qu'elles protègent (355.8), donc elles n'entrent que dans cette liste.
        'ogs-020-024',
        'ogs-022-024',   // Final Spark — `deal_damage`
        'rad-010-167', // corpus 2026-10-14 — `Forbidden Technique` : « *Ready a unit* », sa cible (355.8)
        'rad-025-167', // task-188 : entrée avec le Set
        'rad-028-167', // corpus 2026-10-08 : Radiance, 29 cartes révélées après la 188 — un coût additionnel qui exhauste / rend une unité amie
        'rad-029-167', // corpus 2026-10-08 : Radiance, 29 cartes révélées après la 188 — un coût additionnel qui exhauste / rend une unité amie
        'rad-032-167', // corpus 2026-10-14 — `Battle Preparations` : « *Give a unit +2 [M] this turn* », sa cible (355.8)
        'rad-034-167', // task-210 — `Hunker Down` : « *Ready a friendly unit. It can't move this turn* », sa cible amie (355.8)
        'rad-048-167', // task-211 — `High Note` : « *Give a unit –[M] this turn equal to …* », sa cible (355.8)
        'rad-051-167', // corpus 2026-10-08 : Radiance, 29 cartes révélées après la 188 — un coût additionnel qui exhauste / rend une unité amie
        'rad-061-167', // task-188 : entrée avec le Set
        'rad-061a-167', // task-188 : entrée avec le Set
        'rad-070-167', // task-212 — `Hold 'Em` : « *Give a unit +3 [M] this turn* », sa cible (355.8)
        'rad-102-167', // task-227 — `Demon Shade` : « *Choose a friendly unit, then choose one —* », sa cible (355.8)
        'sfd-001-221',
        'sfd-003-221',   // Blood Rush — `grant_keyword` [Assault]
        // **359.3.e / 359.3.f.4 (task-116)** — les TROIS sorts dont le « *… instead* » est
        // fusionné : `Sudden Storm` (« *if it's attacking* »), `Guttural Roar` (« *if it's
        // [Empowered]* ») et `Siphoning Strike` (« *if you control 7 or more runes* »). Les trois
        // CIBLENT, donc elles n'entrent que dans la seconde liste.
        'sfd-017-221',
        'sfd-034-221', // Feral Strength — `modifier` +2
        'sfd-066-221',   // Frigid Touch — `modifier` -1
        'sfd-070-221',   // Wages of Pain — `create_token` puis `deal_damage`, task-55
        'unl-009-219',   // Upstage Comedy — `ready`, task-82 T2
        'unl-013-219', // Lotus Trap — `double_damage` sur l'unité choisie (task-193)
        'unl-017-219', // Square Up — `grant_keyword` [Assault 4], son `[Repeat]` par la défausse (task-191)
        // 824.1.c / 158.2 (task-180) — `Combat Experience` : « *+1 [M]. [Level 6] +3 instead* », le
        // nombre du pas choisi à la résolution. Elle CIBLE, donc la seconde liste seule.
        'unl-031-219',
        // 420.1.a / 811.3 (task-180) — `Back Off` (« *Stun a unit. If you played this from your
        // hand, draw 1* ») et 150.2 — `Friendship` (« *+1 [M] for each of the following tags* ») :
        // les deux CIBLENT.
        'unl-042-219',
        'unl-046-219',
        'unl-063-219',   // task-61 T3 — `predict` compile (437.1 / 817)
        'unl-066-219',   // Moonlight Affliction — `modifier` -1
        // 391.2 (task-90) — le DÉCLENCHEUR retardé que ce balayage rend jouable : « *Give a
        // friendly unit +3 [M] this turn. When it wins a combat this turn, gain 2 XP* ». Il cible,
        // donc il n'entre que dans la seconde liste.
        //
        // **`Deadly Flourish` (unl-073-219) n'y est PAS, et c'est une mesure** : elle vise une
        // unité **ennemie** (« *Deal 3 to an enemy unit* ») et ce plateau n'en pose qu'une amie.
        // `riftbound:effects:coverage` la compte jouable parce qu'il balaie autrement — c'est
        // exactement l'écart que `#deux-listes` décrit, sur une carte de plus.
        'unl-095-219',   // Grim Resolve — `combat_won`, lié à la cible (359.3.e.14)
        // task-192 — Call to Battle : « *Move a unit you control* », la cible amie que ce plateau pose.
        'unl-101-219',
        // task-185 — Sacrifice : le coût désigne une unité amie [Mighty], que seule l'unité posée satisfait.
        // task-185 — Shadow's Call.
        'unl-165-219',
        'unl-173-219',
        'unl-175-219',
        // task-186 — Mirror Image.
        'unl-200-219',
        // 757 (task-100) — `Twilight Shroud` : « *Give a friendly unit +1 [M]. It can't be chosen
        // by enemy spells and abilities this turn.* » Le droit retiré par un EFFET (schéma 1.43),
        // et la carte cible une unité AMIE — donc la seconde liste seule.
        // **356.2 / 423 (task-143)** — `Boom!` : le même coût additionnel, sur un sort qui CIBLE
        // (« *Deal 3 to a unit* »), donc elle n'entre que dans cette liste-ci.
        'ven-008-166',
        'ven-010-166',
        'ven-031-166',
        'ven-052-166',   // Mesmerize — `choice` : `return` OU `modifier` -2, task-58
        // **356.4.b / 442.2 (task-196)** — `Shock Blast` : « *Deal 4 to a unit at a battlefield* », sa remise
        // lue sur « *something that's [Empowered]* ».
        'ven-059-166',
        // **428 + 420.3 (task-94)** — `Temporal Breach` : « *Banish a unit, then its owner plays it
        // to the same location, ignoring its cost* ». La seule des quatre dont le siège qui JOUE
        // puisse être l'adversaire (412.1), et la seule des deux entrantes qui soit dans une liste
        // du corpus (`Teemo Turbo Tempo`, `Kai'Sa`).
        'ven-066-166',
        'ven-072-166',
        'ven-081-166',
        'ven-116-166',
        // 820 (task-82 T2) — les QUATRE sorts à `[Repeat]` qui ciblent (`sfd-003-221`,
        // `sfd-034-221`, `sfd-066-221`, `unl-009-219`). Leur mot-clef ne les faisait pas refuser
        // pour ce qu'elles EXÉCUTENT mais pour ce qu'elles COÛTENT, donc elles entrent avec leur
        // forme NUE ; ce que le coût déclaré ajoute est une seconde cible au rang dédoublé
        // (820.2.a), qui ne change pas cette liste-ci.
        // (355.3) ciblent, donc `satisfiable()` `#par-mode` l'admet dès qu'un des deux a une
        // `GrantableKeyword` à part (815, l'assignation des dégâts) et cesse de refuser la carte.
        // `ogn-046-298` En Garde REVIENT avec la task-35 : le `conditional` que la task-27 avait
        // `ogn-057-298` Block ENTRE avec la task-54 : `[Tank]` est une famille de
        // `sfd-070-221` Wages of Pain ENTRE avec la task-55 : son `create_token` (Gold) compile,
        // `ven-052-166` Mesmerize ENTRE avec la task-58 : c'est la première carte de cette
        // candidate, et le rang se choisit à l'étape 2 une fois la carte annoncée.
        // donc la carte cesse d'être refusée — et elle CIBLE (« deal 3 to a unit at … »).
        // fait apparaître compile, et son second `+1` est LIÉ à la cible du premier (359.3.e.14).
        // liste qui cible sans qu'on sache ENCORE avec quelle instruction — ses deux modes
        // 433.1 / 479.3.a (task-200) — `Dominus` : « *double a unit's Might and give it "[A][A]: Ready me."* ».
        'ven-142-166',
        'ven-146-166',
    ];

    /**
     * **355.10.b** — ceux de {@see self::TARGETED_SPELLS} dont la clause porte « *at a
     * battlefield* », et eux seuls.
     *
     * Deux sur six, et c'est ce que la 355.10.b appelle une **restriction** : `Falling Comet` et
     * `Incinerate` l'impriment, `Final Spark` et les trois `modifier` de la tranche 2 disent « *a
     * unit* » tout court, donc la 355.9.a.1 leur donne tout le Board. La liste est ici plutôt que
     * dérivée d'un `array_diff` sur un témoin unique, parce que la proportion s'est inversée le
     * 2026-08-25 : cinq sur six restreignaient, deux sur six restreignent.
     *
     * **TROIS sur neuf depuis le 2026-08-31** (task-55) : `Wages of Pain` imprime « *Deal 3 to a
     * unit **at a battlefield**. Play a Gold gear token exhausted.* », donc c'est bien son premier
     * pas — et non son `create_token` — qui décide de ce que ce balayage lui offre.
     *
     * **QUATRE depuis le 2026-09-05** (task-73 T2), et c'est la MÊME restriction lue depuis l'autre
     * bout : `Fight or Flight` (ogn-168-298) n'imprime pas « *at a battlefield* » sur sa cible mais
     * « *Move a unit **from a battlefield** to its controller's base* ». La 355.10.b range les deux
     * formulations au même endroit — « *the units are targets and "at a battlefield" is a
     * restriction* » —, donc lire le `fromZone` d'un `move` en restriction de cible se **vérifie**
     * ici : une unité qui n'est qu'à la Base ne la satisfait pas.
     */
    private const AT_A_BATTLEFIELD_SPELLS = [
        'ogn-085-298', 'ogn-168-298', 'ogs-003-024',
        // **355.10.b (task-116)** — `Sudden Storm` et `Siphoning Strike` : leur « *instead* » est
        // fusionné, donc elles deviennent jouables, et leur cible est écrite « *a unit at a
        // battlefield* ». Elles rejoignent donc cette liste par leur ZONE et non par la tranche.
        'sfd-017-221', 'ven-146-166',
        'sfd-070-221',
        // **355.10.b (task-164)** — `Against the Odds`, « *a friendly unit at a battlefield* ».
        'sfd-001-221',
        // **356.2 / 355.10.b (task-143)** — `Boom!` : son coût additionnel se lit, et sa cible est
        // écrite « *a unit at a battlefield* ». Elle rejoint donc cette liste par sa ZONE.
        'ven-008-166',
        // **355.10.b (task-194)** — `Consuming Curse` : « *Deal 2 to a unit at a battlefield* ».
        'ven-010-166',
        // **355.10.b (task-144)** — `Disintegrate` : « *Deal 3 to a unit at a battlefield* ».
        'ogn-005-298',
        // **355.10.b (task-196)** — `Shock Blast` : « *Deal 4 to a unit at a battlefield* ».
        'ven-059-166',
        'rad-051-167', // corpus 2026-10-08 : Parallel Convergence (RAD) — « Deal 5 to a unit at a battlefield »
    ];

    /** `Cloud Drake` — la première Play Effect jouable du corpus (383.4.a). */
    private const PLAY_EFFECT_UNIT = 'ven-048-166';

    /**
     * `Legion Rearguard` — `[Accelerate]` (805) et **rien d'autre**, l'une des deux seules du
     * corpus dans ce cas (avec `Blazing Scorcher`).
     *
     * **Elle a changé de camp le 2026-08-27** (task-42, tranche 1) : ce nom disait « un mot-clef
     * seul ne suffit pas à rendre une carte jouable », et il dit désormais « un mot-clef qui a un
     * applicateur la rend jouable ». Elle est gardée parce que c'est le montage le plus PROPRE du
     * corpus pour ce coût — aucun autre texte, donc rien d'autre ne peut expliquer ce qu'on mesure.
     */
    private const KEYWORD_ONLY_UNIT = 'ogn-010-298';

    /** `Abandon` — un sort, dont la résolution EST un effet (351.2). */
    private const A_SPELL = 'unl-131-219';

    /**
     * 829 — `ven-049-166`, l'une des **4** cartes a `[Flow]` du corpus dont le texte compile en
     * entier. Son Flow vaut `[2]` d'Energy et rien d'autre, donc les runes Mind du balayage
     * suffisent — les 11 autres sont retenues par leur EFFET, ce que la mesure publie.
     */
    private const A_FLOW_SPELL = 'ven-049-166';

    /**
     * 829 — `ven-003-166`, un `[Flow]` lisible que le balayage Mind ne peut pas payer : son cout
     * demande un Power **Fury**. Elle n'est donc pas offerte, et elle n'a pas de verdict non plus —
     * la ZONE decide avant le pool.
     */
    private const AN_UNPAYABLE_FLOW_SPELL = 'ven-003-166';

    /**
     * `Overzealous Fan` — la carte de la demande de Raulnet (session 20, 2026-08-16).
     *
     * « *When I defend, you may kill me to move an attacking unit to its base.* » Elle écoute
     * `gains_defender_designation`, que la task-06 a créé comme **fait** sans lui donner d'émetteur
     * (task-18) : refusée sous `unemitted_event`, ce que le rapport de couverture compte déjà.
     *
     * <a id="elle-a-change-de-motif"></a>
     * **⚠️ CE PARAGRAPHE EST PÉRIMÉ DEPUIS LE 2026-08-26, et il est gardé pour ce qu'il raconte.**
     * `gains_defender_designation` a son émetteur (task-40, tranche 1,
     * `Cleanup::assignCombatDesignations()` `#elle-crie-la-transition`), donc l'événement n'est plus
     * ce qui la retient : elle est refusée sous `unsupported_node: cost_gated:optional`, c'est-à-dire
     * sur le « *you may* » de la 383.3.a que le ⚖️ n°1 de la task-39 laisse **hors périmètre**.
     *
     * <a id="et-la-81-la-fait-descendre-encore"></a>
     * **⚠️ ET IL A CHANGÉ UNE TROISIÈME FOIS LE 2026-09-06 (task-81, T1).** Son `kill` vise la
     * SOURCE — elle est la seule des 7 `cost_gated:optional:kill` du corpus dans ce cas —, donc le
     * coût entre (357.2, 429.1.a.1) et le refus descend d'un cran encore :
     * `targeting_effect: move:filter:namedConditions:is_attacker`, le « *move an **attacking**
     * unit* » de son effet. **Trois motifs successifs, tous plus profonds que le précédent**, ce qui
     * est la seule direction qu'une mécanique de plus puisse donner (`src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action`)
     * — et ce test est ce qui l'a vu à chaque fois.
     *
     * <a id="et-la-116-la-fait-sortir"></a>
     * **⚠️ ET ELLE EST SORTIE LE 2026-09-14 (task-116) : elle est JOUABLE.** Le ⚖️ n°2 fait entrer
     * `is_attacker` dans {@see TargetState} — le même lecteur sert la condition d'un « *… instead*
     * » et un filtre de cible —, donc « *move an **attacking** unit* » cesse d'être refusé et le
     * quatrième motif n'existe plus. **Trois motifs successifs, puis aucun** : c'est la fin que la
     * direction de `#grain-action` promettait, et ce test l'a vue à chaque cran.
     *
     * Elle reste nommée ici parce que c'est elle qui raconte la demande ; ce que le test de cascade
     * exerce est désormais {@see self::REFUSED_BY_TARGETING}, qui porte le même genre de refus.
     */
    private const OVERZEALOUS_FAN = 'sfd-128-221';

    /**
     * <a id="la-troisieme-porteuse"></a>
     * `Bubble Bot` (sfd-062-221) — « *When you play me, ready a friendly **Mech**.* », 3 Energy.
     *
     * **La TROISIÈME carte à tenir ce rôle**, et chacune l'a quitté en devenant jouable :
     * `Overzealous Fan` jusqu'à la task-116 (`#et-la-116-la-fait-sortir`), `First Mate`
     * (ogn-132-298) jusqu'au 2026-09-16 — son « *ready **another** unit* » est une EXCLUSION
     * (355.9.b) que la task-132 fait lire. Le genre reste le même — un FILTRE que le ciblage ne
     * lit pas, ici un TAG du corpus sur une clause de ciblage (150.2) —, donc le cascade continue
     * d'éprouver la couche `not_executable` sur une carte réelle plutôt que sur un artefact
     * inventé.
     *
     * **Qu'elle change de titulaire est le SIGNAL et non le défaut** : une carte qui cesse d'être
     * refusée est une mécanique de plus, et ce test le dit à chaque fois.
     *
     * **La QUATRIÈME depuis la task-164** : `Bubble Bot` ENTRE — un TAG borne désormais une cible
     * sans type (150.2), donc « *another friendly Mech* » se lit. `Fate Weaver` (unl-064-219, « *…
     * You may reveal a spell with Energy cost [4] or more …* ») tient le rôle, par un filtre du même
     * genre : `reveal:filter:statComparisons:energy_cost`.
     *
     * **La CINQUIÈME depuis la task-181** : `Fate Weaver` ENTRE — le plancher d'un coût imprimé se lit
     * (« *[4] or more* », `TargetCostBound` `#un-plancher`). `Noxian Demolitionist` (ven-080-166, 2
     * Energy) tient le rôle, par un filtre du même genre :
     * `optional:kill:filter:statComparisons:energy_cost`.
     *
     * **La SIXIÈME depuis la task-196** : `Noxian Demolitionist` ENTRE — le plafond par la Might de la source
     * se lit (`TargetCostBound` `#sous-la-might-de-la-source`). `Ocean Drake` (ven-115-166) tient le rôle, par
     * un filtre de ciblage refusé : `optional:return:filter:lacksTags`.
     *
     * **La SEPTIÈME depuis la task-199** : `Ocean Drake` ENTRE (`TargetRequirement` `#sans-ce-tag`). `Rebuttal`
     * (ven-152-166) tient le rôle : sa clause de désignation n'est pas enregistrée (`choose:unrecorded_restriction`).
     *
     * **La HUITIÈME depuis la task-200** : `Rebuttal` ENTRE — « *with Energy cost no more than [4]* » est relevé
     * (206). `Decree of Focus` (ven-040-166) tient le rôle, par le même aveu `choose:unrecorded_restriction`.
     *
     * **La NEUVIÈME depuis la task-208** : `Decree of Focus` ENTRE (la disjonction de ses relations, CardAst 2.178), et plus
     * aucun sort des cinq Sets publiés n'est refusé. `Hunker Down` (rad-034-167, Radiance — un Set partiel dont aucune
     * mécanique n'est écrite avant son règlement) tient le rôle, par un texte que la grammaire ne lit pas
     * (`unsupported_node: unresolved`) : même prix (1 Energy), même couche `not_executable`.
     *
     * **La DIXIÈME depuis la task-210** : `Hunker Down` ENTRE (« *It can't move this turn* », CardAst 2.179).
     * `Primordial Roar` (rad-082-167) tient le rôle : il porte `[Show Off]`, un mot-clef de Radiance qui attend le
     * règlement (dossier 210 `#attend-le-reglement`) et que la grammaire ne lit pas (`unsupported_node: unresolved`).
     * Son prix (4 Energy, 2 Power) ne change rien : la couche `not_executable` passe avant le coût (340.1 puis 445).
     *
     * **La ONZIÈME depuis la task-224** : `Primordial Roar` ENTRE (`[Show Off]`, 832). `Hexplosive Minefield`
     * (rad-142-167) tient le rôle — a remplacé `Primordial Roar` le 2026-10-11 (task-224) : le seul sort de Radiance
     * encore refusé, « *Kill any number of friendly Bomb tokens* » gardé par la grammaire (`unparsed_context: kill`,
     * refus nommé de la 222). Même couche `not_executable`, un prix (2 Energy, 1 Power) qui ne change rien.
     *
     * **La DOUZIÈME depuis la task-228** : `Hexplosive Minefield` ENTRE (une retardée qui porte un compte, 391.2) — et plus
     * aucun sort du corpus n'est refusé. `Neeko, Blending In` (rad-167-167, une unité champion de Radiance,
     * `unsupported_ability` · `static:condition:unresolved`, task-221) tient le rôle : le seul refus que les tasks 228 et
     * 229 laissent, et une carte de main comme une autre pour la cascade. Même couche `not_executable`.
     */
    private const REFUSED_BY_TARGETING = 'rad-167-167';

    /**
     * `Arena Bar` — un Gear que le moteur sait poser (149.2) et dont l'EFFET le refuse.
     *
     * <a id="le-gear-a-change-de-couche"></a>
     * **Il servait la couche `not_from_hand` jusqu'au 2026-08-26**, sous le motif `gear` : la
     * task-38 fait entrer les Gear dans `kindOf()` (337.2, 359.2.d), donc cette carte descend d'une
     * couche et se fait refuser par sa cible — « *Buff a unit **here*** » (355.9.b), la forme que
     * `RiftboundEffectCompilerTest` `#buff-sans-carte` verrouille depuis la tranche 3 de la
     * task-23. Un refus plus profond est un refus plus juste, et c'est la seule direction qu'une
     * carte puisse prendre ici.
     */
    private const A_GEAR = 'ogn-124-298';

    /** `B.F. Sword` — un Gear que le moteur joue (149.2, 359.2.d) et dont le `mightBonus` vaut 3 (137). */
    private const A_PLAYABLE_GEAR = 'sfd-161-221';

    /** `Cloth Armor` — l'un des QUATRE Gear à `[Quick-Draw]` (819.1), tous refusés par ce nom. */
    private const A_QUICK_DRAW_GEAR = 'sfd-064-221';

    /** `Seal of Discord` — l'un des VINGT-QUATRE Gear à `[Reaction]` (813.1), tous refusés ailleurs. */
    private const A_REACTION_GEAR = 'ogn-204-298';

    /** `Patched Porobot` — la SEULE carte du corpus classée `unit` **et** `gear` (`#la-seule-unite-gear`). */
    private const THE_UNIT_GEAR = 'ven-058-166';

    /**
     * `Rune of Mind` — la couche `not_from_hand` a changé de carte avec la task-38.
     *
     * <a id="qui-reste-hors-de-la-main"></a>
     * **Ce que `kindOf()` refuse encore est mesuré et non supposé** : la 351 ne connaît que le
     * permanent et le sort, donc restent dehors les **runes** (18 au corpus, la 164 les pose à la
     * Base), les **Legends** (117, posées par le montage — 107.4.d), les **battlefields** (66,
     * 107.2) et les tokens (179, 14). Une rune est le témoin le plus net des quatre : c'est la
     * seule qui soit un objet du Board **que ce moteur manipule tous les tours** (164.2) sans
     * jamais être jouable, donc son refus n'est pas une vacuité de corpus.
     */
    private const A_RUNE = 'ogn-089-298';

    /** Un des sept sorts qui ciblent (355.8) — injouable tant qu'aucune unité n'est sur le plateau. */
    private const TARGETED_SPELL = 'ogn-085-298';

    /**
     * `Icathian Rain` — bi-domaine (Fury / Mind) à Power non nul : son `[C]` se paie dans l'un OU
     * l'autre (135.2.e.6.c, `CardCost` `#lun-ou-lautre`), ce qui ne se lisait pas avant la task-163.
     */
    private const BI_DOMAIN_CARD = 'ogn-248-298';

    /**
     * `Nocturne, Horrifying` — **le Chosen Champion exécutable** de la sous-tranche 5.1.4 (420.1.a),
     * et il a changé de carte pour la TROISIÈME fois, chaque fois pour la même raison.
     *
     * **C'était `Jinx, Rebel` (ogn-202-298), dont le déclencheur écoutait `card_discarded`** : rien
     * ne produisait le fait, donc la capacité était inerte et la carte « exécutable sans rien
     * exécuter » (cas 1 de `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action`). La tranche 7b a écrit le handler
     * `discard` (423) et son émetteur ; le déclencheur part désormais, son effet n'est pas
     * exécutable, et la carte est retournée au refus (`#deux-de-moins`).
     *
     * **Puis `Hwei, Brooding Painter` (unl-080-219), le 2026-08-25 (task-37)**, et cette fois par le
     * **cas 2** : sa capacité écoutait `move_completed`, donc la carte était jouable et c'était
     * *son Move* qui était retenu. `StandardMove` crie l'événement (455), la retenue disparaît avec
     * le verdict qui la payait, et la carte retourne au refus (`#huit-de-moins`).
     *
     * **Trois remplacements, une seule doctrine** : `EventProducer` `#vacuite` — « un `NoProducer`
     * est un constat daté, et une capacité inerte redevient bloquante le jour où un émetteur ou un
     * handler naît ». Une constante de test qui nomme une carte inerte est donc **périssable par
     * construction**, et c'est ce qu'il faut savoir avant d'en choisir une quatrième.
     *
     * Celle-ci ne l'est PAS : `Nocturne, Horrifying` porte `[Ganking]` (810, appliqué depuis la
     * task-28) plus un déclencheur inerte sur `card_seen_while_looking`, que rien ne produit et que
     * rien ne s'apprête à produire — aucune règle ne nomme ce moment (`UnemittedEvent`). Elle coûte
     * **4 Energy + 1 Power Chaos**, d'où les runes du montage.
     *
     * **Mesuré (2026-08-25)** : 295 unités Champion au corpus, **2 cartes / 2 noms** que le
     * compilateur accepte — 3 / 3 la veille, `Hwei` étant sortie ; l'autre est `Garen, Rugged`
     * (ogs-007-024, 6 Energy + 1 Power Body). Aucune des deux ne figure dans {@see self::PLAYABLE} :
     * le balayage n'a que des runes **Mind**, qui ne produisent ni Chaos ni Body (164.2.b). C'est
     * pourquoi les deux listes de corpus ne dépendent pas de la Champion Zone, qui y est vide.
     */
    private const EXECUTABLE_CHAMPION = 'ogn-194-298';

    /**
     * `Zilean, Time Mage` — un Chosen Champion que le compilateur **refuse** (`unsupported_ability`,
     * `replacement:card_played`). **C'était `Azir, Ascendant` jusqu'à la task-165**, dont le « *Use only
     * once per turn* » se lit désormais.
     *
     * **C'était `Lux, Crownguard` jusqu'à la task-104**, dont l'`[Add]` fléché se lit désormais :
     * elle compile, donc elle ne peut plus être le contre-témoin d'une carte qui ne compile pas.
     *
     * Le contre-témoin de la précédente, et il compte autant : la Champion Zone entre dans le
     * balayage, donc rien ne garantirait sans lui que la cascade d'`among()` s'y applique
     * réellement plutôt que d'offrir tout ce qui s'y trouve.
     *
     * **`Zilean, Time Mage` jusqu'à la task-209**, dont le Replacement au site de création d'un jeton se lit
     * désormais : `K'Sante, Dauntless` (Radiance, `double:attribute:none`) a tenu le rôle jusqu'à la task-211, dont le
     * Double d'un mot-clef à valeur se lit (433.1) ; `Kai'Sa, Rebel` (rad-063-167, `[Disarm]`, qui attend le règlement
     * de Radiance) l'a tenu jusqu'à la task-223 ; `Ziggs, Short-Fused` (rad-023-167, `unresolved`) l'a tenu jusqu'à la
     * task-228, qui écrit sa troisième source de Bonus Damage (713) ; `Neeko, Blending In` (rad-167-167,
     * `static:condition:unresolved`, task-221) le tient — plus aucun champion des cinq Sets publiés n'est refusé.
     */
    private const UNEXECUTABLE_CHAMPION = 'rad-167-167';

    /** Le Recycle d'une rune ne donne du Power que de sa couleur (164.2.b) — voir `boardHolding()`. */
    private const FURY_RUNE = 'ogn-007-298';
    private const MIND_RUNE = 'ogn-089-298';

    /**
     * La rune **Chaos**, arrivée le 2026-08-25 avec `Nocturne, Horrifying` (task-37).
     *
     * Elle ne sert qu'au montage de la Champion Zone : les deux listes de corpus restent en **Mind**
     * pour rester comparables à celles d'avant, et c'est précisément ce qui explique qu'aucun des
     * deux Chosen Champions exécutables n'y figure (`EXECUTABLE_CHAMPION`).
     */
    private const CHAOS_RUNE = 'ogn-166-298';

    /**
     * Les cinq unités du corpus que cette tranche joue, avec le coût que l'entité porte.
     *
     * Le test tient les deux lectures ensemble parce qu'elles sont indissociables : offrir une
     * carte suppose de savoir qu'elle n'a aucune capacité (CardAst) **et** ce qu'elle coûte
     * (`CardRiftbound`). Une seule des deux ferait offrir une carte à mauvais prix.
     */
    public function test_the_corpus_offers_exactly_the_five_vanilla_units(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding(array_keys(self::VANILLA_UNITS));
        $playable = $this->playables()->of($board, 0, $this->base($board));

        self::assertSame(
            array_keys(self::VANILLA_UNITS),
            array_map(static fn (object $card): string => $card->cardId, $playable),
            'toutes payables avec assez de runes, et dans l’ordre de la main',
        );

        foreach ($playable as $card) {
            self::assertSame(self::VANILLA_UNITS[$card->cardId], $card->cost->energy, $card->cardId);
            self::assertSame(0, $card->cost->power, 'aucune des cinq ne demande de Power');
        }
    }

    /**
     * **829.1.b — un sort a `[Flow]` au TRASH est offert, pour son cout de Flow.**
     *
     * ```
     * 829.1.b.   "You may play this from your trash for its flow cost. Then banish it."
     * 829.1.c.1. This is an alternative cost, REPLACING the base cost of the card.
     * 420.1.a.   By default, a player can only Play cards from their hand or their Chosen Champion
     *            zone.
     * ```
     *
     * Ce que ce test tient est la **provenance** du geste : la carte est offerte depuis une zone
     * que la 420.1.a n'ouvre pas par defaut, et elle porte `alternateCost: Flow`, qui est ce que
     * `PlayCard::begin()` inscrira sur l'item pour decider de sa sortie de Chain (829.1.b.1).
     */
    public function test_a_flow_spell_in_the_trash_is_offered_for_its_flow_cost(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([], runes: 4, runeCardId: self::MIND_RUNE);
        $board->player(0)->trash->add(
            new CardInstance('p0:flow', self::A_FLOW_SPELL, 0, 0, ZoneId::Trash),
        );

        $playable = $this->playables()->of($board, 0, $this->base($board));

        self::assertCount(1, $playable, '829.1.b - la troisieme origine');
        self::assertSame(self::A_FLOW_SPELL, $playable[0]->cardId);
        self::assertSame(AlternatePlayCost::Flow, $playable[0]->alternateCost);
        self::assertSame(2, $playable[0]->cost->energy, '829.1.c.1 - le cout du Flow');
        self::assertSame(0, $playable[0]->cost->power);
    }

    /**
     * **420.1.a — une carte du Trash SANS `[Flow]` n'est pas offerte, et n'a aucun verdict.**
     *
     * Les deux moities comptent, et la seconde est la plus facile a perdre : « *un geste sans
     * verdict est ABSENT, jamais grise sous un motif fabrique* » (`.agent/routing.md`). Il n'existe
     * de verdicts que pour la main, le Chosen Champion et une activation restreinte — une carte au
     * Trash n'a pas de question, donc lui fabriquer un `unplayable` inventerait un refus que rien
     * n'a mesure ({@see RiftboundPlayableCards} `#pas-de-verdict-au-trash`).
     */
    public function test_a_trash_card_without_flow_is_neither_offered_nor_given_a_verdict(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([], runes: 12, runeCardId: self::MIND_RUNE);

        // Une carte que le moteur sait parfaitement jouer DEPUIS LA MAIN : ce qui la retient ici
        // est la zone, et rien d'autre.
        $board->player(0)->trash->add(
            new CardInstance('p0:vanilla', array_key_first(self::VANILLA_UNITS), 0, 0, ZoneId::Trash),
        );
        // Et une carte a `[Flow]` que le pool ne couvre PAS : elle non plus n'a de verdict.
        $board->player(0)->trash->add(
            new CardInstance('p0:flow', self::AN_UNPAYABLE_FLOW_SPELL, 0, 0, ZoneId::Trash),
        );

        $verdicts = $this->playables()->verdicts($board, 0, $this->base($board));

        self::assertSame([], $verdicts['plays'], '420.1.a - ni l’une ni l’autre');
        self::assertSame([], $verdicts['unplayable'], 'aucun verdict ne se pose sur le Trash');
    }

    /**
     * **805 / 356.2.b — une unité à `[Accelerate]` est offerte, et elle porte DEUX formes.**
     *
     * <a id="elle-etait-refusee"></a>
     * ## Ce test disait l'inverse jusqu'au 2026-08-27, et c'est le renseignement
     *
     * Il s'appelait `test_a_keyword_only_unit_is_not_offered` et affirmait que « *`[Accelerate]` est
     * un coût additionnel optionnel : l'offrir reviendrait à jouer la carte en sautant une question
     * que la 355.1.a pose au joueur* ». C'était **exact**, et ce n'est plus le cas : la question est
     * posée — l'offre énumère les deux formes, et c'est le joueur qui tranche (⚖️ n°1 de la
     * task-42, option A).
     *
     * Le critère n'a pas bougé d'un mot, seul ce qu'il constate a changé : un mot-clef entre quand
     * il a un **applicateur** (`RiftboundEffectCompiler` `#appliques`), jamais parce qu'on le range
     * parmi les inoffensifs. Ici l'applicateur est le Total Cost de la 356 plus le remplacement de
     * la 805.6.
     *
     * **Les deux formes sont sur la MÊME carte et à la MÊME Location**, ce qui est ce qu'aucun
     * autre geste de ce dossier ne produit : `destination` ne les distingue pas, seul le coût
     * déclaré le fait.
     */
    public function test_an_accelerate_unit_is_offered_in_both_forms(): void
    {
        $this->skipWithoutArtifacts();

        // 805.1.b — le total est 2 + 1 Energy et 0 + 1 Power Fury, donc le balayage doit tenir de
        // quoi le payer : des runes FURY, à la différence des deux balayages de corpus (`MIND_RUNE`).
        $board = $this->boardHolding([self::KEYWORD_ONLY_UNIT], runes: 4, runeCardId: self::FURY_RUNE);
        $playable = $this->playables()->of($board, 0, $this->base($board));

        self::assertCount(1, $playable, 'la carte est offerte UNE fois — ce sont ses FORMES qui sont deux');
        self::assertSame(
            [AdditionalCost::Accelerate],
            $playable[0]->declarableCosts(),
            '805.2 — un coût additionnel OPTIONNEL, donc déclarable',
        );

        // 356 — l'imprimé et le total, côte à côte : `[1][C]` de plus (805.1.b).
        self::assertSame(2, $playable[0]->cost->energy);
        self::assertSame(0, $playable[0]->cost->power);
        $total = $playable[0]->withDeclared(AdditionalCost::Accelerate)->totalCost();
        self::assertSame(3, $total->energy);
        self::assertSame(1, $total->power);
        self::assertSame('fury', $total->powerDomain(), '805.1.b.1 — un Power du domaine de l’unité');
    }

    /**
     * **805.1.b.1 — la seconde forme n'est PAS offerte quand le pool ne peut pas payer le surcoût.**
     *
     * <a id="la-forme-acceleree-nest-pas-offerte"></a>
     *
     * C'est ce qui rend l'offre VRAIE (`src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md#lannulation-suit-la-ressource`) : le
     * balayage de corpus tient des runes **Mind**, qui ne produisent aucun Power Fury (164.2.b),
     * donc `play:…:accelerate` n'y est jamais énuméré — et la carte reste offerte sous sa forme nue,
     * parce que la 805.2 fait du coût un **optionnel**.
     *
     * Les deux moitiés comptent : offrir la forme accélérée aurait fait lire un `422` à un humain,
     * et retirer la carte entière aurait refusé un coup parfaitement légal.
     */
    public function test_the_accelerated_form_is_not_offered_when_the_pool_cannot_pay_it(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([self::KEYWORD_ONLY_UNIT], runes: 4, runeCardId: self::MIND_RUNE);
        $playable = $this->playables()->of($board, 0, $this->base($board));

        self::assertCount(1, $playable, '805.2 — la forme nue reste légale');
        self::assertSame([], $playable[0]->declarableCosts());
    }

    /**
     * 351.2 — un sort dont ce moteur ne sait pas exécuter les effets n'est pas offert.
     *
     * `Abandon` en réunit trois motifs à elle seule : elle contre un sort (`counter`, sans
     * handler), elle **Predict** (`predict`, idem), et elle porte `[Predict]` en mot-clef.
     */
    public function test_a_spell_whose_effects_are_not_executable_is_not_offered(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([self::A_SPELL]);

        self::assertSame([], $this->playables()->of($board, 0, $this->base($board)));
    }

    /**
     * **351.2 / 359.3 — un sort dont tout le texte est exécutable EST offert**, et comme un Spell.
     *
     * La sorte de Chain Item est ce qui décide de tout le reste : un `Permanent` résout dès sa
     * finalisation (337.2), un `Spell` *lingers* et ouvre la fenêtre de la 359.3.c. Se tromper ici
     * ferait jouer un sort sans jamais laisser personne y répondre.
     */
    public function test_a_fully_executable_spell_is_offered_as_a_spell(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding(['ogn-083-298'], runes: 4);
        $playable = $this->playables()->of($board, 0, $this->base($board));

        self::assertCount(1, $playable);
        self::assertSame(ChainItemKind::Spell, $playable[0]->kind);
        self::assertNotNull($playable[0]->effect, 'elle exécute quelque chose');
        self::assertSame(
            [ExecutableEffect::Draw],
            array_map(static fn (object $s): CompiledInstruction => $s->effect, $playable[0]->effect->steps),
        );
    }

    /**
     * **Le balayage du corpus entier** — voir `#balayage` pour ce qu'il corrige, et `#faux-balayage`
     * pour le défaut qu'il portait encore.
     *
     * Les cartes sont lues **dans la base**, toutes, et passent en main d'un coup ; le plateau leur
     * donne de quoi payer. La question n'est pas « ces cartes-là sont-elles offertes » mais
     * « lesquelles le sont, sur tout le corpus ». Les runes sont **Mind** exprès — voir
     * `boardHolding()` pour ce que ça change.
     */
    public function test_the_corpus_yields_exactly_this_playable_list(): void
    {
        $this->skipWithoutArtifacts();

        // Des runes Mind : les deux sorts à Power du corpus en demandent, et les unités sont en
        // Energy pure, qu'une rune de n'importe quelle couleur produit (164.2.a).
        $board = $this->boardHolding($this->wholeCorpus(), runes: 12, runeCardId: self::MIND_RUNE);
        $playable = $this->playables()->of($board, 0, $this->base($board));

        $found = array_map(static fn (object $card): string => $card->cardId, $playable);
        sort($found);

        self::assertSame(self::PLAYABLE, $found, 'la liste jouable du corpus a bougé — mesurez-la');

        // task-116 — la carte de la demande de Raulnet est JOUABLE, et elle est nommée à part de la
        // liste pour ce qu'elle raconte (`#et-la-116-la-fait-sortir`) : quatre motifs successifs,
        // chacun plus profond que le précédent, puis aucun.
        self::assertContains(self::OVERZEALOUS_FAN, $found, '`Overzealous Fan` n’a plus de motif');
    }

    /**
     * **355.8 — le MÊME balayage, avec une unité sur le plateau**, et l'écart entre les deux listes
     * est exactement ce que la task-16 a ouvert.
     *
     * <a id="deux-listes"></a>
     * ## Pourquoi il en faut deux, et pas une liste plus longue
     *
     * Avant cette tranche, « quelles cartes le moteur sait jouer » était une fonction du **corpus
     * seul** : un balayage suffisait. La 355.8 y a ajouté le plateau — « *valid choices must be made
     * for all targets* » — donc un sort ciblé est injouable sur un plateau vide et jouable dès
     * qu'une unité s'y trouve. Une liste unique aurait forcé à choisir laquelle des deux vérités
     * publier ; deux listes disent la vérité entière, et leur **différence** est la mesure.
     *
     * <a id="ou-est-l-unite"></a>
     * **L'unité est posée à un BATTLEFIELD, et l'écrire à la Base donnerait une autre liste** — deux
     * sorts de moins. La 355.10.b fait de « at a battlefield » une **restriction** sur la cible, et
     * deux des six sorts ouverts ici la portent : sur une unité qui n'est qu'à la Base, ils n'ont
     * toujours aucune cible légale (`AT_A_BATTLEFIELD_SPELLS`). C'est mesuré par
     * {@see self::test_a_base_unit_does_not_satisfy_an_at_a_battlefield_clause()}, et c'est aussi
     * pourquoi cette tranche n'aurait rien ouvert avant la task-06 : rien ne pouvait tenir une
     * unité à un Battlefield.
     */
    public function test_a_unit_on_the_board_unlocks_exactly_these_targeted_spells(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding($this->wholeCorpus(), runes: 12, runeCardId: self::MIND_RUNE);
        $board->setBattlefields([new Battlefield(
            new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield),
        )]);
        $board->battlefieldAt(0)->units->add(
            new CardInstance('p0:target-dummy', self::PLAY_EFFECT_UNIT, 0, 0, ZoneId::Battlefield),
        );

        $found = array_map(
            static fn (object $card): string => $card->cardId,
            $this->playables()->of($board, 0, $this->base($board)),
        );
        sort($found);

        self::assertSame(
            self::PLAYABLE_WITH_A_UNIT_ON_THE_BOARD,
            $found,
            'la liste jouable avec une cible a bougé — mesurez-la',
        );

        // La différence EST la mesure : ce que le producteur de la 355.8 a ouvert, et rien d'autre — hors les gears
        // `[Deploy]`, que CE plateau rend jouables par son Battlefield (830.1.b) et non par une cible (task-222).
        self::assertSame(
            self::TARGETED_SPELLS,
            array_values(array_diff(self::PLAYABLE_WITH_A_UNIT_ON_THE_BOARD, self::PLAYABLE, self::DEPLOY_GEARS)),
            '355.8 — les sorts que la présence d’une unité rend jouables',
        );
    }

    /**
     * **709 — les QUATRE capacités qui écoutent `became_mighty` sont refusées, et ce test est
     * DATÉ.**
     *
     * <a id="became-mighty-referme"></a>
     * Elles étaient **inertes** jusqu'au 2026-08-25 — le fait arrivait depuis la task-23 et personne
     * ne le criait, donc le cas 1 de `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action` rendait leurs cartes jouables
     * par vacuité. `Cleanup::observeMight()` (task-25) est l'émetteur qui referme la porte : le
     * déclenchement part pour de bon, donc la carte doit tenir sa promesse, donc elle est refusée.
     *
     * <a id="ecart-au-cadrage"></a>
     * ## Le MOTIF n'est pas celui que le cadrage annonçait, et il est mesuré plutôt que supposé
     *
     * La task-25 prévoyait `unsupported_node: cost_gated` — un paiement optionnel en résolution
     * pour `Fiora, Worthy` (« *you may pay :rb_rune_order: to ready it* »), un `exhaust:self` pour
     * `Grand Duelist`. Ce n'était pas ce que le compilateur rapportait : il refusait **plus tôt**,
     * sur le `reference.role` du déclenchement, absent de l'artefact (`unsupported_trigger:
     * role:none`).
     *
     * **⚠️ ET LA TASK-80 A DONNÉ RAISON AU CADRAGE DE LA 25**, ce que rien n'avait prévu : `none`
     * a cessé d'être un refus (l'acteur est l'objet, 383.4.a), donc la marche du rôle est tombée
     * et les quatre cartes butent désormais exactement où la task-25 disait qu'elles buteraient —
     * les deux `Grand Duelist` sur `cost_gated:optional:exhaust`, les deux `Fiora, Worthy` sur le
     * ciblage de leur `ready`. La leçon reste la même dans l'autre sens : **un refus nomme la
     * marche du dessus, jamais la seule qui reste**, et il faut la mesurer plutôt que la prédire.
     *
     * **⚠️ ET LA TASK-81 A FAIT DESCENDRE LES DEUX `Grand Duelist` D'UNE MARCHE DE PLUS** : leur
     * « *you may exhaust me* » vise la SOURCE, donc le coût entre (357.2) et ce qui reste est le
     * `channel` de leur effet, dont la cible n'est pas lue (`unsupported_field: channel.target`).
     * Troisième démonstration de la même leçon en trois tasks.
     *
     * **⚠️ ET LA TASK-107 LES FAIT ENTRER** — quatrième et dernière marche : la clause « *a rune* »
     * redit l'objet que la 431.1 nomme et l'état d'entrée de la 431.2 voyage sur le pas, donc les
     * deux `Grand Duelist` COMPILENT. Le titre de ce test ne vaut donc plus que pour **deux** des
     * quatre, et il est gardé tel quel avec cette phrase plutôt que renommé : ce qu'il mesure est
     * la descente, pas un compte. Les deux `Fiora, Worthy` butent toujours sur le ciblage de leur
     * `ready`.
     *
     * **`RiftboundEffectCompiler` n'avait pas bougé d'une ligne pour la 25** — c'était la table
     * `GameEvent`/`UnemittedEvent` qui se recalculait. Il a bougé pour la 80, et ce test dit
     * jusqu'où.
     */
    public function test_the_four_became_mighty_listeners_are_refused_again(): void
    {
        $this->skipWithoutArtifacts();

        $compiler = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($compiler instanceof RiftboundEffectCompiler);

        // 431.1 / 431.2 (task-107) — les deux `Grand Duelist` ont fini de descendre : `null` dit
        // qu'elles COMPILENT, et leur déclenchement de la 709 part pour de bon.
        // **383.4.a — les QUATRE compilent depuis la task-138.** « *… you may pay [Order] to ready
        // **it*** » visait l'objet que le FAIT nommait, et rien ne le portait jusqu'à la résolution :
        // le schéma 1.52 le fait voyager sur l'item
        // ({@see \App\Plugin\Riftbound\Game\Trigger\EventIdentity} `#deux-champs-deux-questions`).
        // Le refus de `Fiora, Worthy` (`ready:determiner:self`) était le DERNIER de cette famille,
        // donc la table de verdicts n'a plus de ligne refusée — ce qui reste est l'assertion que
        // les quatre compilent et qu'aucun de leurs déclencheurs n'est inerte.
        foreach (self::BECAME_MIGHTY_LISTENERS as $cardId) {
            $compilation = $compiler->compile($cardId);

            self::assertSame([], $compilation->inertTriggers, sprintf(
                '%s : un déclencheur de la 709 ne peut plus être inerte, il a son émetteur',
                $cardId,
            ));

            self::assertTrue($compilation->isExecutable, $cardId);
        }
    }

    /**
     * **466.2.c.3 — les DEUX émetteurs de désignation n'ont AUCUN auditeur, et ce test est DATÉ.**
     *
     * <a id="designations-sans-auditeur"></a>
     * ## Un émetteur écrit et sans auditeur, pour la troisième fois
     *
     * `became_mighty` (task-25) puis `move_completed` (task-37) ont connu ça, et les deux l'ont
     * quitté par un chantier ultérieur. Ici la mesure du 2026-08-26 est la même : **65** capacités
     * du corpus écoutent une désignation — 56 l'Attacker, 26 le Defender, dont 17 les deux par un
     * `logic: or` —, et **aucune** ne compile. Ce que la tranche 1 déplace est donc la **précision
     * des refus** et rien d'autre, ce qui est exactement ce que son cadrage annonçait.
     *
     * Les motifs, mesurés : 50 capacités sur `self/any` (« *When I attack* ») butent sur leur
     * **cible** (`targeting_effect: deal_damage:filter:namedConditions`, le « *here* » de la 355.9.b
     * que la tranche 3 ouvrira) ou sur leur effet ; 8 sur un sujet `unrecorded` (trou de grammaire) ;
     * 4 sur un `role: controller` que ce moteur ne peut pas satisfaire aujourd'hui — voir ci-dessous.
     *
     * <a id="le-here-attend-la-tranche-2"></a>
     * ## Les trois Battlefields qui disent « *here* » sont refusés PLUS PROFOND, et il le fallait
     *
     * `Fortified Position`, `Reaver's Row` et `Ravenbloom Conservatory` disent « *When you defend
     * **here** …* » — `object: any`, `location: here`, `role: controller`. Le compilateur accepte
     * cette forme (`RiftboundEffectCompiler` `#sujet`), et le détecteur compare alors
     * `event->sourceInstanceId` à la source qui écoute (`TriggerListener::requiresTheSource()`) —
     * c'est-à-dire au **carton du Battlefield**, alors que l'événement de cette tranche porte
     * l'**unité** désignée. Une telle capacité ne partirait donc jamais.
     *
     * **Aucune ne compile, mesuré carte par carte ici**, donc ce silence n'existe pas — et le test
     * est écrit pour rougir le jour où l'une s'ouvrirait avant que le
     * `participantInstanceIds` du ⚖️ n°1 (tranche 2) ne donne à l'événement de quoi porter sa
     * localité *et* ses objets. C'est le seul endroit du dépôt où ce lien de dépendance entre deux
     * tranches soit vérifiable plutôt que promis.
     *
     * <a id="le-champ-est-la-et-les-trois-aussi"></a>
     * ## ⚠️ RE-MESURÉ à la tranche 2 (2026-08-26) : le champ existe, les trois refus n'ont pas bougé
     *
     * `participantInstanceIds` est **écrit** (`EmittedEvent` `#participants`) et sert pour de bon —
     * `Zaun Warrens` (ogn-298-298) est la première carte du corpus à écouter « *When you conquer
     * **here*** » et elle **compile**, donc la forme fonctionne. Les trois de la table ci-dessous
     * sont pourtant **refusées au chiffre près**, sur les mêmes trois motifs, et le dernier des
     * quatre (`Loyal Pup`) bute toujours plus tôt sur son sujet `unrecorded`.
     *
     * **Ce qui a donc changé est la NATURE de ce qui les retient** : c'était un moteur qui ne
     * savait pas porter deux « à quoi » sur un fait, c'est désormais leur propre texte. La
     * dépendance entre les deux tranches est levée, et le test reste — il garde maintenant l'autre
     * bord, celui du cri des DÉSIGNATIONS, qui reste par unité
     * (`GameEvent::GainsAttackerDesignation` `#le-joueur-est-servable-et-non-servi`).
     *
     * <a id="les-designations-ont-deux-auditeurs"></a>
     * ## ⚠️ ET LE ZÉRO A CESSÉ D'ÊTRE VRAI LE 2026-08-27, exactement comme ce test le promettait
     *
     * Ce fichier écrivait « *ce test rougira ce jour-là* » ; il a rougi, et la tranche 3 de la
     * task-40 est ce qui l'a fait — la cible d'une capacité **déclenchée** (355.5.b) et le
     * « *here* » de la 359.3.f.1. **Le nom du test est donc faux** et il a été renommé :
     * `test_no_designation_listener_compiles_today` affirmait une vacuité, celui-ci affirme la
     * **liste**, ce qui est la seule forme qui reste vraie quand elle grandit.
     *
     * **DEUX cartes entendent, et la seconde est la plus intéressante des deux** :
     *
     * | Carte | Par où elle entend | Ce qu'elle imprime |
     * |---|---|---|
     * | `Crackshot Corsair` (ogn-130-298) | son Rules Text | « *When I attack, deal 1 to an enemy unit **here*** » |
     * | `Recurve Bow` (sfd-016-221) | sa **section 136** | « *When I attack **or** defend, deal 2 to an enemy unit **here*** » |
     *
     * `Recurve Bow` est un **Gear** : son Effect Text n'est actif que sous attachement (136.2.b) et
     * son « *I* » désigne le **porteur** (136.2.d, 718.3), donc c'est l'unité équipée qui attaque et
     * la capacité du gear qui part. Elle entend les **deux** désignations par le `logic: or` que la
     * tranche 1 a ouvert — c'est-à-dire que les trois moitiés de cette task se rencontrent sur une
     * seule carte : l'émetteur (tranche 1), la liste d'événements (tranche 1) et la cible (tranche
     * 3). Aucune des trois seule ne l'aurait fait entendre.
     *
     * **Les trois `role: controller` de la table ci-dessus ne bougent toujours pas**, au chiffre
     * près, et c'est ce qui rend la liste lisible : ce qui a ouvert ces deux cartes est la CIBLE, et
     * jamais la localité du sujet.
     */
    public function test_exactly_these_designation_listeners_compile(): void
    {
        $this->skipWithoutArtifacts();

        $compiler = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($compiler instanceof RiftboundEffectCompiler);

        /** @var array<string, string> $refusedHere */
        $refusedHere = self::DESIGNATION_HERE_LISTENERS;
        foreach ($refusedHere as $cardId => $expected) {
            $compilation = $compiler->compile($cardId);

            self::assertFalse($compilation->isExecutable, $cardId);
            self::assertSame($expected, $compilation->refusal?->value . ':' . $compilation->detail, $cardId);
        }

        $heard = [];
        foreach ($this->wholeCorpus() as $cardId) {
            $compilation = $compiler->compile($cardId);
            if (!$compilation->isExecutable) {
                continue;
            }

            $listeners = [...$compiler->listeners($cardId), ...$compiler->effectTextListeners($cardId)];
            foreach ($listeners as $listener) {
                if ($listener->listensTo(GameEvent::GainsAttackerDesignation)
                    || $listener->listensTo(GameEvent::GainsDefenderDesignation)) {
                    $heard[] = $cardId;
                }
            }
        }

        sort($heard);

        self::assertSame(
            self::DESIGNATION_LISTENERS_THAT_COMPILE,
            $heard,
            '466.2.c.3 — les auditeurs des deux désignations ont bougé, mesurez-les '
            . '(`#les-designations-ont-deux-auditeurs`)',
        );
    }

    /**
     * <a id="ici-sans-carte"></a>
     * **359.3.f.1 — AUCUN effet de CARTE ne dit « *here* », et ce test le tient sur le corpus.**
     *
     * `RiftboundTargetChoice::satisfiable()` répond « cette carte de la main est-elle jouable ? » et
     * ne passe **aucune source** à `legalFor()` — ce qui est exact, une carte en main n'ayant ni
     * instance sur le Board ni Location (108.7). Un « *here* » y serait donc sans référent, et
     * `legalFor()` `#source-introuvable` n'admettrait aucune candidate : la carte serait
     * **injouable pour toujours** sous un motif qui se lit comme transitoire (`no_legal_choice`).
     *
     * **Ce silence-là n'existe pas, et il est mesuré plutôt que promis** : les 106
     * `is_at_my_battlefield` du corpus vivent tous dans une **capacité** — `triggered` 73, `static`
     * 29 (jamais compilée), `activated` 2, plus 3 en section 136 —, et `compile()`
     * `#une-capacite` n'accumule les pas d'aucune des trois. Une capacité, elle, a une source sur
     * le Board (377.3.a.1, 383.2.c.1), donc son « *here* » a toujours un référent.
     *
     * Le jour où une carte porterait un `here` dans son propre effet de Play, ce test rougira —
     * et ce qu'il faudra écrire est nommé : la Location de la 355.2 choisie à l'étape 2 est la
     * seule chose qui pourrait tenir lieu de source pour un permanent.
     */
    public function test_no_card_effect_carries_a_here_requirement(): void
    {
        $this->skipWithoutArtifacts();

        $compiler = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($compiler instanceof RiftboundEffectCompiler);

        $offenders = [];
        foreach ($this->wholeCorpus() as $cardId) {
            foreach ($compiler->compile($cardId)->effect?->targetRequirements() ?? [] as $requirement) {
                if ($requirement->atSourceLocation) {
                    $offenders[] = $cardId;
                }
            }
        }

        self::assertSame([], $offenders, '359.3.f.1 — un « here » sans source (`#ici-sans-carte`)');
    }

    /**
     * **702.2.b — `Fae Dragon` est la SEULE écoutante de `buff_spent`, et elle NE BOUGE PAS. DATÉ.**
     *
     * <a id="buff-spent-ne-bouge-rien"></a>
     * ## L'écart au cadrage de la task-26, mesuré plutôt que supposé
     *
     * Le dossier annonçait qu'elle « *retourne au refus* » quand `buff_spent` gagnerait son
     * émetteur, et la mesure du 2026-08-25 dit qu'**elle n'en est jamais sortie** : elle est refusée
     * sous `targeting_effect: buff:determiner:up_to` — l'autre capacité de la carte, celle qui
     * *pose* un compteur (355.13, `RiftboundEffectCompilerTest` `#buff-sans-carte`) — et le
     * compilateur y bute **avant** d'avoir à juger son déclenchement.
     *
     * C'est la différence entre les trois émetteurs précédents et celui-ci : le cas 1 de
     * `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action` ne rend jouable qu'une carte dont le déclencheur inerte est le
     * **seul** obstacle. `Fae Dragon` en a deux, donc la levée de l'inertie ne déplace rien — ni
     * cette carte, ni le compte des refus, ni les deux listes de corpus. Un émetteur peut donc
     * naître **sans qu'aucun chiffre ne bouge**, et c'est ce que ce test affirme.
     *
     * **Ce qui a bougé est ailleurs et se lit d'un cran plus bas** : `buff_spent` a quitté
     * `UnemittedEvent` pour `GameEvent`, donc `inertTriggers` ne pourrait plus le porter le jour où
     * l'autre obstacle tomberait. Les deux assertions sont là pour rougir dans ce sens-là.
     */
    public function test_the_only_buff_spent_listener_does_not_move(): void
    {
        $this->skipWithoutArtifacts();

        $compiler = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($compiler instanceof RiftboundEffectCompiler);

        // `Fae Dragon` (sfd-101-221) — « *when you spend a buff, create a Gold* », et par ailleurs
        // « *buff up to 4 friendly units* », qui est ce qui la retient.
        $compilation = $compiler->compile('sfd-101-221');

        // **⚠️ ET ELLE NE BUTE PLUS SUR RIEN DEPUIS LE 2026-09-16 (task-132)** : « *buff up to 4
        // friendly units* » est un MAXIMUM sur la contrainte (355.13), donc la carte compile. Ce
        // que ce test affirme n'a pas bougé d'un mot — `buff_spent` a son émetteur, donc il ne
        // peut plus rendre cette capacité inerte —, et la moitié « voici ce qui la retient » est
        // remplacée par son contraire : plus rien ne la retient.
        self::assertTrue($compilation->isExecutable, '355.13 — « up to 4 » se lit depuis la task-132');
        self::assertSame([], $compilation->inertTriggers, '702.2.b — `buff_spent` a son émetteur');

        // La moitié qui a réellement changé : le fait est CRIÉ, donc il n'a plus de verdict.
        self::assertSame(GameEvent::BuffSpent, GameEvent::emitted('buff_spent'));
        self::assertNull(UnemittedEvent::of('buff_spent'));
    }

    /**
     * **442 / 827 — le handler `empower` est ÉCRIT et INATTEIGNABLE depuis le corpus. DATÉ.**
     *
     * <a id="empower-sans-carte"></a>
     * ## Le quatrième « écrit et inatteignable » du dossier, et il a des OREILLES
     *
     * `discard` (task-19, 7b), `buff` (task-23, tranche 3) et `spend_buff` (task-26) sont nés sans
     * qu'aucune carte ne les atteigne. Celui-ci non plus — **67 cartes** portent un nœud `empower`
     * et **aucune n'entre** —, mais pour une raison qui n'est celle d'aucun des trois : elles sont
     * refusées **plus tôt**, pas plus profond.
     *
     * Mesuré le 2026-08-27 : **54** butaient sur la restriction d'usage de leur capacité activée
     * (`activated:use_restriction`, 377.2.b), et les 13 autres sur un mot-clef, un déclencheur ou un
     * nœud. Le motif `unsupported_effect: empower` vaut donc **zéro** avant cette tranche comme
     * après, ce que la couverture publie et que ce test verrouille sur deux cartes réelles.
     *
     * <a id="la-tranche-2-a-deplace-le-motif-sans-ouvrir-la-carte"></a>
     * **⚠️ ET LA TRANCHE 2 A OUVERT `use_restriction` SANS QU'AUCUNE CARTE N'ENTRE**, ce que la
     * dernière phrase de ce docblock annonçait comme la condition de sa rougeur. Elle a rougi, et
     * le résultat est plus intéressant que prévu : les 54 tombent **plus profond** au lieu d'entrer
     * — `Rhaast, Darkin Scythe` sur son `costModifier` (404.2), et la grande majorité des autres
     * sur leur Dependent Ability `[Empowered]` (828.1.b.1, `unsupported_ability: static` +23).
     * Le compte de ce fichier reste donc **zéro**, et sa prochaine rougeur sera la tranche 3.
     *
     * **Et dix cartes ÉCOUTENT le cri** (828.1.d, `GameEvent::BecameEmpowered` `#dix-oreilles`),
     * ce qui n'était arrivé à aucun des trois précédents : leur déclencheur n'était même pas
     * *inerte* au sens du cas 1 de `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action`, puisque leur carte tombait
     * avant qu'on lui pose la question. C'est le cas de `Fae Dragon` (`#buff-spent-ne-bouge-rien`)
     * répété dix fois.
     *
     * <a id="la-102-la-rendue-atteignable"></a>
     * **⚠️ ET LA TASK-102 L'A RENDUE ATTEIGNABLE, PAR LE COÛT ET NON PAR L'EFFET.** Ce test a rougi
     * le 2026-09-08, et le chemin n'est aucun de ceux que ce docblock annonçait : ce n'est pas le
     * `static` de la 828.1.b.1 qui s'est ouvert, c'est la 443 qui a reçu son geste. Six cartes du
     * corpus écrivent « *Disempower me, …:* » comme coût d'une SECONDE capacité, donc leur carte
     * compile désormais — et la première, dont l'`effectId: empower` était refusé avec elle, entre
     * du même coup. `Soul's Reflection` (ven-151-166) en est l'exemple, et son `empower` est le
     * PREMIER occupant réel du handler écrit par la task-41.
     *
     * <a id="la-106-a-ferme-la-derniere-porte"></a>
     * **⚠️ ET LA TASK-106 A OUVERT LA SECONDE, PAR LE COÛT ELLE AUSSI.** `Rhaast, Darkin Scythe`
     * (ven-001-166) était la dernière refusée de ce test, et sur son `costModifier` (404.2, « *cette
     * capacité coûte [3] de moins si vous contrôlez 4 runes ou moins* ») : une remise imprimée sur
     * une activation est la 356.4.a, donc elle se lit et se chiffre au site unique du Total Cost.
     * Sa carte compile, et son `empower` est un occupant de plus du handler de la task-41.
     *
     * Ce qui n'a **pas** bougé est le `static` de la 828.1.b.1, qui attend toujours son chantier.
     * Ce test rougira donc à nouveau le jour où celui-là s'ouvrira, et c'est toujours son rôle.
     */
    public function test_the_empower_handler_is_written_and_reachable_from_the_corpus(): void
    {
        $this->skipWithoutArtifacts();

        $compiler = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($compiler instanceof RiftboundEffectCompiler);

        // `Rhaast, Darkin Scythe` (ven-001-166) — un `[Empower]` dont l'effet est `empower this`,
        // et dont la remise conditionnelle est lue depuis la task-106
        // (`#la-106-a-ferme-la-derniere-porte`).
        $keyword = $compiler->compile('ven-001-166');
        self::assertTrue($keyword->isExecutable, '356.4.a — la remise imprimée est lue, donc la carte compile');
        self::assertNull($keyword->refusal);

        // `Soul's Reflection` (ven-151-166) — une des dix écoutantes de `became_empowered`, et
        // depuis la task-102 le PREMIER occupant réel du handler `empower` : son coût
        // « *Disempower me* » compile (443), donc sa carte compile, donc son `effectId: empower`
        // est enfin exécuté (`#la-102-la-rendue-atteignable`).
        $listener = $compiler->compile('ven-151-166');
        self::assertTrue($listener->isExecutable, '443 — le coût compile, donc la carte compile');
        self::assertSame([], $listener->inertTriggers, '442.2.a — le cri a son émetteur');

        // La moitié qui a réellement changé : le fait est CRIÉ, donc il n'a plus de verdict.
        self::assertSame(GameEvent::BecameEmpowered, GameEvent::emitted('became_empowered'));
        self::assertNull(UnemittedEvent::of('became_empowered'));
    }

    /**
     * **440.2.b.1 — un pas de BRANCHE qui choisirait une case est refusé par son nom** (task-98),
     * et ce test est là parce qu'une **mesure** l'a trouvé, pas un test.
     *
     * `Trapping Grounds` (unl-217-219) dit « *When you conquer here, if you assigned 3 or more
     * excess damage, play a 1 [M] Bird unit token* ». La charge utile d'un fait (schéma 1.42) a
     * rendu sa condition lisible, donc sa création de token est devenue atteignable — et c'est une
     * **UNITÉ**, dont la case est une question (440.2.b.1). Or `execute()` s'arrête devant un pas
     * qui suspend ; `branch()` ne s'arrête devant rien, et l'exécuteur **lève**. Trente parties
     * `Vi Champion Deck / Fiora Champion Deck` ont planté au premier Conquer.
     *
     * Le refus rejoint les deux que `branchSteps()` posait déjà pour la même raison de structure :
     * une suspension porte **UN rang** (schéma 1.15), pas un chemin
     * ({@see RiftboundEffectCompiler} `#une-branche-ne-choisit-pas-de-case`).
     *
     * **Ce qui le lèvera est une suspension qui sache nommer un pas de branche**, c'est-à-dire une
     * clef composite là où le moteur n'a qu'un entier — le même chantier que le `choose` dans une
     * main et que le regard sur un deck, qui attendent au même endroit depuis la task-83.
     */
    public function test_a_branch_step_that_would_choose_a_location_is_refused_by_name(): void
    {
        $this->skipWithoutArtifacts();

        $compiler = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($compiler instanceof RiftboundEffectCompiler);

        // **Levé pour `Trapping Grounds` par la task-170** : « *if you assigned 3 or more excess
        // damage* » est désormais RELEVÉ dans la Condition (383.2.a.1, `TriggerEventConditionShape`
        // `#lexcedent-assigne`), donc son token n'est plus un pas de branche. Le refus reste écrit
        // (`#une-branche-ne-choisit-pas-de-case`) et n'a plus d'occupant au corpus.
        $compilation = $compiler->compile('unl-217-219');
        self::assertTrue($compilation->isExecutable, 'rule 383.2.a.1');
    }

    /**
     * **383.3.a.3 — ce qu'un « *you may* » NU ne fait PLUS refuser, et ce qu'il fait encore
     * refuser** (task-83).
     *
     * <a id="optional-somme-close"></a>
     * L'enveloppe compile désormais en **pas MARQUÉ** dont l'exécution se décide en résolution, donc
     * ce que ce tableau compte a changé de nature : ce ne sont plus des « you may » refusés, ce sont
     * des `optional` dont le CONTENU (ou, pour deux lignes, la FORME) reste hors du moteur. Le
     * compte tombe de **51 à 44** sur les deux tranches, et les sept cartes qui sortent ENTRENT.
     *
     * **La clef porte la FAMILLE** : un `play` sans handler est un `unsupported_effect`, une
     * enveloppe qui produirait deux arrêts un `unsupported_node`. Ne compter qu'une famille en
     * aurait caché quatorze lignes.
     *
     * **Ce test reste DATÉ** : il rougit le jour où une carte entre, où une ligne apparaît, ou où un
     * handler d'effet interne fait tomber une de ces cartes plus profond — les trois sont des
     * mouvements voulus, et chacun demande de relire ce tableau plutôt que de le corriger.
     *
     * **Il a rougi une fois de plus le 2026-09-12 (task-107)**, du premier des trois mouvements :
     * `unsupported_field:optional:channel` disparaît parce que la carte ENTRE.
     */
    public function test_the_bare_you_may_splits_into_named_lines_that_sum_to_the_old_count(): void
    {
        $this->skipWithoutArtifacts();

        $compiler = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($compiler instanceof RiftboundEffectCompiler);

        $tally = [];
        $counted = 0;
        foreach ($this->wholeCorpus() as $cardId) {
            $compilation = $compiler->compile($cardId);

            if ($compilation->isExecutable) {
                continue;
            }

            $detail = (string) $compilation->detail;
            if (!str_starts_with($detail, 'optional')) {
                continue;
            }

            // **La FAMILLE est dans la clef depuis la task-83**, et il le fallait : un « you may »
            // qui n'entre pas porte désormais le refus de ce qu'il enveloppe (383.3.a.3), donc
            // `optional:play:spell` est un `unsupported_effect` — c'est la FORME qui bloque — et
            // `optional:discard:suspends` un `unsupported_node` — c'est l'ENVELOPPE qui bloque.
            // Ne compter qu'une famille en aurait caché quatorze.
            $line = $compilation->refusal?->value . ':' . $detail;

            $tally[$line] = ($tally[$line] ?? 0) + 1;
            ++$counted;
        }

        ksort($tally);

        self::assertSame([
            // **383.3.a.3 le 2026-09-06 (task-83)** : le « you may » NU n'est plus un refus — il
            // compile en pas MARQUÉ, dont l'exécution se décide en résolution. Ce qui reste ici
            // est ce que l'enveloppe CONTIENT et que le moteur ne sait pas faire, plus DEUX
            // lignes qui refusent l'enveloppe elle-même (`:suspends`).
            // **428 (task-94)** — le handler `banish` existe, donc les deux cartes qui butaient
            // sur `unsupported_effect:optional:banish` tombent une couche plus bas : celle-ci sur
            // le cri de la 355.8 (aucune cible légale n'est offerte tant que rien n'est jouable),
            // l'autre sur un refus qui n'est plus dans un `optional`.
            // **+3 le 2026-09-07 (task-98)** : les trois `Virtuoso` (« *When you play a spell, if
            // you spent [4] or more, you may banish it* ») butaient sur leur CONDITION
            // (`conditional:comparison`) ; la charge utile d'un fait (schéma 1.42) la rend lisible,
            // donc leur refus descend d'un cran, sur la cible de l'`optional` qu'elles enveloppent.
            // **task-125** — l'enveloppe préfixe désormais le détail de TOUT effet interne, et
            // pas du seul `play` : ces lignes disent enfin quel chantier rouvrirait la carte.
            // **task-158** — `Baited Hook` entre (`PoolSelection` `#une-borne-de-might`) ; `Wild Claw`
            // descend d'un cran, sur l'`[Empower]` de sa source.
            // **task-200** — `Lightning Rush` ENTRE (`#choisir-puis-piocher`, le reste au Trash) :
            // `targeting_effect:optional:choose:filter:no_type` (1) disparaît.
            // **task-199** — trois lignes sortent : `Ocean Drake` (« *non-Dragon* », `TargetRequirement`
            // `#sans-ce-tag`) ENTRE ; `Kharox` (« *you may do this:* », un Reflexive Trigger, CardAst 2.174)
            // ENTRE ; `Wild Claw` quitte l'enveloppe — son « *do this* » est un Reflexive Trigger dont la
            // branche bute sur son « *it* » (`empower:determiner:self`), hors de ce recensement.
            // **task-166** — `Tail-Cloaked Matriarch` descend d'un cran : son Trash se désigne
            // (`#la-seconde-designation`), et c'est le `play` de la carte liée qui bloque.
            // **355.8 (task-87)** — les deux `Blade Dancer` : le cri de la 355.8 les fait
            // tomber une couche plus bas, sur le « *you may exhaust me* » qu'elles enveloppent.
            // task-135 — `Tornado Warrior` (ven-099-166) entre dans ce recensement parce que sa
            // déclenchée compile enfin (`origin: facedown`, 420.1.a) : son « *you may empower
            // something here* » décrit une population par sa seule Location (355.10.b) et sans
            // aucune classification, donc le refus tombe une couche plus bas que le `disempower`
            // retardé que le cadrage annonçait.
            // `targeting_effect:optional:exhaust:determiner:self` (2) a disparu le 2026-10-01 (task-170) :
            // `Blade Dancer` ×2 — « *you may exhaust me AND pay [A]* » est UN coût de base optionnel
            // (`RiftboundEffectCompiler` `#le-may-porte-les-deux-couts`), et elle ENTRE.
            // Task-101 : `Ambessa, Fated Blade` est refusée PLUS PROFOND depuis que son `kill`
            // borné compile — son `move` optionnel n'est plus un refus de ciblage.
            // `targeting_effect:optional:modifier:filter:controllerRef` (1) a disparu le 2026-10-07
            // (task-187) : `Abandoned Hall` ENTRE — le joueur que la capacité nomme la contrôle
            // (190.6.c), donc « *a unit they control here* » est une population amie
            // (`ChooserControlsShape` `#ils-controlent`).
            // **−2 le 2026-09-29 (task-161)** : `Azir, Sovereign` ×2 entre — « *any number* » se
            // lit (`TargetRequirement` `#nimporte-quel-nombre`).
            // **−1 le 2026-10-06 (task-183)** : `Evelynn, Entrancing` (unl-141-219) entre — « *at a
            // different location* » se lit (`TargetRequirement` `#ailleurs-que-la-source`) et « *to my
            // battlefield* » est la Location de la source (359.3.f.1).
            // **355.9.b (task-132)** — « *another* » se lit désormais, et les deux lignes qui le
            // portaient n'ont pas disparu de la même façon : les deux `ready` sont refusés PLUS
            // PROFOND (une population sans TYPE), et `Ocean Drake` — dont la task-122 avait fait
            // descendre le refus d'un cran sur son « *you may return* » — n'a plus de motif du
            // tout, sa carte étant entrée.
                    // −1 le 2026-09-24 (task-155) : `Zenith Blade` entre — « *that enemy unit's
                    // battlefield* » désigne la cible du stun (CardAst 2.164, 448.1).
                    // **−2 le 2026-09-06 (task-83 T2)** : les deux destinations DÉRIVÉES que la task-73
            // avait nommées non écrites compilent — « *to here* » (359.3.f.1, la Location de la
            // source) et « *to base* » sur une cible AMIE (740.1.a) —, donc `Blitzcrank` et
            // `Reaver's Row` cessent de buter là.
            // **−3 le 2026-09-15 (task-125)** : `Imposing Challenger`, `Irresistible Faefolk` et
            // `Loyal Pup` ENTRENT — un `move` optionnel pose ses deux questions au même rang
            // (383.3.a.3 puis 451.1) et les deux destinations DÉRIVÉES se lisent du plateau.
            // Ce qui reste est `Vex, Mocking` ×2, dont le lieu est celui de l'unité STUNNED :
            // ni `PendingTrigger` ni `ChainItem` ne la portent jusqu'à la résolution.
            // **+1 le 2026-09-15 (task-127)** : `Veiled Temple` (sfd-221-221) butait sur
            // `conditional:matches_filter` — « *If it's an Equipment* », un TAG sur la cible que
            // le `ready` a désignée (150.2) —, donc son « you may » n'était pas atteint. Il l'est,
            // et ce qu'il contient est `detach` (436), un effet sans handler.
            // **−1 le 2026-09-29 (task-164)** : `Veiled Temple` ENTRE — le `detach` a son handler.
            // **task-188** — une carte de Radiance (Set partiel) dont le « you may » laisse du texte non lu.
            // **task-210 → task-211** — la ligne `unsupported_effect:optional:play:from:unrecorded` de `Clocktower Guardian`
            // disparaît : le rang du Banish retient la carte (`EffectExecutor` `#le-rang-retient-la-bannie`), et la carte ENTRE.
            // **task-188** — une carte de Radiance : un `reveal` dont un champ n'est pas lu. La ligne disparaît le
            // 2026-10-10 (task-213) : `Trifarian Captain` ENTRE — « *reveal from among them* » et les deux plafonds de coût
            // se lisent.
            // 420.3 (task-88) — les DOUZE cartes qui restaient sous un `optional:play` nu se
            // lisent en trois lignes nommées, et cinq de plus sont entrées : ce qui reste dehors
            // est un SORT (⚖️ n°1, la pile de continuations), un lot RÉVÉLÉ (425) et une zone que
            // la grammaire n'a pas enregistrée.
            // **−4 le 2026-09-16 (task-136)** : les QUATRE cartes du lot RÉVÉLÉ entrent —
            // `Rek'Sai` ×2, `Void Burrower` et `Void Rush`. Le regard, la prise et « *the rest* »
            // compilent en UN pas, parce que le « you may » de tête les enveloppe tous les trois
            // ({@see \App\Plugin\Riftbound\Game\Effect\PoolSelection} `#un-seul-rang`). La
            // ligne disparaît de cette somme et le refus reste écrit, sans occupant.
            // **−1 le 2026-09-29 (task-164)** : `Rell, Magnetic` ENTRE — la main par défaut (420.1.a).
            // **−3 le 2026-09-29 (task-161)** : un sort se joue en résolution (`PlayCard`
            // `#un-sort-joue-en-resolution`) — les deux `Kai'Sa, Evolutionary` ENTRENT, et `Fizz,
            // Trickster` bute hors de l'enveloppe, sur sa capacité retardée (`delayed:scope:none`).
            // **+1 le 2026-09-25 (task-159)** : `Brush` (unl-t03) butait sur sa passive « *units here* »
            // des deux camps (`static:target:each:any`), lue depuis ; elle bute sur son « *you may
            // replace* ».
            // `unsupported_effect:optional:replace` a disparu le 2026-10-05 (task-179) : `Brush` se rend
            // à la carte qu'il a remplacée (439.7.b, `ExecutableEffect` `#replace`) et ENTRE.
            // **−1 le 2026-09-25 (task-159)** : `Hallowed Tomb` ENTRE — la Champion Zone est une
            // destination (108.3.c.1) et le « *you may* » de sa branche se pose au rang du
            // `conditional` (`RiftboundEffectCompiler` `#le-you-may-dune-branche`).
            // `unsupported_effect:optional:sequence` a disparu le 2026-09-24 (task-155) : `Tideturner`
            // échange deux places en un pas (`EffectStep` `#echanger-avec-la-source`, 421.1).
            // `unsupported_field:optional:attach` a disparu le 2026-10-01 (task-169) : `Relentless Pursuit`
            // attache un Equipment DÉCRIT au rang lié (`#attacher-un-equipment-decrit`) et ENTRE.
            // **−1 le 2026-09-12 (task-107)** : `Startipped Peak` (« *you may channel 1 rune
            // exhausted* ») quitte cette somme et ENTRE. **−1 le 2026-09-24 (task-155)** :
            // `Whirlwind` (« *each player may return a unit* ») aussi — le « *may* » est celui de
            // chaque siège (`EffectStep` `#chaque-siege-peut`), et la ligne disparaît.
            // **−8 le 2026-09-07 (task-99 T2)** : les HUIT cartes de « *look at the top N, you may
            // reveal one from among them and draw it, then recycle the rest* » compilent en DEUX
            // pas, par une COMPOSITION des arrêts de la 383.3.a.3 et de la 437.1
            // ({@see RiftboundEffectCompiler} `#regarder-et-prendre`). Cinq ENTRENT ; les trois
            // autres butent plus profond, chacune sous son propre nom — deux sur le `conditional`
            // d'`Ivern` (`event_occurred:reveal`) et une sur le plafond de coût de `Fate Weaver`
            // (`reveal:filter:statComparisons`).
            // **Les DEUX seules lignes qui refusent l'ENVELOPPE**, et toutes deux pour une raison
            // de structure : une suspension porte UN rang (schéma 1.15), donc un « you may »
            // dont le pas s'arrête déjà pour sa propre question (une main, 423.1.a ; une case,
            // 451.1) n'a nulle part où écrire le second arrêt.
            // **+2 le 2026-09-07 (task-98)** : les deux `Sivir, Ambitious` (« *if you assigned 5 or
            // more excess damage, you may deal THAT MUCH* ») passent leur `event_qualifier`
            // (466.2.c) et leur comparaison (467.2.c.4), et butent sur le montant LIÉ à celle-ci —
            // un `chosen_amount` que rien ne relie au nombre mesuré, nommé hors périmètre.
            // **−2 le 2026-10-01 (task-170)** : « *that much* » est le montant comparé (CardAst,
            // `AstAssembler::thatMuchIsTheComparedAmount()`), lu sur le fait (`DerivedAmount`
            // `#le-nombre-du-fait`) ; les deux ENTRENT, et la ligne disparaît.
            // **+1 le 2026-10-06 (task-188)** : une carte de Radiance (Set partiel) entre dans la ligne.
            // **−3 le 2026-10-09 (task-208)** : `Deceiver` ×3 ENTRE — « *you may discard 1 and exhaust me* » est UN coût
            // de base composé (CardAst 2.178, `RiftboundEffectCompiler` `#you-may-discard`) ; reste la carte de Radiance.
            // **−1 le 2026-10-10 (task-215)** : `Ruined Monastery` ENTRE — « *you may discard 1 and channel 1 rune
            // exhausted* » est un oui à la finalisation puis la défausse (`#discard-puis-la-suite`) ; la ligne disparaît.
            // **task-188** — trois cartes de Radiance (Set partiel, sans règlement publié) dont le
            // « you may » enveloppe un effet que la grammaire ne lit pas encore (`unresolved`).
            // **−2 le 2026-10-09 (task-211)** : `Piltovan Guidebot` et `Lulu, Whimsical` ENTRENT — « *you may have <X>'s base
            // Might become …* » est le `set_trait` de `Dragon Form` ; reste une carte de Radiance.
            // **−1 le 2026-10-10 (task-215)** : `Black Market` ENTRE — « *Each player may use this ability once on their
            // turn* » est une condition d'usage (CardAst 2.184 `byEachPlayer`/`onOwnTurn`) ; la ligne disparaît.
            // **task-125** — `:suspends` perd `move` : deux questions au même rang sont
            // SÉQUENTIELLES, donc rien n'est niché dans rien. `unl-133-219` bute désormais plus
            // profond, sur le `determiner: self` de son propre `stun`.
        ], $tally, '383.3.a.3 — les lignes nommées (task-200 : `Lightning Rush` est sortie), et pas un `optional` nu qui survivrait');

        // 51 → 46 avec la task-83, et c'est le SECOND mouvement de ce compteur qui descende —
        // le premier (task-78) faisait disparaître un nœud, celui-ci fait entrer des CARTES : le
        // « you may » NU compile, donc les cinq cartes dont il était le seul obstacle sortent du
        // compte. `unl-021-219` entre en jouable ; les quatre autres en exécutables.
        //
        // **41 → 45 avec la task-95, et une REMONTÉE de ce compteur est ici une bonne nouvelle** :
        // les quatre entrantes sont `Ivern, Nurturer` (unl-051-219, unl-051a-219) et
        // `Ornn, Blacksmith` (sfd-058-221, sfd-058a-221), dont la Condition composée (383.2.a)
        // était le PREMIER obstacle et qui butent maintenant sur ce que leur « you may » enveloppe
        // — « *you may reveal a unit from among them and draw it* ». Une carte qui descend d'une
        // couche entre dans ce compte au lieu d'en sortir, et c'est exactement ce que le docblock
        // annonçait : « un handler qui fait tomber une carte plus profond » demande de RELIRE ce
        // tableau, pas de le corriger.
        //
        // **46 → 51 avec la task-98, et c'est la MÊME bonne nouvelle une seconde fois** : les cinq
        // entrantes sont les trois `Virtuoso` et les deux `Sivir, Ambitious`, dont la CONDITION
        // (« *if you spent [4] or more* », « *if you assigned 5 or more excess damage* ») était le
        // premier obstacle. La charge utile d'un fait (schéma 1.42) la rend lisible, donc elles
        // descendent sur ce que leur « you may » enveloppe — une cible pour les trois premières,
        // un montant LIÉ à la comparaison pour les deux autres.
        // **−8 le 2026-09-07 (task-99 T2)** : les huit `optional:reveal` quittent cette somme
        // entièrement. Cinq compilent, et les trois autres butent SOUS l'enveloppe — donc plus
        // aucune n'est un « you may » refusé. C'est la première fois que ce compteur descend parce
        // qu'une famille est ÉCRITE plutôt que parce qu'elle a changé de nom.
        // **42 → 43 le 2026-09-15 (task-122)** : `Ocean Drake` descend d'une couche — sa
        // permission accordée (355.2.b) était le PREMIER obstacle, et elle bute désormais sur
        // le « *you may return a non-Dragon unit* » qu'elle enveloppe. Une carte qui descend
        // entre dans ce compte au lieu d'en sortir.
        // **43 → 39 le 2026-09-15 (task-125)** : QUATRE cartes quittent cette somme, et pour deux
        // raisons distinctes qu'il faut lire séparément — trois ENTRENT (`Imposing Challenger`,
        // `Irresistible Faefolk`, `Loyal Pup`), et `unl-133-219` descend SOUS l'enveloppe, son
        // refus n'étant plus un `optional:` du tout. Ce qui reste sous `optional:move` est
        // `Vex, Mocking` ×2, nommé par sa destination plutôt que par un `optional:move` muet.
        // **39 → 40 le 2026-09-15 (task-127)** : `Veiled Temple` DESCEND d'une couche et entre
        // donc dans ce compte, comme `Ocean Drake` l'a fait à la task-122 — son premier obstacle
        // était le `conditional:matches_filter` au-dessus de l'enveloppe, et ce qu'elle bute
        // maintenant est le `detach` (436) que son « you may » contient.
        // **40 → 39 le 2026-09-15 (task-129)** : `Guardian of the Passage` ENTRE — « *you may
        // return a unit or gear from your trash to your hand* » est un `place_in_zone` (124), et
        // c'était le seul occupant d'`optional:return:from:trash`. La ligne qui la remplace dans
        // la table est un AUTRE `return` optionnel, qui bute désormais sur sa DESTINATION : la
        // Champion Zone (108.3.e) n'est pas une des quatre du vocabulaire fermé, donc son refus
        // change de nom sans changer de camp.
        // **39 → 38 le 2026-09-16 (task-132)** : `Ocean Drake` ENTRE — son « *you may return
        // **another** unit* » portait la dernière `optional:return:filter:excludes`, et
        // « *another* » est désormais une exclusion lue (355.9.b). Les deux `optional:ready:
        // filter:excludes` restent dans la table et changent de NOM : ce qui les retient est une
        // population sans TYPE, un refus plus profond et donc plus juste.
        // **38 → 39 le 2026-09-16 (task-135)** : `Tornado Warrior` ARRIVE dans cette table sans
        // en sortir personne — sa déclenchée compile enfin (`origin: facedown`, 420.1.a), donc son
        // « *you may empower something here* » devient LE premier refus de la carte. Une table qui
        // grandit d'une carte entrée une couche plus haut est le mouvement inverse des dix lignes
        // ci-dessus, et il est aussi mesuré qu'elles.
        // **39 → 35 le 2026-09-16 (task-136)** : les QUATRE cartes d'un lot RÉVÉLÉ ENTRENT —
        // `Rek'Sai` ×2, `Void Burrower` et `Void Rush`. C'est la seconde fois qu'une ligne entière
        // de cette table disparaît d'un coup (la première est la task-99), et pour la même raison :
        // un idiome du règlement lu en ENTIER plutôt que nœud par nœud.
        // **35 → 33 le 2026-09-16 (task-138)** : les TROIS `optional:banish:determiner:self`
        // ENTRENT — « *you may banish **it*** » vise l'objet que le FAIT nommait (383.4.a), que le
        // schéma 1.52 fait voyager jusqu'à la résolution —, et `Abandoned Hall` ARRIVE d'une
        // couche plus haut : son `role: any_player` compile désormais, donc son premier refus est
        // la population que sa cible décrit relativement au siège du fait
        // (`optional:modifier:filter:controllerRef`). −3 + 1.
        // **33 → 34 le 2026-09-23 (task-148)** : `Evelynn, Entrancing` ARRIVE d'une couche plus
        // haut — son `[Backline]` (826) se lit, donc son premier refus est la destination « *to a
        // different location* » de son « *you may move* ».
        // **34 → 32 le 2026-09-24 (task-154 T1)** : les DEUX `Miss Fortune, Captain` ENTRENT —
        // « *ready something else that's exhausted* » se borne par l'ÉTAT (416.1, 355.9.a), donc
        // `optional:ready:filter:no_type` n'a plus d'occupant.
        // **29 → 27 le 2026-09-24 (task-157)** : les DEUX `Akali, Deadly Weapon` ENTRENT — « *a unit
        // at a battlefield I moved to or from* » se borne aux Locations du FAIT (421.1), donc
        // `optional:deal_damage:zone:battlefield` n'a plus d'occupant.
        // **27 → 25 le 2026-09-29 (task-161)** : les DEUX `Azir, Sovereign` ENTRENT — « *any number* »
        // se lit (355.13), donc `optional:move:determiner:any` n'a plus d'occupant.
        // **25 → 22 le 2026-09-29 (task-161)** : `optional:play:spell` n'a plus d'occupant — les deux
        // `Kai'Sa` entrent, `Fizz` sort de l'enveloppe.
        // **18 → 14 le 2026-10-01 (task-170)** : `Blade Dancer` ×2 (un coût de base composé) et `Sivir,
        // Ambitious` ×2 (« *that much* ») ENTRENT.
        // **17 → 16 le 2026-10-06 (task-183)** : `Evelynn, Entrancing` ENTRE (« *at a different location* »).
        // **16 → 15 le 2026-10-07 (task-187)** : `Abandoned Hall` ENTRE (190.6.c).
        // **15 → 14 le 2026-10-08 (task-196)** : `Noxian Demolitionist` ENTRE (`TargetCostBound`
        // `#sous-la-might-de-la-source`).
        // **14 → 13 le 2026-10-08 (task-198)** : `Tornado Warrior` ENTRE (« *something here* », `#quelque-chose-ici`).
        // **13 → 10 le 2026-10-08 (task-199)** : `Ocean Drake` et `Kharox` ENTRENT, `Wild Claw` quitte l'enveloppe.
        // **10 → 9 le 2026-10-08 (task-200)** : `Lightning Rush` ENTRE (`#choisir-puis-piocher`).
        // **9 → 6 le 2026-10-09 (task-208)** : `Deceiver` ×3 ENTRE (un coût de base composé qui défausse).
        // **6 → 7 le 2026-10-09 (task-210)** : `Clocktower Guardian` (task-211) descend dans l'enveloppe — son Banish du
        // dessus du deck se lit, et le « *You may play it* » qui suit bute sur une origine non désignée.
        // **3 → 1 le 2026-10-10 (task-215)** : `Ruined Monastery` et `Black Market` ENTRENT.
        self::assertSame(0, $counted, 'la somme est CLOSE : 0 depuis que Transpositionist entre (task-218, −1), 1 depuis que Ruined Monastery et Black Market entrent (task-215, −2), 3 depuis que Trifarian Captain entre (task-213, −1), 4 depuis que Clocktower Guardian, Piltovan Guidebot et Lulu entrent (task-211, −3), 7 depuis que Clocktower Guardian descend dans l\'enveloppe (task-210, +1), 6 depuis que Deceiver entre (task-208, −3), 9 depuis que Lightning Rush entre (task-200, −1), 10 depuis qu\'Ocean Drake et Kharox entrent et que Wild Claw quitte l\'enveloppe (task-199, −3), 13 depuis que Tornado Warrior entre (task-198, −1), 14 depuis que Noxian Demolitionist entre (task-196, −1), 15 depuis qu\'Abandoned Hall entre (task-187, −1), 16 depuis qu\'Evelynn entre (task-183, −1), 17 depuis que Vex écoute le lieu de son Stun (task-181, −2), 19 depuis que Radiance entre (task-188, +6) : 41 après la task-94, 45 depuis que la Condition composée (383.2.a) fait descendre Ivern et Ornn d\'une couche (task-95), 46 depuis que le `choose` d\'un JOUEUR compile et fait descendre Kharox d\'une couche (task-97), 51 depuis que la charge utile d\'un fait (task-98) fait descendre les trois Virtuoso et les deux Sivir, 43 depuis que « *look at the top N, you may reveal one and draw it* » compile (task-99), 42 depuis que « *channel 1 rune exhausted* » compile (task-107), 43 depuis que « *you may play me to an open battlefield* » compile (task-122), 39 depuis qu\'un `move` optionnel pose ses deux questions au même rang (task-125), 40 depuis que le filtre sur un objet LIÉ fait descendre `Veiled Temple` d\'une couche (task-127), 39 depuis qu\'un « *you may return … from your trash* » compile (task-129), 38 depuis que « *another* » est une exclusion lue (task-132), 39 depuis qu\'une carte cachée compile sa déclenchée (task-135), 35 depuis qu\'un lot regardé se choisit (task-136), 33 depuis que l\'objet du FAIT est un antécédent lisible (task-138), 34 depuis que `[Backline]` se lit et fait descendre Evelynn d\'une couche (task-148), 32 depuis que « *something … exhausted* » se borne par l\'état (task-154), 31 depuis que chaque siège peut rendre une unité, 29 depuis qu\'un « *you may* » couvre une séquence (task-155), 27 depuis qu\'une cible se borne aux Locations du fait (task-157), 28 depuis que la passive des deux camps fait descendre `Brush` d\'une couche, 27 depuis que `Hallowed Tomb` entre (task-159), 25 depuis que « *any number* » se lit (task-161), 22 depuis qu\'un sort se joue en résolution (task-161), 21 depuis que `detach` a son handler, 20 depuis qu\'une carte désignée sans zone se cherche en main (task-164), 19 depuis qu\'une désignation au Trash se lit (task-166), 18 depuis qu\'un Equipment décrit s\'attache au rang lié (task-169), 14 depuis que Blade Dancer et Sivir entrent (task-170), 13 depuis que Brush se rend à la carte qu\'il a remplacée (task-179) — 19 depuis Radiance');
    }

    /**
     * **355.10.b — « at a battlefield » est une RESTRICTION, et une unité à la Base n'y répond pas.**
     *
     * ```
     * 355.10.b. […] "Kill a unit at a battlefield" targets a unit, but not a battlefield, because
     *           the units are targets and "at a battlefield" is a restriction.
     * ```
     *
     * La moitié qui manque à `#ou-est-l-unite`, et elle vaut son test : sans elle, rien ne dirait
     * que la liste plus courte vient de la règle plutôt que d'un balayage qui aurait oublié une
     * zone. `Final Spark` (« Deal 3 to a unit », sans restriction) est le témoin — il s'ouvre dans
     * les deux cas, donc les deux autres se taisent bien pour une raison de règle et pas parce que
     * la Base ne serait pas fouillée. **Le témoin a de la compagnie depuis le 2026-08-25** : les
     * trois `modifier` de la tranche 2 s'ouvrent eux aussi sur une unité de Base, et le test
     * l'affirme dans les deux sens plutôt que dans un seul.
     */
    /**
     * **149.2 / 359.2.d — un Gear a UNE Location, et c'est une destination, pas un choix.**
     *
     * <a id="une-location-et-pas-zero"></a>
     * La distinction que ce test tient est celle que `RiftboundTurnActions::playActionId()` écrivait
     * déjà en prose — « *« cette carte n'entre nulle part » et « elle entre à la Base » sont deux
     * choses différentes* » — et que `locationsFor()` contredisait en rangeant le Gear du côté du
     * sort (`RiftboundPlayableCards` `#le-gear-a-change-de-cote`). Les trois réponses, sur le même
     * plateau :
     *
     * | | ce que la règle en dit | `locations()` |
     * |---|---|---|
     * | une unité | 359.2.c, la Location choisie | **2** — la Base et le Battlefield contrôlé |
     * | un **Gear** | 359.2.d, la Base du joueur | **1** — la Base, seule |
     * | un sort | 359.3.d, le Trash | **0** — il n'entre nulle part |
     *
     * **Le coût de se tromper n'est pas théorique** : le glissé main → Base compose
     * `play:{instance}:base` (`public/js/session/drag.js`), donc un Gear à zéro Location aurait été
     * lâchable et refusé (`action_not_offered`) — la « carte cliquable et refusée » que
     * `RiftboundSeatOffer` `#filtre` existe pour empêcher.
     */
    public function test_a_gear_is_offered_at_the_base_and_nowhere_else(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([
            self::A_PLAYABLE_GEAR,
            'ogn-175-298',        // Shipyard Skulker — le témoin unité
            'ogn-114-298',        // Progress Day — le témoin sort (`A_SPELL` n'est pas exécutable)
        ], runes: 12, runeCardId: self::MIND_RUNE);
        $board->setBattlefields([new Battlefield(
            new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield),
        )]);
        $board->battlefieldAt(0)->setController(0);
        $board->battlefieldAt(0)->units->add(
            new CardInstance('p0:garrison:0', 'ogn-175-298', 0, 0, ZoneId::Battlefield),
        );

        $locations = [];
        foreach ($this->playables()->of($board, 0, $this->base($board)) as $play) {
            $locations[$play->cardId] = array_map(
                static fn (PlayLocation $where): string => $where->id(),
                $play->locations(),
            );
        }

        self::assertSame(['base'], $locations[self::A_PLAYABLE_GEAR] ?? null, '149.2 : la Base, seule');
        self::assertSame(['base', 'battlefield:0'], $locations['ogn-175-298'] ?? null, '355.2.a : une unité choisit');
        self::assertSame([], $locations['ogn-114-298'] ?? null, '359.3.d : un sort n’entre nulle part');
    }

    /**
     * **359.2.c avant 359.2.d — `Patched Porobot` est `unit` ET `gear`, et la règle tranche par
     * l'ordre de ses propres alinéas.**
     *
     * <a id="la-seule-unite-gear"></a>
     * C'est **la seule carte du corpus** à porter les deux classifications (mesuré : 1 sur 1 180),
     * et les deux règles qui la concernent disent « *Non-Unit Gear* » en toutes lettres — la 359.2.d
     * pour l'entrée, la 149.3 pour le rappel. Les deux lecteurs de `RiftboundPlayableCards`
     * demandent donc `unit` **d'abord** ; les écrire dans l'autre sens ferait entrer cette carte
     * prête et sans choix de Location, deux fautes pour un `in_array` inversé.
     *
     * <a id="son-texte-compile-depuis-la-84"></a>
     * **⚠️ CE TEST A CHANGÉ DE FORME LE 2026-09-06, ET C'EST SA PROPRE PRÉDICTION QUI S'EST
     * RÉALISÉE.** Il lisait le **verdict** — « elle est refusée par son TEXTE et non par sa sorte de
     * Chain Item » — et il annonçait : « *le jour où son texte compilera, elle choisira sa Location
     * comme n'importe quelle unité* ». La task-84 a écrit le compte d'une condition d'existence
     * (355.9), donc son « *if you control 3 or more other gear* » **compile**, et la carte est
     * offerte.
     *
     * Ce qui est affirmé ici est donc la version **forte** de la même chose : elle n'est plus
     * refusée du tout, et les Locations qu'elle propose sont celles d'une **UNITÉ** (355.2.a, la
     * Base et les Battlefields) et non celle d'un Gear (149.2, la Base seule). Un `in_array`
     * inversé la ferait entrer prête et sans choix, et ce test le verrait toujours — il le voit
     * mieux, parce qu'il compare une liste au lieu d'une couche de refus.
     */
    public function test_the_only_unit_gear_of_the_corpus_goes_through_the_unit_branch(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([self::THE_UNIT_GEAR], runes: 12, runeCardId: self::MIND_RUNE);
        $board->setBattlefields([new Battlefield(
            new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield),
        )]);
        // 355.2.a — un Battlefield n'est une Location d'entrée que si ce siège le CONTRÔLE (190.2),
        // et le contrôle vient d'une garnison : le montage est celui de
        // `test_a_gear_is_offered_at_the_base_and_nowhere_else()`, à la carte près.
        $board->battlefieldAt(0)->setController(0);
        $board->battlefieldAt(0)->units->add(
            new CardInstance('p0:garrison:0', 'ogn-175-298', 0, 0, ZoneId::Battlefield),
        );

        $playable = $this->playables()->of($board, 0, $this->base($board));

        self::assertCount(1, $playable, 'son texte compile depuis la task-84 (`#son-texte-compile-depuis-la-84`)');
        self::assertSame(self::THE_UNIT_GEAR, $playable[0]->cardId);
        self::assertSame(
            ['base', 'battlefield:0'],
            array_map(static fn (PlayLocation $where): string => $where->id(), $playable[0]->locations()),
            '359.2.c passe avant la 359.2.d : elle est lue comme une UNITÉ (355.2.a) et jamais comme '
            .'un Gear, qui n’entrerait qu’à la Base (149.2)',
        );
    }

    /**
     * **Ce que le Gear apporte au corpus, et ce qu'il ne débloque PAS — daté du 2026-08-26.**
     *
     * <a id="les-gear-refuses"></a>
     * Vingt-quatre Gear entrent (`PLAYABLE` `#vingt-quatre-gear`) et **quatre-vingt-huit restent
     * refusés par leur texte**. Ce test en verrouille deux familles nommées, parce que ce sont les
     * deux que le cadrage de la task-38 posait comme questions :
     *
     * - **`[Quick-Draw]` (819) est OFFERT depuis la task-61 T2**, et le contre-exemple a changé de
     *   côté sans changer de critère : la 819.1 en fait un mot-clef Permissive **et** un Triggered
     *   Ability keyword, donc il ajoute quelque chose à la résolution — il n'est plus *ignoré*, il
     *   est **appliqué**. Quatre Gear le portent, **trois** compilent (`Spinning Axe` tombe plus
     *   profond, sur un Power sans domaine) et **un seul** est payable sur ce plateau de runes
     *   Mind ;
     * - **aucun Gear à `[Reaction]` n'est exécutable**, mesuré : **vingt-quatre** en impriment un
     *   (les douze « Seals » et douze autres) et les vingt-quatre sont refusées ailleurs. La
     *   mécanique, elle, est écrite et partagée — la 813.3.a fait passer un Gear `[Reaction]` par le
     *   **même** énumérateur que tout le reste (`RiftboundTurnActions` `#un-seul-emetteur`), donc
     *   c'est une carte qui manque et pas une ligne de code.
     *
     * Le test est **daté** : le jour où l'une de ces formes s'ouvre, il rougit — la stance de
     * `RiftboundEffectCompilerTest` `#buff-sans-carte`.
     */
    public function test_these_gear_families_are_still_refused(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([
            self::A_QUICK_DRAW_GEAR,
            self::A_REACTION_GEAR,
            self::A_PLAYABLE_GEAR,   // le témoin, sans quoi « tout Gear est refusé » passerait
        ], runes: 12, runeCardId: self::MIND_RUNE);

        $verdicts = $this->playables()->verdicts($board, 0, $this->base($board));
        $why = [];
        foreach ($verdicts['unplayable'] as $card) {
            $why[$card->instanceId] = [$card->reason, $card->detail];
        }

        self::assertArrayNotHasKey(
            'p0:'.self::A_QUICK_DRAW_GEAR.':0',
            $why,
            '819.1 — le mot-clef est APPLIQUÉ depuis la task-61 T2, donc plus aucun verdict pour lui',
        );
        self::assertArrayHasKey(
            'p0:'.self::A_REACTION_GEAR.':1',
            $why,
            '813.1 sur un Gear : refusé, mais pas par sa permission',
        );
        self::assertNotSame(
            'unsupported_keyword',
            $why['p0:'.self::A_REACTION_GEAR.':1'][0],
            'le `[Reaction]` n’est pas ce qui la retient',
        );

        self::assertSame(
            [self::A_QUICK_DRAW_GEAR, self::A_PLAYABLE_GEAR],
            array_map(static fn (object $c): string => $c->cardId, $verdicts['plays']),
            'le témoin reste offert, et le Quick-Draw le rejoint (819.1.c)',
        );
    }

    /**
     * **355.9.a.1 — « kill a gear » et « kill a unit » ne visent pas le même objet, et la question
     * ne se POSAIT PAS avant le 2026-08-26.**
     *
     * <a id="le-type-decide-enfin"></a>
     * C'est le point que le cadrage de la task-38 demandait de **vérifier** plutôt que d'écrire, et
     * la vérification vaut plus que sa réponse : `TargetRequirement::$cardTypeIds` existe depuis la
     * task-16 et `RiftboundTargetView::admits()` le lit depuis le même jour — mais **aucun Gear ne
     * pouvait être sur le Board**, donc la branche n'avait jamais été exercée par autre chose
     * qu'une unité. Elle l'est ici pour la première fois.
     *
     * ```
     * 355.9.a.1. "Unit," "gear," and "rune" refer to objects on the Board unless specified otherwise.
     * ```
     *
     * **Le corpus distingue réellement les deux**, mesuré sur les artefacts : **9** cartes portent
     * un `kill` à `cardTypeIds: ["gear"]` (`Thermo Beam`, `Acceptable Losses`, `Salvage`…), **22** un
     * `kill` à `["unit"]` (`Cull the Weak`…), et **une** les deux (`Decree of Unity`, ven-131-166).
     * Ce n'est donc pas une distinction théorique : c'est une phrase que trente-deux cartes écrivent.
     *
     * **Les deux sens sont affirmés**, parce qu'un seul se satisferait d'un filtre cassé : un
     * `["unit"]` qui verrait le gear ferait tuer un équipement par un sort qui n'en parle pas, et un
     * `["gear"]` qui ne le verrait pas rendrait les neuf cartes injouables (355.8) le jour où elles
     * compileront.
     */
    public function test_a_gear_on_the_board_is_a_target_for_a_gear_clause_and_not_for_a_unit_one(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([], runes: 0);
        $board->player(0)->base->add(
            new CardInstance('p0:gear:0', self::A_PLAYABLE_GEAR, 0, 0, ZoneId::Base),
        );
        $board->player(0)->base->add(
            new CardInstance('p0:unit:0', 'ogn-175-298', 0, 0, ZoneId::Base),
        );

        $targets = static::getContainer()->get(RiftboundTargetView::class);
        \assert($targets instanceof RiftboundTargetView);

        $named = static fn (string ...$cardTypeIds): array => array_map(
            static fn (array $card): string => (string) $card['instanceId'],
            $targets->legalFor($board, 0, new TargetRequirement(array_values($cardTypeIds))),
        );

        self::assertSame(['p0:unit:0'], $named('unit'), '355.9.a.1 : « a unit » ne voit pas le gear');
        self::assertSame(['p0:gear:0'], $named('gear'), '« a gear » ne voit que lui');
        self::assertSame(
            ['p0:gear:0', 'p0:unit:0'],
            $named('gear', 'unit'),
            'et « a gear or unit » (Decree of Unity, ven-131-166) voit les deux',
        );
    }

    public function test_a_base_unit_does_not_satisfy_an_at_a_battlefield_clause(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding($this->wholeCorpus(), runes: 12, runeCardId: self::MIND_RUNE);
        $board->player(0)->base->add(
            new CardInstance('p0:target-dummy', self::PLAY_EFFECT_UNIT, 0, 0, ZoneId::Base),
        );

        $found = array_map(
            static fn (object $card): string => $card->cardId,
            $this->playables()->of($board, 0, $this->base($board)),
        );

        // 355.9.a.1 — « unit » veut dire « sur le Board », donc la Base compte pour une clause sans
        // restriction de zone.
        self::assertContains('ogs-022-024', $found, 'Final Spark : « Deal 3 to a unit », sans zone');

        // 355.10.b — et elle ne compte PAS pour ceux qui exigent un battlefield.
        foreach (self::AT_A_BATTLEFIELD_SPELLS as $atABattlefield) {
            self::assertNotContains($atABattlefield, $found, $atABattlefield . ' : « at a battlefield »');
        }

        // 355.9.a.1 — et elle compte pour les autres, ce qui est l'autre moitié de la mesure : les
        // trois `modifier` de la tranche 2 disent « *a unit* » sans zone, donc une unité à la Base
        // est une cible légale. Sans cette moitié, le test dirait « la Base ne satisfait rien ».
        foreach (array_diff(self::TARGETED_SPELLS, self::AT_A_BATTLEFIELD_SPELLS) as $anywhere) {
            self::assertContains($anywhere, $found, $anywhere . ' : « a unit », sans zone');
        }
    }

    /**
     * **383.4.a — `Cloud Drake` est jouable, et sa capacité ne s'exécute PAS en résolvant.**
     *
     * Le contrôle que la liste seule ne fait pas : elle dit qu'il est offert, pas *avec quoi*. Une
     * Play Effect s'exécute quand sa condition est remplie (383.3), jamais quand la carte résout —
     * les additionner ferait piocher deux fois pour une seule ligne de texte.
     */
    public function test_a_unit_with_a_play_effect_is_offered_with_nothing_to_execute(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([self::PLAY_EFFECT_UNIT], runes: 12, runeCardId: self::MIND_RUNE);
        $playable = $this->playables()->of($board, 0, $this->base($board));

        self::assertCount(1, $playable);
        self::assertSame(ChainItemKind::Permanent, $playable[0]->kind);
        self::assertNull($playable[0]->effect, 'rule 383.3 : sa capacité n’est pas un effet de résolution');
    }

    /**
     * 358.2 — sans assez de runes, la carte n'est pas offerte du tout.
     *
     * C'est « payable ≠ payé » vu depuis l'énumération : la question posée ici n'est pas *comment*
     * payer mais *si* un paiement existe.
     */
    public function test_a_unit_nothing_can_pay_for_is_not_offered(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding(['ogn-142-298'], runes: 3);

        self::assertSame([], $this->playables()->of($board, 0, $this->base($board)), '9 Energy, trois runes');
    }

    /**
     * **Chaque `continue` du cascade porte son nom** — demande de Raulnet (2026-08-16, session 20 :
     * « je ne peux pas jouer `Overzealous Fan` et rien ne me dit pourquoi »).
     *
     * Les quatre couches sont éprouvées sur la MÊME main, ce qui est la moitié de l'épreuve : une
     * carte n'est pas écartée « en général » mais à un endroit précis du Process of Play, et servir
     * la mauvaise couche enverrait le joueur attendre un tour qui ne changera rien.
     *
     * `Overzealous Fan` est la carte de la demande, et son motif est le mot exact que
     * `riftbound:effects:coverage` compte : `targeting_effect (move:filter:namedConditions:
     * is_attacker)` depuis le 2026-09-06. Le traduire ici en produirait un second, qui divergerait.
     *
     * **Son motif a CHANGÉ DEUX FOIS et ce test l'a vu les deux fois** (`#elle-a-change-de-motif`,
     * `#et-la-81-la-fait-descendre-encore`) : `unemitted_event (gains_defender_designation)` jusqu'à
     * la task-40, `unsupported_node (cost_gated:optional:kill)` jusqu'à la task-81. C'est exactement
     * ce qu'on attend d'un test qui verrouille un identifiant servi — un refus qui devient plus
     * profond doit faire rougir quelque chose, sans quoi l'écran publierait un motif que le moteur
     * ne rend plus.
     */
    public function test_every_card_the_cascade_drops_says_which_layer_dropped_it(): void
    {
        $this->skipWithoutArtifacts();

        // Trois runes : de quoi payer Shipyard Skulker (3 Energy) et pas Mountain Drake (9).
        $board = $this->boardHolding([
            'ogn-175-298',    // jouable — le témoin, sans quoi « tout est refusé » passerait
            self::REFUSED_BY_TARGETING,
            'ogn-142-298',    // Mountain Drake, 9 Energy
            self::A_RUNE,     // 351 — ni permanent ni sort, donc aucune sorte de Chain Item
        ], runes: 3);

        $verdicts = $this->playables()->verdicts($board, 0, $this->base($board));
        $why = [];
        foreach ($verdicts['unplayable'] as $card) {
            $why[$card->instanceId] = [$card->layer->value, $card->reason, $card->detail];
        }

        self::assertSame([
            // 133.8.a — un TAG du corpus sur une clause de CIBLAGE se lit depuis la task-160 ; « *another
            // friendly Mech* » ne nomme aucun TYPE, et c'est ce qui la retient (`#la-troisieme-porteuse`).
            // task-228 — `Neeko, Blending In` : sa passive conditionnée n'est pas lue (`static:condition:unresolved`,
            // task-221), et c'est le compilateur qui retient la carte.
            'p0:'.self::REFUSED_BY_TARGETING.':1' => [
                'not_executable',
                'unsupported_ability',
                'static:condition:unresolved',
            ],
            'p0:ogn-142-298:2' => ['not_payable', 'cost_not_payable', null],
            // 148.2 — le `detail` porte TOUTES les classifications, `RiftboundHandView::typeIds()`
            // rendant les cardTypes ET les superTypes. `basic` est celui d'une rune de base (164),
            // et c'est ce même mélange qui laissait `TOKEN_TYPE` trancher les deux cartes du corpus
            // sans aucun cardType (`unl-t04`, `unl-t08`) — un piège que la task-38 a dû relire avant
            // d'ajouter une branche à `kindOf()`.
            'p0:'.self::A_RUNE.':3' => ['not_from_hand', 'not_playable_from_hand', 'rune,basic'],
        ], $why);

        self::assertCount(1, $verdicts['plays'], 'le témoin reste offert');
    }

    /**
     * **355.8 — « rien à viser » est une couche à part, et elle s'ouvrira demain.**
     *
     * La distinction est celle que `UnplayableReason` `#homonymes` défend : un sort ciblé sur un
     * plateau vide n'est pas une carte que le moteur ignore, c'est une carte qui n'a rien à viser —
     * et l'annoncer sous `not_executable` ferait renoncer à une carte que la première unité posée
     * rendrait jouable.
     */
    public function test_a_targeted_spell_on_an_empty_board_is_dropped_at_the_choice_layer(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([self::TARGETED_SPELL], runes: 12);
        $verdicts = $this->playables()->verdicts($board, 0, $this->base($board));

        self::assertSame([], $verdicts['plays']);
        self::assertCount(1, $verdicts['unplayable']);
        self::assertSame('no_legal_choice', $verdicts['unplayable'][0]->layer->value);
        self::assertSame('no_legal_target', $verdicts['unplayable'][0]->reason);
        self::assertSame('355.8', $verdicts['unplayable'][0]->rule);
    }

    /**
     * **135.2.e.6.c — le Power d'une carte bi-domaine est LISIBLE, et payé dans l'un ou l'autre.**
     *
     * Avant la task-163, `CardCost::isRepresentable()` refusait les 41 bi-domaines à Power non nul
     * du corpus et cette carte tombait sous `cost_not_representable`. La 135.2.e.6.c tranche ce que
     * la donnée normalisée ne disait pas : sur douze runes **Fury**, `Icathian Rain` (Fury / Mind)
     * est payable, et son seul refus restant est celui de sa cible (355.8, plateau vide). Aucune
     * carte imprimée n'a plus de coût illisible — `CostNotRepresentable` ne naît plus que d'une
     * addition « un de chaque » (`CardCost` `#plus`), sans occupant.
     */
    public function test_a_bi_domain_power_is_read_either_domain_and_no_longer_unreadable(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([self::BI_DOMAIN_CARD], runes: 12);
        $verdicts = $this->playables()->verdicts($board, 0, $this->base($board));

        self::assertCount(1, $verdicts['unplayable']);
        self::assertSame('no_legal_target', $verdicts['unplayable'][0]->reason);
        self::assertSame('355.8', $verdicts['unplayable'][0]->rule);
    }

    /**
     * **Le coût du « pourquoi » est celui de la MAIN, jamais celui du corpus.**
     *
     * Une réponse par carte tenue et pas une de plus : c'est ce qui borne le travail d'une requête
     * de `state`. Le passage boucle sur `RiftboundHandView::describe()`, donc sur la main, et
     * `RiftboundCardAstReader` mémorise par identifiant — un corpus de 1 180 artefacts n'est jamais
     * parcouru pour répondre à cette question.
     *
     * L'invariant est plus fort qu'un compte : **plays + unplayable = la main, exactement**. Une
     * carte qui sortirait du cascade sans verdict serait précisément celle dont le joueur ne saurait
     * toujours rien.
     */
    public function test_exactly_one_verdict_per_card_held_and_not_one_more(): void
    {
        $this->skipWithoutArtifacts();

        $hand = ['ogn-175-298', self::REFUSED_BY_TARGETING, 'ogn-142-298', self::A_GEAR, self::TARGETED_SPELL, 'ogn-175-298'];
        $board = $this->boardHolding($hand, runes: 3);

        $verdicts = $this->playables()->verdicts($board, 0, $this->base($board));

        self::assertCount(
            count($hand),
            [...$verdicts['plays'], ...$verdicts['unplayable']],
            'un verdict par carte tenue — deux exemplaires d’une même carte en font deux',
        );
    }

    /**
     * **420.1.a / 108.3.d — le Chosen Champion est offert, et il l'est APRÈS la main.**
     *
     * ```
     * 420.1.a. By default, a player can only Play cards from their hand or their Chosen Champion
     *          zone.
     * ```
     *
     * L'ordre est vérifié et pas seulement la présence : c'est une décision nommée du cadrage de la
     * sous-tranche (`RiftboundPlayableCards` `#deux-origines`), et c'est elle qui fait de la liste
     * d'avant un **préfixe** de celle-ci — donc qui décide de ce que
     * `FirstPlayThenFirstMovePolicy` joue en premier.
     *
     * Les runes sont **Mind** parce que le Power de cette carte l'est (164.2.b) ; six suffisent —
     * cinq épuisées pour l'Energy (164.2.a), une recyclée pour le Power.
     */
    public function test_the_chosen_champion_is_offered_after_the_hand(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding(
            [self::PLAY_EFFECT_UNIT],
            runes: 8,
            // 164.2.b — le champion demande 1 Power **Chaos** depuis le 2026-08-25, et l'unité de
            // la main ne demande que de l'Energy (6, aucun Power), qu'un épuisement donne quel que
            // soit le domaine (164.2.a). Une seule couleur suffit donc aux deux.
            runeCardId: self::CHAOS_RUNE,
            champion: self::EXECUTABLE_CHAMPION,
        );

        $offered = array_map(
            static fn (object $card): string => $card->cardId,
            $this->playables()->of($board, 0, $this->base($board)),
        );

        self::assertSame(
            [self::PLAY_EFFECT_UNIT, self::EXECUTABLE_CHAMPION],
            $offered,
            '420.1.a — la main d’abord, la Champion Zone ensuite',
        );

        $champion = $this->playables()->find($board, 0, $this->base($board), 'p0:champion:0');
        self::assertNotNull($champion);
        self::assertSame(ChainItemKind::Permanent, $champion->kind, '103.3.a.2 — c’est une unité');
        self::assertNotSame([], $champion->locations(), '355.2 — elle choisit où elle entre');
    }

    /**
     * 445 — le même champion, sans de quoi le payer : offert nulle part, et le motif est le COÛT.
     *
     * Ce que ça borne est la cascade elle-même : la Champion Zone n'entre pas par une porte à
     * elle, elle passe par les quatre mêmes refus qu'une carte de la main (`among()`).
     */
    public function test_a_chosen_champion_that_cannot_be_paid_says_so(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([], runes: 0, champion: self::EXECUTABLE_CHAMPION);

        $verdicts = $this->playables()->verdicts($board, 0, $this->base($board));

        self::assertSame([], $verdicts['plays']);
        self::assertCount(1, $verdicts['unplayable']);
        self::assertSame('p0:champion:0', $verdicts['unplayable'][0]->instanceId);
        self::assertSame(UnplayableReason::CostNotPayable->value, $verdicts['unplayable'][0]->reason);
    }

    /**
     * **340.1 — un Chosen Champion que le moteur ne sait pas exécuter n'est JAMAIS offert.**
     *
     * Le garde qui compte : la zone est entrée dans le balayage, donc il fallait vérifier qu'elle y
     * entre **avec** la cascade et pas à côté. Le pool couvre largement — le refus vient du texte,
     * pas du coût.
     */
    public function test_a_chosen_champion_the_engine_cannot_execute_is_never_offered(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([], runes: 12, champion: self::UNEXECUTABLE_CHAMPION);

        $verdicts = $this->playables()->verdicts($board, 0, $this->base($board));

        self::assertSame([], $verdicts['plays']);
        self::assertCount(1, $verdicts['unplayable']);
        self::assertSame(UnplayableLayer::NotExecutable, $verdicts['unplayable'][0]->layer, '340.1');
        self::assertSame('340.1', $verdicts['unplayable'][0]->rule);
    }

    /**
     * Tous les identifiants du corpus, lus dans la base.
     *
     * <a id="faux-balayage"></a>
     * **C'est ce qui manquait pour que le balayage en soit un.** Il tenait `self::PLAYABLE` en main
     * — c'est-à-dire la réponse — donc il ne pouvait rendre qu'un sous-ensemble d'elle-même : il
     * serait devenu rouge si une des neuf avait cessé d'être jouable, et serait resté **vert** si
     * une dixième l'était devenue. C'est exactement le défaut que `#balayage` reproche au test de
     * la task-03, reproduit une couche plus loin. Deux cartes sont effectivement entrées avec les
     * déclenchements, et rien ne l'aurait dit.
     *
     * @return list<string>
     */
    private function wholeCorpus(): array
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        /** @var list<array{originId: string|null}> $rows */
        $rows = $entityManager->createQueryBuilder()
            ->select('c.originId')
            ->from(CardRiftbound::class, 'c')
            ->getQuery()
            ->getArrayResult()
        ;

        $ids = [];
        foreach ($rows as $row) {
            if ($row['originId'] !== null) {
                $ids[] = $row['originId'];
            }
        }

        self::assertGreaterThan(1000, count($ids), 'un corpus tronqué mesurerait autre chose');

        return $ids;
    }

    private function playables(): RiftboundPlayableCards
    {
        $service = static::getContainer()->get(RiftboundPlayableCards::class);
        \assert($service instanceof RiftboundPlayableCards);

        return $service;
    }

    /**
     * @return array{runes: list<array<string, mixed>>, permanents: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>}
     */
    private function base(Boardgame $board): array
    {
        $view = static::getContainer()->get(RiftboundBaseView::class);
        \assert($view instanceof RiftboundBaseView);

        return $view->of($board, 0);
    }

    /**
     * Un plateau où le siège 0 tient ces cartes en main et `$runes` runes prêtes du domaine demandé.
     *
     * **Le domaine n'est pas un détail de montage** : une rune donne 1 Energy à n'importe qui
     * (164.2.a), mais son Recycle ne donne du Power que de SA couleur (164.2.b). Un plateau tout en
     * Fury rend donc `Premonition` (3 Power Mind) injouable pour une raison parfaitement juste, et
     * un balayage qui l'ignorerait mesurerait le plateau au lieu du corpus.
     *
     * @param list<string> $cardIds
     */
    private function boardHolding(
        array $cardIds,
        int $runes = 12,
        string $runeCardId = self::FURY_RUNE,
        ?string $champion = null,
    ): Boardgame {
        $board = Boardgame::newDuel('m-playable', 'Alice', 'Bo', rngSeed: 3);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        foreach ($cardIds as $position => $cardId) {
            $board->player(0)->hand->add(
                new CardInstance(sprintf('p0:%s:%d', $cardId, $position), $cardId, 0, 0, ZoneId::Hand),
            );
        }
        for ($i = 0; $i < $runes; $i++) {
            $board->player(0)->base->add(
                new CardInstance(sprintf('p0:rune:%d', $i), $runeCardId, 0, 0, ZoneId::Base),
            );
        }

        // 108.3.b — la seconde zone d'origine de la 420.1.a. Elle reste VIDE par défaut, ce qui est
        // ce qui garde les deux listes de corpus comparables à celles d'avant la sous-tranche.
        if ($champion !== null) {
            $board->player(0)->championZone->add(
                new CardInstance('p0:champion:0', $champion, 0, 0, ZoneId::ChampionZone),
            );
        }

        return $board;
    }

    /**
     * <a id="somme-close-95"></a>
     * **383.2.a — la SOMME CLOSE des 24 cartes qui butaient sur un sujet composé** (task-95).
     *
     * Elles portaient toutes `trigger_subject_unknown: unrecorded/any` au plafond du backlog, et
     * chacune a bougé — ou n'a PAS bougé, ce qui est aussi un résultat. Le tableau est daté et il
     * rougit dès qu'une entre, dès qu'une ligne change de nom, ou dès qu'un handler en fait tomber
     * une plus profond : les trois sont des mouvements voulus, et chacun demande de RELIRE cette
     * somme plutôt que de la corriger.
     *
     * | Ce qui reste | Pourquoi |
     * |---|---|
     * | `participant` (5) | ⚖️ n°3 — la grammaire l'écrit, `GameEvent::Attached` ne le porte pas : `Attach::perform()` crie l'objet ATTACHÉ en source et **aucun participant**, donc « *to me* » n'a rien à lire |
     * | `alt:0:origin` (4) | 420.1.a — la seconde clause de Teemo vient de `[Hidden]`, que ce moteur ne lit sur aucun événement |
     * | `conditional:event_occurred:reveal` (2) | **le 2026-09-07 (task-99 T2)** : les deux `Ornn` ENTRENT, et les deux `Ivern` descendent encore d'une couche — leur « *you may reveal* » est lu, la condition qui suit (« *if you revealed a Bird…* ») ne l'est pas |
     * | `alt:0:filter.tags` (1) | `Gentle Gemdragon` — un filtre de tags sur un sujet ; **ENTRE depuis la task-182** (`TriggerListener` `#avec-ce-tag`) |
     * | `alt:0:filter.lacksNamedConditions` (2) | `Jayce` — « *a non-token gear* », même famille |
     * | `unrecorded/any` (1) | `Ripper's Bay`, HORS PÉRIMÈTRE nommé : voix passive, un lieu `hand`, et « *that player* » |
     */
    public function test_the_compound_condition_family_sums_to_exactly_these_lines(): void
    {
        $this->skipWithoutArtifacts();

        $compiler = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($compiler instanceof RiftboundEffectCompiler);

        $family = [
            'ogn-121-298', 'ogn-121a-298', 'ogn-164-298', 'ogn-164a-298', 'sfd-049-221',
            'sfd-058-221', 'sfd-058a-221', 'sfd-119-221', 'sfd-119a-221', 'sfd-224-221',
            'sfd-224-star-221', 'sfd-230-221', 'sfd-230-star-221', 'sfd-232-221',
            'sfd-232-star-221', 'unl-051-219', 'unl-051a-219', 'unl-104-219', 'unl-214-219',
            'ven-068-166', 'ven-068a-166', 'ven-135-166', 'ven-135a-166', 'ven-sp4-006',
        ];

        $tally = [];
        foreach ($family as $cardId) {
            $compilation = $compiler->compile($cardId);
            $line = $compilation->isExecutable
                ? 'ENTREE'
                : $compilation->refusal?->value . ':' . (string) $compilation->detail;
            $tally[$line] = ($tally[$line] ?? 0) + 1;
        }

        ksort($tally);

        self::assertSame([
            // `Sett, Brawler` ×5 et `Kennen, Keeper of Balance` ×2 — les seules dont la Condition
            // composée était le SEUL obstacle —, plus les deux `Ornn` depuis la task-99 T2, plus
            // les quatre `Teemo, Strategist` depuis la task-150 : leur compte de `[Hidden]` se lit
            // sur le LOT révélé (811.5, `DerivedAmount` `#le-lot-revele`).
            // … et depuis la task-165, `Aphelios, Exalted` ×3 et `Jax, Unrelenting` ×2 : « *attach an
            // Equipment TO ME* » se lit (`RiftboundEffectCompiler` `#lattache-a-moi`).
            // … et depuis la task-182, `Gentle Gemdragon` : « *another Dragon* » (`#avec-ce-tag`).
            // … et depuis la task-187, `Jayce, Brilliant Inventor` ×2 (« *a non-token gear* »,
            // `TriggerListener` `#sans-cet-etat`) et `Ripper's Bay` (190.6.c, `#ici-ecrit-en-predicat`).
            // … et depuis la task-191, `Ivern, Nurturer` ×2 : « *if you revealed …, do this:* » lit la
            // carte révélée par cette résolution (`ReflexiveTriggerInstruction` `#les-tags-du-revele`).
            'ENTREE' => 24,
        ], $tally, '383.2.a — la somme des 24 est close');
    }

    /**
     * Les artefacts CardAst sont gitignorés : sans eux, aucune carte n'est « sans capacité » — ce
     * qui est le comportement voulu et non un échec (`RiftboundPlayableCards` `#vanilla`).
     */
    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read('ogn-175-298') === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
