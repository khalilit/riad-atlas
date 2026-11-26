# Riad Atlas (sous-thème Olivero)

Thème de Riad Atlas Marrakech, basé sur Olivero (thème de base, non modifié).
Palette ivoire / vert profond / terracotta / sable, titres serif, sans JavaScript ni dépendance.

## Fichiers

| Fichier | Rôle |
|---|---|
| `riad_atlas.info.yml` | Déclare le thème, la bibliothèque `riad_atlas/global` et les régions (non héritées d'Olivero, redéclarées à l'identique). |
| `riad_atlas.libraries.yml` | Bibliothèque `global` : charge les 7 CSS ci-dessous, dans cet ordre, sur toutes les pages. |
| `riad_atlas.theme` | `riad_atlas_preprocess_breadcrumb()` : « Accueil > Chambres » sur les fiches chambre, « Accueil > Services » sur les fiches service (le fil d'Ariane par chemin ne connaît que « Accueil » pour `/chambre/...` et `/service/...`). La page courante n'y figure pas. |
| `css/tokens.css` | Palette, largeurs, espacements ; surcharge les variables Olivero (`--color--primary-*`, gris chauds, `--color--white`). Rapports de contraste mesurés en commentaire. |
| `css/base.css` | Fond, titres Lora, composants partagés `.riad-eyebrow` et `.riad-btn` (+ `--outline`, `--light`), élargissement des pages de listes et fiches, focus clavier, `prefers-reduced-motion`, astérisque des champs obligatoires. |
| `css/header.css` | En-tête, bloc de marque vert, menu en petites capitales. |
| `css/cards.css` | Grilles (1, 2 puis 3 colonnes à partir de 72 rem) et cartes des vues `riad_rooms` et `riad_services`, quel que soit le display (pages et sélections « à la une »). |
| `css/home.css` | Accueil : hero, présentation, sections, expérience, appel à l'action. Utilise `images/hero-patio.webp` et `images/experience-patio.webp` (chemins relatifs `../images/`). |
| `css/room.css` | Fiche chambre (`node--room--full`) : grille avec carte d'informations collante, galerie, équipements. |
| `css/footer.css` | Pied de page vert profond et son contenu. |
| `images/hero-patio.webp`, `images/experience-patio.webp` | Illustrations originales de démonstration du patio (pas des photographies), étiquetées « Illustration de démonstration » dans le texte de la vue d'accueil. Pour les remplacer, garder les noms de fichiers. |
| `templates/layout/page--front.html.twig` | Copie de `page.html.twig` d'Olivero pour la page d'accueil : zone principale sans conteneur, sans fil d'Ariane ni titre de page (le hero porte l'unique `<h1>`). Garder l'en-tête et le pied de page synchronisés avec Olivero lors d'une montée de version. |
| `templates/content/node--room--full.html.twig` | Fiche chambre : lit les champs du nœud (type, capacité, surface, couchages, tarif, équipements, descriptions) et les images de l'affichage. Les champs internes (référence, statut, mise en avant) ne sont jamais affichés. |
| `config/install/` | Placement des 13 blocs du thème : copie de ceux d'Olivero plus `block.block.riad_atlas_footer_info`. |

Pas de gabarit dédié aux fiches service : elles utilisent l'affichage Drupal par défaut, avec la palette, la largeur et le fil d'Ariane du thème.

## Dépendances avec la configuration du site

* **Accueil** : la page `/` est la vue `riad_home` (`/accueil`, page d'accueil du site). Les textes des sections sont dans ses zones d'en-tête (format `full_html`) ; elle intègre les displays `block_featured` des vues `riad_rooms` et `riad_services` (zone « Global : vue ») : 3 chambres et 3 services marqués « mis en avant ». Elle n'affiche aucun résultat de liste : son filtre `nid = 0` ne retourne rien.
* **Pied de page** : bloc `riad_atlas_footer_info` = bloc Views `riad_home:block_footer`, région `footer_top`.
* **Listes** (`/chambres`, `/services`) : le titre de la carte est un lien étiré sur toute la carte (l'image n'a pas de lien) ; un titre `<h2>` masqué (« Liste des chambres/services ») évite un saut de niveau après le `<h1>`.
* **Fiche chambre** : l'affichage `node.room.default` règle l'image principale en style `wide` et la galerie en style `riad_card` (640 x 480, 4:3), sans libellé de galerie.
* **Style d'image** `riad_card` : utilisé par les cartes et la galerie.
* **Couleur primaire** du formulaire Apparence d'Olivero : ignorée, les couleurs sont fixées dans `tokens.css`.

## Blocs : config exportée et config d'installation

Les blocs par défaut du thème existent à deux endroits identiques : `config/install/` (livrés avec le thème)
et `config/sync/block.block.riad_atlas_*.yml` (config exportée du site ; le fichier exporté contient en plus un `uuid`).
Sur une installation neuve, `drush cim` / `site:install --existing-config` utilise `config/sync` et ignore `config/install`.
Après modification d'un bloc, réexporter puis recopier le fichier dans `config/install/` sans `uuid`.

**Ne pas relancer `drush theme:install riad_atlas` sur un site où ces blocs existent déjà** : Drupal
refuse d'installer une config déjà présente. Pour réinstaller le thème, supprimer d'abord ses blocs
(ou désinstaller le thème, ce qui les supprime), puis réexporter la config.

## Activation

`drush theme:install riad_atlas && drush config:set system.theme default riad_atlas -y`
