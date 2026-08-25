<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\AddAbility;
use App\Plugin\Riftbound\Game\Play\PaymentMode;
use App\Plugin\Riftbound\Game\Play\PaymentSource;

/**
 * **357.1.a** — tout ce qu'un plateau peut activer pour payer, énuméré **une seule fois**.
 *
 * <a id="pourquoi-extrait"></a>
 * ## Pourquoi c'est un service et non une méthode privée
 *
 * Cette énumération vivait dans `RiftboundPlayableCards`, qui était son unique lecteur : « quelles
 * cartes de ma main puis-je payer ? ». La 377 lui en donne un second — « quelles **capacités** de
 * mon plateau puis-je payer ? » (403, 404) —, et les deux posent exactement la même question au
 * même plateau. La recopier aurait produit deux listes qui doivent dire la même chose, c'est-à-dire
 * la forme de défaut que `RiftboundSessionProjection` `#jamais-deux-listes` a déjà payée deux fois
 * sur les sondes de pas.
 *
 * **Rien n'a changé de comportement en déménageant** : c'est le même corps, les mêmes deux règles,
 * et les mêmes exclusions. Un test le tient depuis les deux appelants.
 *
 * <a id="deux-par-rune"></a>
 * **Deux sources par rune**, et c'est la 164.2 : l'épuiser rend de l'Energy (164.2.a), la recycler
 * rend du Power de son domaine (164.2.b), et rien n'interdit les deux à la suite
 * (`PaymentSource` `#deux-par-rune`). Une rune déjà épuisée ne garde que la seconde.
 *
 * Les runes **flottantes** n'y sont pas : elles sont au fond du Rune Deck (416.1.b) et ne sont plus
 * sur le plateau. Reprendre l'une d'elles est une annulation d'interface, pas une source.
 */
final readonly class RiftboundPaymentSources
{
    public function __construct(private RiftboundBaseView $baseView)
    {
    }

    /**
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @return list<PaymentSource>
     */
    public function on(array $base): array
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

    /** @param array<string, mixed> $card */
    private function addsOf(array $card): ?AddAbility
    {
        $adds = is_array($card['adds'] ?? null) ? $card['adds'] : null;

        return $adds === null ? null : new AddAbility($adds['resource'], $adds['domain'], $adds['amount']);
    }
}
