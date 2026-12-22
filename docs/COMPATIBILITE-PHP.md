# Compatibilité PHP 8.4 et versions ultérieures — audit

**Résultat** : le code de l’application et ses dépendances fonctionnent sous **PHP 8.4.29** et **PHP 8.5.14** sans aucune dépréciation, ni dans les tests automatisés ni en navigation réelle. Une seule pratique obsolète a été trouvée dans le code de l’application, puis corrigée. Aucun contournement (`@`, `error_reporting` réduit, filtre de dépréciations) n’a été ajouté.

## 1. Méthode

1. **Exécution réelle.** PHP 8.4.29 et PHP 8.5.14 ont été compilés depuis les sources officielles, avec les mêmes extensions que la production.
2. **Analyse à la compilation** : `php -l` en `error_reporting=-1`, sous 8.4 et 8.5, sur tous les fichiers PHP de `app/`, `config/`, `database/`, `routes/`, `bootstrap/` et `tests/`. Ce contrôle couvre les dépréciations détectées dès la compilation, comme les types nullables implicites (`Type $x = null`).
3. **Recherche ciblée** des fonctions et syntaxes dépréciées en 8.1 → 8.5 :
   - `imagedestroy`, `finfo_close`, `curl_close`, `xml_parser_free` ;
   - transtypages non canoniques (`(integer)`, `(boolean)`, `(double)`) ;
   - `strftime`, `utf8_encode` / `utf8_decode`, interpolation `${…}` ;
   - `E_STRICT`, `lcg_value`, `setAccessible`, constante `DATE_RFC7231` ;
   - paramètre `$escape` implicite de `str_getcsv` / `fgetcsv` / `fputcsv` ;
   - `ReflectionMethod` à un argument, `__sleep` / `__wakeup`, propriétés dynamiques.
4. **Tests en mode strict.** Par défaut, Laravel **ignore** les dépréciations pendant les tests. Avec `WEBX_STRICT_DEPRECATIONS=1`, `tests/TestCase.php` les transforme en erreurs : toute dépréciation fait alors échouer le test, qu’elle vienne de l’application ou d’une dépendance. Une sonde a confirmé que le mécanisme fonctionne.
5. **Navigation réelle** : le site a été servi par PHP 8.4, puis 8.5, avec le journal des dépréciations activé (`LOG_DEPRECATIONS_CHANNEL`). Les trois parcours navigateur ont été joués (site public, Web-X, modernisation). Le journal est resté vide.
6. **Dépendances** : `composer check-platform-reqs` sous 8.4 et 8.5 ne signale rien.
   - Versions utilisées : Laravel 12, AWS SDK 3.415, Flysystem 3, League CommonMark 2, PHPUnit 11.
   - Aucune dépendance n’exclut PHP 8.4 ou 8.5.
   - `composer audit` ne signale aucune vulnérabilité.

## 2. Corrections

| Fichier | Avant | Après | Motif |
| --- | --- | --- | --- |
| `app/Services/MediaService.php` (3), `app/Services/IdentityService.php` (2), `app/Support/Media.php` (2) | `imagedestroy($image)` | `unset($image)` | `imagedestroy()` est obsolète depuis PHP 8.5 : depuis 8.0, les images GD sont des objets `GdImage` libérés automatiquement. `unset()` libère la mémoire au même moment, sans changer le comportement. |
| `composer.json` | `"php": "^8.2"` | `"php": "^8.3"` | La contrainte reflète les versions réellement testées : 8.3, 8.4 et 8.5. |

Rien d’autre n’a été relevé : aucun type nullable implicite, aucune fonction ni syntaxe de la liste ci-dessus, aucune propriété dynamique (les modèles Eloquent déclarent leurs attributs).

## 3. Résultats

| Contrôle | PHP 8.3.6 | PHP 8.4.29 | PHP 8.5.14 |
| --- | --- | --- | --- |
| `php -l` (dépréciations de compilation) | — | aucune | aucune |
| Tests PHPUnit, mode strict | 204 réussis, 0 dépréciation | 204 réussis, 0 dépréciation | 204 réussis, 0 dépréciation |
| Intégration S3 avec IAM, mode strict | 4 réussis | 4 réussis | 4 réussis |
| Parcours navigateur (3 suites), journal des dépréciations | réussis | réussis, journal vide | réussis, journal vide |

Les 4 tests ignorés dans la suite principale sont ceux d’intégration S3. Ils demandent un serveur de test et s’exécutent avec `bash tests/s3/tester.sh` (ligne suivante du tableau).

## 4. Maintien de la compatibilité

L’intégration continue (`.github/workflows/tests.yml`) exécute désormais la suite sur PHP **8.3, 8.4 et 8.5**, avec `WEBX_STRICT_DEPRECATIONS=1`, ainsi que les tests d’intégration S3. Une dépréciation introduite plus tard fera échouer la vérification au lieu de passer inaperçue.

En local :

```bash
WEBX_STRICT_DEPRECATIONS=1 php artisan test
WEBX_STRICT_DEPRECATIONS=1 bash tests/s3/tester.sh
```
