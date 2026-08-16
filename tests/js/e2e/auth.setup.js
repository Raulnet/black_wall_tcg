/*
 * La connexion, une fois pour toutes les spécifications.
 *
 * **Tout le bloc « session » demande un compte** depuis le 2026-08-16, lectures comprises
 * (`.agent/routing.md`) : ouvrir `/sessions/{id}` et lire son état passent par la même porte que
 * `POST /api/sessions`. Ces parcours passent donc tous par `player@blackwall.local`, l'un des deux
 * comptes de `fixtures/user.yaml`. Le formulaire est rempli et soumis comme un joueur le ferait —
 * pas de cookie fabriqué : le pare-feu `form_login` et son jeton CSRF font partie de ce qu'on veut
 * voir marcher.
 *
 * **Le `storageState` couvre AUSSI les `page.request.*` des spécifications** : ce client hérite du
 * contexte du navigateur, donc de ce cookie. C'est ce qui a fait que le revirement de
 * l'authentification n'a demandé aucune ligne ici — mais c'est le fil à tirer si une requête
 * d'e2e se met un jour à recevoir un `401`.
 *
 * L'état stocké est le cookie de session Symfony (pas de JWT), relu par le projet `chromium` via
 * `storageState`. `.auth/` est gitignoré : c'est une session ouverte, pas un fichier de projet.
 */

import { expect, test as setup } from '@playwright/test';

const STATE = '.auth/player.json';

setup('un joueur des fixtures est connecté', async ({ page }) => {
    await page.goto('/login');

    await page.fill('#username', 'player@blackwall.local');
    await page.fill('#password', 'player');
    await page.click('form.rb-form button[type="submit"]');

    // Le pare-feu renvoie sur la page d'accueil ; ce qu'on éprouve est qu'on n'est plus sur
    // `/login`, ce qui serait le signe d'identifiants refusés (`make load-fixtures`).
    await expect(page).not.toHaveURL(/\/login/);

    await page.context().storageState({ path: STATE });
});
