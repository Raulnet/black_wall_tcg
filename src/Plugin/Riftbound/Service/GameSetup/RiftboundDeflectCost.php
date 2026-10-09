<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;

/**
 * **809 — ce que coûte, en plus, le fait d'avoir CHOISI ces cibles-là.**
 *
 * ```
 * 356.2.a.2. The cost imposed by the Deflect keyword is a Mandatory Additional Cost.
 * 809.1.c.   "Spells and abilities an opponent controls that target [me] cost an amount of Power
 *            equal to [Deflect Value] more to play as an additional cost for each time they
 *            choose [me]."
 * 809.1.c.1. The Power used to pay this cost may always be of any Domain.
 * 809.1.d.   It is an effect that imposes a Mandatory Additional Cost on Spells and Abilities that
 *            choose the Game Object that has this ability.
 * ```
 *
 * <a id="qui"></a>
 * ## Pourquoi une classe de `Service/` et pas une méthode de `Game/`
 *
 * La Deflect Value **vient du corpus** — et `Game/` n'en lit aucun (§7.3). C'est la frontière
 * qu'`UnitMight` a posée la première et que `PrintedCharacteristics` a redite : le moteur reçoit le
 * nombre, il ne va pas le chercher. D'où le `int $deflectSurcharge` de `PlayCard::complete()`, à
 * côté d'`$isNonUnitGear` et de `$ambushes`.
 *
 * <a id="plus-seulement-imprimee"></a>
 * **Elle n'est plus seulement IMPRIMÉE depuis la task-91** : la 809.2 somme le mot-clef imprimé et
 * chaque source qui l'**accorde** (363, 824, 828, ou un effet à durée), donc ce qu'on lit ici est
 * la valeur *résolue* d'un objet du Board — `LayersResolver::deflectValueOf()`. Cette classe reste
 * dans `Service/` parce que sa **question** est celle du corpus et que son appelant est un
 * assembleur de partie ; ce qu'elle a cessé d'être est le lecteur d'un artefact.
 *
 * <a id="pour-chaque-fois"></a>
 * ## « *for each time they choose [me]* » — une SOMME sur les choix, pas sur les unités
 *
 * La 809.1.c compte les **désignations** et non les objets distincts : `Icathian Rain` (six
 * `deal_damage`) qui vise six fois la même unité à `[Deflect 2]` en doit douze. La boucle porte donc
 * sur les rangs d'instruction (`RiftboundTargetChoice::chosenOn()`), jamais sur un ensemble
 * dédoublonné — et c'est le seul endroit du dossier où un identifiant d'instance répété compte deux
 * fois.
 *
 * <a id="opponent"></a>
 * ## Seulement pour un ADVERSAIRE de la source
 *
 * « *Spells and abilities an **opponent** controls* » : viser sa propre unité à Deflect est gratuit.
 * La comparaison se fait avec le **contrôleur de l'item** — celui qui paie — et non avec le joueur
 * du tour, la même relativité que `TargetController` `#relatif` : une Reaction se joue sur le tour
 * d'en face, donc lire le tour ferait payer le mauvais siège.
 *
 * <a id="la-source-a-disparu"></a>
 * **Une cible introuvable ne coûte rien**, et c'est l'aveu sûr : entre le choix (355.5) et le
 * paiement (357), une Reaction peut avoir tué l'unité visée. Compter une Deflect Value pour un
 * objet que le plateau ne porte plus ferait payer un prix que rien ne justifie ; la 359.3.e.6
 * ignorera l'instruction à la résolution, et la 406.1 relira la légalité des cibles.
 */
final readonly class RiftboundDeflectCost
{
    public function __construct(
        private LayersResolver $layers,
        private ?RiftboundCardAstReader $ast = null,
    ) {
    }

    /**
     * **809.1.c** — le surcoût que ces désignations imposent au siège `$controllerIndex`, en Power
     * de n'importe quel domaine.
     *
     * @param list<string> $instanceIds les objets choisis, **dans l'ordre et avec leurs répétitions**
     *                                  (`#pour-chaque-fois`)
     */
    public function surchargeOn(Boardgame $board, int $controllerIndex, array $instanceIds, ?string $payingCardId = null): int
    {
        $total = 0;

        foreach ($instanceIds as $instanceId) {
            $total += $this->valueOf($board, $controllerIndex, $board->findCard($instanceId), $payingCardId);
        }

        return $total;
    }

    /**
     * **809.1.b.2 / 809.1.c** — ce que coûte de choisir CET objet-là, `0` quand il ne taxe rien.
     *
     * Les deux moitiés de la question sont ici et pas ailleurs : la valeur (le corpus) et le camp
     * (le plateau). Les séparer laisserait un appelant lire l'une sans l'autre, c'est-à-dire faire
     * payer un joueur pour sa propre unité.
     */
    public function valueOf(Boardgame $board, int $controllerIndex, ?CardInstance $card, ?string $payingCardId = null): int
    {
        // `#ignorer-en-payant` (task-196) — la carte dont on paie le coût ignore `[Deflect]`.
        if ($payingCardId !== null && $this->ignoredBy($payingCardId)) {
            return 0;
        }

        if ($card === null || $card->controllerIndex() === $controllerIndex) {
            // `#la-source-a-disparu` et `#opponent` — deux raisons différentes de ne rien devoir, et
            // la même réponse.
            return 0;
        }

        // `IgnoreDeflectHereShape` `#ignorer-ici` (task-201) — l'objet choisi est À un lieu dont une passive fait
        // ignorer `[Deflect]` à tout joueur (`Heisho, Shell of the World`).
        if ($this->ignoredHere($board, $card)) {
            return 0;
        }

        // ⚖️ n°2 de la task-91 (option A) — la valeur **RÉSOLUE**, imprimé et accords confondus
        // (809.2), lue par le seul lecteur qui sache les sommer (`LayersResolver`
        // `#huit-sources`). Un item de la Chain (355.9.a.2) n'est à aucune Location du Board, donc
        // ce même appel y rend l'imprimé seul — aucune branche n'est écrite ici pour ça, c'est le
        // `#hors-board` du résolveur qui répond.
        return $this->layers->deflectValueOf($board, $card);
    }

    /**
     * <a id="ignorer-en-payant"></a>
     * **809.1.c / 356.2.a.2 (task-196) — « *Ignore [Deflect] while paying this spell's cost* »**
     * (`Decree of Insight`) : le surcoût de la 809.1.c ne s'ajoute pas au coût de CETTE carte. La phrase
     * est un fait du coût et non une instruction de résolution — le compilateur la retire de l'effet
     * (`RiftboundEffectCompiler::withoutOwnCost()`), et c'est ici qu'elle se lit, au seul site qui
     * chiffre le surcoût, pour toute carte qui l'écrit dans son effet de sort.
     */
    public function ignoredBy(string $cardId): bool
    {
        foreach ($this->ast?->read($cardId)['abilities'] ?? [] as $ability) {
            if (!is_array($ability) || ($ability['kind'] ?? null) !== 'spell_effect') {
                continue;
            }

            $effect = is_array($ability['effect'] ?? null) ? $ability['effect'] : [];
            $steps = ($effect['kind'] ?? null) === 'sequence' && is_array($effect['steps'] ?? null)
                ? $effect['steps']
                : [$effect];

            foreach ($steps as $step) {
                if (is_array($step) && self::isIgnoredWhilePaying($step)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * `IgnoreDeflectHereShape` `#ignorer-ici` (task-201) — l'objet est-il à un Battlefield dont le carton fait
     * ignorer `[Deflect]` ? Relu à chaque paiement (363) : rien n'est stocké.
     */
    private function ignoredHere(Boardgame $board, CardInstance $card): bool
    {
        foreach ($board->battlefields() as $battlefield) {
            if (!$battlefield->units->contains($card->instanceId)) {
                continue;
            }

            foreach ($this->ast?->read($battlefield->card->cardId)['abilities'] ?? [] as $ability) {
                if (is_array($ability) && IgnoreDeflectHereShape::isIgnoredDeflect($ability)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * `#ignorer-en-payant` — ce pas est-il « *Ignore [Deflect] while paying this spell's cost* » ?
     *
     * @param array<string, mixed> $step
     */
    public static function isIgnoredWhilePaying(array $step): bool
    {
        $target = is_array($step['target'] ?? null) ? $step['target'] : [];
        $duration = is_array($step['duration'] ?? null) ? $step['duration'] : [];

        return ($step['kind'] ?? null) === 'modifier'
            && ($step['operation'] ?? null) === 'ignore_keyword'
            && ($step['grantedKeywordId'] ?? null) === 'deflect'
            && (is_array($target['reference'] ?? null) ? ($target['reference']['role'] ?? null) : null) === 'controller'
            && ($duration['kind'] ?? null) === 'while_paying'
            && ($duration['condition'] ?? null) === null;
    }
}
