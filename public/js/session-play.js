/*
 * La vue de jeu.
 *
 * Le HTML servi est un plateau **vide** : le premier geste de ce module est d'appeler
 * `GET /api/sessions/{id}/state`, et c'est le seul chemin par lequel un état atteint
 * l'écran — y compris à l'ouverture. Rendre l'état dans le HTML puis le rafraîchir en JSON
 * donnerait deux sérialisations du même plateau, dont une seule serait éprouvée.
 *
 * Ce qu'il affiche aujourd'hui est l'état tel qu'il est stocké : des identifiants de cartes
 * et des comptes par zone. Les faces de cartes et les animations de mise en place (poser la
 * Legend, mélanger, tirer le premier joueur, piocher) demandent que le serveur émette la
 * SÉQUENCE du montage, pas seulement son résultat — le snapshot 0 est un aboutissement, et
 * l'animer depuis lui seul produirait une fiction. C'est la tranche suivante.
 */

const board = document.getElementById('board');

if (board) {
    load(board);
}

async function load(board) {
    const box = board.querySelector('[data-board-error]');

    try {
        const response = await fetch(board.dataset.stateUrl, {
            headers: { Accept: 'application/json' },
        });
        const body = await response.json();

        if (!response.ok || !body.success) {
            throw new Error(body?.error?.message ?? 'This game has no readable state.');
        }

        render(board, body.data, body.meta);
    } catch (error) {
        box.textContent = error.message;
        box.hidden = false;
        board.querySelector('[data-board-loading]')?.remove();
    }
}

function render(board, data, meta) {
    board.querySelector('[data-turn]').textContent = `T${data.turn}`;
    board.querySelector('[data-status]').textContent = data.status;
    board.querySelector('[data-phase]').textContent = data.phase ?? '';

    // Un écran qui regarde le passé doit le dire : sans ce rang, une partie reprise depuis un
    // état ancien serait indistinguable de la partie en cours.
    board.querySelector('[data-sequence]').textContent =
        `snapshot ${data.sequence} of ${meta.latestSequence}`;

    const host = board.querySelector('[data-seats]');
    host.textContent = '';

    // L'adversaire en haut : l'ordre de lecture d'une table de jeu. Le siège 0 est celui
    // qu'on tient, donc il descend en bas.
    for (const player of [...data.state.players].reverse()) {
        host.append(seatOf(board, player, data));
    }
}

function seatOf(board, player, data) {
    const node = board.querySelector('[data-seat-template]').content.cloneNode(true);
    const seat = data.seats.find((candidate) => candidate.position === player.index);

    node.querySelector('[data-seat-name]').textContent =
        seat?.name ?? player.displayName ?? `Seat ${player.index}`;
    node.querySelector('[data-seat-meta]').textContent = describeSeat(seat, player, data);

    const zones = node.querySelector('[data-zones]');
    for (const [label, value] of zoneCounts(player)) {
        zones.append(zoneOf(board, label, value));
    }

    const hand = node.querySelector('[data-hand]');
    for (const card of player.hand?.cards ?? []) {
        const line = document.createElement('li');
        line.textContent = card.cardId;
        hand.append(line);
    }

    return node;
}

function describeSeat(seat, player, data) {
    const parts = [];

    if (seat) {
        parts.push(seat.controller === 'cpu' ? `CPU — ${seat.behaviour}` : 'Human');
        if (seat.deck) {
            parts.push(seat.deck);
        }
    }

    if (data.state.firstPlayerIndex === player.index) {
        parts.push('goes first');
    }

    return parts.join(' · ');
}

function zoneCounts(player) {
    return [
        ['Hand', player.hand?.cards?.length ?? 0],
        ['Main deck', player.mainDeck?.cards?.length ?? 0],
        ['Rune deck', player.runeDeck?.cards?.length ?? 0],
        ['Base', player.base?.cards?.length ?? 0],
        ['Trash', player.trash?.cards?.length ?? 0],
        ['Legend', player.legendZone?.cards?.[0]?.cardId ?? '—'],
        ['Champion', player.championZone?.cards?.[0]?.cardId ?? '—'],
        ['Energy', player.energy ?? 0],
    ];
}

function zoneOf(board, label, value) {
    const node = board.querySelector('[data-zone-template]').content.cloneNode(true);
    node.querySelector('[data-zone-label]').textContent = label;
    node.querySelector('[data-zone-value]').textContent = String(value);

    return node;
}
