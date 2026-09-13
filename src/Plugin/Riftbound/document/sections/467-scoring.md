> **Généré — ne pas éditer à la main.** Source : `RiftboundCoreRules_en_EN.md`, `Last Updated: 2026-07-16`.
> Section `467` du règlement ; le document entier reste la source unique.
> Régénérer : `python3 tools/rules/riftbound/split-rulebook.py src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md --output src/Plugin/Riftbound/document/sections --write`. Vérifier : la même commande avec `--check`.

#### 467. Scoring

468. **Scoring** is the act of a **Player** gaining a point through the process of seizing or maintaining control over **Battlefields**.
468.1. Every instance of **Scoring** is also an instance of **Gaining** points
469. A player **Scores** in one of two ways:
469.1. **Conquer:** A player gains **Control** of a **Battlefield** they did not yet **Score** this turn.
469.1.a. In **Modes of Play** with teammates, **Battlefields** under the **Control** of a teammate during the scoring step of the **Beginning Phase** of a player’s turn are also disqualified from being **Scored** through **Conquer** by any means by that player’s team.
469.1.b. A player will gain control of a **Battlefield** after establishing **Control.**
469.2. **Hold:** A player maintains **Control** of a **Battlefield** they did not yet **Score** this turn during their **Beginning Phase.**
470. A player may only **Score** , from either method, once per **Battlefield** per turn.
471. When a player **Scores** , two things occur:
471.1. The player **Gains** up to one **Point** , depending on their current score.
471.1.a. The **Final Point** has additional restrictions.
471.1.a.1. Notably, points **Gained** from sources that are not **Conquer** are not beholden to these restrictions.
471.1.b. When a player tries to **Gain** a **Point** through a **Conquer** , and their current **Point Total** is 1 point from the **Victory Score** of the **Mode of Play** or higher, the following occurs:
471.1.b.1. If the player has **Scored** every **Battlefield** this turn, that player **Gains** the **Final** **Point.** If the player has _not_ **Scored** every **Battlefield** this turn, that player draws a card instead.
471.2. Trigger **Score abilities** at the **Battlefield** that **Scored.**
471.2.a. **Conquer abilities** trigger at a **Battlefield** that was **Conquered.**
471.2.b. **Hold abilities** trigger at a **Battlefield** that was **Held.**
471.2.c. These will only trigger when the **Battlefield** is **Scored;** I.E. These cannot be triggered more than once per turn for a player.
472. When a cleanup occurs and a player has accrued **Points** greater than or equal to the **Victory Score** for their **Mode of Play,** and if they have more points than any opponent, they **Win the Game**.
