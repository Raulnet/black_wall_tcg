<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service;

use App\Core\Contract\DeckLegalityInterface;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Deck\Legality\LegalityCheck;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\DeckBuild\RiftboundDomainIdentity;

/**
 * Checklist de construction d'un deck Riftbound (`getdesign.md` §12.3).
 *
 * **Chaque numéro cité a été relu dans `document/RiftboundCoreRules_en_EN.md`**, et trois
 * d'entre eux contredisent ce qu'on croit savoir en regardant une liste de deck :
 *
 * - Le **Chosen Champion fait partie des 40** (103.2 : « A Main Deck of at least 40 cards:
 *   A Chosen Champion Unit, as well as Units, Gear, and Spells »). Le corpus le range dans
 *   une section à part — 39 + 1 — donc compter la seule section `main` afficherait 39/40 et
 *   déclarerait illégal chaque deck préconstruit du jeu.
 * - Le main deck est « **at least** 40 », pas exactement 40 : un deck de 42 cartes est
 *   légal. Une vérification d'égalité serait un faux positif permanent.
 * - Le nombre de **Battlefields vient du mode de jeu**, pas de la construction (103.4.a).
 *   Les trois viennent de 485.4.a, la règle du Duel — le seul mode que ce projet couvre
 *   (`CLAUDE.md`). En mode Match c'est la même valeur mais une autre règle, et en FFA une
 *   autre valeur : ce nombre n'a pas sa place dans une constante générique.
 *
 * Et un dernier point, qui est le plus important : **le règlement ne parle pas de
 * sideboard.** Zéro occurrence dans les 2 484 lignes. Le corpus en contient pourtant, donc
 * la ligne existe — mais en `UNKNOWN`, comme une hypothèse ouverte, jamais en `PASS`.
 */
final readonly class RiftboundDeckLegality implements DeckLegalityInterface
{
    /** 103.2 — « A Main Deck of **at least** 40 cards », Chosen Champion compris. */
    private const MAIN_DECK_MINIMUM = 40;

    /** 103.3.a — « 12 Rune Cards ». */
    private const RUNE_DECK_SIZE = 12;

    /** 485.4.a — chaque joueur fournit trois Battlefields **en mode Duel**. */
    private const DUEL_BATTLEFIELDS = 3;

    /** 103.2.b — jusqu'à 3 exemplaires d'une même carte nommée. */
    private const MAX_COPIES = 3;

    /**
     * 825 — **Unique** : « Your deck can have only 1 card with this name. »
     *
     * Le mot-clé est repéré sur sa forme **entre crochets**, qui est la façon dont le corpus
     * écrit tous ses mots-clés (`[Unique] (Your deck can have only 1 card with this name.)`).
     * Ce n'est donc pas une recherche de sous-chaîne dans de la prose : le mot seul, sans
     * crochets, n'apparaît nulle part dans les 1181 textes de règles.
     *
     * L'index faisant autorité pour les mots-clés reste `KeywordDictionary.json` et les
     * artefacts CardAst, mais ils ne sont pas en base : les lire ici obligerait cette
     * vérification à ouvrir 1181 fichiers. Trois cartes du corpus sont concernées.
     */
    private const UNIQUE_MARKER = '[Unique]';

    public function __construct(private RiftboundDomainIdentity $identity)
    {
    }

    /**
     * @param array<string, DeckCard[]> $sections
     * @return LegalityCheck[]
     */
    public function checks(Deck $deck, array $sections): array
    {
        // Le champion est compté avec le main deck : c'est la 40e carte au sens de 103.2.
        $mainDeck = $this->copies($sections, 'main') + $this->copies($sections, 'champion');

        return array_values(array_filter([
            $this->exactly('Champion Legend', $this->copies($sections, 'legend'), 1, '103.1'),
            $this->atLeast('Main deck', $mainDeck, self::MAIN_DECK_MINIMUM, '103.2'),
            $this->exactly('Rune deck', $this->copies($sections, 'rune'), self::RUNE_DECK_SIZE, '103.3.a'),
            $this->exactly(
                'Battlefields',
                $this->copies($sections, 'battlefield'),
                self::DUEL_BATTLEFIELDS,
                '485.4.a',
            ),
            $this->domainIdentity($deck, $sections),
            $this->copyLimit($sections),
            $this->uniqueNames($sections),
            $this->battlefieldNames($sections),
            $this->banned($sections),
            $this->sideboard($sections),
        ]));
    }

    /**
     * 103.1.b — l'identité de domaine, dictée par le Champion Legend et rappelée pour le
     * rune deck (103.3.a.1) et les battlefields (103.4.b). C'est la contrainte la plus
     * structurante de la construction, et elle manquait à cette liste.
     *
     * Une carte multi-domaine n'est permise que dans une identité contenant **tous** ses
     * domaines (103.1.b.4) : le test est donc « a-t-elle un domaine que l'identité n'a
     * pas », jamais « partage-t-elle un domaine ».
     *
     * Sans Legend il n'y a pas d'identité, donc rien à vérifier — c'est un état normal d'un
     * deck en construction, pas un échec, et la ligne disparaît plutôt que d'accuser à vide.
     *
     * @param array<string, DeckCard[]> $sections
     */
    private function domainIdentity(Deck $deck, array $sections): ?LegalityCheck
    {
        $identity = $this->identity->of($deck);
        if ($identity === []) {
            return null;
        }

        $offenders = [];
        foreach ($sections as $section => $lines) {
            if ($section === 'legend') {
                continue; // Le Legend *est* l'identité ; il ne peut pas s'y contredire.
            }

            foreach ($lines as $line) {
                $card = $line->getCard();
                if ($card !== null && !$this->identity->allows($card, $identity)) {
                    $offenders[] = (int) $card->getId();
                }
            }
        }

        return new LegalityCheck(
            $offenders === []
                ? sprintf('Domain Identity respected (%s)', implode(' / ', $identity))
                : sprintf('%d card(s) outside the Domain Identity', count($offenders)),
            $offenders === [] ? LegalityCheck::PASS : LegalityCheck::FAIL,
            '103.1.b',
            $offenders,
        );
    }

    /**
     * 825 — une carte **Unique** ne peut être présente qu'en un seul exemplaire, quel que
     * soit le nombre d'exemplaires que 103.2.b autoriserait par ailleurs.
     *
     * @param array<string, DeckCard[]> $sections
     */
    private function uniqueNames(array $sections): ?LegalityCheck
    {
        $copiesByName = [];
        $idsByName = [];

        foreach (['main', 'champion'] as $section) {
            foreach ($sections[$section] ?? [] as $line) {
                $card = $line->getCard();
                if (!$card instanceof CardRiftbound || !str_contains((string) $card->getRulesText(), self::UNIQUE_MARKER)) {
                    continue;
                }

                $name = (string) $card->getName();
                $copiesByName[$name] = ($copiesByName[$name] ?? 0) + $line->getQuantity();
                $idsByName[$name][] = (int) $card->getId();
            }
        }

        // Aucune carte Unique dans le deck : la ligne n'a rien à dire, et une ligne « rien à
        // signaler » sur une contrainte qui ne s'applique pas allonge la liste pour rien.
        if ($copiesByName === []) {
            return null;
        }

        $over = array_keys(array_filter($copiesByName, static fn (int $c): bool => $c > 1));

        return new LegalityCheck(
            $over === []
                ? 'Unique constraint respected'
                : sprintf('%d Unique card(s) in more than one copy', count($over)),
            $over === [] ? LegalityCheck::PASS : LegalityCheck::FAIL,
            '825',
            array_merge(...array_map(static fn (string $name): array => $idsByName[$name], $over)) ?: [],
        );
    }

    /**
     * 103.4.c — « Cannot include more than one of a Battlefield of the same name when there
     * are more than one required for the deck ». En Duel il en faut trois (485.4.a), donc
     * la condition est toujours remplie et la contrainte s'applique toujours.
     *
     * @param array<string, DeckCard[]> $sections
     */
    private function battlefieldNames(array $sections): LegalityCheck
    {
        $copiesByName = [];
        $idsByName = [];

        foreach ($sections['battlefield'] ?? [] as $line) {
            $card = $line->getCard();
            if ($card === null) {
                continue;
            }

            $name = (string) $card->getName();
            $copiesByName[$name] = ($copiesByName[$name] ?? 0) + $line->getQuantity();
            $idsByName[$name][] = (int) $card->getId();
        }

        $duplicates = array_keys(array_filter($copiesByName, static fn (int $c): bool => $c > 1));

        return new LegalityCheck(
            $duplicates === []
                ? 'Battlefields all differently named'
                : sprintf('%d duplicated Battlefield name(s)', count($duplicates)),
            $duplicates === [] ? LegalityCheck::PASS : LegalityCheck::FAIL,
            '103.4.c',
            $duplicates === [] ? [] : array_merge(...array_map(
                static fn (string $name): array => $idsByName[$name],
                $duplicates,
            )),
        );
    }

    /** Une taille imposée à l'unité près. */
    private function exactly(string $label, int $actual, int $expected, string $rule): LegalityCheck
    {
        return new LegalityCheck(
            sprintf('%s %d / %d', $label, $actual, $expected),
            $actual === $expected ? LegalityCheck::PASS : LegalityCheck::FAIL,
            $rule,
        );
    }

    /** Un plancher : au-dessus, c'est légal — d'où le « ≥ » écrit, pas un « / ». */
    private function atLeast(string $label, int $actual, int $minimum, string $rule): LegalityCheck
    {
        return new LegalityCheck(
            sprintf('%s %d (≥ %d)', $label, $actual, $minimum),
            $actual >= $minimum ? LegalityCheck::PASS : LegalityCheck::FAIL,
            $rule,
        );
    }

    /**
     * 103.2.b — la limite porte sur le **nom**, pas sur l'id : « deux cartes ont des noms
     * différents même si elles représentent le même personnage » (103.2.b.2), et
     * inversement une réimpression partage le nom. Compter par id laisserait passer un deck
     * illégal contenant six exemplaires du même sort en deux éditions.
     *
     * @param array<string, DeckCard[]> $sections
     */
    private function copyLimit(array $sections): LegalityCheck
    {
        $copiesByName = [];
        $idsByName = [];

        foreach (['main', 'champion'] as $section) {
            foreach ($sections[$section] ?? [] as $line) {
                $name = (string) $line->getCard()?->getName();
                $copiesByName[$name] = ($copiesByName[$name] ?? 0) + $line->getQuantity();
                $idsByName[$name][] = (int) $line->getCard()?->getId();
            }
        }

        $over = array_keys(array_filter($copiesByName, static fn (int $c): bool => $c > self::MAX_COPIES));

        return new LegalityCheck(
            $over === []
                ? sprintf('At most %d copies per name', self::MAX_COPIES)
                : sprintf('%d card(s) over %d copies', count($over), self::MAX_COPIES),
            $over === [] ? LegalityCheck::PASS : LegalityCheck::FAIL,
            '103.2.b',
            // Le nom est la clé de la règle, mais l'écran a besoin d'ids pour atteindre la
            // ligne : deux impressions d'un même nom sont deux ids, et toutes deux fautives.
            $over === [] ? [] : array_merge(...array_map(
                static fn (string $name): array => $idsByName[$name],
                $over,
            )),
        );
    }

    /**
     * 103.2.e — « Subject to card legality of the Format being played ». Le drapeau `banned`
     * est saisi à la main et ne dit rien du format ; il vaut donc « interdite dans le format
     * qui nous intéresse », et cette ligne ne prétend pas plus.
     *
     * @param array<string, DeckCard[]> $sections
     */
    private function banned(array $sections): LegalityCheck
    {
        $banned = [];
        foreach ($sections as $lines) {
            foreach ($lines as $line) {
                $card = $line->getCard();
                if ($card?->isBanned() === true) {
                    $banned[] = (int) $card->getId();
                }
            }
        }

        return new LegalityCheck(
            $banned === [] ? 'No banned card' : sprintf('%d banned card(s)', count($banned)),
            $banned === [] ? LegalityCheck::PASS : LegalityCheck::FAIL,
            '103.2.e',
            $banned,
        );
    }

    /**
     * Le sideboard reste sans numéro citable, mais plus pour la raison d'origine.
     *
     * Les **règles de base** ne le mentionnent nulle part — vérifié deux fois, zéro
     * occurrence. Le **règlement de tournoi** (`document/RiftboundTournamentRules_en_EN.md`,
     * section 403) le définit bien, et jusqu'à sa taille : « dictated by the competition
     * format », donc pas un nombre non plus.
     *
     * Citer `403` serait pourtant une **erreur grave**, et c'est le piège que cette méthode
     * documente : les deux documents partagent l'espace de numérotation. `403` est
     * « Sideboard » dans le règlement de tournoi et « Determine Total Cost » dans les règles
     * de base — or c'est ce dernier que la base contient et que `/api/rules/riftbound/403`
     * renverrait. La puce de règle ouvrirait donc une règle de coût d'abilité en guise de
     * justification, ce qui est exactement le « numéro plausible » que le projet interdit.
     *
     * La ligne reste donc en `UNKNOWN` jusqu'à ce que le règlement de tournoi soit importé
     * avec son propre espace de citation.
     *
     * @param array<string, DeckCard[]> $sections
     */
    private function sideboard(array $sections): ?LegalityCheck
    {
        $copies = $this->copies($sections, 'sideboard');

        return $copies === 0 ? null : new LegalityCheck(
            sprintf('Sideboard %d — size set by the competition format, not by the core rules', $copies),
            LegalityCheck::UNKNOWN,
        );
    }

    /** @param array<string, DeckCard[]> $sections */
    private function copies(array $sections, string $section): int
    {
        return array_reduce(
            $sections[$section] ?? [],
            static fn (int $total, DeckCard $line): int => $total + $line->getQuantity(),
            0,
        );
    }
}
