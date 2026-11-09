<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Playbook;

use App\Core\Deck\Entity\Deck;
use App\Plugin\Riftbound\Ast\Index\InteractionIndex;
use App\Plugin\Riftbound\Game\Decision\Mulligan\ChainDistanceCriterion;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlan;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;

/**
 * Le playbook d'un deck, **dérivé de son étude** — la chaîne nommée depuis l'inventaire de
 * l'[étape 12](roadmap.md#etape-12), la valeur visée de la main d'ouverture lue dans ses KPI.
 *
 * <a id="cycle"></a>
 * **Un plan dérivé est une hypothèse, pas un verdict**, et la différence est vérifiable plutôt que
 * promise : une hypothèse cite les mesures qui la fondent. C'est ce que le bloc `derivedFrom`
 * porte, valeur par valeur — `.agent/roadmap.md` « Le cycle du plan ». Le plan se dérive ici, se
 * confronte ensuite (`riftbound:mulligan:measure`, `riftbound:mulligan:oracle`, puis les
 * snapshots), et **tout écart corrige l'étude**, jamais les résultats.
 *
 * <a id="aucun-seuil"></a>
 * **Aucun seuil n'est choisi.** Chaque valeur du fichier se trace à une mesure ou à une propriété
 * de règle, et le dériveur préfère refuser à trancher : quand un deck porte plusieurs chaînes,
 * *laquelle* son plan joue n'est pas encore un fait mesuré, donc il lève
 * ({@see ChainSelectionNotNamedException}) au lieu d'en préférer une.
 *
 * <a id="borne"></a>
 * **Borne assumée de la v1 : le mulligan seulement.** Le moteur ne sait jouer que douze cartes et
 * un siège CPU n'en joue aucune, donc toute section « quoi jouer au tour N » serait dérivable et
 * **inconfrontable** — ce que la stratégie du projet interdit : une analyse doit être confrontable
 * avant d'être juste.
 */
final readonly class RiftboundPlaybookDeriver
{
    /**
     * <a id="v2"></a>
     * **La v2 de `Playbook.schema.json`** (task E2/3.3, ⚖️ E2-7) : les champs de la v1 inchangés, `against`
     * en moins, plus `plays` vide et `deckValues` aux sept clefs `null` — chacun avoué dans
     * `derivedFrom.values` ({@see DeckValueAvowals}). Le dériveur ne dérive aucun Play et aucune donnée
     * du deck en E2 ; il le dit, la forme de l'aveu `archetype: underived`.
     */
    public const FORMAT_VERSION = 2;

    /**
     * <a id="rejeu"></a>
     * **La provenance d'un plan de REJEU** (task-233, ADR 0156). Le texte des plans `trigger_enabling` reste mot pour
     * mot celui d'avant, délibérément : le réécrire déplacerait la `contentFingerprint` des plans dont rien n'a bougé,
     * donc périmerait le `detail.plan.version` de toutes les parties déjà jouées (task-15). Un plan de rejeu, lui, dit
     * ce qui le fonde — sa nature, son plafond, et ce que la nature n'a pas de commun avec un déclenchement.
     */
    private const REPLAY_DERIVATION = 'Chaîne de REJEU retenue par le PLAFOND — combien de fois le déplaceur peut '
        . 'faire revenir une carte dans une zone jouable (ReplayChain#plafond) —, départagé par la probabilité '
        . 'd\'assemblage du KPI 6 en cas d\'égalité. Le rejeu est la sixième nature de §5.2 (⚖️ n°1 A de la task-233, '
        . 'Raulnet 2026-10-15) : une carte change de zone et redevient jouable, donc son effet se refait (124, 359.3.d). '
        . 'Candidates bornées aux natures trigger_enabling et replay, au lien non démontré inerte ; la route deck '
        . '(no_assembly, 417.5) et un return sans contrôleur (either_side) ne fondent jamais un plan.';

    public function __construct(
        private RiftboundChainCandidates $candidates,
        private RiftboundDeckListParser $decks,
    ) {
    }

    /**
     * Le playbook de ce deck, ou `null` quand il n'y a rien à dériver.
     *
     * `null` n'est pas un échec : un deck dont l'index ne tire aucune chaîne n'a pas de plan de
     * chaîne, et la v1 ne dérive que celui-là. Un fichier écrit quand même déclarerait un plan
     * vide, ce qui se lirait comme un plan.
     *
     * @throws ChainSelectionNotNamedException quand deux chaînes restent à égalité sur les DEUX
     *                                         mesures de sélection — aucun deck du corpus n'y tombe
     *
     * @return array<string, mixed>|null le payload JSON, prêt à écrire
     */
    public function derive(Deck $deck): ?array
    {
        $candidates = $this->planCandidatesOf($deck);
        if ($candidates === []) {
            return null;
        }

        $name = (string) $deck->getName();
        $selection = $this->select($name, $candidates);
        $chain = $selection['chain'];
        $criterion = $this->criterionNameFor($chain);

        return [
            'formatVersion' => self::FORMAT_VERSION,
            'deck' => $name,
            // L'aveu, jamais une prétention : rien dans cette dérivation ne fonde un archétype, et
            // en inventer un ferait passer un silence pour un résultat. Le loader traduit ce mot
            // en une absence de plan, de sorte qu'aucun lecteur ne puisse le confondre avec un
            // archétype réel.
            'archetype' => DeckPlan::UNDERIVED,
            'entries' => [[
                'name' => $chain->key,
                // L'axe du côté reste ouvert, et c'est une MESURE : l'étape 10 a constaté que le
                // critère de chaîne est aveugle au côté — il ignore les ressources, donc il rend
                // le même nombre en premier et en second, là où le critère de jouabilité les
                // sépare franchement. Une entrée par côté publierait deux fois le même plan.
                // `against` n'existe plus en v2 (`EntryV2`, task E2/1.12 `#hypothese`) : le plan
                // adverse est une hypothèse de la connaissance, pas un champ du playbook.
                'onThePlay' => null,
                'criterion' => $criterion,
                'combos' => [],
                'chains' => [$chain->key],
            ]],
            // ⚖️ E2-7 : aucun Play référencé, aucune donnée du deck dérivée — chacun avoué dans
            // `derivedFrom.values`, jamais une valeur par défaut.
            'plays' => [],
            'deckValues' => DeckValueAvowals::deckValues(),
            'derivedFrom' => $this->provenance($deck, $selection, $criterion),
        ];
    }

    /**
     * **La chaîne que ce deck joue — le ⚖️ n°1, tranché par Raulnet le 2026-08-15 sur la
     * comparaison chiffrée des 34 decks.**
     *
     * <a id="plafond"></a>
     * **Le plafond de l'étape 12, départagé par la probabilité d'assemblage.** Le plafond dit
     * combien de fois l'événement de la chaîne peut survenir au plus avec les fournisseurs de ce
     * deck : c'est la mesure qui décrit ce que la chaîne **fait**, et non sa largeur. Il désigne
     * `event:move_completed` sur `Zed Lex 1` — la chaîne que l'étape 10 a réellement étudiée.
     *
     * **Pourquoi pas l'assemblage en premier**, alors qu'il répond toujours : mesuré sur le corpus,
     * il sélectionne la clef la **plus large** plutôt que le plan — sur `Zed Lex 1` il désignait
     * `zone:self:hand`, dont les deux bouts sont nombreux parce que beaucoup de cartes touchent la
     * main. Il survit en **départage**, où sa propriété d'être toujours défini est exactement ce
     * qu'on demande à un départage.
     *
     * **Pourquoi pas une passe d'oracle**, écartée nommément : l'oracle est un **plafond de
     * rejouabilité**, jamais une stratégie, donc il chiffrerait l'écart d'une chaîne à son propre
     * plafond et non sa supériorité sur une autre.
     *
     * **Une égalité sur les deux mesures reste un refus.** Elle ne se produit sur aucun deck du
     * corpus aujourd'hui, et c'est la raison de la garde plutôt qu'une raison de s'en passer :
     * départager au hasard ou par ordre de clef nommerait un plan que rien n'a mesuré, ce que
     * toute cette classe existe pour empêcher.
     *
     * @param non-empty-list<ChainCandidate> $candidates
     *
     * @throws ChainSelectionNotNamedException
     *
     * @return array{chain: ChainCandidate, contested: int, tieBroken: bool}
     */
    private function select(string $deckName, array $candidates): array
    {
        // Les deux mesures sont appliquées l'une APRÈS l'autre sur l'ensemble, jamais deux à deux
        // en chemin : départager en avançant ferait refuser une égalité que la mesure suivante
        // aurait tranchée, ou pire, une égalité qu'un candidat plus loin dominait.
        $topCeiling = $this->keepBest($candidates, static fn (ChainCandidate $c): float => (float) ($c->ceiling ?? 0));
        $tieBroken = \count($topCeiling) > 1;

        $winners = $this->keepBest($topCeiling, static fn (ChainCandidate $c): float => $c->assemblyAtOpening() ?? 0.0);
        if (\count($winners) > 1) {
            throw new ChainSelectionNotNamedException($deckName, $winners);
        }

        return ['chain' => $winners[0], 'contested' => \count($candidates), 'tieBroken' => $tieBroken];
    }

    /**
     * Les candidates qui maximisent une mesure — **toutes**, parce que le reste du départage a
     * besoin de savoir qu'il y en avait plusieurs.
     *
     * @param non-empty-list<ChainCandidate>  $candidates
     * @param callable(ChainCandidate): float $measure
     *
     * @return non-empty-list<ChainCandidate>
     */
    private function keepBest(array $candidates, callable $measure): array
    {
        $best = [$candidates[0]];
        $top = $measure($candidates[0]);

        foreach (\array_slice($candidates, 1) as $candidate) {
            $value = $measure($candidate);
            if ($value > $top) {
                $top = $value;
                $best = [$candidate];
            } elseif ($value === $top) {
                $best[] = $candidate;
            }
        }

        return $best;
    }

    /**
     * Les chaînes de ce deck qu'une **main** peut approcher — les seules dont un plan de mulligan
     * puisse parler.
     *
     * Les exclusions ne sont **pas des seuils** — ce sont des impossibilités, ou un arbitrage nommé. Depuis la task-233,
     * deux motifs de plus portent sur le rejeu : `either_side` (⚖️ n°2 A — un `return` sans contrôleur relierait deux
     * sièges) et `no_assembly` (⚖️ n°4 A — la route deck n'a pas de forme close, 417.5). Les quatre d'avant :
     *
     * - `practically_inert` — la mesure de lien de 14.1 **démontre** qu'aucun couple (fournisseur,
     *   écouteur) de cette chaîne ne se déclenche. Un plan bâti dessus creuserait vers deux cartes
     *   qui ne se parlent pas (⚖️ n°1 amendé, Raulnet 2026-08-16) ;
     * - `inert_in_hand` — la chaîne fonctionne, et **pas par les cartes qu'une main tire** : toutes
     *   les cartes comptées d'une extrémité sont `nominal` dans la table par carte de 14.4, ses
     *   seuls couples vivants étant portés par du sideboard. Un plan bâti dessus creuserait vers
     *   deux cartes qui se parlent sur le papier et jamais en partie (⚖️ n°1 de la task-110,
     *   Raulnet 2026-09-13) ;
     * - `out_of_hand` — une extrémité sans aucun exemplaire tirable. Le critère la chercherait en
     *   main à chaque fois sans jamais l'y trouver, donc `KeepsForPlanPolicy` mulliganerait
     *   **toutes** les mains jusqu'à la limite, après une carte qu'aucune pioche ne peut donner ;
     * - `degenerate` — les deux bouts sont la même carte, ce que le silence du KPI 6 diagnostique.
     *   Le critère mesurerait alors la présence d'une carte sous un nom qui promet une chaîne.
     *
     * Les quatre sont écrites sur {@see ChainCandidate::unplannableReason()}, avec la mesure qui les
     * a révélées. **Les chaînes `indeterminate` restent éligibles** : leur niveau tient à une
     * restriction que la grammaire n'a pas enregistrée, et un trou de grammaire ne décide pas d'un
     * plan.
     *
     * @return list<ChainCandidate>
     */
    public function planCandidatesOf(Deck $deck): array
    {
        return array_values(array_filter(
            $this->candidates->of($deck),
            static fn (ChainCandidate $candidate): bool => $candidate->isPlannable(),
        ));
    }

    /**
     * Le point de la courbe que le plan vise : **`d0`, parce qu'une chaîne se tient par ses deux
     * bouts.**
     *
     * Ce n'est pas un seuil coupé dans une distribution mais la définition de « la chaîne
     * tourne » : `ChainDistanceCriterion` compte les rôles manquants, et une chaîne à laquelle il
     * manque un rôle ne peut pas être jouée du tout. La courbe entière reste publiable par la
     * mesure — c'est elle qui refuse de la couper —, mais ce que le *plan* cherche est son point
     * zéro.
     *
     * L'étape 10 l'a mesuré plutôt que supposé, et dans les deux sens : sur `Zed Lex 1`,
     * `keeps_for:…:d0` domine faiblement `keeps_for:…:d1` (0,2733 contre 0,1491 sous le critère
     * `d0`, à égalité sous `d1`), et **se tromper de point de la courbe coûte quatre fois plus
     * cher que de ne pas jouer le plan du tout** ([`roadmap.md`](roadmap.md#etape-10-tableau)).
     */
    private function criterionNameFor(ChainCandidate $chain): string
    {
        return ChainDistanceCriterion::NAME . ':' . $chain->key . ':d0';
    }

    /**
     * D'où vient chaque valeur du fichier — la provenance de la task-14, regroupée sous une forme
     * que le snapshot pourra citer au temps 3.
     *
     * Trois choses y vivent : **quand** la dérivation a produit ce contenu, **sur quelle liste**
     * (l'empreinte, pour qu'un deck modifié se voie), et **pour chaque valeur** la mesure qui la
     * fonde. La troisième est l'exigence de traçabilité : un playbook dont une valeur ne cite rien
     * est un verdict, et un test le vérifie sur la structure du fichier plutôt que sur un exemple.
     *
     * `derivedAt` est absent ici et posé à l'écriture : c'est la date du dernier **changement de
     * contenu**, pas celle du dernier passage, sans quoi relancer le dériveur produirait un diff
     * quotidien dans un fichier suivi dont le seul intérêt est de bouger quand l'étude bouge.
     *
     * <a id="version"></a>
     * `contentFingerprint` est absent pour la même raison et **ne dit pas la même chose que
     * `list.fingerprint`** — la distinction est le point de la task-15 et se reperdrait vite.
     * L'empreinte de liste identifie ce qui a été **analysé** ; celle-ci identifie ce qui a été
     * **produit**, c'est-à-dire la dérivation elle-même. Il a fallu les deux parce que le bornage
     * du ⚖️ n°1 a déplacé quatre plans dont les listes — donc les empreintes de liste — n'avaient
     * pas bougé d'un octet : une partie qui ne citerait que la liste ne pourrait pas dire lequel
     * des deux plans elle a suivi.
     *
     * @param array{chain: ChainCandidate, contested: int, tieBroken: bool} $selection
     *
     * @return array<string, mixed>
     */
    private function provenance(Deck $deck, array $selection, string $criterion): array
    {
        $chain = $selection['chain'];

        return [
            // Posée ici pour sa PLACE, remplie par l'écrivain : elle date le contenu et non le
            // passage, donc seul celui qui voit le fichier précédent peut la décider.
            'derivedAt' => null,
            // Posée ici pour sa PLACE elle aussi, et remplie par l'écrivain pour une raison plus
            // dure : une empreinte ne peut pas porter sur un contenu qui la contient. L'écrivain
            // la calcule sur le payload dont CES DEUX champs sont neutralisés — voir `#version`.
            'contentFingerprint' => null,
            'deriver' => 'riftbound:playbook:derive',
            'list' => [
                'slug' => $this->decks->deckSlugFromName((string) $deck->getName()),
                'fingerprint' => $this->fingerprintOf($deck),
            ],
            'values' => [
                'archetype' => [
                    'measure' => 'none',
                    'derivation' => 'Aveu : cette dérivation ne fonde aucun archétype. L\'axe réel '
                        . 'viendra de l\'étude qui sait le fonder (DeckProfile / CardKnowledge).',
                ],
                'entries[0].name' => [
                    'measure' => 'interaction-index:pairing-key',
                    'derivation' => 'La clef que l\'index inversé de l\'étape 12 écrit pour cet '
                        . 'appariement — le nom EST l\'identité de la chaîne, rien n\'est inventé.',
                ],
                // Le critère qui a NOMMÉ la chaîne est lui-même une valeur du playbook, donc il
                // cite sa mesure comme les autres — sans quoi le fichier dirait quelle chaîne il
                // joue sans dire pourquoi celle-là, ce qui est la définition d'un verdict.
                'entries[0].chains[0]' => [
                    'measure' => 'interaction-index:chain-ceiling',
                    'derivation' => $chain->nature === InteractionIndex::REPLAY ? self::REPLAY_DERIVATION : 'Chaîne retenue par le PLAFOND de l\'étape 12 — combien de fois '
                        . 'son événement peut survenir au plus avec les fournisseurs de ce deck — '
                        . 'départagé par la probabilité d\'assemblage du KPI 6 en cas d\'égalité. '
                        . 'Candidates bornées à la nature trigger_enabling, qui est ce que les '
                        . 'étapes 10 et 12 appellent une chaîne (⚖️ n°1, Raulnet 2026-08-15), ET '
                        . 'au lien non démontré inerte : une chaîne dont TOUS les couples sont '
                        . 'nominaux ne se déclenche jamais, donc elle ne peut pas être un plan '
                        . '(⚖️ n°1 amendé, Raulnet 2026-08-16, étape 14.1). Les chaînes '
                        . 'indeterminate restent éligibles — un trou de grammaire ne décide pas '
                        . 'd\'un plan.',
                    'nature' => $chain->nature,
                    'providers' => $chain->providers,
                    'consumers' => $chain->consumers,
                    'ceiling' => $chain->ceiling,
                    // Le niveau de lien de la chaîne RETENUE, recopié de la mesure : le fichier dit
                    // désormais non seulement quelle chaîne il joue, mais à quel niveau elle lie
                    // ses deux bouts — sans quoi un lecteur ne pourrait pas distinguer un plan
                    // pratique d'un plan seulement indéterminé.
                    //
                    // **Le RÉSUMÉ seul, et surtout pas le champ entier.** Depuis la 14.4 la mesure
                    // porte aussi le niveau de chaque extrémité (`byProvider`/`byConsumer`), qui
                    // sert à dessiner les arêtes du graphe et que **aucun critère ne lit**. Les
                    // écrire ici les ferait entrer dans `contentFingerprint`, donc déplacerait la
                    // version des 25 plans suivis dans git — et périmer le `detail.plan.version`
                    // de toutes les parties déjà jouées (task-15) pour une donnée d'affichage qui
                    // n'a rien à voir avec le choix de la chaîne. Une provenance dit pourquoi ce
                    // plan a été retenu ; elle n'est pas un miroir du payload.
                    'link' => $chain->link === null
                        ? null
                        : ['level' => $chain->link['level'], 'pairs' => $chain->link['pairs']],
                    'contestedBy' => $selection['contested'],
                    'tieBrokenByAssembly' => $selection['tieBroken'],
                ],
                'entries[0].criterion' => [
                    'measure' => 'kpi-6:combo-probability',
                    'derivation' => 'ChainDistanceCriterion au point d0 : une chaîne se tient par '
                        . 'ses deux bouts, et l\'étape 10 a mesuré que se tromper de point de la '
                        . 'courbe coûte quatre fois plus cher que de ne pas jouer le plan '
                        . '(roadmap.md#etape-10-tableau).',
                    'criterion' => $criterion,
                    'assemblyAtOpening' => $chain->assemblyAtOpening(),
                    'bottleneckCopies' => $chain->bottleneckCopies(),
                ],
                'entries[0].combos' => [
                    'measure' => 'none',
                    'derivation' => 'La v1 dérive une chaîne, jamais une combo : le critère de '
                        . 'combo a son propre KPI et son propre plan.',
                ],
                'entries[0].onThePlay' => [
                    'measure' => 'roadmap:etape-10-trouve',
                    'derivation' => 'Le critère de chaîne est aveugle au côté : il ignore les '
                        . 'ressources, donc il rend le même nombre en premier et en second. Une '
                        . 'entrée par côté publierait deux fois le même plan.',
                ],
                // La v2 : `plays` et les sept données du deck, chacun son aveu (⚖️ E2-7).
                ...DeckValueAvowals::provenance(),
            ],
        ];
    }

    /**
     * L'empreinte de la liste — ce qui a été analysé, pas ce qui a été mesuré.
     *
     * Toutes les sections y entrent, chacune avec ses quantités, triées pour que l'empreinte ne
     * dépende pas de l'ordre de lecture de Doctrine. Un deck dont une seule copie bouge change
     * d'empreinte, donc un playbook dérivé d'une liste qui n'existe plus est reconnaissable sans
     * relancer quoi que ce soit.
     */
    private function fingerprintOf(Deck $deck): string
    {
        $lines = [];
        foreach ($deck->getDeckCards() as $deckCard) {
            $originId = $deckCard->getCard()?->getOriginId();
            if ($originId !== null) {
                $lines[] = $deckCard->getSection() . ':' . $originId . ':' . $deckCard->getQuantity();
            }
        }

        sort($lines);

        return 'sha256:' . hash('sha256', implode("\n", $lines));
    }
}
