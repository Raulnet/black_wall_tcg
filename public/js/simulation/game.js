/*
 * CE QU'UNE PAGE DE CAMPAGNES A SOUS LA MAIN : ses adresses, et le module du jeu.
 *
 * <a id="le-module-du-jeu"></a>
 * **Le module d'un jeu** (`SimulationScreenInterface::module()`) exporte :
 *
 * | Export | Ce qu'il fait |
 * |---|---|
 * | `describe(configuration, names)` | une configuration en court : `{title, detail}` |
 * | `wire(form)` | anime ses champs |
 * | `ceiling(form, settings, silence)` | borne ses champs par ce que le moteur applique, ou dit pourquoi il ne le sait pas |
 * | `configuration(form)` | le JSON que l'API attend |
 * | `showSynthesis(host, campaign, names)` | la synthèse d'une campagne finie |
 * | `showComparison(host, answer, names)` | la réponse de `…/comparison` |
 *
 * Les pages communes ne lisent ni une configuration, ni une synthèse.
 */

export async function open() {
    const root = document.querySelector('[data-simulation]');
    const game = await import(root.dataset.gameModule);
    const box = root.querySelector('[data-error]');

    return {
        root,
        game,
        names: JSON.parse(root.querySelector('[data-names]').textContent),
        api: root.dataset,
        page: (path) => `${root.dataset.pages}/${path}`,
        fail(error) {
            box.textContent = error === null ? '' : error.message;
            box.hidden = error === null;
        },
    };
}

/** Rejoue `task` tant qu'elle rend vrai, l'une APRÈS l'autre : une réponse lente n'en empile pas une seconde. */
export async function repeat(task, pause = 2000) {
    while (await task()) {
        await new Promise((resolve) => { setTimeout(resolve, pause); });
    }
}
