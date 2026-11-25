# Riad Atlas (sous-thème Olivero)

Palette ivoire / terracotta / vert profond, sans JavaScript ni dépendance.

| Fichier | Rôle |
|---|---|
| `css/tokens.css` | Palette et surcharge des variables Olivero (`--color--primary-*`, `--color--white`). |
| `css/base.css` | Fond, titres serif, focus clavier, `prefers-reduced-motion`. |
| `css/header.css` | En-tête, bloc de marque, menu principal. |
| `css/home.css` | Mise en page de l'accueil (vue `riad_home`, texte dans la zone d'en-tête de la vue). |
| `css/cards.css` | Grilles et cartes de `/chambres` et `/services` (limité à `.view-id-riad_rooms` / `.view-id-riad_services`). |
| `config/install/` | Placement des blocs (copie de ceux d'Olivero), appliqué à l'installation du thème. |

Les régions ne sont pas héritées du thème de base : elles sont redéclarées dans `riad_atlas.info.yml`.
La couleur « primaire » du formulaire Apparence d'Olivero est ignorée : les tokens sont fixés dans `tokens.css`.

Activation : `drush theme:install riad_atlas && drush config:set system.theme default riad_atlas -y`.

## Blocs : config exportée et config d'installation

Les blocs par défaut du thème existent à deux endroits identiques : `config/install/` (livrés avec le thème)
et `config/sync/block.block.riad_atlas_*.yml` (config exportée du site). Sur une installation neuve,
`drush cim` / `site:install --existing-config` utilise `config/sync` et ignore `config/install`.

**Ne pas relancer `drush theme:install riad_atlas` sur un site où ces blocs existent déjà** : Drupal
refuse d'installer une config déjà présente. Pour réinstaller le thème, supprimer d'abord ses blocs
(ou désinstaller le thème, ce qui les supprime), puis réexporter la config.
