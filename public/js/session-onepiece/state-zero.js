/*
 * La vue d'une partie One Piece tant que son plateau n'existe pas — one-piece E6/4.1. Lecture seule.
 *
 * Son premier et seul geste est `GET /api/sessions/{id}/state` (`.agent/routing.md` : aucun état dans le HTML), puis
 * elle rend chaque siège : qui le tient, son Leader, la taille de ses zones. Elle n'envoie rien, n'avance rien et ne
 * rejoue aucune règle. Le nom et l'image d'un Leader viennent de `data-leaders`, que le serveur a écrit depuis les
 * decks des sièges : l'état ne porte que le numéro.
 */

import { ZONES, seatSummary } from './state-zero-view.js';

const root = document.getElementById('op-state-zero');

if (root) {
    load(root);
}

async function load(root) {
    try {
        const response = await fetch(root.dataset.stateUrl, { headers: { Accept: 'application/json' } });
        const body = await response.json();
        if (!response.ok || !body.success) {
            throw new Error(body?.error?.message ?? 'The server could not read this game.');
        }
        render(root, body.data);
    } catch (error) {
        const box = root.querySelector('[data-state-error]');
        box.textContent = error.message;
        box.hidden = false;
    }
}

function render(root, data) {
    root.querySelector('[data-status]').textContent = data.status ?? '';
    root.querySelector('[data-sequence]').textContent = `state ${data.sequence}`;

    const leaders = JSON.parse(root.dataset.leaders || '{}');
    const list = root.querySelector('[data-seats]');
    const template = root.querySelector('[data-seat-template]');
    list.replaceChildren();

    (data.state?.seats ?? []).forEach((stateSeat, position) => {
        const node = template.content.cloneNode(true);
        const seat = (data.seats ?? []).find((candidate) => candidate.position === position) ?? {};
        fillSeat(node, seat, position, seatSummary(stateSeat), leaders);
        list.append(node);
    });
}

function fillSeat(node, seat, position, summary, leaders) {
    const section = node.querySelector('section');
    section.dataset.seat = String(position);
    node.querySelector('[data-seat-name]').textContent = `Seat ${position + 1} — ${seat.name ?? seat.deck ?? ''}`;
    node.querySelector('[data-seat-who]').textContent = [seat.controller, seat.behaviour, seat.deck]
        .filter((part) => part)
        .join(' · ');

    const leader = summary.leader ? leaders[summary.leader] ?? null : null;
    node.querySelector('[data-leader-name]').textContent = leader?.name ?? summary.leader ?? '';
    node.querySelector('[data-leader-number]').textContent = summary.leader ?? '';
    const image = node.querySelector('[data-leader-image]');
    if (leader?.image) {
        image.src = leader.image;
        image.hidden = false;
    }

    for (const zone of [...ZONES, 'don']) {
        const count = summary.counts[zone];
        node.querySelector(`[data-zone="${zone}"]`).textContent = count === null ? '—' : String(count);
    }
}
