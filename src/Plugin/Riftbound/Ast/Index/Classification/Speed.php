<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index\Classification;

/**
 * **La vitesse d'une carte** — le moment de jeu qu'elle permet, que la guideline §4 nomme « *vitesse* ». Il nomme ;
 * il ne classe aucune carte (E2 2.3).
 *
 * <a id="etats-du-tour"></a>
 * ## Les noms sont ceux des états du tour
 *
 * La 307 (*States of the Turn*) croise deux axes : *Neutral* ou *Showdown* (308), *Open* ou *Closed* (309), d'où
 * quatre états (310.1 à 310.4). Une carte ne se joue, par défaut, qu'en *Neutral Open* à son tour (310.1.a) ; deux
 * mots-clés de permission élargissent ce moment, et chacun est inclusif du précédent :
 *
 * - `neutral_open` — aucun mot-clé : le défaut de la 310.1.a, et celui d'un sort (155) ;
 * - `action` — [Action] (806) : en *Showdown*, au tour de n'importe quel joueur (806.1.b, 806.2), la seule
 *   permission que la 308.1.a laisse en *Showdown State* ;
 * - `reaction` — [Reaction] (813) : tout ce qu'[Action] permet (813.1.b), plus les *Closed States* (813.1.c,
 *   309.1.a). [Quick-Draw] (819) donne [Reaction] de façon inhérente (819.1.b).
 *
 * Dans l'AST, la permission se lit sur un `KeywordAbilityNode` (`keywordId`) ou sur `permissiveKeywordIds`
 * d'une capacité ; {@see self::keywordIds()} dit lesquels.
 *
 * <a id="ferme"></a>
 * ## Fermé
 *
 * Ajouter un cas (un mot-clé de permission qu'une révision du règlement définirait) est une **montée de version
 * de l'index général** (section `classification`, E2 1.5). Chaque numéro de ce docblock est vérifié par un test
 * contre le règlement, et chaque {@see self::rule()} contre `document/RULES_INDEX.md`.
 */
enum Speed: string
{
    /** 307 — aucun mot-clé de permission : *Neutral Open*, à son tour (310.1.a). */
    case NeutralOpen = 'neutral_open';

    /** 806 — [Action] : en *Showdown*, au tour de n'importe quel joueur (806.1.b). */
    case Action = 'action';

    /** 813 — [Reaction], ou [Quick-Draw] (819.1.b) : en plus, en *Closed State* (813.1.c). */
    case Reaction = 'reaction';

    /** La règle qui nomme ce moment — un numéro de `document/RULES_INDEX.md`. */
    public function rule(): string
    {
        return match ($this) {
            self::NeutralOpen => '307',
            self::Action => '806',
            self::Reaction => '813',
        };
    }

    /**
     * Les `KeywordId` du schéma CardAst qui donnent cette vitesse ; vide pour le défaut.
     *
     * @return list<string>
     */
    public function keywordIds(): array
    {
        return match ($this) {
            self::NeutralOpen => [],
            self::Action => ['action'],
            self::Reaction => ['reaction', 'quick_draw'],
        };
    }
}
