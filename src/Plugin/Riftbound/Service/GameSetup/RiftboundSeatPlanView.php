<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Entity\GameSessionSeat;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybookLoader;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;

/**
 * **Le plan que ce siège suit AUJOURD'HUI** — l'autre moitié du temps 3 du cycle du plan
 * (⚖️ n°1 de la tranche 8 de la task-19, tranché par Raulnet le 2026-08-24).
 *
 * <a id="pourquoi-la-projection"></a>
 * ## Pourquoi la projection, et pas le journal
 *
 * `.agent/plan-de-deck.md` exige depuis la task-15 un lecteur qui rapproche `detail.plan` du
 * playbook **courant** et signale une version périmée. Le journal ne peut pas le fournir : il est
 * Core, il ne traverse aucun plugin, et « quelle version ce deck dérive maintenant » demande de
 * lire un fichier que seul le plugin connaît. La projection, elle, est déjà l'endroit où le plugin
 * répond aux questions de l'écran.
 *
 * Le tiroir compare donc **deux chaînes servies** — celle que la décision porte, celle que la
 * projection sert — et ne dérive rien. C'est le précédent du surlignage, « ne comparer que des
 * identifiants », appliqué une fois de plus.
 *
 * <a id="la-clef-est-absente"></a>
 * ## La clef est ABSENTE, jamais nulle
 *
 * Même contrat que {@see ResolvedSeatProfile::planDetail()}, dont la forme est reprise mot pour
 * mot : un tableau vide se répand par `...` et la clef disparaît. Trois situations la laissent
 * absente, et aucune n'est une erreur — un siège **humain** (il décide lui-même, la question ne se
 * pose pas), un siège CPU à `behaviour` nommé (`keep`, `unplayable_first_turn` : on lui a donné un
 * ordre, aucun plan n'est en jeu), et un deck **sans** playbook (10 listes du corpus sur 36 n'ont
 * aucune chaîne, et c'est un aveu nommé plutôt qu'un plan par défaut).
 *
 * Un `plan: null` se lirait « ce siège suit un plan qui n'a pas de nom », ce qui est faux dans les
 * trois cas.
 *
 * <a id="le-loader-et-pas-le-resolveur"></a>
 * ## Il lit le LOADER et non {@see RiftboundSeatPolicyResolver}, et la nuance est le sujet même
 *
 * Le résolveur répond à « quelle politique a décidé », ce qui suppose de construire le critère de
 * chaîne — donc de dériver l'index d'interactions du deck entier, à chaque `GET /state`, pour une
 * réponse dont l'écran n'a pas besoin. Le loader répond à « que dit le fichier de ce deck
 * aujourd'hui », qui est **exactement** la question du temps 3, et il mémorise par slug.
 *
 * Les deux réponses peuvent différer, et c'est une information plutôt qu'un défaut : un playbook
 * dont le critère ne se construit plus laisse le siège se replier (`decided_by` le dit,
 * `.agent/database.md`) alors que le fichier existe toujours. Le journal dit ce qui a **décidé**,
 * cette vue dit ce que le dépôt **dérive** — les confondre ferait de la dérive du plan une
 * question qu'on ne pourrait plus poser.
 *
 * Le slug, lui, n'est pas redérivé d'une seconde façon : c'est le même
 * {@see RiftboundDeckListParser::deckSlugFromName()} que le résolveur appelle, et son docblock dit
 * pourquoi les deux sens vivent dans une seule classe.
 */
final readonly class RiftboundSeatPlanView
{
    public function __construct(
        private DeckPlaybookLoader $playbooks,
        private RiftboundDeckListParser $decks,
    ) {
    }

    /**
     * @return array{plan?: array{slug: string, version: string|null}} vide quand ce siège ne suit
     *                                                                aucun plan — voir
     *                                                                `#la-clef-est-absente`
     */
    public function of(?GameSessionSeat $seat): array
    {
        if ($seat === null || $seat->isHuman()) {
            return [];
        }

        // La liste fermée des `behaviour` appartient au résolveur, et son défaut est le SEUL qui
        // aille chercher un plan (`RiftboundSeatPolicyResolver::resolve()`, première branche). Le
        // recopier ici serait une seconde définition de « ce siège suit son deck ».
        if ($seat->getBehaviour() !== RiftboundSeatPolicyResolver::DEFAULT) {
            return [];
        }

        $name = $seat->getDeck()?->getName();
        if ($name === null) {
            return [];
        }

        $slug = $this->decks->deckSlugFromName($name);
        $playbook = $this->playbooks->load($slug);

        // `version` peut valoir `null` sur un playbook antérieur à la task-15, et il est servi tel
        // quel : la comparaison du tiroir porte alors sur deux absences, ce qui est exact — rien
        // n'a dérivé, personne ne sait de quoi.
        return $playbook === null ? [] : ['plan' => ['slug' => $slug, 'version' => $playbook->version]];
    }
}
