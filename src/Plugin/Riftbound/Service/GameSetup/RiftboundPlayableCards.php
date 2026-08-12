<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\AddAbility;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\PaymentMode;
use App\Plugin\Riftbound\Game\Play\PaymentSolver;
use App\Plugin\Riftbound\Game\Play\PaymentSource;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;

/**
 * Ce que ce siège peut jouer de sa main, et avec quoi le payer — **la frontière entre le corpus et
 * le moteur**, exactement là où `RiftboundBaseView` la tient déjà pour les capacités `[Add]`.
 *
 * Le moteur (`Game/Play/`) est une fonction pure d'un plateau et ne connaît aucun corpus : il
 * reçoit un `CardCost` et une `PaymentOption` en arguments. Cette classe est ce qui les résout —
 * le coût dans l'entité `CardRiftbound` (`CardCost` `#source`), la nature de la carte dans sa
 * classification, et l'absence de capacité dans son artefact CardAst.
 *
 * <a id="vanilla"></a>
 * ## Ce que « une unité sans capacité » veut dire, mesuré sur le corpus
 *
 * Trois conditions, et la troisième est celle qui compte :
 *
 * 1. la carte est classée `unit` (140) et n'est pas un `token` — un token n'est jamais dans un
 *    deck (179), donc jamais en main, mais l'écrire coûte une ligne et évite d'avoir à s'en
 *    souvenir le jour où un effet en fabrique un ;
 * 2. son Total Cost est représentable (`CardCost` `#domaine`) ;
 * 3. **son artefact CardAst ne porte aucune capacité.** C'est la seule définition qui se mesure
 *   plutôt que se déclare, et elle est stricte exprès : `abilities: []`, pas « des capacités qui
 *   n'ont probablement pas d'incidence ».
 *
 * Sur le corpus d'aujourd'hui elle retient **cinq** cartes — `Shipyard Skulker` (ogn-175-298, 3
 * Energy), `Vanguard Sergeant` (ogn-219-298, 4), `Playful Phantom` (ogn-049-298, 5), `Mega-Mech`
 * (ogn-088-298, 7) et `Mountain Drake` (ogn-142-298, 9) — toutes en Energy pure, aucune avec du
 * Power. Trente-sept autres unités n'ont **que** des mots-clefs, et elles restent dehors parce que
 * plusieurs de ces mots-clefs agissent précisément à l'entrée : `accelerate` est un coût additionnel
 * optionnel (355.1.a), `shield`, `temporary`, `hidden` et `ambush` changent ce qui arrive sur le
 * plateau. Les trier demande un exécuteur d'effets ; c'est nommé dans `.agent/roadmap.md`.
 *
 * **Un artefact absent ne rend rien de jouable**, même stance que `RiftboundActivatedAdds` : les
 * artefacts sont gitignorés et une copie fraîche du dépôt n'en a aucun tant que
 * `riftbound:ast:generate` n'a pas tourné. Une carte dont on ne sait pas si elle a des capacités
 * n'est pas une carte sans capacité.
 */
final readonly class RiftboundPlayableCards
{
    /** 140 — la classification du corpus qui fait d'une carte une unité. */
    public const UNIT_TYPE = 'unit';

    /** 179 — un token n'est pas une carte, et n'est jamais en main. */
    private const TOKEN_TYPE = 'token';

    public function __construct(
        private RiftboundHandView $hands,
        private RiftboundBaseView $baseView,
        private RiftboundCardAstReader $ast,
        private PaymentSolver $solver,
    ) {
    }

    /**
     * Les cartes de la main de ce siège qu'il peut jouer, dans l'ordre de la main.
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @return list<RiftboundPlayableCard>
     */
    public function of(Boardgame $board, int $seatIndex, array $base): array
    {
        return $this->among($board, $seatIndex, $base, $board->player($seatIndex)->hand->cards());
    }

    /**
     * La carte que le **Pending Chain Item** de ce siège est en train de jouer, avec les façons de
     * payer son coût telles qu'elles sont *maintenant*.
     *
     * Elle est relue plutôt que mémorisée dans l'item, et c'est le même choix qu'ailleurs : le coût
     * vient du corpus et les options sont une fonction pure du plateau, donc les recalculer rend la
     * même réponse et ne peut pas se désynchroniser d'un snapshot. Ce que l'item garde, c'est ce
     * qu'aucun calcul ne retrouve — le choix déjà fait (355.15).
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     */
    public function pending(Boardgame $board, int $seatIndex, array $base): ?RiftboundPlayableCard
    {
        $item = $board->chain()->oldestPending();

        if ($item === null || $item->controllerIndex !== $seatIndex) {
            return null;
        }

        $card = $board->chain()->zone->find($item->instanceId);

        return $card === null ? null : ($this->among($board, $seatIndex, $base, [$card])[0] ?? null);
    }

    /**
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     * @param list<CardInstance> $cards
     *
     * @return list<RiftboundPlayableCard>
     */
    private function among(Boardgame $board, int $seatIndex, array $base, array $cards): array
    {
        $player = $board->player($seatIndex);
        $sources = $this->sourcesOn($base);

        $playable = [];
        foreach ($this->hands->describe($cards) as $card) {
            if (!$this->isVanillaUnit($card)) {
                continue;
            }

            $cost = CardCost::printed(
                is_int($card['energy'] ?? null) ? $card['energy'] : null,
                is_int($card['power'] ?? null) ? $card['power'] : null,
                array_values(array_map(strval(...), $card['domains'] ?? [])),
            );

            $options = $this->solver->options($cost, $sources, $player->energy(), $player->powerPool());
            if ($options === []) {
                continue;
            }

            $playable[] = new RiftboundPlayableCard(
                instanceId: (string) $card['instanceId'],
                cardId: (string) $card['cardId'],
                card: $card,
                cost: $cost,
                // 351.1 — une unité est un permanent, donc elle résout dès sa finalisation (337.2).
                kind: ChainItemKind::Permanent,
                options: $options,
            );
        }

        return $playable;
    }

    /**
     * Une carte jouable de la main, retrouvée par son instance — `null` si elle ne l'est pas.
     *
     * **Le même calcul que `of()` et pas un raccourci**, ce qui est le point : le chemin qui
     * exécute et celui qui énumère doivent répondre à la même question par le même code, sinon la
     * liste offerte et ce que le serveur accepte finissent par diverger.
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     */
    public function find(Boardgame $board, int $seatIndex, array $base, string $instanceId): ?RiftboundPlayableCard
    {
        foreach ($this->of($board, $seatIndex, $base) as $playable) {
            if ($playable->instanceId === $instanceId) {
                return $playable;
            }
        }

        return null;
    }

    /**
     * Tout ce que ce plateau peut activer pour payer (357.1.a).
     *
     * **Deux sources par rune**, et c'est la 164.2 : l'épuiser rend de l'Energy, la recycler rend
     * du Power de son domaine, et rien n'interdit les deux à la suite (`PaymentSource`
     * `#deux-par-rune`). Une rune déjà épuisée ne garde que la seconde.
     *
     * Les runes **flottantes** n'y sont pas : elles sont au fond du Rune Deck (416.1.b) et ne sont
     * plus sur le plateau. Reprendre l'une d'elles est une annulation d'interface, pas une source.
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @return list<PaymentSource>
     */
    private function sourcesOn(array $base): array
    {
        $sources = [];

        // 429.2 — tout ce qui donne quelque chose quand on l'épuise : une rune par la règle, un
        // Gear par son texte. La vue a déjà résolu lequel, et on ne le refait pas.
        foreach ($base['adds'] as $card) {
            $adds = $this->addsOf($card);
            if ($adds === null || ($card['exhausted'] ?? false) === true) {
                continue;
            }

            $sources[] = new PaymentSource(
                instanceId: (string) $card['instanceId'],
                cardId: (string) $card['cardId'],
                mode: PaymentMode::Exhaust,
                adds: $adds,
                domain: $this->baseView->domainOf($card),
            );
        }

        // 164.2.b — le Recycle, qui n'appartient qu'aux runes, épuisées ou non.
        foreach ($base['runes'] as $rune) {
            $domain = $this->baseView->domainOf($rune);
            if ($domain === null) {
                // 164.2.b.1 — sans domaine connu, ce Power n'a pas de couleur : ne pas l'offrir est
                // le même refus que `RefusalCode::RuneDomainUnknown`, pris en amont.
                continue;
            }

            $sources[] = new PaymentSource(
                instanceId: (string) $rune['instanceId'],
                cardId: (string) $rune['cardId'],
                mode: PaymentMode::Recycle,
                adds: AddAbility::recycledRunePower($domain),
                domain: $domain,
            );
        }

        return $sources;
    }

    /**
     * @param array<string, mixed> $card
     */
    private function addsOf(array $card): ?AddAbility
    {
        $adds = is_array($card['adds'] ?? null) ? $card['adds'] : null;

        return $adds === null ? null : new AddAbility($adds['resource'], $adds['domain'], $adds['amount']);
    }

    /**
     * Voir `#vanilla` — la définition mesurée, pas déclarée.
     *
     * @param array<string, mixed> $card
     */
    private function isVanillaUnit(array $card): bool
    {
        $types = $card['types'] ?? [];

        if (!in_array(self::UNIT_TYPE, $types, true) || in_array(self::TOKEN_TYPE, $types, true)) {
            return false;
        }

        $artifact = $this->ast->read((string) $card['cardId']);

        return $artifact !== null && ($artifact['abilities'] ?? null) === [];
    }
}
