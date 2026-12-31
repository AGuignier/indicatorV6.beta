# Drivers JDBC intégrés

Les archives JAR sont incluses sans modification pour les collectes Flux. Java 11 ou supérieur reste nécessaire. Le dossier `licenses/` contient les licences et notices applicables.

| Driver | Fichier | Version | Licence | Source |
|---|---|---:|---|---|
| MySQL Connector/J | `mysql-connector-j-8.4.0.jar` | 8.4.0 | GPL v2 avec exception FOSS | https://repo.maven.apache.org/maven2/com/mysql/mysql-connector-j/8.4.0/ |
| MariaDB Connector/J | `mariadb-java-client-3.4.1.jar` | 3.4.1 | LGPL 2.1 | https://repo.maven.apache.org/maven2/org/mariadb/jdbc/mariadb-java-client/3.4.1/ |
| PostgreSQL JDBC | `postgresql-42.7.4.jar` | 42.7.4 | BSD 2-Clause | https://repo.maven.apache.org/maven2/org/postgresql/postgresql/42.7.4/ |
| Microsoft JDBC Driver for SQL Server | `mssql-jdbc-12.8.1.jre11.jar` | 12.8.1 | MIT | https://repo.maven.apache.org/maven2/com/microsoft/sqlserver/mssql-jdbc/12.8.1.jre11/ |
| Xerial SQLite JDBC | `sqlite-jdbc-3.46.1.3.jar` | 3.46.1.3 | Apache 2.0 et licence Zentus | https://repo.maven.apache.org/maven2/org/xerial/sqlite-jdbc/3.46.1.3/ |

Pour XAMPP ou une base MariaDB, y compris lorsque la version affichée commence par `5.5.5-10.4`, choisir **MariaDB Connector/J** avec une URL `jdbc:mariadb:`. MySQL Connector/J 8.4 est destiné à Oracle MySQL 8.x et n’est pas le driver recommandé pour MariaDB.

Les codes sources correspondant aux drivers MySQL et MariaDB sont fournis dans `sources/`. Les fichiers `SHA256SUMS` de `drivers/` et `drivers/sources/` permettent de vérifier l’intégrité des archives avec `sha256sum -c SHA256SUMS` depuis chaque dossier.

Le choix **Driver personnalisé** utilise la variable `FLUX_JDBC_CLASSPATH`. Pour un driver intégré, cette variable est facultative et peut contenir des libraries supplémentaires ; elles sont ajoutées au classpath avant le JAR intégré.
