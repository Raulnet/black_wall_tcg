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
 * Le serveur est celui du compose, joint par le réseau interne. Le laisser démarrer le sien
 * donnerait une seconde façon de servir ce projet — et Playwright n'aurait aucun moyen de monter le
 * corpus, les comptes et les listes de decks que ces parcours demandent. Un stack éteint donne donc
 * une erreur de connexion, ce qui est la réponse exacte.
 *
 * **Le port est 8001 et non 8000 depuis le 2026-08-16 au soir**, et c'est un amendement au ⚖️ de la
 * task-17 (« les parties de l'e2e : gardées, étiquetées… à reconsidérer sur un coût mesuré »). Le
 * coût a été mesuré : ces parcours jouent des parties RÉELLES — 11 parties et 628 snapshots par
 * passage complet, dont une CPU contre CPU déroulée jusqu'à la victoire qui en porte ~460 à elle
 * seule —, et elles atterrissaient dans la base de DÉVELOPPEMENT. 8001 est un second `php -S` dans
 * le même conteneur `php`, servant le même code contre `black_wall_tcg_e2e` (`make e2e-server`,
 * `make db-e2e`).
 *
 * Les parties restent **gardées et étiquetées** : rien n'a changé de ce ⚖️ sinon l'endroit où elles
 * s'accumulent.
 *
 * `E2E_BASE_URL` permet de viser autre chose, et le service `node` de `compose.yaml` la pose. **La
 * valeur de repli vise 8001 elle aussi** : elle ne doit jamais désigner le serveur de dev, sans quoi
 * une variable oubliée ferait écrire ces parcours dans la base de Raulnet — silencieusement, et en
 * passant au vert.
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
 *
 * L'étiquette reste, et elle ne sert plus tout à fait à la même chose : dans une base à elle, elle
 * ne distingue plus ces parties de celles d'un humain — elle dit quel PARCOURS a monté celle qu'on
 * lit quand un passage échoue. Elle ne coûte rien et cette lecture-là, elle, n'a pas de substitut.
 */

import { defineConfig, devices } from '@playwright/test';

const baseURL = process.env.E2E_BASE_URL ?? 'http://php:8001';

export default defineConfig({
    testDir: './e2e',
    // Un seul worker : les tests jouent contre UNE base et le serveur `php -S` est mono-processus.
    // Paralléliser ferait de l'ordre des parties une variable de plus, pour un gain que rien ne
    // mesure sur quatre fichiers.
    //
    // **Et depuis la task-22, la sûreté des plateaux pré-montés en DÉPEND.** Plusieurs fichiers
    // peuvent reprendre des états de la même session parce que la suite est sérielle : chacun
    // rollback vers son point avant d'agir (`_game.js` `#agir-depuis-un-etat`), et deux reprises ne
    // se croisent jamais. C'est une propriété de CE réglage et pas du mécanisme — le jour où
    // `workers` monte, un état partagé entre deux fichiers devient une course, et il faudra soit
    // épingler chaque état à un fichier, soit dupliquer les sessions par scénario. L'écrire ici est
    // ce qui évite que ce jour-là l'apprenne en rougissant par intermittence.
    //
    // **Le plateau One Piece, lui, se joue à plusieurs workers** (`make js-e2e-onepiece`, `--workers`
    // en ligne de commande, `WORKERS=4` par défaut) contre un `php -S` à autant de processus : chacun
    // de ses scénarios monte SA partie, ou revient au point d'une partie de fixture dont son worker a
    // sa propre copie (`_fixture.js`, task 242), et ne relit qu'elle. Ce réglage-ci reste celui de `js-e2e` et de
    // `js-e2e-full`, donc de Riftbound et de tout le reste ; `fullyParallel` reste faux pour tous.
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
