# Architecture de Riad Atlas

Site vitrine d'un riad à Marrakech : accueil éditorial, chambres, services, contact. Drupal 11.4, thème enfant
d'Olivero, contenu éditorial en sections Paragraphs.

## Briques

| Brique | Rôle |
|---|---|
| Drupal 11.4 (`drupal/core-recommended`) | cœur ; modules cœur dont `contact`, `views`, `media`, `block_content` |
| `drupal/paragraphs` 1.23 + `entity_reference_revisions` 1.15 | sections de page composables |
| `drupal/metatag` 2.2 (+ `token` 1.18) | titre et méta-description de l'accueil (`metatag.metatag_defaults.front`) |
| `drupal/honeypot` 2.2 | anti-spam du formulaire de contact (champ piège + délai de 5 s) |
| `drupal/search_api` 1.43 (+ `search_api_db`), `drupal/facets` 3.0 (+ `facets_exposed_filters`), `drupal/better_exposed_filters` 7.2, `drupal/nouislider_js` | recherche de chambres (voir « Recherche de chambres ») ; `nouislider_js` fournit `web/libraries/nouislider` (non versionné) |
| Thème `riad_atlas` (base Olivero) | gabarits Twig, CSS/JS écrits à la main, aucune compilation ; voir son [README](../web/themes/custom/riad_atlas/README.md) |
| Module `riad_contact` | corrige le double message du formulaire de contact (confirmation seulement si l'envoi a réussi) ; voir son [README](../web/modules/custom/riad_contact/README.md) |
| Module `riad_service` | règles métier du type « Service » (tarification) ; voir son [README](../web/modules/custom/riad_service/README.md) |
| Recettes `riad_service_categories`, `riad_demo_content` | contenu initial (termes, démonstration) |

## Modèle de contenu

* **Nœuds** : `room` (chambre), `service`, `landing_page` (page éditoriale : accueil sur `/accueil`, affichée aussi sur `/`).
* **Taxonomies** : `room_types`, `amenities`, `service_categories`, `tags`.
* **Médias** : type `image` (styles `riad_hero`, `riad_card`).
* **Paragraphes** : `hero`, `presentation`, `selection`, `editorial`, `gallery`, `cta`. Une *sélection* affiche un affichage
  **existant** des vues (`riad_rooms` / `riad_services`, display `block_featured`) : le contenu n'est jamais dupliqué.
* **Blocs de contenu** : `hero_block` (un paragraphe `hero`, placé dans la région `hero` des pages `/chambres`,
  `/services`, `/contact`) et `basic` (coordonnées et mention de confidentialité de `/contact`).
* **Vues** : `riad_rooms` et `riad_services` (listes et sélections, avec introduction), `riad_home` (historique,
  conservée : elle fournit le pied de page, affichage `block_footer`).

## Recherche de chambres

Page `/recherche-chambres`, et même formulaire dans le Hero de l'accueil. Détail, paramètres et limites : [SEARCH-API.md](SEARCH-API.md).

* **Search API** : serveur `database` (backend Database, dans la base du site) et index `rooms` (nœuds `room` publiés).
* **Vue** `riad_rooms_search` (affichage page `/recherche-chambres`) : conditions fixes (publié, chambre active, devise MAD),
  tri par pertinence puis prix, pagination de 12.
* **Filtres** : recherche textuelle ; type de chambre en **sélection multiple** (cases à cocher, **OR** entre les types) ;
  capacité minimale (adultes + enfants) ; prix maximum. Les types, la capacité, le prix sont des facettes Facets exposées
  dans le formulaire de la vue (curseurs pour capacité et prix). Les critères se combinent en **AND** ; aucun type coché =
  tous les types.
* **Hero de l'accueil** : le formulaire de la vue y est réutilisé (types en pastilles) et envoie ses critères en GET vers
  `/recherche-chambres` ; il est mis en cache avec le Hero et toujours construit vierge (aucune valeur de l'URL ne le préremplit).

## Configuration et contenu

| | Où | Comment |
|---|---|---|
| **Configuration** (structure) | `config/sync/` | `config:export` / `config:import` |
| **Contenu de démonstration** | `recipes/riad_demo_content/content/` | `make demo-install` (UUID stables, rejouable) |
| **Catégories de services** | `recipes/riad_service_categories/` | appliquée par la recette précédente |
| **Fichiers** (images) | `web/sites/default/files/` (non versionné) | recette (démo) ou archive |
| **Base complète** | hors dépôt | `make db-dump` / `make db-import` |

Les surcharges d'exécution (`settings.docker.php`) ne passent pas par `config/sync` : c'est le cas du destinataire
du formulaire de contact (`CONTACT_FORM_RECIPIENT`, valeur de base : l'adresse du riad).

## Contact

Module cœur `contact` (formulaire `contact`, page `/contact`) + Honeypot. Les messages ne sont **pas stockés** :
ils sont envoyés par e-mail. Le module est marqué `lifecycle: deprecated` par le cœur (visible avec
`drush core:requirements`) : prévoir sa migration avant Drupal 12 (contrib `contact` si publié, sinon Webform +
Honeypot, en gardant l'URL `/contact`). Honeypot 2.2.2 ne déclare pas encore la compatibilité Drupal 12.

## Infrastructure locale

Docker Compose : `httpd` (Apache, `proxy:fcgi` vers PHP-FPM), `php` (8.4, Composer, Drush), `mariadb` 10.11,
`mailpit` (PHP y envoie les courriels via `mailpit sendmail`, voir `docker/php/`). Le `Makefile` regroupe les commandes (`make help`).
