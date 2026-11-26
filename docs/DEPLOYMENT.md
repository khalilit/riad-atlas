# Mise en production : notes et points de contrôle

> **Document purement informatif.** Rien dans ce dépôt ne déploie le site, et aucune procédure propre à un
> hébergeur n'y est décrite : elle sera à écrire quand l'hébergement sera arrêté.

## Principes

* **Local ≠ production.** Le `.env` et `docker-compose.yml` servent au développement. En production, les secrets
  (accès base, sel Drupal) sont fournis par l'environnement ou un `settings.php` propre au serveur, jamais par Git.
* **Configuration par Git, contenu par la base.** Le code et `config/sync` se déploient ; le contenu éditorial et
  les fichiers (`web/sites/default/files/`) vivent sur le serveur et se sauvegardent à part.
* Faire une **sauvegarde de la base et des fichiers avant** toute opération.

## Ordre d'une mise à jour (à adapter à l'hébergeur)

1. Sauvegarder la base (`make db-dump` ou l'outil de l'hébergeur) et les fichiers.
2. Récupérer le code de la branche validée.
3. `composer install --no-dev --optimize-autoloader` (le `composer.lock` fixe les versions ; pas de `composer update`).
4. `drush updb -y`, puis `drush config:status` pour prévisualiser, puis `drush config:import -y`, puis `drush cr`.
5. Contrôler (voir ci-dessous). En cas de problème : restaurer la sauvegarde.

## À régler avant l'ouverture publique

| Point | État / action |
|---|---|
| **Destinataire du formulaire** | La config exportée contient l'adresse **du riad**. Pour la V1, définir explicitement `CONTACT_FORM_RECIPIENT` dans l'environnement de production (valeur communiquée hors dépôt). Contrôler : `drush config:get contact.form.contact recipients --include-overridden`, puis envoyer un vrai message de test depuis `/contact` (la variable doit être visible du processus web, pas seulement de Drush). |
| **Envoi d'e-mails** | Le formulaire n'enregistre pas les messages : si l'envoi échoue, ils sont perdus. Vérifier que l'hébergeur fournit un envoi fonctionnel (ou configurer un SMTP) et le SPF/DKIM du domaine. En local, l'envoi échoue (voir [INSTALLATION.md](INSTALLATION.md) § H). |
| **Compte administrateur** | L'e-mail du compte `riad_admin` doit être une adresse réelle contrôlée (réinitialisation du mot de passe). Il n'est pas dans Git. |
| **Mention de confidentialité** | Le bloc « Contact — mention de confidentialité » est **désactivé** et contient un texte à rédiger. À rédiger, faire valider (RGPD), puis activer. |
| **Contenu de démonstration** | Les 12 nœuds, médias et textes sont de la démonstration ; les images sont des illustrations, pas des photos du riad. À remplacer par les vrais contenus et photos. |
| **`trusted_host_patterns`** | `settings.docker.php` n'autorise que `localhost`/`127.0.0.1` : définir le nom de domaine réel dans le `settings.php` de production. |
| **Erreurs** | Ne pas afficher les erreurs aux visiteurs ; journaliser. |
| **Adresses du site** | `system.site` (expéditeur) et `update.settings` (alertes) contiennent `contact@riad-atlas-marrakech.com` : vérifier qu'elles conviennent. |
| **Module `contact`** | Déprécié par le cœur : voir [ARCHITECTURE.md](ARCHITECTURE.md). |
| **Fichiers** | `web/sites/default/files/` doit être inscriptible par le serveur web ; prévoir sa sauvegarde. |

## Contrôles après mise en ligne

Mêmes vérifications que la checklist de [INSTALLATION.md](INSTALLATION.md) § H (pages en 200, images, formulaire,
`config:status` propre, journal sans erreur), plus : titre et méta-description de l'accueil (code source de `/`),
`robots.txt`, certificat HTTPS.
