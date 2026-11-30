# Riad Atlas (sous-thème Olivero)

Thème de Riad Atlas Marrakech, basé sur Olivero (thème de base, non modifié).
Palette ivoire / vert profond / terracotta / sable, titres Lora, logo « Arche ».
Aucune dépendance front à compiler : CSS, Twig et deux petits scripts écrits à la main (`js/intro.js` pour l'introduction, `js/range-slider.js` pour les curseurs de la recherche, qui s'appuient sur Facets Exposed Filters et la bibliothèque noUiSlider).

## Comment est construit le site

| Pièce | Rôle |
|---|---|
| **Page d'accueil** | Nœud « Page éditoriale » (`landing_page`, alias `/accueil`) composé de **sections Paragraphs** : Hero, Présentation, Sélection, Section éditoriale, Galerie (4 à 6 images, grille 4:3 responsive), Appel à l'action. Le webmaster ajoute, modifie, supprime et réordonne les sections depuis l'administration. |
| **Sélection** | Section qui affiche un affichage **existant** des vues (`riad_rooms` / `riad_services`, display `block_featured`) choisi dans une liste : le contenu des chambres et services n'est jamais dupliqué. La correspondance « valeur de la liste → vue » est `riad_atlas_preprocess_paragraph__selection()` dans `riad_atlas.theme`. |
| **Hero réutilisable** | Un seul paragraphe `hero` (image, titre, texte, bouton, mention). Sur l'accueil c'est une section ; sur `/chambres` et `/services` c'est un bloc « Hero » (type de bloc `hero_block`, un champ qui contient un paragraphe `hero`) placé dans la région `hero`. Un seul gabarit, un seul CSS. |
| **Bloc, paragraphe, Twig** | Le *bloc* dit **où** ça s'affiche (région, pages concernées) ; le *paragraphe* dit **quoi** (champs éditables, ordre) ; le *gabarit Twig* dit **comment** (HTML). |
| **Anciens éléments** | La vue `riad_home` est conservée : elle fournit encore le pied de page (affichage `block_footer`) et peut servir de retour arrière. Son CSS est dans `home.css`. |

## Fichiers

| Fichier | Rôle |
|---|---|
| `riad_atlas.info.yml` | Déclare le thème, la bibliothèque `riad_atlas/global` et les régions (non héritées d'Olivero, redéclarées à l'identique). |
| `riad_atlas.libraries.yml` | `global` : les feuilles de style du thème, dans l'ordre déclaré (`tokens.css` en premier ; la liste fait foi dans `riad_atlas.libraries.yml`), dont `search.css` et `hero-search.css` pour la recherche de chambres. `range-slider` : `js/range-slider.js`, attachée par le formulaire de recherche (curseurs). `intro` : `css/intro.css` + `js/intro.js`, chargée par `page--front` seulement. |
| `riad_atlas.theme` | Fil d'Ariane des fiches ; cache de la fiche service ; **favicon** (SVG + Apple touch icon) ; **hero** (`h1` sur l'accueil, `h2` ailleurs) ; **sélection** (vue intégrée) ; **drapeau de l'introduction** (script inline en `<head>`). |
| `css/tokens.css` | Palette, gouttière (`--riad-gutter` = variable d'Olivero), largeur du contenu (`--riad-wide`, de 76 rem jusqu'à 100 rem selon l'écran), mesure de lecture (`--riad-measure`), et **`--max-bg-color: 100%`** : Olivero arrêtait toute la page à 1570 px sans la centrer (zone vide à droite sur grand écran). |
| `css/base.css` | Fond, titres, boutons `.riad-btn`, mise en page des pages (zone principale pleine largeur), focus, mouvement réduit. |
| `css/header.css` | En-tête, logo, menu. |
| `css/cards.css` | Grilles et cartes des vues `riad_rooms` / `riad_services` (pages et sélections). |
| `css/home.css` | Sections partagées (`.riad-section`, `.riad-experience`, `.riad-cta`) et ancienne vue d'accueil. |
| `css/landing.css` | Pages éditoriales : conteneur `.riad-wrap`, hero (`<img>` en `object-fit`), boutons des liens, présentation, éditorial. |
| `css/room.css`, `css/service.css` | Fiches chambre et service. |
| `css/footer.css` | Pied de page aligné sur le conteneur. |
| `css/intro.css`, `js/intro.js` | Animation d'introduction (voir plus bas). |
| `templates/paragraphs/paragraph--{hero,presentation,selection,editorial,cta}.html.twig` | Rendu des 5 types de sections. |
| `templates/content/node--landing-page.html.twig` | Les sections l'une après l'autre, sans enveloppe (les bandeaux vont d'un bord à l'autre). |
| `templates/block/block--block-content--hero-block.html.twig` | Bloc Hero sans enveloppe. |
| `templates/block/block--system-branding-block.html.twig`, `templates/components/logo.html.twig` | Marque du site : logo en SVG (`currentColor`) + mot-symbole en vrai texte. |
| `templates/layout/page--front.html.twig` | Copie de `page.html.twig` d'Olivero pour l'accueil, plus le calque d'introduction. Garder en-tête et pied synchronisés avec Olivero. |
| `templates/content/node--room--full.html.twig`, `node--service--full.html.twig` | Fiches chambre et service. |
| `images/brand/` | `logo.svg` (horizontal, texte vivant : nécessite Lora), `logo-mark.svg`, `favicon.svg`, `apple-touch-icon.svg/.png`. `favicon.ico` à la racine du thème : repli (Drupal le prend automatiquement). |
| `images/hero-patio.webp`, `images/experience-patio.webp` | Illustrations de la **vue historique** (CSS). L'accueil actuel utilise des **médias** (modifiables en administration). |
| `config/install/` | Placement des 13 blocs du thème. |

## Contact, SEO et ancres

* **Contact** : module cœur `contact` (formulaire `contact`, « Envoyer un message », page `/contact`) protégé par **Honeypot** (champ piège + délai minimum de 5 s). Le module `contact` est marqué `lifecycle: deprecated` par le cœur (voir `drush core:requirements`) : prévoir sa migration avant Drupal 12. Le libellé du bouton et le masquage de l'aperçu sont dans `riad_atlas_form_contact_message_contact_form_alter()`.
* **Message de confirmation** : le module `riad_contact` n'affiche la confirmation que si l'envoi a réussi (le cœur l'affiche toujours, même après une erreur d'envoi).
* **Pied de page** : le bloc « Propulsé par Drupal » n'est plus placé (placement supprimé de `config/sync` et de `config/install` du thème). **Copyright** : la ligne « © année Riad Atlas. Tous droits réservés. » est ajoutée dans la région `footer_bottom` par `riad_atlas_preprocess_page()` (Twig `{% trans %}`, année calculée au rendu, jamais écrite en dur) ; son cache expire au 1er janvier suivant, donc les pages en cache passent à la nouvelle année seules. **Logo** : aucun effet au survol (`header.css`, règle `.riad-logo:hover` qui reprend la couleur de repos).
* **Destinataire du formulaire** : la config exportée (`config/sync/contact.form.contact.yml`) contient l'adresse **du riad**, `contact@riad-atlas-marrakech.com`, valeur par défaut. La variable d'environnement `CONTACT_FORM_RECIPIENT` (une adresse, ou une liste séparée par des virgules) la **surcharge à l'exécution** (`settings.docker.php`, `$config['contact.form.contact']['recipients']`) ; une valeur invalide est ignorée. Rien n'est écrit dans `config/sync` : `config:status` et `config:export` ne voient pas la surcharge, et l'écran d'édition du formulaire affiche la valeur de base.
  * **Première mise en production** : définir explicitement `CONTACT_FORM_RECIPIENT=<adresse de l’équipe LBA, communiquée hors dépôt>`. Ne pas se contenter de l'adresse par défaut du riad. Une fois le site confié au riad, supprimer la variable : l'adresse du riad s'applique.
  * Hors Docker, copier dans le `settings.php` de l'environnement : `$config['contact.form.contact']['recipients'] = ['adresse@exemple.fr'];` (ou reprendre le bloc de `settings.docker.php`). Dans Docker, la variable se déclare dans `.env` (voir `.env.example`) et se transmet via `docker-compose.yml` ; recréer le conteneur après modification (`docker compose up -d php`).
  * **Contrôle avant l'ouverture publique** : `drush config:get contact.form.contact recipients --include-overridden` doit afficher l'adresse attendue (sans l'option, Drush affiche la valeur de base). La variable doit être visible du processus web, pas seulement de la CLI : la confirmer en envoyant un message de test depuis `/contact` avec une boîte de réception surveillée.
* **Page contact** : bloc Hero « Contact » (région `hero`), bloc « Contact — coordonnées » (`content_above`) et bloc « Contact — mention de confidentialité » (`content_below`). Ce dernier est **désactivé** et contient un texte à rédiger : à valider (RGPD) puis activer dans *Structure > Mise en page des blocs* ; rien ne prétend que la conformité est acquise.
* **Ancre « Le Riad »** : le sur-titre (`field_eyebrow`) d’une section **Présentation** devient son `id` (`Notre maison` → `#notre-maison`, via `clean_id`). Les boutons « Découvrir le Riad » pointent vers `#notre-maison`. Renommer le sur-titre change l'ancre : mettre alors les liens à jour.
* **Résumés** : les champs « résumé » (Hero, Sélection, Appel à l'action) sont du texte brut ; une ligne vide sépare deux paragraphes.
* **Introductions de `/chambres` et `/services`** : zone de texte d'en-tête de l'affichage `page_1` des vues `riad_rooms` / `riad_services` (config).
* **SEO** : module `metatag`. Titre et méta-description de l'accueil dans la configuration `metatag.metatag_defaults.front` ; les autres pages gardent `[titre de la page] | [nom du site]`.
  * Expression principale : *Riad à Marrakech*.
  * Expressions secondaires : *Riad authentique à Marrakech* ; *Hébergement à Marrakech* ; *Chambres à Marrakech* ; *Séjour en famille à Marrakech* ; *Séjour entre amis à Marrakech*. Ce ne sont pas des champs du site : elles guident la rédaction (titres, textes, descriptions des chambres).

## Images

* Les images actuelles sont des **photographies provisoires de tiers** : sources, auteurs et licences dans `docs/IMAGE-LICENSES.md`, crédits publics sur `/credits-photos` (lien dans le pied de page). Remplacement : `docs/MEDIA.md`.
* Formats : cartes et fiches en 4:3 (`riad_card` 640×480, `wide` 1090), bannières `riad_hero` (largeur 2000, bandeau compact ≈ 4:1 : sujet au centre), section éditoriale en portrait.

## Animation d'introduction

* Seulement sur la page d'accueil, **une fois par session** de navigateur (`sessionStorage`), jamais avec `prefers-reduced-motion`, jamais sans JavaScript.
* Un petit script inline dans `<head>` (avant le premier affichage) ajoute `riad-intro-on` sur `<html>` ; le CSS affiche alors le calque (logo, 1,8 s). Sans cette classe, le calque est `display: none` : le contenu n'est jamais bloqué.
* « Passer l'introduction » est le premier élément focalisable (focus immédiat), Échap ferme aussi, la page derrière est `inert` pendant l'animation.
* La décision est prise dans le navigateur : la page est identique pour tous et reste en cache.

## Dépendances avec la configuration du site

* Paragraphs et Entity Reference Revisions (contrib) ; 5 types de paragraphes (`paragraphs.paragraphs_type.*`), type de contenu `landing_page`, type de bloc `hero_block`, style d'image `riad_hero`.
* Blocs `riad_atlas_hero_chambres` et `riad_atlas_hero_services` : ils dépendent du **contenu** des blocs Hero (fourni par la recette de démonstration). Supprimer ce contenu supprime aussi leur placement : le reset de la recette conserve donc les blocs Hero.
* Affichage `node.room.default` : image principale en style `wide`, galerie en `riad_card`.
* Couleur primaire d'Apparence (Olivero) : ignorée, les couleurs sont dans `tokens.css`.

## Blocs : config exportée et config d'installation

Les blocs par défaut du thème existent à deux endroits identiques : `config/install/` et `config/sync/block.block.riad_atlas_*.yml` (le fichier exporté contient en plus un `uuid`). Sur une installation neuve, `drush cim` utilise `config/sync` et ignore `config/install`. Les blocs Hero ne sont que dans `config/sync`.

**Ne pas relancer `drush theme:install riad_atlas` sur un site où ces blocs existent déjà** (Drupal refuse une config déjà présente) : désinstaller le thème d'abord, puis réexporter la config.

## Activation

`drush theme:install riad_atlas && drush config:set system.theme default riad_atlas -y`
