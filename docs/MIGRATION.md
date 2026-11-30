# Migrer le site vers un hébergement (procédure, sans exécution)

> Plan spécifique à l'hébergeur Sitequest (offre gratuite), avec audit, bloqueurs et questions au support :
> **[SITEQUEST-MIGRATION.md](SITEQUEST-MIGRATION.md)**.
>
> **Procédure préparée et vérifiée en local uniquement.** Aucune migration n'a été effectuée. Les étapes propres à
> l'hébergeur sont marquées **(à confirmer)** : voir [DEPLOYMENT.md](DEPLOYMENT.md) pour ce qui est établi ou non.

## Ce qu'il faut sauvegarder

| Élément | Où | Dans Git ? | Comment |
|---|---|---|---|
| Code, `composer.lock`, `config/sync/`, recettes | dépôt | oui | `git` |
| **Base de données** | MariaDB | non | `make backup` (fichier `db-…sql.gz`) |
| **Fichiers publics** (images…) | `web/sites/default/files/` | non | `make backup` (fichier `files-…tar.gz`) |
| Secrets de l'environnement | `.env` local, `settings.php` | non | à recréer sur l'hébergeur, jamais copiés |

Il n'y a **pas de dossier de fichiers privés** configuré (`file_private_path` absent). Le répertoire public est
`web/sites/default/files/`. L'archive exclut `css/`, `js/`, `php/` et `styles/` (régénérés par Drupal).

**La base seule ne suffit pas.** Elle contient les enregistrements des fichiers, pas les images : après un import
sans l'archive, les images répondent en 404 (constaté). Le contrôle est automatique : `make files-check` échoue si un
fichier référencé manque (il a été vérifié en retirant volontairement un fichier).

## 1. Sauvegarder (poste local)

```bash
make drush c="watchdog:delete all -y"     # facultatif : ne pas emporter les journaux de développement
make backup                                # db-<date>.sql.gz + files-<date>.tar.gz + backup-<date>.sha256 (même horodatage)
cd backups && sha256sum -c backup-<date>.sha256   # attendu : les deux fichiers « Réussi »
make files-check                           # attendu : « missing: 0 »
```

Les fichiers sont dans `backups/` (ignoré par Git). **Ne jamais les versionner** : la base contient le compte
administrateur (e-mail, empreinte du mot de passe).

## 2. Deux façons de remplir la base de l'hébergeur

* **A. Installation vierge (recommandée pour la démo)** : on n'importe pas le dump. Sur l'hébergeur : `composer install`,
  `drush site:install --existing-config`, puis `drush recipe ../recipes/riad_demo_content`. Pas de compte ni de journal de
  développement embarqués ; tout vient du dépôt, y compris les images de démonstration.
* **B. Restauration du dump + archive** : reprend l'état exact du poste (utile si des contenus ont été saisis dans
  l'administration depuis la recette).

## 3. Ordre de restauration sur l'hébergeur **(à confirmer selon l'accès SSH)**

1. **Préparer l'hébergement** : version de PHP **8.4** (celle testée ; Drupal 11.4 exige PHP ≥ 8.3, d’après `composer.lock`),
   base MariaDB vide et son utilisateur, nom de domaine, **dossier racine du site pointant sur `web/`** (point
   critique, voir DEPLOYMENT.md).
2. **Déposer le code** de la branche validée (clone Git via SSH, ou transfert SFTP **sans** `.env`, `backups/`,
   `vendor/`).
3. `composer install --no-dev --optimize-autoloader` (sans `composer update`).
4. **Créer `web/sites/default/settings.php`** propre au serveur (jamais celui du poste) : accès à la base, un
   `hash_salt` **nouveau**, `config_sync_directory = '../config/sync'`, `trusted_host_patterns` avec le domaine réel,
   `CONTACT_FORM_RECIPIENT` et le transport de messagerie (voir DEPLOYMENT.md). `settings.docker.php` n'est pas inclus.
5. **Base** :
   * A : `vendor/bin/drush site:install --existing-config -y --account-name=<admin> --account-mail=<adresse réelle> --account-pass=<mot de passe fort>` puis `vendor/bin/drush recipe ../recipes/riad_demo_content` ;
   * B : `gunzip -c db-<date>.sql.gz | mysql -h <hôte> -u <utilisateur> -p <base>` (client `mysql` cité par l'hébergeur),
     puis `vendor/bin/drush updb -y`.
6. **Fichiers** (scénario B) : `tar xzf files-<date>.tar.gz -C web/sites/default`, droits d'écriture pour l'utilisateur PHP.
7. `vendor/bin/drush config:status` (attendu : aucune différence), `vendor/bin/drush cr`.
8. **Contrôles** : `vendor/bin/drush php:script scripts/check-files.php`, pages `/`, `/chambres`, `/services`, `/contact`
   en 200, images visibles, `drush config:get contact.form.contact recipients --include-overridden`, journal sans erreur.
9. **Compte administrateur** : adresse réelle et mot de passe fort (jamais ceux du poste).
10. **Test d'envoi réel** du formulaire de contact : seulement avec votre accord (voir DEPLOYMENT.md).

## Retour arrière

Conserver la sauvegarde locale et celle de l'hébergeur avant chaque opération. En cas d'échec : restaurer la base et les
fichiers d'origine ; le code se rétablit par `git`.

## Vérifié en local

`make backup`, contrôle des sommes `sha256`, contenu de l'archive (dont les 20 images de démonstration, identiques aux
originaux après extraction), détection d'un fichier manquant par `make files-check`, restauration d'un dump et d'une
archive sur un clone isolé (voir INSTALLATION.md). **Non vérifié** : tout ce qui dépend de l'hébergeur.
