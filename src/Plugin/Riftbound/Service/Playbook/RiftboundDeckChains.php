<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Playbook;

use App\Core\Contract\DeckChainsInterface;
use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybook;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybookLoader;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlaybookEntry;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckAnalyse;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckPowerBudget;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Les chaînes d'un deck Riftbound, **servies avec les cartes qui les tiennent** — ce que la
 * table `--candidates` de `riftbound:playbook:derive` imprime, plus les noms.
 *
 * <a id="ne-recalcule-rien"></a>
 * **Cette classe ne mesure rien.** Toutes les colonnes viennent de {@see ChainCandidate}, qui les
 * tient de l'inventaire de l'étape 12 et du KPI 6 ; la chaîne retenue vient du `.playbook.json`
 * que le dériveur écrit. Recalculer ici l'assemblage ou re-sélectionner la chaîne produirait une
 * **seconde dérivation d'un même fait**, et l'étape 12 a payé deux fois pour apprendre que deux
 * dérivations divergent en silence. Ce fichier n'a donc ni seuil, ni formule, ni tri.
 *
 * <a id="noms-cote-serveur"></a>
 * **Les noms sont résolus ici et jamais dans le navigateur.** Un appariement ne connaît que des
 * identifiants de corpus (`ogn-173-298`) : la seule chose qui les traduise est la liste elle-même,
 * qui est en base. Les résoudre côté client demanderait au front une requête par carte et une
 * table de correspondance qu'il n'a aucune raison de porter.
 *
 * <a id="chemins-cote-serveur"></a>
 * **Les CHEMINS de la fiche sont résolus ici, et c'est le prolongement exact des noms.** Une
 * vignette est cliquable et ouvre l'aperçu de la carte ; or les deux routes de la fiche
 * (`app_card_show`, `app_card_preview`) sont clefées sur la **clef primaire**, quand un
 * appariement ne connaît qu'un identifiant de corpus. Seule cette couche tient les deux bouts —
 * elle a déjà l'entité pour le nom et l'illustration. Les fabriquer dans le navigateur
 * demanderait d'y recopier une route, c'est-à-dire de faire du routage Symfony une constante de
 * JavaScript que rien ne mettrait à jour le jour où elle bouge.
 *
 * **Aucun point d'entrée n'a été inventé pour ça** : `app_card_preview` existe depuis la modale
 * de la fiche de deck, et le fragment qu'elle rend est le panneau de la fiche complète. L'écran
 * des chaînes ne présente donc pas une troisième version d'une carte, il ouvre la seule qui
 * existe.
 *
 * <a id="quantite"></a>
 * **`quantity` est la ligne de la liste, jamais une mesure.** Les colonnes `providerCopies` et
 * `consumerCopies` comptent les exemplaires **au main deck** d'une extrémité entière, telles que
 * `RiftboundChainCandidates` les lit par la fonction même qui a servi à la probabilité ; la
 * quantité par carte est ce que la liste écrit. Les deux répondent à deux questions et ne
 * s'additionnent pas — les mélanger fabriquerait un troisième nombre que rien n'a mesuré.
 *
 * <a id="compte"></a>
 * **Et `counted` est ce qui rend cette phrase LISIBLE plutôt que seulement vraie (Raulnet,
 * 2026-08-15).** Les deux populations diffèrent réellement — sur `Zed Lex 1`, la chaîne
 * `event:card_played` écoute cinq cartes totalisant sept exemplaires pendant que `consumerCopies`
 * en compte **deux**, parce que les cinq autres sont au sideboard et en Champion Zone. Servir la
 * liste et le compteur côte à côte sans dire lequel porte sur quoi ne laissait qu'une lecture
 * possible, et elle était fausse : « le compteur ne colle pas à sa liste ».
 *
 * Le champ est donc l'aveu par carte, [servi par la mesure elle-même](ChainCandidate.php) : une
 * extrémité `counted: false` est une carte que la chaîne apparie **pour de bon** et qu'aucune main
 * ne peut tirer. Le taire reviendrait à demander au lecteur de deviner une exclusion.
 *
 * <a id="auto-appariements"></a>
 * **`selfPaired` sert enfin ce que la mesure savait déjà : la carte qui est aux DEUX bouts**
 * (second défaut trouvé par Raulnet, 2026-08-15, sur `event:card_played` de `Zed Lex 1`).
 * L'inventaire range à part la carte qui alimente sa propre demande et la retire de la liste des
 * consommateurs qu'il publie ; l'écran montrait donc un fournisseur *pur* là où la mesure sait
 * « fournit et consomme ». Le champ est la liste que `derive()` a rendue, décrite **exactement
 * comme les deux autres** — mêmes clefs, même méthode — pour qu'une carte ne se raconte pas
 * autrement selon la colonne où elle tombe.
 *
 * Trois choses qu'il ne fait pas, et qui sont le contrat de ce champ :
 *
 * - **il ne fusionne pas les deux listes existantes.** `providers` et `consumers` restent mot pour
 *   mot ce que la mesure publie ; la colonne « Écoute » de l'écran est une **composition
 *   d'affichage**, et un lecteur du payload voit encore ce que l'inventaire a rangé où ;
 * - **il ne déplace aucun chiffre.** Les deux colonnes de copies, l'assemblage, le goulot et le
 *   plafond sont inchangés — c'était déjà juste, c'est la lecture qui manquait ;
 * - **il n'invente pas de ligne.** Une clef que l'inventaire n'apparie qu'avec elle-même n'a aucun
 *   candidat (une seule dans le corpus : `Renekton Nexus` / `event:move_completed`), donc aucune
 *   colonne mesurée, donc rien à afficher qui ne serait pas fabriqué.
 *
 * <a id="budget-de-power"></a>
 * **`powerBudget` voyage ici, et ce n'est pas un fourre-tout** (demande de Raulnet, 2026-08-16).
 * C'est l'**agrégat qui remplace des arêtes que le graphe a refusées** : 485 cartes du corpus
 * impriment un Power, donc relier chaque demandeur à son fournisseur ferait du nœud fournisseur
 * une étoile illisible ({@see RiftboundDeckPowerBudget} #pourquoi-pas-une-arete). C'est la même
 * donnée que les chaînes — l'index publie déjà `resource:power` comme clef `cost_enabling`, mais
 * sans domaine et sans montant — dans une troisième forme, exactement ce que §9.4 autorise.
 *
 * Deux raisons de plus le mettent sur cette route plutôt qu'avec l'analyse stockée :
 *
 * - **il se dérive de la liste et des artefacts, jamais de l'analyse** : un deck jamais analysé a
 *   déjà son budget, ce qui est la frontière que `deck/analyse.html.twig` trace entre ses onglets ;
 * - **ce ne sont pas des KPI**, donc ils n'ont rien à faire dans un payload que
 *   `resources/deck-baseline/` distribue : une ligne de base est faite pour des réponses de KPI,
 *   et y verser des totaux bruts leur donnerait un rang qui ne veut rien dire.
 *
 * Comme partout ailleurs ici, **cette classe ne le mesure pas** : elle appelle le service qui
 * mesure, exactement comme elle appelle `RiftboundChainCandidates` pour toutes ses colonnes.
 */
final readonly class RiftboundDeckChains implements DeckChainsInterface
{
    public function __construct(
        private RiftboundChainCandidates $candidates,
        private DeckPlaybookLoader $playbooks,
        private RiftboundDeckListParser $decks,
        private UrlGeneratorInterface $urls,
        private RiftboundDeckPowerBudget $powerBudget,
    ) {
    }

    public function supports(Game $game): bool
    {
        return $game->getSlug() === RiftboundDeckAnalyse::GAME_SLUG;
    }

    /**
     * @return array{
     *     plan: array<string, mixed>|null,
     *     planless: string|null,
     *     candidates: list<array<string, mixed>>,
     *     counts: array{total: int, plannable: int, setAside: int},
     *     powerBudget: array<string, mixed>,
     * }
     */
    public function chains(Deck $deck): array
    {
        $names = $this->listing($deck);
        $candidates = $this->candidates->of($deck);

        $rows = [];
        $plannable = 0;
        foreach ($candidates as $candidate) {
            $rows[] = $this->describe($candidate, $names);
            $plannable += $candidate->isPlannable() ? 1 : 0;
        }

        [$plan, $planless] = $this->plan($deck, $rows);

        return [
            'plan' => $plan,
            'planless' => $planless,
            'candidates' => $rows,
            'counts' => [
                'total' => \count($rows),
                'plannable' => $plannable,
                'setAside' => \count($rows) - $plannable,
            ],
            // Mesuré ailleurs, comme toutes les colonnes de cette classe (#ne-recalcule-rien).
            'powerBudget' => $this->powerBudget->of($deck),
        ];
    }

    /**
     * La chaîne que le plan **retient**, et l'aveu quand il n'y en a pas.
     *
     * <a id="sans-cote"></a>
     * **Cet écran n'a pas de côté, donc il ne s'en invente pas un.** `entryFor()` demande
     * `onThePlay` parce qu'une décision de mulligan se prend dans une partie, où le côté est un
     * fait (487.7) ; une fiche de deck n'en est pas une. Passer `true` « pour appeler la méthode »
     * afficherait l'entrée d'un côté sur un écran qui n'en nomme aucun — plausible et faux dès
     * qu'un playbook écrit deux entrées. La sélection se fait donc sur l'entrée **sans axe**,
     * celle que le dériveur écrit (`onThePlay: null` : le critère de chaîne est aveugle au côté).
     * Un playbook qui n'en porterait aucune est un plan que cette page ne peut pas nommer sans
     * choisir à sa place, et elle le dit (`side_specific`) au lieu d'en montrer la moitié.
     *
     * <a id="ecart"></a>
     * Et `carried: false` est le second aveu, celui d'un écart qu'il ne faut pas taire : un
     * playbook nomme une chaîne que la liste ne porte plus. Le fichier est suivi dans git et la
     * liste bouge ; `DeckPlaybookLoader` ne s'en apercevrait pas, et un plan périmé se lit
     * exactement comme un plan courant. Le dériveur retire un playbook qu'il ne dérive plus —
     * encore faut-il l'avoir relancé, et cet écran le voit avant lui.
     *
     * @param list<array<string, mixed>> $rows
     *
     * @return array{0: array<string, mixed>|null, 1: string|null}
     */
    private function plan(Deck $deck, array $rows): array
    {
        $name = $deck->getName();
        if ($name === null) {
            return [null, 'no_playbook'];
        }

        // Rien ne stocke le slug d'un deck : il se redérive de son nom, comme
        // `RiftboundSeatPolicyResolver` le fait pour la partie qui suivra ce plan.
        $playbook = $this->playbooks->load($this->decks->deckSlugFromName($name));
        if ($playbook === null) {
            return [null, 'no_playbook'];
        }

        $entry = $this->sideBlindEntry($playbook);
        if ($entry === null) {
            return [null, $playbook->entries === [] ? 'no_playbook' : 'side_specific'];
        }

        if ($entry->chains === []) {
            return [null, 'no_playbook'];
        }

        $key = $entry->chains[0];
        $carried = null;
        foreach ($rows as $row) {
            if ($row['key'] === $key) {
                $carried = $row;
                break;
            }
        }

        return [[
            'key' => $key,
            'criterion' => $entry->criterion,
            'carried' => $carried !== null,
            'providers' => $carried['providers'] ?? [],
            'consumers' => $carried['consumers'] ?? [],
            // Le bloc du plan recopie la ligne retenue : la marque « fournit et consomme » y arrive
            // donc sans un second chemin, et ne peut pas dire autre chose que la table.
            'selfPaired' => $carried['selfPaired'] ?? [],
            // Et le niveau de lien avec elle, pour la même raison — c'est ici qu'il compte le plus :
            // un plan qui suit une chaîne que la mesure démontre inerte est un écart à instruire,
            // pas un détail de ligne. `Kai'Sa` est dans ce cas au 2026-08-16.
            'link' => $carried['link'] ?? null,
        ], null];
    }

    /**
     * L'entrée qui ne suppose **aucune** situation — aucun côté ; un adversaire, une entrée n'en
     * suppose plus depuis la task E2/1.12 (`PlaybookEntry` `#hypothese`).
     *
     * C'est celle que le dériveur écrit, et la seule qu'une fiche de deck puisse afficher sans
     * choisir à la place du lecteur : les autres décrivent une partie, cet écran n'en est pas une.
     */
    private function sideBlindEntry(DeckPlaybook $playbook): ?PlaybookEntry
    {
        foreach ($playbook->entries as $entry) {
            if ($entry->onThePlay === null) {
                return $entry;
            }
        }

        return null;
    }

    /**
     * Une candidate, colonne par colonne — **les mêmes que la table de la commande**, sous les
     * mêmes noms, pour qu'un écran et une sortie console ne puissent pas se contredire.
     *
     * `assemblyAnswersTheMulligan` est l'astérisque de la commande, servi comme un booléen plutôt
     * que comme un caractère : c'est l'aveu qu'une extrémité garantie rend le chiffre juste pour
     * la question du KPI et muet pour celle du mulligan.
     *
     * @param array<string, array{
     *     name: string|null,
     *     quantity: int,
     *     image: string|null,
     *     page: string|null,
     *     preview: string|null,
     * }> $names
     *
     * @return array<string, mixed>
     */
    private function describe(ChainCandidate $candidate, array $names): array
    {
        return [
            'key' => $candidate->key,
            'nature' => $candidate->nature,
            'assemblyAtOpening' => $candidate->assemblyAtOpening(),
            'assemblyAnswersTheMulligan' => $candidate->assemblyAnswersTheMulligan(),
            'providerCopies' => $candidate->providerCopies,
            'consumerCopies' => $candidate->consumerCopies,
            'bottleneckCopies' => $candidate->bottleneckCopies(),
            'ceiling' => $candidate->ceiling,
            // Le niveau de lien de 14.1, recopié tel quel : l'écran distingue une chaîne dont les
            // cartes se déclenchent d'une qui ne partage qu'un mot, et il ne le recalcule pas —
            // c'est la mesure qui sait confronter deux artefacts, pas le navigateur. Il porte
            // depuis 14.4 le niveau de CHAQUE extrémité à côté du résumé de ligne : c'est la même
            // confrontation à la maille d'une arête du graphe, pas une mesure de plus
            // (`RiftboundDeckInteractions` #par-extremite). Recopié entier plutôt qu'éclaté par
            // carte — le panneau Chaînes lit le résumé, le graphe lit les cartes, et un seul champ
            // les tient d'accord.
            'link' => $candidate->link,
            'unplannableReason' => $candidate->unplannableReason(),
            'providers' => $this->cards($candidate->providers, $names, $candidate),
            'consumers' => $this->cards($candidate->consumers, $names, $candidate),
            // Une TROISIÈME liste, et pas une fusion dans les deux autres : `providers` et
            // `consumers` restent mot pour mot ce que la mesure publie, de sorte qu'un lecteur du
            // payload voie encore ce que l'inventaire a rangé où. L'écran, lui, place ces cartes
            // dans SES deux colonnes — c'est une composition d'affichage, pas une mesure.
            'selfPaired' => $this->cards($candidate->selfPaired, $names, $candidate),
        ];
    }

    /**
     * <a id="illustration"></a>
     * **L'illustration voyage avec le nom, et pour la même raison.** `cards.img_url` est en base
     * comme le nom : un appariement ne connaît qu'un identifiant de corpus, et le navigateur n'a
     * pas plus de moyen de fabriquer une URL d'image que de traduire `ogn-173-298`. La servir ici
     * est le prolongement exact de [la résolution des noms](#noms-cote-serveur) — pas un champ de
     * confort, la seule couche qui puisse la donner.
     *
     * `null` quand la carte n'a pas d'illustration, ce qui est un état réel du corpus et non un
     * défaut : l'écran rend alors le nom, jamais une image cassée.
     *
     * <a id="deux-chemins"></a>
     * **`page` et `preview` vont toujours ensemble, et tombent ensemble.** Les deux se déduisent
     * de la même entité que le nom : une carte que la liste ne porte pas n'en a aucune, et la
     * vignette reste alors un cadre inerte plutôt qu'un lien qui ne mène nulle part. C'est le
     * même aveu que `name: null` — un défaut d'index, montré comme tel.
     *
     * @param list<string>                                             $ids
     * @param array<string, array{
     *     name: string|null,
     *     quantity: int,
     *     image: string|null,
     *     page: string|null,
     *     preview: string|null,
     * }> $names
     *
     * @return list<array{
     *     id: string,
     *     name: string|null,
     *     quantity: int,
     *     counted: bool,
     *     image: string|null,
     *     page: string|null,
     *     preview: string|null,
     * }>
     */
    private function cards(array $ids, array $names, ChainCandidate $candidate): array
    {
        $cards = [];
        foreach ($ids as $id) {
            $cards[] = [
                'id' => $id,
                // `null` plutôt que l'identifiant recopié : une carte appariée que la liste ne
                // porte pas serait un défaut de l'index, et le déguiser en nom l'effacerait.
                'name' => $names[$id]['name'] ?? null,
                'quantity' => $names[$id]['quantity'] ?? 0,
                // Le champ qui empêche de lire `quantity` comme la moitié d'une addition avec les
                // colonnes de copies : `false` dit que cette carte est une extrémité réelle dont
                // AUCUN exemplaire n'entre dans le compte.
                'counted' => $candidate->counts($id),
                'image' => $names[$id]['image'] ?? null,
                'page' => $names[$id]['page'] ?? null,
                'preview' => $names[$id]['preview'] ?? null,
            ];
        }

        return $cards;
    }

    /**
     * La liste du deck, indexée par identifiant **corpus** — le seul pont entre un appariement et
     * une carte nommée.
     *
     * Les quantités s'additionnent par carte : une même carte peut apparaître dans deux sections
     * (main deck et side, `DeckCard::$section`), et la chaîne parle de la carte.
     *
     * C'est aussi le seul endroit qui tienne à la fois l'identifiant de **corpus** et la **clef
     * primaire** — d'où [les deux chemins](#chemins-cote-serveur), produits par le routeur et
     * jamais par une concaténation.
     *
     * @return array<string, array{
     *     name: string|null,
     *     quantity: int,
     *     image: string|null,
     *     page: string|null,
     *     preview: string|null,
     * }>
     */
    private function listing(Deck $deck): array
    {
        $names = [];
        foreach ($deck->getDeckCards() as $line) {
            $card = $line->getCard();
            $originId = $card?->getOriginId();
            if ($card === null || $originId === null) {
                continue;
            }

            $id = $card->getId();

            $names[$originId] = [
                'name' => $card->getName(),
                'quantity' => ($names[$originId]['quantity'] ?? 0) + $line->getQuantity(),
                'image' => $card->getImgUrl(),
                'page' => $id === null ? null : $this->urls->generate('app_card_show', ['id' => $id]),
                'preview' => $id === null ? null : $this->urls->generate('app_card_preview', ['id' => $id]),
            ];
        }

        return $names;
    }
}
