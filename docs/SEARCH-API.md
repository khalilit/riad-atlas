# Recherche de chambres (Search API)

## Objectif

Page publique `/recherche-chambres` : trouver une chambre par mot-clé, type, capacité et budget. Elle complète la liste
statique `/chambres` (vue `riad_rooms`), qui n'est pas modifiée. Les cartes reprennent celles de `/chambres`.

## Architecture

```
nœuds « room » ──> index Search API « rooms » ──> serveur « database » (MariaDB, tables search_api_db_rooms_*)
                              │
                              └─> vue « riad_rooms_search » (page /recherche-chambres, formulaire exposé GET)
                                    ├─ recherche textuelle : filtre Views Search API
                                    └─ type, capacité, prix : 3 facettes (Facets Exposed Filters) rendues par
                                       Better Exposed Filters dans le même formulaire exposé
```

Pas de service externe : le backend *Search API Database* range l'index dans la base du site.

**Facets sans blocs.** Les trois facettes sont des *filtres Views* de type « Facets » (sous-module `facets_exposed_filters`),
pas des blocs de facettes. Ce choix tient à deux contraintes : un bloc de facettes ne s'affiche que sur la page de sa source
(impossible dans le Hero de l'accueil), et il n'a aucun widget « borne minimale » ou « maximum libre » en dehors des curseurs.
Le formulaire reste donc **un seul formulaire exposé**, partagé par `/recherche-chambres` et le Hero. Il n'y a aucune
configuration `facets.facet.*` : tout est dans `views.view.riad_rooms_search`.

## Modules (Composer, `composer.json`)

| Paquet | Version | Rôle |
|---|---|---|
| `drupal/search_api` (+ sous-module `search_api_db`) | 1.43.0 | index, serveur Database, source de la vue |
| `drupal/facets` (+ sous-module `facets_exposed_filters`) | 3.0.7 | facettes comme filtres Views (type, capacité, prix) |
| `drupal/better_exposed_filters` | 7.2.0 | requis par `facets_exposed_filters` ; rend les curseurs |
| `drupal/nouislider_js` | 15.8.1 | bibliothèque JS des curseurs, installée dans `web/libraries/nouislider` (non versionnée : `composer install` la fournit) |

Modules activés : `search_api`, `search_api_db`, `facets`, `facets_exposed_filters`, `better_exposed_filters`. Le module cœur
`search` reste désactivé. Le sous-module `facets_range_widget` (et `jquery_ui_slider`, `jquery_ui_touch_punch`, `jquery_ui`) ne
sert qu'aux curseurs des **blocs** de facettes : ils ne sont ni installés ni activés. Installation :
`make composer c="require drupal/search_api drupal/facets drupal/better_exposed_filters"` puis
`make drush c="pm:install -y search_api search_api_db facets_exposed_filters"` (les dépendances suivent).

## Configuration (`config/sync`)

`search_api.server.database`, `search_api.index.rooms`, `search_api.settings`, `search_api_db.settings`,
`views.view.riad_rooms_search`. Une installation neuve les reçoit avec `config:import`, puis il faut indexer (voir plus bas).

* **Serveur** `database` : backend `search_api_db`, base `default:default`, mots entiers (`matching: words`), 1 caractère minimum.
* **Index** `rooms` : source Contenu/nœud, bundle `room`, langue `fr`, indexation immédiate à l'enregistrement d'un contenu.

### Champs indexés

| Champ | Type | Source | Poids |
|---|---|---|---|
| `title` | texte | titre | 5 |
| `short_description` | texte | `field_short_description` | 2 |
| `room_type_name` | texte | libellé du type de chambre | 2 |
| `body`, `reference`, `amenities_name` | texte | description, référence, libellés des équipements | 1 |
| `room_type`, `amenities` | entier | identifiants de termes | |
| `base_price`, `area` | décimal | prix de base, surface | |
| `max_adults`, `max_children`, `capacity` | entier | capacités (voir ci-dessous) | |
| `currency`, `room_status`, `language` | chaîne | devise, statut, langue | |
| `featured`, `status` | booléen | à la une, publié | |
| `main_image` | entier | média de l'image principale (uniquement pour l'affichage des cartes) | |
| `node_grants`, `uid` | | ajoutés automatiquement par *Content access* | |

### Processeurs

Écrits dans la config : *Content access*, *Entity status* (exclut les contenus non publiés), *Ignore case*, *Transliteration*
(accents), *HTML filter*, *Tokenizer* (3 caractères minimum par mot), *Stopwords* (liste française intégrée à la config,
la liste par défaut du module est anglaise) et *Aggregated field*. Search API active toujours *Add URL*, *Rendered item*,
*Language with fallback*, *Entity type* et *Custom value* : ils n'ont aucun effet sur cette recherche. Le *Stemmer* n'est pas
utilisé (anglais seulement, bibliothèque absente).

## Capacité totale

`capacity` est un **champ agrégé** (*Aggregated field*, type *Somme*) de `field_max_adults` + `field_max_children`. Il n'y a
pas de champ supplémentaire sur le type de contenu. Valeurs actuelles : Jasmin 2, Safran 3, Menthe 3, Atlas 4, Oasis 6.

## Les trois facettes

Les trois sont des filtres `facets_filter` sur des champs de l'index (aucun champ ajouté), sur la source de facettes
`search_api:views_page__riad_rooms_search__page_1`.

| Facette | Champ de l'index | Paramètre GET | Widget | Condition |
|---|---|---|---|---|
| Type de chambre | `room_type` (entier, terme) | `type[169]=169&type[179]=179` | **cases à cocher** (BEF « Checkboxes/Radio Buttons »), choix multiple, libellés via `translate_entity` | égalité, **OR** entre les types cochés |
| Capacité minimale | `capacity` | `capacite[min]=4&capacite[max]=999` | curseur à **une poignée** (le minimum) + champ | `capacity >= N` |
| Prix maximum par nuit (MAD) | `base_price` | `prix_max[min]=0&prix_max[max]=2100` | curseur à **une poignée** (le maximum) + champ | `base_price <= N` |

**Type de chambre : choix multiple.** Le filtre a `expose.multiple: true` et le widget BEF `bef` (cases à cocher dans un
`fieldset` dont la légende est « Type de chambre »). Natif : pas de JavaScript personnalisé pour ce choix (BEF charge toutefois sa bibliothèque native `select_all_none`, sans effet visible ici).

* **OR entre les types, AND avec le reste.** La facette garde `query_operator: or` : les types cochés forment un groupe
  `room_type = A OR room_type = B`, et ce groupe s'ajoute en AND aux autres conditions (fixes, texte, capacité, prix).
  Chambre + Suite donne les chambres de l'un ou l'autre type ; Chambre + Suite avec capacité ≥ 4 donne Atlas seule.
* **Aucune case cochée = tous les types** (il n'y a plus de choix « Tous »). « Réinitialiser les filtres » décoche tout.
* **URL** : une case cochée par paramètre, `type[169]=169&type[179]=179` (forme native). Les formes `type[]=169&type[]=179`
  (liste), `type=179` (ancienne URL) et `type=All` (ancien Hero) sont acceptées ; la page restitue alors les cases cochées.
  Un identifiant inconnu donne 0 résultat.
* **Deux présentations, un seul formulaire.** Sur `/recherche-chambres` : cases classiques (`search.css`, palette du site,
  coche tracée dans la couleur du thème). Dans le Hero : **pastilles** (`hero-search.css`) ; la case native reste en place,
  invisible et de la taille de la pastille, donc le clavier (Tab, Espace), les lecteurs d'écran (groupe « Type de chambre »,
  case cochée ou non) et le clic fonctionnent. L'état coché se voit par une coche et un fond plein, pas seulement par la couleur.
* **Synchronisation Hero / page de recherche.** Elle passe par l'URL : le Hero (toujours vierge, voir plus bas) envoie les
  types choisis en GET, la page de résultats les restitue, on les modifie sur cette page, et le Hero reste vierge au retour
  sur l'accueil.
* Les types proposés sont ceux qui ont des résultats : la facette ne se filtre pas elle-même (les autres types restent
  cochables), mais un type sans chambre pour les autres critères (par exemple capacité ≥ 6) disparaît de la liste.

**Logique des curseurs.** Facets n'a pas d'opérateur `>=` ni `<=` : il exprime un intervalle fermé `champ BETWEEN min AND max`, et exige
**les deux bornes**. Chaque curseur n'a qu'une extrémité libre ; l'autre est **verrouillée** (`range-slider.js`, selon
`data-riad-lock` posé par `riad_atlas_room_search_after_build()`) : poignée désactivée et masquée, champ masqué mais envoyé.

* Capacité : minimum libre, maximum verrouillé. Dès qu'un minimum est choisi, le formulaire envoie `capacite[max]=999`
  (« au-delà de toute chambre »), jamais la borne courante. Capacité minimale 4 = `4..999` : Atlas (4) et Oasis (6).
* Prix : maximum libre, minimum verrouillé. Le formulaire envoie `prix_max[min]=0`. Prix maximum 2 099 = `0..2099` : exclut une
  chambre à 2 100 ; 2 100 l'inclut (borne incluse).
* Pourquoi 999 et 0 plutôt que les bornes de l'index : les bornes suivent les autres filtres (après « Suite », la capacité passe
  de 2–6 à 3–4). Un `capacite[max]=4` envoyé alors, puis un changement de type, exclurait Oasis. Les valeurs ouvertes
  restent justes quels que soient les autres filtres.
* Poignée au bout de sa course, champ vide ou formulaire non touché = **aucune limite** (rien d'actif n'est envoyé).
* Une URL fabriquée peut fixer l'extrémité verrouillée (`capacite[max]=5`) : le formulaire la remet à sa borne à l'affichage, mais
  la requête est exécutée telle quelle.

Autres règles de Facets Exposed Filters :

* Une URL avec une seule borne n'applique aucun filtre ; si `min` > `max`, les deux valeurs sont échangées ; les valeurs non
  numériques sont ignorées.
* Les valeurs saisies **dans le champ** sont ramenées dans les bornes de l'index (taper 1199 en prix donne 1200, taper 7 en
  capacité donne 6) mais restent **exactes** : 2099 exclut une chambre à 2 100. Facets 3.0.7 arrondit sinon au prix existant le
  plus proche (2090 deviendrait 2100) ; `range-slider.js` reprend l'événement `change` du champ pour l'éviter. Les poignées
  avancent par pas de 1 (capacité) et de 50 MAD (prix).
* Des URL fabriquées peuvent sortir des bornes : `capacite[min]=7&capacite[max]=999` ou `prix_max[min]=0&prix_max[max]=1199` donnent
  « aucun résultat ».
* Les choix et les bornes sont calculés sur le **résultat courant** (hors le filtre de la facette elle-même). Une recherche **sans
  résultat** masque les facettes : le message vide propose un lien de réinitialisation, et le bouton « Réinitialiser les
  filtres » est toujours affiché.

**Accessibilité.** La poignée libre a pour nom la légende (« Capacité minimale », « Prix maximum par nuit (MAD) ») et une valeur
lue (`aria-valuetext` : « 4 personnes ou plus », « 2100 MAD maximum »). La poignée verrouillée est retirée (`aria-hidden`,
`tabindex=-1`). L'ordre du code est l'ordre à l'écran (curseur, puis champ ; `#weight` posé par le `#after_build`), donc l'ordre de
tabulation suit la lecture. Clavier : flèches (un pas), PageUp/PageDown (dix pas), Début/Fin.

## Devise MAD et conditions fixes

Trois conditions sont codées dans la vue et ne sont pas modifiables par le visiteur : `status = 1`, `room_status = active`,
`currency = MAD`. Le prix maximum est donc toujours comparé à des montants en MAD. Aucun processeur de l'index ne filtre sur
ces valeurs : l'index peut contenir des chambres inactives ou dans une autre devise, c'est la vue qui les écarte. Les facettes
s'ajoutent à ces conditions (groupes de conditions étiquetés `facet:…`), elles ne les remplacent pas.

## Vue `riad_rooms_search`

Affichage unique `page_1`, chemin `recherche-chambres`, titre « Trouvez votre chambre », pas d'entrée de menu.

* Rendu : grille de cartes en champs Views, mêmes identifiants de champs que `riad_rooms` pour réutiliser `cards.css`.
* Tri : pertinence Search API décroissante, puis prix croissant. Pagination : 12 par page. Cache : *Search API : aucun*.
* Compteur « Chambres correspondant à votre recherche : N » (masqué à 0 résultat, où s'affiche un état vide).
* Formulaire : plugin d'affichage `bef` (Better Exposed Filters), sans soumission automatique, bouton « Rechercher » et
  « Réinitialiser les filtres » (toujours affiché).
* Thème : [search.css](../web/themes/custom/riad_atlas/css/search.css) (formulaire et curseurs, limités à la page et au Hero) ;
  `cards.css` cible aussi `.view-id-riad_rooms_search` ; `riad_atlas_form_views_exposed_form_alter()` (`riad_atlas.theme`)
  ajoute le repère `search` et, via un `#after_build`, les bornes de l'index en placeholder des champs. Son réglage de
  l'option « Tous les types » (`#options['All']`) ne sert plus : avec les cases à cocher il n'y a plus de choix « Tous », et
  « tous les types » s'obtient lorsqu'aucune case n'est cochée ; [range-slider.js](../web/themes/custom/riad_atlas/js/range-slider.js) donne un nom accessible aux
  poignées des curseurs, verrouille l'extrémité non libre de chaque intervalle et rend exactes les valeurs saisies. Tout cela vaut uniquement pour cette vue.

### Paramètres GET

| Paramètre | Filtre | Valeurs |
|---|---|---|
| `recherche` | texte intégral (ET entre les mots, 2 caractères minimum) sur titre, description, description courte, référence, type, équipements | texte |
| `type[ID]` | facette type de chambre (choix multiple, OR) | `type[169]=169` par type coché (identifiant du terme `room_types`) ; `type=179` et `type=All` acceptés |
| `capacite[min]`, `capacite[max]` | facette capacité (`capacity BETWEEN`) | nombres, voir « Les trois facettes » |
| `prix_max[min]`, `prix_max[max]` | facette prix (`base_price BETWEEN`) | nombres |
| `page` | pagination (commence à 0) | entier |

Exemples : `/recherche-chambres?recherche=terrasse&type[169]=169&type[179]=179&capacite[min]=4&capacite[max]=999&prix_max[min]=0&prix_max[max]=3000` ;
`/recherche-chambres?capacite[min]=2&capacite[max]=6&page=1`. La pagination conserve tous les paramètres. Les valeurs
invalides ne provoquent pas d'erreur (aucun filtre ou 0 résultat selon le cas). Les anciennes URL à valeur simple
(`capacite=4`, `prix_max=2100`, de la version avec filtres Views simples, jamais mise en production) donnent **0 résultat**.

## Formulaire dans le Hero de l'accueil

Le Hero de la page d'accueil (et lui seul : pas les bannières compactes) affiche le **même formulaire exposé** que
`/recherche-chambres` (recherche, type, capacité, prix), avec le bouton « Trouver ma chambre ». Il envoie les mêmes paramètres
GET vers `/recherche-chambres` ; aucune vue ni filtre n'est dupliqué.

* `riad_atlas_preprocess_paragraph__hero()` appelle `riad_atlas_room_search_form()` (`riad_atlas.theme`) et passe le résultat à
  `paragraph--hero.html.twig`.
* **La vue est exécutée une fois, pour une seule ligne.** Les facettes tirent leurs choix et leurs bornes des résultats de la
  requête : sans requête, le formulaire n'aurait ni liste de types ni curseurs. `facets_exposed_filters` reconstruit alors le
  formulaire avec ces résultats (`hook_views_post_execute()`), et la fonction lit `$view->exposed_widgets`.
* **Le formulaire du Hero est toujours vierge** : les paramètres GET de la page d'accueil ne le préremplissent jamais.
  Il est mis en cache avec le Hero, donc partagé par tous les visiteurs ; s'il lisait la query string, la première requête
  d'un cache vide imposerait ses valeurs à tous (fuite reproduite, corrigée). Views lit son entrée dans
  `ViewExecutable::getExposedInput()`, qui retombe sur la query string (et sur l'entrée mémorisée en session) quand l'entrée
  stockée est **vide**, puis `ViewsExposedForm::buildForm()` la recopie dans l'état du formulaire : `setExposedInput([])` ou un
  `setUserInput([])` seul ne changent donc rien. Le code donne une entrée non vide qui ne correspond à aucun filtre
  (`['riad_hero_search' => '1']`) : chaque filtre garde sa valeur par défaut. Les filtres de facettes lisent aussi
  `getExposedInput()`, donc la protection les couvre. **À rejouer après toute mise à jour de Drupal, Views, Facets ou BEF** :
  `drush cr`, ouvrir `/?recherche=X&type[169]=169&type[179]=179&capacite[min]=3&capacite[max]=4`, puis `/?zz=1` : le formulaire (texte, curseurs et **cases de type**) doit rester vierge.
* **Cache** : tags `config:views.view.riad_rooms_search`, `search_api_list:rooms` (réindexation), `taxonomy_term_list:room_types`,
  contextes `user.node_grants:view` et `user.permissions` ; durée permanente, sans `url.query_args`.
* **Repli en cas d'erreur** : toute exception (serveur ou index Search API indisponible, vue cassée) est journalisée (canal
  `riad_atlas`, niveau erreur) et le Hero s'affiche sans formulaire, sans message pour le visiteur. Cette absence n'est
  mise en cache que 60 secondes, pour que le formulaire revienne dès la panne résolue. Une vue désactivée ou absente donne
  le même repli, sans journal. Si l'index est vide (non indexé), les facettes n'ont aucun résultat et sont masquées.
* `riad_atlas_form_views_exposed_form_alter()` adapte le bouton (et masque « Réinitialiser ») sur la page d'accueil.
* Style : [hero-search.css](../web/themes/custom/riad_atlas/css/hero-search.css) (carte vert profond, placée à droite du texte
  dès 72 rem, sous le texte entre 48 et 72 rem, à la suite du texte en mobile) ; les champs et curseurs réutilisent `search.css`.
* Modifier un filtre de la vue modifie donc aussi le formulaire de l'accueil.

## Réindexation

Un contenu `room` enregistré, modifié ou supprimé est réindexé tout seul. Réindexer à la main après un import de config, un
import de contenu (`make demo-install`), une restauration de base ou un changement de la définition de l'index :

```
make drush c="search-api:rebuild-tracker rooms"   # recalcule la liste des éléments à indexer
make drush c="search-api:index rooms"
```

Après avoir modifié le **modèle** (champ ajouté ou supprimé dans l'index), `search-api:reset-tracker rooms` puis `search-api:index rooms`.
Le reste est rattrapé par le cron (50 éléments par passage).

**Après un déploiement avec import de configuration** (index et facettes vides tant qu'on n'a pas indexé : les curseurs et la
liste des types n'apparaissent pas, et `/recherche-chambres` n'affiche aucune chambre) :

```
composer install --no-dev          # fournit aussi web/libraries/nouislider (non versionné)
drush deploy                       # updatedb, config:import, cache:rebuild (ou : drush cim -y && drush cr)
drush search-api:rebuild-tracker rooms
drush search-api:index rooms
drush cr                           # les bornes des curseurs viennent de l'index : vider le cache du Hero
drush search-api:status            # attendu : 100 %
```


## Diagnostic

```
make drush c="search-api:status"            # éléments indexés / total
make drush c="search-api:server-list"       # serveur actif ?
make drush c="search-api:list"              # index, serveur, état
make drush c="search-api:search rooms jasmin"   # interroge l'index directement
make drush c="config:status"                # écart base / config/sync
```

Page vide alors que des chambres existent : vérifier `search-api:status` (0 % = jamais indexé), puis les trois conditions fixes
(chambre publiée, `room_status` actif, devise MAD). Les requêtes passent par `\Drupal\views\Views::getView('riad_rooms_search')`
(`->query->getSearchApiQuery()` pour voir les conditions).

## Limites et pistes

* Pas de champ « dates » ni de disponibilité.
* « Actives uniquement » vit dans la vue, pas dans l'index. Un processeur personnalisé pourrait l'exclure de l'index.
* Prix en MAD seulement : un multi-devise demanderait un taux de conversion et une règle de présentation.
* Recherche par mots entiers, sans racinisation en français (« familial » ne trouve pas « familiale »).
* Capacité et prix sont envoyés comme des **intervalles** (`BETWEEN`) dont une extrémité vaut 999 (capacité) ou 0 (prix) : c'est
  la façon d'exprimer `>=` et `<=` avec Facets sans code serveur. Une chambre de plus de 999 personnes n'existe pas.
* Les bornes dépendent des données du moment : un nouveau prix ou une nouvelle capacité déplace les bornes (invalidation par
  `search_api_list:rooms`). Une URL partagée garde ses valeurs mais peut sortir des nouvelles bornes (le filtre est alors
  ignoré par le formulaire).
* Une recherche sans résultat masque les facettes (limite de Facets avec le backend Database) ; le lien de l'état vide et le
  bouton « Réinitialiser les filtres » permettent de repartir.
* Les identifiants HTML du formulaire portent un suffixe `--2` : le formulaire est construit **deux fois** pour une seule requête
  Search API. Views le construit avant la requête (il lit et valide l'entrée), puis Facets Exposed Filters le reconstruit avec les
  résultats de facettes (`hook_views_post_execute()`). C'est inévitable sans modifier Facets, et sans effet : les identifiants restent
  uniques et les `label for` correspondent.
* Facets 3.0.7 plante (HTTP 500, erreur PHP `TypeError` dans `SearchApiString::addActiveItemCondition()`) sur un paramètre de type
  imbriqué fabriqué à la main (`type[169][x]=1`). Ce n'est pas lié au choix multiple (même comportement avant) et aucun formulaire
  n'envoie cela ; le Hero n'est pas touché (valeur sentinelle). Une protection demanderait du code dans un module.
* Le compteur est avant le formulaire dans le code source, repositionné par CSS (`order`).
* Piste : compteurs par type, recherche sur les services, auto-complétion.
