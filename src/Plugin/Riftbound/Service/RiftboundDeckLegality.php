<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service;

use App\Core\Card\Entity\Card;
use App\Core\Card\Legality\BannedCards;
use App\Core\Card\Legality\CardLegalityResolver;
use App\Core\Contract\DeckLegalityInterface;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Deck\Legality\LegalityCheck;
use App\Core\Game\Entity\Classification;
use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;
use App\Plugin\Riftbound\Service\DeckBuild\RiftboundDomainIdentity;

/**
 * Checklist de construction d'un deck Riftbound (`getdesign.md` §12.3).
 *
 * **Chaque numéro cité a été relu dans `document/RiftboundCoreRules_en_EN.md`**, et trois
 * d'entre eux contredisent ce qu'on croit savoir en regardant une liste de deck :
 *
 * - Le **Chosen Champion fait partie des 40** (103.3 : « A Main Deck of at least 40 cards:
 *   A Chosen Champion Unit, as well as Units, Gear, and Spells »). Le corpus le range dans
 *   une section à part — 39 + 1 — donc compter la seule section `main` afficherait 39/40 et
 *   déclarerait illégal chaque deck préconstruit du jeu.
 * - Le main deck est « **at least** 40 », pas exactement 40 : un deck de 42 cartes est
 *   légal. Une vérification d'égalité serait un faux positif permanent.
 * - Le nombre de **Battlefields vient du mode de jeu**, pas de la construction (103.5.a).
 *   Les trois viennent de 487.4.a, la règle du Duel — le seul mode que ce projet couvre
 *   (`CLAUDE.md`). En mode Match c'est la même valeur mais une autre règle, et en FFA une
 *   autre valeur : ce nombre n'a pas sa place dans une constante générique.
 *
 * Et un dernier point, qui est le plus important : **le règlement ne parle pas de
 * sideboard.** Zéro occurrence dans les 2 484 lignes. Le corpus en contient pourtant, donc
 * la ligne existe — mais en `OPEN`, comme une contrainte non établie, jamais en `PASS`.
 *
 * **Deux entrées, une seule implémentation**, et c'est ce qui empêche la divergence que le
 * deck builder et l'analyse auraient sinon fabriquée : le builder passe ses `DeckCard`
 * groupés par section ([`checks()`](#)), l'analyse passe la composition **post-sideboard**
 * qu'elle mesure ([`checksForComposition()`](#)), et les deux se rejoignent aussitôt sur la
 * même liste de piles. Deux réponses à « ce deck est-il légal » auraient fini par se
 * contredire, et personne n'aurait su laquelle croire.
 *
 * Le service possède aussi la **banlist résolue** ([`bannedCards()`](#)) : le KPI 25 la reçoit
 * de lui plutôt que d'interroger la base, ce qui garde le KPI fonction pure de ce qu'on lui
 * donne et laisse un seul endroit décider quel format répond.
 */
final readonly class RiftboundDeckLegality implements DeckLegalityInterface
{
    /** 103.3 — « A Main Deck of **at least** 40 cards », Chosen Champion compris. */
    private const MAIN_DECK_MINIMUM = 40;

    /** 103.4.a — « 12 Rune Cards ». */
    private const RUNE_DECK_SIZE = 12;

    /** 487.4.a — chaque joueur fournit trois Battlefields **en mode Duel**. */
    private const DUEL_BATTLEFIELDS = 3;

    /** 103.3.b — jusqu'à 3 exemplaires d'une même carte nommée. */
    private const MAX_COPIES = 3;

    /**
     * 103.3.a.2 — les deux classifications qu'un Chosen Champion doit porter **ensemble**.
     *
     * Aucun `originId` du corpus ne se répète d'une catégorie à l'autre — `champion` n'est
     * qu'un superType, `unit` qu'un cardType — donc `hasClassification()` les distingue sans
     * filtrer par catégorie, comme il le fait déjà pour `signature`.
     */
    private const CHAMPION = 'champion';

    private const UNIT = 'unit';

    /**
     * 103.3.d — un deck ne peut contenir que **3 cartes Signature au total**, quel que soit
     * leur nom (103.3.d.1), et toutes doivent porter le tag du Champion Legend (103.3.d.2).
     *
     * La contrainte porte sur une **somme**, pas sur un nom : c'est la seule limite de
     * construction du jeu qui compte des cartes différentes ensemble, et c'est pourquoi
     * 103.3.b ne l'attrape pas — trois Signature à 1 exemplaire chacune respectent la limite
     * de copies et peuvent quand même la violer à la quatrième.
     */
    private const MAX_SIGNATURE_CARDS = 3;

    private const SIGNATURE = 'signature';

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

    /**
     * **002, la Golden Rule** : « Card text supersedes rules text. Whenever a card
     * fundamentally contradicts the rules, the card's indication is what is true. »
     *
     * C'est la règle qui autorise une carte à sortir de 103.3.b, et `Spiderling` le fait :
     * « Your deck can have any number of cards named Spiderling. » Sans cette exception, la
     * checklist déclarait illégale une liste **légale en tournoi** — le mode d'échec le plus
     * coûteux qu'elle puisse avoir, puisqu'il fait corriger ce qui était juste.
     *
     * **L'index faisant autorité est le CardAst**, qui range déjà la clause dans son
     * vocabulaire fermé de permissions (`permissionId: any_number_of_copies_in_deck`) plutôt
     * que dans de la prose. Cette classe ne le lit pas, pour la raison déjà écrite au-dessus
     * de `UNIQUE_MARKER` : les artefacts ne sont pas en base, ils sont gitignorés, et un
     * clone frais qui ne les a pas régénérés ferait **revenir le faux positif en silence** —
     * une checklist dont la justesse dépend d'un dossier généré est pire qu'une checklist
     * qui lit un texte imprimé.
     *
     * La phrase est donc reconnue sur `rules_text`, et **ancrée sur « deck can have »** : les
     * 17 autres occurrences de « any number of » du corpus parlent toutes d'effets en jeu
     * (déplacer des unités, dépenser des buffs), aucune de construction de deck. Une seule
     * carte sur 1 180 est concernée aujourd'hui, et `RiftboundUnlimitedCopiesTest` compare
     * les **deux listes complètes** — celle du texte et celle des artefacts — pour que la
     * divergence soit un test rouge et non une surprise.
     */
    private const UNLIMITED_COPIES_MARKER = 'deck can have any number of cards named';

    private const GAME_SLUG = 'riftbound';

    public function __construct(
        private RiftboundDomainIdentity $identity,
        private CardLegalityResolver $legality,
    ) {
    }

    public function supports(Game $game): bool
    {
        return $game->getSlug() === self::GAME_SLUG;
    }

    /**
     * La checklist depuis les lignes du deck builder.
     *
     * @param array<string, DeckCard[]> $sections
     *
     * @return LegalityCheck[]
     */
    public function checks(Deck $deck, array $sections, ?string $format = null): array
    {
        $piles = [];
        foreach ($sections as $section => $lines) {
            $piles[$section] = [];
            foreach ($lines as $line) {
                $card = $line->getCard();
                if ($card !== null) {
                    $piles[$section][] = ['card' => $card, 'quantity' => $line->getQuantity()];
                }
            }
        }

        return $this->build(
            $piles,
            $this->identity->of($deck),
            $this->bannedCards($deck->getGame(), $format),
        );
    }

    /**
     * La même checklist, sur la composition que l'analyse mesure.
     *
     * C'est bien **la composition post-sideboard** qui est vérifiée, et non le deck sur
     * disque : tous les autres chiffres d'une analyse décrivent cette composition-là, et une
     * ligne de légalité qui parlerait d'un autre deck que les 27 KPI d'à côté serait pire
     * qu'absente. Un build de manche 2 doit être légal comme un autre (488).
     *
     * @return LegalityCheck[]
     */
    public function checksForComposition(
        ?Game $game,
        RiftboundDeckComposition $composition,
        ?string $format = null,
    ): array {
        $legend = $composition->championLegend;

        return $this->build(
            $this->pilesOf($composition),
            $legend === null ? [] : $this->identity->of($this->legendOnlyDeck($legend)),
            $this->bannedCards($game, $format),
        );
    }

    /**
     * La banlist qui répond, pour que le KPI 25 la reçoive au lieu de la chercher.
     *
     * Sans jeu il n'y a pas de format possible : le repli sur `Card::$banned` est alors la
     * seule réponse disponible, et c'est celle que le résolveur donne.
     */
    public function bannedCards(?Game $game, ?string $format = null): BannedCards
    {
        return $game === null
            ? new BannedCards(null, BannedCards::SOURCE_FLAG)
            : $this->legality->forGame($game, $format);
    }

    /**
     * @param array<string, list<array{card: Card, quantity: int}>> $piles
     * @param list<string>                                          $identity
     *
     * @return LegalityCheck[]
     */
    private function build(array $piles, array $identity, BannedCards $banned): array
    {
        // Le champion est compté avec le main deck : c'est la 40e carte au sens de 103.3.
        $mainDeck = $this->copies($piles, 'main') + $this->copies($piles, 'champion');

        return array_values(array_filter([
            $this->exactly('Champion Legend', 'legend', $this->copies($piles, 'legend'), 1, '103.2'),
            $this->atLeast('Main deck', 'mainDeck', $mainDeck, self::MAIN_DECK_MINIMUM, '103.3'),
            $this->exactly('Rune deck', 'runeDeck', $this->copies($piles, 'rune'), self::RUNE_DECK_SIZE, '103.4.a'),
            $this->exactly(
                'Battlefields',
                'battlefields',
                $this->copies($piles, 'battlefield'),
                self::DUEL_BATTLEFIELDS,
                '487.4.a',
            ),
            $this->domainIdentity($piles, $identity),
            $this->chosenChampion($piles),
            $this->copyLimit($piles),
            $this->signatureLimit($piles),
            $this->uniqueNames($piles),
            $this->battlefieldNames($piles),
            $this->banned($piles, $banned),
            $this->sideboard($piles),
        ]));
    }

    /**
     * 103.2.b — l'identité de domaine, dictée par le Champion Legend et rappelée pour le
     * rune deck (103.4.a.1) et les battlefields (103.5.b). C'est la contrainte la plus
     * structurante de la construction, et elle manquait à cette liste.
     *
     * Une carte multi-domaine n'est permise que dans une identité contenant **tous** ses
     * domaines (103.2.b.4) : le test est donc « a-t-elle un domaine que l'identité n'a
     * pas », jamais « partage-t-elle un domaine ». Il vit dans `RiftboundDomainIdentity`,
     * qui est aussi ce que lit le KPI 22 — une seule réponse à une seule question.
     *
     * Sans Legend il n'y a pas d'identité, donc rien à vérifier — c'est un état normal d'un
     * deck en construction, pas un échec, et la ligne disparaît plutôt que d'accuser à vide.
     *
     * @param array<string, list<array{card: Card, quantity: int}>> $piles
     * @param list<string>                                          $identity
     */
    private function domainIdentity(array $piles, array $identity): ?LegalityCheck
    {
        if ($identity === []) {
            return null;
        }

        $offenders = [];
        foreach ($piles as $section => $lines) {
            if ($section === 'legend') {
                continue; // Le Legend *est* l'identité ; il ne peut pas s'y contredire.
            }

            foreach ($lines as $line) {
                if (!$this->identity->allows($line['card'], $identity)) {
                    $offenders[] = (int) $line['card']->getId();
                }
            }
        }

        return new LegalityCheck(
            $offenders === []
                ? sprintf('Domain Identity respected (%s)', implode(' / ', $identity))
                : sprintf('%d card(s) outside the Domain Identity', count($offenders)),
            $offenders === [] ? LegalityCheck::PASS : LegalityCheck::FAIL,
            '103.2.b',
            $offenders,
            'domainIdentity',
            count($offenders),
            0,
        );
    }

    /**
     * 103.3.a.2 — le Chosen Champion doit être **une unité champion** dont un tag de
     * champion correspond à un tag du Champion Legend.
     *
     * **Deux conditions, et le règlement insiste lui-même sur la seconde** en donnant
     * l'exemple qui les sépare : « Tibbers has the tag *Annie*, but it is a signature unit,
     * not a champion unit. It cannot be your Chosen Champion, even if your Champion Legend
     * has the tag *Annie*. » Une carte peut donc porter le bon tag et rester interdite. Les
     * deux échecs portent des libellés distincts pour cette raison — dire « tag qui ne
     * correspond pas » d'un Tibbers serait faux, son tag correspond.
     *
     * **Pourquoi ici alors que le KPI 22 calcule déjà `championTagMatch`.** Le KPI répond à
     * « les tags correspondent-ils », qui est une lecture ; la légalité répond à « ce deck
     * est-il jouable », qui est un verdict, et les deux ne coïncident pas : `championTagMatch`
     * ne teste pas la moitié « unité champion », parce que ce n'est pas sa question. Le trou
     * s'est vu sur un deck réel du corpus — un Legend Kennen avec `Nocturne, Horrifying`
     * comme Chosen Champion passait les neuf contrôles, illégal sous 103.3.a.2, et le seul
     * indice était un `championTagMatch: false` enfoui dans une autre charge utile que
     * `deckLegal` ne lit pas.
     *
     * **Les tags sont comparés sur leur `originId` brut, sans slug**, contrairement au KPI 22
     * qui slugifie parce qu'il *publie* la liste. Ici les deux côtés viennent de la même
     * table de classifications : l'égalité d'`originId` est exacte et ne peut pas diverger
     * d'une normalisation, alors que deux slugifications écrites à deux endroits, si.
     *
     * Sans Legend ou sans Chosen Champion la ligne disparaît, comme celle de l'identité de
     * domaine : une liste incomplète est un deck en construction, pas un deck fautif.
     *
     * **Et elle disparaît aussi quand les cartes n'ont aucune classification**, ce qui est la
     * seule subtilité de cette méthode. C'est la distinction que `CardLegalityResolver` fait
     * déjà pour la banlist : « ce champion ne porte pas le supertype champion » et « les
     * classifications de ce champion ne sont pas chargées » produisent le même ensemble vide
     * et disent le contraire l'un de l'autre. Le cas n'est pas théorique —
     * `RiftboundCorpusLegalityTest` balaie les fichiers de deck sans base et ne donne à ses
     * cartes qu'un nom et un texte de règles, si bien qu'une première version de ce contrôle
     * déclarait illégaux les **33 decks du corpus**, tous pour la même mauvaise raison.
     *
     * @param array<string, list<array{card: Card, quantity: int}>> $piles
     */
    private function chosenChampion(array $piles): ?LegalityCheck
    {
        $legend = ($piles['legend'][0] ?? null)['card'] ?? null;
        $champion = ($piles['champion'][0] ?? null)['card'] ?? null;
        if (!$legend instanceof Card || !$champion instanceof Card) {
            return null;
        }

        if (count($legend->getClassifications()) === 0 || count($champion->getClassifications()) === 0) {
            return null;
        }

        $cardIds = [(int) $champion->getId()];
        $legendTags = $this->tagOriginIds($legend);
        $championTags = $this->tagOriginIds($champion);
        $shared = array_values(array_intersect($legendTags, $championTags));

        $isChampionUnit = $this->hasClassification($champion, self::CHAMPION)
            && $this->hasClassification($champion, self::UNIT);

        if (!$isChampionUnit) {
            return $this->chosenChampionCheck(
                sprintf('Chosen Champion %s is not a champion unit', (string) $champion->getName()),
                LegalityCheck::FAIL,
                $cardIds,
                implode(', ', $championTags),
                implode(', ', $legendTags),
            );
        }

        if ($shared === []) {
            return $this->chosenChampionCheck(
                sprintf(
                    'Chosen Champion %s carries no champion tag of the Legend',
                    (string) $champion->getName(),
                ),
                LegalityCheck::FAIL,
                $cardIds,
                implode(', ', $championTags),
                implode(', ', $legendTags),
            );
        }

        return $this->chosenChampionCheck(
            sprintf('Chosen Champion matches the Legend (%s)', implode(', ', $shared)),
            LegalityCheck::PASS,
            [],
            implode(', ', $shared),
            implode(', ', $legendTags),
        );
    }

    /** @param list<int> $cardIds */
    private function chosenChampionCheck(
        string $label,
        string $status,
        array $cardIds,
        string $actual,
        string $expected,
    ): LegalityCheck {
        return new LegalityCheck($label, $status, '103.3.a.2', $cardIds, 'chosenChampion', $actual, $expected);
    }

    /**
     * Les `originId` des tags d'une carte, bruts.
     *
     * @return list<string>
     */
    private function tagOriginIds(Card $card): array
    {
        $ids = [];
        foreach ($card->getClassifications() as $classification) {
            if ($classification->getCategory() !== Classification::CATEGORY_TAG) {
                continue;
            }

            $originId = $classification->getOriginId();
            if ($originId !== null) {
                $ids[] = $originId;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * 825 — une carte **Unique** ne peut être présente qu'en un seul exemplaire, quel que
     * soit le nombre d'exemplaires que 103.3.b autoriserait par ailleurs.
     *
     * @param array<string, list<array{card: Card, quantity: int}>> $piles
     */
    private function uniqueNames(array $piles): ?LegalityCheck
    {
        $copiesByName = [];
        $idsByName = [];

        foreach (['main', 'champion'] as $section) {
            foreach ($piles[$section] ?? [] as $line) {
                $card = $line['card'];
                if (!$card instanceof CardRiftbound
                    || !str_contains((string) $card->getRulesText(), self::UNIQUE_MARKER)) {
                    continue;
                }

                $name = (string) $card->getName();
                $copiesByName[$name] = ($copiesByName[$name] ?? 0) + $line['quantity'];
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
            $over === [] ? [] : array_merge(...array_map(
                static fn (string $name): array => $idsByName[$name],
                $over,
            )),
            'uniqueNames',
            count($over),
            0,
        );
    }

    /**
     * 103.5.c — « Cannot include more than one of a Battlefield of the same name when there
     * are more than one required for the deck ». En Duel il en faut trois (487.4.a), donc
     * la condition est toujours remplie et la contrainte s'applique toujours.
     *
     * @param array<string, list<array{card: Card, quantity: int}>> $piles
     */
    private function battlefieldNames(array $piles): LegalityCheck
    {
        [$copiesByName, $idsByName] = $this->byName($piles, ['battlefield']);

        $duplicates = array_keys(array_filter($copiesByName, static fn (int $c): bool => $c > 1));

        return new LegalityCheck(
            $duplicates === []
                ? 'Battlefields all differently named'
                : sprintf('%d duplicated Battlefield name(s)', count($duplicates)),
            $duplicates === [] ? LegalityCheck::PASS : LegalityCheck::FAIL,
            '103.5.c',
            $duplicates === [] ? [] : array_merge(...array_map(
                static fn (string $name): array => $idsByName[$name],
                $duplicates,
            )),
            'battlefieldNames',
            count($duplicates),
            0,
        );
    }

    /** Une taille imposée à l'unité près. */
    private function exactly(string $label, string $subject, int $actual, int $expected, string $rule): LegalityCheck
    {
        return new LegalityCheck(
            sprintf('%s %d / %d', $label, $actual, $expected),
            $actual === $expected ? LegalityCheck::PASS : LegalityCheck::FAIL,
            $rule,
            [],
            $subject,
            $actual,
            $expected,
        );
    }

    /** Un plancher : au-dessus, c'est légal — d'où le « ≥ » écrit, pas un « / ». */
    private function atLeast(string $label, string $subject, int $actual, int $minimum, string $rule): LegalityCheck
    {
        return new LegalityCheck(
            sprintf('%s %d (≥ %d)', $label, $actual, $minimum),
            $actual >= $minimum ? LegalityCheck::PASS : LegalityCheck::FAIL,
            $rule,
            [],
            $subject,
            $actual,
            $minimum,
        );
    }

    /**
     * 103.3.b — la limite porte sur le **nom**, pas sur l'id : « deux cartes ont des noms
     * différents même si elles représentent le même personnage » (103.3.b.2), et
     * inversement une réimpression partage le nom. Compter par id laisserait passer un deck
     * illégal contenant six exemplaires du même sort en deux éditions.
     *
     * Le Chosen Champion est compté avec le main deck, et c'est 103.3.b.1 qui le dit
     * explicitement : « This includes your Chosen Champion » — un deck peut jouer Volibear
     * comme champion **et** 2 exemplaires de plus, pas 3.
     *
     * **Les cartes qui se dispensent elles-mêmes de la limite sont retirées du compte**, pas
     * comptées puis pardonnées : la règle 002 dit que le texte de la carte *est* ce qui est
     * vrai, donc la limite ne s'applique pas à ce nom-là — elle n'est pas violée avec
     * excuse. Voir `UNLIMITED_COPIES_MARKER`. Le libellé les nomme quand il y en a : une
     * ligne verte à côté de 23 exemplaires est incompréhensible si elle ne dit pas pourquoi.
     *
     * @param array<string, list<array{card: Card, quantity: int}>> $piles
     */
    private function copyLimit(array $piles): LegalityCheck
    {
        [$copiesByName, $idsByName] = $this->byName($piles, ['main', 'champion']);

        $exempt = $this->unlimitedNames($piles);
        $limited = array_diff_key($copiesByName, array_flip($exempt));

        $over = array_keys(array_filter($limited, static fn (int $c): bool => $c > self::MAX_COPIES));

        return new LegalityCheck(
            $this->copyLimitLabel($over, $exempt),
            $over === [] ? LegalityCheck::PASS : LegalityCheck::FAIL,
            '103.3.b',
            // Le nom est la clé de la règle, mais l'écran a besoin d'ids pour atteindre la
            // ligne : deux impressions d'un même nom sont deux ids, et toutes deux fautives.
            $over === [] ? [] : array_merge(...array_map(
                static fn (string $name): array => $idsByName[$name],
                $over,
            )),
            'copyLimit',
            $limited === [] ? 0 : max($limited),
            self::MAX_COPIES,
        );
    }

    /**
     * @param list<string> $over
     * @param list<string> $exempt
     */
    private function copyLimitLabel(array $over, array $exempt): string
    {
        if ($over !== []) {
            return sprintf('%d card(s) over %d copies', count($over), self::MAX_COPIES);
        }

        $label = sprintf('At most %d copies per name', self::MAX_COPIES);

        return $exempt === []
            ? $label
            : sprintf('%s — except %s, unlimited by its own text (002)', $label, implode(', ', $exempt));
    }

    /**
     * Les noms que 103.3.b ne borne pas, parce que leur propre texte le dit (002).
     *
     * @param array<string, list<array{card: Card, quantity: int}>> $piles
     *
     * @return list<string>
     */
    private function unlimitedNames(array $piles): array
    {
        $names = [];
        foreach (['main', 'champion'] as $section) {
            foreach ($piles[$section] ?? [] as $line) {
                $card = $line['card'];
                if ($card instanceof CardRiftbound && self::allowsAnyNumber((string) $card->getRulesText())) {
                    $names[(string) $card->getName()] = true;
                }
            }
        }

        return array_keys($names);
    }

    /**
     * Exposée pour que `RiftboundUnlimitedCopiesTest` confronte cette lecture à celle des
     * artefacts CardAst sur le corpus entier, plutôt que de la répliquer et de dériver.
     */
    public static function allowsAnyNumber(string $rulesText): bool
    {
        return str_contains(strtolower($rulesText), self::UNLIMITED_COPIES_MARKER);
    }

    /**
     * 103.3.d — au plus 3 cartes Signature **au total**, noms confondus (103.3.d.1).
     *
     * La seule contrainte de construction qui additionne des cartes différentes, donc la
     * seule que la limite par nom de 103.3.b ne peut pas attraper. La ligne disparaît quand
     * le deck n'en tient aucune, comme celle de `Unique`.
     *
     * 103.3.d.2 exige en plus que chaque Signature porte le tag du Champion Legend. Ce n'est
     * pas vérifié ici : le tag du Legend est une classification du corpus et l'appariement
     * vit dans le KPI 22 (`championTagMatch`), qui le fait sur le Chosen Champion. L'étendre
     * aux Signature demande de lire les tags des deux côtés — c'est une ligne de plus, pas
     * une ligne fausse, et l'écrire à moitié ici serait une seconde réponse.
     *
     * @param array<string, list<array{card: Card, quantity: int}>> $piles
     */
    private function signatureLimit(array $piles): ?LegalityCheck
    {
        $copies = 0;
        $ids = [];
        foreach (['main', 'champion'] as $section) {
            foreach ($piles[$section] ?? [] as $line) {
                if (!$this->hasClassification($line['card'], self::SIGNATURE)) {
                    continue;
                }

                $copies += $line['quantity'];
                $ids[] = (int) $line['card']->getId();
            }
        }

        if ($ids === []) {
            return null;
        }

        return new LegalityCheck(
            sprintf('Signature cards %d / %d', $copies, self::MAX_SIGNATURE_CARDS),
            $copies <= self::MAX_SIGNATURE_CARDS ? LegalityCheck::PASS : LegalityCheck::FAIL,
            '103.3.d',
            $copies <= self::MAX_SIGNATURE_CARDS ? [] : $ids,
            'signatureCards',
            $copies,
            self::MAX_SIGNATURE_CARDS,
        );
    }

    /**
     * 103.3.e — « Subject to card legality of the Format being played ».
     *
     * La ligne nomme désormais le format quand il y en a un. Quand la réponse vient du
     * drapeau `Card::$banned`, elle ne le nomme pas — et le dit, plutôt que de laisser croire
     * qu'un format a été consulté.
     *
     * @param array<string, list<array{card: Card, quantity: int}>> $piles
     */
    private function banned(array $piles, BannedCards $list): LegalityCheck
    {
        $banned = [];
        foreach ($piles as $lines) {
            foreach ($lines as $line) {
                if ($list->isBanned($line['card'])) {
                    $banned[] = (int) $line['card']->getId();
                }
            }
        }

        $where = $list->isFormatKnown()
            ? sprintf(' in %s', (string) $list->format)
            : ' (no format named — hand-curated flag)';

        return new LegalityCheck(
            $banned === []
                ? sprintf('No banned card%s', $where)
                : sprintf('%d banned card(s)%s', count($banned), $where),
            $banned === [] ? LegalityCheck::PASS : LegalityCheck::FAIL,
            '103.3.e',
            $banned,
            'bannedCards',
            count($banned),
            0,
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
     * La ligne reste donc en `OPEN` jusqu'à ce que le règlement de tournoi soit importé avec
     * son propre espace de citation. `expected` y est `null`, et c'est la forme même du
     * statut : il n'y a rien à comparer.
     *
     * @param array<string, list<array{card: Card, quantity: int}>> $piles
     */
    private function sideboard(array $piles): ?LegalityCheck
    {
        $copies = $this->copies($piles, 'sideboard');

        return $copies === 0 ? null : new LegalityCheck(
            sprintf('Sideboard %d — size set by the competition format, not by the core rules', $copies),
            LegalityCheck::OPEN,
            null,
            [],
            'sideboard',
            $copies,
            null,
        );
    }

    /**
     * Copies et ids par **nom**, pour les contraintes qui comptent des noms.
     *
     * @param array<string, list<array{card: Card, quantity: int}>> $piles
     * @param list<string>                                          $sections
     *
     * @return array{array<string, int>, array<string, list<int>>}
     */
    private function byName(array $piles, array $sections): array
    {
        $copiesByName = [];
        $idsByName = [];

        foreach ($sections as $section) {
            foreach ($piles[$section] ?? [] as $line) {
                $name = (string) $line['card']->getName();
                $copiesByName[$name] = ($copiesByName[$name] ?? 0) + $line['quantity'];
                $idsByName[$name][] = (int) $line['card']->getId();
            }
        }

        return [$copiesByName, $idsByName];
    }

    /** @param array<string, list<array{card: Card, quantity: int}>> $piles */
    private function copies(array $piles, string $section): int
    {
        return array_reduce(
            $piles[$section] ?? [],
            static fn (int $total, array $line): int => $total + $line['quantity'],
            0,
        );
    }

    private function hasClassification(Card $card, string $originId): bool
    {
        foreach ($card->getClassifications() as $classification) {
            if ($classification->getOriginId() === $originId) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, list<array{card: Card, quantity: int}>>
     */
    private function pilesOf(RiftboundDeckComposition $composition): array
    {
        $single = static fn (?Card $card): array => $card === null
            ? []
            : [['card' => $card, 'quantity' => 1]];

        $spread = static function (array $cards): array {
            $lines = [];
            foreach ($cards as $entry) {
                $lines[] = ['card' => $entry['card'], 'quantity' => $entry['quantity']];
            }

            return $lines;
        };

        return [
            'legend' => $single($composition->championLegend),
            'champion' => $single($composition->chosenChampion),
            'main' => $spread($composition->mainCards),
            'rune' => $spread($composition->runeCards),
            'battlefield' => $spread($composition->battlefields),
            'sideboard' => $spread($composition->sideboardCards),
        ];
    }

    /**
     * `RiftboundDomainIdentity::of()` lit un `Deck` parce que c'est ce que le builder a sous
     * la main. La composition, elle, porte déjà le Legend résolu : plutôt que de dupliquer la
     * lecture des domaines ici — la duplication même que cette étape supprime ailleurs — on
     * lui présente un deck d'une seule ligne.
     */
    private function legendOnlyDeck(Card $legend): Deck
    {
        $deck = new Deck();
        $deck->addDeckCard((new DeckCard())->setCard($legend)->setQuantity(1)->setSection('legend'));

        return $deck;
    }
}
