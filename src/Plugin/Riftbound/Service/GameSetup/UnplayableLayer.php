<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

/**
 * **À quelle profondeur une carte de la main a été écartée** — la COUCHE, à côté du motif.
 *
 * <a id="pourquoi-une-couche"></a>
 * ## Deux questions, et le motif seul ne répond qu'à la seconde
 *
 * Demande de Raulnet (2026-08-16, née de sa session 20) : « je ne peux pas jouer `Overzealous Fan`
 * et rien ne me dit pourquoi ». Le motif nomme ce qui a bloqué (`unemitted_event`) ; la couche dit
 * **ce que ça coûterait de le débloquer**, ce qui est l'autre moitié de la réponse :
 *
 * | Couche | Ce qu'un joueur doit en comprendre | Ça change quand… |
 * |---|---|---|
 * | `not_from_hand` | cette carte ne se joue pas depuis une main, jamais | une seconde zone d'origine est écrite |
 * | `not_executable` | ce moteur ne sait pas exécuter son texte | une tranche de moteur l'écrit — **pas pendant la partie** |
 * | `not_payable` | son coût n'est pas payable | une rune se prépare, ou jamais si le coût est illisible |
 * | `no_legal_choice` | il n'y a rien à viser | une unité arrive sur le plateau |
 * | `not_now` | la carte est jouable, le **moment** ne l'est pas | au pas suivant |
 *
 * Les trois premières lignes sont des faits de la **carte**, les deux dernières des faits du
 * **plateau** et du **moment**. C'est exactement ce qui décide de ce qu'un joueur fait ensuite :
 * attendre son tour, préparer une rune, ou renoncer à cette carte pour toute la partie.
 *
 * <a id="ordre"></a>
 * ## L'ordre est celui de `RiftboundPlayableCards::among()`, et pas un classement
 *
 * Une carte peut être bloquée à plusieurs couches à la fois ; celle qui est servie est la
 * **première** que le moteur rencontre — donc l'ordre du cascade qui décide déjà de l'offre, et
 * jamais un jugement posé ici sur ce qui est « le plus important ». Servir autre chose que ce que
 * le moteur a réellement constaté ferait de cette réponse une seconde dérivation
 * (`docs/getdesign.md` §12.12), c'est-à-dire précisément ce que ce champ existe pour éviter.
 *
 * `not_now` est en dernier pour une raison de code et non de goût : les quatre autres sont
 * constatées **dans** `among()`, celle-ci hors de lui — elle ne s'applique qu'à une carte que
 * `among()` a retenue.
 */
enum UnplayableLayer: string
{
    /**
     * 351 — cette carte n'est ni une unité ni un sort, donc rien ne la joue depuis une main.
     *
     * Le cas réel du corpus est le **Gear** (115 cartes) : la 148.1.a.1 le range à la Base, et
     * `RiftboundPlayableCards::kindOf()` ne lui donne aucune sorte de Chain Item. Un token (179)
     * tomberait ici aussi, s'il pouvait être en main.
     */
    case NotFromHand = 'not_from_hand';

    /**
     * 340.1 — ce moteur ne sait pas exécuter tout le texte de la carte.
     *
     * Le motif est alors une valeur d'`EffectCompilationRefusal`, c'est-à-dire **le vocabulaire
     * exact que `riftbound:effects:coverage` compte** : le joueur, le rapport de couverture et la
     * roadmap nomment la même chose du même mot. C'est la couche d'`Overzealous Fan`.
     */
    case NotExecutable = 'not_executable';

    /** 444 — le Total Cost n'a aucune solution de paiement sur ce plateau, ou n'est pas lisible. */
    case NotPayable = 'not_payable';

    /**
     * 355.8 — une instruction de la carte n'a aucune cible légale.
     *
     * La couche est nommée plus large que son unique motif d'aujourd'hui, parce que la 355 en
     * demande d'autres du même genre — la Location de la 355.2, les modes de la 355.3 — et qu'elles
     * se refusent toutes pour la même raison : « *valid choices must be made* » (355.8).
     */
    case NoLegalChoice = 'no_legal_choice';

    /**
     * La carte est jouable ; c'est le **moment** qui ne l'est pas.
     *
     * Seule couche qui ne parle pas de la carte, et la seule dont la réponse change au pas suivant.
     */
    case NotNow = 'not_now';
}
