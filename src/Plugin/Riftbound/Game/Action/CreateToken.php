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
use App\Plugin\Riftbound\Game\Play\EntryStateResolver;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **439 — Create** : produire un Game Object qui n'existait pas (task-55).
 *
 * ```
 * 439.1.   Create is the action of creating a new Game Object that did not exist before.
 * 439.2.c. [le token est créé sous le contrôle du contrôleur de l'effet]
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
 * aucune des étapes 354-359 n'a lieu. Le Game Object apparaît **directement** à sa zone (439.2.b),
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
 * (`RiftboundEffectCompiler::assertTokenDestination()`) plutôt qu'un cas écrit ici sans entrée.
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
    public function __construct(private EntryStateResolver $entryStates)
    {
    }

    /**
     * **Crée le token et le pose à la Base de son contrôleur**, puis rend l'objet créé.
     *
     * @param int $seatIndex 182/183 — le contrôleur de l'effet, donc le contrôleur ET le
     *                       propriétaire du token (`#le-controleur-est-le-proprietaire`)
     */
    public function forSeat(Boardgame $game, int $seatIndex, CreatedToken $token): CardInstance
    {
        $card = new CardInstance(
            instanceId: sprintf('t%d:%s', $game->nextTokenOrdinal(), $token->cardId),
            cardId: $token->cardId,
            ownerIndex: $seatIndex,
            controllerIndex: $seatIndex,
            zone: ZoneId::Base,
            // 184.1 — l'état d'entrée est celui que l'EFFET écrit, lu à la compilation sur le
            // descripteur (`CreatedToken` `#le-descripteur-ecrit-letat`) : les quatre cartes à Gold
            // du périmètre impriment « exhausted » et contredisent donc le défaut de la 359.2.d.
            exhausted: !$token->entersReady,
            isToken: true,
        );

        // 363 / 740.1.a — la passive amie l'emporte sur le défaut de l'EFFET (184.1) quand elle
        // vise ce token, et la question se pose AVANT la pose : le token n'est pas encore à la
        // Base, donc il ne peut pas être sa propre source (`#la-passive-amie`).
        $written = $this->entryStates->writtenFor($game, $seatIndex, $card, isToken: true);

        if ($written !== null) {
            $card->setExhausted(!$written);
        }

        $game->player($seatIndex)->base->add($card);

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
                // 439.2.b — l'objet créé n'a pas de « source » qui lui survive : c'est l'EFFET qui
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
}
