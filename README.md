# Riad Atlas

Site vitrine d'un riad à Marrakech : accueil éditorial, chambres, services et formulaire de contact.
**Drupal 11.4**, thème enfant d'Olivero, sections Paragraphs, environnement de développement Docker.
Version de référence : **V1**, branche `release/riad-atlas-v1`.

| | |
|---|---|
| Cœur | Drupal 11.4.14, PHP 8.4, MariaDB 10.11, Drush 13 |
| Modules | Paragraphs, Metatag, Honeypot (+ Token), module cœur Contact |
| Thème | `riad_atlas` (Olivero), CSS/JS sans compilation : pas besoin de Node.js |
| Contenu | recette Drupal `riad_demo_content` (5 chambres, 6 services, accueil, médias) |

## Démarrage rapide

Prérequis : Git, Docker (Compose v2), GNU Make.

```bash
git clone https://github.com/khalilit/riad-atlas.git && cd riad-atlas
git switch release/riad-atlas-v1
make env && make build && make up && make settings
make composer c="install --no-interaction"
make drush c="site:install --existing-config -y --account-name=admin --account-mail=dev@example.invalid --account-pass='<mot de passe local>'"
make demo-install
```

Site : http://localhost:8081 — boîte Mailpit : http://localhost:8025.
Guide complet (prérequis, restauration d'une sauvegarde, dépannage, checklist) : **[docs/INSTALLATION.md](docs/INSTALLATION.md)**.

## Commandes principales

`make help` liste tout. Les plus utiles :

| Commande | Effet |
|---|---|
| `make up` / `make down` | démarrer / arrêter la pile |
| `make drush c="…"` | Drush dans le conteneur (`c="cr"`, `c="config:status"`…) |
| `make composer c="…"` | Composer dans le conteneur |
| `make demo-install` | installer le contenu de démonstration (rejouable sans doublon) |
| `make demo-reset` | supprimer le contenu de démonstration (`DRY=1` : aperçu) |
| `make backup` | sauvegarde cohérente base + fichiers + sommes de contrôle dans `backups/` |
| `make db-dump` / `make files-dump` | sauvegarder la base seule / les fichiers seuls |
| `make files-check` | vérifier que tous les fichiers référencés existent |
| `make db-import f=backups/….sql.gz` | restaurer une sauvegarde |

## Sauvegarde et restauration

* **Base + fichiers** : `make backup` (fichiers dans `backups/`) ; une base seule ne restaure pas les images ; restauration : voir
  [docs/INSTALLATION.md § E](docs/INSTALLATION.md#e-base-de-données). Les sauvegardes **ne sont jamais versionnées**
  (elles contiennent des comptes et des journaux).
* **Fichiers** : le dossier `web/sites/default/files/` n'est pas dans Git ; les images de démonstration se
  recréent depuis la recette.
* **Configuration** : `config/sync/` (versionnée) ; **contenu** : base de données, ou recette pour la démonstration.

## Local et production

Le `.env`, `docker-compose.yml` et `settings.docker.php` servent au **développement local**. La production a ses
propres secrets et son `settings.php`, hors dépôt. Une variable est à connaître : `CONTACT_FORM_RECIPIENT` (destinataire
du formulaire de contact ; vide = adresse du riad de la configuration ; à définir explicitement pour la V1).
Voir [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) (informatif : le dépôt ne déploie rien).

## Documentation

* [docs/INSTALLATION.md](docs/INSTALLATION.md) : réinstaller le projet pas à pas
* [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) : modèle de contenu, configuration et contenu
* [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) : points de contrôle avant mise en production, SMTP, compatibilité Sitequest
* [docs/MIGRATION.md](docs/MIGRATION.md) : sauvegarde et ordre de restauration vers un hébergeur
* [docs/MEDIA.md](docs/MEDIA.md) : images provisoires et leur remplacement
* [docs/PRIVACY-NOTICE-DRAFT.md](docs/PRIVACY-NOTICE-DRAFT.md) : proposition de mention de confidentialité (à valider)
* [web/themes/custom/riad_atlas/README.md](web/themes/custom/riad_atlas/README.md) : thème
* [recipes/riad_demo_content/README.md](recipes/riad_demo_content/README.md) : contenu de démonstration

Licence : voir [LICENSE.txt](LICENSE.txt).
