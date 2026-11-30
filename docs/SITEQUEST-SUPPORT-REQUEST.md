# Demande au support Sitequest : brouillon

> **Brouillon, non envoyé.** Rien n'a été envoyé à Sitequest et aucun compte n'a été créé. Le contexte et les sources
> de chaque question sont dans [SITEQUEST-MIGRATION.md](SITEQUEST-MIGRATION.md).
>
> * **Destinataire à utiliser : `hi@site.quest`.** C'est l'adresse de contact publiée par Sitequest (pied de page
>   « Contact », conditions générales, mentions légales, politique de confidentialité ; vérifiée le 2026-11-26). Aucun
>   canal distinct pour le support technique ou l'avant-vente, ni formulaire de contact, n'a été trouvé sur leurs
>   pages. **Elle n'a pas encore été contactée.**
> * Remplacer `[Your name]` avant l'envoi. Ne joindre ni mot de passe, ni secret, ni fichier de configuration.

## 1. Message en anglais (prêt à copier-coller)

**Subject:** Pre-sales question: Drupal 11 on the free webspace (document root, .htaccess, outgoing mail, PHP extensions, SSH/Composer)

Hello,

We would like to publish a temporary public demo of a hotel website built with Drupal 11 on your **free webspace**,
using the Sitequest subdomain. Before creating an account or transferring anything, we need written confirmation that
the free plan can run this project.

**Project in short**
- Drupal 11.4 (requires PHP 8.3 or higher), MariaDB, installed with Composer.
- Standard Composer layout: only the `web/` folder is public; `vendor/`, `config/` and `composer.json` stay above it.
- About 300 MB in total (around 216 MB of dependencies, the rest being code, media and a small database).
- Code cloned from a public Git repository; dependencies installed with Composer; Drush run from the project's `vendor/`.

Your documentation and pages answer part of this, but several points are not documented, or are described for paid
plans only. **For each question below, please tell us whether the answer applies to the FREE plan**, and reply with
"yes", "no" or "yes, with conditions", plus any limits.

**Priority questions**

1. **Document root.** On the free plan, can the document root of a webspace (or of its subdomain) be set to a
   subfolder such as `riad-atlas/web`, instead of `public_html`/`htdocs`? Your pages mention both folder names. If it
   is not possible, is a symbolic link for the web root followed by the server?
2. **URL rewriting.** Does OpenLiteSpeed on the free plan honour `.htaccess` rewrite rules, as required by Drupal
   (routing every non-file request to `index.php` for clean URLs)?
3. **Outgoing e-mail.** Does the free plan allow sending e-mail from PHP (`mail()`/sendmail) and/or through an external
   authenticated SMTP server? Are there sending limits?
4. **PHP extensions.** Is PHP 8.3 or higher available on the free plan, with these extensions: `gd` **with WebP
   support**, `pdo_mysql`, `mbstring`, `xml`, `curl`, `zip`, `opcache`, `openssl`, `fileinfo` and `intl`?
5. **SSH and Composer.** Are SSH access and running Composer (and `git clone`) available on the free plan?

**Additional questions**

6. What are the PHP `memory_limit`, `upload_max_filesize`, `post_max_size` and `max_execution_time` on the free plan?
   Can they be changed (for example with `.user.ini`)?
7. On the free plan, can we schedule a cron task (a command or a URL) to run Drupal's cron regularly?
8. Does the free plan include automatic backups? If so, how often, how long are they kept, and can we restore them ourselves?
9. On the free plan, are outbound connections allowed for Composer (HTTPS to package repositories and GitHub) and for
   external SMTP (ports 465 and/or 587)?
10. Is MariaDB 11 available on the free plan, and is it compatible with Drupal 11 (which requires MariaDB 10.6 or higher)?
    Is there a maximum database size, and does the database count towards the 1 GB storage?
11. Can a custom domain be used on the free plan, or only a Sitequest subdomain? We found statements pointing both
    ways (the FAQ and the domain-linking documentation) and would like to be sure.
12. Are the free-plan quotas as listed in your documentation (1 GB storage, 10 GB bandwidth) enough for a Drupal site
    of about 300 MB? Is the bandwidth quota monthly, and what happens when it is exceeded?

A short answer to each numbered point is all we need. Thank you very much for your help.

Best regards,
[Your name]

## 2. Version française (pour vérifier le sens)

**Objet :** Question avant achat : Drupal 11 sur le webspace gratuit (dossier racine, .htaccess, e-mails sortants, extensions PHP, SSH/Composer)

Bonjour,

Nous souhaitons publier une démo publique temporaire d'un site d'hôtel réalisé avec Drupal 11 sur votre **webspace
gratuit**, avec le sous-domaine Sitequest. Avant de créer un compte ou de transférer quoi que ce soit, nous avons
besoin d'une confirmation écrite que l'offre gratuite peut faire fonctionner ce projet.

**Le projet en bref**
- Drupal 11.4 (PHP 8.3 ou supérieur requis), MariaDB, installé avec Composer.
- Structure Composer standard : seul le dossier `web/` est public ; `vendor/`, `config/` et `composer.json` restent au-dessus.
- Environ 300 Mo au total (environ 216 Mo de dépendances, le reste étant du code, des médias et une petite base).
- Code récupéré depuis un dépôt Git public ; dépendances installées avec Composer ; Drush lancé depuis le `vendor/` du projet.

Votre documentation et vos pages répondent à une partie de ces points, mais plusieurs ne sont pas documentés ou sont
décrits pour les offres payantes seulement. **Pour chaque question, merci d'indiquer si la réponse vaut pour l'offre
GRATUITE**, et de répondre « oui », « non » ou « oui, sous conditions », avec les limites éventuelles.

**Questions prioritaires**

1. **Dossier racine.** Sur l'offre gratuite, peut-on définir le dossier racine d'un webspace (ou de son sous-domaine)
   sur un sous-dossier tel que `riad-atlas/web`, plutôt que `public_html`/`htdocs` ? Vos pages mentionnent les deux
   noms. Si ce n'est pas possible, un lien symbolique pour la racine web est-il suivi par le serveur ?
2. **Réécriture d'URL.** OpenLiteSpeed sur l'offre gratuite prend-il en charge les règles de réécriture `.htaccess`
   dont Drupal a besoin (envoyer toute requête qui n'est pas un fichier vers `index.php`, pour des URL propres) ?
3. **E-mails sortants.** L'offre gratuite permet-elle d'envoyer des e-mails depuis PHP (`mail()`/sendmail) et/ou par un
   serveur SMTP externe authentifié ? Y a-t-il des limites d'envoi ?
4. **Extensions PHP.** PHP 8.3 ou supérieur est-il disponible sur l'offre gratuite, avec les extensions : `gd` **avec
   WebP**, `pdo_mysql`, `mbstring`, `xml`, `curl`, `zip`, `opcache`, `openssl`, `fileinfo` et `intl` ?
5. **SSH et Composer.** L'accès SSH et l'exécution de Composer (et de `git clone`) sont-ils disponibles sur l'offre gratuite ?

**Questions complémentaires**

6. Quelles sont les valeurs de `memory_limit`, `upload_max_filesize`, `post_max_size` et `max_execution_time` sur
   l'offre gratuite ? Peut-on les modifier (par exemple avec `.user.ini`) ?
7. Sur l'offre gratuite, peut-on planifier une tâche cron (une commande ou une URL) pour exécuter régulièrement le cron de Drupal ?
8. L'offre gratuite comprend-elle des sauvegardes automatiques ? Si oui, à quelle fréquence, pour quelle durée de
   conservation, et peut-on les restaurer soi-même ?
9. Sur l'offre gratuite, les connexions sortantes sont-elles autorisées pour Composer (HTTPS vers les dépôts de paquets
   et GitHub) et pour un SMTP externe (ports 465 et/ou 587) ?
10. MariaDB 11 est-elle disponible sur l'offre gratuite, et compatible avec Drupal 11 (qui exige MariaDB 10.6 ou
    supérieur) ? Existe-t-il une taille maximale de base, et la base compte-t-elle dans le 1 Go de stockage ?
11. Peut-on utiliser un domaine personnalisé sur l'offre gratuite, ou seulement un sous-domaine Sitequest ? Nous avons
    trouvé des affirmations contradictoires (la FAQ et la documentation de liaison de domaine) et voulons en être sûrs.
12. Les quotas de l'offre gratuite indiqués dans votre documentation (1 Go de stockage, 10 Go de bande passante)
    suffisent-ils pour un site Drupal d'environ 300 Mo ? Le quota de bande passante est-il mensuel, et que se passe-t-il
    en cas de dépassement ?

Une réponse courte à chaque point numéroté nous suffit. Merci beaucoup pour votre aide.

Cordialement,
[Votre nom]

## 3. Les cinq réponses indispensables avant toute décision d'hébergement

| # | Réponse attendue | Pourquoi c'est décisif |
|---|---|---|
| 1 | **Dossier racine** réglable sur `web/` (ou lien symbolique suivi) | Sinon, `vendor/`, `config/` et `composer.json` seraient dans le dossier public : on ne déploie pas ainsi. |
| 2 | **Réécriture `.htaccess`** prise en charge | Sans elle, les URL propres (`/chambres`, `/contact`) ne fonctionnent pas : seule l'accueil répondrait. |
| 3 | **E-mails sortants** (`mail()` ou SMTP externe) autorisés | Sans envoi, le formulaire de contact échoue : la V1 n'aurait plus de moyen de contact. |
| 4 | **Extensions PHP**, dont `gd` avec WebP, sur PHP ≥ 8.3 | Sans elles, Drupal ne s'installe pas ou les images ne se génèrent pas. |
| 5 | **SSH et Composer** sur le gratuit | Sans eux, l'installation devient très laborieuse (transfert de 216 Mo de dépendances par SFTP) et Drush est inutilisable. |

**Règle de décision.** Si l'une des réponses 1 à 4 est **négative ou absente** : ne pas migrer vers l'offre gratuite et
passer à un VPS ou à un autre hébergeur (voir [SITEQUEST-MIGRATION.md](SITEQUEST-MIGRATION.md)). Si **seule** la
réponse 5 est négative (les quatre autres étant favorables) : **évaluer** une construction locale des dépendances,
au prix d'un transfert plus lent et d'outils (comme `tar`) non garantis. Une réponse « sous conditions » n'est
retenue que si les conditions sont écrites et acceptables ; une réponse orale, vague ou absente vaut « non ».
