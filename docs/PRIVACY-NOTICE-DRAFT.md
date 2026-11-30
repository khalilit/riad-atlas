# Mention de confidentialité du formulaire de contact : proposition de texte

> **Brouillon à valider.** Ce texte est une proposition rédactionnelle, **pas un avis juridique** : il doit être relu et
> validé par le responsable du site (et un juriste si nécessaire). Les passages entre `[crochets]` sont des informations
> que seul le riad peut fournir : ne rien inventer. Le bloc « Contact — mention de confidentialité » reste **désactivé**
> tant que ce texte n'est pas validé.

## Texte proposé (à placer sous le formulaire)

> **Vos données personnelles**
>
> Les informations saisies dans ce formulaire (nom, adresse e-mail, objet et message) sont utilisées pour répondre à
> votre demande [et, le cas échéant : préparer votre séjour].
>
> **Responsable du traitement** : [dénomination, adresse postale, contact].
>
> **Base légale** : [à déterminer et à faire valider : par exemple, l'exécution de mesures précontractuelles ou
> l'intérêt légitime à répondre aux demandes].
>
> **Destinataires** : [l'équipe du riad] ; [l'hébergeur du site et le prestataire d'envoi d'e-mails, en qualité de
> sous-traitants : à nommer].
>
> **Durée de conservation** : [à définir : par exemple, la durée nécessaire au traitement de la demande, puis une
> durée maximale].
>
> **Vos droits** : accès, rectification, effacement, opposition, limitation, [portabilité si applicable]. Pour les
> exercer : [adresse de contact dédiée]. Vous pouvez aussi introduire une réclamation auprès de la CNIL
> ([www.cnil.fr](https://www.cnil.fr)).
>
> [Transfert hors Union européenne : indiquer « aucun » ou le détail, après vérification auprès des prestataires.]

## Informations à préciser avant publication

| Information | Pourquoi / point technique du site |
|---|---|
| **Responsable du traitement** | Identité exacte du riad (raison sociale, adresse, contact). Non connue du projet. |
| **Finalités** | Répondre aux demandes ; éventuellement préparer un séjour. Pas d'autre usage (prospection, statistiques) sans le dire. |
| **Base légale** | À qualifier avec le responsable ; ne pas la présumer. |
| **Durée de conservation** | Les messages ne sont **pas enregistrés dans Drupal** : ils partent par e-mail et restent dans la boîte de réception du destinataire. Mais Drupal journalise nom et adresse e-mail de l'expéditeur dans son journal (`watchdog`, limité à 1000 lignes). Une durée doit couvrir la boîte de réception **et** ce journal. |
| **Destinataires et sous-traitants** | Destinataire du formulaire (variable `CONTACT_FORM_RECIPIENT`), hébergeur, prestataire SMTP : à nommer, avec leur pays d'hébergement. |
| **Droits et moyen de contact** | Une adresse effectivement relevée. |
| **Cookies et traceurs** | Aucun cookie n'est déposé aux visiteurs anonymes sur `/`, `/contact` et `/chambres` (constaté en local ; vérification à refaire avant publication, notamment pour toute intégration tierce). |
| **Mentions légales** | Page distincte (éditeur, hébergeur) : non présente dans le site. |

## Mettre en place après validation

1. Remplacer le texte du bloc *Contact — mention de confidentialité* (Contenu > Blocs) par le texte validé.
2. Activer son placement (région « Content Below », page `/contact`).
3. Mettre à jour la recette (`recipes/riad_demo_content/content/block_content/f67a49f1-….yml`) si l'installation neuve doit
   le reproduire.
4. Vérifier le rendu sur ordinateur et mobile.
