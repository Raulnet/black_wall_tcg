<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **Le TAG qu'une cible doit porter** (150.2) — un vocabulaire FERMÉ à une valeur, et c'est le
 * refus `choose:filter:tags` de la task-58 qui devient atteignable pour ce seul mot.
 *
 * ```
 * 150.2.    Tags are classifications that carry no rule of their own …
 * 821.1.c.  "… you may choose a Card you control with the Equipment tag."
 * ```
 *
 * <a id="pourquoi-une-seule-valeur"></a>
 * ## Une valeur, parce qu'une seule est demandée par une RÈGLE
 *
 * Le corpus imprime des dizaines de tags — `Noxus`, `Sand Soldier`, `Mech` — et aucun n'est
 * aujourd'hui lu par un texte de règlement : ils vivent dans le texte des cartes, que la 58 refuse
 * encore (`choose:filter:tags`, et il reste refusé pour tout autre tag). `Equipment` est le seul
 * que le **règlement** nomme comme critère de désignation, dans la 821.1.c, donc le seul qui entre
 * ici. Ouvrir l'énumération au vocabulaire complet du corpus donnerait un filtre que rien ne
 * demande et qu'aucune mesure ne borne.
 *
 * <a id="minuscule"></a>
 * ## La valeur est l'`originId` du corpus et jamais l'étiquette imprimée
 *
 * La classification est stockée par son `originId` (`equipment`, en minuscules), pas par son nom
 * d'affichage — c'est ce que `PrintedCharacteristics::tagsOf()` rend, et comparer une étiquette
 * traduite reviendrait à faire dépendre une règle de la langue de l'écran.
 */
enum TargetTag: string
{
    /** 821.1.c — « *a Card you control with the Equipment tag* ». */
    case Equipment = 'equipment';

    /** La règle qui fait de ce tag un critère de désignation. */
    public function rule(): string
    {
        return match ($this) {
            self::Equipment => '821.1.c',
        };
    }
}
