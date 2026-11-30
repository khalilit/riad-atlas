# Médias provisoires et remplacement

## État actuel

Le site utilise **20 photographies de tiers** (Unsplash et Wikimedia Commons) en remplacement provisoire des illustrations ; il ne reste **aucune illustration**. **Aucune n'est une photographie du
riad.** La provenance, l'auteur et la licence de chaque image sont dans [IMAGE-LICENSES.md](IMAGE-LICENSES.md) ; la page
publique `/credits-photos` (lien « Crédits photos » du pied de page) les récapitule.

* Les bannières et la section éditoriale portent la mention visible « Image provisoire, non contractuelle »
  (champ « Mention sur l'image »).
* Le texte alternatif décrit l'image (sans préfixe « Image provisoire » : le statut est porté par la mention visible, la page de
  crédits et ce document, pour ne pas alourdir la lecture par un lecteur d'écran).
* Ne jamais présenter ces images comme des photos du riad (mentions légales, réseaux sociaux, annonces).

## Inventaire (média → emplacement)

| Fichier (`public://demo/…`) | Média | Taille | Emplacement |
|---|---|---|---|
| `hero-patio.webp` | 151 | 2400×1050 | Bannière de l'accueil |
| `experience-patio.webp` | 152 | 1200×1400 (portrait) | section éditoriale de l'accueil |
| `hero-chambres.webp` | 157 | 2400×1000 | bannière de `/chambres` (nouveau) |
| `hero-services.webp` | 158 | 2400×1000 | bannière de `/services` (nouveau) |
| `hero-contact.webp` | 159 | 2400×1000 | bannière de `/contact` (nouveau) |
| `chambre-atlas`, `-jasmin`, `-menthe`, `-oasis`, `-safran` | 115, 146, 147, 150, 149 | 1400×1050 (4:3) | les 5 chambres |
| `service-petit-dejeuner`, `service-the-de-bienvenue`, `service-excursion-atlas`, `service-hammam-photo`, `service-massage-argan-photo`, `service-transfert-aeroport-photo` | 118, 153, 156, 154, 148, 155 | 1400×1050 | les 6 services |
| `galerie-citronniers`, `-bahia-fontaine`, `-bahia-plafond`, `-koutoubia` | 160 à 163 | 1400×1050 | galerie de l'accueil (nouveau type de section) |

Styles d'image : `riad_hero` (largeur 2000, sans agrandissement, sortie `webp`), `riad_card` (recadrage 640×480, sortie `webp`),
`wide` (largeur 1090, fiches et galerie). Les cartes et fiches sont en **4:3** : le sujet doit rester au centre. Les
bannières compactes (`/chambres`, `/services`, `/contact`) s'affichent en bandeau très large (environ 4:1) : le sujet doit
être au milieu de l'image, dans un cadrage 2,4:1.

## Section « Galerie »

Nouveau type de paragraphe `gallery` (config `paragraphs.paragraphs_type.gallery`) : sur-titre, titre, résumé et
**4 à 6 images** (média multiples). Gabarit `paragraph--gallery.html.twig` ; grille responsive en CSS (`landing.css`),
tuiles 4:3 chargées en différé. À ajouter depuis le formulaire de la page éditoriale comme les autres sections.

## Ce qui reste à fournir

* **De vraies photographies du riad** : à terme, elles remplacent toutes les images ci-dessus.
* Des images **propres à ces deux services** : le massage montre un flacon d'huile de soin (pas d'argan spécifique) et le transfert une berline noire hors du Maroc, plaque floutée.
* Une photographie de chambre au style marocain pour la bannière de `/chambres` : l'actuelle est une chambre d'hôtel générique.

## Pistes écartées pour le massage et le transfert (2026-11-26)

* **Massage à l'huile d'argan** : les photos d'huile d'argan libres de droits trouvées montrent des coopératives avec des personnes
  reconnaissables, un bol d'huile trouble sur une moquette (Wikimedia Commons, « Argan oil 01 ») ou des flacons à étiquette de marque.
  Un rameau d'arbre à argan du Souss-Massa (Unsplash, Camping Aourir) reste une piste correcte pour la plante, pas pour un soin.
* **Transfert aéroport** : aucune photo d'un véhicule élégant seul au Maroc ; la seule voiture marocaine trouvée est un SUV banal
  (panneau publicitaire, conducteur visible). Une berline noire de luxe (Unsplash, hors Maroc) a été retenue, plaque floutée.

## Remplacer une image

Un fichier remplacé **garde son média et ses associations** (chambres, Heros, sections) : on ne touche qu'au fichier
et au texte alternatif.

1. Préparer l'image au format cible, en `.webp` (qualité ≈ 80), même nom que le fichier remplacé. Par exemple :
   `cwebp -q 80 -resize 1600 1200 source.jpg -o chambre-atlas.webp` (ou ImageMagick). Vérifier le poids.
2. **Site existant** : copier le fichier sur `web/sites/default/files/demo/<même nom>.webp`, puis
   `make drush c="image:flush --all"` et `make drush c="cr"`. Mettre à jour le texte alternatif dans
   *Contenu > Médias > Modifier*.
3. **Installations futures** (recette) : régénérer la recette depuis la base (`content:export media` puis
   `scripts/export_landing.php`, voir son README), **et copier les `.webp` modifiés dans `content/file/`** (l'exporteur du cœur
   ne réécrit pas un fichier image déjà présent), puis commiter.
4. **Mettre à jour [IMAGE-LICENSES.md](IMAGE-LICENSES.md) et la page `/credits-photos`** (source, auteur, licence).
5. Vérifier `/`, `/chambres`, `/services`, `/contact` sur ordinateur et mobile, et `make files-check`.

Pour un **nouveau** média (espaces 3 et 6) : *Contenu > Médias > Ajouter > Image*, puis le choisir dans le Hero ou la
section concernée ; l'ajouter ensuite à la recette si l'installation neuve doit le reproduire.

## Registre de provenance (à remplir)

| Fichier | Espace | Source / outil | Auteur | Licence | Date | Alt |
|---|---|---|---|---|---|---|
| | | | | | | |
