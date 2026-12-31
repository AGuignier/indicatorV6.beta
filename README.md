# indicator_test

Dépôt de tests et de prototypes.

## Éditeur Word / HTML avec Tiptap

`index.php` est une page de test permettant d’importer un document `.docx`, de le modifier avec Tiptap et d’exporter le résultat en HTML ou en Word.

### Fonctionnalités

- Import local d’un fichier `.docx` avec docx-preview et JSZip, jusqu’à 10 Mo.
- Conservation des styles Word sous forme de classes CSS et de styles inline.
- Lecture de `styles.xml` pour alimenter le menu avec les vrais styles Word, regroupés en styles utilisés et autres styles.
- Affichage du style Word du paragraphe courant et application à un ou plusieurs paragraphes sans perdre la numérotation ni la mise en forme directe.
- Conservation des identifiants et noms de styles dans les attributs `data-word-style` et `data-word-style-name` du HTML.
- Conservation des sauts de page manuels et des sauts matérialisés par Word dans des sections de page distinctes.
- Conservation de la numérotation des titres et des listes avec les compteurs CSS générés depuis `numbering.xml`.
- Édition des tableaux avec Tiptap, y compris bordures, fonds, fusions et largeurs de colonnes.
- Conservation du contenu mis en cache du sommaire et de son instruction de champ dans des attributs `data-*`.
- Conservation des images et des liens, avec nettoyage DOMPurify du HTML importé.
- Ruban de modification à icônes SVG avec info-bulles : historique, styles de paragraphe, gras, italique, souligné, barré, indice, exposant, couleurs, surlignage, alignement, listes et liens.
- Commandes contextuelles pour insérer un tableau, ajouter ou supprimer des lignes et colonnes, fusionner ou diviser des cellules et supprimer le tableau.
- Insertion de sauts de page manuels.
- Édition visuelle et édition directe du code HTML, avec ascenseurs verticaux et horizontaux dans les deux fenêtres.
- Export HTML autonome incluant les CSS générés, ou export `.docx` simplifié.
- Aucune transmission du document au serveur PHP : les conversions sont effectuées dans le navigateur.

### Lancement local

Prérequis : PHP 8 ou supérieur et une connexion Internet pour charger les bibliothèques depuis leurs CDN.

```bash
php -S 127.0.0.1:8000
```

Ouvrir ensuite <http://127.0.0.1:8000/index.php>.

### Limites

docx-preview ne recalcule pas les champs Word. Le sommaire importé conserve son contenu mis en cache et son instruction dans le HTML, mais il ne se met pas automatiquement à jour lorsque les titres ou les numéros de page changent.

Les en-têtes, pieds de page, notes de bas de page, notes de fin, polices incorporées et contenus `altChunk` ne sont pas importés dans cette version. Les mises en page très complexes, notamment les zones de texte, peuvent nécessiter des ajustements.

L’export `.docx` utilise une conversion HTML simplifiée. Il ne garantit pas la recréation des champs de sommaire, des compteurs CSS, des sauts de page ou de la fidélité visuelle du document source. L’export HTML est le format qui conserve le mieux le rendu importé.

## Gestion des rapports

- `Rapports.php` affiche les cartes des rapports avec export Word, export PDF, modification, duplication et suppression.
- `page_rapport.php` permet de créer ou modifier un rapport, importer un DOCX et une image, puis enregistrer ou exporter le contenu.
- `menu.php` contient l’entrée **Mes rapports** après **Mes présentations**.
- `rapport_actions.php` gère les écritures et `rapport_export.php` les téléchargements après vérification de la session et de la propriété du rapport.

### Installation MySQL / XAMPP

1. Sélectionner la base dans phpMyAdmin puis importer `sql/create_rapports.sql`.
2. Configurer `DB_HOST`, `DB_NAME`, `DB_USER` et `DB_PASS` dans l’environnement Apache. À défaut, `database.php` utilise `127.0.0.1`, la base `indicator`, l’utilisateur `root` et un mot de passe vide, comme sur une installation XAMPP locale par défaut.
3. Activer les extensions PHP `pdo_mysql`, `dom`, `zip` et `fileinfo`, puis autoriser Apache à écrire dans `uploads/rapports`.
4. Conserver les fichiers existants `styles.css`, `login.php` et la configuration applicative. Le fichier `config.php` n’est pas inclus dans ce dépôt.
5. Autoriser l’accès Internet du navigateur pour les CDN Tiptap et html2pdf. Le PDF est généré et téléchargé par le navigateur.

Les requêtes utilisent PDO avec des requêtes préparées, les actions POST exigent un jeton CSRF et chaque rapport est limité à son `idutilisateur`. Sous Apache, `uploads/rapports/.htaccess` interdit l’accès direct aux fichiers ; sous Nginx, appliquer une règle équivalente.

### Vérifications statiques

```bash
php -l index.php
node --input-type=module --check < assets/editor.js
node --input-type=module --check < assets/word-document.js
node --input-type=module --check < assets/word-styles.js
```

## Module Flux

Le module **Flux** crée des sources de données réutilisables pour les graphiques. `mesflux.php` présente une carte par flux avec modification, suppression et versions. `flux.php` gère la création et la modification des trois types :

- fichier manuel CSV, TSV, TXT, JSON, XLS ou XLSX ; les fichiers texte sont encodés en UTF-8 ;
- fichier distant collecté en SFTP ;
- résultat d’une requête SQL `SELECT` exécutée par JDBC.

Chaque occurrence est enregistrée dans `flux_versions` avec le contenu source, les colonnes normalisées, les lignes JSON, le nombre de lignes et la date de collecte. À la création d’un flux SQL, la requête JDBC est exécutée immédiatement pour créer la version 1 ; en cas d’échec, le flux est conservé avec son erreur de collecte. Les flux manuels peuvent recevoir une version depuis le formulaire ou depuis la popup **Versions**. La popup de données affiche jusqu’à 500 lignes. Les imports sont limités à 5 Mo et 10 000 lignes. Dans `creer.html`, le sélecteur **Récupérer un flux** charge la dernière version du flux choisi dans le champ **Données**, convertie en TSV pour `traitement.php`.

Les classeurs XLS et XLSX sont lus avec PhpSpreadsheet, sur leur feuille active. Leur contenu est normalisé en TSV avant enregistrement : le binaire Excel n’est pas stocké dans la colonne texte `contenu`. Les formulaires `creer.html` et `analyse.php` utilisent `import_data.php` et `assets/data-import.js` pour effectuer la même conversion côté serveur, avec authentification et jeton CSRF. Les collectes SFTP acceptent également ces deux formats. PhpSpreadsheet et ses dépendances d’exécution sont inclus dans `src/` ; leur autoloader local est `autoload.php`.

### Installation MySQL

Pour une nouvelle installation, importer `sql/create_flux.sql` dans la base `indicator`. La migration crée les tables `flux` et `flux_versions` ; la suppression d’un flux supprime ses versions par cascade. Sur une installation existante qui ne contient pas encore la colonne `jdbc_driver`, importer une fois `sql/add_flux_jdbc_driver.sql`.

Pour lire les fichiers XLS et XLSX, aucun `composer install` n’est nécessaire : les composants et leurs licences sont versionnés dans `src/`, avec le détail dans `src/README.md`. Activer les extensions PHP requises par PhpSpreadsheet, notamment `zip`, `xml`, `gd`, `mbstring` et `iconv`. Le dossier `vendor/` reste ignoré par Git et n’est pas utilisé par l’import Excel.

### Configuration des secrets et du fuseau horaire

Les mots de passe SFTP et JDBC sont chiffrés avec AES-256-GCM avant écriture en base. Ils ne sont jamais renvoyés dans les pages ou les réponses JSON. À la modification, le champ reste volontairement vide et affiche « Mot de passe enregistré et chiffré » : le laisser vide conserve le secret, tandis qu’une nouvelle valeur le remplace. Configurer une clé aléatoire de 32 octets encodée en base64 dans l’environnement Apache et CLI :

```bash
php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"
```

Puis définir `FLUX_CREDENTIAL_KEY` avec le résultat. Sous XAMPP Windows, ouvrir **Apache → Config → Apache (httpd.conf)**, ajouter `SetEnv FLUX_CREDENTIAL_KEY "VOTRE_CLE_BASE64"` avec la clé générée, puis redémarrer Apache. Ne jamais committer ni partager cette clé. Si la base JDBC n’a pas de mot de passe, laisser le champ vide : aucune clé n’est nécessaire pour enregistrer ce flux.

`APP_TIMEZONE` définit le fuseau des planifications et vaut `UTC` par défaut, par exemple `APP_TIMEZONE=Europe/Paris`. Conserver cette clé sauvegardée : sans elle, les identifiants existants ne peuvent plus être déchiffrés.

### Collecte SFTP

Installer et activer l’extension PHP `ssh2`. Le formulaire demande l’hôte, le port, l’utilisateur, le mot de passe et le chemin absolu du fichier distant. Le fichier distant doit respecter les mêmes formats et limites que les imports manuels.

### Collecte JDBC

Installer un **JDK** 11 ou supérieur. Les drivers MySQL, MariaDB, PostgreSQL, SQL Server et SQLite sont inclus dans `drivers/` et sélectionnables dans le formulaire ; `FLUX_JDBC_CLASSPATH` n’est pas nécessaire pour eux. Pour XAMPP/MariaDB, choisir **MariaDB / XAMPP (intégré)** et une URL `jdbc:mariadb:`, même si la version affichée commence par `5.5.5-`. Les versions, licences et empreintes SHA-256 sont documentées dans `drivers/README.md`.

`FLUX_JAVA_BIN` permet de préciser `java.exe` si Java n’est pas dans le PATH, et `FLUX_JDBC_TIMEOUT` limite la durée de la requête. `FLUX_JDBC_CLASSPATH` reste utilisé pour le choix **Driver personnalisé** ou pour ajouter des libraries supplémentaires.

`lib/FluxJdbcCollector.java` est lancé par PHP en mode source Java. La connexion est en lecture seule, y compris avec la configuration spécifique à SQLite, la requête est limitée à 10 000 lignes et seul un `SELECT` ou `WITH` sans instruction de modification est accepté. Le mot de passe est transmis au processus Java par son environnement, jamais dans les arguments de la commande.

Sous XAMPP Windows, ajouter si nécessaire `SetEnv FLUX_JAVA_BIN "C:\Program Files\Java\jdk-21\bin\java.exe"` dans `httpd.conf` avec le chemin réel du JDK, puis redémarrer Apache. Le bouton **Collecter** de la carte permet de relancer la collecte sur un flux existant, notamment pour créer sa version 1 après correction de la configuration.

### Planification

Les fréquences disponibles sont jour, semaine, mois, 2 mois, 3 mois, 4 mois, 6 mois et année. Les collectes hebdomadaires utilisent un jour de semaine ; les autres utilisent une heure et un jour du mois. Les fréquences intervalle et annuelle utilisent aussi un mois de référence. Les dates inexistantes sont ignorées, par exemple le 31 avril ou le 29 février une année non bissextile.

Exécuter le planificateur toutes les minutes avec cron :

```cron
* * * * * /usr/bin/php /var/www/html/cron_collecte_flux.php >> /var/log/indicator-flux.log 2>&1
```

Adapter les chemins à l’installation et vérifier les permissions du fichier de log. `cron_collecte_flux.php` est réservé à la CLI et traite uniquement les flux arrivés à échéance. Il crée une version en cas de succès, conserve une erreur masquant les secrets en cas d’échec, puis calcule la prochaine échéance.

### Sécurité et vérifications

Chaque lecture et écriture est limitée à `$_SESSION['user_id']`. Les actions POST exigent un jeton CSRF et les requêtes JDBC sont en lecture seule. Les identifiants chiffrés et les contenus de versions ne sont pas exposés dans les listes.

Le test `flux_repository_test.php` est refusé sauf si `FLUX_TEST_DATABASE=1` et si `DB_NAME` se termine par `_test`. Il faut au préalable importer la migration dans cette base jetable et configurer `DB_HOST`, `DB_USER` et `DB_PASS` ; le test supprime les données qu’il crée.

```bash
php test/flux_test.php
php test/excel_test.php
FLUX_TEST_DATABASE=1 DB_NAME=indicator_flux_test php test/flux_repository_test.php
php -l flux.php
php -l mesflux.php
php -l flux_collector.php
php -l import_data.php
php -l autoload.php
php -l creation_table.php
node --check assets/flux-form.js
node --check assets/mesflux.js
node --check assets/data-import.js
node --check assets/analyse-form.js
javac -d /tmp/flux-java-check lib/FluxJdbcCollector.java
```

## Module Mes analyses

L’entrée **Mes analyses**, placée sous **Mes graphes**, ouvre `mesanalyse.php`. Chaque carte permet de voir, modifier ou supprimer une analyse. Le formulaire `analyse.php` reprend le chargement d’un fichier CSV, TSV, JSON, XLS ou XLSX, ou d’un flux, et demande une **analyse rédigée**, pas un graphique. Mistral génère d’abord une requête SQLite en lecture seule, puis un fragment HTML en français avec titres, paragraphes, listes et tableaux. Le HTML est assaini côté serveur avant enregistrement et avant chaque affichage.

### Installation MySQL et PHP

Sur une base existante, importer dans l’ordre :

1. `sql/create_analyses.sql` pour créer la table `analyses` ;
2. `sql/add_presentation_analyses.sql` une seule fois pour ajouter `id_analyse` et `contenu_html` aux slides et rétablir le prochain identifiant automatique de `slides`.

Pour une installation vierge, `base_indicator.sql` contient déjà ces deux évolutions : ne pas rejouer la seconde migration sur cette base. Activer les extensions PHP `pdo_mysql`, `pdo_sqlite`, `dom`, `curl` et `mbstring`. Configurer `DB_HOST`, `DB_NAME`, `DB_USER` et `DB_PASS`, ainsi que les paramètres Mistral existants dans `init.php`, sans committer de clé API. Les imports Excel utilisent les composants inclus dans `src/`. Exécuter `composer install` uniquement pour les exports PowerPoint.

### Enregistrement et insertion dans les rapports et présentations

Dans `voir_analyse.php`, le formulaire **Enregistrer le texte HTML** permet de modifier et de réenregistrer le fragment de l’analyse. Dans `page_rapport.php`, le bouton **+** ouvre deux listes : **Graphiques** et **Analyses**. Les graphiques sont toujours insérés comme images. Les analyses sont nettoyées avec DOMPurify puis insérées en HTML dans Tiptap, entre deux marqueurs `<div data-report-analysis-marker="debut|fin" data-analyse-id="…">` conservés dans le HTML du rapport pour les versions futures. Leurs libellés ne sont visibles que dans l’éditeur.

Pour une présentation, le bouton **Insérer une analyse** de `creerPresentation.php` permet de choisir une présentation associée à l’utilisateur ou d’en créer une nouvelle. L’analyse est enregistrée comme slide autonome avec une copie assainie de son HTML. La section **Analyses insérées** permet de la voir ou de la supprimer ; l’enregistrement des slides graphiques la conserve. Si l’analyse source est supprimée, la copie déjà insérée reste disponible. `export_presentation.php` convertit ce fragment en texte structuré dans le PPTX, y compris sans page de garde, et vérifie la session et la propriété lorsqu’une analyse est présente.

Les anciens endpoints de présentation sont conservés pour la compatibilité de leurs pages existantes. Les nouveaux endpoints `inserer_analyse_presentation.php`, `get_presentation_analyses.php` et `supprimer_analyse_presentation.php` exigent l’authentification, la propriété et un jeton CSRF pour les écritures. Les requêtes des analyses utilisent PDO avec des instructions préparées.

### Vérifications

Les tests Mistral utilisent un callable simulé : ils ne consomment pas l’API et ne nécessitent aucune clé. Le test d’intégration est refusé sauf si `ANALYSE_TEST_DATABASE=1` et si `DB_NAME` se termine par `_test` ; importer les migrations dans cette base jetable avant de le lancer.

```bash
php test/analyse_test.php
php test/report_analysis_test.php
ANALYSE_TEST_DATABASE=1 DB_NAME=indicator_analyse_test DB_USER=votre_utilisateur DB_PASS=votre_mot_de_passe php test/analyse_repository_test.php
php -l analyse.php
php -l analyse_actions.php
php -l traitement_analyse.php
php -l voir_analyse.php
php -l page_rapport.php
php -l presentation_repository.php
php -l export_presentation.php
node --check assets/analyse-form.js
node --check assets/presentation-analyses.js
node --check assets/report-graphs.js
node --check assets/word-document.js
```
