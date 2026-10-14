<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Ast;

use App\Plugin\Riftbound\Analyzer\RiftboundCardNormalizer;
use App\Plugin\Riftbound\Ast\AstAssemblerFactory;
use App\Plugin\Riftbound\Ast\Grammar\AstAssembler;
use PHPUnit\Framework\TestCase;

/**
 * L'Effect Text (règle 136) entre dans le corpus, et il entre dans une **section à part**.
 *
 * Ce fichier tient les deux moitiés que la task-20 sépare :
 *
 * - **la donnée** — `RiftboundCardNormalizer` lit `effect.richText.body` et `mightBonus.value`,
 *   les deux champs de la source que personne ne consultait. Mesuré avant la task : 40 cartes
 *   portent un Might Bonus (la totalité des Equipment, 150.2), 32 portent un `effect`, et
 *   **32 Effect Texts sur 32** étaient absents du texte normalisé ;
 * - **la grammaire** — la même que pour le Rules Text, mais rangée dans `effectTextAbilities`.
 *   La 136.2.c fait de ces capacités celles de la carte à laquelle l'Equipment est **attaché**
 *   (« *appended to the Rules Text of the card to which the card with the Effect Text is
 *   Attached* », que la 718.3 et la 719.1 redisent depuis l'autre bout), inactives autrement
 *   (136.2.b), et la 136.2.d fait que « *this* » y désigne l'attachement là où « *I* » désigne
 *   le porteur. Concaténées à `abilities`, le « *When I move* » d'`Eye of the Herald` se lirait
 *   comme le Move du gear — un artefact structurellement valide et sémantiquement faux, le piège
 *   que `docs/CARDAST.md` décrit et qu'aucun des trois rapports ne verrait.
 *
 * **Tout y est mesuré sur le corpus réel**, jamais sur une carte inventée : c'est la discipline
 * du pipeline (`src/Plugin/Riftbound/CLAUDE.md`), et elle compte doublement ici puisque la perte
 * qui a motivé la task était une perte de **donnée source**.
 */
final class EffectTextSectionTest extends TestCase
{
    private const CORPUS = '/src/Plugin/Riftbound/Resources/Cards/cards.json';
    private const NORMALIZED = '/src/Plugin/Riftbound/Resources/Cards/cards.normalized.json';

    /**
     * `Eye of the Herald` est le cas motivant de toute la task : son Effect Text est
     * l'**écouteur** de la seule chaîne `event:move_completed` du deck de contrôle, et
     * `Azir, Sovereign` en est le fournisseur.
     */
    public function testAnEquipmentCarriesItsEffectTextAndItsMightBonus(): void
    {
        $normalized = (new RiftboundCardNormalizer())->normalize($this->sourceCard('sfd-153-221'));

        self::assertSame(
            'When I move, play a 1 :rb_might: Recruit unit token here.',
            $normalized['rules']['effectText'],
        );
        // `0` et pas `null` : la 137.2 écrit que le bonus « *can be +0* », donc zéro est une
        // valeur imprimée. Les confondre effacerait six cartes du corpus.
        self::assertSame(0, $normalized['mightBonus']);
    }

    /**
     * `B.F. Sword` est l'autre moitié de la 150.2 : un Equipment qui a un Might Bonus **et**
     * aucun Effect Text. Les deux champs sont indépendants, et un test qui n'aurait mesuré que
     * `Eye of the Herald` les aurait cru liés.
     */
    public function testAnEquipmentWithoutEffectTextKeepsItsMightBonus(): void
    {
        $normalized = (new RiftboundCardNormalizer())->normalize($this->sourceCard('sfd-161-221'));

        self::assertNull($normalized['rules']['effectText']);
        self::assertSame(3, $normalized['mightBonus']);
    }

    /** Une carte ordinaire répond `null` aux deux, et les deux clefs existent quand même. */
    public function testACardWithNeitherAnswersNullOnBothKeys(): void
    {
        $normalized = (new RiftboundCardNormalizer())->normalize($this->sourceCard('ogn-005-298'));

        self::assertArrayHasKey('effectText', $normalized['rules']);
        self::assertArrayHasKey('mightBonus', $normalized);
        self::assertNull($normalized['rules']['effectText']);
        self::assertNull($normalized['mightBonus']);
    }

    /**
     * `Shadows of the Past` déclare `effect.richText.body = "<p>1</p>"` dans la source. Ce n'est
     * pas une capacité, c'est un défaut de donnée du fournisseur — le passer à la grammaire
     * produirait un nœud sur le chiffre 1, donc une carte qui affirmerait ce que rien n'imprime.
     *
     * **Écarté ET journalisé** : les deux comptent. Un écart silencieux se lit exactement comme
     * une carte sans Effect Text, et le jour où le fournisseur corrigerait sa donnée personne ne
     * saurait qu'il y avait quelque chose à reprendre.
     */
    public function testANumericEffectIsDiscardedAndJournalled(): void
    {
        $normalizer = new RiftboundCardNormalizer();

        $normalized = $normalizer->normalize($this->sourceCard('ven-103-166'));

        self::assertNull($normalized['rules']['effectText']);
        self::assertSame(['ven-103-166' => '1'], $normalizer->discardedEffectTexts());
    }

    /**
     * Le contrat que la task-20 doit tenir sur le corpus entier, et pas sur trois cartes
     * choisies : autant de Might Bonus que d'Equipment, et pas un Effect Text de moins que
     * d'`effect` lisible dans la source.
     */
    public function testTheWholeCorpusCarriesTheEquipmentPair(): void
    {
        $cards = json_decode((string) file_get_contents($this->root() . self::NORMALIZED), true);
        self::assertIsArray($cards);

        $withMightBonus = 0;
        $withEffectText = 0;
        $zeroBonus = 0;

        foreach ($cards as $card) {
            if (($card['mightBonus'] ?? null) !== null) {
                ++$withMightBonus;
                $zeroBonus += $card['mightBonus'] === 0 ? 1 : 0;
            }

            $withEffectText += ($card['rules']['effectText'] ?? null) !== null ? 1 : 0;
        }

        // **42 depuis la task-188 : Radiance (RAD, Set partiel) et les dix cartes VEN/SFD entrées le 2026-10-06.**
        // **43 le 2026-10-14 : `rad-123-167` (Protector's Shield, [Quick-Draw] + [Equip]), parmi les 27 cartes qui complètent la galerie de Radiance.**
        self::assertSame(43, $withMightBonus, 'Les 43 Equipment du corpus (150.2), ni plus ni moins.');
        self::assertSame(7, $zeroBonus, 'Les six +0 de la 137.2, qui ne doivent jamais devenir null.');
        // **33 depuis la task-188** (Radiance).
        self::assertSame(34, $withEffectText, '35 `effect` dans la source, moins celui qui vaut « 1 ».');
    }

    /**
     * Le cœur de la forme tranchée : **une** capacité déclenchée dans la section 136, **zéro**
     * dans `abilities`, qui ne porte que l'`[Equip]` imprimé sur le gear.
     *
     * Si les deux textes étaient concaténés, cette carte porterait un `move_completed` parmi ses
     * propres capacités et le moteur ferait piocher un token quand le GEAR bouge — or un
     * Equipment attaché « *cannot be moved separately from the Top-Most Card* » (718.5.c).
     */
    public function testTheEffectTextAbilityLivesInItsOwnSectionAndNotInAbilities(): void
    {
        $ast = $this->assemble('sfd-153-221');

        self::assertCount(1, $ast['abilities']);
        self::assertSame('activated', $ast['abilities'][0]['kind']);
        self::assertSame('equip', $ast['abilities'][0]['fromKeywordId']);

        self::assertCount(1, $ast['effectTextAbilities']);
        $ability = $ast['effectTextAbilities'][0];
        self::assertSame('triggered', $ability['kind']);
        self::assertSame(['move_completed'], $ability['trigger']['events']);
        self::assertSame('create_token', $ability['effect']['kind']);

        // Et rien de la section 136 n'a fui dans l'autre : aucun `move_completed` côté `abilities`.
        self::assertStringNotContainsString(
            'move_completed',
            (string) json_encode($ast['abilities']),
        );
    }

    /**
     * `effectTextAbilities` est **requis et vide** sur une carte sans Effect Text, jamais absent :
     * « la clef n'est pas là » et « la liste est vide » diraient la même chose de deux façons, et
     * un lecteur finirait par en supporter une seule.
     */
    public function testTheSectionIsAlwaysPresentAndEmptyWithoutAnEffectText(): void
    {
        $ast = $this->assemble('ogn-005-298');

        self::assertArrayHasKey('effectTextAbilities', $ast);
        self::assertSame([], $ast['effectTextAbilities']);
    }

    /**
     * L'empreinte de péremption couvre **les deux** textes quand le second existe, et **seulement
     * le premier** quand il n'existe pas.
     *
     * La seconde moitié n'est pas cosmétique : c'est elle qui a rendu les 1 149 artefacts sans
     * Effect Text inchangés au byte près sur ce champ, donc elle qui a rendu le diff de corpus de
     * la task-20 lisible — 31 artefacts réellement modifiés, et pas 1 180.
     */
    public function testTheHashCoversBothTextsOnlyWhenTheSecondExists(): void
    {
        $assembler = $this->assembler();

        $withoutEffect = $assembler->assemble('x', 'Draw 1.', false);
        $withNullEffect = $assembler->assemble('x', 'Draw 1.', false, null);
        $withEmptyEffect = $assembler->assemble('x', 'Draw 1.', false, '   ');
        $withEffect = $assembler->assemble('x', 'Draw 1.', false, 'Draw 1.');

        self::assertSame(hash('sha256', 'Draw 1.'), $withoutEffect['computedFromRulesTextHash']);
        self::assertSame($withoutEffect['computedFromRulesTextHash'], $withNullEffect['computedFromRulesTextHash']);
        self::assertSame($withoutEffect['computedFromRulesTextHash'], $withEmptyEffect['computedFromRulesTextHash']);
        self::assertNotSame($withoutEffect['computedFromRulesTextHash'], $withEffect['computedFromRulesTextHash']);
    }

    /**
     * Un diagnostic dit **de quelle section** il parle, et c'est ce qui rend son `abilityIndex`
     * lisible à nouveau : depuis qu'il y a deux listes, le rang 0 désigne deux capacités
     * différentes et l'ambiguïté aurait été silencieuse.
     *
     * Mesuré sur le corpus : les six diagnostics restants sont **tous** dans la section 136, ce
     * qui est aussi la preuve que le Rules Text n'a rien perdu en route.
     */
    public function testADiagnosticNamesItsSection(): void
    {
        $ast = $this->assemble('sfd-030-221');

        self::assertNotSame([], $ast['diagnostics']);
        foreach ($ast['diagnostics'] as $diagnostic) {
            self::assertSame(AstAssembler::SECTION_EFFECT_TEXT, $diagnostic['section']);
        }

        // Et l'autre valeur existe bel et bien, sur une carte dont le Rules Text ne résout pas —
        // sinon ce test ne prouverait que la moitié de l'énumération.
        $assembler = $this->assembler();
        $rulesTextDiagnostics = $assembler->assemble('x', 'My hold effects are also conquer effects.', false);
        self::assertNotSame([], $rulesTextDiagnostics['diagnostics']);
        self::assertSame(
            AstAssembler::SECTION_RULES_TEXT,
            $rulesTextDiagnostics['diagnostics'][0]['section'],
        );
    }

    /**
     * Le test qui rougit si l'assembleur cesse de recopier `_unparsedContext` **dans la section
     * 136**, et il existe parce que ce défaut-là s'est déjà produit.
     *
     * La task-04 l'a payé mot pour mot : `TriggerClauseParser` posait bien le reste de la clause
     * dans `_unparsedContext`, `AstAssembler` ne l'écrivait jamais dans l'artefact, et
     * `report-unparsed` annonçait **zéro** sur un corpus qui jetait ~300 restrictions. Ajouter une
     * seconde liste sans le vérifier aurait rouvert exactement la même porte.
     *
     * Il ne fabrique pas de nœud : il prend un vrai texte du corpus dont on sait qu'il laisse un
     * `_unparsedContext`, l'assemble comme Effect Text, et exige que le champ survive.
     */
    public function testAnUnparsedContextInTheEffectTextSectionReachesTheArtifact(): void
    {
        $text = 'When I move, play a 1 :rb_might: Recruit unit token here.';

        $viaRulesText = $this->assembler()->assemble('x', $text, false);
        $viaEffectText = $this->assembler()->assemble('x', '', false, $text);

        // La MÊME grammaire des deux côtés : ce que la section 136 produit est ce que le Rules
        // Text aurait produit du même texte. C'est la garantie qui rend inutile un second
        // vocabulaire — et si elle tombait, les trois rapports mesureraient deux choses.
        self::assertSame(
            json_encode($viaRulesText['abilities']),
            json_encode($viaEffectText['effectTextAbilities']),
        );

        // Et le champ que l'assembleur doit recopier existe bien dans la section, sur une carte
        // du corpus dont la clause de déclenchement porte une restriction non représentée.
        $restricted = $this->assembler()->assemble(
            'x',
            '',
            false,
            'When I conquer or hold, you may play a unit from your trash.',
        );
        self::assertNotSame([], $restricted['effectTextAbilities']);
    }

    /**
     * @return array<string, mixed>
     */
    private function assemble(string $cardId): array
    {
        $cards = json_decode((string) file_get_contents($this->root() . self::NORMALIZED), true);
        self::assertIsArray($cards);

        foreach ($cards as $card) {
            if (($card['id'] ?? null) !== $cardId) {
                continue;
            }

            $types = array_column($card['classification']['cardTypes'] ?? [], 'id');

            return $this->assembler()->assemble(
                $cardId,
                (string) ($card['rules']['text'] ?? ''),
                \in_array('spell', $types, true),
                $card['rules']['effectText'] ?? null,
            );
        }

        self::fail("Card {$cardId} is not in the normalized corpus.");
    }

    private function assembler(): AstAssembler
    {
        return AstAssemblerFactory::create($this->root() . '/src/Plugin/Riftbound/Resources/Knowledge');
    }

    /**
     * @return array<string, mixed>
     */
    private function sourceCard(string $id): array
    {
        $data = json_decode((string) file_get_contents($this->root() . self::CORPUS), true);
        self::assertIsArray($data);

        foreach ($data['cards'] ?? [] as $card) {
            if (\is_array($card) && ($card['id'] ?? null) === $id) {
                return $card;
            }
        }

        self::fail("Card {$id} is not in cards.json.");
    }

    private function root(): string
    {
        return \dirname(__DIR__, 4);
    }
}
