# Plan de correction du bug des recommandations

## Étapes suivies:
- [x] 1. Analyser le code existant et identifier le bug
- [x] 2. Corriger le bug dans RecommendationService.php
- [x] 3. Tester que les recommandations s'affichent correctement

## Bug identifié:
Dans la méthode `getEventsFromSimilarUsers()`, le code utilisait:
```
php
$userIds = ...->getArrayResult();
$userIdArray = array_column($userIds, 1);  // BUG: index 1 n'existe pas
```

Avec `DISTINCT IDENTITY(r.user)`, Doctrine retourne un tableau simple `[1, 2, 3]`, donc `array_column($userIds, 1)` retournait un tableau vide.

## Solution appliquée:
- Remplacé `getArrayResult()` par `getSingleColumnResult()` qui retourne directement un tableau de valeurs
- Supprimé le code incorrect `array_column($userIds, 1)`
- Appliqué la même correction pour la deuxième requête
