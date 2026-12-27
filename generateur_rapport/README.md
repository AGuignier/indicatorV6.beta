# Générateur de rapport Word

## Fonctionnement
- `index.html` : formulaire reprenant le style général de `creer.html`.
- `generer_rapport.php` : reçoit le texte ou un fichier de données, extrait le texte du modèle Word, transmet le tout à l'API OpenAI, puis produit un fichier `.docx`.
- Les rapports sont enregistrés dans `utilisateur/rapport/`.

## Installation
1. Déployer le dossier sur un serveur avec PHP 8.1 ou supérieur et HTTPS.
2. Installer Composer puis lancer, dans ce dossier :
   ```bash
   composer install
   ```
3. Configurer la clé API côté serveur, jamais dans le HTML :
   ```bash
   export OPENAI_API_KEY="votre-cle-api"
   export OPENAI_MODEL="gpt-4.1-mini"
   ```
   Pour Apache/PHP-FPM, configurez ces variables dans l'environnement du service ou dans le gestionnaire de secrets de l'hébergeur.
4. Donner au processus PHP les droits d'écriture sur `utilisateur/rapport/`.
5. Ouvrir `index.html`.

## Modèle Word
Le contenu textuel du `.docx` est extrait et transmis à l'IA comme structure et consignes. Le rapport final est recréé dans un nouveau document Word : **la mise en page exacte, les logos, en-têtes/pieds de page et tableaux complexes du modèle ne sont pas conservés dans cette version**. Les consignes entre parenthèses sont traitées comme des instructions, pas nécessairement reproduites.

## Sécurité et limites
- Les fichiers acceptés pour les données sont TXT, CSV, TSV, JSON, MD et DOCX.
- Limite de 10 Mo par fichier et 120 000 caractères de données transmis à l'API.
- Les données envoyées à l'API quittent votre serveur : ne transmettez pas de données personnelles/confidentielles sans validation de votre politique de protection des données.
- Pour une production, protégez `utilisateur/rapport/` contre l'accès public direct et créez un contrôleur de téléchargement avec authentification/autorisation. Le lien fourni dans cet exemple est pratique mais suppose que le dossier soit servi par le serveur web.
- Configurez une authentification utilisateur, une protection CSRF, une limitation de fréquence et une politique de rétention avant une mise en production.
