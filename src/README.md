# Composants PhpSpreadsheet autonomes

L’application utilise `../autoload.php` pour charger les classes depuis ce répertoire. Aucun fichier `vendor/autoload.php` n’est nécessaire pour les imports et exports Excel.

## Composants inclus

| Composant | Répertoire | Version de référence |
| --- | --- | --- |
| PhpSpreadsheet | `PhpSpreadsheet/` | Sources déjà versionnées dans l’application |
| Composer PCRE | `Composer/Pcre/` | 3.4.0 |
| PSR Simple Cache | `Psr/SimpleCache/` | 3.0.0 |
| MarkBaker Matrix | `Matrix/` | 3.0.1 |
| MarkBaker Complex | `Complex/` | 3.0.2 |
| ZipStream PHP | `ZipStream/` | 3.1.2 |

Les références exactes des paquets sont conservées dans le `composer.lock` racine. Les fichiers sont copiés sans modification dans les répertoires PSR-4 correspondants. Les extensions de développement PHPStan de Composer PCRE ne sont pas incluses, car elles ne sont pas utilisées à l’exécution.

## Licences

Les textes de licence sont conservés dans `licenses/` :

- `PhpSpreadsheet-LICENSE.txt` ;
- `Composer-Pcre-LICENSE.txt` ;
- `Psr-SimpleCache-LICENSE.md` ;
- `Matrix-LICENSE.md` ;
- `Complex-LICENSE.md` ;
- `ZipStream-LICENSE.txt`.

## Prérequis et vérification

Les extensions PHP requises par PhpSpreadsheet restent nécessaires, notamment `zip`, `xml`, `gd`, `mbstring` et `iconv`. Les renderers JpGraph et les outils de développement ne sont pas chargés par les imports XLS/XLSX.

Depuis la racine de l’application :

```bash
php test/excel_test.php
```

Ce test génère puis relit des fichiers XLSX et XLS avec les composants locaux. Il peut être exécuté après avoir renommé ou supprimé le répertoire `vendor/`.
