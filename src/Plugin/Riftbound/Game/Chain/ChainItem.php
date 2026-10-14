<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Chain;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Play\AlternatePlayCost;
use App\Plugin\Riftbound\Game\Play\FormProvenance;
use App\Plugin\Riftbound\Game\Play\ShownOffNote;
use App\Plugin\Riftbound\Game\Replacement\LookBeforeReveal;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\EventIdentity;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * Un item de la Chain (règles 328-329) — **plus qu'une carte, et c'est pour ça qu'il existe**.
 *
 * `Boardgame` portait une `Zone` de `CardInstance` nommée `chain`, ce qui suffit à répondre « quel
 * carton est posé là » et à rien d'autre. Or la FEPR (337-340) pose trois questions qu'une carte
 * ne sait pas :
 *
 * | Question | Champ | Règle |
 * |---|---|---|
 * | qui doit finir de le jouer, et qui gagne Priority ensuite | `controllerIndex` | 337.1, 337.4, 340.4 |
 * | reste-t-il quelque chose à finaliser | `status` | 329.2, 336, 337.3 |
 * | est-ce une carte ou une capacité | `kind` | 328, 401 |
 *
 * Une capacité activée le montre à elle seule : elle est un item de plein droit (401) et **aucune
 * carte ne quitte sa zone** pour elle. Une Zone de cartes ne peut pas la représenter du tout.
 *
 * <a id="zone"></a>
 * **L'item n'est pas la carte, et les deux coexistent.** La 328 fait de la Chain une *Non-Board
 * Zone* : le carton d'un sort y est physiquement posé pendant qu'il est joué. `Chain` porte donc
 * les deux — cette liste d'items **et** la `Zone` où les cartes attendent — reliées par
 * `instanceId`. Pour une capacité, cet identifiant désigne la **source** (la carte qui la porte),
 * qui elle ne bouge pas.
 *
 * <a id="choices"></a>
 * **`choices` est arrivé avec la task-03, quand le Process of Play a eu de quoi le remplir.** La
 * 355 fait faire les choix d'un item à l'étape 2 de son jeu — Location d'une unité (355.2), modes
 * (355.3), cibles (355.5), coûts additionnels optionnels (355.1.a) — et la 355.15 interdit d'en
 * changer ensuite. Un seul y figure aujourd'hui, `location`, parce qu'un seul a un producteur :
 * les autres supposent des cartes que cette tranche ne joue pas.
 *
 * **C'est un tableau opaque et non des champs nommés**, et c'est le même contrat que
 * `GameSession::$mode` ou `DeckCard::$section` : les clefs sont un vocabulaire du Process of Play,
 * hétérogène par nature (une Location est une zone, un mode est un rang, une cible est une
 * instance). Les nommer un par un ferait grossir cette classe d'un champ nullable par forme de
 * carte du corpus.
 *
 * <a id="capacite-synthetisee"></a>
 * ## `sourceKeyword` — la capacité qu'aucun artefact ne porte (816.1.b, task-57)
 *
 * `sourceAbilityIndex` répond à « **laquelle** des capacités de la source », et cette question
 * suppose qu'il y ait une **liste** où compter. Un `[Temporary]` n'en a pas : la 816.1.b dit que le
 * mot-clef *est* la capacité (« *functionally short for "…kill this"* »), et le corpus le confirme
 * — sur les dix-huit occurrences du mot-clef, **sept** sont un nœud `keyword` nu qui ne dit rien de
 * plus, **huit** sont un `grant_keyword` posé sur une AUTRE carte, et **onze** sont un descripteur
 * de token dont la carte n'imprime rien. Dans les deux derniers cas il n'existe **aucun artefact**
 * où un rang pourrait pointer.
 *
 * D'où un champ à côté du rang, et non un rang fabriqué : `null` dit « cette capacité se lit dans
 * un artefact », un `TriggeredKeyword` dit « c'est la règle qui l'écrit ». Les deux ne peuvent pas
 * être renseignés ensemble, et le détecteur est le seul à poser le second
 * (`RiftboundTriggerDetector` `#temporary-synthetise`).
 *
 * **Ce n'est PAS un troisième `AbilitySection`**, et la nuance décide de ce qui se relit : cet enum
 * répond à « de laquelle des **deux listes** de l'artefact » (136), donc une troisième valeur y
 * affirmerait une troisième liste. Il n'y en a pas — il n'y a pas de liste du tout.
 *
 * <a id="origin"></a>
 * ## `origin` — d'où la carte est partie, et pourquoi ce n'est PAS un `choice`
 *
 * La 354 dit « *Move the card from its **current zone** to the Chain* » et la 420.1.a nomme les
 * deux zones que ce moteur accorde par défaut — la main et la Champion Zone (108.3.d). L'item porte
 * donc la zone d'où la carte vient, `null` pour une **capacité**, dont la source ne bouge pas
 * (`#zone`).
 *
 * **C'est un FAIT et pas une décision** : la 355 réserve `choices` à ce que le joueur arrête à
 * l'étape 2, et personne ne choisit d'où sa carte vient — `PlayCard::begin()` le **constate** en
 * la cherchant. D'où un champ nommé, à côté de `sourceAbilityIndex`, qui est un fait du même genre.
 *
 * **QUATRE valeurs aujourd'hui** — la main et la Champion Zone par défaut (420.1.a), le **Trash**
 * qu'un `[Flow]` ou une instruction ouvre (829.1.b, 420.3, schéma 1.32), et le **Bannissement**
 * depuis le schéma 1.41 (428). La dernière est la plus étroite des quatre : la 420.1.a ne l'ouvre à
 * personne et la 428.4.a réserve le Banish aux Game Effects, donc seul le pas LIÉ d'un `banish` de
 * la même résolution y mène ({@see \App\Plugin\Riftbound\Game\Play\LimitedPlay}
 * `#la-quatrieme-origine`).
 *
 * <a id="alternate-cost"></a>
 * ## `alternateCost` — POUR QUOI la carte a été jouée, à côté de D'OÙ
 *
 * La 829.1.b fait bannir un sort joué « *for its flow cost* », et **seulement** celui-là : les 16
 * rejeux d'effet du corpus (« *play me from your trash* ») et une permission globale jouent depuis
 * la même zone sans bannir. `origin: trash` ne suffit donc pas — voir {@see AlternatePlayCost}
 * `#pourquoi-un-champ`, qui porte le raisonnement.
 *
 * **Son premier lecteur de règle est la reprise** (445.2.a → 358.5, « *the actions taken in this
 * process are undone* ») : rendre la carte à la main quand elle venait de la Champion Zone serait
 * un retour au mauvais endroit, et l'écrire ici d'abord fait de cette reprise une lecture plutôt
 * qu'un choix.
 *
 * <a id="sans-source"></a>
 * ## Un item SANS source — la capacité RETARDÉE (393, schéma 1.39)
 *
 * ```
 * 393. Delayed Abilities are not associated with Units or Gear; they are created by other
 *      Abilities or Spells. As such they are executed when their condition and/or specified time
 *      occurs regardless of whether the source of the Delayed Ability is still on the board or
 *      not.
 * ```
 *
 * C'est le seul item de la Chain dont `instanceId` vaille `null`, et la règle l'écrit en toutes
 * lettres : le sort qui l'a créée a fini de résoudre et sa carte est au Trash. Ce qu'il porte à la
 * place est la **recette** que le plateau porte déjà pour l'entrée en attente — l'adresse du nœud
 * plus le rang du pas ({@see \App\Plugin\Riftbound\Game\Delayed\DelayedAbility} `#la-recette`) —,
 * **recopiée champ par champ** et jamais un renvoi vers l'entrée : une entrée `first` quitte le
 * plateau dès qu'elle a servi, donc un item qui la citerait citerait un disparu.
 *
 * **Le contrôleur est RECOPIÉ de l'entrée** (393, 740.1.a) : c'est celui de la capacité qui a créé
 * l'attente, et jamais le siège dont l'action a produit le fait — une unité amie peut mourir de
 * l'action d'un adversaire.
 *
 * **Les deux moitiés de la recette arrivent ensemble, et l'absence de source EST la marque** : le
 * constructeur lève sur un item sans `instanceId` qui n'aurait pas d'adresse, et sur une adresse
 * sans rang. Un item muet sur la Chain gèlerait la partie à la première résolution.
 */
final class ChainItem implements \JsonSerializable
{
    /**
     * **355 — le préfixe des clefs de choix qui désignent une CIBLE** (`#cibles-choisies`).
     *
     * Il vivait sur `RiftboundTargetChoice`, qui reste son seul écrivain ; il est descendu ici à la
     * task-87 parce qu'un second lecteur est apparu dans `Game/` — la 355.8 se crie à la
     * finalisation, et `ChainProcess` ne connaît aucun service.
     */
    public const TARGET_CHOICE_PREFIX = 'target';

    /** 359.3.e.14 — {@see self::createdKey()}. */
    private const CREATED_KEY_PREFIX = 'created';

    /**
     * <a id="tues-pour-payer"></a>
     * **356.2.b / 356.4.f — le préfixe des objets TUÉS pour payer un coût additionnel « *any number* »**
     * (task-156, schéma 1.64, `Commander Ledros`) : « *Reduce my cost by [Order] for each killed this
     * way* ». Une clef par objet (`additional_kill:{rang}` → `instanceId`), écrite par
     * `PlayCard::killForCost()` au moment où l'objet meurt, et comptée par le site unique du Total
     * Cost ({@see self::killedForAdditionalCost()}).
     *
     * **Pourquoi l'item et pas l'arrêt** : l'arrêt de la 1.44 se referme AVANT le paiement du pool
     * (`closeActivationCost()`), et le prix se rechiffre APRÈS — rien d'autre ne dirait combien
     * d'objets sont morts. Ce n'est pas une cible (355.10.c : un coût ne cible pas), donc pas une
     * clef `target:`.
     */
    public const ADDITIONAL_KILL_PREFIX = 'additional_kill';

    /**
     * <a id="buffs-depenses-pour-payer"></a>
     * **356.2.b / 356.4.f / 702.2.b — le préfixe des unités dont un buff a été DÉPENSÉ pour payer un
     * coût additionnel « *any number* »** (task-160, schéma 1.67, `Kraken Hunter`) : « *Reduce my
     * cost by [Body] for each buff you spend* ». Une clef par buff (`additional_spend_buff:{rang}` →
     * `instanceId` de l'unité), écrite par `PlayCard::spendBuffForCost()` et comptée par le site
     * unique du Total Cost ({@see self::buffsSpentForAdditionalCost()}) — le jumeau de
     * `#tues-pour-payer`, et pour la même raison : l'arrêt se referme avant que le prix se rechiffre.
     */
    public const ADDITIONAL_SPEND_BUFF_PREFIX = 'additional_spend_buff';

    /**
     * <a id="la-might-notee"></a>
     * **808.1.d.3 / 710 — la Might NOTÉE d'une unité qu'un coût payé en résolution a fait partir**
     * (task-165, schéma 1.69, `Rumble, Hotheaded` : « *Reduce its Energy cost by the Might of the unit
     * you recycled* »). Une clef par rang (`noted_might:{rang}` → entier), écrite par l'exécuteur au
     * paiement, AVANT le départ ({@see \App\Plugin\Riftbound\Game\Action\DepartureNote}), et relue par
     * le jeu en résolution que ce même item a parqué : l'unité est sous le Main Deck quand le prix se
     * chiffre, et sa Might n'y vaut plus que l'imprimée (711).
     */
    public const NOTED_MIGHT_PREFIX = 'noted_might';

    /**
     * <a id="le-lieu-du-tue"></a>
     * **355.2.b / 822.3.a — la Location que l'objet tué pour payer occupait AU MOMENT de sa mort**
     * (task-185, schéma 1.82, `Stalking Wolf` : « *You may play me to its battlefield (even if you don't
     * have other units there)* »). Une clef (`additional_kill_location` → `battlefield:N` ou `base:N`),
     * écrite par `PlayCard::killForCost()` AVANT le Kill, et relue par la garde de la 822.3 à la
     * finalisation : l'objet est au Trash quand la question se pose, et rien d'autre ne dirait où il
     * était.
     */
    public const ADDITIONAL_KILL_LOCATION = 'additional_kill_location';

    /**
     * <a id="la-carte-defaussee"></a>
     * **423.1.a / 388.1.b — la carte que la défausse d'un rang a envoyée au Trash** (task-181, schéma
     * 1.79, `Hwei, Brooding Painter` : « *based on the discarded card's type* »). Une clef par carte
     * (`discarded:{rang}:{instance}` → l'instance), écrite par la réponse à la question de la 423.1.a et
     * relue par le Reflexive Trigger qui choisit sa branche par le type
     * ({@see \App\Plugin\Riftbound\Game\Effect\ReflexiveTriggerInstruction} `#le-type-du-defausse`).
     * La défausse ne laisse aucune autre trace qui dise LAQUELLE : le registre du tour dirait une carte
     * défaussée plus tôt quand la main était vide.
     */
    public const DISCARDED_PREFIX = 'discarded';

    /**
     * <a id="lobjet-du-cout"></a>
     * **357.2 / 355.10.c — l'objet qu'un coût d'activation ou additionnel a DÉSIGNÉ en se payant**
     * (task-191, schéma 1.84, `Forgotten Signpost` : « *the unit you exhausted to pay for this
     * ability* »). Une clef (`paid_designation` → `instanceId`), écrite au premier objet épuisé, tué
     * ou — depuis la task-230 — rendu à la main pour payer (les TROIS genres d'objet qu'un coût désigne,
     * `PlayCard` `#rendre-pour-payer`), et relue par la liaison de pas
     * ({@see \App\Plugin\Riftbound\Game\Effect\StepBinding} `#le-rang-du-cout`). Ce n'est pas une cible
     * (355.10.c), donc pas une clef `target:`.
     *
     * **Elle voyage jusqu'à la déclenchée de pose** (task-230, schéma 1.106) : `playFacts()` la porte sur le cri
     * `card_played` en `EventFact::PaidDesignation`, et l'item de la déclenchée la relit par
     * {@see self::paidDesignation()} quand il n'en a aucune à lui — « *the gear you returned* » (`Spirit of the
     * Forge`) est l'objet du coût du PLAY, relu par un autre item.
     */
    public const PAID_DESIGNATION = 'paid_designation';

    /**
     * <a id="la-forme-du-cout"></a>
     * **818.1.c.3 (task-219) — la FORME du coût qu'une activation a déclarée** quand ce coût en a deux
     * (« *[A] or exhaust a friendly unit* », `Blade of the Exile`) : son rang, choisi à la déclaration (402.1) et
     * figé par la 355.15. Une clef de `choices`, donc AUCUN schéma ne monte — la stance des `target:{n}`
     * (`AdditionalCost` `#declare-jamais-derive`) ; un item d'avant n'a pas la clef, et son coût n'avait qu'une forme.
     */
    public const COST_FORM = 'cost_form';

    /**
     * <a id="la-carte-revelee"></a>
     * **425.1 / 388.1 — la carte qu'un rang a RÉVÉLÉE par cette résolution** (task-191, schéma 1.84,
     * `Ivern, Nurturer` : « *Then if you revealed a Bird, Cat, Dog, or Poro, do this:* »). Une clef par
     * rang (`revealed:{rang}` → `instanceId`), écrite par la réponse à la question du lot, et relue par
     * la liaison de pas ({@see \App\Plugin\Riftbound\Game\Effect\StepBinding}) : le registre du tour
     * dirait une révélation antérieure, la main ne dirait plus laquelle.
     */
    public const REVEALED_PREFIX = 'revealed';

    /**
     * <a id="les-cartes-brulees"></a>
     * **441.1 / 388.1 — les cartes qu'un rang a BRÛLÉES par cette résolution** (task-198, schéma 1.87,
     * `Forgotten Relic` : « *[Burn 1]. When you burn a unit this way, do this:* »). Une clef par rang
     * (`burned:{rang}` → la liste des instances), écrite par le Burn et relue par le Reflexive Trigger qui
     * choisit sa branche par le type ({@see \App\Plugin\Riftbound\Game\Effect\ReflexiveTriggerInstruction}
     * `#le-type-du-brule`) : le registre du tour dirait un Burn antérieur.
     */
    public const BURNED_PREFIX = 'burned';

    /**
     * <a id="les-instances-de-repeat"></a>
     * **820.1.c.2 / 820.3 — les instances de `[Repeat]` que l'étape 2 a déclarées** (task-206, schéma 1.92,
     * `Curtain Call`), par leur rang IMPRIMÉ puis accordé. Absente quand la carte n'en a qu'une : « *payé* » est
     * alors la clef `repeat` seule, la lecture exacte d'un état 1.91.
     */
    public const REPEAT_INSTANCES = 'repeat_instances';

    /**
     * <a id="le-montant-choisi"></a>
     * **204.2 / 355.15 — le X d'un « *pay any amount* » que l'étape 2 a déclaré** (task-220, schéma 1.99,
     * `Chronobreak`), un entier ≥ 1 posé avec la clef `amount` ; absente, le X vaut zéro (la forme nue,
     * {@see \App\Plugin\Riftbound\Game\Play\AdditionalCost} `#un-montant-choisi`).
     */
    public const CHOSEN_AMOUNT = 'chosen_amount';

    /**
     * <a id="lobjet-montre"></a>
     * **832.1.c.2 / 832.1.d.1 / 355.15 — ce que l'instance `{rang}` de `[Show Off]` a MONTRÉ** (task-224, schéma
     * 1.102, [ADR 0147](../../../../../docs/adr/0147-schema-1-102-et-cardast-2-188-show-off-la-note-de-lobjet-montre.md)).
     * Une clef par instance (`shown_off:{rang}`, 832.2 : « *Multiple instances of Show Off are treated
     * separately* »), posée par la réponse à l'arrêt de l'étape 2 et figée par la 355.15 : la NOTE de l'objet
     * ({@see ShownOffNote}, prise à l'instant du montré), ou `false` quand le contrôleur a décliné.
     *
     * **Ce n'est pas une cible** (355.7 : « *If a card Picks … they are not Targeted* »), donc pas une clef
     * `target:` — le précédent de `#lobjet-du-cout` : aucune restriction de ciblage ne s'y oppose, aucun cri
     * `chosen` ne part, et la 832.1.c.4 dit que l'objet peut même partir pendant la finalisation sans rien
     * empêcher. Le fait du cri `card_played` se DÉRIVE de ces clefs ({@see self::playFacts()}) : il n'est pas
     * stocké deux fois.
     */
    public const SHOWN_OFF_PREFIX = 'shown_off';

    /** `#lobjet-montre` — la réponse de l'instance `$rank` : la note, ou `null` quand rien n'est montré. */
    public function recordShownOff(int $rank, ?ShownOffNote $note): void
    {
        $this->choose(self::SHOWN_OFF_PREFIX . ':' . $rank, $note === null ? false : $note->jsonSerialize());
    }

    /** `#lobjet-montre` — l'instance `$rank` a-t-elle déjà répondu (montré ou décliné) ? */
    public function hasDecidedShowOff(int $rank): bool
    {
        return array_key_exists(self::SHOWN_OFF_PREFIX . ':' . $rank, $this->choices);
    }

    /** `#lobjet-montre` — la note de l'objet que l'instance `$rank` a montré, ou `null`. */
    public function shownOffAt(int $rank): ?ShownOffNote
    {
        $note = $this->choices[self::SHOWN_OFF_PREFIX . ':' . $rank] ?? null;

        return is_array($note) ? ShownOffNote::fromArray($note) : null;
    }

    /**
     * **La charge utile que lisent l'effet de cet item et le cri `card_played`** : `$facts`, plus le fait
     * `shown_off` DÉRIVÉ des clefs `#lobjet-montre` (832.1.d.1, `EventFact` `#lobjet-montre`). Sans aucune clef
     * `shown_off:`, c'est `$facts` tel quel — la très grande majorité des items.
     */
    public function playFacts(): EventFacts
    {
        $notes = [];
        $decided = false;

        foreach ($this->choices as $key => $value) {
            if (!str_starts_with((string) $key, self::SHOWN_OFF_PREFIX . ':')) {
                continue;
            }

            $decided = true;

            if (is_array($value)) {
                $notes[(int) substr((string) $key, strlen(self::SHOWN_OFF_PREFIX) + 1)] = $value;
            }
        }

        // 355.10.c (task-230) — `#lobjet-du-cout` : l'objet que le coût du play a désigné, porté au cri.
        $facts = $this->paidDesignationOfThePlay() === null
            ? $this->facts
            : $this->facts->with(EventFact::PaidDesignation, $this->paidDesignationOfThePlay());

        if (!$decided) {
            return $facts;
        }

        ksort($notes);

        return $facts->with(
            EventFact::ShownOff,
            $notes === [] ? false : (string) json_encode((object) $notes, JSON_THROW_ON_ERROR),
        );
    }

    /**
     * `#les-cartes-brulees` — les cartes brûlées au rang `$rank`.
     *
     * @param list<string> $instanceIds
     */
    public function recordBurned(int $rank, array $instanceIds): void
    {
        $this->choose(self::BURNED_PREFIX . ':' . $rank, $instanceIds);
    }

    /**
     * `#les-cartes-brulees`, vide quand ce rang n'a rien brûlé.
     *
     * @return list<string>
     */
    public function burnedAt(int $rank): array
    {
        $burned = $this->choices[self::BURNED_PREFIX . ':' . $rank] ?? [];

        return is_array($burned) ? array_values(array_filter($burned, is_string(...))) : [];
    }

    /** `#lobjet-du-cout` — écrite une fois, au premier objet désigné pour payer. */
    public function recordPaidDesignation(string $instanceId): void
    {
        if (!array_key_exists(self::PAID_DESIGNATION, $this->choices)) {
            $this->choose(self::PAID_DESIGNATION, $instanceId);
        }
    }

    /**
     * `#lobjet-du-cout`, ou `null` quand aucun coût n'a rien désigné : la clef de CET item, sinon l'objet que le coût
     * du play a désigné et que le cri `card_played` a porté jusqu'ici (task-230, `EventFact` `#lobjet-du-cout-paye`).
     */
    public function paidDesignation(): ?string
    {
        return $this->paidDesignationOfThePlay() ?? $this->facts->paidDesignation();
    }

    /** `#lobjet-du-cout` — la clef écrite sur CET item par son propre paiement. */
    private function paidDesignationOfThePlay(): ?string
    {
        $paid = $this->choices[self::PAID_DESIGNATION] ?? null;

        return is_string($paid) ? $paid : null;
    }

    /** `#la-carte-revelee` — la carte révélée au rang `$rank`. */
    public function recordRevealed(int $rank, string $instanceId): void
    {
        $this->choose(self::REVEALED_PREFIX . ':' . $rank, $instanceId);
    }

    /** `#la-carte-revelee`, ou `null` quand ce rang n'a rien révélé. */
    public function revealedAt(int $rank): ?string
    {
        $revealed = $this->choices[self::REVEALED_PREFIX . ':' . $rank] ?? null;

        return is_string($revealed) ? $revealed : null;
    }

    /**
     * `#la-carte-defaussee` — les cartes que la défausse de ce rang a notées, dans l'ordre des réponses.
     *
     * @return list<string>
     */
    public function discardedAt(int $stepIndex): array
    {
        $prefix = self::DISCARDED_PREFIX . ':' . $stepIndex . ':';
        $noted = [];

        foreach ($this->choices as $key => $value) {
            if (str_starts_with((string) $key, $prefix) && is_string($value)) {
                $noted[] = $value;
            }
        }

        return $noted;
    }

    /**
     * 445.1 — voir `#lenergie-payee`. Hors du constructeur parce que ce n'est pas un fait de
     * l'étape 2 : l'item existe **avant** que quoi que ce soit soit payé (337.1).
     */
    private ?int $energyPaid = null;

    /**
     * 420.4.a — le siège qui a JOUÉ ce sort quand son contrôle a changé (`#le-controleur-change`),
     * `null` tant qu'il n'a pas changé — la clef `playedBy` est alors ABSENTE du payload.
     */
    private ?int $playedBy = null;

    /**
     * @param string|null $instanceId la carte jouée, ou la **source** de la capacité activée — voir le docblock `#zone` ; **`null` pour une capacité RETARDÉE**, qui n'en a aucune (393, `#sans-source`)
     * @param int $controllerIndex 337.1 : c'est lui qui doit finir de jouer l'item, et 337.4/340.4 lui rendent Priority
     * @param array<string, mixed> $choices 355 — les choix faits à l'étape 2, immuables ensuite (355.15)
     * @param int|null $sourceAbilityIndex **laquelle** des capacités de la source, ou `null` si l'item EST une carte — voir `#quelle-capacite`
     * @param AbilitySection $sourceAbilitySection de LAQUELLE des deux listes ce rang parle (136, `AbilitySection` `#un-rang-ne-suffit-plus`) — les deux se numérotent à partir de zéro, donc le rang seul est ambigu
     * @param ZoneId|null $origin 420.1.a — la zone d'où la carte est partie (`Hand` ou `ChampionZone`), `null` pour une capacité — voir `#origin`
     * @param bool $awaitsController 402.1 — cette capacité a-t-elle encore des étapes de jeu pour son contrôleur ? Voir `#devoir`
     * @param TriggeredKeyword|null $sourceKeyword 816.1.b — le mot-clef qui ÉCRIT cette capacité, quand aucun artefact ne la porte — voir `#capacite-synthetisee`
     * @param AlternatePlayCost|null $alternateCost 829.1.c.1 — le coût ALTERNATIF pour lequel la carte a été jouée, `null` quand c'est le sien — voir `#alternate-cost`
     * @param EffectAddress|null $delayedAddress 391.2/393 — la RECETTE de la capacité retardée que cet item porte, `null` pour tout item qui a une source — voir `#sans-source`
     * @param int|null $delayedStepIndex le rang du pas `delayed` dans l'effet que `$delayedAddress` désigne, `null` avec elle
     * @param EventFacts $facts **la CHARGE UTILE du fait qui a fait partir cette capacité** (task-98, schéma 1.42) — voir `#les-faits`
     */
    public function __construct(
        public readonly ?string $instanceId,
        /**
         * <a id="le-controleur-change"></a>
         * **191.3 / 751 — le contrôleur d'un SORT peut changer sur la Chain** (`Mystic Reversal`,
         * task-162, schéma 1.68) : il n'est donc plus `readonly`, et {@see self::transferControl()}
         * est son SEUL écrivain. Le siège qui l'a JOUÉ reste lisible ({@see self::playedByIndex()}).
         */
        public int $controllerIndex,
        public readonly ChainItemKind $kind,
        private ChainItemStatus $status = ChainItemStatus::Pending,
        private array $choices = [],
        public readonly ?int $sourceAbilityIndex = null,
        public readonly ?ZoneId $origin = null,
        public readonly bool $awaitsController = false,
        public readonly AbilitySection $sourceAbilitySection = AbilitySection::RulesText,
        public readonly ?TriggeredKeyword $sourceKeyword = null,
        public readonly ?AlternatePlayCost $alternateCost = null,
        public readonly ?EffectAddress $delayedAddress = null,
        public readonly ?int $delayedStepIndex = null,
        public readonly EventFacts $facts = new EventFacts(),
        /**
         * <a id="lidentite-du-fait"></a>
         * **L'IDENTITÉ du fait qui a fait partir cette capacité** (412.1, 383.4.a — schéma 1.52).
         *
         * Elle est portée par l'item pour la raison qui y met déjà `$facts` (`#les-faits`) : ce que
         * le fait ÉTAIT ne se relit plus à la résolution, la file d'événements étant drainée à la
         * détection. Ce qu'elle ajoute aux NOMBRES de la 1.42 est **qui** a accompli l'action
         * (412.1) et **à quoi** elle est arrivée (383.4.a) —
         * {@see \App\Plugin\Riftbound\Game\Trigger\EventIdentity} `#a-cote-des-nombres`.
         *
         * **Une capacité RETARDÉE s'en sert autrement, et c'est la même clef** (391.2) : son
         * `instanceId` porte alors ce que l'effet retardé VISE, recopié à l'inscription depuis la
         * table de la 355.15 du sort qui l'a créée ({@see \App\Plugin\Riftbound\Game\Delayed\DelayedAbility}
         * `#surveille-et-vise`). Un item n'a qu'un « objet venu du dehors », donc un second champ
         * aurait été deux façons de dire la même chose à deux lecteurs.
         *
         * **Vide sur tout item qu'un joueur a joué lui-même** — un sort n'a été fait partir par
         * rien, et c'est la stance de `$facts`.
         */
        public readonly EventIdentity $identity = new EventIdentity(),
        /**
         * <a id="la-capacite-empruntee"></a>
         * **479.3 — la carte dont le TEXTE est joué, quand ce n'est pas celle de la source**
         * (task-149, schéma 1.60, `Heimerdinger, Inventor`).
         *
         * « *I have all [Exhaust] abilities of all friendly legends, units, and gear* » accorde à
         * la source les capacités d'AUTRES cartes : l'item a Heimerdinger pour SOURCE (c'est lui qui
         * s'épuise, et « *me* » le désigne, 359.3.f.1) et la capacité d'une autre carte pour
         * TEXTE. `null` dit « le texte est celui de la source », ce qui est le cas de tout autre
         * item — la clef est alors ABSENTE du payload. Le rang `sourceAbilityIndex` se lit dans la
         * liste de CETTE carte-ci ({@see self::effectAddress()} `#ladresse`).
         */
        public readonly ?string $borrowedCardId = null,
        /**
         * <a id="la-branche-reflexe"></a>
         * **388 / 389.1 — la BRANCHE d'un Reflexive Trigger que cet item exécute** (task-162, schéma
         * 1.68, ADR 0099). Un item de capacité créé par la résolution d'une autre (« *Do one of the
         * following based on its domain* », `Twisted Fate, Gambler`) porte la même source et le même
         * rang de capacité que celle-ci — son ORIGINE —, et ce rang dit laquelle de ses branches il
         * est ({@see \App\Plugin\Riftbound\Game\Effect\ReflexiveTriggerInstruction}). `null` sur tout
         * autre item, ABSENTE du payload alors.
         *
         * <a id="la-branche-dun-sort"></a>
         * **Un SORT pose aussi un Reflexive Trigger** (schéma 1.93, task-207, ADR 0134 — `Wild Claw` : « *Then you may
         * do this: Empower it* ») : l'item est une capacité de la carte du sort, SANS rang de capacité
         * (`sourceAbilityIndex` absent), et son adresse est l'effet de la carte. Il survit au sort (389.1) — la carte
         * part au Trash à la fin de sa résolution (`LeaveChain`), l'item la retrouve là pour se compiler. Son « *it* »
         * est l'objet du fait (`eventInstanceId`), figé quand il est posé.
         */
        public readonly ?int $reflexiveBranch = null,
        /**
         * <a id="la-provenance-de-la-forme"></a>
         * **356.2.b.1 / 356.1.a — d'OÙ vient la forme sous laquelle cette carte a été jouée**, quand ce
         * n'est pas d'elle-même (task-206, schéma 1.92, ADR 0132) : un objet du Board dont une passive
         * offre un coût (`Dragon Roost`, `Syndra, Transcendent`), ou le registre du tour qui ouvre un coût
         * imprimé (`Jhin, Meticulous Killer`). Un CHOIX de l'étape 2 (355.15), vérifié par
         * `PlayCard::begin()` ({@see FormProvenance} `#verifiee-a-letape-2`) : rien du plateau ne le
         * redérive une fois l'objet parti. Vide sur tout autre item, la clef ABSENTE du payload alors.
         *
         * @var list<FormProvenance>
         */
        public readonly array $provenances = [],
        /**
         * <a id="lidentite-dun-retarde"></a>
         * **393 / 383.3.a.3 — l'IDENTITÉ d'une capacité retardée** (task-209, schéma 1.94, ADR 0136) : l'identifiant de
         * l'entrée qui l'a fait partir (`d:{n}`, {@see \App\Plugin\Riftbound\Game\Delayed\DelayedAbility}), recopié
         * quand elle part. Une capacité retardée n'a aucune source (`#sans-source`), donc rien d'autre ne nommait l'item
         * qu'un arrêt de résolution attend (`Iascylla` : « *you may move an enemy unit …* » — la cible à l'étape 2,
         * puis le « *you may* » en résolution, deux arrêts qui nomment le même item). `null` sur tout autre item, et sur
         * un item retardé relu d'un état 1.93 — la clef est alors ABSENTE.
         */
        public readonly ?string $delayedId = null,
    ) {
        if ($this->delayedId !== null && $this->delayedAddress === null) {
            throw new \LogicException('Rule 393: only a delayed ability carries the identity of its entry.');
        }

        if (($this->delayedAddress === null) !== ($this->delayedStepIndex === null)) {
            // Une recette à moitié écrite ne se relit pas : les deux moitiés arrivent ensemble ou
            // l'item n'a pas d'effet du tout (`DelayedAbility` `#la-recette`).
            throw new \LogicException('Rule 391.2: a delayed chain item carries both halves of its recipe.');
        }

        if ($this->borrowedCardId !== null && ($this->kind !== ChainItemKind::Ability || $this->sourceAbilityIndex === null)) {
            // 479.3 — un texte emprunté est celui d'une CAPACITÉ, à un rang : un item-carte n'en a
            // aucun (`#la-capacite-empruntee`).
            throw new \LogicException('Rule 479.3: only an activated ability item borrows the text of another card.');
        }

        if ($this->reflexiveBranch !== null
            && ($this->kind !== ChainItemKind::Ability || $this->reflexiveBranch < 0 || $this->sourceKeyword !== null)
        ) {
            // 389.1 — une branche réflexe est une CAPACITÉ (`#la-branche-reflexe`) : celle d'une source à un rang, ou —
            // sans rang (schéma 1.93, task-207) — celle d'un SORT, que la carte adresse seule.
            throw new \LogicException('Rule 389.1: only an ability item is a reflexive branch.');
        }

        if (($this->instanceId === null) !== ($this->delayedAddress !== null)) {
            // 393 — un item SANS source est une capacité retardée, et rien d'autre. La relecture
            // LÈVE ici plutôt que de laisser un item muet sur la Chain (`#sans-source`).
            throw new \LogicException('Rule 393: only a delayed ability has a chain item with no source.');
        }
    }

    /**
     * <a id="la-source-garantie"></a>
     * **L'instance SOURCE de cet item, là où la règle en garantit une** — et un plantage sinon.
     *
     * Une capacité retardée n'a aucune source (393, `#sans-source`), donc `$instanceId` est
     * `null` pour elle et pour elle seule. Aux endroits où elle **ne peut pas arriver**, ce
     * `null` serait du code moteur qui s'est trompé et non un fait de partie : cet accesseur le
     * dit, plutôt qu'un `(string)` qui écrirait la chaîne vide dans une clef.
     *
     * **Ce qui la tient hors de ces chemins est une REFUSE de compilation** : l'effet d'une
     * capacité retardée ne peut ni choisir dans une main, ni regarder un deck, ni nommer une case,
     * ni porter un coût — un arrêt de résolution est clefé par l'instance de l'item suspendu
     * ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler}
     * `#une-retardee-ne-suspend-pas`).
     *
     * **Ce refus ne couvre PAS l'étape 2** (task-147) : une retardée qui CIBLE (355.5.b — `Targon's
     * Peak`, « *ready 2 runes* ») pose sa question AVANT d'être finalisée, et sa frame porte alors
     * un `instanceId` NUL ({@see \App\Plugin\Riftbound\Game\Play\SuspendedResolution}
     * `#sans-source`, schéma 1.56). `PlayCard::openTriggeredTarget()` ne passe donc plus par ici.
     */
    public function sourceInstanceId(): string
    {
        return $this->instanceId ?? throw new \LogicException(
            'Rule 393: a delayed ability has no source instance on the board.',
        );
    }

    /**
     * **Ce qui NOMME cet item** — sa source, ou, pour une capacité retardée, son identité (`#lidentite-dun-retarde`) ;
     * `null` pour un item retardé relu d'un état 1.93.
     */
    public function identityKey(): ?string
    {
        return $this->instanceId ?? $this->delayedId;
    }

    /**
     * **La clef d'un arrêt de résolution** (420.3, 383.3.a.3) — `identityKey()`, et un plantage quand l'item n'en a
     * aucune : la stance de `sourceInstanceId()`, élargie aux capacités retardées qui ont une identité.
     */
    public function waitingKey(): string
    {
        return $this->identityKey() ?? throw new \LogicException(
            'Rule 393: a delayed ability with no identity cannot suspend its resolution.',
        );
    }

    /**
     * <a id="ladresse"></a>
     * **L'ADRESSE de ce que cet item exécute — l'aiguillage, écrit UNE fois.**
     *
     * Six appelants recompilent l'effet d'un item de la Chain (le mode, le coût de base, la cible,
     * l'exécution) et faisaient tous le même geste : `findCard($item->instanceId)->cardId`, puis
     * `compileAbility()`. Un item **retardé** n'a pas de carte à trouver (393), donc chacun aurait
     * eu à recopier l'alternative — `#jamais-deux-listes` posé sur une adresse.
     *
     * Trois réponses, et la troisième est un aveu : la recette d'une capacité retardée, l'adresse
     * de la capacité d'une source vivante, ou `null` quand la source a disparu du plateau — auquel
     * cas l'appelant rend ce qu'il rendait déjà pour une carte introuvable.
     *
     * **Une capacité SYNTHÉTISÉE (816.1.b) n'a pas d'adresse** et n'en aura pas : elle ne se lit
     * dans aucun artefact, donc son appelant garde sa branche `sourceKeyword` **avant** celle-ci.
     */
    public function effectAddress(Boardgame $board): ?EffectAddress
    {
        if ($this->delayedAddress !== null) {
            return $this->delayedAddress;
        }

        $card = $this->kind === ChainItemKind::Ability
            ? $board->findCard((string) $this->instanceId)
            : $board->chain()->zone->find((string) $this->instanceId);

        if ($card === null) {
            return null;
        }

        return new EffectAddress(
            // 479.3 — le TEXTE emprunté, quand la source joue la capacité d'une autre carte
            // (`#la-capacite-empruntee`) ; la carte de la source sinon.
            $this->borrowedCardId ?? $card->cardId,
            $this->sourceAbilitySection,
            // 355.15 — les choix DÉJÀ figés voyagent avec l'item : sans eux, une capacité modale
            // recompilerait sans son mode et n'aurait aucune cible à demander.
            $this->kind === ChainItemKind::Ability ? $this->sourceAbilityIndex : null,
            $this->choices,
            // 389.1 — la branche d'un Reflexive Trigger (`#la-branche-reflexe`).
            $this->reflexiveBranch,
        );
    }

    /**
     * <a id="devoir"></a>
     * **Cet item attend-il quelque chose de son contrôleur** (337.1), ou du moteur seul ?
     *
     * La 337.1 fait finir de jouer le plus ancien item Pending à son contrôleur — et « finir de le
     * jouer » veut dire les étapes du Process of Play : payer (357), choisir (355). Une capacité
     * **déclenchée** n'en a aucune : la 383.3 la pose sur la Chain toute faite, sans coût
     * (383.3.b ne s'applique qu'à un coût écrit dans son texte, qu'aucune capacité de cette
     * tranche ne porte) et sans « you may » (383.3.a, refusé à la compilation).
     *
     * Conséquence, et c'est ce qui la rend nécessaire : `RiftboundTurnEngine::awaitedSeat()` doit
     * répondre « personne » sur un Pending de ce genre, sinon la partie attendrait indéfiniment un
     * siège auquel elle n'a aucune question à poser.
     *
     * <a id="capacite-attendue"></a>
     * ## Une capacité PEUT attendre son contrôleur, et depuis la task-29 elle le fait
     *
     * Le paragraphe ci-dessus était exact **et borné à son moteur** : tant que la 383.3 était le
     * seul chemin d'une capacité vers la Chain, « c'est une capacité » et « le moteur la finit
     * seul » disaient la même chose. La 402.1 en ouvre un second — « *Add a Pending Item to the
     * chain representing the Ability that is either being **Activated** or **Triggered*** » — et
     * les deux moitiés de cette phrase ne posent pas la même question à leur contrôleur :
     *
     * | Comment l'item est arrivé | Ce qu'il reste à faire | Règle |
     * |---|---|---|
     * | une capacité **déclenchée** sans coût | rien : le moteur finalise | 383.3, 337.1 |
     * | une capacité **activée** | la payer (405), choisir (403) | 377.3.a, 402.1 |
     * | une capacité **déclenchée** portant un coût dans ses instructions | la payer | 383.3.b.1 |
     *
     * **La troisième ligne est la raison du nom.** Un champ nommé « activée » aurait été exact
     * aujourd'hui et faux demain : la 383.3.b.1 (« *The cost must be paid in order to finalize the
     * Triggered Ability* ») fait attendre son contrôleur à une **déclenchée**, et `Grand Duelist`
     * est la carte du corpus qui la porte. Le champ dit donc ce que la 337.1 demande — *reste-t-il
     * des étapes de jeu pour son contrôleur ?* — et non par quel chemin l'item est arrivé.
     *
     * **Un item-carte n'a pas besoin du champ et ne le lit pas** : la 337.1 s'applique à lui sans
     * condition, d'où le `||` plutôt qu'un remplacement. Le laisser décider d'un item-carte aurait
     * fait dépendre la 337.1 d'un booléen qu'un appelant peut oublier.
     *
     * <a id="cest-le-kind-qui-dit-carte"></a>
     * **⚠️ ET « c'est une carte » SE LIT SUR LE `kind`, ce que cette ligne faisait de travers**
     * (task-57). Elle lisait `sourceAbilityIndex === null`, exact tant qu'une capacité en portait
     * toujours un — et faux d'une capacité **synthétisée** par un mot-clef, qui n'en a aucun
     * (816.1.b, `#capacite-synthetisee`). Un `[Temporary]` était donc pris pour une carte : la
     * 337.1 le rendait à son contrôleur, qui recevait une attente `pay` sur une capacité que le
     * moteur doit finaliser seul, et la partie gelait sur une question sans réponse.
     *
     * C'est la lecture que `RiftboundChainView` `#source` énonce depuis la task-19 — « *c'est le
     * `kind` qui décide et surtout pas `sourceAbilityIndex`* » —, appliquée ici pour la seconde
     * fois de cette task après `RiftboundPlayCardAction::resolving()`.
     */
    /**
     * <a id="une-activation"></a>
     * **402.1 — cet item est-il une capacité ACTIVÉE ?** (377.2.a, task-171) — un item de capacité
     * que `PlayCard::activate()` a posé, le SEUL producteur d'un `awaitsController` à `true`. Une
     * déclenchée n'en porte jamais (383.3), une capacité retardée ni une synthétisée non plus. Le jour
     * où une déclenchée attendrait son contrôleur (`#capacite-attendue`, troisième ligne), il faudrait
     * stocker la distinction plutôt que la lire ici.
     */
    public function isAnActivation(): bool
    {
        return $this->kind === ChainItemKind::Ability && $this->awaitsController;
    }

    public function awaitsItsController(): bool
    {
        return $this->kind !== ChainItemKind::Ability || $this->awaitsController;
    }

    /**
     * 355 — les choix faits en jouant cet item.
     *
     * @return array<string, mixed>
     */
    public function choices(): array
    {
        return $this->choices;
    }

    public function choice(string $key): mixed
    {
        return $this->choices[$key] ?? null;
    }

    /**
     * <a id="cibles-choisies"></a>
     * **355.5 / 355.8 — les OBJETS que cet item a désignés**, dans l'ordre des rangs d'instruction.
     *
     * Le vocabulaire des clefs de choix vit ici depuis la task-87 ({@see self::TARGET_CHOICE_PREFIX})
     * et non plus dans `RiftboundTargetChoice`, qui le lisait seul : `ChainProcess::finalize()` doit
     * crier un `chosen` (355.8) par cible retenue et vit dans `Game/`, que le corpus ne traverse
     * jamais (§7.3). Une seconde définition du préfixe aurait été deux façons de lire un même
     * `choices` — {@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetChoice::chosenOn()}
     * rend la même liste **clefée par rang**, parce que l'exécuteur a besoin du rang et que
     * l'émission n'en a pas.
     *
     * **Un rang sans cible n'a pas de clef**, donc la liste ne porte que ce qui a été désigné : un
     * `null` y affirmerait un choix vide, et la 355.15 ne connaît pas d'entrée sans valeur.
     *
     * @return list<string>
     */
    public function chosenTargets(): array
    {
        $prefix = self::TARGET_CHOICE_PREFIX . ':';
        $ranks = [];

        foreach ($this->choices as $key => $value) {
            // Le cast plutôt qu'un test : PHP recoerce une clef numérique en entier au décodage
            // d'un snapshot, et `str_starts_with()` refuserait un `int` (`RiftboundTargetChoice`
            // `#chosenOn` porte le même raisonnement, et c'est la même donnée).
            $key = (string) $key;

            if (!str_starts_with($key, $prefix) || !is_string($value)) {
                continue;
            }

            // <a id="un-rang-porte-n-designations"></a>
            // 355.13 — une clause « *up to N* » désigne jusqu'à N objets au MÊME rang, donc la
            // clef porte un ordinal derrière le rang ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetChoice}
            // `#n-designations-un-rang`). Le suffixe est découpé plutôt que casté : `(int)
            // "0:1"` rend `0`, donc le cast seul faisait de la seconde désignation un écrasement
            // de la première — silencieux, et la 355.8 aurait crié un `chosen` de moins.
            [$rank, $ordinal] = self::rankAndOrdinal(substr($key, strlen($prefix)));

            if ($rank === null) {
                continue;
            }

            $ranks[$rank][$ordinal] = $value;
        }

        ksort($ranks);

        $chosen = [];
        foreach ($ranks as $designations) {
            ksort($designations);

            foreach ($designations as $instanceId) {
                $chosen[] = $instanceId;
            }
        }

        return $chosen;
    }

    /**
     * 355.15 (task-191) — la PREMIÈRE désignation de chaque rang, clefée par le rang : la table que lit
     * une population bornée par la cible d'un rang ({@see \App\Plugin\Riftbound\Game\Play\TargetExclusion}),
     * celle du coût comprise (`StepBinding` `#le-rang-du-cout`).
     *
     * @return array<int, string>
     */
    public function firstDesignationByRank(): array
    {
        $prefix = self::TARGET_CHOICE_PREFIX . ':';
        $byRank = [];

        foreach ($this->choices as $key => $value) {
            $key = (string) $key;

            if (!str_starts_with($key, $prefix) || !is_string($value)) {
                continue;
            }

            [$rank, $ordinal] = self::rankAndOrdinal(substr($key, strlen($prefix)));

            if ($rank !== null && $ordinal === 0) {
                $byRank[$rank] = $value;
            }
        }

        return $byRank;
    }

    /**
     * 355.13 / 355.15 (task-196) — TOUTES les désignations du rang `$rank`, dans l'ordre des ordinaux :
     * ce que paie un coût qui désigne N objets (`EffectExecutor` `#payer-la-designation`).
     *
     * @return list<string>
     */
    public function designationsAt(int $rank): array
    {
        $prefix = self::TARGET_CHOICE_PREFIX . ':';
        $found = [];

        foreach ($this->choices as $key => $value) {
            $key = (string) $key;

            if (!str_starts_with($key, $prefix) || !is_string($value)) {
                continue;
            }

            [$at, $ordinal] = self::rankAndOrdinal(substr($key, strlen($prefix)));

            if ($at === $rank) {
                $found[$ordinal] = $value;
            }
        }

        ksort($found);

        return array_values($found);
    }

    /**
     * **Le rang d'instruction et l'ordinal de désignation** qu'un suffixe de clef porte, ou
     * `[null, 0]` quand ce n'en est pas un.
     *
     * Le vocabulaire vit ici avec le préfixe, et pour la raison qui l'y a mis (`#cibles-choisies`) :
     * `Game/` crie les `chosen` de la 355.8 et `Service/GameSetup/` pose les clefs, donc deux
     * découpages auraient été deux façons de lire un même `choices`.
     *
     * `target:0` rend `[0, 0]`, `target:0:2` rend `[0, 2]`, et `target:0:done` rend `[null, 0]` —
     * la fermeture d'un rang n'est pas une désignation, et sa valeur n'est d'ailleurs pas une
     * chaîne.
     *
     * @return array{0: int|null, 1: int}
     */
    public static function rankAndOrdinal(string $suffix): array
    {
        $parts = explode(':', $suffix);

        if (count($parts) > 2 || !ctype_digit($parts[0])) {
            return [null, 0];
        }

        if (count($parts) === 1) {
            return [(int) $parts[0], 0];
        }

        return ctype_digit($parts[1]) ? [(int) $parts[0], (int) $parts[1]] : [null, 0];
    }

    /**
     * 355.15 — « *These choices cannot be changed after this step* ».
     *
     * Un choix déjà posé est donc refusé plutôt qu'écrasé : le seul appelant légitime est l'étape 2
     * du Process of Play, une fois par item et par clef, et un second passage est du code moteur qui
     * a perdu le fil — pas une action de joueur, d'où la `LogicException`.
     */
    /**
     * <a id="les-faits"></a>
     * **La CHARGE UTILE du fait qui a fait partir une capacité** (task-98, schéma 1.42).
     *
     * Elle est portée par l'item parce qu'une condition d'EFFET se lit à la **RÉSOLUTION**
     * (359.3.e) et que le fait, lui, ne se relit plus : le registre du tour se vide au changement
     * de tour (1.35), et rien sur le plateau ne garde un excédent de dégâts ni l'Energy d'un play.
     * Vide sur tout item qu'un joueur a joué lui-même — un sort n'a été « fait partir » par rien
     * ({@see \App\Plugin\Riftbound\Game\Trigger\EventFacts} `#voyage`).
     *
     * <a id="lenergie-payee"></a>
     * **356.7 / 445.1 — l'Energy que ce play a réellement RETIRÉE du Rune Pool**, `null` tant que
     * l'étape 4 n'a pas eu lieu.
     *
     * **Elle est notée et jamais recalculée**, et la 358.2 dit pourquoi : le Total Cost se
     * détermine à l'étape 3 avec le plateau de ce moment-là, donc une remise dont la source meurt
     * entre le paiement et la résolution ferait répondre un autre nombre. C'est ce que
     * « *if you spent [4] or more* » interroge, et c'est le seul endroit qui le sache.
     *
     * **Ce n'est PAS un `choice` de la 355.15** : un choix est une décision de l'étape 2 que la
     * relecture fige, un paiement est un fait de l'étape 4. Les ranger ensemble aurait fait d'un
     * montant une décision.
     */
    public function recordEnergyPaid(int $energy): void
    {
        $this->energyPaid = $energy;
    }

    /** 445.1 — voir `#lenergie-payee`. `null` dit « rien n'a encore été payé pour cet item ». */
    public function energyPaid(): ?int
    {
        return $this->energyPaid;
    }

    /**
     * **191.3 — un autre joueur gagne le contrôle de ce sort** (`#le-controleur-change`,
     * `Mystic Reversal`). Le premier transfert retient le siège qui l'a JOUÉ : c'est lui qui a joué
     * la carte quand elle résout (420.4.a), pas celui qui la contrôle alors.
     */
    public function transferControl(int $seatIndex): void
    {
        if ($this->kind !== ChainItemKind::Spell) {
            throw new \LogicException('Rule 191.3: only a spell on the Chain changes controller here.');
        }

        $this->playedBy ??= $this->controllerIndex;
        $this->controllerIndex = $seatIndex;
    }

    /** 420.4.a — le siège qui a JOUÉ cet item, que son contrôle ait changé ou non. */
    public function playedByIndex(): int
    {
        return $this->playedBy ?? $this->controllerIndex;
    }

    /**
     * <a id="nouveaux-choix"></a>
     * **751 / 752.1 — les CIBLES de cet item sont défaites pour être refaites** (`Mystic Reversal`).
     *
     * La SEULE exception à la 355.15, et c'est la 751 qui l'ouvre : « *make new choices for a
     * finalized item* ». Seules les clefs `target:*` partent (752.1, les cibles) ; les choix « *as you
     * play* » et les coûts additionnels optionnels restent (752.2). Rend ce qui a été retiré, que
     * l'appelant garde pour le reprendre si l'instruction est niée (753.2).
     *
     * @return array<string, mixed>
     */
    public function forgetTargets(): array
    {
        $prefix = self::TARGET_CHOICE_PREFIX . ':';
        $forgotten = [];

        foreach ($this->choices as $key => $value) {
            if (str_starts_with((string) $key, $prefix)) {
                $forgotten[(string) $key] = $value;
                unset($this->choices[$key]);
            }
        }

        return $forgotten;
    }

    /**
     * **355.11.b — les désignations d'UN rang sont défaites pour qu'un sous-ensemble y soit rechoisi**
     * (task-175, `Fox-Fire`), et la seconde exception à la 355.15 après la 751 : la règle fait choisir
     * « *a subset of the original targets* » au moment de la résolution. Les clefs `target:{rang}`,
     * `target:{rang}:{n}` et `target:{rang}:done` partent ; rend les instances retirées, dans l'ordre
     * de leurs ordinaux.
     *
     * @return list<string>
     */
    public function forgetTargetsAt(int $rank): array
    {
        $head = self::TARGET_CHOICE_PREFIX . ':' . $rank;
        $forgotten = [];

        foreach ($this->choices as $key => $value) {
            $key = (string) $key;

            if ($key !== $head && !str_starts_with($key, $head . ':')) {
                continue;
            }

            if (is_string($value)) {
                $forgotten[self::rankAndOrdinal(substr($key, strlen(self::TARGET_CHOICE_PREFIX) + 1))[1]] = $value;
            }

            unset($this->choices[$key]);
        }

        ksort($forgotten);

        return array_values($forgotten);
    }

    /**
     * <a id="le-battlefield-cache"></a>
     * **811.1.d.2 / 811.1.d.5 (task-175) — le Battlefield auquel cet item borne ses choix**, ou `null` :
     * la carte jouée depuis sa Facedown Zone (son `origin` et sa Location, 355.15), ou la déclenchée de
     * pose de ce permanent (« *a play effect of a hidden permanent* » : le fait qui l'a fait partir porte
     * `hidden_at`, et c'est SA pose — l'objet du fait est la source, 383.4.a). Une autre capacité que ce
     * `card_played` a déclenchée n'est pas bornée. Rend `battlefield:{rang}`.
     */
    public function hiddenAt(): ?string
    {
        if ($this->origin === ZoneId::FacedownZone) {
            $location = $this->choice('location');

            return is_string($location) && str_starts_with($location, ZoneId::Battlefield->value . ':') ? $location : null;
        }

        $at = $this->facts->hiddenAt();

        return $at !== null && $this->kind === ChainItemKind::Ability && $this->identity->instanceId === $this->instanceId
            ? $at
            : null;
    }

    /**
     * **752.1 (task-175) — les MODES de cet item sont défaits pour être refaits**, avec ses cibles
     * (`#nouveaux-choix`) : les clefs `mode:*`. Un mode que la réponse ne change pas est reposé tel
     * quel ; rend ce qui a été retiré.
     *
     * @return array<string, mixed>
     */
    public function forgetModes(): array
    {
        $forgotten = [];

        foreach ($this->choices as $key => $value) {
            if (str_starts_with((string) $key, 'mode:')) {
                $forgotten[(string) $key] = $value;
                unset($this->choices[$key]);
            }
        }

        return $forgotten;
    }

    /**
     * 355.11.b — la clef qui garde les cibles d'ORIGINE d'un rang dont un sous-ensemble est rechoisi
     * (schéma 1.70). Elle reste après la réponse : c'est elle qui dit que le rang a déjà été réduit.
     */
    public static function subsetKey(int $rank): string
    {
        return sprintf('subset:%d', $rank);
    }

    /**
     * 359.3.e.14 (task-168) — la clef de TRAVAIL où la résolution NOTE l'objet qu'un `create_token`
     * cité vient de produire (`EffectExecutor` `#le-token-cite`) : une clef de travail et non une
     * désignation, parce que la 440.2 crée sans désigner et qu'un `[Repeat]` en recrée un autre.
     */
    public static function createdKey(int $rank, int $ordinal = 0): string
    {
        // 440 (task-170) — un rang qui crée N objets les note `created:{rang}`, puis
        // `created:{rang}:{n}` (`EffectExecutor` `#n-tokens`) ; le premier garde la clef d'avant.
        return $ordinal === 0
            ? sprintf('%s:%d', self::CREATED_KEY_PREFIX, $rank)
            : sprintf('%s:%d:%d', self::CREATED_KEY_PREFIX, $rank, $ordinal);
    }

    /**
     * 391.3.a (task-168) — la clef de TRAVAIL où la résolution NOTE que le rang a JOUÉ sa carte
     * (420.3, `PlayCard` `#note-le-jeu`), lue par {@see \App\Plugin\Riftbound\Game\Effect\Condition\LimitedPlayWasMade}.
     */
    public static function playedKey(int $rank): string
    {
        return sprintf('played:%d', $rank);
    }

    /** Le rang d'une clef {@see self::createdKey()}, ou `null` pour toute autre clef. */
    public static function createdRank(string $key): ?int
    {
        return self::createdRankAndOrdinal($key)[0];
    }

    /**
     * Le rang et l'ordinal d'une clef {@see self::createdKey()}, `[null, 0]` pour toute autre clef.
     *
     * @return array{0: int|null, 1: int}
     */
    public static function createdRankAndOrdinal(string $key): array
    {
        $prefix = self::CREATED_KEY_PREFIX . ':';

        return str_starts_with($key, $prefix) ? self::rankAndOrdinal(substr($key, strlen($prefix))) : [null, 0];
    }

    /**
     * 417.5.a / 355.11.b (task-175) — une clef de TRAVAIL de la résolution, qu'une réponse consomme
     * (l'ordre des runes restantes) : la seule écriture qui remplace une valeur, et elle ne porte
     * jamais sur un choix de l'étape 2 (le préfixe `target` est refusé).
     */
    public function replaceWorkingChoice(string $key, mixed $value): void
    {
        if (str_starts_with($key, self::TARGET_CHOICE_PREFIX . ':') || $key === 'location') {
            throw new \LogicException(sprintf('Rule 355.15: "%s" is a choice of step 2, not a working key.', $key));
        }

        if ($value === null) {
            unset($this->choices[$key]);

            return;
        }

        $this->choices[$key] = $value;
    }

    public function choose(string $key, mixed $value): void
    {
        if (array_key_exists($key, $this->choices)) {
            throw new \LogicException(sprintf(
                'Rule 355.15: choice "%s" of chain item "%s" cannot be changed once made.',
                $key,
                $this->instanceId,
            ));
        }

        $this->choices[$key] = $value;
    }

    /**
     * **356.4.f — combien d'objets cet item a tués pour payer son coût additionnel** (`#tues-pour-payer`).
     * `0` quand il n'en a tué aucun — la réponse de tout item qui n'écrit pas ce coût.
     */
    public function killedForAdditionalCost(): int
    {
        $prefix = self::ADDITIONAL_KILL_PREFIX . ':';

        return count(array_filter(
            array_keys($this->choices),
            static fn (int|string $key): bool => str_starts_with((string) $key, $prefix),
        ));
    }

    /**
     * 356.4.b / 206 (task-185) — l'objet que cet item a tué le PREMIER pour payer son coût additionnel
     * (`#tues-pour-payer`), `null` quand il n'en a tué aucun.
     */
    public function firstKilledForAdditionalCost(): ?string
    {
        $killed = $this->choices[self::ADDITIONAL_KILL_PREFIX . ':0'] ?? null;

        return is_string($killed) ? $killed : null;
    }

    /** 355.2.b / 822.3.a — `#le-lieu-du-tue`, `null` quand aucun objet tué n'a laissé de Location. */
    public function killedLocationForAdditionalCost(): ?string
    {
        $location = $this->choices[self::ADDITIONAL_KILL_LOCATION] ?? null;

        return is_string($location) ? $location : null;
    }

    /** 355.2.b / 822.3.a — `#le-lieu-du-tue` : écrite une fois, au premier objet tué. */
    public function recordKilledLocationForAdditionalCost(string $location): void
    {
        if (!array_key_exists(self::ADDITIONAL_KILL_LOCATION, $this->choices)) {
            $this->choose(self::ADDITIONAL_KILL_LOCATION, $location);
        }
    }

    /** 356.4.f — `#tues-pour-payer` : l'objet tué, inscrit sous le rang suivant. */
    public function recordKilledForAdditionalCost(string $instanceId): void
    {
        $this->choose(self::ADDITIONAL_KILL_PREFIX . ':' . $this->killedForAdditionalCost(), $instanceId);
    }

    /**
     * **356.4.f / 702.2.b — combien de buffs cet item a dépensés pour payer son coût additionnel**
     * (`#buffs-depenses-pour-payer`). `0` pour tout item qui n'écrit pas ce coût.
     */
    public function buffsSpentForAdditionalCost(): int
    {
        $prefix = self::ADDITIONAL_SPEND_BUFF_PREFIX . ':';

        return count(array_filter(
            array_keys($this->choices),
            static fn (int|string $key): bool => str_starts_with((string) $key, $prefix),
        ));
    }

    /** 702.2.b — `#buffs-depenses-pour-payer` : l'unité dont un buff est parti, sous le rang suivant. */
    public function recordBuffSpentForAdditionalCost(string $instanceId): void
    {
        $this->choose(self::ADDITIONAL_SPEND_BUFF_PREFIX . ':' . $this->buffsSpentForAdditionalCost(), $instanceId);
    }

    /** 808.1.d.3 — `#la-might-notee` : la Might de l'unité partie au paiement de ce rang. */
    public function recordNotedMight(int $rank, int $might): void
    {
        $this->choose(self::NOTED_MIGHT_PREFIX . ':' . $rank, $might);
    }

    /** 808.1.d.3 — `#la-might-notee`, ou `null` quand rien n'a été noté à ce rang. */
    public function notedMight(int $rank): ?int
    {
        $might = $this->choices[self::NOTED_MIGHT_PREFIX . ':' . $rank] ?? null;

        return is_int($might) ? $might : null;
    }

    public function status(): ChainItemStatus
    {
        return $this->status;
    }

    public function isPending(): bool
    {
        return $this->status === ChainItemStatus::Pending;
    }

    /**
     * 329.3 — l'item a fini les étapes de son jeu et devient un Finalized Chain Item.
     *
     * **Un second appel est refusé plutôt qu'ignoré**, pour la raison qui fait refuser un second
     * Mulligan (`Boardgame::markMulliganed()`) : la 337.1 fait finaliser *le plus ancien item
     * Pending*, donc un appelant qui finalise deux fois le même a perdu le fil de la Chain, et
     * l'ignorer en silence laisserait la FEPR tourner sur un item déjà traité.
     */
    public function finalize(): void
    {
        if ($this->status === ChainItemStatus::Finalized) {
            throw new \LogicException(sprintf(
                'Chain item "%s" is already finalized (rule 329.3).',
                $this->instanceId,
            ));
        }

        $this->status = ChainItemStatus::Finalized;
    }

    /**
     * @return array{instanceId: string|null, controllerIndex: int, kind: string, status: string, choices: array<string, mixed>, sourceAbilityIndex: int|null, origin: string|null, awaitsController: bool, sourceAbilitySection: string, sourceKeyword: string|null, alternateCost: string|null, delayedCardId: string|null, delayedSection: string|null, delayedAbilityIndex: int|null, delayedChoices: array<string, mixed>|null, delayedStepIndex: int|null, energyPaid: int|null, facts?: array<string, int|bool|string>, eventSeat?: int, eventInstanceId?: string, borrowedCardId?: string, reflexiveBranch?: int, playedBy?: int, provenances?: list<string>, delayedId?: string}
     */
    public function jsonSerialize(): array
    {
        $payload = [
            // 393 — `null` dit « cette capacité n'a AUCUNE source », ce qui est une information et
            // non une absence : le sort qui l'a créée a fini de résoudre (`#sans-source`).
            'instanceId' => $this->instanceId,
            'controllerIndex' => $this->controllerIndex,
            'kind' => $this->kind->value,
            'status' => $this->status->value,
            // Un objet et non une liste : les clefs sont celles de la 355, et un item qui n'a fait
            // aucun choix en porte zéro plutôt qu'un tableau de nulls.
            'choices' => $this->choices,
            // Voir `#quelle-capacite` : `null` dit « cet item est une carte », ce qui est une
            // information et non une absence.
            'sourceAbilityIndex' => $this->sourceAbilityIndex,
            // 420.1.a — voir `#origin`. `null` dit « cet item est une capacité », dont la source
            // n'a quitté aucune zone : là encore une information, pas une absence.
            'origin' => $this->origin?->value,
            // 402.1 / 337.1 — voir `#capacite-attendue`. Toujours écrit, `false` compris : une
            // capacité que le moteur finalise seul et une carte qui n'en a pas l'usage disent la
            // même chose par ce champ, et l'omettre ferait de son absence une seconde façon de
            // dire `false`.
            'awaitsController' => $this->awaitsController,
            // 136 — voir `AbilitySection` `#un-rang-ne-suffit-plus`. TOUJOURS écrit, comme
            // `awaitsController` et pour la même raison : un item-carte et un item de capacité du
            // Rules Text disent la même chose par ce champ, et l'omettre ferait de son absence une
            // seconde façon d'écrire `rules_text`.
            'sourceAbilitySection' => $this->sourceAbilitySection->value,
            // 816.1.b — voir `#capacite-synthetisee`. `null` dit « cette capacité se lit dans un
            // artefact », ce qui est le cas de toutes sauf celles qu'un mot-clef ÉCRIT.
            'sourceKeyword' => $this->sourceKeyword?->value,
            // 829.1.c.1 — voir `#alternate-cost`. `null` dit « pour son propre coût », ce qui est
            // le cas de toute carte jouée depuis la main, depuis la Champion Zone, et de celles
            // qu'un EFFET rejoue depuis le Trash sans bannir.
            'alternateCost' => $this->alternateCost?->value,
            // 391.2 — la RECETTE d'une capacité retardée, `null` sur tout item qui a une source.
            'delayedCardId' => $this->delayedAddress?->cardId,
            'delayedSection' => $this->delayedAddress?->section->value,
            'delayedAbilityIndex' => $this->delayedAddress?->abilityIndex,
            'delayedChoices' => $this->delayedAddress?->choices,
            'delayedStepIndex' => $this->delayedStepIndex,
            // schéma 1.52 — ABSENTES quand aucun fait ne les pose ({@see EventIdentity}).
            ...$this->identity->jsonSerialize(),
            // 445.1 — voir `#lenergie-payee`. `null` dit « rien n'a encore été payé », ce qui est
            // le cas de tout item Pending.
            'energyPaid' => $this->energyPaid,
        ];

        // task-98 — voir `#les-faits`. Écrite seulement NON VIDE, la stance d'`EmittedEvent` : la
        // très grande majorité des items n'a été faite partir par rien.
        if (!$this->facts->isEmpty()) {
            $payload['facts'] = $this->facts->jsonSerialize();
        }

        // schéma 1.60 — ABSENTE quand le texte est celui de la source (`#la-capacite-empruntee`).
        if ($this->borrowedCardId !== null) {
            $payload['borrowedCardId'] = $this->borrowedCardId;
        }

        // schéma 1.68 — ABSENTE sur tout item qui n'est pas une branche réflexe (`#la-branche-reflexe`).
        if ($this->reflexiveBranch !== null) {
            $payload['reflexiveBranch'] = $this->reflexiveBranch;
        }

        // schéma 1.68 — ABSENTE tant que le contrôle du sort n'a pas changé (`#le-controleur-change`).
        if ($this->playedBy !== null) {
            $payload['playedBy'] = $this->playedBy;
        }

        // schéma 1.94 — ABSENTE sur tout item qui n'est pas une capacité retardée (`#lidentite-dun-retarde`).
        if ($this->delayedId !== null) {
            $payload['delayedId'] = $this->delayedId;
        }

        // schéma 1.92 — ABSENTE quand la forme vient de la carte jouée (`#la-provenance-de-la-forme`).
        if ($this->provenances !== []) {
            $payload['provenances'] = array_map(static fn (FormProvenance $provenance): string => $provenance->id(), $this->provenances);
        }

        return $payload;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $kind = ChainItemKind::from($data['kind']);

        // 391.2 — absente d'un état 1.38, et `null` en est la lecture EXACTE : tout item de la
        // Chain y avait une source sur le plateau, le compilateur refusant `delayed:trigger:*` par
        // son nom.
        $delayedAddress = isset($data['delayedCardId']) && is_string($data['delayedCardId'])
            ? new EffectAddress(
                $data['delayedCardId'],
                AbilitySection::from((string) ($data['delayedSection'] ?? AbilitySection::RulesText->value)),
                isset($data['delayedAbilityIndex']) ? (int) $data['delayedAbilityIndex'] : null,
                is_array($data['delayedChoices'] ?? null) ? $data['delayedChoices'] : [],
            )
            : null;

        // 356.4.f (schéma 1.64) — `#tues-pour-payer` : un objet tué se nomme par son instance, et
        // rien d'autre ne se lit sous ce préfixe. Absente d'un état 1.63, et zéro en est la lecture
        // EXACTE : le compilateur refusait `additional_cost:optional:kill:cost_modifier`.
        foreach (is_array($data['choices'] ?? null) ? $data['choices'] : [] as $key => $value) {
            if (str_starts_with((string) $key, self::ADDITIONAL_KILL_PREFIX . ':') && !is_string($value)) {
                throw new \UnexpectedValueException(sprintf('Rule 356.4.f: "%s" does not name a killed object.', $key));
            }

            // 702.2.b (schéma 1.67) — `#buffs-depenses-pour-payer`. Absente d'un état 1.66, et zéro en
            // est la lecture EXACTE : le compilateur refusait `additional_cost:optional:spend_buff:cost_modifier`.
            if (str_starts_with((string) $key, self::ADDITIONAL_SPEND_BUFF_PREFIX . ':') && !is_string($value)) {
                throw new \UnexpectedValueException(sprintf('Rule 702.2.b: "%s" does not name a unit.', $key));
            }

            // 355.2.b / 822.3.a (schéma 1.82) — `#le-lieu-du-tue`. Absente d'un état 1.81, et « aucun
            // objet tué n'a laissé de Location » en est la lecture EXACTE : le compilateur refusait
            // `additional_cost:mandatory:kill:action`.
            if ($key === self::ADDITIONAL_KILL_LOCATION && !is_string($value)) {
                throw new \UnexpectedValueException(sprintf('Rule 822.3.a: "%s" does not name a Location.', $key));
            }

            // 357.2 / 425.1 (schéma 1.84, task-191) — `#lobjet-du-cout`, `#la-carte-revelee`. Absentes d'un
            // état 1.83, et « aucun coût n'a rien désigné, aucune carte révélée notée » en est la lecture
            // EXACTE : le compilateur refusait `activated_cost:exhaust:not_self` et
            // `conditional:event_occurred:reveal`.
            if (($key === self::PAID_DESIGNATION || str_starts_with((string) $key, self::REVEALED_PREFIX . ':'))
                && !is_string($value)
            ) {
                throw new \UnexpectedValueException(sprintf('Rule 357.2: "%s" does not name an object.', $key));
            }

            // 832.1.d.1 (schéma 1.102, task-224) — `#lobjet-montre` : une note lisible, ou `false`. Absente d'un état
            // 1.101, et « la carte n'avait pas `[Show Off]` » en est la lecture EXACTE : le compilateur refusait
            // `unsupported_keyword:show_off`.
            if (str_starts_with((string) $key, self::SHOWN_OFF_PREFIX . ':') && $value !== false) {
                ShownOffNote::fromArray($value);
            }

            // 808.1.d.3 (schéma 1.69) — `#la-might-notee`. Absente d'un état 1.68, et « rien de
            // noté » en est la lecture EXACTE : le compilateur refusait `play:cost_reduction:stat_ref`.
            if (str_starts_with((string) $key, self::NOTED_MIGHT_PREFIX . ':') && !is_int($value)) {
                throw new \UnexpectedValueException(sprintf('Rule 808.1.d.3: "%s" does not note a Might.', $key));
            }

            // 355.11.b / 417.5.a / 420.3 (schéma 1.70) — `#le-sous-ensemble`, `PlayCard` `#lordre-des-runes`,
            // `#le-reste-attend-le-sort` : des instances, rien d'autre. Absentes d'un état 1.69, et « aucun
            // sous-ensemble rechoisi, aucune rune en attente d'ordre, aucun reste de lot en attente » en est
            // la lecture EXACTE : un groupe qui ne tenait plus était ignoré, des runes recyclées ensemble
            // rentraient dans l'ordre de la Base, et un sort d'un lot n'était pas offert.
            if ((str_starts_with((string) $key, 'subset:') || str_starts_with((string) $key, 'rune_order:')
                || str_starts_with((string) $key, 'pool_rest:'))
                && (!is_array($value) || array_filter($value, static fn (mixed $id): bool => !is_string($id)) !== [])
            ) {
                throw new \UnexpectedValueException(sprintf('Rule 355.11.b / 417.5.a: "%s" does not list instances.', $key));
            }

            // 441.1 (schéma 1.87, task-198) — `#les-cartes-brulees`. Absente d'un état 1.86, et « aucune carte
            // brûlée n'a choisi de branche » en est la lecture EXACTE : le compilateur refusait `Forgotten Relic`.
            if (str_starts_with((string) $key, self::BURNED_PREFIX . ':')
                && (!is_array($value) || array_filter($value, static fn (mixed $id): bool => !is_string($id)) !== [])
            ) {
                throw new \UnexpectedValueException(sprintf('Rule 441.1: "%s" does not list burned cards.', $key));
            }

            // 820.1.c.2 (schéma 1.92, task-206) — `#les-instances-de-repeat`. Absente d'un état 1.91, et « un seul
            // `[Repeat]` payé » en est la lecture EXACTE : le compilateur refusait `additional_cost:repeat:instances`.
            if ($key === self::REPEAT_INSTANCES
                && (!is_array($value) || $value === [] || !array_is_list($value)
                    || array_filter($value, static fn (mixed $rank): bool => !is_int($rank) || $rank < 0) !== [])
            ) {
                throw new \UnexpectedValueException('Rule 820.1.c.2: "repeat_instances" must list instance ranks.');
            }

            // 204.2 (schéma 1.99, task-220) — `#le-montant-choisi`. Absente d'un état 1.98, et « aucun montant n'a été
            // déclaré » en est la lecture EXACTE : le compilateur refusait `additional_cost:mandatory:resource`.
            if ($key === self::CHOSEN_AMOUNT && (!is_int($value) || $value < 1)) {
                throw new \UnexpectedValueException('Rule 204.2: "chosen_amount" must be an amount of 1 or more.');
            }

            // 423.1.a (schéma 1.79) — `#la-carte-defaussee`. Absente d'un état 1.78, et « aucune carte
            // défaussée n'a choisi de branche » en est la lecture EXACTE : le compilateur refusait `type_branch`.
            if (str_starts_with((string) $key, self::DISCARDED_PREFIX . ':') && !is_string($value)) {
                throw new \UnexpectedValueException(sprintf('Rule 423.1.a: "%s" does not name a discarded card.', $key));
            }

            // 370.1.b / 370.2 (schéma 1.78) — `LookBeforeReveal` `#les-marques` : un regard avant une
            // révélation, et comment il a été répondu. Absentes d'un état 1.77, et « aucun regard n'a
            // précédé une révélation » en est la lecture EXACTE : le compilateur refusait `replacement:reveal`.
            if (LookBeforeReveal::owns((string) $key) && !is_string($value)) {
                throw new \UnexpectedValueException(sprintf('Rule 370.1.b: "%s" does not record a look.', $key));
            }
        }

        $item = new self(
            instanceId: isset($data['instanceId']) && is_string($data['instanceId']) ? $data['instanceId'] : null,
            controllerIndex: (int) $data['controllerIndex'],
            kind: $kind,
            status: ChainItemStatus::from($data['status']),
            // Absent d'un état 1.7, et vide en est la lecture exacte : aucun item n'y a jamais été
            // posé, la Chain n'ayant pas eu de producteur avant cette tranche.
            choices: is_array($data['choices'] ?? null) ? $data['choices'] : [],
            // Absent d'un état 1.9, et `null` en est la lecture EXACTE et non un défaut : aucun
            // 1.9 ne peut porter autre chose, une capacité déclenchée n'ayant aucun chemin vers la
            // Chain avant cette tranche (`EffectCompilationRefusal::TriggerSubjectUnknown`).
            sourceAbilityIndex: isset($data['sourceAbilityIndex']) ? (int) $data['sourceAbilityIndex'] : null,
            // Absent d'un état 1.13, et ce qui suit en est la lecture EXACTE et non un défaut :
            // aucun 1.13 ne peut porter autre chose, la main ayant été la seule zone d'origine
            // jusqu'à la 420.1.a. Un item-carte y venait donc de la main, une capacité de nulle
            // part.
            //
            // **C'est `kind` qui distingue les deux, et surtout pas `sourceAbilityIndex`** : ce
            // dernier dit *laquelle* des capacités de la source (`#quelle-capacite`), et son `null`
            // ne veut « c'est une carte » que sur un item que le détecteur a posé complet. Une
            // capacité dont l'index n'aurait pas été écrit se serait relue « venue de la main »,
            // c'est-à-dire une carte qu'une reprise (358.5) aurait rendue à une main où elle n'a
            // jamais été. Le `kind` est servi par la 328/401 et ne peut pas manquer.
            //
            // **`array_key_exists()` et pas `isset()`**, parce que `null` est une valeur que ce
            // champ porte pour de bon : la clef PRÉSENTE se relit telle quelle (aller-retour
            // exact), la clef ABSENTE est ce qui identifie un 1.13. `isset()` confondrait les deux
            // et ferait relire « venue de la main » un item qu'on venait d'écrire à `null`.
            origin: array_key_exists('origin', $data)
                ? (is_string($data['origin']) ? ZoneId::from($data['origin']) : null)
                : ($kind === ChainItemKind::Ability ? null : ZoneId::Hand),
            // Absent d'un état 1.20, et `false` en est la lecture EXACTE et non un défaut : la
            // 383.3 était le seul chemin d'une capacité vers la Chain, donc toute capacité d'un
            // plateau 1.20 y a été posée par le moteur, sans coût ni choix à rendre. Les deux
            // producteurs qui rendent ce champ nécessaire sont postérieurs — l'activation de la
            // 402.1, et le coût dans les instructions de la 383.3.b.1, que le compilateur refusait
            // sous `unsupported_node: cost_gated`.
            awaitsController: (bool) ($data['awaitsController'] ?? false),
            // Absent d'un état 1.21, et `rules_text` en est la lecture EXACTE et non un défaut :
            // le moteur ne lisait que `abilities` avant la task-30 — `RiftboundEffectCompiler`
            // `#ecoute` et `EffectTextIsNotCompiledTest` le tenaient l'un et l'autre —, donc TOUT
            // rang écrit dans un 1.21 parle de cette liste-là.
            //
            // **La relecture LÈVE sur une valeur inconnue** (`AbilitySection::from()`), comme
            // `GrantableKeywords::from()` avant elle : un snapshot écrit par un moteur plus récent
            // n'est pas lu à moitié.
            sourceAbilitySection: isset($data['sourceAbilitySection'])
                ? AbilitySection::from((string) $data['sourceAbilitySection'])
                : AbilitySection::RulesText,
            // Absent d'un état 1.28, et `null` en est la lecture EXACTE et non un défaut : aucune
            // capacité SYNTHÉTISÉE n'avait de producteur avant la task-57 — le compilateur refusait
            // `[Temporary]` par son nom (`unsupported_keyword: temporary`), donc toute capacité
            // d'un plateau 1.28 se lit dans un artefact, à un rang que ce payload porte déjà.
            //
            // **La relecture LÈVE sur une valeur inconnue** (`TriggeredKeyword::from()`), la stance
            // d'`AbilitySection::from()` et de `GrantableKeywords::from()` : une capacité
            // synthétisée d'une seconde sorte ne doit pas se lire comme un Temporary, sans quoi le
            // moteur tuerait une source que la règle voulait seulement faire piocher.
            sourceKeyword: isset($data['sourceKeyword'])
                ? TriggeredKeyword::from((string) $data['sourceKeyword'])
                : null,
            // Absent d'un état 1.31, et `null` en est la lecture EXACTE et non un défaut : aucun
            // coût alternatif n'avait de producteur avant la task-65 — le compilateur refusait
            // `[Flow]` par la sorte de sa capacité (`unsupported_ability: alternate_play_cost`),
            // donc toute carte d'un plateau 1.31 a été jouée pour son propre coût.
            //
            // **La relecture LÈVE sur une valeur inconnue** (`AlternatePlayCost::from()`), la
            // stance de `TriggeredKeyword::from()` et d'`AbilitySection::from()` : un second coût
            // alternatif (356.1, 356.5) ne doit pas se relire comme un Flow, sans quoi le moteur
            // bannirait une carte que la règle renvoyait au Trash.
            delayedAddress: $delayedAddress,
            delayedStepIndex: isset($data['delayedStepIndex']) ? (int) $data['delayedStepIndex'] : null,
            alternateCost: isset($data['alternateCost'])
                ? AlternatePlayCost::from((string) $data['alternateCost'])
                : null,
            // Absente d'un état 1.41, et une table vide en est la lecture EXACTE : aucun fait ne
            // portait de charge utile, donc aucune capacité n'en héritait. La relecture LÈVE sur
            // une clef inconnue ({@see \App\Plugin\Riftbound\Game\Trigger\EventFacts}).
            facts: EventFacts::fromArray($data['facts'] ?? null),
            // Absente d'un état 1.51, et une identité VIDE en est la lecture EXACTE : aucune
            // capacité ne lisait le siège ni l'objet de son fait (ADR 0073).
            identity: EventIdentity::fromArray($data),
            // Absente d'un état 1.59, et `null` en est la lecture EXACTE : le compilateur refusait
            // `static:operation:grant_ability_pool`, donc aucune capacité n'était empruntée (ADR
            // 0083). La relecture LÈVE sur une valeur qui n'est pas un identifiant de carte.
            borrowedCardId: self::borrowedCardIdIn($data),
            // Absente d'un état 1.67, et `null` en est la lecture EXACTE : le compilateur refusait
            // `reveal.target:zone:rune_deck`, donc aucun Reflexive Trigger n'a créé d'item (ADR 0099).
            // La relecture LÈVE sur une valeur qui n'est pas un rang.
            reflexiveBranch: self::reflexiveBranchIn($data),
            // Absente d'un état 1.91, et une liste vide en est la lecture EXACTE : le compilateur refusait
            // `additional_cost:applies_to_other`, `static:cost_gated` et `grant_keyword:repeat`, donc toute forme
            // venait de la carte jouée (ADR 0132). La relecture LÈVE sur ce qui ne nomme aucune provenance.
            provenances: FormProvenance::listFrom($data['provenances'] ?? null),
            // Absente d'un état 1.93, et `null` en est la lecture EXACTE : aucun arrêt de résolution ne nommait une
            // capacité retardée (`delayed:applied:suspends:*`). La relecture LÈVE (constructeur) sur une identité
            // portée par un item qui n'est pas retardé.
            delayedId: is_string($data['delayedId'] ?? null) ? $data['delayedId'] : null,
        );

        // 445.1 — absent d'un état 1.41, et `null` en est la lecture EXACTE : rien ne notait ce
        // qu'un play avait payé, donc aucune condition ne pouvait l'interroger.
        if (isset($data['energyPaid'])) {
            $item->recordEnergyPaid((int) $data['energyPaid']);
        }

        // 191.3 (schéma 1.68) — absente d'un état 1.67, et « jamais transféré » en est la lecture
        // EXACTE : le compilateur refusait `gain_control:on_chain`. LÈVE sur ce qui n'est pas un siège.
        if (array_key_exists('playedBy', $data)) {
            if (!is_int($data['playedBy']) || $data['playedBy'] < 0) {
                throw new \UnexpectedValueException('Rule 420.4.a: "playedBy" must name a seat.');
            }

            $item->playedBy = $data['playedBy'];
        }

        return $item;
    }

    /**
     * Le rang de branche réflexe d'un payload, ou `null` quand la clef est absente (`#la-branche-reflexe`).
     *
     * @param array<string, mixed> $data
     */
    private static function reflexiveBranchIn(array $data): ?int
    {
        if (!array_key_exists('reflexiveBranch', $data)) {
            return null;
        }

        $branch = $data['reflexiveBranch'];

        if (!is_int($branch) || $branch < 0) {
            throw new \UnexpectedValueException('Rule 389.1: "reflexiveBranch" must be the rank of a branch.');
        }

        return $branch;
    }

    /**
     * La carte empruntée d'un payload, ou `null` quand la clef est absente (`#la-capacite-empruntee`).
     *
     * Elle LÈVE sur une valeur qui n'est pas une chaîne non vide — la FORME, jamais l'appartenance
     * au corpus, que `Game/` ne lit pas (§7.3) : c'est la recompilation qui la refuserait.
     *
     * @param array<string, mixed> $data
     */
    private static function borrowedCardIdIn(array $data): ?string
    {
        if (!array_key_exists('borrowedCardId', $data)) {
            return null;
        }

        $cardId = $data['borrowedCardId'];

        if (!is_string($cardId) || $cardId === '') {
            throw new \UnexpectedValueException('Rule 479.3: "borrowedCardId" must name a card.');
        }

        return $cardId;
    }
}
