<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Query;

use App\Core\Deck\Entity\DeckAnalyse;
use App\Core\Deck\Query\DeckAnalysisSummary;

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
            'details' => $this->details($analysis),
        ];
    }

    /**
     * Le détail, replié par défaut : les KPI que le résumé ne montre pas.
     *
     * **Le résumé lit 5 charges utiles sur 27.** Les 22 autres sont calculées, stockées, et
     * n'étaient lues par personne — de la valeur payée et invisible. Ce bloc les expose sans
     * toucher au résumé, qui reste ce qu'il est : les quelques nombres qu'on regarde en
     * construisant. Le détail est ce qu'on ouvre quand une question précise se pose.
     *
     * **C'est ici et pas dans `DeckAnalysisSummary` parce que ces nombres sont du Riftbound
     * pur** — du Might, des runes, des battlefields. Le Core stocke des charges utiles dont il
     * ignore la forme (`.agent/database.md`) et le résumé générique ne parle que de ce que
     * tout TCG a. Un `guaranteedPerTurn` dans le Core serait un concept de jeu remonté d'un
     * étage.
     *
     * Chaque section est un titre et des lignes `label / value`, jamais un graphe : un graphe
     * demande une décision de lecture (§12.4) et ces nombres n'en ont pas encore. Une valeur
     * absente sort à `null` et s'affiche `—`, jamais 0 — un deck sans source de points et un
     * deck dont on n'a pas mesuré les points ne sont pas la même chose.
     *
     * @return list<array{title: string, rows: list<array{label: string, value: string|null}>}>
     */
    private function details(DeckAnalyse $analysis): array
    {
        $draw = $analysis->getDrawPotential();
        $rune = $analysis->getRunePotential();
        $board = $analysis->getBoardPressure();
        $combat = $analysis->getCombatModifiers();
        $tokens = $analysis->getTokenPressure();
        $removal = $analysis->getRemovalDensity();
        $points = $analysis->getPointScoring();
        $battlefields = $analysis->getBattlefieldSelection();
        $legend = $analysis->getLegendProfile();
        $speed = $analysis->getInteractionSpeed();

        return array_values(array_filter([
            $this->section('Self-supply', [
                ['Extra draw, unconditional', self::count($draw, 'ceiling', 'cards')],
                ['Cards drawing behind a trigger', self::count($draw, 'conditionalCards')],
                ['Draws whose size is board state', self::count($draw, 'scaledCards')],
                ['Resources added per turn', self::count($rune, 'perTurnCeiling')],
                ['…of which guaranteed', self::count($rune, 'guaranteedPerTurn')],
                ['…earmarked, out of the ceiling', self::count($rune, 'restrictedPerTurn')],
            ]),
            $this->section('Board', [
                ['Unit copies', self::count($board, 'unitCopies')],
                ['Printed Might', self::count($board, 'totalMight')],
                ['Mean Might', self::number($board, 'meanMight')],
                ['Might per rune', self::number($board, 'mightPerRune')],
                ['Might attacking', self::count($combat, 'attackMight')],
                ['Might defending', self::count($combat, 'defenceMight')],
                ['Token bodies', self::count($tokens, 'tokenCopies')],
                ['Token Might', self::count($tokens, 'tokenMight')],
            ]),
            $this->section('Answers', [
                ['Removal copies', self::count($removal, 'removalCopies')],
                ['…unconditional', self::count($removal, 'unconditionalCopies')],
                ['Counterspells', self::count($removal, 'counterCopies')],
                ['Playable on the opponent turn', self::count($speed, 'openCopies')],
                ['Cheapest of those', self::count($speed, 'cheapestCost')],
            ]),
            $this->section('Scoring', [
                ['Victory Score', self::count($points, 'victoryScore', 'points')],
                ['Cards scoring a point', self::count($points, 'scoringCards')],
                ['…without conquering or holding', self::count($points, 'offBattlefieldCopies')],
                ['…that must be paid for', self::count($points, 'paidCards')],
                ['Guaranteed points', self::count($points, 'guaranteedPoints')],
                ['Battlefield points, weighted', self::number($points, 'battlefieldPoints')],
                ['Outright win conditions', self::count($points, 'winConditionCards')],
                ['Battlefields reachable', self::count($battlefields, 'maxInPlay')],
                ['Legend engine from turn', self::count($legend, 'engineFromTurn')],
            ]),
        ]));
    }

    /**
     * Une section, ou `null` si elle n'a rien à dire.
     *
     * Une section entièrement vide vient d'une analyse trop ancienne pour porter ces
     * colonnes ; l'afficher pleine de tirets ferait passer une version pour un deck sans
     * plateau.
     *
     * @param list<array{0: string, 1: string|null}> $rows
     *
     * @return array{title: string, rows: list<array{label: string, value: string|null}>}|null
     */
    private function section(string $title, array $rows): ?array
    {
        $filled = array_filter($rows, static fn (array $row): bool => $row[1] !== null);
        if ($filled === []) {
            return null;
        }

        return [
            'title' => $title,
            'rows' => array_map(
                static fn (array $row): array => ['label' => $row[0], 'value' => $row[1]],
                $rows,
            ),
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private static function count(array $payload, string $key, string $unit = ''): ?string
    {
        if (!array_key_exists($key, $payload) || $payload[$key] === null) {
            return null;
        }

        return trim(((string) (int) $payload[$key]) . ' ' . $unit);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private static function number(array $payload, string $key): ?string
    {
        if (!array_key_exists($key, $payload) || $payload[$key] === null) {
            return null;
        }

        return number_format((float) $payload[$key], 2);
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
