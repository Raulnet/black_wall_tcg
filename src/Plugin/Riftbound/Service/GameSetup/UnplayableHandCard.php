<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

/**
 * Une carte de la main que le moteur **n'offre pas**, et la raison qu'il en donne.
 *
 * <a id="pourquoi"></a>
 * ## Le pendant de `RiftboundPlayableCard`, et il naît du même passage
 *
 * Demande de Raulnet (2026-08-16, née de sa session 20) : « je ne peux pas jouer `Overzealous Fan`
 * et rien ne me dit pourquoi ». Le front ne connaissait que `legalActions` — la liste de ce qui est
 * jouable — et une liste ne dit jamais pourquoi quelque chose n'y est pas. **Depuis la sous-tranche
 * 5.5 de la task-19 il n'a même plus la liste** (`RiftboundSessionProjection`
 * `#plus-de-legalactions`), donc ce champ porte les DEUX moitiés : `null` dit « je l'offre », un
 * objet dit pourquoi pas. La raison appartient au
 * moteur, qui la constate déjà : `RiftboundPlayableCards::among()` écarte une carte par un
 * `continue` à chaque étape de son cascade, et cette classe est ce que ces `continue` **rendent**
 * au lieu de le taire.
 *
 * **Rien n'est recalculé pour la produire** : elle sort du même passage que `RiftboundPlayableCard`,
 * sur la même main, avec le même compilateur et le même solveur. Une seconde lecture qui répondrait
 * « pourquoi » à côté de celle qui répond « quoi » finirait par ne pas dire la même chose de la même
 * carte, ce qui est exactement le défaut que le joueur remarquerait le premier.
 *
 * <a id="console"></a>
 * ## Ce que ça sert, et la frontière que ça ne franchit pas
 *
 * Aujourd'hui, un seul lecteur : la **console du navigateur**, quand le joueur clique une carte
 * qu'il ne peut pas jouer (`session-play.js`). C'est un outil de mise au point, pas une interface —
 * aucun pixel, aucune classe CSS, aucun composant. L'affichage viendra **avec le design**, qui n'a
 * rien pour dire « voici pourquoi cette carte est grise » (`.agent/frontend.md` : un composant
 * manquant se remonte à la spécification, il ne s'invente pas dans `app.css`). La donnée est servie
 * d'abord parce qu'elle est ce qui manquait ; le rendu est nommé et non rendu.
 */
final readonly class UnplayableHandCard
{
    private function __construct(
        public string $instanceId,
        public UnplayableLayer $layer,
        public string $reason,
        public string $rule,
        public ?string $detail,
    ) {
    }

    /**
     * Un refus dont le motif appartient au vocabulaire de cette tranche.
     *
     * @param string|null $detail ce que le motif seul ne dit pas — les classifications d'une carte
     *                            que rien ne joue depuis une main, par exemple. `null` quand le
     *                            motif se suffit, et jamais une phrase de remplissage
     */
    public static function because(string $instanceId, UnplayableReason $reason, ?string $detail = null): self
    {
        return new self($instanceId, $reason->layer(), $reason->value, $reason->rule(), $detail);
    }

    /**
     * **340.1** — le refus du compilateur, servi dans SON vocabulaire.
     *
     * Le motif est une valeur d'`EffectCompilationRefusal` et le détail ce qu'elle nomme
     * (`gains_defender_designation` pour `Overzealous Fan`), c'est-à-dire mot pour mot ce que
     * `riftbound:effects:coverage` groupe. Le traduire ici produirait un second vocabulaire pour le
     * même fait, et un joueur qui lit `unemitted_event` peut chercher son motif dans la roadmap.
     */
    public static function notExecutable(string $instanceId, EffectCompilation $compilation): self
    {
        return new self(
            $instanceId,
            UnplayableLayer::NotExecutable,
            ($compilation->refusal ?? EffectCompilationRefusal::NoArtifact)->value,
            '340.1',
            $compilation->detail,
        );
    }

    /**
     * @return array{layer: string, reason: string, rule: string, detail: string|null}
     */
    public function describe(): array
    {
        return [
            'layer' => $this->layer->value,
            'reason' => $this->reason,
            'rule' => $this->rule,
            'detail' => $this->detail,
        ];
    }
}
