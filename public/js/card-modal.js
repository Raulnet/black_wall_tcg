/*
 * Aperçu d'une carte en modale, depuis la composition d'un deck.
 *
 * Le principe est l'amélioration progressive, et il n'est pas négociable ici : le balisage
 * reste un vrai `<a href="/cards/42">`, ce script ne fait qu'intercepter le clic gauche
 * simple. Conséquences directes, toutes vérifiables :
 *
 *   - Ctrl+clic, ⌘+clic et clic milieu ouvrent toujours la fiche dans un onglet ;
 *   - le lien est annoncé comme un lien, atteignable et activable au clavier ;
 *   - sans javascript, ou si la requête échoue, on atterrit sur la fiche complète.
 *
 * C'est ce qui permet de dire « modale à la place de la navigation » sans perdre la
 * navigation. Une carte n'est pas un cul-de-sac : la modale porte un lien vers la fiche.
 */
(function () {
    var TRIGGER = '[data-card-preview]';

    var element = document.getElementById('card-preview-modal');
    if (!element || typeof bootstrap === 'undefined') {
        return; // Page sans modale : les liens gardent leur comportement natif.
    }

    var modal = new bootstrap.Modal(element);
    var body = element.querySelector('[data-card-preview-body]');
    var footerLink = element.querySelector('[data-card-preview-link]');
    var title = element.querySelector('[data-card-preview-title]');
    var request = 0;

    // Délégation : la grille est rendue côté serveur et change à chaque vue (grille, liste),
    // donc accrocher chaque lien individuellement demanderait de le refaire à chaque rendu.
    document.addEventListener('click', function (event) {
        // Un clic modifié est une intention explicite d'ouvrir ailleurs — ne jamais la voler.
        if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
            return;
        }

        var trigger = event.target.closest(TRIGGER);
        if (!trigger) {
            return;
        }

        // Une vignette peut contenir ses propres commandes — les `−`/`+` du deck builder
        // sont des `<button>` **dans** le lien. Sans cette garde, ajouter une carte ouvrirait
        // aussi son aperçu : deux réponses à un seul clic, dont une que personne n'a demandée.
        if (event.target.closest('button')) {
            return;
        }

        event.preventDefault();
        open({
            url: trigger.getAttribute('data-card-preview'),
            name: trigger.getAttribute('data-card-name'),
            href: trigger.getAttribute('href'),
        });
    });

    /*
     * Ouverture programmatique, pour les vues qui n'ont pas de lien à intercepter — le
     * plateau de jeu ouvre l'aperçu au clavier, sur la carte survolée. Exposer `open` plutôt
     * que réécrire la modale ailleurs : c'est la même, et une seconde implémentation aurait
     * divergé sur le jeton de requête ou le repli en cas d'échec.
     */
    window.rbCardPreview = {
        open: open,
        close: function () { modal.hide(); },
        isOpen: function () { return element.classList.contains('show'); },
    };

    function open(source) {
        var url = source.url;
        var name = source.name || 'Card';
        var token = ++request;

        title.textContent = name;
        footerLink.href = source.href || footerLink.href;
        body.innerHTML = '<div class="rb-skeleton rb-skeleton--line"></div>'
            + '<div class="rb-skeleton rb-skeleton--line"></div>';
        modal.show();

        fetch(url, { headers: { 'X-Requested-With': 'fetch' } })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }

                return response.text();
            })
            .then(function (html) {
                // Une réponse arrivée après un second clic n'a plus rien à écraser : sans ce
                // jeton, ouvrir deux cartes vite ferait afficher la première par-dessus.
                if (token !== request) {
                    return;
                }

                body.innerHTML = html;

                // Ce que l'appelant sait de l'OBJET et que la fiche de corpus ignore — les causes de
                // la Might d'une unité sur le plateau (task-177, `session/preview.js`). Un nœud déjà
                // construit, ajouté tel quel : la modale ne sait pas ce qu'il dit.
                if (source.extra) {
                    body.appendChild(source.extra);
                }

                // Le fragment sait ce que l'appelant ignorait. Le plateau de jeu n'a que
                // l'identifiant de corpus du snapshot ; il ouvre donc avec lui, et le titre
                // comme le lien de pied se corrigent dès que la fiche arrive.
                var meta = body.querySelector('[data-card-preview-name]');
                if (meta && !source.name) {
                    title.textContent = meta.getAttribute('data-card-preview-name');
                }
                if (meta && !source.href) {
                    footerLink.href = meta.getAttribute('data-card-preview-href');
                }
            })
            .catch(function () {
                if (token !== request) {
                    return;
                }

                // Échec = on le dit et on propose la fiche, jamais une modale vide.
                body.innerHTML = '<div class="rb-empty rb-empty--error">'
                    + '<p class="rb-empty__title">Preview unavailable</p>'
                    + '<p class="rb-empty__text">The full card page still works.</p>'
                    + '</div>';
            });
    }
})();
