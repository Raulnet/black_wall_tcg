<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Playbook;

use App\Plugin\Riftbound\Ast\Index\ChainLink;
use App\Plugin\Riftbound\Ast\Index\InteractionIndex;
use App\Plugin\Riftbound\Ast\Index\ReplayRoute;

/**
 * Une chaîne qu'un deck porte, **avec ce qui permettrait de la comparer aux autres** — et rien
 * qui les compare.
 *
 * <a id="candidat"></a>
 * **Un candidat n'est pas un choix, et cette classe n'en fait aucun.** Elle transporte les
 * colonnes mesurées d'une chaîne : la probabilité d'assemblage que le [KPI 6](kpi-combo.md#kpi-6)
 * rend sur ses deux rôles, le nombre d'exemplaires de chaque extrémité, et le plafond que
 * l'[étape 12](roadmap.md#etape-12) écrit. Aucune méthode ne les additionne, ne les pondère ni ne
 * les classe : un score de synergie est le troisième interdit du dossier, et il naîtrait ici s'il
 * devait naître quelque part.
 *
 * Le critère qui **nommera** la chaîne d'un playbook se tranche sur la comparaison chiffrée de ces
 * colonnes sur tout le corpus, pas sur une intuition — c'est le protocole de la task-14, et ces
 * colonnes en sont l'entrée. Tant qu'il n'est pas nommé, `RiftboundPlaybookDeriver` refuse
 * bruyamment plutôt que d'en préférer une.
 *
 * **La probabilité est indexée par tour parce que le KPI l'est**, et la lire au tour 1 est une
 * décision d'appelant : la main d'ouverture est la seule population que le mulligan interroge.
 *
 * <a id="auto"></a>
 * **`selfPaired` — les cartes que la mesure connaît aux DEUX bouts, et que rien ne montrait**
 * (défaut trouvé par Raulnet, 2026-08-15). `RiftboundDeckInteractions::derive()` intersecte les
 * deux listes d'une clef et range le résultat dans `selfPairings`, **à part** — une carte qui
 * alimente sa propre demande n'est pas un appariement ENTRE deux cartes, et la compter avec les
 * autres gonflerait le plafond du deck sans qu'une interaction de plus soit possible. Il la
 * **retire du même coup de la liste des consommateurs** publiée, si bien qu'un écran qui lit
 * `providers` et `consumers` montre un fournisseur *pur* là où la mesure sait « fournit et
 * consomme ».
 *
 * Sur `Zed Lex 1`, `event:card_played` est exactement ce cas — et c'est la clef sur laquelle la
 * lecture s'est trompée : `sfd-140-221` est le seul fournisseur **et** l'un des consommateurs.
 * Mesuré sur le corpus au 2026-08-15 : **19 decks sur 34** portent au moins un auto-appariement,
 * **35 clefs** et **54 cartes**, dont **5 seulement** figuraient déjà des deux côtés (la branche
 * où l'inventaire publie ses consommateurs entiers). Les 49 autres ne se voyaient nulle part.
 *
 * Deux propriétés de ce champ, et ce sont elles qui le rendent sûr :
 *
 * - **rien n'est recalculé** — la liste est ce que `derive()` a rendu, indexée par clef. La
 *   redériver en réintersectant `providers` et `consumers` donnerait un second lecteur du même
 *   fait, et sur la branche ci-dessus il ne rendrait même pas la même chose que l'inventaire ;
 * - **aucun compteur ne la lit** — `providerCopies`, `consumerCopies`, l'assemblage, le goulot et
 *   le plafond restent exactement ce que la mesure publie, et `unplannableReason()` ne la consulte
 *   pas davantage. C'est un fait d'affichage rendu visible, jamais un chiffre de plus.
 *
 * <a id="lien"></a>
 * **`link` — à quel niveau la chaîne lie réellement ses deux bouts (14.1).** Partager une clef
 * d'événement ne veut pas dire se déclencher l'un l'autre : `ChainLink` confronte ce que le
 * fournisseur produit aux restrictions de l'écouteur, et une chaîne entièrement `nominal` est une
 * chaîne dont la mesure **démontre** qu'aucune de ses cartes n'en déclenche une autre. Le champ est
 * recopié de l'inventaire comme `selfPaired`, jamais recalculé.
 *
 * Il **ne classe rien**, et il n'écarte qu'un seul niveau : depuis l'amendement du ⚖️ n°1
 * (Raulnet, 2026-08-16), une chaîne dont TOUS les couples sont `nominal` est écartée de la
 * sélection de plan sous le motif `practically_inert` ({@see unplannableReason()}), et depuis la
 * task-110 une chaîne dont toutes les cartes **comptées** d'une extrémité sont `nominal` l'est
 * sous `inert_in_hand` ({@see linkIsInertOnDrawnCards()}). Elle reste une
 * candidate **affichée** avec toutes ses colonnes — du vocabulaire partagé est un signal de
 * construction —, elle cesse seulement de pouvoir fonder un mulligan. `indeterminate` et
 * `practical` restent éligibles, et la différence est doctrinale : `nominal` est une
 * **démonstration**, `indeterminate` un trou de grammaire, et un trou de grammaire ne décide pas
 * d'un plan.
 *
 * **Une clef d'auto-appariement peut n'avoir aucun candidat**, et elle est alors absente d'ici :
 * quand les deux extrémités d'une clef sont exactement la même carte, `derive()` ne publie aucun
 * appariement du tout, donc aucune colonne n'a été mesurée pour elle. Une seule du corpus est dans
 * ce cas (`Renekton Nexus` / `event:move_completed`), et lui fabriquer une ligne demanderait
 * d'inventer les chiffres qu'elle n'a pas.
 *
 * **Elle porte ONZE méthodes publiques là où `.agent/conventions.md` en borne dix, et c'est un
 * dépassement assumé plutôt qu'un découpage artificiel** (task-110) : ce ne sont pas des
 * responsabilités mais des **lectures** d'un porteur `readonly` — une colonne mesurée, ou un
 * prédicat qui en dérive un verdict. Les scinder mettrait les cinq motifs de
 * {@see unplannableReason()} dans deux classes, c'est-à-dire deux endroits où lire l'ordre qui les
 * départage.
 */
final readonly class ChainCandidate
{
    /**
     * @param string             $key             la clef que l'index inversé de l'étape 12 écrit
     *                                            (`event:move_completed`) — l'identité de la chaîne
     * @param string|null        $nature          l'une des cinq natures de §5.2, `null` si l'index
     *                                            en publie une qu'aucune colonne ne réclame
     * @param list<string>       $providers       les cartes qui fournissent, telles que
     *                                            l'appariement les publie
     * @param list<string>       $consumers       les cartes qui consomment, idem
     * @param int|null           $ceiling         combien de fois l'événement peut survenir **au
     *                                            plus** ; `null` hors des clefs d'événement, où un
     *                                            plafond de déclenchements n'a pas de sens
     * @param array<int, float>  $assemblyByTurn  KPI 6 posé sur les deux rôles : la probabilité de
     *                                            tenir au moins une carte de **chaque** extrémité
     *                                            au tour donné
     * @param int                $providerCopies  exemplaires au main deck de l'extrémité fournisseur
     * @param int                $consumerCopies  exemplaires au main deck de l'extrémité consommateur
     * @param bool               $guaranteedRole  une extrémité au moins contient une carte qu'on ne
     *                                            tire jamais — Chosen Champion ou Champion Legend.
     *                                            Le KPI la tient pour toujours disponible, [ce qui
     *                                            n'est pas la question du mulligan](#garanti)
     * @param list<string>       $countedProviders les cartes que `providerCopies` a réellement
     *                                            comptées, [telles que la mesure les a
     *                                            retenues](#population)
     * @param list<string>       $countedConsumers idem pour `consumerCopies`
     * @param list<string>       $selfPaired      les cartes que l'inventaire a rangées AUX DEUX
     *                                            bouts de cette clef, [telles quelles](#auto)
     * @param array{level: string, pairs: array<string, int>, byProvider: array<string, string>,
     *               byConsumer: array<string, string>}|null $link [à quel NIVEAU cette
     *                                            chaîne lie ses deux bouts](#lien), `null` hors des
     *                                            clefs d'événement. Les deux cartes par extrémité
     *                                            sont la même confrontation à une maille plus fine
     *                                            (14.4) — voir `RiftboundDeckInteractions`
     *                                            `#par-extremite`. Un seul motif les lit, et il
     *                                            est né de là ({@see linkIsInertOnDrawnCards()},
     *                                            task-110) : aucun **compteur** n'en dépend
     */
    public function __construct(
        public string $key,
        public ?string $nature,
        public array $providers,
        public array $consumers,
        public ?int $ceiling,
        public array $assemblyByTurn,
        public int $providerCopies,
        public int $consumerCopies,
        public bool $guaranteedRole = false,
        public array $countedProviders = [],
        public array $countedConsumers = [],
        public array $selfPaired = [],
        public ?array $link = null,
    ) {
    }

    /**
     * <a id="population"></a>
     * Cette carte est-elle dans la population que les deux colonnes de copies **comptent** ?
     *
     * **Les deux extrémités d'une chaîne et les deux compteurs ne parlent pas de la même
     * population, et c'est la lecture qui s'est révélée fausse (Raulnet, 2026-08-15).** Un
     * appariement relie des cartes ; les copies comptent des **exemplaires au main deck**, la seule
     * population qu'une pioche interroge — `limits.md#decisions` l'écrit depuis le premier jour :
     * « les cartes hors main deck (legend, chosen champion, battlefields) sont exclues ». Un
     * sideboard, un Chosen Champion ou un battlefield est donc une extrémité **réelle** de la
     * chaîne dont aucun exemplaire n'entre dans le compte, et sur `Zed Lex 1` la chaîne
     * `event:card_played` en porte cinq sur sept.
     *
     * Le chiffre était juste et la liste aussi ; ce qui manquait était de dire qu'elles répondent à
     * deux questions. Sans cette marque, un écran affiche « 2 » à côté de cinq cartes totalisant
     * sept exemplaires, et le seul rapprochement possible est « le compteur est faux ».
     *
     * **La réponse vient de la mesure elle-même et n'est jamais recalculée** : les deux listes sont
     * ce que `RiftboundAnalysisWindow::group()` a retenu dans l'appel **même** qui a produit les
     * copies. Relire les sections du deck à côté serait une seconde dérivation d'un même fait, et
     * ce dossier a payé deux fois pour apprendre qu'elles divergent en silence.
     */
    public function counts(string $cardId): bool
    {
        return in_array($cardId, $this->countedProviders, true)
            || in_array($cardId, $this->countedConsumers, true);
    }

    /**
     * La probabilité d'assemblage **en main d'ouverture** — les quatre cartes que la 117 juge, et
     * la population sur laquelle l'étape 10 a publié ses formes closes.
     *
     * `null` quand le KPI n'a rien publié, ce qui arrive quand une extrémité ne contient aucune
     * carte **tirable** — une chaîne dont un bout est une rune ou un battlefield, que le main deck
     * ne porte pas. Rendre 0,0 ferait lire « jamais assemblée » là où la réponse est « cette
     * population ne répond pas à la question », et c'est la distinction qu'un `—` doit garder.
     */
    public function assemblyAtOpening(): ?float
    {
        return $this->assemblyByTurn[RiftboundChainCandidates::OPENING_HAND_TURN] ?? null;
    }

    /**
     * L'extrémité la plus rare, **en exemplaires** — le goulot d'étranglement de la chaîne.
     *
     * Le minimum et non la somme : une chaîne se tient par ses deux bouts, donc douze exemplaires
     * d'un côté et un de l'autre est une chaîne à un exemplaire. Additionner ferait paraître un
     * deck à quatre copies d'une extrémité plus proche de son plan qu'un deck qui joue les deux,
     * ce que l'étape 10 refuse déjà [en comptant des rôles et non des cartes](
     * roadmap.md#etape-10-criteres).
     */
    public function bottleneckCopies(): int
    {
        return min($this->providerCopies, $this->consumerCopies);
    }

    /**
     * <a id="garanti"></a>
     * Cette chaîne peut-elle servir de **plan de mulligan** — c'est-à-dire une main peut-elle
     * s'en approcher en piochant ?
     *
     * **C'est la découverte de la task-14, et elle sépare deux questions qu'un seul nombre
     * confondait.** Le KPI 6 demande « ce deck peut-il assembler la chaîne ? » et compte comme
     * toujours disponible ce qui n'est jamais tiré — le Chosen Champion en Champion Zone
     * (108.3.d), le Champion Legend en Legend Zone. `ChainDistanceCriterion`, lui, ne regarde que
     * la **main** : une extrémité qui n'entre jamais en main lui manque à chaque fois.
     *
     * Sur `Zed Lex 1`, la chaîne `zone:self:hand` a le Legend d'un bout et le Chosen Champion de
     * l'autre : le KPI publie **1,0000** — « toujours assemblée », ce qui est vrai de sa question —
     * pendant que le critère resterait à distance 2 pour l'éternité. Une politique de plan bâtie
     * dessus mulliganerait **toutes** les mains jusqu'à la limite, en courant après des cartes
     * qu'aucune pioche ne peut donner.
     *
     * Une extrémité est donc atteignable quand elle a au moins un exemplaire **tirable**, et une
     * chaîne n'est un plan de mulligan que si ses deux bouts le sont. Ce n'est pas un seuil : zéro
     * exemplaire est l'impossibilité elle-même, pas un choix de coupure.
     */
    public function isReachableByDrawing(): bool
    {
        return $this->providerCopies > 0 && $this->consumerCopies > 0;
    }

    /**
     * Le KPI a-t-il su chiffrer l'assemblage de cette chaîne ?
     *
     * <a id="degenere"></a>
     * **Son silence est une information, et il nomme le second cas dégénéré.** Le KPI rend ses
     * groupes disjoints avant de les combiner ; quand une extrémité est **entièrement contenue**
     * dans l'autre, la seconde devient vide et la combo tombe. Ce n'est pas un défaut du KPI mais
     * son diagnostic : les deux bouts sont la même carte, donc il n'y a rien à réunir.
     *
     * `ChainDistanceCriterion` ne s'en apercevrait pas — il vérifie que deux rôles sont non vides,
     * jamais qu'ils sont distincts —, et mesurerait « cette carte est-elle en main », ce que son
     * propre docblock renvoie au KPI 3 : *« a chain needs two ends, otherwise it is a card »*. Sur
     * `Ambessa Fox And Wolf`, `event:move_completed` est exactement ce cas : `unl-112-219` fournit
     * l'événement **et** le consomme.
     *
     * Le test passe donc par la mesure plutôt que par un second calcul de recouvrement : pas de
     * mesure, pas de valeur de plan.
     */
    public function hasMeasuredAssembly(): bool
    {
        return $this->assemblyAtOpening() !== null;
    }

    /**
     * <a id="nature"></a>
     * Cet appariement est-il une **chaîne** au sens des étapes 10 et 12 ?
     *
     * **Tranché par Raulnet le 2026-08-15, sur la comparaison chiffrée du corpus.** Une chaîne est
     * un appariement `trigger_enabling` — une carte produit un événement, une autre s'y déclenche,
     * ce qui est la forme que l'[étape 12](roadmap.md#etape-12-mecanisme) décrit et que
     * l'[étape 10](roadmap.md#etape-10-criteres) a mesurée. Les clefs `zone:` et `resource:` sont
     * `cost_enabling` : deux cartes qui touchent la même zone ou la même ressource, ce qui est un
     * fait réel mais pas un plan.
     *
     * **Ce que le bornage a corrigé, et c'est ce qui l'a fait choisir** : `zone:self:hand` gagnait
     * la colonne « assemblage » sur plusieurs decks parce que ses deux bouts sont nombreux, donc le
     * critère le plus large l'emportait sur le plus caractéristique. Sur `Zed Lex 1` il désignait
     * `zone:self:hand` là où l'étape 10 a étudié `event:move_completed`.
     *
     * Conséquence assumée : **9 decks du corpus n'ont plus aucune chaîne** et n'obtiennent donc pas
     * de playbook — un aveu nommé, pas un plan par défaut.
     *
     * <a id="rejeu"></a>
     * **Et depuis la task-233, une SECONDE nature est une chaîne : le rejeu** (⚖️ n°1 A, Raulnet 2026-10-15,
     * `ReplayRoute#trajectoire`). Une carte qu'une autre déplace et qui redevient jouable refait son effet — deux
     * cartes à tenir ensemble, exactement la question qu'un plan pose. Le nom de la méthode est resté, pour ne pas
     * déplacer le motif `not_a_trigger_chain` que l'écran et l'API servent : il dit désormais « *ni un
     * déclenchement, ni un rejeu* ».
     */
    public function isATriggerChain(): bool
    {
        return \in_array($this->nature, [InteractionIndex::TRIGGER_ENABLING, InteractionIndex::REPLAY], true);
    }

    /**
     * <a id="inerte"></a>
     * Le lien de cette chaîne est-il **démontré inerte** — c'est-à-dire aucun de ses couples
     * (fournisseur, écouteur) ne peut se déclencher ?
     *
     * **C'est le fait mesuré que 14.1 a rendu lisible**, et le nom le dit : la chaîne existe
     * nominalement (ses deux bouts prononcent le même événement) et ne fonctionne pratiquement
     * jamais. `Kai Sa Daughter Of The Void By Prohell` / `event:permanent_killed` en est le cas du
     * corpus — ses deux fournisseurs tuent du **gear**, ses deux écouteurs sont des **unités** dont
     * le Deathknell part quand *elles* meurent, et tuer du gear ne fait jamais mourir une unité.
     *
     * **Seul `nominal` compte, et c'est toute la doctrine de cette couche** ({@see ChainLink}
     * `#trois-issues`) : `nominal` est une **démonstration** — une restriction écrite des deux
     * côtés prouve que le déclenchement n'a pas lieu — là où `indeterminate` dit qu'une restriction
     * existe sans que la grammaire l'ait enregistrée. Écarter sur `indeterminate` ferait dépendre
     * un plan de ce que le corpus n'a pas encore su lire, ce que ce dossier refuse ailleurs ;
     * `practical` et `indeterminate` restent donc éligibles tous les deux.
     *
     * **Une ligne `nominal` sans aucun couple n'est PAS une démonstration**, et le compte le
     * garde : le résumé part de `nominal` et ne monte que si un couple le fait monter, donc une
     * clef dont aucun artefact n'a pu être lu rendrait `nominal` avec zéro couple confronté.
     * Ce serait une absence de mesure présentée comme une preuve — exactement l'inverse de ce que
     * le motif affirme.
     */
    public function linkIsDemonstratedInert(): bool
    {
        if ($this->link === null) {
            return false;
        }

        return $this->link['level'] === ChainLink::NOMINAL
            && array_sum($this->link['pairs']) > 0;
    }

    /**
     * <a id="inerte-en-main"></a>
     * La chaîne fonctionne, **mais pas par les cartes qu'une main tire** — le cinquième motif
     * (⚖️ n°1 de la task-110, Raulnet 2026-09-13).
     *
     * **C'est le croisement que les quatre premiers motifs ne faisaient pas**, et il a été trouvé
     * en cherchant autre chose — la task-105, dossier
     * [task-105](../../../../../docs/tasks/task-105-le-determinant-dune-cible-dans-chainlink.md#mesures).
     * Sur `Ornn Fire Below The Mountain` / `event:permanent_killed`, les deux nombres sont justes
     * **séparément** : le lien est `practical` — par `Disarming Rake` et `Pickpocket`, deux
     * fournisseurs **du sideboard** —, et l'extrémité fournisseur a trois exemplaires — les trois
     * `Poro Snax`, c'est-à-dire exactement la carte dont la 105 a démontré qu'elle ne déclenche
     * personne. `practically_inert` ne s'applique pas (un couple vit), `out_of_hand` non plus
     * (trois exemplaires tirables), et ce qu'aucun des deux ne dit est « *les seuls couples
     * vivants de cette chaîne sont portés par des cartes qu'aucune main ne peut tirer* ».
     *
     * **La lecture porte sur ce que la candidate a DÉJÀ**, sans un champ de plus dans l'index : une
     * extrémité est inerte en main quand **toutes** ses cartes comptées ({@see counts()}, la
     * population du main deck) sont `nominal` dans la table par carte de 14.4. Une extrémité suffit
     * — une chaîne se tient par ses deux bouts, donc un bout dont aucune carte tirable ne se
     * déclenche la rend injouable par la main entière.
     *
     * **Une carte comptée ABSENTE de la table ne compte pas comme `nominal`**, et c'est la garde de
     * {@see linkIsDemonstratedInert()} portée à la maille de la carte : une extrémité absente est
     * une extrémité **non confrontée** ({@see \App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckInteractions}
     * `#par-extremite`) — un artefact illisible fait sauter le couple entier —, donc la prendre
     * pour une démonstration écarterait un plan sur une absence de mesure. Une liste comptée
     * **vide** ne démontre rien non plus, pour la même raison.
     *
     * <a id="la-borne"></a>
     * **LA BORNE EST NOMMÉE, et le motif refuse MOINS que la vérité, jamais plus** : `byProvider`
     * résume une carte sur **tous** ses écouteurs, comptés ou non (« *jamais une moyenne* »), donc
     * un fournisseur compté dont le seul couple vivant est un écouteur du sideboard reste
     * `practical` ici et la chaîne passe. Lire exactement les couples (compté, compté) demanderait
     * de publier la matrice dans l'index ; l'écart entre les deux lectures a été **mesuré sur les
     * 37 decks et vaut zéro** (task-110), donc le champ n'a pas été créé.
     */
    public function linkIsInertOnDrawnCards(): bool
    {
        if ($this->link === null) {
            return false;
        }

        return self::everyCardIsNominal($this->countedProviders, $this->link['byProvider'])
            || self::everyCardIsNominal($this->countedConsumers, $this->link['byConsumer']);
    }

    /**
     * Toutes ces cartes sont-elles **démontrées** inertes par la table de 14.4 ?
     *
     * Une liste vide rend `false` : « aucune carte comptée » est une absence de population, pas une
     * preuve — et un `array_all` sur le vide dirait l'inverse.
     *
     * @param list<string>          $counted les cartes que la colonne de copies a retenues
     * @param array<string, string> $levels  le niveau par carte que 14.4 publie pour ce rôle
     */
    private static function everyCardIsNominal(array $counted, array $levels): bool
    {
        if ($counted === []) {
            return false;
        }

        foreach ($counted as $cardId) {
            if (($levels[$cardId] ?? null) !== ChainLink::NOMINAL) {
                return false;
            }
        }

        return true;
    }

    /**
     * Pourquoi cette chaîne ne peut pas fonder un plan de mulligan, ou `null` quand elle le peut.
     *
     * Sept motifs et non un, parce qu'ils ne se corrigent pas de la même façon :
     * `not_a_trigger_chain` est un appariement d'une autre nature (ni déclenchement ni rejeu),
     * `either_side` un rejeu dont le déplaceur ne dit pas de quel côté il prend (⚖️ n°2 A, task-233),
     * `no_assembly` la route deck du rejeu, un plafond sans assemblage (⚖️ n°4 A), `practically_inert` une chaîne
     * dont la mesure démontre qu'aucune carte n'en déclenche une autre, `inert_in_hand` une chaîne
     * qui fonctionne par des cartes qu'aucune main ne tire, `out_of_hand` une chaîne dont un bout
     * n'est jamais tirable, `degenerate` une chaîne dont les deux bouts sont la même carte. Les
     * fondre sous « écartée » ferait disparaître la différence entre une chaîne réelle que la main
     * ne peut pas atteindre et quelque chose qui n'est pas une chaîne du tout — et, entre les deux
     * inerties, la différence entre un deck qu'aucune carte ne sauverait et un deck qu'il suffit de
     * pourvoir depuis son propre sideboard.
     *
     * L'ordre va du plus englobant au plus fin : la **nature** borne l'ensemble des candidates, le
     * **lien** demande ensuite si cette chaîne fonctionne du tout, puis s'il fonctionne pour les
     * cartes qu'on tire, et les deux derniers demandent si une **main** peut l'atteindre. Une
     * chaîne inerte n'a pas à être interrogée sur sa population : elle ne se joue par aucune main,
     * tirable ou non.
     */
    public function unplannableReason(): ?string
    {
        if (!$this->isATriggerChain()) {
            return 'not_a_trigger_chain';
        }

        // ⚖️ n°2 A de la task-233 : un `return` SANS contrôleur rejoue peut-être une carte adverse — la clef est
        // publiée (`ReplayRoute#either`) pour que le tiroir la montre, jamais comme plan : elle relierait deux sièges.
        if ($this->key === ReplayRoute::HAND_EITHER) {
            return 'either_side';
        }

        // ⚖️ n°4 A de la task-233 : la route deck rend un PLAFOND sans assemblage — une carte recyclée revient au fond,
        // en ordre aléatoire (417.5), à un rang qu'aucune forme close ne donne. Ni KPI 6, ni plan.
        if ($this->key === ReplayRoute::DECK) {
            return 'no_assembly';
        }

        // ⚖️ n°1 amendé par Raulnet le 2026-08-16, sur la colonne que 14.1 a rendue visible : une
        // chaîne dont la mesure démontre qu'elle ne se déclenche jamais ne peut pas être le plan
        // d'un deck. Le motif est mesuré comme les quatre autres — il lit un verdict de
        // `ChainLink`, il n'en fabrique aucun.
        if ($this->linkIsDemonstratedInert()) {
            return 'practically_inert';
        }

        // ⚖️ n°1 de la task-110 (Raulnet, 2026-09-13), sur la table par carte de 14.4 : la chaîne
        // vit, et pas par ce qu'une main tire. Rangé ICI parce que c'est la même question que
        // ci-dessus posée à une population plus étroite — donc avant les deux motifs qui comptent
        // des exemplaires, et après celui qui juge la chaîne entière.
        if ($this->linkIsInertOnDrawnCards()) {
            return 'inert_in_hand';
        }

        if (!$this->isReachableByDrawing()) {
            return 'out_of_hand';
        }

        return $this->hasMeasuredAssembly() ? null : 'degenerate';
    }

    /** Cette chaîne peut-elle fonder le plan de mulligan d'un playbook ? */
    public function isPlannable(): bool
    {
        return $this->unplannableReason() === null;
    }

    /**
     * La probabilité publiée répond-elle à la question du mulligan, ou à celle du KPI ?
     *
     * Les deux divergent dès qu'un rôle est garanti : le KPI retire ce rôle de son
     * inclusion-exclusion (il est toujours satisfait), le critère continue de le chercher en main.
     * Le chiffre reste juste — il n'est simplement pas la réponse à la question posée ici, et le
     * taire le ferait lire comme si.
     */
    public function assemblyAnswersTheMulligan(): bool
    {
        return !$this->guaranteedRole;
    }
}
