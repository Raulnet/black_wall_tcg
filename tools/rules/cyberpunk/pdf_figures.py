"""Le texte alternatif des Figure d'un PDF balisé, lu dans le PDF lui-même, dans l'ordre de son arbre.

Les deux convertisseurs de ce plugin (`convert-rulebook.py`, `convert-faq.py`) prennent la STRUCTURE
et le TEXTE de l'arbre balisé dans `pdfinfo -struct-text`, et le TEXTE ALTERNATIF de chaque icône
ici : la forme qu'une version de poppler donne à une `Figure` (`Figure ["BLOCKER"]` ou `Figure` nu)
ne décide donc plus de ce que le document converti porte.

**L'appariement est structurel** : `figure_alts` parcourt l'arbre depuis `/StructTreeRoot`, en
profondeur et dans l'ordre de chaque `/K` — l'ordre dans lequel `pdfinfo -struct-text` imprime le
même arbre —, et `with_alts` pose la n-ième valeur sur la n-ième ligne `Figure`. Un nombre de
`Figure` différent des deux côtés, ou un texte que poppler imprime encore et qui diffère de celui
du PDF, FAIT ÉCHOUER la conversion : une icône perdue ou décalée ne s'écrit jamais en silence.

**Ce qui est lu, et rien de plus** — un lecteur des PDF que Skia imprime, pas un parseur PDF :

- une table `xref` classique (`startxref` → `xref`), des objets HORS flux ;
- une chaîne littérale avec ses échappements (`\\n`, `\\(`, `\\ddd`, la coupure `\\` + fin de ligne),
  une chaîne hexadécimale ; un texte UTF-16BE avec sa marque `FE FF`, ou en ASCII.

Ce qui ne l'est pas ÉCHOUE en le nommant : une table de références en flux (`/XRefStm`, PDF 1.5),
une mise à jour incrémentale (`/Prev`), un objet introuvable ou dans un flux d'objets, une chaîne
d'un octet hors ASCII sans marque UTF-16 (le PDFDocEncoding n'est pas décodé : il serait deviné).

Une `Figure` sans `/Alt` rend `None`, et sa ligne reste `Figure` nu, que les convertisseurs ne
lisent pas comme une icône.

**N'importe rien d'un autre plugin** ([ADR 0064]).

[ADR 0064]: ../../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md
"""
import re

FIGURE_LINE = re.compile(r'^(\s*)Figure(?: \["(.*)"\])?$')
WHITESPACE = b' \t\r\n\f\0'
DELIMITERS = b'()<>[]{}/%'


class FigureAltError(ValueError):
    """Le texte alternatif d'une Figure ne se lit pas, ou ne s'apparie pas : la conversion s'arrête."""


class Ref:
    __slots__ = ('number',)

    def __init__(self, number: int):
        self.number = number


class Name(str):
    """Un nom PDF (`/Figure`), distinct d'une chaîne."""


class _Parser:
    """Les objets d'un dictionnaire PDF : dictionnaire, tableau, nom, nombre, référence, chaîne."""

    def __init__(self, data: bytes, position: int):
        self.data = data
        self.position = position

    def skip(self) -> None:
        data = self.data
        while self.position < len(data):
            char = data[self.position]
            if char in WHITESPACE:
                self.position += 1
            elif char == ord('%'):
                while self.position < len(data) and data[self.position] not in b'\r\n':
                    self.position += 1
            else:
                return

    def token(self) -> bytes:
        self.skip()
        start = self.position
        while self.position < len(self.data) and self.data[self.position] not in WHITESPACE + DELIMITERS:
            self.position += 1

        return self.data[start:self.position]

    def value(self):
        self.skip()
        data, start = self.data, self.position
        if data.startswith(b'<<', start):
            return self.dictionary()
        if data.startswith(b'<', start):
            end = data.index(b'>', start)
            self.position = end + 1
            hexa = re.sub(rb'\s+', b'', data[start + 1:end])
            return bytes.fromhex((hexa + b'0' * (len(hexa) % 2)).decode('ascii'))
        if data.startswith(b'(', start):
            return self.literal()
        if data.startswith(b'[', start):
            self.position += 1
            items = []
            while True:
                self.skip()
                if self.data.startswith(b']', self.position):
                    self.position += 1
                    return items
                items.append(self.value())
        if data.startswith(b'/', start):
            self.position += 1
            return Name(self.token().decode('latin-1'))
        word = self.token()
        if re.fullmatch(rb'\d+', word):
            # `12 0 R` : une référence ; sinon un entier (un MCID dans un `/K`).
            save = self.position
            generation = self.token()
            if re.fullmatch(rb'\d+', generation) and self.token() == b'R':
                return Ref(int(word))
            self.position = save
            return int(word)
        if not word:
            raise FigureAltError(f'octet illisible à la position {start}')

        return word.decode('latin-1')

    def dictionary(self) -> dict:
        self.position += 2
        out = {}
        while True:
            self.skip()
            if self.data.startswith(b'>>', self.position):
                self.position += 2
                return out
            key = self.value()
            if not isinstance(key, Name):
                raise FigureAltError(f'clef de dictionnaire illisible à la position {self.position}')
            out[str(key)] = self.value()

    def literal(self) -> bytes:
        data = self.data
        self.position += 1
        out = bytearray()
        depth = 1
        escapes = {ord('n'): b'\n', ord('r'): b'\r', ord('t'): b'\t', ord('b'): b'\b', ord('f'): b'\f',
                   ord('('): b'(', ord(')'): b')', ord('\\'): b'\\'}
        while True:
            char = data[self.position]
            self.position += 1
            if char == ord('\\'):
                nxt = data[self.position]
                self.position += 1
                if nxt in escapes:
                    out += escapes[nxt]
                elif nxt in b'01234567':
                    digits = bytes([nxt])
                    while len(digits) < 3 and data[self.position] in b'01234567':
                        digits += bytes([data[self.position]])
                        self.position += 1
                    out.append(int(digits, 8) & 0xFF)
                elif nxt == ord('\r'):
                    if data[self.position] == ord('\n'):
                        self.position += 1
                elif nxt != ord('\n'):
                    out.append(nxt)
                continue
            if char == ord('('):
                depth += 1
            elif char == ord(')'):
                depth -= 1
                if depth == 0:
                    return bytes(out)
            out.append(char)


def _offsets(data: bytes) -> dict[int, int]:
    """Le décalage de chaque objet en service, lu dans la table `xref` classique."""
    found = data.rfind(b'startxref')
    if found < 0:
        raise FigureAltError('aucun « startxref » : la table des objets est introuvable')
    start = int(re.match(rb'startxref\s+(\d+)', data[found:]).group(1))
    if not data.startswith(b'xref', start):
        raise FigureAltError('table des objets en flux (PDF 1.5) : non lue par ce lecteur')
    offsets: dict[int, int] = {}
    position = start + 4
    while True:
        header = re.compile(rb'\s*(\d+) (\d+)[ \t]*\r?\n').match(data, position)
        if header is None:
            break
        first, count = int(header.group(1)), int(header.group(2))
        position = header.end()
        for index in range(count):
            entry = data[position:position + 20]
            if entry[17:18] == b'n':
                offsets[first + index] = int(entry[:10])
            position += 20
    trailer = data.find(b'trailer', position)
    if trailer < 0:
        raise FigureAltError('aucun « trailer » après la table des objets')
    keys = _Parser(data, trailer + len(b'trailer')).value()
    if 'Prev' in keys or 'XRefStm' in keys:
        raise FigureAltError('mise à jour incrémentale (/Prev ou /XRefStm) : non lue par ce lecteur')
    offsets['Root'] = keys['Root'].number

    return offsets


def _object(data: bytes, offsets: dict, number: int):
    if number not in offsets:
        raise FigureAltError(f'objet {number} introuvable dans la table des objets (dans un flux d\'objets ?)')
    match = re.compile(rb'(\d+) (\d+) obj').match(data, offsets[number])
    if match is None or int(match.group(1)) != number:
        raise FigureAltError(f'objet {number} : la table des objets ne pointe pas sur « {number} 0 obj »')

    return _Parser(data, match.end()).value()


def _text(raw: bytes, number: int) -> str:
    if raw.startswith(b'\xfe\xff'):
        return raw[2:].decode('utf-16-be')
    try:
        return raw.decode('ascii')
    except UnicodeDecodeError:
        raise FigureAltError(f'objet {number} : /Alt hors ASCII sans marque UTF-16 (PDFDocEncoding non lu)')


def figure_alts(data: bytes) -> list[str | None]:
    """Le `/Alt` de chaque `/Figure`, dans l'ordre de l'arbre balisé — `None` pour une Figure sans."""
    offsets = _offsets(data)
    catalog = _object(data, offsets, offsets['Root'])
    if not isinstance(catalog.get('StructTreeRoot'), Ref):
        raise FigureAltError('aucun /StructTreeRoot : le PDF n\'est pas balisé')
    out: list[str | None] = []
    seen: set[int] = set()

    def visit(kid) -> None:
        if isinstance(kid, list):
            for item in kid:
                visit(item)
            return
        if not isinstance(kid, Ref):
            return  # un MCID ou un dictionnaire /MCR, /OBJR : du contenu, pas un élément
        if kid.number in seen:
            raise FigureAltError(f'objet {kid.number} atteint deux fois : l\'arbre balisé n\'est pas un arbre')
        seen.add(kid.number)
        element = _object(data, offsets, kid.number)
        if not isinstance(element, dict):
            raise FigureAltError(f'objet {kid.number} : un élément de l\'arbre balisé qui n\'est pas un dictionnaire')
        if element.get('Type', 'StructElem') != 'StructElem':
            return
        if element.get('S') == 'Figure':
            alt = element.get('Alt')
            if alt is not None and not isinstance(alt, bytes):
                raise FigureAltError(f'objet {kid.number} : /Alt n\'est pas une chaîne directe')
            out.append(None if alt is None else _text(alt, kid.number))
        visit(element.get('K'))

    root = _object(data, offsets, catalog['StructTreeRoot'].number)
    visit(root.get('K'))

    return out


def with_alts(struct: str, alts: list[str | None]) -> str:
    """La sortie de `pdfinfo -struct-text`, chaque ligne `Figure` portant le `/Alt` lu dans le PDF.

    La n-ième `Figure` de l'arbre imprimé reçoit la n-ième du PDF. Une Figure sans `/Alt` reste
    `Figure` nu. Un compte différent, ou un texte imprimé par poppler qui n'est pas celui du PDF,
    lève `FigureAltError`.
    """
    lines = struct.split('\n')
    figures = [index for index, line in enumerate(lines) if FIGURE_LINE.match(line)]
    if len(figures) != len(alts):
        raise FigureAltError(f'{len(figures)} Figure dans l\'arbre de pdfinfo, {len(alts)} dans le PDF : '
                             'les icônes ne s\'apparient pas')
    for rank, (index, alt) in enumerate(zip(figures, alts), start=1):
        match = FIGURE_LINE.match(lines[index])
        printed = match.group(2)
        if printed is not None and printed != (alt or ''):
            raise FigureAltError(f'Figure n° {rank} : pdfinfo imprime « {printed} », le PDF porte '
                                 f'« {alt} »')
        lines[index] = match.group(1) + ('Figure' if alt is None else f'Figure ["{alt}"]')

    return '\n'.join(lines)


def read(pdf: str, struct: str) -> str:
    """`with_alts` sur le PDF nommé."""
    with open(pdf, 'rb') as handle:
        return with_alts(struct, figure_alts(handle.read()))
