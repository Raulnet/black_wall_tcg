> **Généré — ne pas éditer à la main.** Source : `RULE_Cyberpunk_TCG_EN_2026.md`, révision `NOV 17, 2026`.
> Chapitre `03` du règlement ; le document entier reste la source unique.
> Régénérer : `python3 tools/rules/cyberpunk/split-rulebook.py src/Plugin/CyberpunkTCG/document/RULE_Cyberpunk_TCG_EN_2026.md --output src/Plugin/CyberpunkTCG/document/sections --write`. Vérifier : la même commande avec `--check`.

## 03 CARD INFORMATION

##### ORIENTATION

3.1 The “face” of a card is the side that displays art and card information.
3.2 The “back” of a card is the side opposite of the face.
3.2.1 Legend cards have a different cardback design than non-Legend cards.
3.3 “Face-up” refers to a card displaying its face.
3.4 “Face-down” refers to a card displaying its back.
3.4.1 While a card is face-down, ignore all card information, except whether or not the card is a Legend. (As indicated by the cardback design.)
3.5 “Ready” refers to cards oriented in the vertical position, upright relative to you.
3.6 “Spent” refers to cards oriented in the horizontal position, sideways relative to you.
3.7 To spend a ready card, turn it 90° until it is fully horizontal.
3.8 To ready a spent card, turn it 90° until it is fully vertical and upright.

##### CARD DATA

##### 3.9 NAME

3.9.1 The location of a card’s name varies based on card type, but it’s generally presented in a bold text treatment, at a higher font point than other card information.
3.9.1.1 On a Legend card, the name is located in the top center.
3.9.1.2 On a Unit card, the name is located just above the textbox, aligned to the left.
3.9.1.3 On a Gear or Program card, the name is located just above the textbox, aligned in the center.
3.9.2 When a card refers to its own name, assume it’s referring to itself (not another card of the same name).
3.9.3 If a card's name contains 2 names connected by an ampersand (&), that card has 3 names: both contained names, plus the combined name.

EXAMPLE: The card "Pilar & Rebecca: Runs in the Family" is named "Rebecca" and "Pilar" and "Pilar & Rebecca."

3.9.4 A card’s subtitle is not part of its name.

##### 3.10 SUBTITLE

3.10.1 A card’s subtitle is located directly underneath its name.
3.10.2 The subtitle distinguishes between different cards with the same name. If two cards have the same name but different subtitles, they are considered different cards.

EXAMPLE: "V: Streetkid" and "V: Corporate Exile" have the same name, but different subtitles. They are two different cards.

##### 3.11 COST VALUE

3.11.1 A card’s “cost value” (also referred to as just “cost”) denotes the number of (€$) you must pay to play it. See 11.11 Pay and 11.20 X €$.
3.11.1.1 No matter what area you play a card from (hand, trash, etc.) you must pay the card’s cost unless an effect explicitly tells you to play it “for free,” or provides an alternate payment.
3.11.1.2 Effects that reduce, increase, or change the (€$) you pay to play a card do not alter cost value.
3.11.2 A Legend may have a “null” cost, represented by ( – ).
3.11.2.1 You cannot pay a null cost.
3.11.2.2 A null cost can not be increased, decreased, or modified.
3.11.2.3 For effects that reference a Legend’s cost, a null cost is considered 0.

##### 3.12 SELL TAG

3.12.1 If a card in your hand has a “Sell Tag,” you may sell it as an action during your main phase. See 11.12 Sell.
3.12.2 Legends with a sell tag can be spent to pay 1 €$ while face-up in the Legends area.

##### 3.13 TAGS

3.13.1 “Tags” denote a card’s classifications.
3.13.1.1 When an effect includes a tag, it’s referencing all cards with that tag.
3.13.1.2 In card text, tags appear in bold, fully capitalized.
3.13.2 Every card has at least one tag, and there is no upper limit on the number of tags a card can have.

##### 3.14 SET INFORMATION

3.14.1 The “product type” denotes the type of product the card is available in.
3.14.2 The “product code” is a group of characters usually abbreviating the product the card is available in.
3.14.3 The “block code” is a symbol denoting which cohort of products the card is from.

##### 3.15 CARD NUMBER

3.15.1 The “card number” identifies a single card within a product.

##### 3.16 RARITY

3.16.1 The symbol defines a card’s rarity; how common the card is in its printed set.

##### 3.17 POWER

3.17.1 A card’s “power” determines its success in stealing and fighting. See 9 ATTACK, FIGHT, AND STEAL.
3.17.2 A Unit or Legend’s power is equal to the power printed on the card plus the power of its equipped Gear and any current effect modifiers.
3.17.3 A Gear’s power modifies the Unit or Legend it is equipped to.
3.17.3.1 Units and Legends inherit power from Gears equipped to them.
3.17.3.2 A Gear’s power is equal to the power printed on the card.
3.17.3.3 A Gear’s power is not modified by card effects, unless the effect specifically targets the Gear.
3.17.4 “Base power” refers to the printed power on a Legend, Unit, or Gear, separate from any applied or inherited modifiers.

##### 3.18 TEXTBOX

3.18.1 A card’s textbox contains its card text.
3.18.1.1 A card may have multiple textboxes.
3.18.1.2 “Card text” may include effect text, reminder text, and flavor text, differentiated by formatting and treatment.
3.18.1.2.1 “Effect text” is any text on a card that dictates a game effect.
3.18.1.2.1.1 Effect text may use symbols or keywords as shorthand for longer effects, conditions, or concepts. See 11 TERMS.
3.18.1.2.2 “Reminder text” reminds you of relevant rules, keyword definitions, or other implied effects.
3.18.1.2.2.1 Reminder text is not effect text, and does not influence gameplay.
3.18.1.2.2.2 Reminder text is always italicized and parenthetical.
3.18.1.2.3 “Flavor text” is non-gameplay text that adds lore to a card.
3.18.1.2.3.1 Flavor text is always italicized.
3.18.2 Card text addresses the player who played the card. When an effect says “you,” it’s referring to the player controlling the card.
3.18.3 While a Gear is equipped to a Unit or Legend, that Unit or Legend inherits any text in the Gear’s bottom textbox. See 4 CARD TYPES > Gears.

##### 3.19 ILLUSTRATOR CREDIT

3.19.1 The “Illustrator Credit” is the name of the artist who created the card's artwork.

##### 3.20 RAM & COLOR

3.20.1 A RAM value consists of a number and a color. (i.e. “2 Red,” “6 Yellow,” etc.)
3.20.1.1 The RAM number is in the center of the symbol (Fig. 3).
3.20.1.2 The RAM color is indicated by the highlighted corners in the symbol (Fig. 3), as well as the card’s border color (if it has one).
3.20.2 A card’s overall color is identified by the frame element around the cost and the RAM symbol (Fig. 3).
3.20.3 RAM LIMITS A deck’s 3 Legends provide your deck’s “RAM Limits.” All other cards in your deck must be within these RAM Limits.
3.20.4 By default, decks have a RAM Limit of 0 in all colors (0 Red, 0 Green, 0 Blue, and 0 Yellow).
3.20.5 When you add a Legend to your deck, increase the deck’s RAM Limits by the Legend’s RAM value.
3.20.5.1 A deck’s RAM Limit in a color is the sum of its Legends’ RAM in that color.

EXAMPLE: A deck with “Goro Takemura: Hands Unclean” (2 Green RAM), “Saburo Arasaka: Stubborn Patriarch” (2 Green RAM), and “Yorinobu Arasaka: Embracing Destruction” (2 Red RAM), has a RAM Limit of (2 Red, 4 Green, 0 Blue, and 0 Yellow).

3.20.5.2 Your deck may include any card with RAM less than or equal to your deck’s RAM Limit for its color.
3.20.6 Your deck’s RAM Limits are locked after deck composition. If a Legend is removed from the game during play, your deck’s RAM Limits are not affected.
3.20.6.1 RAM values do not dictate ability to play a card, simply whether it’s legal to include in your deck.

##### 3.21 TYPE

3.21.1 A card’s type designates it as a Legend, Unit, Gear, or Program. See 4 CARD TYPES.
