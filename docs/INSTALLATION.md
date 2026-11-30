# Installer Riad Atlas V1 sur un poste neuf

Ce guide permet de reconstruire le site en local à partir du dépôt, sans rien reprendre d'un autre poste.
Toutes les commandes ont été exécutées sur un clone neuf, dans une pile Docker isolée (voir
[« Ce qui a été testé »](#ce-qui-a-été-testé)).

**Deux scénarios** pour obtenir la base de données (§ E) :

* **Installation vierge** (recommandée) : Drupal installé sur une base vide, configuration exportée, puis
  contenu de démonstration. Tout vient du dépôt. Le temps est dominé par le téléchargement des dépendances Composer.
* **Restauration d'une sauvegarde** : import d'un dump SQL fourni hors dépôt. Plus rapide, mais le dump
  n'est **pas** versionné (voir § E).

> Ce guide ne couvre **pas** la mise en ligne : voir [DEPLOYMENT.md](DEPLOYMENT.md).

## A. Prérequis

Sur le poste (Linux, macOS ou WSL2) :

| Outil | Version vérifiée | Remarque |
|---|---|---|
| Git | toute version récente | |
| Docker Engine + Compose v2 | Docker 29.1, Compose v5.1 | `docker compose` (sans tiret) |
| GNU Make | 4.x | les commandes courantes sont dans le `Makefile` |
| OpenSSL, gzip | indifférent | `make env` génère les mots de passe ; `gzip` pour les dumps |

Tout le reste tourne **dans les conteneurs** : il n'y a rien d'autre à installer sur le poste.

| Dans les conteneurs | Version |
|---|---|
| PHP (image `php:8.4-fpm-alpine`) | 8.4.28, extensions : gd, intl, zip, opcache, pdo_mysql, mysqli, exif, bcmath |
| Composer (image `composer:2`) | 2.11 |
| Drupal | 11.4.14 |
| Drush | 13.8 |
| MariaDB (image `mariadb:10.11`) | 10.11, `utf8mb4` / `utf8mb4_general_ci` |
| Apache (image `httpd:2.4-alpine`) | 2.4 |
| Mailpit (image `axllent/mailpit:v1.21`) | 1.21 |

**Node.js et npm ne sont pas nécessaires** : le thème est du CSS et du JavaScript écrits à la main, sans étape de
compilation. `composer.json` ne fixe pas de contrainte `php` : la version vérifiée est celle de l'image Docker.

## B. Récupérer le projet

```bash
git clone https://github.com/khalilit/riad-atlas.git
cd riad-atlas
git switch release/riad-atlas-v1     # branche de référence de la V1 (tant qu'elle n'est pas fusionnée dans main)
git log --oneline -1                 # vérifier le commit
```

Les dépendances (`vendor/`, `web/core/`, `web/modules/contrib/`) ne sont **pas** dans Git : elles sont
reconstruites par Composer (§ D).

## C. Configurer l'environnement

```bash
make env       # crée .env depuis .env.example (droits 600), avec des mots de passe aléatoires
```

`make env` ne touche pas à un `.env` existant. Variables de `.env` (ne **jamais** le versionner : il est ignoré par Git) :

| Variable | Rôle | Valeur locale |
|---|---|---|
| `COMPOSE_PROJECT_NAME` | préfixe des conteneurs et volumes | `riad-atlas` |
| `HOST_UID`, `HOST_GID` | alignent `www-data` du conteneur sur votre utilisateur (droits des fichiers montés) | remplis par `make env` |
| `WEB_PORT`, `DB_PORT`, `MAILPIT_PORT` | ports publiés sur `127.0.0.1` uniquement | 8081, 3309, 8025 |
| `MARIADB_DATABASE`, `MARIADB_USER` | base et utilisateur applicatif | `riad_atlas` |
| `MARIADB_PASSWORD`, `MARIADB_ROOT_PASSWORD` | mots de passe de la base | aléatoires (`make env`) |
| `DRUPAL_HASH_SALT` | sel Drupal | aléatoire (`make env`) |
| `CONTACT_FORM_RECIPIENT` | surcharge du destinataire du formulaire de contact (vide = valeur de la config) | vide en local |

* Si un port est déjà pris, changez-le dans `.env` avant `make up`.
* Pour faire cohabiter **deux copies** du projet, donnez à la seconde un autre `COMPOSE_PROJECT_NAME` et d'autres ports.
* **Valeurs locales ≠ production** : ces valeurs ne servent qu'au développement. Les secrets de production ne
  se génèrent ni ne se stockent ici (voir [DEPLOYMENT.md](DEPLOYMENT.md)).

## D. Installer les dépendances et démarrer

```bash
make build                              # image PHP
make up                                 # démarre httpd, php, mariadb, mailpit
make settings                           # crée web/sites/default/settings.php (non versionné)
make composer c="install --no-interaction"   # 103 paquets, ~200 Mo, quelques minutes
make drush c="status"                   # Drupal 11.4.x, base connectée
```

Rôle des fichiers de réglages :

* `web/sites/default/settings.php` : **non versionné** (`.gitignore`). `make settings` le crée depuis
  `default.settings.php` et y ajoute l'inclusion de `settings.docker.php`.
* `web/sites/default/settings.docker.php` : **versionné, sans secret**. Il lit les variables du conteneur :
  connexion à la base, `hash_salt`, dossier de configuration `../config/sync`, `trusted_host_patterns`
  (`localhost` et `127.0.0.1` seulement) et la surcharge `CONTACT_FORM_RECIPIENT`.
* `config/sync/` : configuration Drupal exportée (§ F).
* Après l'installation, Drupal passe `web/sites/default` en lecture seule : pour rééditer `settings.php`,
  faites d'abord `chmod u+w web/sites/default/settings.php`.

Le site est servi sur `http://localhost:8081` (ou votre `WEB_PORT`), la boîte Mailpit sur `http://localhost:8025`.

**Recherche de chambres.** `composer install` installe aussi `drupal/search_api`, `drupal/facets`,
`drupal/better_exposed_filters` et `drupal/nouislider_js`. Ce dernier fournit la bibliothèque JavaScript des curseurs
(capacité, prix) dans `web/libraries/nouislider`, dossier **non versionné** (`.gitignore`) : il n'existe qu'après
`composer install`. Vérifier sa présence : `ls web/libraries/nouislider/nouislider.min.js`. S'il manque, relancer
`make composer c="install --no-interaction"`.

## E. Base de données

### Scénario 2 : installation vierge (recommandé)

> `site:install` **écrase** la base ciblée. À ne lancer que sur une base locale vide ou jetable.

```bash
make drush c="site:install --existing-config -y --account-name=admin --account-mail=dev@example.invalid --account-pass='<mot de passe local>'"
make drush c="config:status"             # attendu : No differences between DB and sync directory
make demo-install                        # contenu de démonstration (§ G)
make drush c="cr"
```

`--existing-config` installe Drupal **avec** la configuration de `config/sync` (types de contenu, vues, blocs,
paragraphes, thème…). Durée mesurée : environ 20 secondes. Choisissez votre propre mot de passe et une adresse
de test ; ne réutilisez aucune donnée réelle.

### Scénario 1 : restauration complète d'une sauvegarde

**Où est la sauvegarde ?** Elle n'est **pas dans Git** (`*.sql.gz` et `backups/` sont ignorés) : un dump contient
des comptes (e-mails, empreintes de mots de passe), des journaux et des sessions. Elle est produite sur
l'environnement de référence par `make db-dump` (fichier `backups/db-AAAAMMJJ-HHMMSS.sql.gz`) et se récupère
auprès du mainteneur, hors dépôt. Une sauvegarde de démonstration versionnée n'a **pas** été ajoutée (voir
[Sauvegarde versionnable ?](#sauvegarde-de-démonstration-versionnable-)).

```bash
mkdir -p backups && cp /chemin/vers/db-AAAAMMJJ-HHMMSS.sql.gz backups/

# 1. Intégrité
gzip -t backups/db-AAAAMMJJ-HHMMSS.sql.gz && echo OK       # + comparer le sha256sum donné avec le fichier

# 2. Vider / recréer la base cible (⚠ destructif)
docker compose exec -T mariadb sh -c 'mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" -e "DROP DATABASE IF EXISTS \`$MARIADB_DATABASE\`; CREATE DATABASE \`$MARIADB_DATABASE\` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;"'

# 3. Importer
make db-import f=backups/db-AAAAMMJJ-HHMMSS.sql.gz

# 4. Vérifier : nombre de tables (146 à 147 pour la V1) et de nœuds (12 pour la démo : 5 chambres, 6 services, 1 accueil)
docker compose exec -T mariadb sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" -N "$MARIADB_DATABASE" -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE(); SELECT COUNT(*) FROM node_field_data;"'

# 5. Aligner avec le code (si le dump est plus ancien que la branche)
make drush c="updb -y"
make drush c="config:status"       # si des écarts : make drush c="config:import -y"
make drush c="cr"
```

Points à connaître :

* **Un dump ne contient pas les fichiers** (images). Sans eux, les médias existent en base mais les images
  répondent en 404 (constaté : 8 images sur 8 en erreur après un import seul). Deux solutions :
  * restaurer l'archive des fichiers produite avec le dump par `make backup` : `make files-restore f=backups/files-AAAAMMJJ-HHMMSS.tar.gz` ;
    puis `make files-check` doit afficher `missing: 0` ;
  * pour les **seules images de démonstration**, les recopier depuis la recette :
    `mkdir -p web/sites/default/files/demo && cp recipes/riad_demo_content/content/file/*.webp web/sites/default/files/demo/`
    puis `make drush c="cr"`.
* Un dump d'avant la V1 a été restauré, puis mis à niveau avec `updb`, `config:import` et `make demo-install` :
  le résultat est identique à une installation vierge (aucun doublon).
* Le dump contient le compte administrateur de l'environnement d'origine. Pour reprendre la main :
  `make drush c="user:login --name=riad_admin --uri=http://localhost:8081"` (lien à usage unique), ou
  `make drush c="user:password riad_admin '<nouveau mot de passe>'"`.
* Le dump embarque aussi le journal `watchdog` de l'origine : des erreurs anciennes n'indiquent pas un problème
  du poste (faire `make drush c="watchdog:delete all -y"` pour repartir d'un journal propre).

### Sauvegarde de démonstration versionnable ?

Non en l'état : le dump de la V1 contient un compte administrateur (empreinte de mot de passe, e-mail provisoire),
des sessions, des caches et des journaux. Rien n'a été ajouté au dépôt. Le chemin reproductible est le
scénario 2 : la recette recrée le même contenu. Si un dump de démonstration est un jour souhaité, il faudra le
produire sur une base anonymisée (comptes, journaux et caches exclus), le contrôler, puis le publier plutôt comme
pièce d'une *release* GitHub que dans l'historique Git.

## F. Configuration Drupal

`config/sync/` contient la configuration **exportée** (types de contenu, champs, vues, blocs, rôles, modules
activés…). Elle ne contient **pas** le contenu éditorial (§ G).

```bash
make drush c="config:status"        # compare la base et config/sync
make drush c="config:import -y"     # applique config/sync à la base (alias : cim)
make drush c="config:export -y"     # écrit la base dans config/sync (alias : cex) — développement uniquement
make drush c="cr"                   # vider les caches
```

* **Détecter une configuration manquante ou divergente** : `config:status` liste `Only in sync dir`
  (à importer), `Only in DB` (à exporter ou à abandonner) et `Different`.
* **Ne pas écraser la configuration d'un autre environnement** : `config:import` **supprime** ce qui n'est plus
  dans `config/sync`. Avant un import sur autre chose qu'un poste jetable : `make db-dump`, puis
  `config:status` pour prévisualiser. Après un `config:export`, relire `git diff config/sync` avant de commiter.
* Une **surcharge** de `settings.php` (par exemple le destinataire du formulaire de contact via
  `CONTACT_FORM_RECIPIENT`) n'est ni exportée ni visible dans `config:status`. Pour la voir :
  `make drush c="config:get contact.form.contact recipients --include-overridden"`.
* Après `composer install`, vérifier les modules attendus : `make drush c="pm:list --status=enabled --filter=paragraphs"`.
* **Index de recherche** : `config:import` crée le serveur Search API et l'index `rooms`, mais ne les remplit pas. Après
  `config:import` (et après `make demo-install` s'il vient ensuite), contrôler `make drush c="search-api:status"` : si les
  colonnes « Indexed » et « Total » ne sont pas égales, ou si la page `/recherche-chambres` est vide alors que des chambres
  existent :

  ```bash
  make drush c="search-api:rebuild-tracker rooms"
  make drush c="search-api:index rooms"
  make drush c="cr"
  ```

  Un contenu « chambre » enregistré ensuite est réindexé automatiquement. Détails : [SEARCH-API.md](SEARCH-API.md).

## G. Contenus et médias

**Configuration ≠ contenu.** `config:import` recrée la structure du site (types, champs, vues, placement des
blocs), pas les contenus de la base : nœuds, termes, médias, paragraphes, blocs de contenu. Ceux-ci viennent
soit d'un dump (scénario 1), soit de la **recette** `recipes/riad_demo_content` (scénario 2).

```bash
make demo-install     # = drush recipe ../recipes/riad_demo_content   (à lancer APRÈS config:import)
```

Ce que la recette crée, avec des UUID stables (`recipes/riad_demo_content/content/`) :

* 5 chambres et 6 services, leurs 17 termes (types de chambre, équipements, catégories de services) et 13 alias d'URL ;
* 20 médias et 20 fichiers (20 photographies de tiers, `.webp`, copiées dans `web/sites/default/files/demo/` ; voir [IMAGE-LICENSES.md](IMAGE-LICENSES.md)) ;
* la **page d'accueil** (`landing_page`, alias `/accueil`) et ses 7 sections Paragraphs (dont la galerie), rattachées au nœud, et la page `/credits-photos` ;
* 3 blocs « Hero » (pages `/chambres`, `/services`, `/contact`) avec leur paragraphe, et 2 blocs simples
  (coordonnées ; mention de confidentialité, désactivée) pour `/contact`.

Relations entre entités : elles passent par les UUID, donc l'ordre n'a pas d'importance à l'intérieur de la
recette. L'ordre à respecter est **configuration, puis recette** (les placements de blocs sont de la
configuration qui pointe vers des blocs de contenu).

* **Rejouable sans doublon** : une entité dont l'UUID existe déjà est ignorée. Vérifié : deux passages donnent
  13 nœuds, 11 paragraphes, 5 blocs, 20 médias, 17 termes.
* **Elle ne met pas à jour** un contenu modifié à la main. Pour repartir de l'état d'origine :
  `make demo-reset DRY=1` (aperçu), `make demo-reset`, puis `make demo-install`.
* Les vues (`riad_rooms`, `riad_services`, `riad_home`) n'ont besoin d'aucune donnée propre : elles affichent
  les nœuds existants. Les introductions de `/chambres` et `/services` sont dans la configuration des vues.
* Les images sont des **photographies provisoires de tiers**, pas des photographies du riad (voir `docs/IMAGE-LICENSES.md`).
* Détails et régénération de la recette : [recipes/riad_demo_content/README.md](../recipes/riad_demo_content/README.md).

## H. Checklist de validation

Remplacer `8081` par votre `WEB_PORT`.

- [ ] `make ps` : les 4 conteneurs sont `running` (mariadb `healthy`).
- [ ] `make drush c="status"` : Drupal 11.4.x, base `Connected`.
- [ ] Pages en HTTP 200 : `for u in / /accueil /chambres /services /contact /chambre/suite-atlas /service/hammam-traditionnel /user/login; do curl -s -o /dev/null -w "$u %{http_code}\n" http://localhost:8081$u; done`
- [ ] Accueil : 7 sections (hero, présentation « Notre maison », sélection de chambres, éditorial, sélection de services, galerie, appel à l'action) ; le lien « Découvrez le Riad » mène à `#notre-maison`.
- [ ] 5 chambres sur `/chambres` et 6 services sur `/services`.
- [ ] `/recherche-chambres` : 5 chambres, curseurs capacité et prix visibles ; `make drush c="search-api:status"` : 100 % (sinon § F « Index de recherche »).
- [ ] `ls web/libraries/nouislider/nouislider.min.js` : le fichier existe.
- [ ] Les images s'affichent (aucune 404 dans l'onglet réseau du navigateur) ; sinon voir § E « fichiers ».
- [ ] Compteurs attendus pour la démo : 13 nœuds, 11 paragraphes, 5 blocs, 20 médias, 20 fichiers, 17 termes, 13 alias.
- [ ] `make drush c="config:status"` : `No differences between DB and sync directory`.
- [ ] `make drush c="cr"` se termine par `Cache rebuild complete`.
- [ ] `make drush c="watchdog:show --severity-min=3"` : aucune erreur récente.
- [ ] Formulaire `/contact` : champs vides, e-mail invalide et envoi trop rapide (< 5 s) refusés ; un envoi valide
      affiche **un seul** message de confirmation et le courriel apparaît dans Mailpit (voir ci-dessous).
- [ ] `make files-check` : « missing: 0 » (tous les fichiers référencés existent).

### Tester le formulaire de contact (Mailpit)

En local, PHP envoie les courriels à **Mailpit** (`sendmail_path` de `docker/php/php.ini`, binaire `mailpit sendmail`
copié dans l'image par le `Dockerfile`) : rien ne part vers l'extérieur. Envoyer un message depuis `/contact`, puis
l'ouvrir sur `http://localhost:8025` (ou lire `curl -s http://localhost:8025/api/v1/messages`). Les messages de
Mailpit ne survivent pas à son redémarrage.

* Le destinataire est celui de la configuration (adresse du riad) ou, si elle est définie, `CONTACT_FORM_RECIPIENT`
  (à renseigner dans `.env`, puis `docker compose up -d php`).
* Si l'envoi échoue (par exemple `docker compose stop mailpit`), seul le message d'erreur s'affiche et le formulaire
  garde la saisie : le module `riad_contact` empêche le double message du cœur (voir son README).
* Image PHP à reconstruire après un `git pull` qui modifie `docker/php/` : `make build && make up`.

## I. Dépannage

| Symptôme | Diagnostic | Solution |
|---|---|---|
| `make up` échoue ou un conteneur redémarre | `make ps` ; `make logs s=mariadb` | Port déjà pris : changer `WEB_PORT`/`DB_PORT`/`MAILPIT_PORT` dans `.env`. `.env` absent : `make env`. |
| `Access denied for user` / base inaccessible | `.env` et `docker compose exec mariadb env \| grep MARIADB` | Les mots de passe sont **créés au premier démarrage** du volume. Si `.env` a changé après coup : `docker compose down -v` (⚠ efface la base locale), puis `make up`. |
| Page blanche ou HTTP 500 | `make logs s=php` ; `make drush c="watchdog:show --severity-min=3"` | `settings.php` absent : `make settings`. `vendor/` absent : `make composer c="install"`. Puis `make drush c="cr"`. |
| `The provided host name is not valid` (HTTP 400) | URL d'accès | Seuls `localhost` et `127.0.0.1` sont autorisés (`settings.docker.php`) : utiliser `http://localhost:PORT`. |
| `Permission denied` sur `files/` ou `settings.php` | `ls -ld web/sites/default web/sites/default/files` | `HOST_UID`/`HOST_GID` doivent être ceux de votre utilisateur (`id -u`, `id -g`) : corriger `.env`, `make build`, `make up`. `settings.php` est en lecture seule après l'installation : `chmod u+w`. |
| `drush sql:query`/`sql:cli` : `TLS/SSL error: SSL is required, but the server does not support it` | commande Drush `sql:*` | Le client MariaDB de l'image exige TLS. Ajouter `--extra=--skip-ssl` en appelant Drush directement (`docker compose exec -u www-data php vendor/bin/drush sql:query --extra=--skip-ssl "…"`) ou utiliser `make db-cli` / `make db-dump` / `make db-import`. |
| `config:status` affiche des écarts | `make drush c="config:status"` | Écarts après restauration d'un ancien dump : `config:import -y`. Écarts sur une base à jour : une modification faite dans l'administration n'est pas exportée (`config:export` puis relire `git diff`), ou à écarter. |
| Médias absents / images 404 | `ls web/sites/default/files/demo` | Voir § E « fichiers » : restaurer l'archive des fichiers ou recopier les images de la recette. |
| Erreur Composer (mémoire, réseau, lock) | message de `composer install` | Relancer ; la mémoire n'est pas limitée dans le conteneur. Vérifier la connexion. N'utilisez pas `composer update` : `composer.lock` fixe les versions validées. |
| `drush : command not found` / erreur Drush | `make drush c="status"` | Toujours passer par `make drush c="…"` (Drush est dans `vendor/` du conteneur, pas sur le poste). `vendor/` absent : `composer install`. |
| Journal `watchdog` plein d'erreurs anciennes | dates des entrées | Elles viennent d'un dump restauré : `make drush c="watchdog:delete all -y"`, puis refaire le test. |
| Formulaire : « Impossible d'envoyer le courriel » | `make drush c="watchdog:show --type=mail"` ; `make ps` (mailpit démarré ?) | Image PHP ancienne (sans `mailpit sendmail`) : `make build && make up`. Mailpit arrêté : `make up`. En production : voir DEPLOYMENT.md. |

## Sauvegarder

```bash
make backup          # backups/db-<date>.sql.gz + files-<date>.tar.gz + backup-<date>.sha256 (même horodatage)
cd backups && sha256sum -c backup-<date>.sha256
```

`make db-dump` et `make files-dump` produisent chacun leur moitié. **Une base seule ne restaure pas les images.**
Voir [MIGRATION.md](MIGRATION.md) pour le transfert vers un hébergeur.

## Ce qui a été testé

Sur un **clone neuf** du dépôt (branche `release/riad-atlas-v1`), avec `COMPOSE_PROJECT_NAME`, ports et volumes
distincts de l'environnement de travail (la base de travail n'a jamais été touchée) :

* `make env`, `make build`, `make up`, `make settings`, `composer install` : OK ;
* installation vierge (`site:install --existing-config` + `make demo-install`) : `config:status` propre, compteurs
  attendus, 8 pages en HTTP 200, 23 images sur 23 en 200, aucune erreur au journal ;
* restauration d'un dump antérieur à la V1 + `updb` + `config:import` + `make demo-install` : état identique, sans doublon ;
* restauration du dump V1 (`make db-dump`) avec un dossier de fichiers vide : site complet, images en 404 jusqu'à
  la recopie des images de la recette, puis 23 sur 23 en 200 ;
* formulaire de contact : refus des champs vides, d'une adresse invalide, des envois trop rapides et du champ piège ;
  un envoi valide donne un seul message de confirmation et arrive dans Mailpit ; transport arrêté : erreur seule, saisie
  conservée (testé après la mise en place de Mailpit, sur l'environnement de travail).

**Non testé** : une réinstallation depuis le dépôt GitHub public après le push (le clone venait du dépôt local, à
l'identique), macOS/Windows, et un dump complet accompagné d'une archive `files/` réelle.
