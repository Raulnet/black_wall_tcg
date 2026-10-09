<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Segmentation;

/**
 * Un texte qui égale la DÉFINITION d'un mot-clef est réécrit dans la forme courte du mot-clef.
 *
 * **Décision Raulnet du 2026-09-05, ADR 0047 : la définition l'emporte sur la forme.** Trois sets
 * ont précédé le mot-clef que le quatrième a introduit, et leurs cartes écrivent en toutes lettres
 * ce que le rappel du mot-clef dit entre parenthèses. La grammaire les lisait comme deux choses
 * différentes, et tout ce qui compte des nœuds — le moteur, la couverture, le backlog, l'index
 * d'interactions, les KPI — les voyait différentes.
 *
 * ```
 * 441.1. Burning is the act of moving cards from the top of a player's Main Deck to their trash.
 * 441.2. This action is formatted as "Burn X."
 * ```
 *
 * La 441.1 définit l'**acte**, la 441.2 la **forme**. Lire la 441.2 comme une condition ferait de
 * `Minefield` un déplacement de cartes qui ne déclenche jamais « *when you burn* » ; lire la 441.1
 * en fait un Burn.
 *
 * ## Réécrire le TEXTE, et jamais fabriquer le nœud
 *
 * C'est le point de conception, et il tient en une phrase : la normalisation rend **le nœud du
 * mot-clef, produit par le même code**, parce qu'elle rend à la grammaire un texte que la grammaire
 * lisait déjà. `Minefield` produit le nœud de `Kennen, Storm of Shuriken` au byte près (hors trace),
 * sans qu'aucune ligne de `KeywordAbilityResolver` ni d'`ActionEffectParser` ne soit touchée. Un
 * second chemin qui composerait « le même » nœud à la main serait deux vérités à tenir d'accord —
 * exactement ce que `#jamais-deux-listes` refuse ailleurs.
 *
 * ## Elle s'applique au TEXTE DE RÈGLE, jamais au rappel
 *
 * La 135.2.d.3 (« *The presence, absence, or exact wording of reminder text has no effect on game
 * function* ») fait qu'un rappel n'est pas un énoncé. `AbilitySegmenter` appelle donc ce normaliseur
 * sur la ligne **déjà débarrassée de sa parenthèse** : sans ça, `Kennen` — qui imprime `[Burn 2]`
 * *et* son rappel — verrait son propre rappel réécrit en un second `[Burn 2]`.
 *
 * ## Le RELEVÉ trouve, la table DÉCLARE, et un test les confronte
 *
 * `riftbound:keywords:long-forms` cherche les formes longues **sans rien déclarer** — il part des
 * rappels imprimés au corpus. La table ci-dessous, elle, est une **grammaire** : trois motifs
 * dérivés de ces mêmes rappels. Les deux peuvent diverger le jour où un set imprime une quatrième
 * formulation, et c'est le seul risque de ce dispositif — d'où `LongFormNormalizationTest`, qui
 * exige que les deux rendent **exactement** les mêmes cartes, dans les deux sens.
 *
 * ## Ce qui n'est PAS écrit, et pourquoi
 *
 * - **`[Tank]` en forme longue** (807 : « *I must be assigned combat damage first* ») — **0 carte**
 *   au corpus, mesuré. Écrire un motif que rien ne prend serait une branche jamais exécutée ;
 * - **les 13 autres mots-clefs à rappel imprimé** (`[Accelerate]`, `[Deflect]`, `[Ganking]`,
 *   `[Temporary]`, `[Level]`, `[Flow]`, `[Stun]`, `[Empower]`, `[Hunt]`, `[Vision]`, `[Shield]`,
 *   `[Assault]`, `[Legion]`) — **0 forme longue chacun**, mesuré par le relevé ;
 * - **les actions des 408-447 sans mot-clef imprimé** (`Draw`, `Kill`, `Recycle`…) — un vocabulaire
 *   fermé les range déjà, et personne ne les a **rebaptisées** : ce n'est pas le même souci.
 */
final class LongFormNormalizer
{
    /** La trace que le nœud produit portera — un seul mot, fermé, absent partout ailleurs. */
    public const PROVENANCE = 'long_form';

    /**
     * Un nombre écrit en toutes lettres : le corpus mélange « 2 » et « two » dans la MÊME
     * définition (`[Predict 2]` imprime les deux selon la carte).
     */
    private const NUMBER_WORDS = [
        'one' => '1', 'two' => '2', 'three' => '3', 'four' => '4', 'five' => '5',
    ];

    /**
     * Les trois formes longues du corpus, chacune avec la règle qui la définit.
     *
     * **Le montant est OPTIONNEL et vaut 1 quand il manque** — « *the top card* » est un Burn 1 et
     * un Predict 1 : la 441.2 écrit « *Burn X* », et un X omis vaut 1 (le même principe que la
     * 807.1.b.3 pour `[Assault]`).
     *
     * @var array<string, array{pattern: string, keyword: string}>
     */
    private const LONG_FORMS = [
        // 441.1 — « *moving cards from the top of a player's Main Deck to their trash* ».
        // `Minefield` (sfd-212-221) l'écrit à la troisième personne du contrôleur, les rappels du
        // corpus à la sienne et à celle d'un autre joueur : les deux possessifs sont attestés.
        'burn' => [
            'pattern' => '/\bput the top (?:(?P<n>\d+|one|two|three|four|five) )?cards? of '
                . '(?:your|their) main deck into (?:your|their) trash\b\.?/iu',
            'keyword' => 'Burn',
        ],
        // 437.1 — « *look at the top X cards of your Main Deck, recycle any number, put the rest
        // back in any order* ». Les TROIS phrases sont exigées, et c'est ce qui sépare
        // `The Candlelit Sanctum` (ogn-291-298) des onze « *look at the top N* » qui **piochent** :
        // la 437 ne pioche pas, et une carte qui pioche n'écrit jamais la troisième phrase.
        'predict' => [
            'pattern' => '/\blook at the top (?:(?P<n>\d+|one|two|three|four|five) )?cards? of '
                . 'your main deck\.\s*(?:you may )?recycle (?:any(?: number)?|one or both|it|them)'
                . '(?: of them)?\.\s*put (?:the rest|those you don\'t) back in any order\b\.?/iu',
            'keyword' => 'Predict',
        ],
        // 826.3 — « *It is functionally short for "I must be assigned lethal damage after any
        // other unit …"* ». Le règlement va plus loin que la définition : il nomme `Caitlyn,
        // Patrolling` **comme portant Backline** dans ses propres exemples (467.2.c.8, 467.2.c.9),
        // ce qui rend la décision de la task-78 littérale sur cette carte-là.
        //
        // ANCRÉE sur la ligne entière, à la différence des deux autres : Backline n'est pas un
        // effet dans une phrase mais une capacité passive qui EST la ligne, donc la réécrire au
        // milieu d'un texte fabriquerait une capacité que la carte n'imprime pas.
        'backline' => [
            'pattern' => '/^i must be assigned combat damage last\.?$/iu',
            'keyword' => 'Backline',
        ],
    ];

    /**
     * La ligne réécrite, ou `null` quand elle ne porte aucune forme longue.
     *
     * `$head` est la ligne **sans son rappel** — voir le docblock de classe, 135.2.d.3.
     */
    public function normalize(string $head): ?string
    {
        $rewritten = $head;
        foreach (self::LONG_FORMS as $form) {
            $rewritten = (string) preg_replace_callback(
                $form['pattern'],
                static function (array $match) use ($form): string {
                    $amount = $match['n'] ?? '';
                    $amount = self::NUMBER_WORDS[mb_strtolower($amount)] ?? $amount;

                    return $amount === ''
                        ? sprintf('[%s].', $form['keyword'])
                        : sprintf('[%s %s].', $form['keyword'], $amount);
                },
                $rewritten,
            );
        }

        return $rewritten === $head ? null : $rewritten;
    }
}
