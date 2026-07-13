# Riftbound CardAnalyzer — Parse Worked Examples

These examples are normative examples for the syntax parsing stage.

Each example contains:

1. the normalized card input;
2. the expected `CardAst.json` output.

The outputs use `CardAst.schema.json` version `1.1` and were validated against that schema.

The examples demonstrate syntax preservation only. Dictionary candidates are lexical candidates and are not final semantic resolutions.

## Example 1 — Abandon (`UNL-131/219`)

### Input — normalized card

```json
{
  "id": "unl-131-219",
  "collectorNumber": 131,
  "publicCode": "UNL-131/219",
  "name": "Abandon",
  "set": {
    "id": "UNL",
    "label": "Unleashed"
  },
  "classification": {
    "cardTypes": [
      {
        "id": "spell",
        "label": "Spell"
      }
    ],
    "superTypes": [],
    "tags": []
  },
  "rarity": {
    "id": "uncommon",
    "label": "Uncommon"
  },
  "domains": [
    {
      "id": "chaos",
      "label": "Chaos"
    }
  ],
  "costs": {
    "energy": 2,
    "power": null,
    "additional": []
  },
  "rules": {
    "format": "plain_text",
    "text": "[Reaction] (Play any time, even before spells and abilities resolve.)\nCounter a spell. Return it to its owner's hand instead of putting it in their trash.\n[Predict]. (Look at the top card of your Main Deck. You may recycle it.)"
  }
}
```

### Output — `CardAst.json`

```json
{
    "schemaVersion": "1.2",
    "cardId": "unl-131-219",
    "source": {
        "name": "Abandon",
        "rulesText": "[Reaction] (Play any time, even before spells and abilities resolve.)\nCounter a spell. Return it to its owner's hand instead of putting it in their trash.\n[Predict]. (Look at the top card of your Main Deck. You may recycle it.)"
    },
    "abilities": [
        {
            "abilityId": "ability-1",
            "nodeId": "a1",
            "nodeType": "SpellAbilityNode",
            "keywords": [
                {
                    "nodeId": "a1.k1",
                    "nodeType": "AbilityKeywordNode",
                    "keyword": {
                        "rawText": "[Reaction]",
                        "normalizedText": "reaction",
                        "symbolType": "keyword",
                        "candidates": [
                            "reaction"
                        ]
                    },
                    "arguments": [],
                    "reminderText": "Play any time, even before spells and abilities resolve.",
                    "sourceSpan": {
                        "abilityIndex": 0,
                        "sentenceIndex": null,
                        "startOffset": 0,
                        "endOffset": 69,
                        "rawText": "[Reaction] (Play any time, even before spells and abilities resolve.)"
                    }
                }
            ],
            "body": {
                "nodeId": "a1.body",
                "nodeType": "SequenceNode",
                "children": [
                    {
                        "nodeId": "a1.n1",
                        "nodeType": "ActionExpressionNode",
                        "verb": {
                            "rawText": "Counter",
                            "normalizedText": "counter",
                            "symbolType": "effect",
                            "candidates": [
                                "counter"
                            ]
                        },
                        "arguments": [],
                        "object": {
                            "nodeId": "a1.n2",
                            "nodeType": "SelectionExpressionNode",
                            "determiner": "a",
                            "entityTerms": [
                                {
                                    "rawText": "spell",
                                    "normalizedText": "spell",
                                    "symbolType": "card_type",
                                    "candidates": [
                                        "spell"
                                    ]
                                }
                            ],
                            "qualifiers": [],
                            "quantity": null,
                            "reference": null,
                            "sourceSpan": {
                                "abilityIndex": 0,
                                "sentenceIndex": 0,
                                "startOffset": 78,
                                "endOffset": 85,
                                "rawText": "a spell"
                            }
                        },
                        "sourceComplement": null,
                        "destinationComplement": null,
                        "duration": null,
                        "resultBinding": "countered_spell",
                        "sourceSpan": {
                            "abilityIndex": 0,
                            "sentenceIndex": 0,
                            "startOffset": 70,
                            "endOffset": 86,
                            "rawText": "Counter a spell."
                        }
                    },
                    {
                        "nodeId": "a1.n3",
                        "nodeType": "ReplacementExpressionNode",
                        "replacedExpression": {
                            "nodeId": "a1.n4",
                            "nodeType": "ActionExpressionNode",
                            "verb": {
                                "rawText": "putting",
                                "normalizedText": "putting",
                                "symbolType": "effect",
                                "candidates": [
                                    "put"
                                ]
                            },
                            "arguments": [],
                            "object": {
                                "nodeId": "a1.n5",
                                "nodeType": "AnaphoricReferenceNode",
                                "rawText": "it",
                                "grammaticalNumber": "singular",
                                "candidateAntecedentNodeIds": [
                                    "a1.n2"
                                ],
                                "sourceSpan": {
                                    "abilityIndex": 0,
                                    "sentenceIndex": 1,
                                    "startOffset": 136,
                                    "endOffset": 138,
                                    "rawText": "it"
                                }
                            },
                            "sourceComplement": null,
                            "destinationComplement": {
                                "nodeId": "a1.n6",
                                "nodeType": "ZoneExpressionNode",
                                "zone": {
                                    "rawText": "trash",
                                    "normalizedText": "trash",
                                    "symbolType": "zone",
                                    "candidates": [
                                        "trash"
                                    ]
                                },
                                "possessor": {
                                    "nodeId": "a1.n7",
                                    "nodeType": "PlayerReferenceNode",
                                    "rawText": "their",
                                    "relation": "other",
                                    "possessorOf": null,
                                    "sourceSpan": {
                                        "abilityIndex": 0,
                                        "sentenceIndex": 1,
                                        "startOffset": 142,
                                        "endOffset": 147,
                                        "rawText": "their"
                                    }
                                },
                                "sourceSpan": {
                                    "abilityIndex": 0,
                                    "sentenceIndex": 1,
                                    "startOffset": 142,
                                    "endOffset": 153,
                                    "rawText": "their trash"
                                }
                            },
                            "duration": null,
                            "resultBinding": null,
                            "sourceSpan": {
                                "abilityIndex": 0,
                                "sentenceIndex": 1,
                                "startOffset": 128,
                                "endOffset": 153,
                                "rawText": "putting it in their trash"
                            }
                        },
                        "replacementExpression": {
                            "nodeId": "a1.n8",
                            "nodeType": "ActionExpressionNode",
                            "verb": {
                                "rawText": "Return",
                                "normalizedText": "return",
                                "symbolType": "effect",
                                "candidates": [
                                    "return"
                                ]
                            },
                            "arguments": [],
                            "object": {
                                "nodeId": "a1.n9",
                                "nodeType": "AnaphoricReferenceNode",
                                "rawText": "it",
                                "grammaticalNumber": "singular",
                                "candidateAntecedentNodeIds": [
                                    "a1.n2"
                                ],
                                "sourceSpan": {
                                    "abilityIndex": 0,
                                    "sentenceIndex": 1,
                                    "startOffset": 94,
                                    "endOffset": 96,
                                    "rawText": "it"
                                }
                            },
                            "sourceComplement": null,
                            "destinationComplement": {
                                "nodeId": "a1.n10",
                                "nodeType": "ZoneExpressionNode",
                                "zone": {
                                    "rawText": "hand",
                                    "normalizedText": "hand",
                                    "symbolType": "zone",
                                    "candidates": [
                                        "hand"
                                    ]
                                },
                                "possessor": {
                                    "nodeId": "a1.n11",
                                    "nodeType": "PlayerReferenceNode",
                                    "rawText": "its owner",
                                    "relation": "owner",
                                    "possessorOf": {
                                        "nodeId": "a1.n12",
                                        "nodeType": "AnaphoricReferenceNode",
                                        "rawText": "its",
                                        "grammaticalNumber": "singular",
                                        "candidateAntecedentNodeIds": [
                                            "a1.n2"
                                        ],
                                        "sourceSpan": {
                                            "abilityIndex": 0,
                                            "sentenceIndex": 1,
                                            "startOffset": 100,
                                            "endOffset": 103,
                                            "rawText": "its"
                                        }
                                    },
                                    "sourceSpan": {
                                        "abilityIndex": 0,
                                        "sentenceIndex": 1,
                                        "startOffset": 100,
                                        "endOffset": 109,
                                        "rawText": "its owner"
                                    }
                                },
                                "sourceSpan": {
                                    "abilityIndex": 0,
                                    "sentenceIndex": 1,
                                    "startOffset": 100,
                                    "endOffset": 116,
                                    "rawText": "its owner's hand"
                                }
                            },
                            "duration": null,
                            "resultBinding": null,
                            "sourceSpan": {
                                "abilityIndex": 0,
                                "sentenceIndex": 1,
                                "startOffset": 87,
                                "endOffset": 116,
                                "rawText": "Return it to its owner's hand"
                            }
                        },
                        "condition": null,
                        "subject": {
                            "nodeId": "a1.n13",
                            "nodeType": "AnaphoricReferenceNode",
                            "rawText": "it",
                            "grammaticalNumber": "singular",
                            "candidateAntecedentNodeIds": [
                                "a1.n2"
                            ],
                            "sourceSpan": {
                                "abilityIndex": 0,
                                "sentenceIndex": 1,
                                "startOffset": 94,
                                "endOffset": 96,
                                "rawText": "it"
                            }
                        },
                        "sourceSpan": {
                            "abilityIndex": 0,
                            "sentenceIndex": 1,
                            "startOffset": 87,
                            "endOffset": 154,
                            "rawText": "Return it to its owner's hand instead of putting it in their trash."
                        }
                    },
                    {
                        "nodeId": "a1.n4",
                        "nodeType": "ActionExpressionNode",
                        "verb": {
                            "rawText": "putting",
                            "normalizedText": "put",
                            "symbolType": "effect",
                            "candidates": [
                                "put"
                            ]
                        },
                        "arguments": [],
                        "object": {
                            "nodeId": "a1.n5",
                            "nodeType": "BoundReferenceNode",
                            "rawText": "it",
                            "bindingName": "countered_spell",
                            "sourceSpan": {
                                "abilityIndex": 0,
                                "sentenceIndex": 1,
                                "startOffset": 136,
                                "endOffset": 138,
                                "rawText": "it"
                            }
                        },
                        "sourceComplement": null,
                        "destinationComplement": {
                            "nodeId": "a1.n6",
                            "nodeType": "ZoneExpressionNode",
                            "zone": {
                                "rawText": "trash",
                                "normalizedText": "trash",
                                "symbolType": "zone",
                                "candidates": [
                                    "trash"
                                ]
                            },
                            "possessor": {
                                "nodeId": "a1.n7",
                                "nodeType": "PlayerReferenceNode",
                                "rawText": "their",
                                "relation": "owner",
                                "possessorOf": {
                                    "nodeId": "a1.n7.ref",
                                    "nodeType": "BoundReferenceNode",
                                    "rawText": "their",
                                    "bindingName": "countered_spell",
                                    "sourceSpan": {
                                        "abilityIndex": 0,
                                        "sentenceIndex": 1,
                                        "startOffset": 142,
                                        "endOffset": 147,
                                        "rawText": "their"
                                    }
                                },
                                "sourceSpan": {
                                    "abilityIndex": 0,
                                    "sentenceIndex": 1,
                                    "startOffset": 142,
                                    "endOffset": 147,
                                    "rawText": "their"
                                }
                            },
                            "sourceSpan": {
                                "abilityIndex": 0,
                                "sentenceIndex": 1,
                                "startOffset": 142,
                                "endOffset": 153,
                                "rawText": "their trash"
                            }
                        },
                        "duration": null,
                        "resultBinding": null,
                        "sourceSpan": {
                            "abilityIndex": 0,
                            "sentenceIndex": 1,
                            "startOffset": 128,
                            "endOffset": 153,
                            "rawText": "putting it in their trash"
                        }
                    }
                ],
                "sourceSpan": {
                    "abilityIndex": 0,
                    "sentenceIndex": null,
                    "startOffset": 70,
                    "endOffset": 154,
                    "rawText": "Counter a spell. Return it to its owner's hand instead of putting it in their trash."
                }
            },
            "sourceSpan": {
                "abilityIndex": 0,
                "sentenceIndex": null,
                "startOffset": 0,
                "endOffset": 154,
                "rawText": "[Reaction] (Play any time, even before spells and abilities resolve.)\nCounter a spell. Return it to its owner's hand instead of putting it in their trash."
            }
        },
        {
            "abilityId": "ability-2",
            "nodeId": "a2",
            "nodeType": "KeywordAbilityNode",
            "keyword": {
                "rawText": "[Predict]",
                "normalizedText": "predict",
                "symbolType": "keyword",
                "candidates": [
                    "predict"
                ]
            },
            "arguments": [],
            "reminderText": "Look at the top card of your Main Deck. You may recycle it.",
            "sourceSpan": {
                "abilityIndex": 1,
                "sentenceIndex": null,
                "startOffset": 155,
                "endOffset": 227,
                "rawText": "[Predict]. (Look at the top card of your Main Deck. You may recycle it.)"
            }
        }
    ],
    "diagnostics": []
}
```

## Example 2 — Abandoned Hall (`UNL-205/219`)

### Input — normalized card

```json
{
  "id": "unl-205-219",
  "collectorNumber": 205,
  "publicCode": "UNL-205/219",
  "name": "Abandoned Hall",
  "set": {
    "id": "UNL",
    "label": "Unleashed"
  },
  "classification": {
    "cardTypes": [
      {
        "id": "battlefield",
        "label": "Battlefield"
      }
    ],
    "superTypes": [],
    "tags": []
  },
  "rarity": {
    "id": "uncommon",
    "label": "Uncommon"
  },
  "domains": [
    {
      "id": "colorless",
      "label": "Colorless"
    }
  ],
  "costs": {
    "energy": null,
    "power": null,
    "additional": []
  },
  "rules": {
    "format": "plain_text",
    "text": "When a player plays a spell, they may give a unit they control here +1 :rb_might: this turn."
  }
}
```

### Output — `CardAst.json`

```json
{
  "schemaVersion": "1.1",
  "cardId": "unl-205-219",
  "source": {
    "name": "Abandoned Hall",
    "rulesText": "When a player plays a spell, they may give a unit they control here +1 :rb_might: this turn."
  },
  "abilities": [
    {
      "abilityId": "ability-1",
      "nodeId": "a1",
      "nodeType": "TriggeredAbilityNode",
      "trigger": {
        "nodeId": "a1.n1",
        "nodeType": "EventExpressionNode",
        "event": {
          "rawText": "plays",
          "normalizedText": "plays",
          "symbolType": "event",
          "candidates": [
            "play_spell"
          ]
        },
        "subject": {
          "nodeId": "a1.n2",
          "nodeType": "SelectionExpressionNode",
          "determiner": "a",
          "entityTerms": [
            {
              "rawText": "player",
              "normalizedText": "player",
              "symbolType": "other",
              "candidates": [
                "player"
              ]
            }
          ],
          "qualifiers": [],
          "quantity": null,
          "reference": null,
          "sourceSpan": {
            "abilityIndex": 0,
            "sentenceIndex": 0,
            "startOffset": 5,
            "endOffset": 13,
            "rawText": "a player"
          }
        },
        "arguments": [],
        "timingMarker": "when",
        "sourceSpan": {
          "abilityIndex": 0,
          "sentenceIndex": 0,
          "startOffset": 5,
          "endOffset": 27,
          "rawText": "a player plays a spell"
        }
      },
      "interveningCondition": null,
      "body": {
        "nodeId": "a1.n3",
        "nodeType": "OptionalNode",
        "cost": null,
        "body": {
          "nodeId": "a1.n4",
          "nodeType": "ActionExpressionNode",
          "verb": {
            "rawText": "give",
            "normalizedText": "give",
            "symbolType": "effect",
            "candidates": [
              "modify_stat"
            ]
          },
          "arguments": [
            {
              "name": "amount",
              "value": {
                "valueType": "literal",
                "value": 1
              }
            },
            {
              "name": "stat",
              "value": {
                "valueType": "literal",
                "value": ":rb_might:"
              }
            }
          ],
          "object": {
            "nodeId": "a1.n5",
            "nodeType": "SelectionExpressionNode",
            "determiner": "a",
            "entityTerms": [
              {
                "rawText": "unit",
                "normalizedText": "unit",
                "symbolType": "card_type",
                "candidates": [
                  "unit"
                ]
              }
            ],
            "qualifiers": [],
            "quantity": null,
            "reference": null,
            "sourceSpan": {
              "abilityIndex": 0,
              "sentenceIndex": 0,
              "startOffset": 43,
              "endOffset": 67,
              "rawText": "a unit they control here"
            }
          },
          "sourceComplement": null,
          "destinationComplement": null,
          "duration": {
            "nodeId": "a1.n6",
            "nodeType": "DurationExpressionNode",
            "marker": "this_turn",
            "value": null,
            "condition": null,
            "event": null,
            "sourceSpan": {
              "abilityIndex": 0,
              "sentenceIndex": 0,
              "startOffset": 82,
              "endOffset": 91,
              "rawText": "this turn"
            }
          },
          "resultBinding": null,
          "sourceSpan": {
            "abilityIndex": 0,
            "sentenceIndex": 0,
            "startOffset": 38,
            "endOffset": 91,
            "rawText": "give a unit they control here +1 :rb_might: this turn"
          }
        },
        "sourceSpan": {
          "abilityIndex": 0,
          "sentenceIndex": 0,
          "startOffset": 29,
          "endOffset": 91,
          "rawText": "they may give a unit they control here +1 :rb_might: this turn"
        }
      },
      "sourceSpan": {
        "abilityIndex": 0,
        "sentenceIndex": 0,
        "startOffset": 0,
        "endOffset": 92,
        "rawText": "When a player plays a spell, they may give a unit they control here +1 :rb_might: this turn."
      }
    }
  ],
  "diagnostics": []
}
```

## Example 3 — Acceptable Losses (`OGN-179/298`)

### Input — normalized card

```json
{
  "id": "ogn-179-298",
  "collectorNumber": 179,
  "publicCode": "OGN-179/298",
  "name": "Acceptable Losses",
  "set": {
    "id": "OGN",
    "label": "Origins"
  },
  "classification": {
    "cardTypes": [
      {
        "id": "spell",
        "label": "Spell"
      }
    ],
    "superTypes": [],
    "tags": []
  },
  "rarity": {
    "id": "uncommon",
    "label": "Uncommon"
  },
  "domains": [
    {
      "id": "chaos",
      "label": "Chaos"
    }
  ],
  "costs": {
    "energy": 1,
    "power": null,
    "additional": []
  },
  "rules": {
    "format": "plain_text",
    "text": "[Action] (Play on your turn or in showdowns.)\nEach player kills one of their gear."
  }
}
```

### Output — `CardAst.json`

```json
{
  "schemaVersion": "1.1",
  "cardId": "ogn-179-298",
  "source": {
    "name": "Acceptable Losses",
    "rulesText": "[Action] (Play on your turn or in showdowns.)\nEach player kills one of their gear."
  },
  "abilities": [
    {
      "abilityId": "ability-1",
      "nodeId": "a1",
      "nodeType": "KeywordAbilityNode",
      "keyword": {
        "rawText": "[Action]",
        "normalizedText": "action",
        "symbolType": "keyword",
        "candidates": [
          "action"
        ]
      },
      "arguments": [],
      "reminderText": "Play on your turn or in showdowns.",
      "sourceSpan": {
        "abilityIndex": 0,
        "sentenceIndex": 0,
        "startOffset": 0,
        "endOffset": 45,
        "rawText": "[Action] (Play on your turn or in showdowns.)"
      }
    },
    {
      "abilityId": "ability-2",
      "nodeId": "a2",
      "nodeType": "SpellAbilityNode",
      "body": {
        "nodeId": "a2.n1",
        "nodeType": "ActionExpressionNode",
        "verb": {
          "rawText": "kills",
          "normalizedText": "kills",
          "symbolType": "effect",
          "candidates": [
            "kill"
          ]
        },
        "arguments": [],
        "object": {
          "nodeId": "a2.n2",
          "nodeType": "SelectionExpressionNode",
          "determiner": "the",
          "entityTerms": [
            {
              "rawText": "gear",
              "normalizedText": "gear",
              "symbolType": "card_type",
              "candidates": [
                "gear"
              ]
            }
          ],
          "qualifiers": [],
          "quantity": {
            "valueType": "literal",
            "value": 1
          },
          "reference": null,
          "sourceSpan": {
            "abilityIndex": 1,
            "sentenceIndex": 0,
            "startOffset": 64,
            "endOffset": 81,
            "rawText": "one of their gear"
          }
        },
        "sourceComplement": null,
        "destinationComplement": null,
        "duration": null,
        "resultBinding": null,
        "sourceSpan": {
          "abilityIndex": 1,
          "sentenceIndex": 0,
          "startOffset": 46,
          "endOffset": 82,
          "rawText": "Each player kills one of their gear."
        }
      },
      "sourceSpan": {
        "abilityIndex": 1,
        "sentenceIndex": 0,
        "startOffset": 46,
        "endOffset": 82,
        "rawText": "Each player kills one of their gear."
      }
    }
  ],
  "diagnostics": []
}
```

## Example 4 — Adaptatron (`OGN-056/298`)

### Input — normalized card

```json
{
  "id": "ogn-056-298",
  "collectorNumber": 56,
  "publicCode": "OGN-056/298",
  "name": "Adaptatron",
  "set": {
    "id": "OGN",
    "label": "Origins"
  },
  "classification": {
    "cardTypes": [
      {
        "id": "unit",
        "label": "Unit"
      }
    ],
    "superTypes": [],
    "tags": [
      "Mech",
      "Piltover"
    ]
  },
  "rarity": {
    "id": "uncommon",
    "label": "Uncommon"
  },
  "domains": [
    {
      "id": "calm",
      "label": "Calm"
    }
  ],
  "costs": {
    "energy": 4,
    "power": null,
    "additional": []
  },
  "rules": {
    "format": "plain_text",
    "text": "When I conquer, you may kill a gear. If you do, buff me. (If I don't have a buff, I get a +1 :rb_might: buff.)"
  }
}
```

### Output — `CardAst.json`

```json
{
  "schemaVersion": "1.1",
  "cardId": "ogn-056-298",
  "source": {
    "name": "Adaptatron",
    "rulesText": "When I conquer, you may kill a gear. If you do, buff me. (If I don't have a buff, I get a +1 :rb_might: buff.)"
  },
  "abilities": [
    {
      "abilityId": "ability-1",
      "nodeId": "a1",
      "nodeType": "TriggeredAbilityNode",
      "trigger": {
        "nodeId": "a1.n1",
        "nodeType": "EventExpressionNode",
        "event": {
          "rawText": "conquer",
          "normalizedText": "conquer",
          "symbolType": "event",
          "candidates": [
            "conquer"
          ]
        },
        "subject": {
          "nodeId": "a1.n2",
          "nodeType": "SelfReferenceNode",
          "rawText": "I",
          "sourceSpan": {
            "abilityIndex": 0,
            "sentenceIndex": 0,
            "startOffset": 5,
            "endOffset": 6,
            "rawText": "I"
          }
        },
        "arguments": [],
        "timingMarker": "when",
        "sourceSpan": {
          "abilityIndex": 0,
          "sentenceIndex": 0,
          "startOffset": 5,
          "endOffset": 14,
          "rawText": "I conquer"
        }
      },
      "interveningCondition": null,
      "body": {
        "nodeId": "a1.n3",
        "nodeType": "OptionalNode",
        "cost": {
          "nodeId": "a1.n3c",
          "nodeType": "CostExpressionNode",
          "items": [
            {
              "nodeId": "a1.n4",
              "nodeType": "ActionExpressionNode",
              "verb": {
                "rawText": "kill",
                "normalizedText": "kill",
                "symbolType": "effect",
                "candidates": [
                  "kill"
                ]
              },
              "arguments": [],
              "object": {
                "nodeId": "a1.n5",
                "nodeType": "SelectionExpressionNode",
                "determiner": "a",
                "entityTerms": [
                  {
                    "rawText": "gear",
                    "normalizedText": "gear",
                    "symbolType": "card_type",
                    "candidates": [
                      "gear"
                    ]
                  }
                ],
                "qualifiers": [],
                "quantity": null,
                "reference": null,
                "sourceSpan": {
                  "abilityIndex": 0,
                  "sentenceIndex": 0,
                  "startOffset": 29,
                  "endOffset": 35,
                  "rawText": "a gear"
                }
              },
              "sourceComplement": null,
              "destinationComplement": null,
              "duration": null,
              "resultBinding": null,
              "sourceSpan": {
                "abilityIndex": 0,
                "sentenceIndex": 0,
                "startOffset": 24,
                "endOffset": 35,
                "rawText": "kill a gear"
              }
            }
          ],
          "separator": "single",
          "sourceSpan": {
            "abilityIndex": 0,
            "sentenceIndex": 0,
            "startOffset": 24,
            "endOffset": 35,
            "rawText": "kill a gear"
          }
        },
        "body": {
          "nodeId": "a1.n3b",
          "nodeType": "SequenceNode",
          "children": [
            {
              "nodeId": "a1.n5c",
              "nodeType": "ConditionalNode",
              "condition": {
                "nodeId": "a1.n6",
                "nodeType": "CustomConditionNode",
                "rawText": "you do",
                "arguments": [],
                "negated": false,
                "sourceSpan": {
                  "abilityIndex": 0,
                  "sentenceIndex": 1,
                  "startOffset": 40,
                  "endOffset": 46,
                  "rawText": "you do"
                }
              },
              "then": {
                "nodeId": "a1.n7",
                "nodeType": "ActionExpressionNode",
                "verb": {
                  "rawText": "buff",
                  "normalizedText": "buff",
                  "symbolType": "effect",
                  "candidates": [
                    "buff"
                  ]
                },
                "arguments": [],
                "object": {
                  "nodeId": "a1.n8",
                  "nodeType": "SelfReferenceNode",
                  "rawText": "me",
                  "sourceSpan": {
                    "abilityIndex": 0,
                    "sentenceIndex": 1,
                    "startOffset": 53,
                    "endOffset": 55,
                    "rawText": "me"
                  }
                },
                "sourceComplement": null,
                "destinationComplement": null,
                "duration": null,
                "resultBinding": null,
                "sourceSpan": {
                  "abilityIndex": 0,
                  "sentenceIndex": 1,
                  "startOffset": 48,
                  "endOffset": 55,
                  "rawText": "buff me"
                }
              },
              "else": null,
              "sourceSpan": {
                "abilityIndex": 0,
                "sentenceIndex": 1,
                "startOffset": 37,
                "endOffset": 56,
                "rawText": "If you do, buff me."
              }
            }
          ],
          "sourceSpan": {
            "abilityIndex": 0,
            "sentenceIndex": 1,
            "startOffset": 37,
            "endOffset": 56,
            "rawText": "If you do, buff me."
          }
        },
        "sourceSpan": {
          "abilityIndex": 0,
          "sentenceIndex": 0,
          "startOffset": 16,
          "endOffset": 56,
          "rawText": "you may kill a gear. If you do, buff me."
        }
      },
      "sourceSpan": {
        "abilityIndex": 0,
        "sentenceIndex": 0,
        "startOffset": 0,
        "endOffset": 56,
        "rawText": "When I conquer, you may kill a gear. If you do, buff me."
      }
    }
  ],
  "diagnostics": []
}
```

## Example 5 — Against the Odds (`SFD-001/221`)

### Input — normalized card

```json
{
  "id": "sfd-001-221",
  "collectorNumber": 1,
  "publicCode": "SFD-001/221",
  "name": "Against the Odds",
  "set": {
    "id": "SFD",
    "label": "Spiritforged"
  },
  "classification": {
    "cardTypes": [
      {
        "id": "spell",
        "label": "Spell"
      }
    ],
    "superTypes": [],
    "tags": []
  },
  "rarity": {
    "id": "common",
    "label": "Common"
  },
  "domains": [
    {
      "id": "fury",
      "label": "Fury"
    }
  ],
  "costs": {
    "energy": 2,
    "power": null,
    "additional": []
  },
  "rules": {
    "format": "plain_text",
    "text": "[Reaction] (Play any time, even before spells and abilities resolve.)\nGive a friendly unit at a battlefield +2 :rb_might: this turn for each enemy unit there."
  }
}
```

### Output — `CardAst.json`

```json
{
  "schemaVersion": "1.1",
  "cardId": "sfd-001-221",
  "source": {
    "name": "Against the Odds",
    "rulesText": "[Reaction] (Play any time, even before spells and abilities resolve.)\nGive a friendly unit at a battlefield +2 :rb_might: this turn for each enemy unit there."
  },
  "abilities": [
    {
      "abilityId": "ability-1",
      "nodeId": "a1",
      "nodeType": "KeywordAbilityNode",
      "keyword": {
        "rawText": "[Reaction]",
        "normalizedText": "reaction",
        "symbolType": "keyword",
        "candidates": [
          "reaction"
        ]
      },
      "arguments": [],
      "reminderText": "Play any time, even before spells and abilities resolve.",
      "sourceSpan": {
        "abilityIndex": 0,
        "sentenceIndex": 0,
        "startOffset": 0,
        "endOffset": 69,
        "rawText": "[Reaction] (Play any time, even before spells and abilities resolve.)"
      }
    },
    {
      "abilityId": "ability-2",
      "nodeId": "a2",
      "nodeType": "SpellAbilityNode",
      "body": {
        "nodeId": "a2.n1",
        "nodeType": "ActionExpressionNode",
        "verb": {
          "rawText": "Give",
          "normalizedText": "give",
          "symbolType": "effect",
          "candidates": [
            "modify_stat"
          ]
        },
        "arguments": [
          {
            "name": "amount",
            "value": {
              "valueType": "binary_expression",
              "operator": "multiply",
              "left": {
                "valueType": "literal",
                "value": 2
              },
              "right": {
                "valueType": "count",
                "collection": {
                  "nodeId": "a2.n5",
                  "nodeType": "SelectionExpressionNode",
                  "determiner": "the",
                  "entityTerms": [
                    {
                      "rawText": "unit",
                      "normalizedText": "unit",
                      "symbolType": "card_type",
                      "candidates": [
                        "unit"
                      ]
                    }
                  ],
                  "qualifiers": [],
                  "quantity": null,
                  "reference": null,
                  "sourceSpan": {
                    "abilityIndex": 1,
                    "sentenceIndex": 0,
                    "startOffset": 141,
                    "endOffset": 157,
                    "rawText": "enemy unit there"
                  }
                }
              }
            }
          },
          {
            "name": "stat",
            "value": {
              "valueType": "literal",
              "value": ":rb_might:"
            }
          }
        ],
        "object": {
          "nodeId": "a2.n2",
          "nodeType": "SelectionExpressionNode",
          "determiner": "a",
          "entityTerms": [
            {
              "rawText": "unit",
              "normalizedText": "unit",
              "symbolType": "card_type",
              "candidates": [
                "unit"
              ]
            }
          ],
          "qualifiers": [],
          "quantity": null,
          "reference": null,
          "sourceSpan": {
            "abilityIndex": 1,
            "sentenceIndex": 0,
            "startOffset": 75,
            "endOffset": 107,
            "rawText": "a friendly unit at a battlefield"
          }
        },
        "sourceComplement": null,
        "destinationComplement": null,
        "duration": {
          "nodeId": "a2.n3",
          "nodeType": "DurationExpressionNode",
          "marker": "this_turn",
          "value": null,
          "condition": null,
          "event": null,
          "sourceSpan": {
            "abilityIndex": 1,
            "sentenceIndex": 0,
            "startOffset": 122,
            "endOffset": 131,
            "rawText": "this turn"
          }
        },
        "resultBinding": null,
        "sourceSpan": {
          "abilityIndex": 1,
          "sentenceIndex": 0,
          "startOffset": 70,
          "endOffset": 158,
          "rawText": "Give a friendly unit at a battlefield +2 :rb_might: this turn for each enemy unit there."
        }
      },
      "sourceSpan": {
        "abilityIndex": 1,
        "sentenceIndex": 0,
        "startOffset": 70,
        "endOffset": 158,
        "rawText": "Give a friendly unit at a battlefield +2 :rb_might: this turn for each enemy unit there."
      }
    }
  ],
  "diagnostics": []
}
```

## Example 6 — Ahri, Alluring (`OGN-066a/298`)

### Input — normalized card

```json
{
  "id": "ogn-066a-298",
  "collectorNumber": 66,
  "publicCode": "OGN-066a/298",
  "name": "Ahri, Alluring",
  "set": {
    "id": "OGN",
    "label": "Origins"
  },
  "classification": {
    "cardTypes": [
      {
        "id": "unit",
        "label": "Unit"
      }
    ],
    "superTypes": [
      {
        "id": "champion",
        "label": "Champion"
      }
    ],
    "tags": [
      "Ahri",
      "Ionia"
    ]
  },
  "rarity": {
    "id": "showcase",
    "label": "Showcase"
  },
  "domains": [
    {
      "id": "calm",
      "label": "Calm"
    }
  ],
  "costs": {
    "energy": 5,
    "power": 1,
    "additional": []
  },
  "rules": {
    "format": "plain_text",
    "text": "When I hold, you score 1 point."
  }
}
```

### Output — `CardAst.json`

```json
{
  "schemaVersion": "1.1",
  "cardId": "ogn-066a-298",
  "source": {
    "name": "Ahri, Alluring",
    "rulesText": "When I hold, you score 1 point."
  },
  "abilities": [
    {
      "abilityId": "ability-1",
      "nodeId": "a1",
      "nodeType": "TriggeredAbilityNode",
      "trigger": {
        "nodeId": "a1.n1",
        "nodeType": "EventExpressionNode",
        "event": {
          "rawText": "hold",
          "normalizedText": "hold",
          "symbolType": "event",
          "candidates": [
            "hold"
          ]
        },
        "subject": {
          "nodeId": "a1.n2",
          "nodeType": "SelfReferenceNode",
          "rawText": "I",
          "sourceSpan": {
            "abilityIndex": 0,
            "sentenceIndex": 0,
            "startOffset": 5,
            "endOffset": 6,
            "rawText": "I"
          }
        },
        "arguments": [],
        "timingMarker": "when",
        "sourceSpan": {
          "abilityIndex": 0,
          "sentenceIndex": 0,
          "startOffset": 5,
          "endOffset": 11,
          "rawText": "I hold"
        }
      },
      "interveningCondition": null,
      "body": {
        "nodeId": "a1.n3",
        "nodeType": "ActionExpressionNode",
        "verb": {
          "rawText": "score",
          "normalizedText": "score",
          "symbolType": "effect",
          "candidates": [
            "score_point"
          ]
        },
        "arguments": [
          {
            "name": "amount",
            "value": {
              "valueType": "literal",
              "value": 1
            }
          },
          {
            "name": "unit",
            "value": {
              "valueType": "literal",
              "value": "point"
            }
          }
        ],
        "object": {
          "nodeId": "a1.n4",
          "nodeType": "PlayerReferenceNode",
          "rawText": "you",
          "relation": "you",
          "sourceSpan": {
            "abilityIndex": 0,
            "sentenceIndex": 0,
            "startOffset": 13,
            "endOffset": 16,
            "rawText": "you"
          }
        },
        "sourceComplement": null,
        "destinationComplement": null,
        "duration": null,
        "resultBinding": null,
        "sourceSpan": {
          "abilityIndex": 0,
          "sentenceIndex": 0,
          "startOffset": 13,
          "endOffset": 30,
          "rawText": "you score 1 point"
        }
      },
      "sourceSpan": {
        "abilityIndex": 0,
        "sentenceIndex": 0,
        "startOffset": 0,
        "endOffset": 31,
        "rawText": "When I hold, you score 1 point."
      }
    }
  ],
  "diagnostics": []
}
```

## Example 7 — Ahri, Alluring (`OGN-066/298`)

### Input — normalized card

```json
{
  "id": "ogn-066-298",
  "collectorNumber": 66,
  "publicCode": "OGN-066/298",
  "name": "Ahri, Alluring",
  "set": {
    "id": "OGN",
    "label": "Origins"
  },
  "classification": {
    "cardTypes": [
      {
        "id": "unit",
        "label": "Unit"
      }
    ],
    "superTypes": [
      {
        "id": "champion",
        "label": "Champion"
      }
    ],
    "tags": [
      "Ahri",
      "Ionia"
    ]
  },
  "rarity": {
    "id": "rare",
    "label": "Rare"
  },
  "domains": [
    {
      "id": "calm",
      "label": "Calm"
    }
  ],
  "costs": {
    "energy": 5,
    "power": 1,
    "additional": []
  },
  "rules": {
    "format": "plain_text",
    "text": "When I hold, you score 1 point."
  }
}
```

### Output — `CardAst.json`

```json
{
  "schemaVersion": "1.1",
  "cardId": "ogn-066-298",
  "source": {
    "name": "Ahri, Alluring",
    "rulesText": "When I hold, you score 1 point."
  },
  "abilities": [
    {
      "abilityId": "ability-1",
      "nodeId": "a1",
      "nodeType": "TriggeredAbilityNode",
      "trigger": {
        "nodeId": "a1.n1",
        "nodeType": "EventExpressionNode",
        "event": {
          "rawText": "hold",
          "normalizedText": "hold",
          "symbolType": "event",
          "candidates": [
            "hold"
          ]
        },
        "subject": {
          "nodeId": "a1.n2",
          "nodeType": "SelfReferenceNode",
          "rawText": "I",
          "sourceSpan": {
            "abilityIndex": 0,
            "sentenceIndex": 0,
            "startOffset": 5,
            "endOffset": 6,
            "rawText": "I"
          }
        },
        "arguments": [],
        "timingMarker": "when",
        "sourceSpan": {
          "abilityIndex": 0,
          "sentenceIndex": 0,
          "startOffset": 5,
          "endOffset": 11,
          "rawText": "I hold"
        }
      },
      "interveningCondition": null,
      "body": {
        "nodeId": "a1.n3",
        "nodeType": "ActionExpressionNode",
        "verb": {
          "rawText": "score",
          "normalizedText": "score",
          "symbolType": "effect",
          "candidates": [
            "score_point"
          ]
        },
        "arguments": [
          {
            "name": "amount",
            "value": {
              "valueType": "literal",
              "value": 1
            }
          },
          {
            "name": "unit",
            "value": {
              "valueType": "literal",
              "value": "point"
            }
          }
        ],
        "object": {
          "nodeId": "a1.n4",
          "nodeType": "PlayerReferenceNode",
          "rawText": "you",
          "relation": "you",
          "sourceSpan": {
            "abilityIndex": 0,
            "sentenceIndex": 0,
            "startOffset": 13,
            "endOffset": 16,
            "rawText": "you"
          }
        },
        "sourceComplement": null,
        "destinationComplement": null,
        "duration": null,
        "resultBinding": null,
        "sourceSpan": {
          "abilityIndex": 0,
          "sentenceIndex": 0,
          "startOffset": 13,
          "endOffset": 30,
          "rawText": "you score 1 point"
        }
      },
      "sourceSpan": {
        "abilityIndex": 0,
        "sentenceIndex": 0,
        "startOffset": 0,
        "endOffset": 31,
        "rawText": "When I hold, you score 1 point."
      }
    }
  ],
  "diagnostics": []
}
```

## Example 8 — Ahri, Inquisitive (`SFD-227*/221`)

### Input — normalized card

```json
{
  "id": "sfd-227-star-221",
  "collectorNumber": 227,
  "publicCode": "SFD-227*/221",
  "name": "Ahri, Inquisitive",
  "set": {
    "id": "SFD",
    "label": "Spiritforged"
  },
  "classification": {
    "cardTypes": [
      {
        "id": "unit",
        "label": "Unit"
      }
    ],
    "superTypes": [
      {
        "id": "champion",
        "label": "Champion"
      }
    ],
    "tags": [
      "Ahri"
    ]
  },
  "rarity": {
    "id": "showcase",
    "label": "Showcase"
  },
  "domains": [
    {
      "id": "mind",
      "label": "Mind"
    }
  ],
  "costs": {
    "energy": 3,
    "power": 1,
    "additional": []
  },
  "rules": {
    "format": "plain_text",
    "text": "When I attack or defend, give an enemy unit here -2 :rb_might: this turn, to a minimum of 1 :rb_might:."
  }
}
```

### Output — `CardAst.json`

```json
{
    "schemaVersion": "1.2",
    "cardId": "sfd-227-star-221",
    "source": {
        "name": "Ahri, Inquisitive",
        "rulesText": "When I attack or defend, give an enemy unit here -2 :rb_might: this turn, to a minimum of 1 :rb_might:."
    },
    "abilities": [
        {
            "abilityId": "ability-1",
            "nodeId": "a1",
            "nodeType": "TriggeredAbilityNode",
            "trigger": {
                "nodeId": "a1.n1",
                "nodeType": "EventExpressionNode",
                "event": {
                    "rawText": "attack or defend",
                    "normalizedText": "attack or defend",
                    "symbolType": "event",
                    "candidates": [
                        "attack",
                        "defend"
                    ]
                },
                "subject": {
                    "nodeId": "a1.n2",
                    "nodeType": "SelfReferenceNode",
                    "rawText": "I",
                    "sourceSpan": {
                        "abilityIndex": 0,
                        "sentenceIndex": 0,
                        "startOffset": 5,
                        "endOffset": 6,
                        "rawText": "I"
                    }
                },
                "arguments": [],
                "timingMarker": "when",
                "sourceSpan": {
                    "abilityIndex": 0,
                    "sentenceIndex": 0,
                    "startOffset": 5,
                    "endOffset": 23,
                    "rawText": "I attack or defend"
                }
            },
            "interveningCondition": null,
            "body": {
                "nodeId": "a1.n3",
                "nodeType": "ActionExpressionNode",
                "verb": {
                    "rawText": "give",
                    "normalizedText": "give",
                    "symbolType": "effect",
                    "candidates": [
                        "modify_stat"
                    ]
                },
                "arguments": [
                    {
                        "name": "amount",
                        "value": {
                            "valueType": "literal",
                            "value": -2
                        }
                    },
                    {
                        "name": "stat",
                        "value": {
                            "valueType": "literal",
                            "value": ":rb_might:"
                        }
                    },
                    {
                        "name": "minimum",
                        "value": {
                            "valueType": "literal",
                            "value": 1
                        }
                    }
                ],
                "object": {
                    "nodeId": "a1.n4",
                    "nodeType": "SelectionExpressionNode",
                    "determiner": "an",
                    "entityTerms": [
                        {
                            "rawText": "unit",
                            "normalizedText": "unit",
                            "symbolType": "card_type",
                            "candidates": [
                                "unit"
                            ]
                        }
                    ],
                    "qualifiers": [],
                    "quantity": null,
                    "reference": null,
                    "sourceSpan": {
                        "abilityIndex": 0,
                        "sentenceIndex": 0,
                        "startOffset": 30,
                        "endOffset": 48,
                        "rawText": "an enemy unit here"
                    }
                },
                "sourceComplement": null,
                "destinationComplement": null,
                "duration": {
                    "nodeId": "a1.n5",
                    "nodeType": "DurationExpressionNode",
                    "marker": "this_turn",
                    "value": null,
                    "condition": null,
                    "event": null,
                    "sourceSpan": {
                        "abilityIndex": 0,
                        "sentenceIndex": 0,
                        "startOffset": 63,
                        "endOffset": 72,
                        "rawText": "this turn"
                    }
                },
                "resultBinding": null,
                "sourceSpan": {
                    "abilityIndex": 0,
                    "sentenceIndex": 0,
                    "startOffset": 25,
                    "endOffset": 102,
                    "rawText": "give an enemy unit here -2 :rb_might: this turn, to a minimum of 1 :rb_might:"
                }
            },
            "sourceSpan": {
                "abilityIndex": 0,
                "sentenceIndex": 0,
                "startOffset": 0,
                "endOffset": 103,
                "rawText": "When I attack or defend, give an enemy unit here -2 :rb_might: this turn, to a minimum of 1 :rb_might:."
            }
        }
    ],
    "diagnostics": []
}
```

## Example 9 — Ahri, Inquisitive (`OGN-119/298`)

### Input — normalized card

```json
{
  "id": "ogn-119-298",
  "collectorNumber": 119,
  "publicCode": "OGN-119/298",
  "name": "Ahri, Inquisitive",
  "set": {
    "id": "OGN",
    "label": "Origins"
  },
  "classification": {
    "cardTypes": [
      {
        "id": "unit",
        "label": "Unit"
      }
    ],
    "superTypes": [
      {
        "id": "champion",
        "label": "Champion"
      }
    ],
    "tags": [
      "Ahri",
      "Ionia"
    ]
  },
  "rarity": {
    "id": "epic",
    "label": "Epic"
  },
  "domains": [
    {
      "id": "mind",
      "label": "Mind"
    }
  ],
  "costs": {
    "energy": 3,
    "power": 1,
    "additional": []
  },
  "rules": {
    "format": "plain_text",
    "text": "When I attack or defend, give an enemy unit here -2 :rb_might: this turn, to a minimum of 1 :rb_might:."
  }
}
```

### Output — `CardAst.json`

```json
{
  "schemaVersion": "1.1",
  "cardId": "ogn-119-298",
  "source": {
    "name": "Ahri, Inquisitive",
    "rulesText": "When I attack or defend, give an enemy unit here -2 :rb_might: this turn, to a minimum of 1 :rb_might:."
  },
  "abilities": [
    {
      "abilityId": "ability-1",
      "nodeId": "a1",
      "nodeType": "TriggeredAbilityNode",
      "trigger": {
        "nodeId": "a1.n1",
        "nodeType": "EventExpressionNode",
        "event": {
          "rawText": "attack or defend",
          "normalizedText": "attack or defend",
          "symbolType": "event",
          "candidates": [
            "attack",
            "defend"
          ]
        },
        "subject": {
          "nodeId": "a1.n2",
          "nodeType": "SelfReferenceNode",
          "rawText": "I",
          "sourceSpan": {
            "abilityIndex": 0,
            "sentenceIndex": 0,
            "startOffset": 5,
            "endOffset": 6,
            "rawText": "I"
          }
        },
        "arguments": [],
        "timingMarker": "when",
        "sourceSpan": {
          "abilityIndex": 0,
          "sentenceIndex": 0,
          "startOffset": 5,
          "endOffset": 23,
          "rawText": "I attack or defend"
        }
      },
      "interveningCondition": null,
      "body": {
        "nodeId": "a1.n3",
        "nodeType": "ActionExpressionNode",
        "verb": {
          "rawText": "give",
          "normalizedText": "give",
          "symbolType": "effect",
          "candidates": [
            "modify_stat"
          ]
        },
        "arguments": [
          {
            "name": "amount",
            "value": {
              "valueType": "literal",
              "value": -2
            }
          },
          {
            "name": "stat",
            "value": {
              "valueType": "literal",
              "value": ":rb_might:"
            }
          },
          {
            "name": "minimum",
            "value": {
              "valueType": "literal",
              "value": 1
            }
          }
        ],
        "object": {
          "nodeId": "a1.n4",
          "nodeType": "SelectionExpressionNode",
          "determiner": "an",
          "entityTerms": [
            {
              "rawText": "unit",
              "normalizedText": "unit",
              "symbolType": "card_type",
              "candidates": [
                "unit"
              ]
            }
          ],
          "qualifiers": [],
          "quantity": null,
          "reference": null,
          "sourceSpan": {
            "abilityIndex": 0,
            "sentenceIndex": 0,
            "startOffset": 30,
            "endOffset": 48,
            "rawText": "an enemy unit here"
          }
        },
        "sourceComplement": null,
        "destinationComplement": null,
        "duration": {
          "nodeId": "a1.n5",
          "nodeType": "DurationExpressionNode",
          "marker": "this_turn",
          "value": null,
          "condition": null,
          "event": null,
          "sourceSpan": {
            "abilityIndex": 0,
            "sentenceIndex": 0,
            "startOffset": 63,
            "endOffset": 72,
            "rawText": "this turn"
          }
        },
        "resultBinding": null,
        "sourceSpan": {
          "abilityIndex": 0,
          "sentenceIndex": 0,
          "startOffset": 25,
          "endOffset": 102,
          "rawText": "give an enemy unit here -2 :rb_might: this turn, to a minimum of 1 :rb_might:"
        }
      },
      "sourceSpan": {
        "abilityIndex": 0,
        "sentenceIndex": 0,
        "startOffset": 0,
        "endOffset": 103,
        "rawText": "When I attack or defend, give an enemy unit here -2 :rb_might: this turn, to a minimum of 1 :rb_might:."
      }
    }
  ],
  "diagnostics": []
}
```

## Example 10 — Ahri, Inquisitive (`OGN-119a/298`)

### Input — normalized card

```json
{
  "id": "ogn-119a-298",
  "collectorNumber": 119,
  "publicCode": "OGN-119a/298",
  "name": "Ahri, Inquisitive",
  "set": {
    "id": "OGN",
    "label": "Origins"
  },
  "classification": {
    "cardTypes": [
      {
        "id": "unit",
        "label": "Unit"
      }
    ],
    "superTypes": [
      {
        "id": "champion",
        "label": "Champion"
      }
    ],
    "tags": [
      "Ahri",
      "Ionia"
    ]
  },
  "rarity": {
    "id": "showcase",
    "label": "Showcase"
  },
  "domains": [
    {
      "id": "mind",
      "label": "Mind"
    }
  ],
  "costs": {
    "energy": 3,
    "power": 1,
    "additional": []
  },
  "rules": {
    "format": "plain_text",
    "text": "When I attack or defend, give an enemy unit here -2 :rb_might: this turn, to a minimum of 1 :rb_might:."
  }
}
```

### Output — `CardAst.json`

```json
{
  "schemaVersion": "1.1",
  "cardId": "ogn-119a-298",
  "source": {
    "name": "Ahri, Inquisitive",
    "rulesText": "When I attack or defend, give an enemy unit here -2 :rb_might: this turn, to a minimum of 1 :rb_might:."
  },
  "abilities": [
    {
      "abilityId": "ability-1",
      "nodeId": "a1",
      "nodeType": "TriggeredAbilityNode",
      "trigger": {
        "nodeId": "a1.n1",
        "nodeType": "EventExpressionNode",
        "event": {
          "rawText": "attack or defend",
          "normalizedText": "attack or defend",
          "symbolType": "event",
          "candidates": [
            "attack",
            "defend"
          ]
        },
        "subject": {
          "nodeId": "a1.n2",
          "nodeType": "SelfReferenceNode",
          "rawText": "I",
          "sourceSpan": {
            "abilityIndex": 0,
            "sentenceIndex": 0,
            "startOffset": 5,
            "endOffset": 6,
            "rawText": "I"
          }
        },
        "arguments": [],
        "timingMarker": "when",
        "sourceSpan": {
          "abilityIndex": 0,
          "sentenceIndex": 0,
          "startOffset": 5,
          "endOffset": 23,
          "rawText": "I attack or defend"
        }
      },
      "interveningCondition": null,
      "body": {
        "nodeId": "a1.n3",
        "nodeType": "ActionExpressionNode",
        "verb": {
          "rawText": "give",
          "normalizedText": "give",
          "symbolType": "effect",
          "candidates": [
            "modify_stat"
          ]
        },
        "arguments": [
          {
            "name": "amount",
            "value": {
              "valueType": "literal",
              "value": -2
            }
          },
          {
            "name": "stat",
            "value": {
              "valueType": "literal",
              "value": ":rb_might:"
            }
          },
          {
            "name": "minimum",
            "value": {
              "valueType": "literal",
              "value": 1
            }
          }
        ],
        "object": {
          "nodeId": "a1.n4",
          "nodeType": "SelectionExpressionNode",
          "determiner": "an",
          "entityTerms": [
            {
              "rawText": "unit",
              "normalizedText": "unit",
              "symbolType": "card_type",
              "candidates": [
                "unit"
              ]
            }
          ],
          "qualifiers": [],
          "quantity": null,
          "reference": null,
          "sourceSpan": {
            "abilityIndex": 0,
            "sentenceIndex": 0,
            "startOffset": 30,
            "endOffset": 48,
            "rawText": "an enemy unit here"
          }
        },
        "sourceComplement": null,
        "destinationComplement": null,
        "duration": {
          "nodeId": "a1.n5",
          "nodeType": "DurationExpressionNode",
          "marker": "this_turn",
          "value": null,
          "condition": null,
          "event": null,
          "sourceSpan": {
            "abilityIndex": 0,
            "sentenceIndex": 0,
            "startOffset": 63,
            "endOffset": 72,
            "rawText": "this turn"
          }
        },
        "resultBinding": null,
        "sourceSpan": {
          "abilityIndex": 0,
          "sentenceIndex": 0,
          "startOffset": 25,
          "endOffset": 102,
          "rawText": "give an enemy unit here -2 :rb_might: this turn, to a minimum of 1 :rb_might:"
        }
      },
      "sourceSpan": {
        "abilityIndex": 0,
        "sentenceIndex": 0,
        "startOffset": 0,
        "endOffset": 103,
        "rawText": "When I attack or defend, give an enemy unit here -2 :rb_might: this turn, to a minimum of 1 :rb_might:."
      }
    }
  ],
  "diagnostics": []
}
```

