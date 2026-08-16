/*
 * PLAYWRIGHT — les parcours que la lecture ne peut pas prouver.
 *
 * Six tranches JS de suite ont été livrées « validées par lecture » (l'idiome de test qui ouvre un
 * module avec `file_get_contents()`, né faute d'exécuteur JS), et le premier vrai passage
 * navigateur a trouvé en dix minutes le bug du drag natif du 2026-08-16. Ce fichier existe pour ça
 * et pour rien d'autre : ce qui se prouve par une assertion de source reste en PHP, ce qui demande
 * un vrai DOM vient ici.
 *
 * <a id="contre-quel-serveur"></a>
 * ## Il n'y a PAS de `webServer`, et c'est une décision
 *
 * Le serveur est celui du compose, joint par le réseau interne (`http://php:8000`, ⚖️ de la
 * task-17). Le laisser démarrer le sien donnerait une seconde façon de servir ce projet, et surtout
 * un second jeu de données — or ces tests jouent des parties RÉELLES contre la base de dev, ce qui
 * est le point : une partie jouée est un résultat de mesure. Un stack éteint donne donc une erreur
 * de connexion, ce qui est la réponse exacte.
 *
 * `E2E_BASE_URL` permet de viser autre chose (`http://localhost:8000` depuis l'hôte, par exemple),
 * sans que la valeur par défaut cesse d'être celle du conteneur.
 *
 * <a id="chromium-seul"></a>
 * ## Chromium seul, pour commencer
 *
 * Le thème est éprouvé par Raulnet dans un seul navigateur, et ces tests gardent des GESTES (un
 * drag HTML5, une modale, un focus) et non un rendu. Élargir à Firefox et WebKit multiplierait le
 * temps par trois pour une question que personne n'a encore posée — et cette question se pose sur
 * une mesure (« ce parcours casse-t-il ailleurs ? »), jamais d'avance. L'image porte déjà les trois
 * navigateurs : le jour où on élargit, c'est une ligne ici et rien à installer.
 *
 * ## Ce que les parties laissent derrière elles
 *
 * Rien n'est supprimé (⚖️ de la task-17) : chaque partie créée porte `e2e:` dans son `matchId` et
 * dans le nom de ses sièges, et elle reste en base comme les autres. Supprimer des snapshots serait
 * la première entorse à « ne rien élaguer » (task-08), et un `DELETE` dans un test est exactement
 * la ligne qu'on regrette le jour où elle vise une partie de Raulnet.
 */

import { defineConfig, devices } from '@playwright/test';

const baseURL = process.env.E2E_BASE_URL ?? 'http://php:8000';

export default defineConfig({
    testDir: './e2e',
    // Un seul worker : les tests jouent contre UNE base de développement et le serveur de dev est
    // mono-processus. Paralléliser ferait de l'ordre des parties une variable de plus, pour un gain
    // que rien ne mesure sur quatre fichiers.
    workers: 1,
    fullyParallel: false,
    // Aucune reprise automatique. Un parcours qui ne passe qu'à la seconde tentative est un défaut
    // qu'on vient de cacher — et ces tests-ci n'ont pas de réseau tiers pour les excuser.
    retries: 0,
    // Une partie réelle traverse plusieurs tours à 700 ms d'affichage par pas (`STEP_PAUSE`), et un
    // tour CPU se déroule entièrement avant de rendre la main : le défaut de 30 s expire sur le
    // premier scénario qui attend une carte jouable. Mesuré : ~2 min pour le fichier du D&D.
    timeout: 300_000,
    expect: { timeout: 20_000 },
    reporter: 'list',
    use: {
        baseURL,
        // La trace du premier échec suffit à comprendre un geste raté ; en garder une par passage
        // vert remplirait `test-results/` sans que personne ne les ouvre.
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
        video: 'off',
        // **On éprouve des gestes, pas des animations**, et le thème sait déjà s'en passer : sa
        // branche `prefers-reduced-motion` coupe l'animation d'entrée d'un pas (`rb-bd-chain.css`
        // §2), donc un bouton fraîchement rendu ne bouge plus sous le curseur. Sans ça, Playwright
        // refuse de cliquer un élément « pas encore stable » au moment précis où le panneau vient
        // de changer — un faux échec, sur un écran qui marche.
        //
        // Ce n'est PAS un contournement : c'est le mode que le thème promet de supporter, donc
        // l'exercer est un gain. Ce que ça retire de la couverture — que l'animation ait bien lieu —
        // n'était de toute façon éprouvé par rien.
        reducedMotion: 'reduce',
    },
    projects: [
        {
            // La connexion, une fois pour tous les fichiers. `form_login` pose un cookie de session
            // Symfony (pas de JWT — `.agent/routing.md`), donc l'état stocké est ce cookie.
            name: 'setup',
            testMatch: /auth\.setup\.js/,
        },
        {
            name: 'chromium',
            dependencies: ['setup'],
            use: {
                ...devices['Desktop Chrome'],
                storageState: '.auth/player.json',
                // Le plateau est un cadre 16/9 dont la géométrie dérive de sa hauteur : en 720 de
                // haut, l'éventail de la main déborde du bas de la fenêtre et une carte n'est plus
                // atteignable en entier. Mesuré, pas choisi au hasard.
                viewport: { width: 1600, height: 900 },
            },
        },
    ],
});
