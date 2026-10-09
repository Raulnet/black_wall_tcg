<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game;

use App\Plugin\Riftbound\Game\Action\CreateToken;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\DeclaredTokenCharacteristics;
use App\Plugin\Riftbound\Game\Delayed\NoDelayedAbilities;
use App\Plugin\Riftbound\Game\Effect\CreatedToken;
use App\Plugin\Riftbound\Game\Layers\ContinuousGrant;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\FriendlyGrant;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Play\EntryStateResolver;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **440.2 — un objet CRÉÉ qu'aucune carte du corpus ne décrit** (task-123, schéma 1.48).
 *
 * ```
 * 187.    (les tokens — des Game Objects sans carte imprimée)
 * 440.2.  Created objects have the characteristics specified by the Game Effect that created them.
 * 440.4.  (le propriétaire d'un token)
 * 142.    (une Unit a une Might)
 * 150.2.  (les tags)
 * ```
 *
 * Quatre questions, et chacune est une phrase de ces règles : d'où viennent les caractéristiques,
 * qui les lit, ce qu'un snapshot en porte, et ce qu'une relecture muette fait.
 */
final class DeclaredTokenCharacteristicsTest extends TestCase
{
    /** Le `cardId` SYNTHÉTIQUE du « *3 [M] Mech unit token* » — cinq cartes du corpus l'écrivent. */
    private const MECH = 'token:mech:unit:3';

    /** `Rumble, Scrapper` (sfd-089-221) — « *Your **Mechs** have +1 [M] (including me)* ». */
    private const SCRAPPER = 'sfd-089-221';

    /**
     * **440.2 — le token entre avec la Might, les tags et les types que l'EFFET a écrits.**
     *
     * C'est `Assembly Rig` (sfd-019-221) mot pour mot : « *Play a 3 [M] Mech unit token to your
     * base* ». Rien ici ne vient d'une ligne de corpus — le `cardId` n'en désigne aucune.
     */
    public function test_a_created_object_carries_what_the_effect_declared(): void
    {
        $game = $this->board();
        $token = $this->create($game, 0, PlayLocation::base());

        self::assertTrue($token->isToken, 'rule 185.1');
        self::assertSame(self::MECH, $token->cardId, '439.2 — une identité dérivée du nœud');
        self::assertSame(ZoneId::Base, $token->zone());
        // 440.4 / 182 — le créateur est contrôleur ET propriétaire.
        self::assertSame(0, $token->ownerIndex());
        self::assertSame(0, $token->controllerIndex());

        self::assertNotNull($token->declared);
        self::assertSame(3, $token->declared->might, 'rule 142');
        self::assertSame(['mech'], $token->declared->tags, 'rule 150.2 — en `originId` du plateau');
        self::assertSame(['unit'], $token->declared->cardTypeIds, 'rule 150');
    }

    /**
     * **La couche 0 répond depuis l'INSTANCE, et par un seul lecteur**
     * ({@see \App\Plugin\Riftbound\Game\Layers\ReadsDeclaredCharacteristics} `#un-seul-lecteur`).
     *
     * La map déclarée du scénario ne connaît pas ce `cardId` : sans la lecture d'instance, la Might
     * vaudrait `null` — donc une unité que la 323.4 ne tuerait jamais — et les tags `[]`.
     */
    public function test_the_layer_zero_answers_from_the_instance(): void
    {
        $game = $this->board();
        $token = $this->create($game, 0, PlayLocation::base());
        $printed = new DeclaredCharacteristics();

        self::assertSame(3, $printed->mightOf($token), '142.4.b');
        self::assertSame(['mech'], $printed->tagsOf($token), '150.2');
        self::assertSame(['unit'], $printed->cardTypesOf($token), '150');
    }

    /**
     * **`Rumble, Scrapper` COMPTE le token comme un Mech** (150.2, 740.1.a, task-113).
     *
     * C'est la raison même du ⚖️ n°1 : deux cartes qui décrivent le même token produisent le même
     * identifiant, donc la passive d'une carte compte celui qu'une autre a posé. Le test le tient
     * dans les deux sens — un token ami monte, celui d'en face ne bouge pas.
     */
    public function test_a_friendly_passive_counts_the_created_object_by_its_tag(): void
    {
        $game = $this->board();

        $scrapper = new CardInstance('i-scrapper', self::SCRAPPER, 0, 0, ZoneId::Base);
        $game->player(0)->base->add($scrapper);

        $mine = $this->create($game, 0, PlayLocation::base());
        $theirs = $this->create($game, 1, PlayLocation::base());

        $resolver = new LayersResolver(new DeclaredCharacteristics(
            [self::SCRAPPER => 4],
            friendlyGrantsByCardId: [
                self::SCRAPPER => [
                    new FriendlyGrant(
                        new ContinuousGrant(EffectLayer::Arithmetic, ModifierOperation::Increase, null, 1),
                        unitsOnly: false,
                        excludesSource: false,
                        atSourceLocation: false,
                        tags: ['mech'],
                    ),
                ],
            ],
        ));

        self::assertSame(4, $resolver->of($game, $mine), '3 déclarés plus 1 de la passive amie');
        self::assertSame(3, $resolver->of($game, $theirs), 'rule 740.1.a — elle ne traverse pas la table');
    }

    /**
     * **Deux créateurs différents produisent le MÊME identifiant** (440.2).
     *
     * `Assembly Rig`, `Ferrous Forerunner`, `Hextech Disc`, `Iterative Design` et
     * `Rumble, Scrapper` écrivent toutes « *a 3 [M] Mech unit token* » : c'est **un** objet, pas
     * cinq. Un identifiant par carte créatrice aurait rendu la passive ci-dessus fausse.
     */
    public function test_two_creators_of_the_same_token_share_one_identity(): void
    {
        $game = $this->board();

        $first = $this->create($game, 0, PlayLocation::base());
        $second = $this->create($game, 0, PlayLocation::base());

        self::assertSame($first->cardId, $second->cardId, 'rule 439.2');
        // 119 — deux Game Objects distincts pour une même définition.
        self::assertNotSame($first->instanceId, $second->instanceId);
    }

    /**
     * **Le SNAPSHOT porte les caractéristiques, et la clef est ABSENTE sans elles** (schéma 1.48).
     *
     * C'est la stance des `facts` (1.42) et des `pockets` (1.45) : une partie sans token synthétique
     * écrit un payload byte pour byte identique à celui d'un moteur 1.47.
     */
    public function test_the_snapshot_carries_the_characteristics_and_omits_the_key_otherwise(): void
    {
        $game = $this->board();
        $token = $this->create($game, 0, PlayLocation::base());

        $payload = $token->jsonSerialize();
        self::assertSame(
            ['cardTypeIds' => ['unit'], 'might' => 3, 'tags' => ['mech']],
            $payload['declared'],
        );

        $card = new CardInstance('i-plain', 'sfd-019-221', 0, 0, ZoneId::Base);
        self::assertArrayNotHasKey('declared', $card->jsonSerialize(), 'une carte n\'en porte aucune');

        $reread = CardInstance::fromArray($payload);
        self::assertNotNull($reread->declared);
        self::assertSame(3, $reread->declared->might);
        self::assertSame(['mech'], $reread->declared->tags);
    }

    /**
     * **Un payload 1.47 se relit EXACTEMENT** : aucun token sans carte de corpus n'y existe.
     *
     * Un token du corpus (`ven-t04`, le Recruit de la 187.1) relu d'un payload antérieur ne porte
     * aucune caractéristique déclarée — et c'est juste : la base répond pour lui.
     */
    public function test_a_1_47_payload_carries_no_declared_object(): void
    {
        $reread = CardInstance::fromArray([
            'instanceId' => 't0:ven-t04',
            'cardId' => 'ven-t04',
            'ownerIndex' => 0,
            'controllerIndex' => 0,
            'zone' => ZoneId::Base->value,
            'exhausted' => true,
            'isToken' => true,
        ]);

        self::assertTrue($reread->isToken);
        self::assertNull($reread->declared, 'schéma 1.47 — le corpus décrit cet objet');
    }

    /**
     * **Un `cardId` synthétique SANS caractéristiques LÈVE** ({@see CardInstance} `#un-token-muet-leve`).
     *
     * La stance de `ResourcePurpose::fromArray()` : un objet qu'un moteur plus récent sait décrire
     * ne doit jamais se relire comme un objet dont personne ne connaît la Might.
     */
    public function test_a_synthetic_card_id_without_characteristics_raises(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('439.2');

        CardInstance::fromArray([
            'instanceId' => 't0:' . self::MECH,
            'cardId' => self::MECH,
            'ownerIndex' => 0,
            'controllerIndex' => 0,
            'zone' => ZoneId::Base->value,
            'isToken' => true,
        ]);
    }

    /** **Une CARTE ne porte aucune caractéristique déclarée** : deux sources, aucun arbitre. */
    public function test_a_card_cannot_carry_declared_characteristics(): void
    {
        $this->expectException(\LogicException::class);

        new CardInstance(
            'i-plain',
            'sfd-019-221',
            0,
            0,
            ZoneId::Base,
            declared: new DeclaredTokenCharacteristics(['unit'], 3, ['mech']),
        );
    }

    /** **142 — une unité DÉCLARÉE sans Might n'est pas décrite**, et le descripteur le refuse. */
    public function test_a_declared_unit_without_a_might_raises(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('142');

        new DeclaredTokenCharacteristics(['unit'], null, []);
    }

    /** **440.2 — un objet sans classification n'est décrit par rien.** */
    public function test_a_declared_object_without_a_card_type_raises(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('439.2');

        new DeclaredTokenCharacteristics([], 3, ['mech']);
    }

    private function create(Boardgame $game, int $seatIndex, PlayLocation $location): CardInstance
    {
        $creator = new CreateToken(new EntryStateResolver(new DeclaredCharacteristics(), new NoDelayedAbilities()));

        return $creator->forSeat(
            $game,
            $seatIndex,
            new CreatedToken(
                self::MECH,
                entersReady: false,
                declared: new DeclaredTokenCharacteristics(['unit'], 3, ['mech']),
            ),
            $location,
        );
    }

    private function board(): Boardgame
    {
        $game = Boardgame::newDuel('m-declared-token', 'Alice', 'Bo', rngSeed: 123);
        $game->markMulliganed(0);
        $game->markMulliganed(1);

        return $game;
    }
}
