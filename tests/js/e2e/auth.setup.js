/*
 * La connexion, une fois pour toutes les spécifications.
 *
 * Lire une partie est public, en démarrer une demande un compte (`.agent/routing.md`) : un siège
 * humain EST un compte, donc tout ce qui se joue ici passe par `player@blackwall.local`, l'un des
 * deux comptes de `fixtures/user.yaml`. Le formulaire est rempli et soumis comme un joueur le
 * ferait — pas de cookie fabriqué : le pare-feu `form_login` et son jeton CSRF font partie de ce
 * qu'on veut voir marcher.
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
