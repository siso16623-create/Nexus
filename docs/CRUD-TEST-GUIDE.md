# Tester l'ajout, la modification et la suppression des salles

1. Démarrer Apache et MySQL dans XAMPP.
2. Ouvrir `http://localhost/UBMA-Smart-Rooms/web/admin/login.php`.
3. Se connecter avec un compte présent dans `users` dont `role` est l'un des profils autorisés par le CDC et `is_active` vaut `1`.
4. Dans « Gestion des salles », remplir le formulaire « Ajouter une nouvelle salle », puis cliquer « Ajouter la salle ».
5. Dans le tableau, cliquer « Modifier » pour modifier la salle puis enregistrer.
6. Cliquer « Supprimer » pour la supprimer après confirmation.

Si l'accès est refusé, vérifier dans phpMyAdmin la table `users` : l'utilisateur doit avoir un rôle métier autorisé, notamment ATS, Chef de département, Responsable de faculté ou Rectorat selon le périmètre.

Les actions utilisent des requêtes PDO préparées et un jeton CSRF. Le code PHP a été contrôlé avec `php -l`; le test réel nécessite la base MySQL locale de l'utilisateur.
