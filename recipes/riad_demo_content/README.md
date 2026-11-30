# Riad Atlas - contenu de démonstration

5 chambres, 6 services, 12 termes (types de chambres, équipements), 11 médias avec leurs
images et 11 alias d'URL. **Contenu de démonstration : à supprimer avant la mise en production.**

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
* Prérequis : la configuration du site (`drush config:import`) est déjà en place.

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
* une chambre de démo citée par un service hors démo est **conservée** (`KEEP node ...`) ;
* un média ou un terme encore utilisé par un nœud conservé (contenu hors démo, ou chambre de démo
  conservée), et un fichier encore utilisé par un média conservé, sont **conservés** (`KEEP ...`) :
  aucun contenu conservé n'a de référence cassée ;
* seules les références portées par des nœuds sont vérifiées (champs image, galerie, type, équipements,
  chambres) ; un média ou un terme cité par une autre entité (bloc, autre terme...) n'est pas détecté ;
* les modifications faites sur le contenu de démo sont perdues ; la suppression est définitive
  (sauvegarde : `make db-dump`).

## Contenu

* Chambres `RA-CH-01..05` : Jasmin, Safran, Suite Menthe, Suite Atlas, Suite familiale Oasis.
  URLs `/chambre/<nom>`. Mises en avant : Safran, Menthe, Atlas.
* Services `RA-SV-01..06` : petit-déjeuner (inclus), thé de bienvenue (gratuit), hammam (350 MAD),
  transfert aéroport (250 MAD), massage à l'argan (sur demande, suites uniquement), excursion (sur demande).
  URLs `/service/<nom>`. Mis en avant : petit-déjeuner, hammam, transfert.
* Un service sans chambre associée concerne toutes les chambres.
* Les identifiants de nœud (`/node/N`) diffèrent d'une installation à l'autre ; les UUID et les alias, non.

## Images

Les 11 images (`content/file/*.webp`, 1600x1200) sont des **illustrations originales de démonstration**,
créées pour ce projet : elles ne sont pas des photographies du riad. Leurs textes alternatifs
commencent par « Illustration de démonstration : ». Aucun générateur n'est versionné.

Pour utiliser de vraies photos (dont vous détenez les droits) : remplacer le fichier `.webp` de même nom
dans `content/file/` (ou en faire un autre avec une nouvelle entrée), adapter les textes alternatifs dans
`content/media/*.yml`, puis `make demo-reset demo-install`.

## Limites

* Un terme créé à la main avec le même nom qu'un terme de démo (UUID différent) serait dupliqué.
* Les alias `/chambre/...` et `/service/...` ne sont pas vérifiés comme uniques par Drupal : ne pas les réutiliser.
* Le contenu appartient à l'utilisateur 1 ; son compte n'est pas exporté (aucune donnée personnelle ni mot de passe).

## Régénérer les fichiers après une modification du contenu

```bash
rm -r recipes/riad_demo_content/content
make drush c="content:export node --bundle=room --bundle=service --with-dependencies --dir=../recipes/riad_demo_content/content"
# supprimer ensuite les 5 termes service_categories exportés par dépendance :
# ils sont déjà fournis par la recette riad_service_categories (mêmes UUID).
```
