<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision;

/**
 * Ce que **toute** politique de siège doit savoir dire : son nom.
 *
 * <a id="pourquoi"></a>
 * ## Une interface d'un seul verbe, et elle vaut son fichier
 *
 * Les cinq politiques de ce dossier déclaraient déjà `name(): string`, chacune avec son docblock
 * expliquant la même chose — le nom est ce que `session_decisions.decided_by` consigne, donc ce
 * qu'une mesure compare, donc ce qui empêche de comparer une absence de stratégie à une vraie.
 * Cinq copies d'une règle sont cinq occasions qu'une sixième politique arrive sans elle.
 *
 * Ce qu'elle rend **possible** est ce qui l'a fait naître : le ⚖️ de la task-07 fait d'un
 * `behaviour` un **profil complet**, donc `ResolvedSeatProfile::policyFor()` doit pouvoir rendre
 * « la politique de ce siège pour ce genre d'attente » sans savoir de quel genre il s'agit. Sans un
 * type commun, cette fonction aurait un type de retour `mixed` — et le test qui vérifie le contrat
 * des deux moitiés n'aurait rien à interroger.
 *
 * **Elle ne déclare pas de méthode de décision**, et c'est délibéré : les cinq attentes ne posent
 * pas la même question (garder combien de cartes, quelle option de paiement, passer ou non, quelle
 * action). Une signature commune obligerait à un type union que personne ne pourrait honorer.
 * Ce qu'elles ont en commun est leur **identité**, pas leur forme.
 */
interface NamedPolicy
{
    /**
     * L'identifiant consigné dans `session_decisions.decided_by` — vocabulaire fermé côté plugin,
     * opaque côté Core (`.agent/database.md`).
     *
     * Le changer rend les anciennes mesures incomparables aux nouvelles, ce qui est la conséquence
     * correcte quand le comportement a changé et un mensonge quand il n'a pas bougé.
     */
    public function name(): string;
}
