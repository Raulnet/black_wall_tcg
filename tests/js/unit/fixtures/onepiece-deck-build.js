/*
 * A `DeckBuildState` 1.0 payload, recopied from the example the serializer task publishes
 * (docs/tasks/one-piece/E2-construction-de-deck/3.5-onepiecedeckserializer.md#mesures-e2-3-5): a Leader OP16-001,
 * OP16-002 x5 from two printings (5 / 4, failing), OP18-093 x6 from the followed list (limit null, printed phrase),
 * an Event x2. Plus a catalogue page in the shape of `OnePieceBuildPage::toArray()` (E2/3.3).
 *
 * Not a test file (no `.test.js`): the tests import it and clone it (`structuredClone`) before changing anything.
 */

export const STATE = {
    "version": "1.0",
    "deck": {
        "id": null,
        "name": "Essai"
    },
    "format": null,
    "leader": {
        "number": "OP16-001",
        "name": "Portgas D. Ace",
        "category": "leader",
        "categoryLabel": "Leader",
        "colors": [
            {
                "value": "rouge",
                "label": "Rouge"
            }
        ],
        "cost": null,
        "power": 5000,
        "counter": null,
        "life": 5,
        "keywords": [],
        "image": "OP16-001.png",
        "printings": 1,
        "limit": 4,
        "quantity": 1,
        "failing": false,
        "failingSubjects": [],
        "override": null
    },
    "counter": {
        "count": 13,
        "target": 50,
        "remaining": 37,
        "label": "37 more to add"
    },
    "groups": [
        {
            "category": "personnage",
            "label": "Characters",
            "count": 11,
            "lines": [
                {
                    "number": "OP16-002",
                    "name": "Izo",
                    "category": "personnage",
                    "categoryLabel": "Personnage",
                    "colors": [
                        {
                            "value": "rouge",
                            "label": "Rouge"
                        }
                    ],
                    "cost": 1,
                    "power": 2000,
                    "counter": 1000,
                    "life": null,
                    "keywords": [],
                    "image": "OP16-002.png",
                    "printings": 2,
                    "limit": 4,
                    "quantity": 5,
                    "failing": true,
                    "failingSubjects": [
                        "copiesByNumber"
                    ],
                    "override": null
                },
                {
                    "number": "OP18-093",
                    "name": "MMA",
                    "category": "personnage",
                    "categoryLabel": "Personnage",
                    "colors": [
                        {
                            "value": "rouge",
                            "label": "Rouge"
                        }
                    ],
                    "cost": 4,
                    "power": 5000,
                    "counter": null,
                    "life": null,
                    "keywords": [],
                    "image": "OP18-093.png",
                    "printings": 1,
                    "limit": null,
                    "quantity": 6,
                    "failing": false,
                    "failingSubjects": [],
                    "override": {
                        "printed": "Vous pouvez ajouter autant d'exemplaires de cette carte que vous le souhaitez dans votre deck selon les règles.",
                        "rule": "5.1.2.3",
                        "kind": "allows"
                    }
                }
            ]
        },
        {
            "category": "evenement",
            "label": "Events",
            "count": 2,
            "lines": [
                {
                    "number": "OP17-017",
                    "name": "Gra ha ha ha ha !!",
                    "category": "evenement",
                    "categoryLabel": "Événement",
                    "colors": [
                        {
                            "value": "rouge",
                            "label": "Rouge"
                        }
                    ],
                    "cost": 2,
                    "power": null,
                    "counter": null,
                    "life": null,
                    "keywords": [],
                    "image": "OP17-017.png",
                    "printings": 1,
                    "limit": 4,
                    "quantity": 2,
                    "failing": false,
                    "failingSubjects": [],
                    "override": null
                }
            ]
        },
        {
            "category": "lieu",
            "label": "Stages",
            "count": 0,
            "lines": []
        }
    ],
    "counts": {
        "byCost": [
            {
                "bucket": "0",
                "count": 0
            },
            {
                "bucket": "1",
                "count": 5
            },
            {
                "bucket": "2",
                "count": 2
            },
            {
                "bucket": "3",
                "count": 0
            },
            {
                "bucket": "4",
                "count": 6
            },
            {
                "bucket": "5",
                "count": 0
            },
            {
                "bucket": "6",
                "count": 0
            },
            {
                "bucket": "7",
                "count": 0
            },
            {
                "bucket": "8",
                "count": 0
            },
            {
                "bucket": "9",
                "count": 0
            },
            {
                "bucket": "10+",
                "count": 0
            }
        ],
        "withoutCost": 0,
        "byCounter": [
            {
                "bucket": "none",
                "count": 8
            },
            {
                "bucket": "1000",
                "count": 5
            },
            {
                "bucket": "2000",
                "count": 0
            }
        ]
    },
    "checklist": [
        {
            "subject": "leaderCount",
            "status": "pass",
            "rule": "5.1.2",
            "label": "Exactly one Leader card",
            "detail": "Carte Leader : 1 (exactement 1)",
            "culprits": [],
            "actual": 1,
            "expected": 1,
            "shortfall": null
        },
        {
            "subject": "deckSize",
            "status": "fail",
            "rule": "5.1.2",
            "label": "Deck of 50 cards",
            "detail": "Deck : 13 cartes (exactement 50)",
            "culprits": [],
            "actual": 13,
            "expected": 50,
            "shortfall": "37 more to add"
        },
        {
            "subject": "deckCategories",
            "status": "pass",
            "rule": "5.1.2.1",
            "label": "Only Characters, Events and Stages",
            "detail": "Deck : seulement des Personnages, des Événements et des Lieux",
            "culprits": [],
            "actual": 0,
            "expected": 0,
            "shortfall": null
        },
        {
            "subject": "deckColours",
            "status": "pass",
            "rule": "5.1.2.2",
            "label": "Every card shares a colour with the Leader",
            "detail": "Couleurs : toutes du Leader (rouge)",
            "culprits": [],
            "actual": 0,
            "expected": 0,
            "shortfall": null
        },
        {
            "subject": "copiesByNumber",
            "status": "fail",
            "rule": "5.1.2.3",
            "label": "At most 4 cards per card number",
            "detail": "Plus de 4 cartes d'un même numéro — OP16-002 ×5 ; sans limite : OP18-093 (voir son signalement, 5.1.2.4)",
            "culprits": [
                "OP16-002"
            ],
            "actual": 5,
            "expected": 4,
            "shortfall": null
        },
        {
            "subject": "donDeckSize",
            "status": "pass",
            "rule": "5.1.2",
            "label": "DON!! deck — 10 cards (rule)",
            "detail": "Deck DON!! : 10 cartes (règle, jamais composé par la liste)",
            "culprits": [],
            "actual": 10,
            "expected": 10,
            "shortfall": null
        },
        {
            "subject": "formatLegality",
            "status": "open",
            "rule": null,
            "label": "Format legality",
            "detail": "Aucun format saisi (repli sur le drapeau Card::$banned) : aucune carte bannie, restreinte ou en paire interdite — aucune règle des Règles complètes ne fonde la légalité de format",
            "culprits": [],
            "actual": 0,
            "expected": null,
            "shortfall": null
        },
        {
            "subject": "constructionOverrides",
            "status": "open",
            "rule": "5.1.2.4",
            "label": "Cards that change deck construction",
            "detail": "À vérifier à la main : OP18-093 (MMA) imprime « Vous pouvez ajouter autant d'exemplaires de cette carte que vous le souhaitez dans votre deck selon les règles. » — remplace 5.1.2.3",
            "culprits": [
                "OP18-093"
            ],
            "actual": "OP18-093",
            "expected": null,
            "shortfall": null
        }
    ],
    "verdict": {
        "state": "not_legal",
        "label": "Not legal — 2 checks failing",
        "failingCount": 2,
        "openCount": 2,
        "failingSubjects": [
            "deckSize",
            "copiesByNumber"
        ],
        "culprits": [
            "OP16-002"
        ]
    },
    "text": "# Essai\n\n1xOP16-001 Portgas D. Ace\n\n5xOP16-002 Izo\n6xOP18-093 MMA\n2xOP17-017 Gra ha ha ha ha !!\n"
};

export const CATALOGUE = {
    entries: [
        { number: 'OP16-002', name: 'Izo', category: 'personnage', categoryLabel: 'Personnage',
            colors: [{ value: 'rouge', label: 'Rouge' }], cost: 1, power: 2000, counter: 1000, life: null,
            keywords: [], image: null, printings: 2, limit: 4 },
        { number: 'OP16-003', name: 'Edward Newgate', category: 'personnage', categoryLabel: 'Personnage',
            colors: [{ value: 'rouge', label: 'Rouge' }, { value: 'vert', label: 'Vert' }], cost: 7, power: 9000,
            counter: null, life: null, keywords: [], image: '/images/game/one_piece/cards/OP16-003.png',
            printings: 1, limit: 4 },
        { number: 'OP18-093', name: 'MMA', category: 'personnage', categoryLabel: 'Personnage',
            colors: [{ value: 'rouge', label: 'Rouge' }], cost: 4, power: 5000, counter: null, life: null,
            keywords: [], image: null, printings: 1, limit: null },
    ],
    total: 279,
    page: 2,
    perPage: 36,
    pages: 8,
    hidden: {
        total: 1368,
        byCategory: 71,
        byLeaderColours: 1297,
        label: '1\u202f368 cartes cachées : hors des couleurs du Leader, ou pas des cartes de deck',
        reasons: [
            { reason: 'leaderColours', count: 1297, label: 'hors des couleurs du Leader', rule: '5.1.2.2' },
            { reason: 'category', count: 71, label: 'pas des cartes de deck', rule: '5.1.2.1' },
        ],
    },
    leaderColors: ['rouge'],
    criteria: { page: 2 },
    discarded: {},
    mode: 'deck',
    vocabulary: {
        sets: [
            { id: '622116', label: "BOOSTER -L'HEURE DE LA BATAILLE DÉCISIVE- [OP-16]" },
            { id: '622701', label: 'PREMIUM BOOSTER -ONE PIECE CARD THE BEST- [PRB-01]' },
        ],
        keywords: [
            { id: 'rush', printed: '[Initiative]', english: '[Rush]' },
            { id: 'trigger', printed: '[Déclenchement]', english: null },
        ],
    },
};
