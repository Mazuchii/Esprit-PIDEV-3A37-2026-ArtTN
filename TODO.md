# TODO: Ajouter le tri des produits par prix dans le front-end

## Étapes à suivre :
- [x] Modifier `src/Controller/ProduitController.php` : Ajouter le paramètre 'sort' dans la méthode `front()` et implémenter le tri par prix décroissant dans le QueryBuilder.
- [x] Modifier `templates/produit/front.html.twig` : Ajouter un dropdown de tri à côté de la barre de recherche.
- [x] Mettre à jour les liens de pagination pour inclure le paramètre de tri.
- [x] Ajouter les styles CSS pour le conteneur de tri.
- [x] Tester le tri et la recherche combinés.
- [x] Vérifier la pagination avec le tri actif.
