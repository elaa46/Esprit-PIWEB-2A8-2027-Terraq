# Installation MySQL avec XAMPP

1. Démarrer Apache et MySQL dans XAMPP.
2. Aller sur http://localhost/phpmyadmin et importer `database/schema.sql`.
3. Copier `config/config.example.ini` vers `config/config.ini`.
4. Vérifier DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD et APP_ORIGIN.
5. Démarrer `Demarrer-TERRAQ-PHP.cmd` depuis le dossier TERRAQ.
6. Ouvrir http://127.0.0.1:3081.
7. Pour créer le premier administrateur, utiliser :
   `C:\xampp\php\php.exe admin.php --create admin@example.com "Admin TERRAQ" "MotDePasseFort#2026"`

Pour « Mot de passe oublié », configurer l'envoi d'e-mails selon les paramètres disponibles dans le fichier de configuration.

Ne pas publier `config/config.ini` sur un serveur public.
