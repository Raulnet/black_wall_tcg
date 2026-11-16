<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Query;

use App\Core\Deck\Entity\DeckAnalyse;
use App\Core\Deck\Query\DeckAnalysisSummary;
use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckAnalyse;

/**
 * L'analyse d'un deck, telle que la colonne du builder la dessine.
 *
 * **Rien n'est recalculé ici.** `DeckAnalysisSummary` porte déjà les décisions de
 * `getdesign.md` §12.4 — une seule teinte et un pic étiqueté seul pour la courbe, le
 * neutre en segment à part dans l'équilibre, la **pire** consistance de domaine plutôt
 * qu'une moyenne — et c'est exactement le même objet qui alimente la fiche de deck. Les
 * deux écrans ne peuvent donc pas afficher deux chiffres différents pour la même question.
 *
 * Ce qui s'ajoute ici est la **fraîcheur**, et elle n'est pas décorative : un chiffre dont
 * on ne sait pas s'il est encore vrai est pire qu'un chiffre absent (§6.1). La réponse
 * porte donc toujours la révision analysée, la date du calcul et la version d'algorithme.
 */
final readonly class RiftboundAnalysisSerializer
{
    /**
     * Cette réponse sait-elle dire l'analyse de ce jeu ? Seulement celle de Riftbound, pour la raison de
     * `RiftboundKpiPage::supports()` : elle lit les colonnes nommées de Riftbound (one-piece E3/4.1, ADR 0204).
     */
    public function supports(?Game $game): bool
    {
        return $game?->getSlug() === RiftboundDeckAnalyse::GAME_SLUG;
    }

    /**
     * @return array<string, mixed>
     */
    public function analysis(DeckAnalyse $analysis, int $deckRevision, int $analysedRevision): array
    {
        $summary = DeckAnalysisSummary::fromAnalysis($analysis);

        return [
            'revision' => $analysedRevision,
            'computedAt' => $summary->computedAt->format(DATE_ATOM),
            // Le nom du champ est celui du §7.5 ; la valeur est la version de l'algorithme,
            // seule chose que le projet versionne réellement pour une analyse.
            'schemaVersion' => $analysis->getAlgorithmVersion(),
            // Périmée dès que le deck a bougé depuis le calcul. Le client ne vide pas le
            // panneau pour autant : des chiffres légèrement anciens et **marqués comme tels**
            // valent mieux qu'un trou.
            'stale' => $analysedRevision !== $deckRevision,
            'changesSince' => max(0, $deckRevision - $analysedRevision),
            'kpis' => $this->kpis($summary),
            'curve' => $summary->costCurve,
            'domainBalance' => $summary->domainBalance,
            'meters' => $this->meters($summary),
        ];
    }

    /**
     * Les deux KPI de tête.
     *
     * **Aucune valeur n'est colorée**, et c'est une décision, pas un oubli : les seuils qui
     * feraient qu'une probabilité est « bonne » ou « risquée » relèvent du métier et ne sont
     * pas décidables avant qu'un corpus de decks existe (`getdesign.md` §20). Colorer sans
     * seuil reviendrait à inventer le seuil.
     *
     * @return list<array<string, mixed>>
     */
    private function kpis(DeckAnalysisSummary $summary): array
    {
        return [
            [
                'key' => 'keepable-opening-hand',
                'label' => 'Keepable opening hand',
                'value' => self::percent($summary->keepableOpeningHand),
                'unit' => '%',
                'hint' => 'Share of opening hands worth keeping.',
            ],
            [
                'key' => 'rune-consistency',
                'label' => 'Rune consistency',
                'value' => self::percent($summary->runeConsistency),
                'unit' => '%',
                // La pire des domaines, pas la moyenne : un deck qui sort un domaine à 99 %
                // et l'autre à 60 % ne joue pas ses cartes bi-domaine, et la moyenne le cache.
                'hint' => $summary->runeConsistencyTurn === null
                    ? 'Worst domain.'
                    : sprintf('Worst domain, by turn %d.', $summary->runeConsistencyTurn),
            ],
        ];
    }

    /**
     * Les jauges. `min`/`max`/`value` sortent d'ici parce que le client en fait un
     * `role="meter"` avec ses `aria-value*` — les inventer côté client donnerait une jauge
     * dont l'annonce et le dessin peuvent diverger.
     *
     * @return list<array<string, mixed>>
     */
    private function meters(DeckAnalysisSummary $summary): array
    {
        $meters = [];

        if ($summary->keepableOpeningHand !== null) {
            $meters[] = [
                'key' => 'opening-hand',
                'label' => 'Keepable opening hand',
                'value' => self::percent($summary->keepableOpeningHand),
                'min' => 0,
                'max' => 100,
                'unit' => '%',
            ];
        }

        if ($summary->runeConsistency !== null) {
            $meters[] = [
                'key' => 'rune-consistency',
                'label' => 'Rune consistency (worst domain)',
                'value' => self::percent($summary->runeConsistency),
                'min' => 0,
                'max' => 100,
                'unit' => '%',
            ];
        }

        // L'épuisement est un **tour**, pas un pourcentage : sa borne haute est la portée du
        // calcul, sinon la jauge serait pleine dès qu'un deck tient plus de cent tours.
        //
        // La borne doit être strictement supérieure à zéro, et ce n'est pas une précaution
        // théorique : un deck en cours de construction n'a pas encore de portée d'analyse,
        // ce qui donnait `min = max = 0` avec `valuenow = 1` — une jauge à la fois vide de
        // sens et invalide au sens d'ARIA, où `valuenow` doit tenir dans l'intervalle.
        if ($summary->exhaustionTurn !== null && ($summary->validThroughTurn ?? 0) > 0) {
            $meters[] = [
                'key' => 'deck-exhaustion',
                'label' => 'Deck exhausted on turn',
                'value' => $summary->exhaustionTurn,
                'min' => 0,
                'max' => $summary->validThroughTurn,
                'unit' => '',
            ];
        }

        return $meters;
    }

    /**
     * Une probabilité en pourcentage.
     *
     * Les KPI sortent en **fraction** (0 → 1), et l'écran affiche des pourcentages : c'est
     * `deck/_analysis.html.twig` qui multiplie par 100 aujourd'hui. La conversion se fait
     * ici plutôt que côté client pour que la valeur envoyée soit celle de l'`aria-valuenow`
     * comme celle du texte — une jauge dont l'annonce dit « 1 » et le libellé « 100 % » est
     * la divergence exacte que le `role="meter"` doit éviter.
     */
    private static function percent(?float $value): ?float
    {
        return $value === null ? null : round($value * 100, 1);
    }
}
