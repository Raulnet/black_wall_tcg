/*
 * CE QUE LES ÉCRANS DE CAMPAGNES LISENT, sans DOM : `node --test` l'éprouve (`tests/js/unit/simulation-read.test.js`).
 *
 * <a id="deux-comptes"></a>
 * **Un taux n'est jamais seul** (`document/engine/synthesis.md#regles`) : `share()` et `average()` écrivent d'abord le
 * compte et ce qui le divise. Rien n'est écarté parce que l'échantillon est petit.
 */

const written = new Intl.NumberFormat('en');

export function number(value) {
    return written.format(value);
}

/** `12 / 40 (30.0%)` ; sans parties, il n'y a pas de taux : `0 / 0`. */
export function share(count, of) {
    const counts = `${number(count)} / ${number(of)}`;

    return of === 0 ? counts : `${counts} (${((100 * count) / of).toFixed(1)}%)`;
}

/** `123 / 40 = 3.08` : une somme et le nombre de parties qui la divise. */
export function average(sum, of) {
    const counts = `${number(sum)} / ${number(of)}`;

    return of === 0 ? counts : `${counts} = ${(sum / of).toFixed(2)}`;
}

export function signed(value) {
    return value > 0 ? `+${number(value)}` : number(value).replace('-', '−');
}

/** L'heure telle que le serveur la dit, comme sur les autres écrans. */
export function moment(iso) {
    return iso.slice(0, 16).replace('T', ' ');
}

/**
 * Chaque violation sous le champ dont le chemin est le sien ou le plus long de ses préfixes : `$.opponents.lists[0]`
 * va à `$.opponents`. Celles qu'aucun champ ne porte sont rendues à part, jamais perdues.
 */
export function placed(paths, violations) {
    const fields = new Map(paths.map((path) => [path, []]));
    const rest = [];
    for (const violation of violations) {
        const holder = paths
            .filter((path) => violation.path === path
                || violation.path.startsWith(`${path}.`) || violation.path.startsWith(`${path}[`))
            .sort((one, other) => other.length - one.length)[0];
        (holder === undefined ? rest : fields.get(holder)).push(violation);
    }

    return { fields, rest };
}

/** Des réglages à plat, `{search: {playouts: null}}` → `search.playouts`, dans l'ordre où ils sont écrits. */
export function flattened(settings, prefix = '') {
    return Object.entries(settings ?? {}).flatMap(([key, value]) => (
        value !== null && typeof value === 'object'
            ? flattened(value, `${prefix}${key}.`)
            : [[prefix + key, value]]
    ));
}

/** L'inverse, depuis des paires `[clef, valeur]`. */
export function nested(pairs) {
    const settings = {};
    for (const [key, value] of pairs) {
        const path = key.split('.');
        const last = path.pop();
        let at = settings;
        for (const part of path) {
            at = at[part] ??= {};
        }
        at[last] = value;
    }

    return settings;
}

/**
 * Une ligne par clef de l'un ou de l'autre. `waits` : la clef est écrite et le moteur en applique une autre ; faux
 * quand le moteur n'a rien dit, ce qui n'est pas « la même valeur ».
 */
export function sideBySide(written_, applied) {
    const one = new Map(flattened(written_));
    const other = new Map(flattened(applied));

    return [...new Set([...one.keys(), ...other.keys()])].map((key) => ({
        key,
        written: one.get(key),
        applied: other.get(key),
        waits: applied !== null && one.has(key) && one.get(key) !== other.get(key),
    }));
}

/**
 * Les parties d'une campagne : leur nombre, ou pendant qu'elle se joue celles qui sont finies sur le total. `—` quand rien ne le
 * dit, ce qui n'est pas zéro ; une progression muette porte l'heure de sa dernière nouvelle, pour ne pas se lire comme en marche.
 */
export function gamesOf({ games, progress }) {
    if (progress === null) {
        return games === null ? '—' : number(games);
    }
    const counts = `${number(progress.games)} / ${number(games)}`;

    return progress.silent ? `${counts}, no news since ${moment(progress.at)}` : counts;
}

/** Où en est une campagne qui n'a pas de synthèse, et ce qu'on peut y faire ; `null` quand elle est finie. */
export function standing({ status, settings, progress }) {
    if (status === 'created') {
        return { text: 'Created, not launched: nothing has been played.' };
    }
    if (status === 'running' && settings === null) {
        return {
            text: 'Launched, but no process has started it. It waits behind another campaign, or the worker that '
                + 'plays them is down: make start brings it up. See whether it runs with',
            command: 'docker compose ps worker',
        };
    }
    if (status === 'running' && progress?.silent) {
        return {
            text: `Nothing has been heard of it since ${moment(progress.at)}: the worker that was playing it has probably `
                + 'stopped. Once two hours have passed since it took it, it plays it again from its seed. See whether it '
                + 'runs with',
            command: 'docker compose ps worker',
        };
    }
    if (status === 'running' && progress !== null) {
        return { text: 'The engine is playing it. The count of finished games is refreshed every few seconds.' };
    }
    if (status === 'running') {
        return {
            text: 'The engine is playing it; nothing says how far it is. If it never ends, the worker was stopped while '
                + 'playing it: once two hours have passed it plays it again from its seed. See whether it runs with',
            command: 'docker compose ps worker',
        };
    }
    if (status === 'failed') {
        return {
            text: 'It failed and has no synthesis. The reason is not stored with it: the worker kept it, read it with',
            command: 'docker compose exec php php bin/console messenger:failed:show',
        };
    }

    return null;
}

/** Au plus deux campagnes à comparer ; en cocher une troisième ne chasse personne. */
export function ticked(chosen, id, on) {
    const others = chosen.filter((other) => other !== id);

    return on && others.length < 2 ? [...others, id] : others;
}
