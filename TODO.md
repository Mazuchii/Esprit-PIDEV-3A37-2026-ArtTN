# TODO: Créer un tableau de bord accessible pour yesminechourou@gmail.com avec gestion des utilisateurs

- [x] Créer src/Controller/DashboardController.php avec route /dashboard et vérification d'email
- [x] Créer templates/dashboard/index.html.twig pour le contenu du tableau de bord
- [x] Modifier src/Controller/HomeController.php pour rediriger vers /dashboard si email spécifique
- [ ] Modifier DashboardController.php pour récupérer et afficher tous les utilisateurs
- [x] Ajouter route POST /dashboard/delete/{id} pour supprimer un utilisateur
- [x] Modifier templates/dashboard/index.html.twig pour afficher le tableau des utilisateurs avec boutons de suppression
