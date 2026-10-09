<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetChoice;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **355.3 + 355.8 — un MODE sans cible légale n'est pas offert** (task-96).
 *
 * ```
 * 355.3.  If the card being played has modes, make the appropriate choices.
 * 355.8.  Valid choices must be made for all targets.
 * 426.    Countering a spell targets a Chain Item.
 * ```
 *
 * <a id="le-meme-defaut-que-la-402-3"></a>
 * ## Il est né d'un PLANTAGE, comme {@see RiftboundActivationNeedsATargetTest}
 *
 * Le fichier voisin raconte le même accident au grain de l'**activation** ; celui-ci le raconte au
 * grain du **mode**, et la cause est identique — une offre qui énumère un geste dont la 355.8 ne
 * peut satisfaire aucune cible pose un item que plus rien ne fait avancer.
 *
 * `RiftboundTargetChoice::satisfiable()` autorise l'annonce dès qu'**une** branche est jouable
 * (`#par-mode`), ce qui est la 355.8 lue correctement : le contrôleur choisit son mode APRÈS avoir
 * annoncé. Ce qui manquait est la lecture symétrique — l'offre de modes doit alors ne porter que
 * **ces branches-là**. Sans elle, `first_mode` prenait la première et la partie gelait, puis
 * levait sur la 445 (« *left a Pending Chain Item nothing can pay* »).
 *
 * **Mesuré** : `Viktor Champion Deck` / `Best Of Ivern Rqutrecht`, graine 3. Le défaut est
 * ANTÉRIEUR à la task qui l'a atteint — aucune carte modale à branche ciblée ne compilait avant que
 * la task-96 n'ouvre la destination d'un token, donc `Flurry of Feathers` n'était jamais offerte.
 *
 * <a id="les-deux-sens"></a>
 * ## Il tient les DEUX sens, et c'est ce qui le rend utile
 *
 * Un test qui n'affirmerait que le refus resterait vert si l'offre cessait d'énumérer TOUT mode qui
 * cible — c'est-à-dire si la 355.8 était appliquée trop large, ce qui retirerait au joueur la
 * moitié d'une carte. La moitié « une branche sans cible reste offerte » est donc l'assertion qui
 * borne le correctif.
 */
final class RiftboundModeNeedsATargetTest extends KernelTestCase
{
    /**
     * `Flurry of Feathers` (unl-044-219) — la carte que la remesure a trouvée en plantant.
     *
     * « *Choose one — Counter a spell. / Play four 1 [M] Bird unit tokens with [Deflect].* » : le
     * mode **0** cible un Chain Item (426), le mode **1** ne cible rien (440).
     */
    private const MODAL = 'unl-044-219';

    /** 426 / 355.8 — une Chain vide n'offre aucun sort à contrer, donc ce mode n'est pas jouable. */
    public function test_a_counter_mode_is_unplayable_when_the_chain_holds_nothing(): void
    {
        self::assertFalse(
            $this->targets()->satisfiableWithMode($this->board(), 0, self::MODAL, 0, null),
            'rule 355.8 : aucun Chain Item finalisé à contrer',
        );
    }

    /** L'autre moitié (`#les-deux-sens`) : la branche qui ne cible rien reste jouable. */
    public function test_the_token_mode_of_the_same_card_stays_playable(): void
    {
        self::assertTrue(
            $this->targets()->satisfiableWithMode($this->board(), 0, self::MODAL, 1, null),
            'rule 439 : créer des tokens ne désigne personne, donc la 355.8 est vide',
        );
    }

    /**
     * **355.8 lue sur la CARTE reste vraie**, et c'est ce qui garde l'annonce légale : la carte est
     * offerte parce qu'une branche l'est, et c'est l'offre de MODES qui écarte l'autre.
     */
    public function test_the_card_itself_stays_announceable(): void
    {
        self::assertTrue(
            $this->targets()->satisfiable($this->board(), 0, self::MODAL, null),
            'rule 355.3 avant 355.8 : une carte modale est satisfaisable si l’UN de ses modes l’est',
        );
    }

    private function targets(): RiftboundTargetChoice
    {
        self::bootKernel();

        /** @var RiftboundTargetChoice $targets */
        $targets = self::getContainer()->get(RiftboundTargetChoice::class);

        return $targets;
    }

    /** Un plateau nu : ni Chain, ni unité — exactement celui de la Main Phase où le gel se produit. */
    private function board(): Boardgame
    {
        return Boardgame::newDuel('m-355-3', 'Alice', 'Bo', rngSeed: 96, firstPlayerIndex: 0);
    }
}
