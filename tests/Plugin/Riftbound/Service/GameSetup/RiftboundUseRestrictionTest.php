<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Play\ActivationCosts;
use App\Plugin\Riftbound\Game\Play\ActivationRestriction;
use App\Plugin\Riftbound\Game\Play\AmbushPermission;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivation;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatGestures;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTokenIdentity;
use App\Plugin\Riftbound\Service\GameSetup\UnplayableLayer;
use App\Plugin\Riftbound\Service\GameSetup\UnplayableReason;
use PHPUnit\Framework\TestCase;

/**
 * **377.2.b — la condition d'USAGE d'une capacité activée** (task-41, tranche 2).
 *
 * ```
 * 377.2.b.   If an Activated Ability has a condition on "using" or "playing" it, that condition
 *            must be true in order to activate the ability in question.
 * 827.1.c.1. Empower is functionally short for "[Cost]: Empower this. Play only if not Empowered."
 * ```
 *
 * <a id="trois-lecteurs-un-predicat"></a>
 * ## Ce que ce fichier tient, et pourquoi il les tient ENSEMBLE
 *
 * La restriction traverse trois couches — le compilateur la **lit**, l'offre la **confronte** au
 * plateau, le Process of Play la **refuse** — et le seul défaut qu'une tranche comme celle-ci
 * puisse produire est que deux d'entre elles cessent d'être d'accord. Les trois sont donc éprouvées
 * dans le même fichier, contre le même prédicat
 * ({@see ActivationRestriction::satisfiedBy()}), ce que `RiftboundMoveView` `#retenue` demande.
 *
 * Le cycle complet sur le chemin HTTP est ailleurs (`GameSessionEmpowerTest`) : ici on éprouve les
 * pièces, là-bas ce qu'un joueur en voit.
 *
 * <a id="rien-nest-synthetique"></a>
 * ## Tout est mesuré sur le CORPUS, et aucun artefact n'est fabriqué
 *
 * Les cinq formes de `useRestriction` que le corpus écrit sont toutes nommées ici par une carte
 * réelle. C'est la discipline de `docs/CARDAST.md` — « *toujours contre le texte exact du corpus,
 * jamais une paraphrase retapée* » — et elle vaut d'autant plus qu'une restriction est **dépliée
 * par un mot-clef** : un artefact écrit à la main aurait éprouvé la forme qu'on croit, pas celle
 * que la grammaire produit.
 */
final class RiftboundUseRestrictionTest extends TestCase
{
    private const CORPUS = __DIR__.'/../../../../../src/Plugin/Riftbound/Resources/Knowledge/CardAst';

    /** `Kinkou Lifeblade` — « *[Empower] [E]2* » au rang 0, la carte de `GameSessionEmpowerTest`. */
    private const EMPOWER_CARD = 'ven-093-166';

    /**
     * **827.1.c.1 — la forme que le mot-clef déplie est LUE, et elle porte son vocabulaire.**
     *
     * Ce que le compilateur reconnaît n'est pas un nom de mot-clef mais une **forme** :
     * `logical: not` sur `named: is_empowered` d'un sujet `self`. L'assertion porte donc sur la
     * valeur rendue et non sur « ça compile » — une capacité qui compilerait en **perdant** sa
     * restriction serait offerte quand la règle l'interdit, c'est-à-dire le silencieusement-faux
     * que `#tout-ou-rien` refuse.
     */
    public function test_the_empower_keyword_restriction_is_read_from_its_shape(): void
    {
        $this->skipWithoutCorpus();

        $activations = $this->compiler()->activations(self::EMPOWER_CARD, 'p0:src:0');

        self::assertCount(1, $activations, 'rule 827.1 : `Kinkou Lifeblade` porte une capacité activée');
        self::assertSame(
            ActivationRestriction::NotEmpowered,
            $activations[0]->restriction,
            'rule 827.1.c.1 : « *Play only if not Empowered* »',
        );
    }

    /**
     * **827.1.b.1 — et le SUJET de la condition est bien la SOURCE, sur les cinquante.**
     *
     * « *The source game object is not a target of the Empower ability* » : la condition porte sur
     * l'objet qui porte la capacité et sur rien d'autre. Le compilateur le **vérifie** avant de
     * rendre `NotEmpowered` — accepter la négation sans lire son sujet ferait honorer « *si CETTE
     * AUTRE unité n'est pas Empowered* » comme une condition sur soi.
     *
     * Ce test confronte les deux bouts : ce que le compilateur a lu, et ce que l'artefact écrit.
     * Un désaccord dirait que le lecteur s'est relâché, ce qu'aucune autre assertion ne verrait.
     */
    public function test_every_restriction_it_reads_is_a_condition_on_the_source(): void
    {
        $this->skipWithoutCorpus();

        $compiler = $this->compiler();
        $subjects = [];

        foreach ($this->corpusIds() as $cardId) {
            foreach ($compiler->activations($cardId, 'p0:probe:0') as $activation) {
                if ($activation->restriction !== ActivationRestriction::NotEmpowered) {
                    continue;
                }

                $subjects[] = $this->restrictionSubjectOf($cardId, $activation->abilityIndex);
            }
        }

        self::assertNotSame([], $subjects, 'rule 827.1 : le corpus en porte');
        self::assertSame(['self'], array_values(array_unique($subjects)), 'rule 827.1.b.1');
    }

    /**
     * **Aucune forme ne reste refusée au corpus** (377.2.b) — `once_per_turn` se lit depuis la
     * task-165, `event_occurred` depuis la task-170 (`ActivationRestriction` `#un-fait-du-tour`). Le
     * dernier témoin, `Prodigal Explorer`, compile.
     */
    public function test_the_last_corpus_form_now_compiles(): void
    {
        $this->skipWithoutCorpus();

        self::assertTrue($this->compiler()->compile('sfd-199-221')->isExecutable, 'rule 377.2.b');
    }

    /**
     * **⚠️ QUARANTE-ET-UNE des CINQUANTE sont OFFRABLES, et DIX-SEPT CARTES COMPILENT.**
     *
     * Trois chiffres, et il faut les lire ensemble parce qu'aucun ne veut rien dire seul :
     *
     * | Compte | Ce qu'il dit |
     * |---|---|
     * | **50** capacités `[Empower]` au corpus | la restriction que la 827.1.c.1 déplie |
     * | **41** rendues par `activations()` | les autres sont refusées par leur **COÛT** (827.1.c.2) |
     * | **17** cartes exécutables | leur Dependent Ability `[Empowered]` compile (828.1.b.1) |
     *
     * Les **neuf** écartées le sont chacune par son nom — 4 `discard`, 3 `cost_modifier` (404.2),
     * 1 `kill:not_self` et 1 `cost_choice` — donc la tranche 2 ne cachait aucun refus derrière la
     * restriction qu'elle venait d'ouvrir.
     *
     * **Elles étaient QUINZE jusqu'à la task-102**, et les six qui sont entrées portaient toutes le
     * même motif : `activated_cost:power_without_domain`. Le `[A]` de leur coût n'est pas le Power
     * Universal de la 163.2.b mais le symbole de la 135.2.e.5, que la 135.2.e.5.a fait payer « *by
     * Power of any Domain* ' — donc rien n'a été ajouté au moteur de paiement, seulement lu
     * ({@see \App\Plugin\Riftbound\Game\Play\CardCost} `#any-power`).
     *
     * <a id="le-zero-a-rougi"></a>
     * **LE ZÉRO A ROUGI LE 2026-08-27, ET C'ÉTAIT ÉCRIT** : la tranche 2 datait sa troisième ligne
     * — « *il rougira le jour où la tranche 3 ouvrira le `static`* » — et il a rougi ce jour-là,
     * sur les **sept** cartes que l'Empowered Ability laissait enfin passer. **Elles sont DIX
     * depuis la task-82** : `Noxian Emissary` (ven-128-166) créait ses deux Recruits par un
     * `repeat`, que le compilateur déroule désormais (135.2.b) — la neuvième, `Nasus, Ascended`
     * (et sa variante), était entrée à la task-72 sur son seul `gain_point`, et un compte daté se
     * remesure. Les 25 autres restent
     * dehors, chacune sous son nom : `static:empowered:target:each` (3), `:replacement` (2),
     * `:cost_modifier` (1), `grant_keyword:deflect`, `kill:filter:statComparisons` (3),
     * `unsupported_node: choose` — et surtout les 19 dont le `[Empower]` n'est pas
     * offrable, qui butent sur leur coût **avant** d'atteindre leur `[Empowered]`. Le décompte
     * détaillé date du 2026-08-27 et n'a pas été refait : ce que la task-72 remesure est le nombre
     * d'entrantes, pas la répartition de celles qui restent dehors.
     *
     * C'est la stance de `#tranche-1-sans-carte` et de `#buff-sans-carte` lue jusqu'au bout : un
     * garde daté ne se supprime pas quand la date arrive, il se **remesure**.
     */
    public function test_forty_eight_of_the_fifty_are_offerable_and_their_cards_compile(): void
    {
        $this->skipWithoutCorpus();

        $compiler = $this->compiler();
        $offerable = 0;
        $executable = [];

        foreach ($this->corpusIds() as $cardId) {
            foreach ($compiler->activations($cardId, 'p0:probe:0') as $activation) {
                if ($activation->restriction !== ActivationRestriction::NotEmpowered) {
                    continue;
                }

                ++$offerable;

                if ($compiler->compile($cardId)->isExecutable) {
                    $executable[$cardId] = true;
                }
            }
        }

        // **54 depuis la task-188 : Radiance (RAD, Set partiel) et les dix cartes VEN/SFD entrées le 2026-10-06.**
        self::assertSame(54, $this->empowerAbilitiesInTheCorpus(), 'rule 827.1.c.1 : ce que la grammaire écrit');
        // **48 depuis la task-114**, et les QUATRE entrantes le sont encore par leur COÛT : un
        // `[Empower]` payé en DÉFAUSSANT (423) est lu depuis, donc `Mel, Defiant Soul` (ven-110-166,
        // ven-110a-166, ven-188-166) et `Punching Poro` (ven-007-166) cessent d'être refusées avant
        // d'atteindre leur `[Empowered]`. Le compte valait 44 depuis la task-106, dont les trois
        // entrantes l'étaient par une remise imprimée (356.4.a). Un compte daté se **remesure**, il
        // ne se supprime pas — et les DEUX qui restent dehors sont celles dont le coût demande
        // encore autre chose.
        // **49 depuis la task-149** — `Escaped Grayback` (ven-124-166) paie son `[Empower]` en TUANT
        // une unité amie désignée (429.1.a, {@see \App\Plugin\Riftbound\Game\Play\ActivationKill}).
        // **53 depuis la task-188** (Radiance, Set partiel).
        // **54 depuis la task-196** — `Legion Marauder` (ven-074-166) paie son `[Empower]` de l'UNE de deux
        // formes (827.1.c.3, `CardCost` `#lune-ou-lautre-forme`). Il n'en reste plus qu'UNE dehors par son coût.
        self::assertSame(54, $offerable, 'rule 827.1.c.2 : les deux autres sont refusées par leur coût');
        self::assertSame([
            // 391.2 / 479.3.a (task-218) — `Boy Who Shattered Time` ×2 : sa seconde activée (« *Disempower me* ») pose la
            // remise retardée et l'accord d'une déclenchée à la prochaine unité, et la carte compile.
            'rad-139-167',
            'rad-168-167',
            // 356.4.a (task-106) — les TROIS entrantes de cette task, et elles entrent par leur
            // COÛT : « *cette capacité coûte [N] de moins …* » est une remise imprimée sur une
            // activation, refusée en bloc jusque-là et lue depuis.
            'ven-001-166',
            // 423 / 827 (task-114) — les QUATRE entrantes de cette task, et elles entrent par leur
            // COÛT : un `[Empower]` payé en DÉFAUSSANT une carte de la main (357.2, 423.1.a) est
            // lu depuis, donc `Punching Poro` (« *[Empower] — Discard 1* ») et les trois
            // impressions de `Mel, Defiant Soul` (« *[Empower] — Discard a spell* ») cessent d'être
            // refusées avant d'atteindre leur `[Empowered]`.
            'ven-007-166',
            'ven-014-166',
            // 363 (task-118) — `Rage Amplifier`, l'entrante de cette task, et elle n'entre PAS par
            // son coût : son `[Empower]` était offerable depuis toujours (`$offerable` ne bouge
            // pas), c'est sa PASSIVE qui refusait la carte entière — « *Your units have +1 [M]. If
            // I'm [Empowered], they have +2 instead* », lue depuis en deux accords que rien ne peut
            // satisfaire ensemble ({@see \App\Plugin\Riftbound\Service\GameSetup\ConditionalPassiveShape}).
            'ven-018-166',
            // 421.1 (task-157) — `Akali, Deadly Weapon` : son `[Empower]` était offrable, et c'est sa
            // déclenchée qui la retenait — « *a unit at a battlefield I moved to or from* ».
            'ven-021-166',
            'ven-021a-166',
            // 809.2 / 809.3 (task-91) — `Serene Ascetic` : « *[Empowered] I have [Deflect] and
            // [Shield 3]* ». Le second pas compilait déjà (`MightKeyword`) ; le premier attendait
            // que `[Deflect]` ait une famille, et l'a eue.
            'ven-030-166',
            'ven-032-166',
            // <a id="steel-paws-a-attendu-trois-tranches"></a>
            // **`Steel Paws` (ven-043-166) est entrée le 2026-08-29, et pas par cette task-ci** :
            // son `[Empower]` et son Empowered Ability compilaient depuis les tranches 2 et 3 de la
            // task-41, et c'est son `[Deflect]` imprimé qui la retenait — levé par la tranche 2 de
            // la task-42 (809, 356.2.a.2). Un compte daté se **remesure** plutôt que de se
            // supprimer, et ce qu'il mesure ici est qu'une carte peut attendre trois tranches sans
            // qu'aucune ne se soit trompée : chacune a levé l'obstacle qu'elle nommait.
            'ven-043-166',
            // 356.5 / 369.1 (task-195) — `Helm of Suppression` : son `[Empower]` était offrable, et c'est
            // le « *instead* » de son surcoût qui la retenait (`CostModifierShape` `#au-lieu-de`).
            'ven-045-166',
            // 194.1.c (task-72 T1) — `Nasus, Ascended` : « *[Empowered][>] When I conquer, you
            // score 1 point.* » Son `[Empower]` était offrable depuis la task-41 et son Empowered
            // Ability butait sur le seul `gain_point` ; le handler la fait entrer, avec sa variante.
            'ven-046-166',
            'ven-046a-166',
            // 437.1 (task-61 T3) — `predict` compile, donc sa Dependent Ability compile avec lui.
            'ven-047-166',
            'ven-050-166',
            // 443 (task-102) — `Questionable Tome` : son `[Empower]` compilait, et c'est la SECONDE
            // capacité de la carte qui la retenait, « *Disempower me, [E]1, exhaust: draw 1* ».
            // Le geste de la 443 la fait entrer, et c'est la seule entrante de cette task ici.
            'ven-054-166',
            // 828.1.b.1 / 356.4.b (task-195) — `Applied Researchers` : l'enveloppe `[Empowered]` sur une
            // REMISE (`EmpoweredAbility` `#lenveloppe`).
            'ven-055-166',
            'ven-057-166',
            // 426.1 / 370.1.b (task-207) — `Mel, Newly Awakened` ×2 (`EmpoweredAbility` `#deux-populations-sous-lenveloppe`).
            'ven-069-166',
            'ven-069a-166',
            'ven-070-166',
            // 827.1.c.3 / 827.1.c.2 (task-196) — `Legion Marauder` (un coût à deux formes) et `Platewyrm Egg`
            // (son `[Add]` lu sous le statut de sa source, `RiftboundActivatedAdds` `#un-add-au-lieu-de`).
            'ven-074-166',
            'ven-075-166',
            // 359.3.e.14 (task-170) — `Tools of Empire` : son `[Empower]` était offrable, et c'est
            // « *give THAT UNIT +4 instead* » qui la retenait — une liaison qui recopie le seul type
            // de son antécédent (`RiftboundEffectCompiler` `#le-type-qui-departage`).
            'ven-077-166',
            // 431.2 (task-107) — `Baccai Witherclaw` : « *[Empowered] [Deathknell] Channel 2 runes
            // exhausted* ». Son `[Empower]` était offrable et c'est la clause de son `channel` qui
            // la retenait ; la 431.1 nomme l'objet de l'action, donc il n'y avait rien à désigner.
            // Seule entrante de cette task ici.
            'ven-078-166',
            // 479.2 (task-149) — `Dame the Despoiler` : son Empowered Ability POSE sa Might (la
            // couche Trait, schéma 1.59).
            'ven-079-166',
            'ven-084-166',
            'ven-084a-166',
            // 369.1 / 370.1.b (task-197) — `Gangplank, Naval` : son `[Empower]` était offrable, et c'est son
            // Replacement « *that chooses me* » qui la retenait (`EffectExecutor` `#remplacer-ce-qui-me-choisit`).
            'ven-086-166',
            // 440.2 (task-123) — `Hextech Disc` : son `[Empowered]` joue un « *3 [M] Mech unit
            // token* », qu'aucune carte du corpus ne décrit. Elle entre par l'identité SYNTHÉTIQUE
            // du token et non par son coût, ce qui la distingue des sept entrantes ci-dessus.
            'ven-087-166',
            'ven-093-166',
            // 420.3 (task-198) — `Tail-Cloaked Matriarch` : « *choose a unit in your trash … Play it* » se joue
            // depuis la zone de la désignation (`RiftboundEffectCompiler::withDesignatedOrigin()`).
            'ven-104-166',
            'ven-110-166',
            'ven-110a-166',
            // task-199 — `Kharox` : son « *do this* » est un Reflexive Trigger (388.1, CardAst 2.174).
            'ven-114-166',
            'ven-122-166',
            // 429.1.a (task-149) — `Escaped Grayback` : son `[Empower]` se paie en TUANT une unité
            // amie désignée ({@see \App\Plugin\Riftbound\Game\Play\ActivationKill}).
            'ven-124-166',
            // 135.2.b (task-82 T1) — `Noxian Emissary` : son Empowered Ability crée DEUX Recruits,
            // c'est-à-dire un `repeat` autour d'un `create_token`. Le déroulé à la compilation la
            // fait entrer, et le motif `unsupported_node: repeat` a disparu de la liste ci-dessus.
            'ven-128-166',
            // task-199 — `Aurok General` : une population sous l'enveloppe (`EmpoweredAbility`
            // `#une-population-sous-lenveloppe`).
            'ven-130-166',
            // 189 / 457 (task-130) — `Glowstone` : sa capacité à `[Disempower]` fait qu'un joueur
            // DÉSIGNÉ prend le contrôle du gear et le rappelle à SA Base (412.1, 457).
            'ven-133-166',
            // 442.1.c.1 (task-200) — `Kayle, Justified` ×2 : la permission d'être Empowered trois fois.
            'ven-134-166',
            // 355.9.b (task-101) — les trois `Ambessa, Redeemed and Fallen` : leur Empowered
            // Ability tue « *an enemy unit with less Might than me* », donc c'est la BORNE de Might
            // qui les tenait dehors et non leur mot-clef.
            'ven-136-166',
            'ven-136a-166',
            // 304 / 308.1 (task-200) — `Rogue Assassin` ×3 : une suite gardée par le Turn Player.
            'ven-139-166',
            // 828.1.b.1 (task-200) — `Defender of Tomorrow` ×3 : une activée sous l'enveloppe.
            'ven-149-166',
            'ven-181-166',
            'ven-185-166',
            'ven-187-166',
            'ven-188-166',
            'ven-189-166',
            'ven-189-star-166',
            'ven-194-166',
            'ven-194-star-166',
        ], array_keys($executable), 'rule 828.1.b.1 : leur Dependent Ability compile (`#le-zero-a-rougi`)');
    }

    /**
     * **La MÊME fonction répond aux trois lecteurs** (`#trois-lecteurs-un-predicat`).
     *
     * La 827.1.b nomme la **source** et rien d'autre : le plateau que le prédicat reçoit depuis la
     * task-144 (pour la 812.1.c) n'y est pas lu. C'est `AddAbility::stillInPool()` `#encore-la`
     * appliqué une seconde fois (task-33).
     */
    public function test_the_predicate_reads_the_source_and_nothing_else(): void
    {
        $fresh = $this->unit();
        $empowered = $this->unit();
        $empowered->empower();

        self::assertTrue(ActivationRestriction::NotEmpowered->satisfiedBy($this->emptyBoard(), $fresh), 'rule 442.1.a');
        self::assertFalse(ActivationRestriction::NotEmpowered->satisfiedBy($this->emptyBoard(), $empowered), 'rule 827.1.c.1');
        // La règle est rendue par l'enum, le CODE ne l'est pas (`#le-code-est-au-site`) : le
        // recensement des refus n'en reconnaît qu'un littéral, donc le `match` vit au `throw`.
        self::assertSame('827.1.c.1', ActivationRestriction::NotEmpowered->rule());
    }

    /**
     * **Le verdict GRISÉ porte la forme exacte d'`unplayable`** (`RiftboundSeatGestures`
     * `#unavailable`).
     *
     * Le même producteur pour les deux, donc le même vocabulaire : le client imprime l'identifiant
     * sans le traduire, et deux formes pour un même verdict seraient deux choses à tenir d'accord.
     * Ce que ce test ajoute est la **couche** — `restricted` et non `not_now`, parce que la réponse
     * ne change pas au pas suivant (`UnplayableLayer` `#pourquoi-une-sixieme`).
     */
    public function test_a_restricted_activation_is_served_greyed_with_its_reason(): void
    {
        $gestures = (new RiftboundSeatGestures())->of([], [], [$this->restrictedActivation()]);

        self::assertSame([
            'p0:src:0' => [[
                'kind' => 'activate',
                // 377 — la règle du GESTE, la même qu'à l'entrée offerte : c'est ce que ce clic
                // ferait, et `unavailable.rule` porte ce qui l'interdit.
                'rule' => '377',
                'unavailable' => [
                    'layer' => UnplayableLayer::Restricted->value,
                    'reason' => UnplayableReason::AlreadyEmpowered->value,
                    'rule' => '827.1.c.1',
                    'detail' => null,
                ],
                'abilityIndex' => 0,
            ]],
        ], $gestures);
    }

    /**
     * **Une activation rapportée comme restreinte SANS restriction LÈVE**, plutôt que d'inventer un
     * motif.
     *
     * `RiftboundActivations::restrictedOn()` garantit l'invariant ; ce garde est ce qui l'empêche
     * de se relâcher en silence le jour d'un appelant distrait — la stance du `throw` de
     * `kindOf()`, à quelques lignes de là.
     */
    public function test_a_restricted_activation_without_a_restriction_raises(): void
    {
        $this->expectException(\LogicException::class);

        (new RiftboundSeatGestures())->of([], [], [new RiftboundActivation(
            'p0:src:0',
            self::EMPOWER_CARD,
            0,
            new ActivationCosts(new CardCost(2, 0)),
        )]);
    }

    /**
     * **Et `restrictionIsMet()` répond `true` quand il n'y a AUCUNE condition** (`RiftboundActivation`
     * `#la-restriction-est-un-fait-de-carte`).
     *
     * C'est le cas de 192 des 242 capacités activées du corpus, donc le plus fréquent de loin : un
     * `null` qui refuserait retirerait de l'offre toutes les capacités qui n'ont rien à satisfaire.
     */
    public function test_an_activation_without_a_restriction_is_always_met(): void
    {
        $unrestricted = new RiftboundActivation('p0:src:0', self::EMPOWER_CARD, 0, new ActivationCosts(new CardCost(2, 0)));
        $source = $this->unit();
        $source->empower();

        self::assertTrue($unrestricted->restrictionIsMet($this->emptyBoard(), $source), 'aucune condition à satisfaire');
        self::assertFalse($this->restrictedActivation()->restrictionIsMet($this->emptyBoard(), $source), 'rule 827.1.c.1');
    }

    private function restrictedActivation(): RiftboundActivation
    {
        return new RiftboundActivation(
            'p0:src:0',
            self::EMPOWER_CARD,
            0,
            new ActivationCosts(new CardCost(2, 0)),
            restriction: ActivationRestriction::NotEmpowered,
        );
    }

    private function unit(): CardInstance
    {
        return new CardInstance('p0:src:0', self::EMPOWER_CARD, 0, 0, ZoneId::Base);
    }

    /**
     * **Ce que la GRAMMAIRE écrit**, à côté de ce que le compilateur en retient.
     *
     * Compter les deux sépare deux questions qu'un seul chiffre confondrait : « la 827.1.c.1
     * est-elle dépliée ? » (une propriété de l'artefact) et « ce moteur sait-il l'offrir ? » (une
     * propriété du coût). Sans elle, quinze capacités refusées par leur coût se liraient comme
     * quinze restrictions que le compilateur aurait cessé de lire.
     */
    private function empowerAbilitiesInTheCorpus(): int
    {
        $count = 0;

        foreach ($this->corpusIds() as $cardId) {
            /** @var array<string, mixed> $artifact */
            $artifact = json_decode(
                (string) file_get_contents(self::CORPUS.'/'.$cardId.'.json'),
                true,
                512,
                \JSON_THROW_ON_ERROR,
            );

            /** @var list<array<string, mixed>> $abilities */
            $abilities = $artifact['abilities'] ?? [];

            foreach ($abilities as $ability) {
                $conditions = $ability['useRestriction']['condition']['conditions'] ?? null;

                if (is_array($conditions) && ($conditions[0]['conditionId'] ?? null) === 'is_empowered') {
                    ++$count;
                }
            }
        }

        return $count;
    }

    /**
     * Le sujet que l'artefact écrit sous la négation — la seconde moitié de
     * `test_every_restriction_it_reads_is_a_condition_on_the_source()`.
     */
    private function restrictionSubjectOf(string $cardId, int $abilityIndex): string
    {
        /** @var array<string, mixed> $artifact */
        $artifact = json_decode((string) file_get_contents(self::CORPUS.'/'.$cardId.'.json'), true, 512, \JSON_THROW_ON_ERROR);

        /** @var array<string, mixed> $ability */
        $ability = $artifact['abilities'][$abilityIndex];

        /** @var array<string, mixed> $named */
        $named = $ability['useRestriction']['condition']['conditions'][0];

        return (string) ($named['of']['determiner'] ?? 'absent');
    }

    /** @return list<string> */
    private function corpusIds(): array
    {
        return array_map(
            static fn (string $path): string => basename($path, '.json'),
            glob(self::CORPUS.'/*.json') ?: [],
        );
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return new RiftboundEffectCompiler(
            new RiftboundCardAstReader(self::CORPUS),
            new AmbushPermission(),
            new LayersResolver(new DeclaredCharacteristics()),
            new RiftboundTokenIdentity(__DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Cards/cards.normalized.json'),
            new DeclaredCharacteristics(),
        );
    }

    private function skipWithoutCorpus(): void
    {
        if (!is_dir(self::CORPUS) || glob(self::CORPUS.'/*.json') === []) {
            self::markTestSkipped('Artefacts CardAst absents — `riftbound:ast:generate` d’abord.');
        }
    }

    private function emptyBoard(): \App\Plugin\Riftbound\Game\Boardgame
    {
        return \App\Plugin\Riftbound\Game\Boardgame::newDuel('m-use-restriction', 'Alice', 'Bo', rngSeed: 41);
    }
}
