<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Play;

/**
 * **Un lien vers un autre Play** — `$defs.Link` de `Play.schema.json` (task 1.8), par l'`id` du Play visé.
 *
 * <a id="cible-inconnue"></a>
 * **« Inconnu » ne se vérifie pas ici** : un lien pointe un IDENTIFIANT, et un objet valeur sans magasin ne sait
 * pas quels Plays existent. {@see Play} refuse seulement le lien vers soi ({@see \App\Plugin\Riftbound\Exception\
 * InvalidPlay::SELF_LINK}) ; qu'un lien nomme un Play absent est la question du magasin (task 3.2), qui seul tient
 * la liste des Plays.
 */
final readonly class PlayLink
{
    public function __construct(public string $to, public PlayLinkKind $kind, string $path = 'links[*]')
    {
        PlayGuard::slug($to, $path . '.to');
    }
}
