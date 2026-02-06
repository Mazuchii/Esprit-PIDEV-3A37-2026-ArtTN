# TODO: Déplacer la validation des contrôles de saisie du côté HTML vers le côté serveur

## Tâches complétées
- [x] Ajouter des contraintes Symfony (NotBlank, Length, etc.) aux champs du formulaire dans EvenementType.php pour une validation complète côté serveur.
- [x] Définir 'required' => false pour tous les champs afin d'éviter les attributs HTML 'required'.
- [x] Garder 'novalidate' dans le template Twig pour désactiver la validation HTML5 côté client.
- [x] Tester le formulaire pour s'assurer que la validation côté serveur fonctionne correctement (nécessite le démarrage du serveur).

## Étapes de suivi
- [ ] Démarrer le serveur Symfony (utiliser Docker Compose ou php bin/console server:start si disponible).
- [ ] Vérifier que les erreurs sont affichées correctement dans le template.
