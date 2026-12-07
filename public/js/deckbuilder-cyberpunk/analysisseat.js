/*
 * The seat switch of a Cyberpunk deck's analysis (cyberpunk E6/5.1) — SHARED: the builder's drawer loads it, and the
 * deck sheet (cyberpunk E6/5.2) can load it as it is. Nothing here knows an offcanvas or the builder.
 *
 * The server draws BOTH seats (`[data-cp-seat="first"]`, `[data-cp-seat="second"]`, the second `hidden`, E6/3.2) and
 * names the seats it publishes on the drawing's root (`data-cp-seats="first second"`). Switching shows one seat's
 * families and hides the other's; nothing is redrawn or recomputed. The switch is the theme's `.rb-viewswitch`, one
 * button per seat carrying `data-seat`; a seat the drawing does not publish is disabled, a drawing without seats (no
 * stored analysis) hides the switch.
 */

/** The seats a drawing publishes, in the served order (`data-cp-seats`). */
export function seatsOf(value) {
    return String(value || '').split(' ').filter(Boolean);
}

/** The seat to show: the one asked for when the drawing publishes it, its first seat otherwise, `null` without seat. */
export function seatToShow(seats, wanted) {
    if (seats.includes(wanted)) {
        return wanted;
    }

    return seats.length ? seats[0] : null;
}

/** Shows `seat` in `drawing` (the element carrying `data-cp-seats`); returns the seat shown. */
export function showSeat(drawing, seat) {
    const shown = seatToShow(seatsOf(drawing.dataset.cpSeats), seat);
    if (shown === null) {
        return null;
    }
    drawing.dataset.cpSeat = shown;
    drawing.querySelectorAll('[data-cp-seat]').forEach((node) => {
        node.hidden = node.dataset.cpSeat !== shown;
    });

    return shown;
}

/**
 * Wires the switch: a click on a `[data-seat]` button calls `onPick(seat)`. `sync(drawing, seat)` puts the switch in
 * the state of a drawing — pressed button, disabled unpublished seats, hidden without any seat.
 */
export function installSeatSwitch(control, onPick) {
    control.addEventListener('click', (event) => {
        const button = event.target.closest('[data-seat]');
        if (button && !button.disabled) {
            onPick(button.dataset.seat);
        }
    });

    function sync(drawing, seat) {
        const seats = drawing ? seatsOf(drawing.dataset.cpSeats) : [];
        control.hidden = seats.length === 0;
        control.querySelectorAll('[data-seat]').forEach((button) => {
            button.disabled = !seats.includes(button.dataset.seat);
            button.setAttribute('aria-pressed', button.dataset.seat === seat ? 'true' : 'false');
        });
    }

    return { sync };
}
