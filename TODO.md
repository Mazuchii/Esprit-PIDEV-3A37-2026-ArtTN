# Optimisation des fichiers Produit et Commande

## Entités
- [x] 1. Ajouter des index sur les champs fréquemment requêtés dans Produit (prix, nom)
- [x] 2. Ajouter des index sur les champs fréquemment requêtés dans Commande (date, status, user)
- [x] 3. Configurer les relations avec fetch LAZY explicite

## Repositories
- [x] 4. Optimiser getStatisticsByMonthForProduct() - utiliser GROUP BY en DQL
- [x] 5. Optimiser getMonthlyStatistics() - utiliser GROUP BY en DQL
- [x] 6. Ajouter des méthodes avec eager loading pour éviter N+1
- [x] 7. Ajouter des méthodes optimisées dans les repositories

## Controller
- [x] 8. Optimiser la méthode cart() - remplacer les boucles imbriquées O(n²) par hash map O(n)
- [x] 9. Optimiser la méthode generatePdf() - utiliser hash map pour les statistiques

## Résumé des optimisations appliquées

### Entités (Produit, Commande, CommandeConfirme)
- Ajout d'index sur les champs: prix, nom (Produit), date, status, user_id (Commande), commande_id, produit_id (CommandeConfirme)
- Configuration explicite du fetch LAZY pour toutes les relations

### Repositories
- CommandeConfirmeRepository: 
  - getStatisticsByMonthForProduct() et getMonthlyStatistics() réécrites avec GROUP BY DQL au lieu du traitement PHP
  - Ajout de findCartItemsWithDetails() avec eager loading
  
- ProduitRepository:
out de findAll  - AjWithOrderCount(), findWithSearch(), countWithSearch(), findLowStockProducts()
  
- CommandeRepository:
  - Ajout de findUserCartWithItems(), findUserPendingOrders(), findUserConfirmedOrders(), countByStatus()

### Controller (ProduitController)
- Méthode cart(): Utilisation d'un hash map pour la fusion des articles (O(n) au lieu de O(n²))
- Méthode generatePdf(): Utilisation d'un hash map pour la recherche de statistiques (O(1) au lieu de O(n))
- Utilisation des nouvelles méthodes de repository optimisées
