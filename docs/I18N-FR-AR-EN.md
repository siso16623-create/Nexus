# Internationalisation FR / AR / EN — mise à jour

- `config/i18n.php` centralise la langue de session, `ubma_t()`, les libellés contrôlés et les messages d'erreur des API.
- `config/i18n-dictionary.php` contient les libellés centraux.
- `web/assets/js/language-switcher.js` traduit les libellés et phrases d'interface identifiés dans les pages PHP, les retours de formulaire et les contenus ajoutés dynamiquement.
- `web/assets/css/language-switcher.css` applique le sens RTL, l'alignement des formulaires, tableaux, menus, modales et le positionnement du sélecteur en haut de page.
- `database/i18n_reference.sql` définit les traductions FR/AR/EN des statuts et priorités contrôlés.
- Les API de réservation/disponibilité et le détail bâtiment localisent leurs messages d'erreur. Les données métier et les identifiants API ne sont pas modifiés.

## Données conservées telles quelles

Les noms propres, codes des salles, bâtiments, personnes, adresses e-mail, motifs de réservation, descriptions libres, notes, photos et contenus téléversés ne sont jamais traduits automatiquement. Une traduction automatique de ces champs risquerait de modifier une information fournie par un utilisateur. Pour rendre ces champs éditoriaux réellement multilingues, il faut ajouter des champs distincts par langue et permettre leur saisie/traduction validée.

Les statuts, rôles, types d'espaces, niveaux de priorité et autres valeurs contrôlées doivent être stockés sous forme de clés stables (par ex. `confirmed`) puis affichés avec `ubma_content_label()` ou la table `app_translations`.

## Validation

Validation locale effectuée : syntaxe PHP, syntaxe JavaScript et intégrité ZIP. Le rendu réel RTL/LTR, les parcours complets dans un navigateur et les réponses contre une base MySQL active doivent encore être vérifiés dans l'environnement de déploiement. La traduction couvre les libellés et phrases statiques identifiés dans cette version, mais ne constitue pas une traduction automatique universelle de tout texte libre ou de tout contenu ajouté ultérieurement.
