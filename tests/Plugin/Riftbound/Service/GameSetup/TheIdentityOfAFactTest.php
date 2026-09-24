<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Effect\DelayedInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Effect\EffectStep;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Trigger\EventIdentity;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\EffectCompilationRefusal;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Ce que l'IDENTITÉ d'un fait débloque, MESURÉ sur le corpus réel** (task-138, schéma 1.52,
 * ADR 0073).
 *
 * <a id="la-somme-close"></a>
 * ## Les HUIT du cadrage, et le verdict de chacune
 *
 * | Carte | Ce qu'elle lit à la résolution | Verdict |
 * |---|---|---|
 * | `Fiora, Worthy` ×2 (sfd-180-221, sfd-180a-221) | l'objet du fait (`trigger_subject`) | **ENTRENT** |
 * | `Mistfall` (ogn-152-298) | l'objet du fait (`event_param: unit`) | **ENTRE** |
 * | `Valley of Idols` (unl-218-219) | le siège du fait **et** son objet | **ENTRE** |
 * | `Hostile Takeover` (sfd-202-221) | l'objet que le SORT a désigné, depuis une retardée | **ENTRE** |
 * | `Abandoned Hall` (unl-205-219) | une population décrite relativement au siège du fait | refusée, **une couche plus bas** |
 * | `Star Spring` (unl-215-219) | idem, plus un `lacksNamedConditions` non lu | refusée, par son nom |
 * | `The Dreaming Tree` (ogn-292-298) | un ordinal sur un sujet FILTRÉ (383.1, task-75) | refusée, par son nom |
 * | `Guards!` (sfd-154-221) | l'objet d'un pas antérieur qui le **CRÉE** (439.2 + 359.3.e.14) | refusée, par son nom |
 *
 * **Les trois derniers refus ne sont PAS ceux de cette task**, et c'est ce qui les rend lisibles :
 * chacun nomme un chantier qui existait avant elle.
 */
final class TheIdentityOfAFactTest extends KernelTestCase
{
    /**
     * **383.4.a — « *… to ready **it*** » vise l'objet du FAIT, et le pas le DIT.**
     *
     * Les deux écritures de la grammaire — `target_binding: trigger_subject` et
     * `event_param: unit` — produisent le même pas, parce qu'elles décrivent le même objet
     * ({@see RiftboundEffectCompiler} `#deux-ecritures-un-antecedent`).
     */
    public function test_the_two_writings_of_the_events_object_produce_the_same_step(): void
    {
        $this->skipWithoutArtifacts();

        foreach (['sfd-180-221', 'sfd-180a-221', 'ogn-152-298'] as $cardId) {
            // La capacité est DÉCLENCHÉE : elle n'est pas l'effet de la carte, donc elle se compile
            // par son ADRESSE — ce que le détecteur fait en posant l'item (`#ladresse`).
            $compilation = $this->compiler()->compileAt($this->firstAbilityOf($cardId));

            self::assertTrue($compilation->isExecutable, $cardId);

            // 383.3.a — le « *you may pay …* » de TÊTE est le coût de base OPTIONNEL de la
            // capacité, décidé à la finalisation : il est CONSOMMÉ hors de l'effet, donc le rang 0
            // est le `ready` lui-même.
            self::assertNotNull($compilation->optionalBaseCost, $cardId);
            self::assertNotNull($compilation->effect, $cardId);
            $ready = $compilation->effect->steps[0];

            self::assertSame(ExecutableEffect::Ready, $ready->effect, $cardId);
            self::assertTrue($ready->onEventObject, $cardId . ' : « it » est l’objet du fait');
            self::assertNull($ready->boundToStep, $cardId . ' : et pas un rang');
            self::assertNull($ready->requirement, $cardId . ' : aucune question de la 355.8');
        }
    }

    /**
     * **383.4.a — la TROISIÈME écriture, `event_param: object`** (task-151, ⚖️ n°2) : `Pirate's
     * Haven` (« *When you ready a friendly unit, give **it** +1 [M] this turn* », 415) et `Blast
     * Cone` (« *… stun **it*** », l'entrante que le cadrage n'annonçait pas) nomment l'objet du fait
     * par sa fonction, et produisent le même pas que les deux autres écritures.
     */
    public function test_the_third_writing_of_the_events_object_produces_the_same_step(): void
    {
        $this->skipWithoutArtifacts();

        $haven = $this->compiler()->compileAt($this->firstAbilityOf('ogn-143-298'));
        self::assertTrue($haven->isExecutable, 'ogn-143-298');
        self::assertNotNull($haven->effect);
        self::assertTrue($haven->effect->steps[0]->onEventObject, '383.4.a : « it » est l’unité readiée');
        self::assertNull($haven->effect->steps[0]->requirement, 'aucune question de la 355.8');

        $cone = $this->compiler()->compileAt(new EffectAddress('unl-133-219', AbilitySection::RulesText, 1, []));
        self::assertTrue($cone->isExecutable, 'unl-133-219');
        self::assertNotNull($cone->effect);
        $steps = $cone->effect->steps;
        $stun = end($steps);
        self::assertNotFalse($stun);
        self::assertTrue($stun->onEventObject, '383.4.a : « it » est l’unité qui a bougé');
    }

    /**
     * **411.1 — « *When a player plays a unit here, **THEY** may pay [1] to [Buff] it* ».**
     *
     * Deux coordonnées d'un même fait sur un seul texte : le siège qui accomplit (sur la porte de
     * coût, donc la question et le paiement lui reviennent) et l'objet visé (sur le pas débloqué).
     */
    public function test_valley_of_idols_names_both_coordinates_of_the_fact(): void
    {
        $this->skipWithoutArtifacts();

        $compilation = $this->compiler()->compileAt($this->firstAbilityOf('unl-218-219'));

        self::assertTrue($compilation->isExecutable);
        self::assertNotNull($compilation->effect);

        // 383.3.a — le « *they may pay [1]* » est le coût de base OPTIONNEL, décidé à la
        // finalisation ; ce qu'il débloque est le rang 0 de l'effet.
        self::assertNotNull($compilation->optionalBaseCost, '383.3.a : un coût de base optionnel');

        $buff = $compilation->effect->steps[0];

        self::assertSame(ExecutableEffect::Buff, $buff->effect);
        self::assertTrue($buff->onEventObject, '383.4.a : « it » est l’unité qui vient d’être jouée');
        self::assertTrue($buff->byPlayerOfEvent, '411.1 : c’est ce siège-là qui buffe');
    }

    /**
     * **392 — la capacité RETARDÉE vise ce que le SORT a désigné**, et ce n'est pas ce qu'elle
     * surveille.
     *
     * `Hostile Takeover` surveille `ending_step_started` — un fait de phase, qui ne concerne aucun
     * objet — et agit sur l'unité prise au rang 0. Le rang est résolu à l'inscription, où la table
     * de la 355.15 est encore là ({@see \App\Plugin\Riftbound\Game\Delayed\DelayedAbility}
     * `#surveille-et-vise`).
     */
    public function test_hostile_takeover_inscribes_what_its_effect_targets(): void
    {
        $this->skipWithoutArtifacts();

        $compilation = $this->compiler()->compile('sfd-202-221');

        self::assertTrue($compilation->isExecutable, 'sfd-202-221');
        self::assertNotNull($compilation->effect);

        $delayed = null;
        foreach ($compilation->effect->steps as $step) {
            if ($step->effect instanceof DelayedInstruction) {
                $delayed = $step->effect;
            }
        }

        self::assertInstanceOf(DelayedInstruction::class, $delayed);
        self::assertFalse($delayed->bound, '390.2 : elle ne surveille aucun objet, la phase suffit');
        self::assertNull($delayed->watchesStep, 'ce qu’elle surveille est une PHASE');
        self::assertSame(0, $delayed->appliesToStep, '359.3.e.14 : elle VISE l’unité du rang 0');

        // Et ce que son effet exécute lit l'objet que l'item portera (383.4.a) : les deux pas
        // — perdre le contrôle (189) puis rappeler (455) — désignent le même.
        self::assertNotNull($delayed->triggered);
        foreach ($delayed->triggered->steps as $step) {
            self::assertTrue($step->onEventObject, 'l’effet retardé vise ce que l’entrée porte');
        }
    }

    /**
     * **La somme close des QUATRE qui restent dehors, chacune sous un nom qui dit son chantier.**
     *
     * Aucune des quatre ne porte plus `role:any_player` : ce rôle COMPILE
     * ({@see RiftboundEffectCompiler} `#role-any-player`), donc les refus qui restent sont ceux
     * d'autres chantiers — c'est un refus plus PROFOND, donc un refus plus juste.
     */
    public function test_the_four_that_stay_out_are_refused_by_their_own_name(): void
    {
        $this->skipWithoutArtifacts();

        $expected = [
            // 740.1.a — « *a unit **they control** here* » décrit une population relativement au
            // siège du FAIT, alors que l'énumération de cibles lit celui de l'item. Ce qui le
            // débloquerait est une énumération relative à un autre siège, plus la question posée à
            // ce siège-là (355.5 contre 411.1).
            'unl-205-219' => [EffectCompilationRefusal::TargetingEffect, 'optional:modifier:filter:controllerRef'],
            // 383.4.a — le `matches_filter` porte `lacksNamedConditions: [is_token]`, qu'aucun
            // prédicat de sujet ne lit (task-80, `#etats-nommes`).
            'unl-215-219' => [EffectCompilationRefusal::UnsupportedTrigger, 'filter.lacksNamedConditions'],
            // 383.1 — un ordinal sur un sujet FILTRÉ : le registre du tour porte des faits, pas les
            // objets tels qu'ils étaient (task-75, `#la-nieme-fois`).
            'ogn-292-298' => [EffectCompilationRefusal::UnsupportedTrigger, 'ordinal:filtered_subject:location'],
            // 439.2 + 359.3.e.14 — « *Play a token. You may pay [Order] to ready **it*** » : « it »
            // est l'objet d'un pas antérieur qui le **CRÉE**, et un `create_token` n'inscrit rien
            // dans la table de la 355.15 — il n'a désigné personne. Ce qui le débloquerait est une
            // liaison vers un objet créé À L'EXÉCUTION, qui doit de surcroît survivre à l'arrêt de
            // la 383.3.a.3 posé au rang suivant.
            'sfd-154-221' => [EffectCompilationRefusal::TargetingEffect, 'ready:determiner:self'],
        ];

        foreach ($expected as $cardId => [$refusal, $detail]) {
            $compilation = $this->compiler()->compile($cardId);

            self::assertFalse($compilation->isExecutable, $cardId);
            self::assertSame($refusal, $compilation->refusal, $cardId);
            self::assertSame($detail, $compilation->detail, $cardId);
            self::assertNotSame('role:any_player', $compilation->detail, $cardId . ' : le rôle compile');
        }
    }

    /**
     * **411.1 — le siège du fait accomplit, et il REMPLACE le contrôleur**, jamais l'inverse.
     *
     * Un item qu'aucun fait n'a fait partir retombe sur son contrôleur, la stance d'`actingSeat()` :
     * un aveu, jamais une exception.
     */
    public function test_the_acting_seat_is_the_seat_of_the_fact(): void
    {
        $step = new EffectStep(ExecutableEffect::Draw, 1, byPlayerOfEvent: true);

        self::assertSame(1, $step->actingSeat(0, [], new EventIdentity(1, null)));
        self::assertSame(0, $step->actingSeat(0, [], EventIdentity::none()), 'aucun fait : le contrôleur');
    }

    /**
     * **411.1 — « *up to ONE player* »** : les QUATRE façons de nommer un responsable sont
     * exclusives, et la quatrième est comptée avec les trois autres.
     */
    public function test_two_ways_of_naming_the_performer_raise(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageMatches('/411\.1/');

        new EffectStep(ExecutableEffect::Draw, 1, byPlayerOfEvent: true, byEachSeat: true);
    }

    /**
     * **359.3.e.14 — « *it* » a UN antécédent**, jamais deux : l'objet d'un pas antérieur, ou celui
     * du fait.
     */
    public function test_two_antecedents_raise(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageMatches('/359\.3\.e\.14/');

        new EffectStep(ExecutableEffect::Ready, null, boundToStep: 0, onEventObject: true);
    }

    /**
     * **383.3.d — l'item pose l'identité que la détection a lue**, et un item qui n'en porte aucune
     * la relit VIDE.
     */
    public function test_a_chain_item_without_a_fact_carries_an_empty_identity(): void
    {
        $item = new ChainItem('p0:main-1:0', 0, ChainItemKind::Spell);

        self::assertTrue($item->identity->isEmpty(), 'un sort n’a été fait partir par rien');
    }

    /** L'adresse de la PREMIÈRE capacité du Rules Text — celle que ces quatre cartes portent. */
    private function firstAbilityOf(string $cardId): EffectAddress
    {
        return new EffectAddress($cardId, AbilitySection::RulesText, 0, []);
    }

    private function compiler(): RiftboundEffectCompiler
    {
        $service = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($service instanceof RiftboundEffectCompiler);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read('sfd-202-221') === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
