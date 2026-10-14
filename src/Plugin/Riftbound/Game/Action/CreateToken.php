<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\CreatedToken;
use App\Plugin\Riftbound\Game\Layers\ActiveEffect;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Play\EntryStateResolver;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Replacement\ReplacementChoiceRequired;
use App\Plugin\Riftbound\Game\Replacement\ReplacementSite;
use App\Plugin\Riftbound\Game\Replacement\TokenCopyReplacement;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **440 — Create** : produire un Game Object qui n'existait pas (task-55).
 *
 * ```
 * 440.1.   Create is the action of creating a new Game Object that did not exist before.
 * 440.2.c. [le token est créé sous le contrôle du contrôleur de l'effet]
 * 182.     A token's controller is the controller of the spell or ability that created it…
 * 183.     A token's owner is the player who controlled the effect that created it.
 * 359.2.d. If it is a Non-Unit Gear, it enters the Board Ready at the player's Base.
 * ```
 *
 * <a id="ni-un-play-ni-un-transfert"></a>
 * ## Ce n'est ni une pose ni un changement de zone, et les deux distinctions coûtent
 *
 * **Ce n'est pas un `play`** (185.2.a distingue « *tokens can be played* » de « *created* ») : il
 * n'y a ni annonce, ni Chain Item, ni coût — la **185.3.a** dit qu'un token n'en a pas —, donc
 * aucune des étapes 354-359 n'a lieu. Le Game Object apparaît **directement** à sa zone (440.2.b),
 * ce qui est aussi pourquoi rien de ce chemin ne traverse `PlayCard`.
 *
 * **Ce n'est pas un transfert non plus** : {@see ZoneTransfer} porte un *changement* de zone, et un
 * objet qui vient de naître n'en quitte aucune. La 124.1 n'a donc rien à effacer et la 186.1 rien à
 * constater — l'objet arrive **sur le Board**, qui est précisément la zone où la 186 l'autorise à
 * exister. La 186.1 le rattrapera au premier changement de zone, et c'est le point de passage
 * unique qui s'en charge (`ZoneTransfer` `#pourquoi-un-point-de-passage`).
 *
 * <a id="le-controleur-est-le-proprietaire"></a>
 * ## Le contrôleur ET le propriétaire sont le même siège, et le règlement l'écrit deux fois
 *
 * La **182** donne le contrôle au contrôleur de l'effet, la **183** la propriété au même joueur.
 * Les deux champs de `CardInstance` reçoivent donc le même index — ce qui n'est pas une économie :
 * la distinction est réelle pour une carte (127.1 vs 189) et un token qu'un effet donnerait à
 * l'adversaire (« *unless … that spell or ability specifies that a different player is the token's
 * controller* ») les séparerait. Aucun nœud du corpus n'écrit cette forme, donc la borne est le
 * champ `destination.owner.role` que le compilateur vérifie
 * (`RiftboundEffectCompiler::tokenDestination()`) plutôt qu'un cas écrit ici sans entrée.
 *
 * <a id="identifiants"></a>
 * ## Un préfixe qui ne peut PAS croiser celui du montage
 *
 * Le montage écrit `p{siège}:{carte}:{copie}` (`RiftboundGameSetup` `#un-seul-compteur`), et la 119
 * fait de deux Game Objects qui partageraient un identifiant un seul objet aux yeux du moteur — le
 * défaut que la task-43 tranche 2 a payé. La forme retenue est donc `t{rang}:{carte}`, dont le
 * premier caractère suffit à écarter toute collision, et dont le rang vient du **plateau** et non
 * d'un compte d'objets présents : un token qui a cessé d'exister (186.1) ne laisse rien derrière
 * lui, donc recompter donnerait un rang déjà donné (`Boardgame` `#compteur-de-tokens`).
 */
final readonly class CreateToken
{
    /**
     * <a id="la-passive-amie"></a>
     * **363 / 740.1.a — « *Your tokens enter ready* »** (`Renata Glasc`, task-85 T2).
     *
     * Le SECOND appelant d'{@see EntryStateResolver}, et c'est la raison même de ce service : un
     * token n'entre pas par `PlayCard` (185.2.a distingue « *played* » de « *created* »), donc
     * une passive qui parle de lui doit être lue **ici** — et par le même balayage, sans quoi
     * « *friendly* » aurait deux définitions.
     *
     * Injecté plutôt qu'optionnel : un `null` ferait entrer un token sous le défaut de la 184.1 en
     * taisant une passive que le plateau porte, c'est-à-dire silencieusement faux.
     */
    public function __construct(
        private EntryStateResolver $entryStates,
        // 363 / 370.1.b (task-209) — de quoi dire si une source remplace la création d'un jeton
        // (`#le-site-de-creation`). `null` est le régime d'un plateau monté à la main, la stance de
        // `ZoneTransfer` : rien n'y remplace une création.
        private ?PrintedCharacteristics $printed = null,
    ) {
    }

    /**
     * <a id="le-site-de-creation"></a>
     * **440 / 370.1.c / 371 — créer, après avoir demandé si un Replacement remplace la création** (task-209,
     * `Zilean, Time Mage` : « *Once each turn, if you would play a token unit while I'm at a battlefield, you may
     * play that token and an additional copy of it instead* »).
     *
     * ```
     * 370.1.c. Replacement Effects are applied before any qualifying event has actually occurred.
     * 371.2.a. When an event the Replacement Effect could apply to occurs, the player who controls the
     *          Replacement Effect may choose to apply it to the event.
     * 371.2.b. If they do not, it has not been applied this turn.
     * ```
     *
     * Le SECOND site d'un Replacement optionnel après la mort (`Kill` `#le-replacement-optionnel`), et le même
     * geste : la décision est lue AVANT l'événement (370.1.c), sous la clef de l'objet qu'il concerne — ici
     * l'identifiant que le jeton recevra, déterministe puisque son rang vient du plateau (`#identifiants`) ; sans
     * décision, le pas S'ARRÊTE ({@see ReplacementChoiceRequired}, `ReplacementSite::TokenCreation`) et sera
     * rejoué une fois la question tranchée (`ReplacementChoices` `#rejouer-le-pas`). Appliquer pose le jeton et
     * ses copies à la MÊME case et note l'application au registre du tour (371.1) ; décliner pose le jeton seul
     * et n'use pas la limite (371.2.b) — la création suivante du tour redemande.
     *
     * **Une source à la fois** (370.2) : deux sources applicables remplacent la création par la première, et la
     * seconde n'aurait plus que l'événement de remplacement — dont les copies ne sont pas des créations
     * nouvelles demandées par un jeu. Zéro occupant au corpus (une seule carte, `Zilean`, en un exemplaire par
     * liste), nommé dans le dossier de la task-209.
     *
     * @return list<CardInstance> le jeton, puis ses copies — dans l'ordre de création
     */
    public function create(Boardgame $game, int $seatIndex, CreatedToken $token, PlayLocation $location): array
    {
        $applicable = $this->copyReplacementFor($game, $seatIndex, $token);
        $copies = 0;

        if ($applicable !== null) {
            [$source, $replacement] = $applicable;
            // Le rang que le jeton RECEVRA, lu sans le consommer : `forSeat()` le prendra (`#identifiants`).
            $key = self::instanceIdFor($game->tokensCreated(), $token->cardId);
            $decision = $game->replacementChoices()->consume($key);

            if ($decision === null) {
                throw new ReplacementChoiceRequired(
                    $key,
                    // 374 — le contrôleur de la SOURCE décide, qui est aussi celui du jeton (« *if YOU would* »).
                    $source->controllerIndex(),
                    null,
                    $source->instanceId,
                    site: ReplacementSite::TokenCreation,
                );
            }

            if ($decision === true) {
                $game->turnLedger()->recordAbilityUse($source->instanceId, $replacement->abilityIndex);
                $copies = $replacement->additionalCopies;

                // 370.1.b / 370.2 (task-213) — `TokenCopyReplacement` `#un-autre-jeton` : un AUTRE jeton naît à la place,
                // à la même case ; il ne se remplace pas lui-même (370.2), donc il est posé sans redemander.
                if ($replacement->insteadToken !== null) {
                    return [$this->forSeat($game, $seatIndex, $replacement->insteadToken, $location)];
                }
            }
        }

        $created = [];

        for ($i = 0; $i <= $copies; ++$i) {
            $created[] = $this->forSeat($game, $seatIndex, $token, $location);
        }

        return $created;
    }

    /**
     * **La source dont un Replacement s'applique à cette création, ou `null`** — un jeton UNIT (« *token unit* »),
     * une source du siège qui crée (« *if YOU would* », 374), à un Battlefield quand le texte l'exige, et dont la
     * limite du tour (371.1) n'est pas atteinte. Lu au moment de la création (370.1.c), jamais stocké (363).
     *
     * @return array{0: CardInstance, 1: TokenCopyReplacement}|null
     */
    private function copyReplacementFor(Boardgame $game, int $seatIndex, CreatedToken $token): ?array
    {
        if ($this->printed === null || !$this->isAUnit($game, $seatIndex, $token)) {
            return null;
        }

        foreach ($this->boardObjectsOf($game, $seatIndex) as $source) {
            foreach ($this->printed->tokenCopyReplacements($source->cardId) as $replacement) {
                $location = $game->locationOf($source->instanceId);

                if ($replacement->requiresSourceAtBattlefield
                    && ($location === null || !str_starts_with($location, ZoneId::Battlefield->value . ':'))
                ) {
                    continue;
                }

                if ($game->turnLedger()->abilityUses($source->instanceId, $replacement->abilityIndex) >= $replacement->usesPerTurn) {
                    continue;
                }

                return [$source, $replacement];
            }
        }

        return null;
    }

    /** 185.2.d — le type du jeton : celui que l'effet déclare, ou celui que sa carte imprime. */
    private function isAUnit(Boardgame $game, int $seatIndex, CreatedToken $token): bool
    {
        $probe = new CardInstance(
            instanceId: self::instanceIdFor($game->tokensCreated(), $token->cardId),
            cardId: $token->cardId,
            ownerIndex: $seatIndex,
            controllerIndex: $seatIndex,
            zone: ZoneId::Base,
            isToken: true,
            declared: $token->declared,
        );

        return in_array('unit', $this->printed?->cardTypesOf($probe) ?? [], true);
    }

    /**
     * Les objets du Board que ce siège contrôle — sa Base, sa Legend Zone et les garnisons (740.1.a).
     *
     * @return list<CardInstance>
     */
    private function boardObjectsOf(Boardgame $game, int $seatIndex): array
    {
        $player = $game->player($seatIndex);
        $objects = [...$player->base->cards(), ...$player->legendZone->cards()];

        foreach ($game->battlefields() as $battlefield) {
            foreach ($battlefield->units->cards() as $unit) {
                if ($unit->controllerIndex() === $seatIndex) {
                    $objects[] = $unit;
                }
            }
        }

        return $objects;
    }

    /**
     * **Crée le token et le pose à la Location que l'effet a désignée**, puis rend l'objet créé.
     *
     * <a id="une-seule-case"></a>
     * ## La Location est un ARGUMENT depuis la task-96, et jamais une dérivation d'ici
     *
     * ```
     * 440.2.b.1. Permanents will be Created at any location on the Board that they can be played to.
     * 440.2.c.   The zone a Game Object is created to can be specified implicitly by the Game
     *            Action being performed.
     * ```
     *
     * Trois textes décident de la case, et **aucun des trois n'est lisible ici** : la carte l'écrit
     * (« *play a … token here* », 359.3.f.1), la règle la fait choisir par le contrôleur
     * (440.2.b.1), ou rien n'est dit et c'est la Base. Ce service ne connaît ni la source de
     * l'effet ni la réponse d'un joueur — il reçoit donc la case, exactement comme
     * `StandardMove::byInstruction()` la reçoit.
     *
     * **La 355.10.d.2 est tenue par l'APPELANT** : quand la liste de
     * {@see \App\Plugin\Riftbound\Game\Play\PlayDestinations::forToken()} n'a qu'une case — un
     * contrôleur sans Battlefield —, aucune question ne se pose et la case unique arrive ici. Ce
     * site ne pose jamais de question et n'en refuse aucune : il pose.
     *
     * @param int $seatIndex 182/183 — le contrôleur de l'effet, donc le contrôleur ET le
     *                       propriétaire du token (`#le-controleur-est-le-proprietaire`)
     * @param PlayLocation $location 440.2.b — la case où l'objet naît. `PlayLocation::base()` est
     *                               le défaut de la 440.2.b pour tout ce que l'effet ne place pas
     */
    /** 440.2 — l'identifiant d'un token créé, son ordinal dans la partie et la carte qui le décrit. */
    public static function instanceIdFor(int $ordinal, string $cardId): string
    {
        return sprintf('t%d:%s', $ordinal, $cardId);
    }

    public function forSeat(
        Boardgame $game,
        int $seatIndex,
        CreatedToken $token,
        PlayLocation $location,
    ): CardInstance {
        $card = new CardInstance(
            instanceId: self::instanceIdFor($game->nextTokenOrdinal(), $token->cardId),
            cardId: $token->cardId,
            ownerIndex: $seatIndex,
            controllerIndex: $seatIndex,
            // 141.1.a.1 — les deux Locations du Board sont deux ZONES, et l'objet naît directement
            // dans la sienne (440.2.a). La question est posée AVANT `EntryStateResolver`, dont une
            // passive peut lire le lieu.
            zone: $location->battlefieldIndex === null ? ZoneId::Base : ZoneId::Battlefield,
            // 184.1 — l'état d'entrée est celui que l'EFFET écrit, lu à la compilation sur le
            // descripteur (`CreatedToken` `#le-descripteur-ecrit-letat`) : les quatre cartes à Gold
            // du périmètre impriment « exhausted » et contredisent donc le défaut de la 359.2.d.
            exhausted: !$token->entersReady,
            isToken: true,
            // 440.2 — les caractéristiques que l'EFFET écrit, pour les cinq familles qu'aucune
            // carte du corpus ne décrit (`CreatedToken` `#quand-le-corpus-ne-decrit-rien`).
            // `null` pour les quatorze autres : la base répond, comme pour toute carte.
            declared: $token->declared,
        );

        // 363 / 740.1.a — la passive amie l'emporte sur le défaut de l'EFFET (184.1) quand elle
        // vise ce token, et la question se pose AVANT la pose : le token n'est pas encore à la
        // Base, donc il ne peut pas être sa propre source (`#la-passive-amie`).
        // task-230 — `EntryStateResolver` `#les-faits-de-litem` : une création n'a aucun fait de finalisation
        // (`none()`) ; `#la-destination` : la case de la création, que « *units you play to battlefields you control* »
        // lit pour un token UNIT comme pour une carte jouée (⚖️ n°1 tranché B).
        $written = $this->entryStates->writtenFor(
            $game,
            $seatIndex,
            $card,
            isToken: true,
            facts: EventFacts::none(),
            destination: $location,
        );

        if ($written !== null) {
            $card->setExhausted(!$written);
        }

        $this->place($game, $seatIndex, $card, $location);

        // 184.3 — « *The effect may grant temporary abilities or modifications to the token* ». Les
        // mots-clefs que le descripteur nomme entrent AVEC l'objet, et pas comme une propriété de
        // plus : un accord de la couche Ability est ce que `KeywordsResolver::has()` lit déjà, donc
        // un Sprite `[Temporary]` se lit par le MÊME chemin qu'une unité que `Fading Memories`
        // aurait rendue temporaire (`CreatedToken` `#les-mots-clefs-du-token`).
        //
        // **`permanent` et pas `this_turn`** : rien dans la 184.3 ne borne la caractéristique d'un
        // token à un tour, et l'y borner ferait survivre au Cleanup de fin de tour (317.2.c) un
        // Sprite que la 816.1.b doit tuer au tour suivant.
        //
        // **`amount: 0`** — la famille est redondante (816.2), donc elle ne porte aucun X, ce que
        // `ActiveEffect` `#coherence` vérifie à la relecture.
        foreach ($token->grantedKeywords as $keyword) {
            $game->addActiveEffect(new ActiveEffect(
                // 440.2.b — l'objet créé n'a pas de « source » qui lui survive : c'est l'EFFET qui
                // le définit, et l'effet a fini de résoudre. `null` est l'aveu exact.
                sourceInstanceId: null,
                targetInstanceId: $card->instanceId,
                layer: EffectLayer::Ability,
                operation: ModifierOperation::GrantKeyword,
                amount: 0,
                duration: EffectDuration::Permanent,
                keyword: $keyword,
            ));
        }

        return $card;
    }

    /**
     * <a id="contested-par-la-190-3-a"></a>
     * **440.2.a — l'objet naît DIRECTEMENT dans sa zone**, Base ou garnison d'un Battlefield.
     *
     * ```
     * 190.3.a. Contested is a temporary status applied to the battlefield when a Unit controlled by
     *          a Player who does not currently Control that Battlefield Moves OR OTHERWISE BECOMES
     *          PRESENT there.
     * ```
     *
     * **C'est la 190.3.a et NON la 190.3.a.1 qui s'applique**, et la nuance décide de la ligne :
     * la sous-règle ne parle que d'unités « *moving to or being played to* », or la 185.2.a
     * distingue « *created* » de « *played* » — un token n'est ni l'un ni l'autre. La règle mère,
     * elle, écrit « *or otherwise becomes present there* », ce qui est exactement ce qui se passe
     * ici. L'oublier laisserait un token naître chez l'adversaire sans que la 323.8 ne stage le
     * moindre Combat.
     *
     * **`applyContested()` sort par sa propre garde** quand la case est déjà contestée ou quand le
     * siège la contrôle déjà — ce qui est le cas de toutes les cases que
     * {@see \App\Plugin\Riftbound\Game\Play\PlayDestinations::forToken()} offre (355.2.a). Elle
     * n'a d'occupant que par la forme « *here* » (359.3.f.1), dont la Location vient de la SOURCE
     * et non d'une liste bornée au contrôle.
     */
    private function place(Boardgame $game, int $seatIndex, CardInstance $card, PlayLocation $location): void
    {
        if ($location->battlefieldIndex === null) {
            $game->player($seatIndex)->base->add($card);

            return;
        }

        $battlefield = $game->battlefieldAt($location->battlefieldIndex);
        $battlefield->units->add($card);

        // 190.3.a — « *when a Unit … becomes present there* » : un token gear `[Deploy]` (830.1.b, task-222) ne
        // conteste rien (`Battlefield` `#un-gear-n-occupe-rien`). Sans lecteur, la lecture d'avant.
        $types = $this->printed?->cardTypesOf($card) ?? [];

        if (!in_array('gear', $types, true) || in_array('unit', $types, true)) {
            $battlefield->applyContested($seatIndex);
        }
    }
}
