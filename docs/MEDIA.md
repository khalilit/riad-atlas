# Médias provisoires et remplacement

## État actuel

Les 13 images du site sont des **illustrations originales de démonstration** (dessins plats, `.webp`), pas des
photographies. Leur texte alternatif commence par « Illustration de démonstration : » et les Heros portent la mention
« Illustration de démonstration ». **Aucune vraie photographie du riad n'est encore intégrée.**

Aucune image photoréaliste n'a été ajoutée : ni générateur d'images, ni banque d'images à licence vérifiée n'était
disponible, et aucun fichier n'a été fabriqué ou téléchargé sans source. Voir « Ce qui reste à fournir ».

## Inventaire (média → emplacement)

| Fichier (`public://demo/…`) | Média | Taille | Utilisé par |
|---|---|---|---|
| `hero-patio.webp` | 151 | 2400×1050, 95 Ko | Hero de l'accueil |
| `experience-patio.webp` | 152 | 1200×1400 (portrait), 63 Ko | section éditoriale de l'accueil |
| `chambre-atlas.webp` | 115 | 1600×1200, 25 Ko | Suite Atlas ; Heros de `/chambres` et `/contact` |
| `service-petit-dejeuner.webp` | 118 | 1600×1200, 52 Ko | service Petit-déjeuner ; Hero de `/services` |
| `chambre-jasmin`, `-safran`, `-menthe`, `-oasis` | 146, 149, 147, 150 | 1600×1200 | les 4 autres chambres |
| `service-massage-argan`, `-the-de-bienvenue`, `-hammam`, `-transfert-aeroport`, `-excursion-atlas` | 148, 153–156 | 1600×1200 | les 5 autres services |

Styles d'image : `riad_hero` (largeur 2000, sans agrandissement, sortie `webp`), `riad_card` (recadrage 640×480, sortie
`webp`). Les images de chambres et de services sont donc recadrées en **4:3** : le sujet doit rester au centre.

## Les six espaces prévus et où les placer

| # | Espace à illustrer | Emplacement existant (média à remplacer) | Format conseillé |
|---|---|---|---|
| 1 | Patio et piscine | Hero de l'accueil : `hero-patio.webp` (151) | paysage large 2400×1050 (≈ 21:9), < 150 Ko |
| 2 | Chambres et suites | `chambre-atlas.webp` (115) : Suite Atlas et Hero `/chambres` | 1600×1200 (4:3), < 120 Ko |
| 3 | Terrasse et rooftop | **à créer** : Hero `/contact` (aujourd'hui il réutilise le média 115) | 1600×1200 ou plus large, < 120 Ko |
| 4 | Salon et décoration marocaine | `experience-patio.webp` (152) : section éditoriale | portrait 1200×1400, < 120 Ko |
| 5 | Petit-déjeuner et restaurant | `service-petit-dejeuner.webp` (118) : service et Hero `/services` | 1600×1200 (4:3), < 120 Ko |
| 6 | Architecture et détails | **à créer** : image optionnelle de la section Présentation de l'accueil | 1600×1200, < 120 Ko |

Les 8 autres illustrations (4 chambres, 4 services) restent des illustrations tant qu'il n'y a pas d'autres photos.

## Ce qui reste à fournir

* **6 fichiers image indépendants** (pas de collage), avec pour chacun : **source, auteur, licence vérifiable, date**,
  et un texte alternatif.
* Soit des fichiers que vous fournissez, soit l'autorisation d'utiliser un outil de génération d'images (aucun n'est
  branché à cette session) ; dans ce cas, noter l'outil et la date dans le registre ci-dessous.
* Une banque d'images libre n'a pas été utilisée : une licence « vérifiable » exige de retenir chaque image une à une,
  avec ses obligations d'attribution. À décider avec vous.

## Étiquetage : ce ne sont pas des photos du riad

Tant que ce ne sont pas de vraies photographies de l'établissement :

* texte alternatif commençant par « Image provisoire : » (ou « Illustration provisoire : ») ;
* champ « Mention sur l’image » des Heros : « Image provisoire, non contractuelle » ;
* ne jamais les présenter comme des photos authentiques du riad (mentions légales, réseaux sociaux, annonces).

## Remplacer une image

Un fichier remplacé **garde son média et ses associations** (chambres, Heros, sections) : on ne touche qu'au fichier
et au texte alternatif.

1. Préparer l'image au format cible, en `.webp` (qualité ≈ 80), même nom que le fichier remplacé. Par exemple :
   `cwebp -q 80 -resize 1600 1200 source.jpg -o chambre-atlas.webp` (ou ImageMagick). Vérifier le poids.
2. **Site existant** : copier le fichier sur `web/sites/default/files/demo/<même nom>.webp`, puis
   `make drush c="image:flush --all"` et `make drush c="cr"`. Mettre à jour le texte alternatif dans
   *Contenu > Médias > Modifier*.
3. **Installations futures** (recette) : remplacer aussi `recipes/riad_demo_content/content/file/<même nom>.webp` et le
   texte alternatif dans `content/media/<uuid>.yml`, puis commiter.
4. Vérifier `/`, `/chambres`, `/services`, `/contact` sur ordinateur et mobile, et `make files-check`.

Pour un **nouveau** média (espaces 3 et 6) : *Contenu > Médias > Ajouter > Image*, puis le choisir dans le Hero ou la
section concernée ; l'ajouter ensuite à la recette si l'installation neuve doit le reproduire.

## Registre de provenance (à remplir)

| Fichier | Espace | Source / outil | Auteur | Licence | Date | Alt |
|---|---|---|---|---|---|---|
| | | | | | | |
