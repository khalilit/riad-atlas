# Mise en production : notes et points de contrôle

> **Document purement informatif.** Rien dans ce dépôt ne déploie le site. La procédure de transfert est décrite dans
> [MIGRATION.md](MIGRATION.md). Aucun compte d'hébergement n'a été créé, aucun transfert effectué.

## Principes

* **Local ≠ production.** Le `.env`, `docker-compose.yml` et `settings.docker.php` servent au développement. En
  production, les secrets (accès base, sel Drupal, SMTP) vivent dans le `settings.php` du serveur ou son environnement,
  jamais dans Git.
* **Configuration par Git, contenu par la base.** Le code et `config/sync` se déploient ; le contenu et les fichiers
  (`web/sites/default/files/`) vivent sur le serveur et se sauvegardent à part (`make backup`).
* Sauvegarder la base **et** les fichiers avant toute opération.

## Compatibilité de l'hébergeur Sitequest

> L'audit détaillé et à jour (tableau complet, bloqueurs, questions au support, plan) est dans
> [SITEQUEST-MIGRATION.md](SITEQUEST-MIGRATION.md) ; ce tableau en est un résumé antérieur.

Sources : pages officielles `site.quest` lues le 2026-11-26 (pages commerciales et documentation, **sans date de
publication**) ; à reconfirmer auprès de l'hébergeur avant toute décision. Prix TTC.

**Confirmé par les pages officielles**

| Point | Ce qui est écrit |
|---|---|
| Offre gratuite | 1 webspace par compte : 1 Go NVMe, 1 base de données, SSL, sous-domaine Sitequest ; **pas de domaine personnalisé** ([doc](https://site.quest/en/docs/webspace/link-domain/)) |
| Offres Drupal payantes | de 1,60 €/mois (S : 10 Go, 10 bases MariaDB, 256 Mo de mémoire PHP) à 15,57 €/mois (XL : 100 Go, 50 bases, 768 Mo) ([page Drupal](https://site.quest/en/webhosting/drupal/)) |
| PHP | 8.2, 8.3, 8.4 et 8.5, version choisie par webspace dans le tableau de bord |
| Base de données | MariaDB 11 |
| SSH / SFTP | présents sur chaque webspace ; **clé publique uniquement**, shell confiné au webspace, **pas de root** ; `php`, `composer`, `git`, `mysql` utilisables ([doc SSH](https://site.quest/en/docs/webspace/ssh-access/)) |
| Composer et Drush | « Drush and Composer over SSH » ([page Drupal](https://site.quest/en/webhosting/drupal/)) |
| SSL | Let's Encrypt automatique après liaison d'un domaine (payant) |
| Sauvegardes | « daily backups » (changelog du 27 avril 2026), sans détail de rétention |
| Interdits | processus de fond durables ; ports privilégiés |

**Non confirmé, à demander à l'hébergeur**

| Question | Pourquoi c'est bloquant |
|---|---|
| **Le dossier racine du site peut-il pointer sur `web/` ?** (la doc parle de `htdocs/` ou « similaire ») | Drupal installé par Composer sert `web/` ; sinon `vendor/` et `config/` seraient exposés. Alternative : adapter l'arborescence. **Point critique.** |
| PHP et SSH sont-ils disponibles sur l'**offre gratuite** ? Elle est-elle utilisable pour Drupal ? | Rien d'explicite : la page Drupal la liste sans restriction |
| Liste des **extensions PHP** (gd, intl, zip, opcache, pdo_mysql, bcmath, exif, mbstring) | Requises par Drupal 11 |
| Drupal **11** précisément (la page dit « latest stable version ») ; Drush sur l'offre gratuite | Version du projet : 11.4 |
| **Envoi d'e-mails** sortants (sendmail/SMTP) : la page e-mail est « Planned feature » | Le formulaire de contact en dépend ; prévoir un SMTP externe |
| Cron, durée maximale d'exécution PHP, taille maximale d'une base | Mises à jour, import |
| Offre gratuite : trafic, mise en veille, publicité ; restauration des sauvegardes | Disponibilité de la démo |

Conséquence : la démo peut se publier sur le **sous-domaine gratuit** (si PHP y est disponible) ; le domaine
`riad-atlas-marrakech.com` demande une offre payante.

## À régler avant l'ouverture publique

| Point | État / action |
|---|---|
| **`CONTACT_FORM_RECIPIENT`** | La config exportée contient l'adresse **du riad**. Pour la V1, définir explicitement la variable dans l'environnement de production (valeur communiquée hors dépôt ; ne figure ni dans la config ni dans `.env.example`). Contrôle : `drush config:get contact.form.contact recipients --include-overridden`. |
| **Adresse du compte `riad_admin`** | Encore `admin@example.com` : mettre une adresse réelle contrôlée (réinitialisation du mot de passe). Non versionné. |
| **Messagerie** | Voir « Paramètres SMTP » ci-dessous ; les messages ne sont pas stockés : un envoi en échec ne doit jamais être silencieux (corrigé par `riad_contact`). |
| **Fichiers publics / privés** | Public : `web/sites/default/files/`, inscriptible par PHP, sauvegardé avec `make backup`. Privé : **non configuré** (aucun besoin actuel). |
| **Cache et performances** | Agrégation CSS/JS activée (`system.performance`) ; cache de page : à valider une fois sur le serveur (réglage global à vérifier, non fixé par l'export). |
| **HTTPS** | Certificat de l'hébergeur ; rediriger HTTP vers HTTPS ; définir le nom de domaine dans `trusted_host_patterns` (le fichier Docker n'autorise que `localhost`). |
| **Erreurs et journaux** | `system.logging.error_level: hide` (pas d'erreur affichée aux visiteurs) ; journal de base limité à 1000 lignes (`dblog.row_limit`). Surveiller `drush watchdog:show --severity-min=3`. |
| **Protection des formulaires** | Contact : Honeypot (champ piège + délai de 5 s) et limite de 5 envois/heure/IP. L'inscription publique est fermée (`register: admin_only`). La réinitialisation de mot de passe (`user_pass`) n'a pas de protection Honeypot : à décider. |
| **Mention de confidentialité** | Bloc **désactivé**, texte non validé. Proposition : [PRIVACY-NOTICE-DRAFT.md](PRIVACY-NOTICE-DRAFT.md). Ne pas activer sans validation. |
| **Médias** | Toutes les images sont des illustrations : voir [MEDIA.md](MEDIA.md). Ne jamais les présenter comme des photos du riad. |
| **Module `contact`** | Déprécié par le cœur : voir [ARCHITECTURE.md](ARCHITECTURE.md). |
| **Adresses du site** | `system.site` (expéditeur) et `update.settings` (alertes) : `contact@riad-atlas-marrakech.com`. Pour qu'un expéditeur de ce domaine soit accepté, SPF/DKIM/DMARC du domaine. |

## Paramètres SMTP de production

Le cœur de Drupal 11.4 fournit un transport SMTP (plugin `symfony_mailer`, **marqué « Experimental »** dans le cœur) :
aucun module contrib n'est nécessaire. Il a été testé en local contre Mailpit (réussite et panne). Dans le `settings.php`
**du serveur**, avec des valeurs fournies par le prestataire SMTP (jamais commitées) :

```php
$config['system.mail']['interface']['default'] = 'symfony_mailer';
$config['system.mail']['mailer_dsn'] = [
  'scheme' => 'smtp',
  'host' => '<hôte SMTP>',
  'port' => 587,              // 587 (STARTTLS) ou 465 (TLS) selon le prestataire
  'user' => '<identifiant>',
  'password' => '<mot de passe>',
  'options' => [],
];
```

À obtenir : hôte, port, chiffrement, identifiant, mot de passe, adresse expéditrice autorisée. Côté domaine : SPF, DKIM,
DMARC. Contrôle : un message de test depuis `/contact` **avec votre accord**, boîte de réception surveillée ; en cas
d'échec, `drush watchdog:show --type=mail`. Si le mode expérimental pose problème, le module contrib `smtp` est
l'alternative (compatibilité Drupal 11 à vérifier avant installation).

## Recherche de chambres (Search API)

Le site embarque une recherche de chambres (`/recherche-chambres` et formulaire du Hero ; architecture dans
[SEARCH-API.md](SEARCH-API.md)). Ce qui concerne la mise en ligne :

* **Dépendances Composer** : `drupal/search_api` (avec `search_api_db`), `drupal/facets` (avec `facets_exposed_filters`),
  `drupal/better_exposed_filters`, et `drupal/nouislider_js`.
* **`nouislider_js` fournit la bibliothèque JavaScript des curseurs** (capacité, prix). `composer install` la dépose dans
  `web/libraries/nouislider`. Ce dossier **n'est pas versionné dans Git** (`/web/libraries/` est ignoré) : il doit être
  présent sur le serveur après `composer install`, sinon les curseurs ne s'affichent pas. Contrôle :
  `ls web/libraries/nouislider/nouislider.min.js`.
* **Configuration** : le serveur `database`, l'index `rooms`, la vue `riad_rooms_search` et l'activation des modules sont dans
  `config/sync` ; ils arrivent avec l'import de configuration.

```bash
composer install
drush deploy                          # mises à jour de base, import de configuration, reconstruction du cache
drush search-api:rebuild-tracker rooms   # recalcule la liste des chambres à indexer
drush search-api:index rooms             # indexe les chambres
drush config:status                   # attendu : No differences between DB and sync directory
```

* `drush deploy` **n'indexe pas** les chambres : l'indexation est une étape séparée.
* `search-api:rebuild-tracker` et `search-api:index` ne sont **pas à refaire à chaque déploiement** : un contenu « chambre »
  enregistré, modifié ou supprimé est réindexé automatiquement. Ils servent quand l'index est **initialisé** dans un
  environnement neuf (sans index ni chambres indexées) ou **restauré**. Contrôle : `drush search-api:status` (colonnes
  « Indexed » et « Total » égales, 100 %).
* Tant que l'index est vide, `/recherche-chambres` n'affiche aucune chambre et le formulaire n'a ni liste de types ni curseurs.
  Vider ensuite le cache (`drush cr`) si le formulaire de l'accueil a été mis en cache vide.

## Contrôles après mise en ligne

Checklist de [INSTALLATION.md](INSTALLATION.md) § H (pages en 200, images, formulaire, `config:status` propre, journal
sans erreur), plus : `/recherche-chambres` (5 chambres, curseurs visibles, `drush search-api:status` à 100 %), titre et méta-description de l'accueil, `robots.txt`, certificat HTTPS, `make files-check` (en
`drush php:script scripts/check-files.php` sur le serveur).
