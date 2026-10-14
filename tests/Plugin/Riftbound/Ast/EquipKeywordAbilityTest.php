<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Ast;

use App\Plugin\Riftbound\Ast\AstAssemblerFactory;
use App\Plugin\Riftbound\Ast\Grammar\AstAssembler;
use PHPUnit\Framework\TestCase;

/**
 * Garde de régression pour la mécanique d'**équipement** — **Equip** (règle 818), **Quick-Draw**
 * (règle 819) et le qualificatif « attached to me » (règle 716) — et un cas d'école de ce que les
 * trois rapports de santé ne voient pas.
 *
 * Avant la version 2.149 du schéma, les 40 capacités Equip du corpus résolvaient sans un seul
 * diagnostic **et** perdaient deux choses :
 *
 *   - **la destination de l'attache.** 818.1.b fait attacher le gear « to a chosen Unit »,
 *     818.1.b.1 fait de ce choix une *Target* et 818.1.b.2 en fait la Top-Most Card de l'action.
 *     `attachTo` existait dans le schéma et `ActionEffectParser` le remplissait déjà pour les
 *     cartes qui écrivent l'attache en toutes lettres — mais l'expansion du mot-clé le laissait
 *     nul, donc rien ne disait sur quoi ces 40 cartes s'équipent ;
 *   - **le mot-clé lui-même.** L'expansion de 818.1.c.2 produisait une capacité activée anonyme,
 *     au point que `riftbound:kpi:coverage` affichait `equip … 0 … hors artefacts` alors que
 *     40 cartes l'impriment. La 818.5 en fait pourtant une caractéristique consultable, et
 *     18 cartes la consultent via [Weaponmaster].
 *
 * Aucune des deux pertes n'était visible : `report-unresolved`, `report-unparsed` et
 * `report-gaps` étaient — et restent — silencieux dessus. Les assertions portent donc sur la
 * **forme de l'AST**, jamais sur l'absence de diagnostic.
 *
 * L'AST est réassemblé depuis le texte réel du corpus par la même `AstAssemblerFactory` que la
 * commande de production, pas relu depuis un artefact : le test éprouve le pipeline vivant.
 */
final class EquipKeywordAbilityTest extends TestCase
{
    private static ?AstAssembler $assembler = null;

    /** @var array<string, array{rulesText: string, isSpell: bool}> */
    private static array $cards = [];

    public static function setUpBeforeClass(): void
    {
        $root = \dirname(__DIR__, 4);
        self::$assembler = AstAssemblerFactory::create($root . '/src/Plugin/Riftbound/Resources/Knowledge');

        $raw = json_decode((string) file_get_contents($root . '/src/Plugin/Riftbound/Resources/Cards/cards.normalized.json'), true);
        foreach ($raw['cards'] ?? $raw as $card) {
            $id = $card['id'] ?? null;
            if ($id === null) {
                continue;
            }

            self::$cards[$id] = [
                'rulesText' => $card['rules']['text'] ?? '',
                'isSpell' => \in_array('spell', array_column($card['classification']['cardTypes'] ?? [], 'id'), true),
            ];
        }
    }

    /**
     * Last Rites (sfd-150-221) : `[Equip] — [Chaos], Recycle 2 cards from your trash`.
     *
     * Le coût complet, le mot-clé nommé, et la destination — les trois dans une seule
     * assertion parce que c'est ensemble qu'ils décrivent la capacité.
     */
    public function testEquipCarriesItsCostItsKeywordAndItsDestination(): void
    {
        $ability = $this->firstAbilityOfKind($this->assemble('sfd-150-221'), 'activated');

        self::assertSame('equip', $ability['fromKeywordId'] ?? null);
        self::assertSame('attach', $ability['effect']['effectId']);
        self::assertSame(
            'self',
            $ability['effect']['target']['determiner'],
            'Le gear est ce qui est attaché ; la cible de l\'effet est donc lui-même.',
        );
        self::assertSame(
            ['cardTypeIds' => ['unit'], 'controller' => 'friendly'],
            [
                'cardTypeIds' => $ability['effect']['attachTo']['filter']['cardTypeIds'],
                'controller' => $ability['effect']['attachTo']['filter']['controller'],
            ],
            'Règle 818.1.c.2 : Equip attache à « a unit you control ».',
        );
    }

    /**
     * **La garde qui compte** : le nœud de destination écrit par l'expansion du mot-clé est
     * celui que `TargetPhraseParser` produit pour la même phrase.
     *
     * Il est écrit littéralement dans `KeywordAbilityResolver::buildEquip()` parce que la
     * destination vient de la **règle** et non de la carte — 818.1.c.2 la fixe quel que soit le
     * texte de rappel imprimé. Une copie littérale se désaligne en silence dès que le parseur
     * évolue ; Grandmaster at Arms (sfd-193-221) écrit « Attach a detached Equipment you control
     * **to a unit you control** » et fait donc passer la même phrase par le vrai parseur.
     */
    public function testTheWrittenDestinationEqualsTheParsedOne(): void
    {
        $parsed = $this->firstAttachTo($this->assemble('sfd-193-221'));
        $written = $this->firstAbilityOfKind($this->assemble('sfd-150-221'), 'activated')['effect']['attachTo'];

        self::assertSame(
            $parsed,
            $written,
            'La copie littérale de buildEquip() a divergé de ce que TargetPhraseParser produit '
            .'pour « a unit you control ».',
        );
    }

    /**
     * Quick-Draw reste un mot-clé nommé, sur une carte qui porte **les deux**.
     *
     * Long Sword (sfd-022-221) imprime `[Quick-Draw]` puis `[Equip] [Fury]`. La 819.1.d en fait
     * l'abrégé de « [Reaction] » et de « When you play this, attach it to a Unit you control » ;
     * le sens vit dans le `KeywordDictionary` (819), l'artefact porte l'identifiant — c'est le
     * traitement uniforme de tous les mots-clés du pipeline, et ce qui permet à Jax de l'octroyer.
     */
    public function testQuickDrawAndEquipCoexistOnOneCard(): void
    {
        $ast = $this->assemble('sfd-022-221');

        self::assertSame('quick_draw', $this->firstAbilityOfKind($ast, 'keyword')['keywordId'] ?? null);
        self::assertSame('equip', $this->firstAbilityOfKind($ast, 'activated')['fromKeywordId'] ?? null);
    }

    /**
     * Jax, Unmatched (sfd-054-221) octroie Quick-Draw à **une zone** : « Each Equipment in your
     * hand has [Quick-Draw] ». Un octroi de mot-clé portant sur la main, ce que peu de cartes
     * font — et si l'identifiant octroyé se perdait, il n'y aurait plus aucune trace que ces
     * équipements se jouent en réaction.
     */
    public function testQuickDrawCanBeGrantedToEquipmentInHand(): void
    {
        $modifier = $this->firstAbilityOfKind($this->assemble('sfd-054-221'), 'static')['modifier'];

        self::assertSame('grant_keyword', $modifier['operation']);
        self::assertSame('quick_draw', $modifier['grantedKeywordId']);
        self::assertSame(['Equipment'], $modifier['target']['filter']['tags']);
        self::assertSame('hand', $modifier['target']['zone']['zoneId']);
    }

    /**
     * **Le compte à l'échelle du corpus**, la seule assertion qui aurait attrapé la perte
     * d'origine : une carte corrigée à la main ne prouve rien tant que les 39 autres suivent le
     * même chemin de code.
     *
     * Le nombre n'est pas choisi, il est mesuré sur le corpus tel qu'il est. S'il baisse, une
     * expansion d'Equip a cessé de nommer sa destination ; s'il monte, un jeu de cartes a
     * apporté de nouveaux équipements — et c'est alors le nombre qu'il faut mettre à jour, pas
     * la garde qu'il faut retirer.
     */
    public function testEveryEquipAbilityInTheCorpusNamesBoth(): void
    {
        $named = 0;
        $withoutDestination = [];

        foreach (self::$cards as $cardId => $card) {
            if (!str_contains($card['rulesText'], 'Equip')) {
                continue;
            }

            foreach ($this->assemble($cardId)['abilities'] ?? [] as $ability) {
                if (($ability['fromKeywordId'] ?? null) !== 'equip') {
                    continue;
                }

                ++$named;
                if (($ability['effect']['attachTo'] ?? null) === null) {
                    $withoutDestination[] = $cardId;
                }
            }
        }

        self::assertSame([], $withoutDestination, 'Une capacité Equip sans destination d\'attache.');
        // **42 depuis la task-188 : Radiance (RAD, Set partiel) et les dix cartes VEN/SFD entrées le 2026-10-06.**
        // **43 le 2026-10-14 : `rad-123-167` (Protector's Shield, [Quick-Draw] + [Equip]), parmi les 27 cartes qui complètent la galerie de Radiance.**
        self::assertSame(43, $named, 'Le corpus porte 43 capacités Equip — mesuré, pas choisi.');
    }

    /**
     * Riven, Shattered (ven-041-166 et ven-171-166) : « Deal 2 to it **for each Equipment
     * attached to me** ».
     *
     * Le qualificatif perdu coûtait **deux** choses, et la seconde est la plus grave : le compte
     * ne gardait que le tag, donc les dégâts montaient avec chaque Equipment du plateau au lieu
     * de ceux posés sur Riven ; et les trois mots non lus ne tombaient pas dans
     * `_unparsedContext` — la grammaire de séquence les relisait comme une phrase et fabriquait
     * une action `attach`, si bien que Riven s'attachait à elle-même après avoir infligé ses
     * dégâts. **Une action inventée est pire qu'une clause perdue**, et les deux artefacts
     * résolvaient sans le moindre diagnostic.
     */
    public function testRivenCountsOnlyTheEquipmentAttachedToHer(): void
    {
        foreach (['ven-041-166', 'ven-171-166'] as $cardId) {
            $steps = $this->firstAbilityOfKind($this->assemble($cardId), 'triggered')['effect']['steps'];

            self::assertCount(2, $steps, "{$cardId} : la séquence a une étape de plus que le texte.");

            $damage = $steps[1];
            self::assertSame('deal_damage', $damage['effectId'], "{$cardId} : seconde étape inattendue.");
            self::assertSame(
                ['Equipment'],
                $damage['amount']['right']['of']['filter']['tags'],
                "{$cardId} : le facteur ne compte plus des Equipment.",
            );
            self::assertSame(
                ['is_attached_to_me'],
                $damage['amount']['right']['of']['filter']['namedConditions'],
                "{$cardId} : le compte porte sur TOUS les Equipment, pas ceux attachés à Riven.",
            );
        }
    }

    /**
     * **Aucune action `attach` du corpus ne peut ignorer son hôte.**
     *
     * La règle 435.1.a le dit en une phrase — « Attaching affects **two** cards at once », l'une
     * devenant Attached et l'autre la Top-Most Card — donc une attache dont l'artefact ne nomme
     * que la première moitié est incomplète par construction, quelle que soit la carte.
     *
     * Cette assertion est ce qui aurait attrapé les deux défauts d'un coup : l'expansion d'Equip
     * qui laissait `attachTo` nul sur 40 cartes, et l'action fabriquée sur les deux Riven — qui
     * n'avait, elle non plus, aucun hôte à nommer, puisqu'elle n'existait pas dans le texte.
     */
    public function testNoAttachActionInTheCorpusIsMissingItsHost(): void
    {
        $hostless = [];

        foreach (array_keys(self::$cards) as $cardId) {
            if ($this->hasHostlessAttach($this->assemble($cardId)['abilities'] ?? [])) {
                $hostless[] = $cardId;
            }
        }

        self::assertSame([], $hostless, 'Règle 435.1.a : une attache nomme deux cartes, pas une.');
    }

    private function hasHostlessAttach(mixed $node): bool
    {
        if (!is_array($node)) {
            return false;
        }

        if (($node['kind'] ?? null) === 'action' && ($node['effectId'] ?? null) === 'attach'
            && ($node['attachTo'] ?? null) === null
        ) {
            return true;
        }

        foreach ($node as $child) {
            if ($this->hasHostlessAttach($child)) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string, mixed> */
    private function assemble(string $cardId): array
    {
        self::assertArrayHasKey($cardId, self::$cards, "Card {$cardId} not found in normalized corpus.");
        self::assertInstanceOf(AstAssembler::class, self::$assembler);
        $card = self::$cards[$cardId];

        return self::$assembler->assemble($cardId, $card['rulesText'], $card['isSpell']);
    }

    /**
     * @param array<string, mixed> $ast
     *
     * @return array<string, mixed>
     */
    private function firstAbilityOfKind(array $ast, string $kind): array
    {
        foreach ($ast['abilities'] ?? [] as $ability) {
            if (($ability['kind'] ?? null) === $kind) {
                return $ability;
            }
        }

        self::fail("No '{$kind}' ability found in the assembled AST.");
    }

    /**
     * @param array<string, mixed> $ast
     *
     * @return array<string, mixed>
     */
    private function firstAttachTo(array $ast): array
    {
        $found = $this->searchAttachTo($ast);
        self::assertNotNull($found, 'No attachTo node in the assembled AST.');

        return $found;
    }

    /**
     * @param mixed $node
     *
     * @return array<string, mixed>|null
     */
    private function searchAttachTo(mixed $node): ?array
    {
        if (!is_array($node)) {
            return null;
        }

        if (is_array($node['attachTo'] ?? null)) {
            return $node['attachTo'];
        }

        foreach ($node as $child) {
            $found = $this->searchAttachTo($child);
            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }
}
