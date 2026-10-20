#!/usr/bin/env python3
"""Fabrique LA SOURCE UNIQUE du livre à partir d'une extraction page par page du PDF.

Ce script n'est utilisé qu'UNE fois (ou à chaque nouvelle édition du PDF) : il produit
`document/MathematicsOfWinningPositions_en_EN.md`. Tout ce qui suit (découpe, index) lit cette
source et ne la réécrit jamais — même principe que le règlement.

Entrée : un dossier de fichiers `p001.txt … p113.txt` obtenus avec
    pdftotext -f N -l N livre.pdf pNNN.txt          (sans -layout)

Ce que le script FAIT, et seulement cela :
  - pose un marqueur `<!-- p. N -->` au début de chaque page (n° imprimé = n° de page PDF) ;
  - retire le numéro de page imprimé en fin de page (il est porté par le marqueur) ;
  - réduit les suites de lignes vides à une seule ;
  - transforme les titres en titres Markdown : `## NN. Titre` pour une UNITÉ (un fichier),
    `### X.Y Titre` pour une section numérotée à l'intérieur d'une unité ;
  - marque `<!-- formules : … -->` les pages où l'extraction des formules est probablement
    dégradée, pour qu'on aille voir le PDF ;
  - remplace la page 9 par une retranscription à la main (sa couche de texte est dupliquée).
Il ne reformule rien et ne recoupe aucune ligne.
"""
import re
import sys

# (identifiant, première page, dernière page, titre de l'unité)
UNITS = [
    ('00', 1, 3, 'Front matter'),
    ('01', 4, 8, 'Introduction'),
    ('02', 9, 9, 'Model assumptions and scope'),
    ('03', 10, 17, 'Chapter 1. Strategic States'),
    ('04', 18, 23, 'Chapter 2. Optimization'),
    ('05', 24, 30, 'Chapter 3. Resource Conversion'),
    ('06', 31, 47, 'Chapter 4. Information'),
    ('07', 48, 57, 'Chapter 5. Pressure'),
    ('08', 58, 66, 'Chapter 6. Matchups'),
    ('09', 67, 75, 'Chapter 7. Building Better Models'),
    ('10', 76, 84, 'Chapter 8. Using the Framework'),
    ('11', 85, 97, 'Chapter 9. Practical Review Framework'),
    ('12', 98, 103, 'Section 9.17. Terminal-State Priority (Utrecht case study)'),
    ('13', 104, 105, 'Case-study decklists'),
    ('14', 106, 107, 'Glossary of core terms'),
    ('15', 108, 108, 'Strategic Review Worksheet'),
    ('16', 109, 109, 'Limitations and validation boundaries'),
    ('17', 110, 111, 'Conclusion'),
    ('18', 112, 113, 'Bibliography'),
]

SECTION = re.compile(r'^(\d)\.(\d{1,2})\.? +([A-Z].*)$')
MATH = re.compile(r'[∈∑⌈⌉γφθεΔ]|\b[A-Z]\w?\(.*\)\s*[=—–-]\s|MV|EVSI|\bmax\b.*\bE\b')

PAGE_9 = """\
This book is a competitive strategy monograph, not a solved mathematical
model of Riftbound. Its mathematics disciplines comparisons under uncer-
tainty; it does not convert strategic judgment into objective measurement.
What the state notation suppresses
When an action leads from S to a successor state, the notation abbreviates
your action, realistic opponent responses, hidden cards and draws, and the
transition rules. A fuller expression is:
V_D(S) = max_{a ∈ A(S)} E_{h,b} [ r_D(S,a,b) + γ V_D(T(S,a,b,h)) ] .
Formula legend.
V_D(S)    Deck-relative value of the current Strategic State.
a ∈ A(S)    One candidate action from the meaningful actions available.
b    A realistic opponent response.
h    Hidden or random information, including hands and future draws.
r_D(S,a,b)    Immediate strategic gain or cost created by the exchange.
T(S,a,b,h)    State reached after the action, response and hidden outcome.
γ    Weight placed on continuation value.
The shorter notation used later preserves readability; it does not remove the
opponent from the model.
Comparative, not calibrated
Values, costs and gains are deck-relative estimates. Their ordering matters
more than exact numbers. Saying Line A has greater expected value means
that, under the current matchup model and continuation range, it is believed
to create the better distribution of futures. It does not claim a measured
percentage without external testing.
Dependence on the player model
Every conclusion depends on matchup knowledge, continuation ranges,
card interactions, opponent incentives and the deck's objective. Precise
notation cannot rescue an incorrect range or a false assumption about the
opponent's plan."""
PAGE_9 += """
How to use the framework
State the candidate lines and assumed responses, identify the component
carrying the verdict, and record what evidence would reverse the conclusion.
The framework is most useful when it turns disagreement into a testable
question."""


def page_lines(directory: str, number: int) -> list[str]:
    if number == 9:
        return ['<!-- retranscrite à la main depuis le PDF : la couche de texte de cette page est '
                'dupliquée et ses formules illisibles -->'] + PAGE_9.split('\n')
    with open(f'{directory}/p{number:03d}.txt', encoding='utf-8') as handle:
        lines = [line.rstrip() for line in handle.read().replace('\f', '').split('\n')]
    while lines and not lines[-1].strip():
        lines.pop()
    if lines and lines[-1].strip() == str(number):
        lines.pop()
    return lines


def build(directory: str) -> str:
    out: list[str] = []
    flagged: list[int] = []
    for ident, first, last, title in UNITS:
        out.append(f'## {ident}. {title}')
        out.append('')
        for number in range(first, last + 1):
            lines = page_lines(directory, number)
            out.append(f'<!-- p. {number} -->')

            # Le titre d'unité est déjà dans le `##` : on retire sa ligne d'origine.
            if number == first and ident not in ('00', '13'):
                lines = drop_title(lines, ident)
            if number == first and ident == '13':
                pass  # « Case-study decklist: … » est un titre de page, on le garde tel quel.

            math = False
            for line in lines:
                match = SECTION.match(line)
                if match and ident not in ('00', '12', '13', '14', '15', '16', '17', '18') \
                        and number != 9:
                    out.append(f'### {line}')
                    continue
                if MATH.search(line):
                    math = True
                out.append(line)
            if math and number != 9:
                flagged.append(number)
                out.append('<!-- formules : extraction possiblement dégradée, voir le PDF -->')
            out.append('')

    text = '\n'.join(out)
    text = re.sub(r'\n{3,}', '\n\n', text).rstrip('\n') + '\n'
    # Un titre de section coupé en deux lignes par la mise en page (9.7) est recollé.
    text = re.sub(r'^(### \d\.\d+\.? [^\n]* and)\n\n?([a-z][^\n]*)$', r'\1 \2', text, flags=re.M)
    sys.stderr.write(f'pages avec formules signalées : {flagged}\n')
    return text


def drop_title(lines: list[str], ident: str) -> list[str]:
    """Retire les 1 à 4 premières lignes qui ne font que répéter le titre de l'unité."""
    if ident in ('03', '04', '05', '06', '07', '08', '09', '10', '11'):
        # « CHAPTER n » puis le titre, parfois séparés par une ligne vide.
        assert lines[0].startswith('CHAPTER'), lines[:2]
        rest = lines[1:]
        while rest and not rest[0].strip():
            rest = rest[1:]
        return rest[1:]
    if ident == '12':
        return lines[1:]               # « 9.17 Terminal-State Priority »
    return lines[1:]                   # Introduction, Glossary, Worksheet, etc.


if __name__ == '__main__':
    sys.stdout.write(build(sys.argv[1]))
