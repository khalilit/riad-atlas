# Riad Atlas - contenu de démonstration

5 chambres, 6 services, 12 termes (types de chambres, équipements), **la page d'accueil**
(page éditoriale de 7 sections, galerie comprise), **la page `/credits-photos`**, **3 blocs Hero** (pages `/chambres`, `/services` et `/contact`), **2 blocs simples** (coordonnées et mention de confidentialité de `/contact`, cette dernière désactivée), 20 médias avec
leurs images et 13 alias d'URL. **Contenu de démonstration : à supprimer avant la mise en production.**

Ce sont du **contenu** (pas de la configuration) : `config:export` ne peut pas les porter.
Ils sont versionnés ici au format de contenu par défaut du cœur Drupal, avec des UUID stables.

## Installer

```bash
make demo-install     # = drush recipe ../recipes/riad_demo_content
```

* La recette applique d'abord `riad_service_categories` (les 5 catégories de services), puis le contenu.
* **Rejouable** : l'import saute toute entité dont l'UUID existe déjà. Aucun doublon.
* **Elle ne met pas à jour** : un contenu de démo modifié à la main n'est pas rétabli par une réinstallation.
  Pour repartir de l'état d'origine : `make demo-reset demo-install`.
* Prérequis : la configuration du site (`drush config:import`) est déjà en place. Ordre sur un site neuf :
  `drush config:import` puis `make demo-install` (les placements des blocs Hero sont importés sans leur
  contenu, qui arrive avec la recette).

## Réinitialiser

```bash
make demo-reset DRY=1   # aperçu, ne supprime rien
make demo-reset         # supprime le contenu de démonstration
```

Le script `scripts/reset.php` lit les UUID dans `content/`, **planifie** les suppressions puis les exécute
(`DRY=1` affiche exactement le même plan). Ordre : nœuds (avec leurs alias), médias, fichiers, termes.
Précautions :

* seuls les UUID listés dans `content/` sont concernés : les autres contenus ne sont jamais touchés ;
* les catégories de services appartiennent à `riad_service_categories` et sont **conservées** ;
* les **blocs Hero** (`/chambres`, `/services`, `/contact`), les **blocs simples** de `/contact`, les paragraphes et les images des Hero sont de la structure du
  site, pas du contenu de démo : le reset les **conserve** (supprimer leur contenu supprimerait aussi leur
  placement, qui est de la configuration) ;
* les paragraphes de la page d'accueil sont supprimés **explicitement** (Entity Reference Revisions ne les
  met qu'en file d'attente de purge, traitée par le cron) ;
* un média utilisé par un paragraphe qui reste (page éditoriale hors démo, blocs Hero) est **conservé** ;
* une chambre de démo citée par un service hors démo est **conservée** (`KEEP node ...`) ;
* un média ou un terme encore utilisé par un nœud conservé (contenu hors démo, ou chambre de démo
  conservée), et un fichier encore utilisé par un média conservé, sont **conservés** (`KEEP ...`) :
  aucun contenu conservé n'a de référence cassée ;
* seules les références portées par des nœuds (champs image, galerie, type, équipements, chambres) et les
  images des paragraphes sont vérifiées ; un média ou un terme cité par une autre entité n'est pas détecté ;
* les modifications faites sur le contenu de démo sont perdues ; la suppression est définitive
  (sauvegarde : `make db-dump`).

## Contenu

* Chambres `RA-CH-01..05` : Jasmin, Safran, Suite Menthe, Suite Atlas, Suite familiale Oasis.
  URLs `/chambre/<nom>`. Mises en avant : Safran, Menthe, Atlas.
* Services `RA-SV-01..06` : petit-déjeuner (inclus), thé de bienvenue (gratuit), hammam (350 MAD),
  transfert aéroport (250 MAD), massage à l'argan (sur demande, suites uniquement), excursion (sur demande).
  URLs `/service/<nom>`. Mis en avant : petit-déjeuner, hammam, transfert.
* Un service sans chambre associée concerne toutes les chambres.
* **Textes éditoriaux** : accueil (6 sections), blocs Hero `/chambres`, `/services` et `/contact`, mis à jour avec les textes définitifs. Le bloc « Contact — coordonnées » et le bloc (désactivé) « Contact — mention de confidentialité » complètent la page `/contact` ; leurs placements sont dans `config/sync`.
* Appliquer la recette sur un site existant ne **réécrit pas** les entités déjà présentes (UUID identiques ignorés) : pour mettre à jour des textes déjà en base, modifier les contenus dans l'administration, ou mettre à jour les fichiers puis réimporter sur une base neuve.
* Les identifiants de nœud (`/node/N`) diffèrent d'une installation à l'autre ; les UUID et les alias, non.

## Images

Les 20 images (`content/file/*.webp`) sont des **photographies de tiers** (Unsplash et Wikimedia Commons, licences vérifiées
dans [docs/IMAGE-LICENSES.md](../../docs/IMAGE-LICENSES.md)) ; il ne reste aucune illustration. Aucune n'est une photographie du
riad : les bannières et la section éditoriale portent la mention « Image provisoire, non contractuelle », et la page
`/credits-photos` les crédite.

Pour utiliser de vraies photos (dont vous détenez les droits) : remplacer le fichier `.webp` de même nom dans
`content/file/`, adapter les textes alternatifs dans `content/media/*.yml`, mettre à jour `docs/IMAGE-LICENSES.md` et la
page de crédits, puis `make demo-reset demo-install`. Voir [docs/MEDIA.md](../../docs/MEDIA.md).

## Limites

* Un terme créé à la main avec le même nom qu'un terme de démo (UUID différent) serait dupliqué.
* Les alias `/chambre/...` et `/service/...` ne sont pas vérifiés comme uniques par Drupal : ne pas les réutiliser.
* Le contenu appartient à l'utilisateur 1 ; son compte n'est pas exporté (aucune donnée personnelle ni mot de passe).

## Régénérer les fichiers après une modification du contenu

* **Chambres, services, termes** :

```bash
rm -r recipes/riad_demo_content/content
make drush c="content:export node --bundle=room --bundle=service --with-dependencies --dir=../recipes/riad_demo_content/content"
# images modifiées : content:export media --dir=... ne réécrit PAS un .webp déjà présent : le copier à la main dans content/file/
# supprimer ensuite les 5 termes service_categories exportés par dépendance :
# ils sont déjà fournis par la recette riad_service_categories (mêmes UUID).
```

* **Accueil, blocs Hero et blocs simples** (ne pas utiliser `content:export` : le cœur n'exporte comme références portables
  que les champs `entity_reference`, `file` et `image`, pas ceux de Paragraphs) :

```bash
make drush c="php:script /var/www/html/recipes/riad_demo_content/scripts/export_landing.php"
```

  Le script exporte chaque paragraphe avec ses médias, puis réécrit les champs de paragraphes de l'hôte en
  UUID. Les fichiers `file/*.yml` déjà versionnés peuvent gagner une ligne `uid` : sans effet.
