# Riad Atlas Marrakech — instructions pour Claude

Site vitrine d'un riad (accueil éditorial, chambres, services, contact, recherche de chambres). Drupal 11.4, PHP 8.4,
MariaDB 10.11, Drush 13, thème enfant d'Olivero `riad_atlas`, Docker. Les règles générales (langue, concision, plan avant
une tâche non triviale, relecture) sont dans le `CLAUDE.md` global ; ce fichier ne porte que ce qui est propre au projet.

## Docker et commandes

`make help` liste tout. Pile `docker compose` : `httpd` (Apache), `php` (PHP-FPM 8.4, Composer, Drush ; les commandes `make`
tournent dans ce conteneur sous `www-data`), `mariadb` 10.11, `mailpit`. Ports liés à `127.0.0.1` : site 8081, Mailpit 8025,
MariaDB 3309 (variables `WEB_PORT`, `MAILPIT_PORT`, `DB_PORT`).

* Démarrage : `make env` (crée `.env`), `make build`, `make up`, `make settings` ; `make down`, `make sh`, `make logs`.
* `make drush c="cr"`, `c="config:status"`, `c="config:export -y"` ; `make composer c="…"` (jamais de Composer ou Drush
  directement sur l'hôte).
* `make backup` — base + fichiers + sommes de contrôle dans `backups/` (**avant** toute opération risquée) ; `make db-dump`,
  `make db-import f=…`, `make files-dump`, `make files-restore f=…`, `make db-cli`.
* `make demo-install` / `make demo-reset` — contenu de démonstration (recettes `recipes/`), rejouable ; `make files-check`.

Pas de Node, pas de build front, pas de suite de tests ni de linter configurés (aucun script Composer) : CSS, Twig et JS
s'écrivent à la main. Vérifier avec `php -l`, `composer validate --strict`, `composer audit`, `drush config:status` et des
requêtes HTTP.

## Structure

* `config/sync/` — configuration Drupal **versionnée** (`config:export` après tout changement de config ; `config:status` doit
  rester sans écart). Les surcharges d'exécution (`web/sites/default/settings.docker.php`, versionné, et variables d'environnement
  comme `CONTACT_FORM_RECIPIENT`) n'y passent pas.
* `web/themes/custom/riad_atlas/` — thème (voir son `README.md`) ; `web/modules/custom/` — `riad_contact`, `riad_service`.
* `recipes/` — `riad_demo_content` (contenu, dont les images dans `content/file/`) et `riad_service_categories` ; `docs/` —
  `ARCHITECTURE`, `INSTALLATION`, `DEPLOYMENT`, `MEDIA`, `IMAGE-LICENSES`, `SEARCH-API`… ; `scripts/` — scripts PHP
  (Drush `php:script`) ; `docker/` — images `httpd`, `mariadb`, `php`.
* **Non versionnés** : `.env` et `.env.*` (sauf `.env.example`), `vendor/`, `web/core/`, `web/modules/contrib/`,
  `web/themes/contrib/`, `web/profiles/contrib/`, `web/libraries/`, `web/sites/*/files/`, `web/sites/*/private/`, `/private/`,
  `web/sites/*/settings.php`, `settings.local.php`, `services.local.yml`, `*.sql*`, `backups/`. `composer install` recrée le reste
  (dont `web/libraries/nouislider`).

## Règles propres au projet

* **Confidentialité** (en plus de la règle globale) : ne jamais lire `.env`, `backups/`, les dumps ni
  `web/sites/default/files/` ; ne rien écrire de réel dans les fichiers versionnés.
* **Configuration avant tout** : la structure se modifie par config exportée ; le contenu éditorial (pages, chambres, services)
  vit en base (démonstration : recette) et ne se modifie pas dans le code.
* **Images** : 20 photographies de tiers, provisoires, jamais présentées comme des photos du riad. Toute image ajoutée ou
  remplacée met à jour `docs/IMAGE-LICENSES.md` et la page `/credits-photos` ; un fichier remplacé garde son média ; pour les
  installations futures, copier aussi le `.webp` dans `recipes/riad_demo_content/content/file/` (procédure : `docs/MEDIA.md`).
* **CSS scopé** : le thème charge ses CSS via la bibliothèque `riad_atlas/global`. Une règle de recherche ne touche que
  `.view-id-riad_rooms_search` et `.riad-hero__search` (`search.css`, `hero-search.css`) ; `cards.css` est partagé avec la
  recherche par sélecteurs `:is(…)`, et `/chambres` (vue `riad_rooms`) ne doit pas bouger.
* **Git** : commits en anglais, préfixes `feat:`, `fix:`, `docs:`, `build:`, `chore:`, un sujet par commit ; jamais de push,
  merge ni déploiement sans demande explicite. Remote `origin` (GitHub `khalilit/riad-atlas`). Branche de référence :
  `release/riad-atlas-v1` (V1) ; `main` ne l'a pas reçue (14 commits derrière). Travail de recherche : `feature/search-rooms`
  (8 commits au-dessus de `c7e2418`, la tête de `release` : 7 pour la recherche — dépendances, index et filtres Facets, Hero,
  docs, choix multiple du type, ce fichier — puis 1 de finalisation des guides d'installation et de déploiement ;
  **non poussée**, absente d'`origin`) ; `release` locale a 6 commits non poussés.

## Recherche de chambres (Search API + Facets)

Documentation complète : `docs/SEARCH-API.md` (à lire avant de toucher à l'index, à la vue `riad_rooms_search`, au formulaire
ou au Hero). Modules : `search_api` + `search_api_db` 1.43.0, `facets` 3.0.7 (+ `facets_exposed_filters`),
`better_exposed_filters` 7.2.0 ; les facettes sont des filtres Views, pas des blocs. Fichiers : vue
`config/sync/views.view.riad_rooms_search.yml`, index `search_api.index.rooms.yml`, thème (`riad_atlas.theme` :
`riad_atlas_room_search_form()`, `riad_atlas_form_views_exposed_form_alter()`, `riad_atlas_room_search_after_build()`),
`js/range-slider.js`, `css/search.css`, `css/hero-search.css`. Points à ne pas casser :

* **Le formulaire du Hero est mis en cache et partagé par tous les visiteurs** : il doit rester vierge quelle que soit la
  query string de l'accueil. Views retombe sur la query string quand son entrée exposée est vide : le code donne une entrée
  non vide qui ne correspond à aucun filtre (valeur sentinelle `riad_hero_search`, dans `riad_atlas_room_search_form()`).
  Toute exception est journalisée (canal `riad_atlas`) et le Hero s'affiche sans formulaire (absence mise en cache 60 s).
  Après une mise à jour de Drupal, Views, Facets ou Better Exposed Filters, rejouer le test de fuite décrit dans la doc.
* Conditions fixes dans la vue : publié (`status = 1`), `room_status = active`, devise `MAD`. Capacité = adultes + enfants
  (champ agrégé `capacity`), jamais d'égalité stricte.
* Capacité (`>=`) et prix (`<=`) : Facets n'a que des intervalles `BETWEEN` ; chaque curseur a une extrémité libre et une
  extrémité verrouillée (`range-slider.js`), envoyée comme valeur ouverte (`capacite[max]=999`, `prix_max[min]=0`) pour rester
  juste quand les autres filtres déplacent les bornes. Une valeur saisie reste exacte (pas d'arrondi au prix le plus proche).
* Après un import de config ou un déploiement : `search-api:rebuild-tracker rooms`, `search-api:index rooms`, `cr`
  (`docs/SEARCH-API.md` § Réindexation).

## Filtre « Type de chambre » à sélection multiple

Le type est un filtre Facets Exposed Filters à choix multiple (`expose.multiple: true`, widget BEF `bef` = cases à cocher,
`translate_entity`) : **OR** entre les types, **AND** avec texte, capacité et prix ; aucune case = tous les types. Paramètres :
`type[169]=169&type[179]=179` (les formes `type[]=…`, `type=179` et `type=All` restent acceptées). Page de recherche :
cases classiques ; Hero : les mêmes cases présentées en pastilles par CSS (`hero-search.css`), sans JS. Le Hero reste vierge
(sentinelle) : la synchronisation passe par l'URL, jamais par un pré-remplissage. Détails et limites : `docs/SEARCH-API.md`.
