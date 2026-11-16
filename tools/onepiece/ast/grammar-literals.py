#!/usr/bin/env python3
"""The guard of one-piece E4/1.4.1: no printed word of a language is written in the grammar stages (one-piece E4/2.4 added `Ast/Instruction/`, E4/3.1 `Ast/Assembly/` and `Ast/`).

Every string literal of `Ast/Lexing/`, `Ast/Segmentation/`, `Ast/Selector/`, `Ast/Instruction/`, `Ast/Assembly/` and `Ast/` itself (docblocks and comments excluded) is
compared, case folded, with every form of every `lexicon.{language}.json` and with every word of those forms. A literal
that is a form or a word of one is listed, with what it also is: an IDENTIFIER of a dictionary (`then`, the id of the
connector whose form is « Then, »), a dictionary, fold or variable name, a property name or an enum value of a schema
of `Resources/Schema/` (`start`, `negated`, `any`), or nothing — the last is a printed word written in a class, the
defect this guard exists for. Exit status 1 when one is found.

    python3 tools/onepiece/ast/grammar-literals.py
"""
import glob
import json
import re
import sys

PLUGIN = 'src/Plugin/OnePieceCardGame/'
STAGES = ['Ast/Lexing/', 'Ast/Segmentation/', 'Ast/Selector/', 'Ast/Instruction/', 'Ast/Assembly/', 'Ast/']
LITERAL = re.compile(r"'((?:[^'\\\n]|\\.)*)'|\"((?:[^\"\\\n]|\\.)*)\"")


def code_of(path):
    text = open(path, encoding='utf-8').read()
    text = re.sub(r'/\*.*?\*/', '', text, flags=re.S)
    return '\n'.join(line.split('//')[0] if '//' in line and "'" not in line.split('//')[0][-1:] else line
                     for line in text.splitlines())


forms, words = set(), set()
for lexicon in glob.glob(PLUGIN + 'Resources/Dictionary/lexicon.*.json'):
    for entry in json.load(open(lexicon, encoding='utf-8'))['entries']:
        for form in entry['forms']:
            forms.add(form['form'].casefold())
            for word in re.split(r'[\s{}]+', form['form']):
                if re.search(r'[^\W\d_]', word):
                    words.add(word.casefold())

identifiers, names = set(), set()
for dictionary in glob.glob(PLUGIN + 'Resources/Dictionary/*.json'):
    names.add(dictionary.rsplit('/', 1)[1][:-5])
    for value in json.load(open(dictionary, encoding='utf-8')).values():
        for item in value if isinstance(value, list) else []:
            if isinstance(item, dict) and 'id' in item:
                identifiers.add(item['id'])
fields = set()


def walk(node):
    if isinstance(node, dict):
        fields.update(node.get('properties', {}).keys())
        fields.update(value for value in node.get('enum', []) if isinstance(value, str))
        for value in node.values():
            walk(value)
    elif isinstance(node, list):
        for value in node:
            walk(value)


for schema in glob.glob(PLUGIN + 'Resources/Schema/*.schema.json'):
    walk(json.load(open(schema, encoding='utf-8')))
for lexicon in glob.glob(PLUGIN + 'Resources/Dictionary/lexicon.*.json'):
    document = json.load(open(lexicon, encoding='utf-8'))
    names.update(fold['id'] for fold in document.get('folds', []))
    names.update(document.get('variables', {}).keys())

found = []
literals = 0
for stage in STAGES:
    for path in sorted(glob.glob(PLUGIN + stage + '*.php')):
        for match in LITERAL.finditer(code_of(path)):
            literal = match.group(1) if match.group(1) is not None else match.group(2)
            literals += 1
            folded = literal.casefold()
            if folded in forms or folded in words:
                kind = ('identifier' if literal in identifiers else 'name' if literal in names
                        else 'schema field or value' if literal in fields else 'PRINTED WORD')
                found.append((path[len(PLUGIN):], literal, kind))

print(f'{literals} string literals in {", ".join(STAGES)}; {len(forms)} forms and {len(words)} words of the lexicons.')
for path, literal, kind in sorted(set(found)):
    print(f'  {path}: \'{literal}\' — {kind}')
printed = [f for f in found if f[2] == 'PRINTED WORD']
print(f'{len(printed)} printed word(s) written in a class.')
sys.exit(1 if printed else 0)
