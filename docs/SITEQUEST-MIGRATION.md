# Sitequest (offre gratuite) : audit et plan de migration de Riad Atlas V1

> **Document préparatoire.** Aucun compte créé, aucun message envoyé au support, aucun transfert ni déploiement.
> Audit du **2026-11-26**, à partir des pages officielles de Sitequest (marketing, documentation, API, conditions) ;
> aucun article de tiers. Ces pages sont **sans date de publication** (sauf les conditions : « Last changed :
> 23.02.2026 ») : tout est à reconfirmer auprès de l'hébergeur avant de s'y fier. Procédure générale :
> [MIGRATION.md](MIGRATION.md) ; points de production : [DEPLOYMENT.md](DEPLOYMENT.md).

## Verdict

**Compatible sous conditions, non démontré.** L'offre gratuite offre l'essentiel sur le papier (1 Go, 1 base MariaDB,
SSL, PHP 8.2 à 8.5, SSH et Composer cités), mais **trois points décisifs ne sont documentés nulle part** : le dossier
racine du site (`web/`), la réécriture d'URL (`.htaccess`) et l'envoi d'e-mails. Sans leur confirmation, on ne peut pas
affirmer que Riad Atlas fonctionnera. Le plus économique est de poser les questions du § « Questions au support »
**avant** toute migration.

## Légende des statuts

* **Confirmé** : écrit par une source officielle, avec la portée indiquée (gratuit, payant, ou « tous les webspaces »).
* **Non confirmé** : aucune source officielle trouvée (pas d'inférence).
* **Indisponible (gratuit)** : écrit comme impossible sur l'offre gratuite.
* **À demander** : point à poser au support.

## Tableau de compatibilité

| Critère | Statut | Ce que disent les sources | Portée |
|---|---|---|---|
| Drupal 11 | **Non confirmé** · à demander | « The latest stable Drupal, installed with Drush » (page Drupal) ; pas de numéro de version, pas d'offre Drupal gratuite explicite | offres payantes |
| PHP | **Confirmé** | « PHP 8.2, 8.3, 8.4 and 8.5 », version choisie par webspace. L'API accepte aussi 8.1 (incohérence mineure). Le projet exige ≥ 8.3 | « même infrastructure, quelle que soit l'offre » (gratuit non nommé) |
| Extensions PHP | **Non confirmé** · à demander | aucune liste, pas de `phpinfo` documenté | n/a |
| SSH | **Confirmé** (gratuit non nommé) | « Every webspace has SSH and SFTP » ; **clé publique uniquement**, pas de mot de passe ; shell confiné au webspace, **pas de root** | tous les webspaces |
| Composer | **Confirmé** (limites inconnues) | « Run PHP / composer / git / mysql against your webspace's database » ; limites mémoire/temps d'un `composer install` : non trouvées (« Cgroup limits apply ») | tous les webspaces |
| Drush | **Non confirmé** pour le gratuit | cité sur la page Drupal (« Drush and Composer over SSH », offres payantes) ; absent de la documentation. Drush est dans `vendor/` du projet : il ne dépend que de PHP en ligne de commande | payant |
| MariaDB | **Confirmé** (version majeure) | « MariaDB 11 » ; gratuit : **1 base** ; hôte **`localhost` uniquement** (pas d'accès distant) ; taille maximale non trouvée. Le projet exige MariaDB ≥ 10.6 | général / gratuit |
| DocumentRoot sur `/web` | **Non confirmé** · **bloquant** | aucune option de réglage ; la doc SSH parle de `htdocs/` « or similar », d'autres pages de `public_html` ; la liaison de domaine ne mentionne aucun sous-dossier ; l'installateur de CMS « wipes existing content » dans le docroot | n/a |
| Fichiers et permissions | **Confirmé** (partiel) | `chmod` possible (API) ; le shell tourne sous l'utilisateur du webspace ; propriétaire du processus PHP : non trouvé | tous les webspaces |
| SSL | **Confirmé** | « 1 GB NVMe, 1 database, SSL and a subdomain » ; « Every webspace gets a free SSL certificate » | gratuit |
| Sous-domaine | **Confirmé** (format flou) | sous-domaine Sitequest fourni (`<sous-domaine>.site.quest` pour SSH) ; la doc API cite aussi `*.sitequest.eu` : format exact non établi | gratuit |
| Domaine personnalisé | **Indisponible (gratuit)** | « The free webspace runs under its Sitequest subdomain and cannot link custom domains » (la FAQ dit « Yes » : contradiction, la documentation prévaut) | gratuit |
| Cron | **Non confirmé** · à demander | rien de documenté. Le projet a le cron automatique de Drupal (`automated_cron`, toutes les 3 h), qui tourne sur les requêtes | n/a |
| E-mails (PHP, SMTP) | **Non confirmé** · **bloquant** | rien sur `mail()`, sendmail, SMTP sortant ni ports. La page « E-mail » (boîtes sur domaine propre) est « Planned feature », sans date | n/a |
| Stockage (1 Go) | **Confirmé** ; le projet **tient** | voir « Poids du projet » ci-dessous | gratuit |
| Sauvegardes | **Non confirmé** | « daily backups » annoncé pour les webspaces (journal du 27 avril 2026), sans rétention, restauration ni mention du gratuit ; conditions : « You are responsible for maintaining your own backups » | général |
| Réécriture d'URL / `.htaccess` | **Non confirmé** · **bloquant** | serveur « OpenLiteSpeed » mentionné ; rien sur `.htaccess` ni la réécriture, indispensables aux URL propres de Drupal (`/chambres`) | n/a |
| Paramètres PHP (mémoire, upload, durée) | **Non confirmé** | « 256 MB PHP memory limit » annoncé **pour les offres payantes** seulement ; aucune valeur pour le gratuit | payant |
| Bande passante | **Confirmé** (API) | quota gratuit : `bandwidthGb: 10` (période non précisée) ; « Unlimited traffic » seulement en payant | gratuit |
| Évolution vers le payant | **Indisponible (gratuit)** | « Free webspaces cannot be upgraded — delete and recreate as paid » ; une fois supprimé, **on ne peut pas recréer de webspace gratuit** (un par compte) | gratuit |

### Poids du projet (tient dans 1 Go)

| Élément | Taille mesurée en local |
|---|---|
| Dépendances (`web/core` 161 Mo, `vendor` 44 Mo, `web/modules/contrib` 11 Mo) | ≈ 216 Mo |
| Code du projet, recettes, config | ≈ 4 Mo |
| Fichiers publics utiles (13 médias, sans les dérivés régénérés) | ≈ 4 Mo (archive : 1,6 Mo) |
| Base de données (147 tables, caches inclus) | ≈ 36 Mo (dump compressé : 1,9 Mo) |
| Dérivés d'images (`styles/`) | quelques dizaines de Mo, régénérés à la demande |
| **Total estimé** | **≈ 300 Mo**, marge d'environ 700 Mo (la base compte-t-elle dans le Go ? non précisé) |

Une première visite pèse environ 250 à 430 Ko selon la page (mesuré en local, sans compression) : le quota de 10 Go
représenterait de l'ordre de dizaines de milliers de visites, **si** la période est mensuelle (non précisé).

## Exigences du projet comparées à Sitequest

| Exigence | Valeur (source dans le projet) | Sitequest |
|---|---|---|
| PHP | ≥ 8.3 (`composer.lock`, Drupal 11.4.14) ; testé en 8.4 | 8.2 à 8.5 : **OK** avec 8.3 ou 8.4 |
| Extensions | exigées par `composer.lock` : `dom`, `filter`, `gd`, `hash`, `json`, `pcre`, `pdo`, `reflection`, `session`, `simplexml`, `spl`, `tokenizer`, `xml`, `zlib`, `date` ; `mbstring` et `iconv` ont un substitut. En pratique : `pdo_mysql`, `opcache` (recommandé), et **GD avec WebP** (les styles d'image produisent du `.webp`) | **non documentées** |
| MariaDB | ≥ 10.6 (cœur) ; 10.11 en local | « MariaDB 11 » : **OK** |
| Mémoire PHP | minimum 64 Mo (cœur) ; 256 Mo en local | 256 Mo annoncés en payant, gratuit **inconnu** |
| Upload / POST | 32 Mo / 64 Mo en local ; la démo n'en demande pas | inconnu |
| Durée d'exécution | illimitée en local ; installation (~20 s) et import | inconnue |
| SSH, Composer, Git | Composer et Git pour installer ; PHP en CLI pour Drush | cités (tous les webspaces) |
| Racine publique | `web/` | **inconnu** |
| Réécriture d'URL | `.htaccess` de Drupal | **inconnue** |
| Cron | cron automatique (3 h) suffisant pour la démo | inconnu |
| E-mails | un envoi par message de contact | **inconnu** |
| Permissions `files/` | inscriptible par PHP | partiel |

## Le point DocumentRoot en détail

Le projet utilise la structure Composer : seul `web/` est public ; `vendor/`, `config/`, `composer.json` et
`recipes/` restent **au-dessus**. Rien n'indique que Sitequest permette de choisir ce dossier : la doc cite un dossier
racine du site (`public_html`, ou `htdocs/`) et un exemple de chemin `/home/ws_xxxxx/public_html`.

**Règle : aucun secret ni code applicatif dans le dossier public.** Précision utile : Drupal impose un fichier
`web/sites/default/settings.php` dans le dossier public (il s'exécute, il n'est pas servi en texte). Pour respecter la
règle, ce fichier ne contiendra qu'**une ligne d'inclusion** ; les identifiants de base, le sel et le SMTP vivent dans
un fichier **hors du dossier public** (voir « Configuration cible »).

| Cas | Que faire |
|---|---|
| **A. Le docroot peut pointer vers `…/riad-atlas/web`** | cible idéale : aucune adaptation |
| **B. Docroot fixe `public_html`, lien symbolique autorisé** | cloner dans `~/riad-atlas/` et remplacer `public_html` par un lien vers `riad-atlas/web`. À valider : liens suivis par le serveur, confinement du shell |
| **C. Docroot fixe `public_html`, pas de lien** | y copier le contenu de `web/` (`index.php`, `core/`, `modules/`, `themes/`, `sites/`) et placer `vendor/`, `config/` **à côté** de `public_html` (le chargement `../vendor/autoload.php` de Drupal reste valable). Demande une procédure de copie à chaque mise à jour et vérifie que Composer n'écrit pas dans `web/` |
| **D. Rien de tout cela n'est possible** | **ne pas** déployer en mettant le projet entier dans le dossier public. Choisir un autre hébergement (par exemple un VPS Sitequest avec root, à partir de 2,99 €/mois d'après leurs pages, ou un autre hébergeur européen) |

La structure du projet **n'est pas modifiée** tant que le support n'a pas répondu.

## Bloqueurs

1. **Dossier racine** non réglable sur `web/` (non documenté).
2. **Réécriture d'URL** sur OpenLiteSpeed non documentée : sans elle, seule la page d'accueil répondrait.
3. **Envoi d'e-mails** non documenté : sans SMTP sortant, le formulaire de contact échoue (et affiche l'erreur, pas une fausse confirmation).
4. **Extensions PHP, dont GD avec WebP**, non documentées (vérifiables seulement une fois le webspace créé).
5. **Évolution impossible** : le gratuit ne se convertit pas en payant ; supprimer un webspace gratuit est **irréversible** (pas de second gratuit).

Pas bloquants mais à connaître : pas de SLA chiffré (« do not guarantee uninterrupted or error-free operation »),
sauvegardes à notre charge, limites CPU/RAM non chiffrées (« excessive shared resources »), quota de 10 Go de bande
passante, tâches lourdes ou longues renvoyées vers un VPS.

## Questions à poser au support (rien n'a été envoyé)

1. Peut-on définir le **dossier racine** d'un webspace (ou d'un sous-domaine) sur un sous-dossier tel que `riad-atlas/web` ? Sinon, un lien symbolique pour `public_html` est-il suivi ? Quel est le chemin exact (`public_html` ou `htdocs`) ?
2. **`.htaccess` et la réécriture d'URL** sont-ils pris en charge sur OpenLiteSpeed (règles de Drupal : `RewriteRule ^ index.php`) ?
3. Peut-on **envoyer des e-mails** depuis PHP (`mail()`/sendmail) ou en **SMTP sortant** (ports 465/587 ouverts) ? Y a-t-il des limites d'envoi ?
4. Liste des **extensions PHP** installées, dont `gd` **avec WebP**, `pdo_mysql`, `intl`, `opcache`, `zip`, `xml`, `mbstring`.
5. Valeurs de `memory_limit`, `max_execution_time`, `upload_max_filesize` et `post_max_size` sur l'offre **gratuite** ; peut-on les modifier (`.user.ini`) ?
6. **SSH, Composer et `git clone` fonctionnent-ils sur l'offre gratuite** ? Limites de mémoire et de durée d'un `composer install` ? `tar`, `gzip`/`zcat`, `mysqldump` sont-ils disponibles ?
7. Comment **créer la base** et obtenir ses identifiants (hors installateur de CMS) ? Taille maximale ? Le Go inclut-il la base ?
8. **Cron** : peut-on planifier une tâche (URL ou commande) ?
9. **Sauvegardes** : l'offre gratuite en a-t-elle ? Rétention, restauration en libre-service ?
10. **Quota de bande passante** de 10 Go : mensuel ? Que se passe-t-il au dépassement ?
11. **Inactivité, suspension, suppression automatique** d'un webspace gratuit ? Publicité ?
12. **Drupal 11** est-il supporté sur le gratuit ? L'installateur « Drupal » accepte-t-il un projet Composer existant ?
13. Format exact du **sous-domaine gratuit** (`.site.quest` ou `.sitequest.eu`) et HTTPS actif dès la création ?
14. Pour un passage au payant : que devient le contenu (puisque l'API dit « delete and recreate ») ?

## Plan de migration spécifique à Sitequest (à ne pas exécuter avant réponses)

Légende : **[Panel]** tableau de bord ; **[SSH]** ; **[Composer]** ; **[Drush]** (`vendor/bin/drush`, PHP en CLI seulement) ; **[SFTP]**.

| # | Étape | Détail | Outils |
|---|---|---|---|
| 1 | Compte et webspace | Créer le webspace **gratuit** (un seul par compte ; **ne jamais le supprimer pour « recommencer »** : irréversible). Déposer sa **clé publique SSH** (pas de mot de passe). Noter le sous-domaine. | Panel |
| 2 | Base MariaDB | Obtenir nom, utilisateur, mot de passe de la base (hôte `localhost`). Procédure manuelle à confirmer (Q7). | Panel |
| 3 | PHP | Choisir **PHP 8.4** (testé ; 8.3 au minimum). Contrôler : `php -v`, `php -m`, `php -r 'var_dump(gd_info()["WebP Support"]);'`, `memory_limit`. | Panel + SSH |
| 4 | DocumentRoot | Appliquer le cas A, B ou C ci-dessus, selon les réponses Q1 et Q2. Tester la réécriture d'URL avec une page de test avant d'installer Drupal. | Panel / SSH |
| 5 | Code | `git clone --branch release/riad-atlas-v1 https://github.com/khalilit/riad-atlas.git ~/riad-atlas` (dépôt public). Aucun fichier privé n'est transféré. | SSH |
| 6 | Dépendances | `cd ~/riad-atlas && composer install --no-dev --optimize-autoloader`. **Plan B si limites** : construire en local (`composer install --no-dev`) et envoyer `vendor/` et `web/core/` (≈ 216 Mo) par SFTP, plus lent et sans garantie sur `tar`. | SSH + Composer |
| 7 | `settings.php` | Créer le fichier privé hors du dossier public (voir ci-dessous), puis `web/sites/default/settings.php` avec l'inclusion seule. | SSH |
| 8 | Base | **A (recommandée)** : `vendor/bin/drush site:install --existing-config -y --account-name=<admin> --account-mail=<adresse réelle> --account-pass=<mot de passe fort>` puis `vendor/bin/drush recipe ../recipes/riad_demo_content` (crée aussi les images de démonstration). **B** : `zcat db-<date>.sql.gz \| mysql -u<utilisateur> -p <base>` après envoi du dump par `scp` (`zcat`/`gunzip` à confirmer). | SSH + Drush / mysql |
| 9 | Fichiers médias | Avec A : rien à faire (la recette copie les 13 images). Avec B : extraire `files-<date>.tar.gz` dans `web/sites/default/` (si `tar` existe) ou envoyer `files/demo/` par SFTP ; droits d'écriture pour l'utilisateur PHP. Puis `vendor/bin/drush php:script scripts/check-files.php` doit afficher `missing: 0`. | SFTP / SSH |
| 10 | Configuration | Avec A : déjà importée par `site:install --existing-config`. Avec B : `vendor/bin/drush config:status` (attendu : aucune différence), sinon `config:import -y`. | Drush |
| 11 | Caches et mises à jour | `vendor/bin/drush updb -y` puis `vendor/bin/drush cr`. | Drush |
| 12 | Vérification | Checklist de recette ci-dessous. | navigateur + Drush |

Seules les étapes 1, 2, 3 (réglage) et 4 passent par le tableau de bord ; 5 à 11 demandent **SSH**, 6 demande
**Composer**, 8, 10 et 11 demandent **Drush**.

### Retour arrière

Les webspaces gratuits n'ont **aucune sauvegarde ni restauration documentées** : on part du principe qu'il n'y en a pas.

* **Avant toute étape destructive** : sauvegarde locale (`make backup`) et, sur le serveur, dump de la base et copie des fichiers.
* **Échec avant l'étape 8** : supprimer le dossier `~/riad-atlas` (code seul), la base est intacte.
* **Échec à partir de l'étape 8** : vider la base (supprimer ses tables) et rejouer, ou restaurer le dump pris avant ; recloner le code. **Ne pas supprimer le webspace.**
* **Le code** se rétablit toujours par `git` (`git checkout <commit>`).
* Garder la procédure de l'installateur de CMS à l'écart : il **efface** le contenu du dossier racine.

## Configuration cible

Fichier privé **hors du dossier public**, non versionné, créé sur le serveur (`~/riad-atlas-private/settings.prod.php`) :

```php
$databases['default']['default'] = [
  'driver' => 'mysql',
  'host' => 'localhost',
  'port' => '3306',
  'database' => '<fourni par l’hébergeur>',
  'username' => '<fourni par l’hébergeur>',
  'password' => '<fourni par l’hébergeur>',
  'prefix' => '',
  'namespace' => 'Drupal\\mysql\\Driver\\Database\\mysql',
  'autoload' => 'core/modules/mysql/src/Driver/Database/mysql/',
];
$settings['hash_salt'] = '<généré sur le serveur>';
$settings['config_sync_directory'] = '../config/sync';
$settings['trusted_host_patterns'] = ['^<sous-domaine>\.site\.quest$'];
// Destinataire de la V1 : adresse communiquée hors dépôt (variable CONTACT_FORM_RECIPIENT si l'hébergeur
// sait fournir des variables d'environnement, sinon directement ici).
$config['contact.form.contact']['recipients'] = ['<adresse V1>'];
```

`web/sites/default/settings.php` (créé sur le serveur, non versionné) : le contenu de `default.settings.php` plus une
ligne `include '/chemin/absolu/vers/riad-atlas-private/settings.prod.php';`.

Valeurs de production : PHP 8.4, MariaDB 11, HTTPS (certificat fourni), erreurs masquées (déjà
`system.logging.error_level: hide`), `files/` inscriptible par PHP, aucun dossier privé configuré.

### Messagerie

Rien ne garantit l'envoi de courriels depuis un webspace : prévoir un **SMTP externe**. Le cœur de Drupal 11.4 fournit
le transport `symfony_mailer` (**marqué « Experimental »** ; testé en local contre Mailpit, avec succès et en panne).
Ajouter au fichier privé :

```php
$config['system.mail']['interface']['default'] = 'symfony_mailer';
$config['system.mail']['mailer_dsn'] = [
  'scheme' => 'smtp', 'host' => '<hôte SMTP>', 'port' => 587,
  'user' => '<identifiant>', 'password' => '<mot de passe>', 'options' => [],
];
$config['system.site']['mail'] = '<adresse expéditrice autorisée par le prestataire>';
```

* **Aucun identifiant dans le dépôt** : ils restent dans le fichier privé du serveur.
* L'expéditeur par défaut est `contact@riad-atlas-marrakech.com` ; or ce domaine n'est **pas lié** au webspace gratuit :
  sans SPF/DKIM aligné, les messages risquent le spam ou le rejet. Pour la démo, utiliser une adresse d'expédition
  que le prestataire SMTP vérifie (ligne `system.site` ci-dessus). Le destinataire reste `CONTACT_FORM_RECIPIENT` / la
  valeur du fichier privé.
* Critères pour choisir le prestataire : serveur européen de préférence, ports sortants compatibles avec l'hébergeur
  (Q3), offre gratuite suffisante pour une démo. **Aucun prestataire n'a été vérifié ici.**
* Le module `riad_contact` garantit qu'un envoi en échec n'affiche **pas** de confirmation.
* **Test de réception réel après publication, avec votre accord** : un seul message depuis `/contact`, boîte surveillée ;
  en cas d'échec, `drush watchdog:show --type=mail`. Aucun message n'est envoyé aujourd'hui.

## Avis sur l'offre gratuite

Adaptée, **si les trois points bloquants sont levés**, à une **démo publique temporaire** : 1 Go suffit, SSL inclus,
SSH et Composer cités. **Pas** à une production commerciale, faute de preuves et pour ces raisons : aucun SLA chiffré,
sauvegardes à notre charge, limites de ressources non chiffrées, quota de bande passante de 10 Go, pas de domaine
propre (donc pas de `riad-atlas-marrakech.com`), pas de mise à niveau (il faudra **recréer** le site sur une offre
payante, avec le même chemin de migration), plateforme publique depuis le 16 avril 2026 seulement (peu de recul).
Performances (CPU/RAM) : aucune donnée chiffrée, à mesurer après la mise en place.

## Checklist de recette publique

- [ ] `https://<sous-domaine>.site.quest/` répond en HTTPS (certificat valide) ; HTTP redirigé.
- [ ] `/`, `/chambres`, `/services`, `/contact`, `/chambre/suite-atlas`, `/service/hammam-traditionnel` : HTTP 200 (**les URL propres prouvent la réécriture**).
- [ ] Accueil : titre et méta-description (code source), 6 sections, lien `#notre-maison`.
- [ ] 13 médias visibles, aucune 404 d'image ; `drush php:script scripts/check-files.php` : `missing: 0`.
- [ ] 5 chambres, 6 services ; footer sans « Propulsé par Drupal » ; logo sans effet au survol.
- [ ] `drush config:status` : aucune différence ; `drush cr` OK ; `drush watchdog:show --severity-min=3` : aucune erreur.
- [ ] `drush config:get contact.form.contact recipients --include-overridden` : l'adresse V1.
- [ ] Formulaire : champs vides, e-mail invalide, envoi trop rapide refusés ; **test réel de réception** (avec accord) : un seul message de confirmation et le courriel reçu ; aucun message d'erreur.
- [ ] Aucun fichier sensible exposé : `/vendor/`, `/composer.json`, `/config/sync/`, `/recipes/`, `/sites/default/settings.php` (doit être vide ou refusé), `/sites/default/files/php/` ne sont pas lisibles.
- [ ] Mention de confidentialité : toujours **désactivée** tant que son texte n'est pas validé.
- [ ] Compte administrateur : adresse réelle et mot de passe fort.

## Chemin recommandé pour publier la démo

1. Valider avec vous les **14 questions** et décider de leur envoi au support (rien n'est envoyé).
2. Si les réponses sont favorables (au minimum Q1, Q2, Q3, Q4) : créer le webspace gratuit, exécuter le plan ci-dessus
   (installation vierge, scénario A), puis la recette publique.
3. Si le dossier racine ou la réécriture d'URL sont impossibles : ne pas déformer le projet ; passer à un VPS Sitequest
   ou à un autre hébergeur européen (par exemple OVHcloud, à vérifier), avec la même procédure.
4. Les images définitives et la mention de confidentialité restent des étapes ultérieures.

## Sources (consultées le 2026-11-26)

Pages officielles de Sitequest : [offres](https://site.quest/en/webhosting/),
[Drupal](https://site.quest/en/webhosting/drupal/), [statique](https://site.quest/en/webhosting/static/),
[journal des versions](https://site.quest/en/changelog/), [documentation](https://site.quest/en/docs/),
[webspaces](https://site.quest/en/docs/webspace/), [accès SSH](https://site.quest/en/docs/webspace/ssh-access/),
[liaison de domaine](https://site.quest/en/docs/webspace/link-domain/),
[installation d'un CMS](https://site.quest/en/docs/webspace/install-cms/),
[version de PHP](https://site.quest/en/docs/webspace/php-version/),
[déploiement](https://site.quest/en/docs/integrations/deploy-webspace/),
[API webspaces](https://site.quest/en/docs/api/webspaces/), [API fichiers et SSH](https://site.quest/en/docs/api/webspace-ssh-files/),
[VPS](https://site.quest/en/vps/), [e-mail](https://site.quest/en/email/),
[conditions](https://site.quest/en/legal/terms/) et [usage acceptable](https://site.quest/en/legal/aup/)
(dernière modification : 23.02.2026).

**Limites de cet audit** : lecture automatisée de pages publiques ; la fin de la page « API webspaces » n'a pu être
lue qu'en partie ; plusieurs informations n'existent que sur les pages commerciales et sont à confirmer. Les
incohérences relevées (FAQ et documentation sur le domaine propre, `htdocs` / `public_html`, `.site.quest` /
`.sitequest.eu`, PHP 8.1 ou 8.2 minimum) sont signalées, pas tranchées.
