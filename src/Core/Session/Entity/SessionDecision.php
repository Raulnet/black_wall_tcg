<?php

declare(strict_types=1);

namespace App\Core\Session\Entity;

use App\Repository\SessionDecisionRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * **Qui a décidé quoi, et parmi quoi** — une ligne par décision prise dans une partie.
 *
 * <a id="pourquoi-pas-ai-decision-log"></a>
 * **C'est le `AiDecisionLog` de `.agent/ai.md`, renommé pour ce qu'il contient.** La moitié de ses
 * lignes sont des décisions **humaines** : le tiroir de la vue de jeu sert à suivre le
 * comportement de l'IA *et* du joueur, et une table nommée `ai_decision_logs` dont un rang sur
 * deux vient d'un humain serait le genre de nom faux que ce projet refuse ailleurs
 * (`SessionStatus`, `banned`, `position` sur `game_rules`). Ce que `.agent/ai.md` décrit en plus —
 * le **score** de chaque alternative et le modificateur déterminant — n'a aucun producteur : ni
 * `CardScorer` ni `HeuristicWeight` n'existent. Ces colonnes arriveront avec eux, sur cette table
 * ou à côté d'elle, et pas avant.
 *
 * **Une décision, pas un événement.** §12.12 réserve `events[]` au flux fin que le front anime et
 * que le replay rejoue — « une carte passe de la main au fond du deck » — et prévient qu'en écrire
 * une seconde version produirait deux structures pour une même chose. Ce n'en est pas une : une
 * décision est ce qu'un siège a **choisi**, l'événement est ce qui en **découle**. Une décision
 * produit plusieurs événements ; l'inverse n'a pas de sens. Ne pas transformer cette table en
 * journal d'événements le jour où le moteur d'effets arrivera — c'est exactement ce que §12.12
 * interdit.
 *
 * **Une décision refusée est une ligne comme une autre.** `outcome` la distingue, et la table la
 * garde parce que « ce qui a été tenté » fait partie de ce qu'un journal de partie doit savoir
 * dire : un siège qui butte trois fois sur la même règle est un défaut d'interface, et tant qu'un
 * refus n'était qu'un `422` rien ne le racontait. Elle n'a pas de snapshot — aucun état n'a été
 * écrit — et c'est la seule différence de forme entre les deux.
 *
 * **En revanche une tâche imposée par les règles n'y figure pas.** Channeler deux runes n'est pas
 * une décision : personne n'a choisi, `alternatives` serait vide et `controller` mentirait. Ces
 * pas-là s'écrivent en snapshots, dont la suite est déjà l'historique complet de la partie.
 *
 * **Le Core stocke sans lire.** `kind`, `rule`, `actionId` et `decidedBy` sont des identifiants
 * **opaques** appartenant au plugin, même contrat que `GameSession::$mode` et
 * `GameSessionSeat::$behaviour` : `117` est un numéro de règle Riftbound, un autre jeu numérotera
 * autrement, et un enum côté Core devrait énumérer le vocabulaire de tous les jeux.
 *
 * **`sequence` est recopiée du snapshot** au lieu d'être lue à travers la relation. Le snapshot
 * est ce que la décision a produit, et une partie purgée de ses états anciens garderait ainsi un
 * journal ordonné et lisible — ce qui est le seul cas où l'un peut survivre à l'autre.
 */
#[ORM\Entity(repositoryClass: SessionDecisionRepository::class)]
#[ORM\Table(name: 'session_decisions')]
#[ORM\Index(name: 'idx_session_decision_sequence', columns: ['session_id', 'sequence'])]
class SessionDecision
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?GameSession $session = null;

    /**
     * L'état que cette décision a produit, **s'il y en a un**.
     *
     * `SET NULL` et non `CASCADE` : le journal répond à « qu'a-t-on décidé », le snapshot à
     * « à quoi ça ressemblait ». Purger les seconds ne doit pas effacer les premiers, alors que
     * supprimer la partie efface bien les deux.
     *
     * La colonne était déjà nullable pour cette raison-là ; elle l'est désormais aussi parce
     * qu'une décision **refusée** n'a produit aucun état. Les deux cas se distinguent par
     * `outcome` et non par ce champ — un snapshot nul ne dit pas s'il n'a jamais existé ou s'il a
     * été purgé.
     */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?GameSnapshot $snapshot = null;

    /**
     * Le rang du snapshot produit — l'ordre du journal, recopié pour lui survivre.
     *
     * Pour un refus, c'est le rang **depuis lequel** le siège a agi : rien n'a été écrit, et
     * classer la tentative juste après l'état qu'elle regardait est la seule position qui la rende
     * lisible à côté de ce qui a fini par se passer.
     */
    #[ORM\Column]
    private int $sequence = 0;

    #[ORM\Column]
    private int $seatIndex = 0;

    /**
     * Qui a décidé : `human` ou `cpu`.
     *
     * La seule colonne de cette table que le Core interprète, et c'est légitime — c'est la
     * distinction dont le moteur tire une conséquence (`GameSessionSeat`), pas une connaissance
     * de jeu. Elle est recopiée du siège plutôt que lue à travers lui : un siège peut changer de
     * contrôleur, une décision prise reste prise par qui l'a prise.
     */
    #[ORM\Column(length: 16, enumType: SeatController::class)]
    private SeatController $controller = SeatController::Human;

    /** Ce qui était attendu (`mulligan`), dans le vocabulaire fermé du plugin. */
    #[ORM\Column(length: 32)]
    private string $kind = '';

    /** Le numéro de règle qui fonde la décision (`117`), opaque au Core. */
    #[ORM\Column(length: 32)]
    private string $rule = '';

    /** L'identifiant de l'action choisie (`declared:0,2`). */
    #[ORM\Column(length: 128)]
    private string $actionId = '';

    /**
     * La stratégie qui a répondu pour un siège CPU (`unplayable_first_turn`), `null` pour un
     * humain.
     *
     * **Ce n'est pas `GameSessionSeat::$behaviour`**, et l'écart est tout l'intérêt de la colonne :
     * le siège dit ce qu'on lui a *demandé* (`deck_plan`), celle-ci dit ce qui a *décidé*. Tant
     * qu'aucun deck ne déclare de playbook, `deck_plan` se replie — et cette colonne est le seul
     * endroit où le repli devient visible après coup.
     */
    #[ORM\Column(length: 128, nullable: true)]
    private ?string $decidedBy = null;

    /**
     * Les actions qui étaient ouvertes au moment du choix.
     *
     * Sans elles, une décision est un fait sans contexte : « le siège a gardé sa main » ne dit pas
     * s'il pouvait faire autrement. C'est la moitié de `.agent/ai.md` qui a un producteur — le
     * **score** de chacune n'en a pas encore, `CardScorer` n'existant pas.
     *
     * @var list<array<string, mixed>>
     */
    #[ORM\Column(type: 'json')]
    private array $alternatives = [];

    /**
     * Ce que la décision a réellement fait, dans la forme que le plugin lui donne — pour le
     * mulligan, les cartes écartées et les repiochées.
     *
     * @var array<string, mixed>
     */
    #[ORM\Column(type: 'json')]
    private array $detail = [];

    /**
     * Appliquée, ou refusée par une règle.
     *
     * La deuxième colonne que le Core interprète, après `controller`, et légitimement : un refus
     * n'a pas de snapshot à rattacher, ce qui est une conséquence dans le Core et pas une
     * connaissance de jeu. `DecisionOutcome` dit pourquoi la table les garde toutes les deux.
     */
    #[ORM\Column(length: 16, enumType: DecisionOutcome::class)]
    private DecisionOutcome $outcome = DecisionOutcome::Accepted;

    /**
     * Ce que la règle a répondu, mot pour mot — `null` pour une décision appliquée.
     *
     * Le message du plugin et non un code : `rule` porte déjà le numéro, et ce qui manque à un
     * numéro pour être utile est la phrase qui dit *ce qui*, dans cette tentative-là, ne
     * convenait pas. En `TEXT` parce qu'un refus cite volontiers l'action et l'attente.
     */
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $refusedReason = null;

    /**
     * **Le nom** du refus, à côté de sa phrase — `null` pour une décision appliquée.
     *
     * La phrase dit ce qui, dans cette tentative-là, ne convenait pas ; elle cite l'action, le
     * siège, la carte, et elle bouge. Le code ne bouge pas : c'est ce qui permet de compter les
     * refus par motif — « ce siège a buté trois fois sur la même chose » — sans regrouper des
     * chaînes de caractères, et de distinguer deux refus que la même règle fonde (`rule` vaut
     * `415.1` aussi bien pour « déjà épuisée » que pour « déjà prête »).
     *
     * **Opaque comme `kind`, `rule` et `actionId`** : le vocabulaire fermé qui l'énumère
     * appartient au plugin (`Plugin\Riftbound\Game\RefusalCode`), et le Core le recopie sans
     * l'interpréter — un second jeu nommera ses refus autrement.
     */
    #[ORM\Column(length: 64, nullable: true)]
    private ?string $refusedCode = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSession(): ?GameSession
    {
        return $this->session;
    }

    public function setSession(GameSession $session): static
    {
        $this->session = $session;

        return $this;
    }

    public function getSnapshot(): ?GameSnapshot
    {
        return $this->snapshot;
    }

    public function setSnapshot(?GameSnapshot $snapshot): static
    {
        $this->snapshot = $snapshot;

        return $this;
    }

    public function getSequence(): int
    {
        return $this->sequence;
    }

    public function setSequence(int $sequence): static
    {
        $this->sequence = $sequence;

        return $this;
    }

    public function getSeatIndex(): int
    {
        return $this->seatIndex;
    }

    public function setSeatIndex(int $seatIndex): static
    {
        $this->seatIndex = $seatIndex;

        return $this;
    }

    public function getController(): SeatController
    {
        return $this->controller;
    }

    public function setController(SeatController $controller): static
    {
        $this->controller = $controller;

        return $this;
    }

    public function getKind(): string
    {
        return $this->kind;
    }

    public function setKind(string $kind): static
    {
        $this->kind = $kind;

        return $this;
    }

    public function getRule(): string
    {
        return $this->rule;
    }

    public function setRule(string $rule): static
    {
        $this->rule = $rule;

        return $this;
    }

    public function getActionId(): string
    {
        return $this->actionId;
    }

    public function setActionId(string $actionId): static
    {
        $this->actionId = $actionId;

        return $this;
    }

    public function getDecidedBy(): ?string
    {
        return $this->decidedBy;
    }

    public function setDecidedBy(?string $decidedBy): static
    {
        $this->decidedBy = $decidedBy;

        return $this;
    }

    /** @return list<array<string, mixed>> */
    public function getAlternatives(): array
    {
        return $this->alternatives;
    }

    /** @param list<array<string, mixed>> $alternatives */
    public function setAlternatives(array $alternatives): static
    {
        $this->alternatives = $alternatives;

        return $this;
    }

    /** @return array<string, mixed> */
    public function getDetail(): array
    {
        return $this->detail;
    }

    /** @param array<string, mixed> $detail */
    public function setDetail(array $detail): static
    {
        $this->detail = $detail;

        return $this;
    }

    public function getOutcome(): DecisionOutcome
    {
        return $this->outcome;
    }

    public function setOutcome(DecisionOutcome $outcome): static
    {
        $this->outcome = $outcome;

        return $this;
    }

    public function getRefusedReason(): ?string
    {
        return $this->refusedReason;
    }

    public function setRefusedReason(?string $refusedReason): static
    {
        $this->refusedReason = $refusedReason;

        return $this;
    }

    public function getRefusedCode(): ?string
    {
        return $this->refusedCode;
    }

    public function setRefusedCode(?string $refusedCode): static
    {
        $this->refusedCode = $refusedCode;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
