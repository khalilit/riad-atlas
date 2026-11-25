# Catégories de services

Termes initiaux du vocabulaire `service_categories`. Les termes sont du
**contenu**, pas de la configuration : `config:export` ne peut pas les porter.
Ils sont versionnés ici (format de contenu par défaut du core, UUID stables).

## Usage

Le vocabulaire `service_categories` doit déjà exister (`drush config:import`).

```bash
make drush c="recipe ../recipes/riad_service_categories"
```

* Rejouable : l'import saute les termes dont l'UUID existe déjà (pas de doublons).
* Limite : un terme du même nom créé à la main (UUID différent) ne serait pas
  détecté et serait dupliqué.
* Les poids fixent l'ordre : Restauration, Bien-être, Transport, Loisirs, Confort.
* Régénérer après une modification des termes :
  `make drush c="content:export taxonomy_term --bundle=service_categories --dir=../recipes/riad_service_categories/content"`
  (supprimer d'abord l'ancien dossier `content/`).
