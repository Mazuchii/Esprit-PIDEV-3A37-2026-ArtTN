# Implémentation du filtrage des packs par catégories d'événements

## Résumé des changements

Cette implémentation ajoute la fonctionnalité de filtrer les packs de sponsoring par catégories d'événements dans l'interface PackList.

## Fichiers modifiés

### 1. **PackListController.java**
- **Imports ajoutés**: 
  - `java.util.HashMap`
  - `java.util.Map`
  - `edu.sponsor.entities.Evenement`
  - `edu.sponsor.services.EvenementService`

- **Nouveaux champs**:
  - `@FXML private ComboBox<String> categoryFilter;` - ComboBox pour sélectionner la catégorie
  - `private EvenementService evenementService;` - Service pour accéder aux données des événements
  - `private List<Pack> allPacks;` - Stockage de tous les packs
  - `private Map<Integer, Evenement> evenementCache;` - Cache des événements pour optimiser les performances

- **Nouvelles méthodes**:
  - `chargerCategories()` - Charge toutes les catégories uniques depuis la base de données et les affiche dans le ComboBox
  - `appliquerFiltre()` - Applique le filtre sélectionné et affiche les packs filtrés
  - `chargerPacks()` - Charge tous les packs et pré-charge les événements associés dans le cache

- **Modifications**:
  - `initialize()` - Appelle les méthodes `chargerCategories()` et ajoute un listener au ComboBox
  - `creerCartePack()` - Affiche maintenant la catégorie de l'événement sur chaque carte de pack
  - `mettreAJourStats()` - Mise à jour des statistiques basées sur les packs filtrés

### 2. **PackList.fxml**
- Ajout du ComboBox pour le filtrage :
```xml
<ComboBox fx:id="categoryFilter" prefWidth="200.0" promptText="Toutes les catégories" />
```
- Placé entre le titre "Catalogue des Packs" et le bouton "Nouveau Pack"

### 3. **PackService.java**
- **Nouvelle méthode** : `getDataByEvenementCategory(String categorie)`
  - Récupère tous les packs associés à une catégorie d'événement spécifique
  - Utilise une jointure SQL avec la table `evenement`
  - Retourne une liste triée par nom de pack

### 4. **EvenementService.java**
- **Nouvelle méthode** : `getAllCategories()`
  - Récupère toutes les catégories uniques d'événements
  - Exclut les catégories nulles ou vides
  - Retourne la liste triée alphabétiquement

## Fonctionnalités

### Filtrage
- **Toutes les catégories** (par défaut) : Affiche tous les packs
- **Catégories spécifiques** : Affiche uniquement les packs dont l'événement correspondant appartient à la catégorie sélectionnée

### Affichage des catégories
- Chaque carte de pack affiche la catégorie de son événement associé
- Format : 📂 [Nom de la catégorie]
- Style : Texte en couleur violette (#8e44ad)
- Si pas de catégorie : Affiche "Sans catégorie" en gris

### Statistiques mises à jour
- Les statistiques (Total, Prix moyen, Pack le plus élevé) se mettent à jour en fonction du filtre sélectionné

## Optimisations

- **Cache d'événements** : Les événements sont pré-chargés une seule fois lors de l'initialisation
- **Cela évite** : Les requêtes de base de données multiples pour le même événement
- **Performance** : Améliore la réactivité de l'interface avec de nombreux packs

## Flux de données

1. **Initialisation** :
   - Charger toutes les catégories d'événements
   - Charger tous les packs
   - Pré-charger les événements associés dans le cache
   - Afficher tous les packs par défaut

2. **Changement de catégorie** :
   - L'utilisateur sélectionne une catégorie dans le ComboBox
   - `appliquerFiltre()` est appelé automatiquement
   - Si "Toutes les catégories" : Afficher `allPacks`
   - Sinon : Récupérer les packs pour la catégorie sélectionnée via `getDataByEvenementCategory()`
   - Mettre à jour les statistiques
   - Redessiner les cartes de packs

## Structure SQL

La requête de filtrage utilise une jointure INNER JOIN :
```sql
SELECT p.* FROM pack p 
INNER JOIN evenement e ON p.[evenement_id ou id_evenement] = e.id 
WHERE e.categorie = ? 
ORDER BY p.nom
```

## Requête pour les catégories

```sql
SELECT DISTINCT categorie FROM evenement 
WHERE categorie IS NOT NULL AND categorie != '' 
ORDER BY categorie
```

## Testé sur

- Vue PackList.fxml
- PackListController
- Pack et Evenement entities
- Services (PackService et EvenementService)

## Notes

- Compatible avec les deux formats de colonne de clé étrangère : `evenement_id` et `id_evenement`
- Gestion des cas nuls pour les packs sans événement associé
- Filtrage en temps réel sans rechargement complet

