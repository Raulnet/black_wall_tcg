<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Service\GameSetup\RiftboundTokenIdentity;
use PHPUnit\Framework\TestCase;

/**
 * **187 — l'APPARIEMENT entre le descripteur d'un nœud `create_token` et la carte du corpus.**
 *
 * ```
 * 187.    Standard Tokens … [the rules give their characteristics]
 * 185.2.d Tokens follow all rules for their type.
 * 119.    Each physical copy of a card is a separate Game Object.
 * ```
 *
 * La règle écrit les **statistiques** d'un token standard, le corpus en porte l'**identité** (un
 * `cardId`, donc un nom et une illustration que la projection sert). Il faut donc les rapprocher, et
 * la clef de rapprochement est un arbitrage : **type + nom + Might**, la Might n'entrant que là où
 * la 187 en écrit une, c'est-à-dire pour les unités.
 *
 * **Ce test confronte le service au CORPUS et jamais à une table écrite à la main** : les quatorze
 * cartes token du corpus sont énumérées ici parce qu'un compte qui bouge est ce qui doit rougir le
 * jour où un Set en ajoute une.
 */
final class RiftboundTokenIdentityTest extends TestCase
{
    /**
     * **Les quatorze cartes token du corpus, mesurées** (`classification.superTypes` contient
     * `token`).
     *
     * ⚠️ Le dossier de cadrage en annonçait **dix** : le compte réel est quatorze, et l'écart vient
     * des tokens que le périmètre ne crée pas — les deux battlefields (`Baron Pit`, `Brush`, 107.2)
     * et les deux marqueurs sans type de carte (`Buff` 704, `XP Tracker`).
     */
    private const TOKEN_CARDS = [
        'ogn-271-298',   // Recruit (DE) — unit, 1 Might
        'ogn-272-298',   // Recruit (NX)
        'ogn-273-298',   // Recruit (ZN)
        'ogn-274-298',   // Sprite — unit, 3 Might
        'sfd-t03',       // Gold — gear, aucune Might
        'unl-t01',       // Baron Pit — battlefield
        'unl-t02',       // Bird — unit, 1 Might
        'unl-t03',       // Brush — battlefield
        'unl-t04',       // Buff — aucun type de carte
        'unl-t05',       // Gold (second tirage)
        'unl-t06',       // Reflection — unit, 0 Might
        'unl-t07',       // Sprite (second tirage)
        'unl-t08',       // XP Tracker — aucun type de carte
        'ven-t04',       // Recruit (« Recruit (NX) » jusqu'à la task-188)
    ];

    /**
     * **187.1 / 187.7 — les deux tokens du périmètre s'apparient par type + nom + Might.**
     *
     * Le nom est celui que la **règle** écrit, donc celui que le descripteur porte dans son premier
     * `tag` — jamais le nom complet de la carte : le corpus distingue les tirages d'un même token
     * par un suffixe de domaine (`Recruit (DE)`), que la 187 ne connaît pas.
     */
    public function test_a_standard_token_is_matched_by_type_name_and_might(): void
    {
        $tokens = $this->identity();

        self::assertSame('unl-t02', $tokens->cardIdFor('Bird', ['unit'], 1), 'rule 187.7');
        self::assertSame('ogn-271-298', $tokens->cardIdFor('Recruit', ['unit'], 1), 'rule 187.1');
    }

    /**
     * **150.4 — un Gold est un GEAR, donc il n'a AUCUNE Might, et la clef le dit des deux côtés.**
     *
     * C'est le seul token du périmètre qui ne soit pas une unité, et c'est ce qui rend la clef
     * lisible : `null` y veut dire « **ce n'est pas une unité** » et jamais « je ne sais pas ».
     * Les 32 nœuds Gold du corpus écrivent `might: null` et la carte aussi — les faire coïncider
     * par accident aurait demandé de traiter `null` comme un joker.
     */
    public function test_a_gear_token_carries_no_might_on_either_side(): void
    {
        $tokens = $this->identity();

        self::assertSame('sfd-t03', $tokens->cardIdFor('Gold', ['gear'], null), 'rule 187.5 / 150.4');
        self::assertNull(
            $tokens->cardIdFor('Gold', ['gear'], 0),
            'une Might posée sur un gear ne coïncide avec rien — `null` n’est pas un joker',
        );
    }

    /**
     * **119 — quatre `Recruit` et deux `Gold` au corpus, et le choix est CANONIQUE.**
     *
     * Les tirages d'un même token portent des statistiques identiques (187.1) : ils ne se
     * distinguent que par leur illustration, donc l'appariement est ambigu **par construction** et
     * le restera. Le service tranche par l'ordre des identifiants, ce qui est déterministe et
     * reproductible — deux montages de la même partie posent le même carton.
     *
     * Ce n'est pas un jugement sur la « bonne » illustration : c'est le refus d'un tirage au hasard,
     * qui rendrait un snapshot non rejouable.
     */
    public function test_an_ambiguous_name_resolves_to_a_deterministic_canonical_card(): void
    {
        $tokens = $this->identity();

        self::assertSame('ogn-271-298', $tokens->cardIdFor('Recruit', ['unit'], 1), 'le premier des quatre');
        self::assertSame('sfd-t03', $tokens->cardIdFor('Gold', ['gear'], null), 'le premier des deux');
        self::assertSame('ogn-274-298', $tokens->cardIdFor('Sprite', ['unit'], 3), 'le premier des deux');
    }

    /**
     * **Un descripteur que le corpus ne décrit pas rend `null`, et c'est un AVEU** — le compilateur
     * en fait un refus nommé (`create_token:no_corpus_card:{nom}`) plutôt qu'un carton inventé.
     *
     * `Reflection` est le cas RÉEL et il vaut d'être daté : le corpus lui donne **0** Might
     * (187.6), et les cinq nœuds du corpus écrivent `might: null`. Les deux disent la même chose en
     * langage humain et pas dans cette clef — c'est un trou de GRAMMAIRE, nommé honnêtement plutôt
     * que rattrapé par un appariement plus lâche qui apparierait aussi ce qui ne doit pas l'être.
     */
    public function test_a_descriptor_the_corpus_does_not_describe_is_an_admission(): void
    {
        $tokens = $this->identity();

        self::assertNull($tokens->cardIdFor('Reflection', ['unit'], null), '187.6 — la Might diffère');
        self::assertSame('unl-t06', $tokens->cardIdFor('Reflection', ['unit'], 0), 'la carte, elle, dit 0');
        self::assertNull($tokens->cardIdFor('Mech', ['unit'], 3), 'aucune carte Mech au corpus');
    }

    /**
     * **Le corpus porte QUATORZE cartes token, et ce compte est la mesure.**
     *
     * Il rougira le jour où un Set en ajoute une — et c'est ce qu'on veut, parce qu'une carte token
     * de plus est soit un token que le moteur saura créer, soit un nom de plus dans les refus
     * `no_corpus_card`. Les deux méritent d'être vus.
     */
    public function test_the_corpus_holds_exactly_these_token_cards(): void
    {
        /** @var list<array<string, mixed>> $cards */
        $cards = json_decode((string) file_get_contents(self::CORPUS), true, 512, JSON_THROW_ON_ERROR);

        $found = [];

        foreach ($cards as $card) {
            $superTypes = $card['classification']['superTypes'] ?? [];

            if (in_array('token', array_column($superTypes, 'id') ?: $superTypes, true)) {
                $found[] = (string) $card['id'];
            }
        }

        sort($found);

        self::assertSame(self::TOKEN_CARDS, $found, 'les cartes token du corpus ont bougé — mesurez-les');
    }

    private const CORPUS = __DIR__
        . '/../../../../../src/Plugin/Riftbound/Resources/Cards/cards.normalized.json';

    /**
     * **439.2 — ce que le corpus ne décrit pas reçoit une identité DÉRIVÉE du nœud** (task-123).
     *
     * Cinq familles n'ont **aucune** carte token, et la règle dit où sont leurs caractéristiques :
     * « *Created objects have the characteristics specified by the Game Effect that created them* ».
     * L'identifiant est fermé, déterministe, et **aucune ligne de corpus ne peut le porter** — les
     * identifiants y sont de la forme `sfd-019-221`.
     */
    public function test_a_descriptor_the_corpus_does_not_describe_gets_a_synthetic_identity(): void
    {
        $tokens = $this->identity();

        self::assertSame('token:mech:unit:3', $tokens->syntheticIdFor('Mech', ['unit'], 3));
        self::assertSame(
            'token:sand_soldier:unit:2',
            $tokens->syntheticIdFor('Sand Soldier', ['unit'], 2),
            'la règle de slug est celle de TagVocabulary, écrite une seule fois',
        );
        // 187.6 lue à l'envers : `0` est un FAIT et non une absence (le Shadow Clone).
        self::assertSame('token:shadow_clone:unit:0', $tokens->syntheticIdFor('Shadow Clone', ['unit'], 0));
    }

    /**
     * **Deux cartes qui décrivent le MÊME token produisent le même identifiant** (439.2).
     *
     * C'est ce qui permet à « *Your Mechs have +1 [M]* » (`Rumble, Scrapper`) de compter le token
     * qu'`Assembly Rig` a posé : cinq cartes du corpus écrivent le même descripteur, donc un seul
     * objet. Le suffixe régional d'un tirage n'entre pas davantage ici qu'à l'appariement.
     */
    public function test_the_same_descriptor_yields_one_identity(): void
    {
        $tokens = $this->identity();

        self::assertSame(
            $tokens->syntheticIdFor('Mech', ['unit'], 3),
            $tokens->syntheticIdFor('Mech (NX)', ['unit'], 3),
            '`#appariement` — la 187 ne connaît pas les tirages',
        );

        self::assertNotSame(
            $tokens->syntheticIdFor('Mech', ['unit'], 3),
            $tokens->syntheticIdFor('Mech', ['unit'], 4),
            'une Might différente est un autre objet',
        );
    }

    /**
     * **Un nœud qui ne DÉCRIT pas l'objet n'obtient aucune identité** (`#ce-que-le-noeud-ne-decrit-pas`).
     *
     * La Reflection est le seul occupant du corpus : la 187.6 lui donne 0 Might, ses cinq nœuds
     * écrivent `null`, et inventer le nombre poserait une unité que rien ne saurait tuer (323.5).
     */
    public function test_a_descriptor_that_describes_nothing_gets_no_identity(): void
    {
        $tokens = $this->identity();

        self::assertNull($tokens->syntheticIdFor('Reflection', ['unit'], null), 'rule 142');
        self::assertNull($tokens->syntheticIdFor('Mech', [], 3), 'rule 150 — aucune classification');
        self::assertNull($tokens->syntheticIdFor('...', ['unit'], 3), 'un nom qui ne slugifie rien');
    }

    /**
     * **Le corpus répond EN PREMIER, et l'identité dérivée ne le remplace jamais.**
     *
     * Les quatorze cartes token gardent leur `cardId` réel — donc leur nom et leur illustration —
     * et c'est ce qui borne la task-123 aux cinq familles que le corpus n'illustre pas.
     */
    public function test_a_token_the_corpus_describes_keeps_its_corpus_identity(): void
    {
        $tokens = $this->identity();

        self::assertSame('ogn-271-298', $tokens->cardIdFor('Recruit', ['unit'], 1), 'rule 187.1');
        self::assertNull($tokens->cardIdFor('Mech', ['unit'], 3), 'aucune carte Mech au corpus');
    }

    private function identity(): RiftboundTokenIdentity
    {
        return new RiftboundTokenIdentity(self::CORPUS);
    }
}
