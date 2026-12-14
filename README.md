# rendcoeur

Site portfolio de Rendcoeur. PHP MVC sans framework.
Site public bilingue : français à `/` (par défaut), anglais à `/en`. La page d'édition (`/edit`) reste en français.

## Lancer en local

Prérequis : PHP 8.1+ (extensions `mbstring`, `openssl`, `pdo_mysql`), MySQL ou MariaDB, et Composer.

```sh
composer install
mysql -u root -e "create database if not exists rendcoeur character set utf8mb4 collate utf8mb4_unicode_ci"
mysql -u root --default-character-set=utf8mb4 rendcoeur < database/migrations/2026-12-13_content_tables.sql
mysql -u root --default-character-set=utf8mb4 rendcoeur < database/seeds/2026-12-13_initial_content.sql
php -S localhost:8000 dev-router.php
```

Puis ouvrir http://localhost:8000 (français) ou http://localhost:8000/en (anglais).

`dev-router.php` imite le `.htaccess` de production : seuls `assets/` et les images de `uploads/` sont servis tels quels, tout le reste passe par `index.php`.

Si le `php.ini` local affiche les erreurs (`display_errors = On`), un envoi plus gros que `post_max_size` fait écrire à PHP un avertissement avant même le script : la page d'édition ne peut alors pas répondre 413 proprement (le navigateur bloque déjà ces envois, mais pas `curl`). Pour l'éviter en local :

```sh
php -d display_startup_errors=0 -S localhost:8000 dev-router.php
```

## Base de données

Par défaut : `rendcoeur` sur `127.0.0.1:3306`, utilisateur `root` sans mot de passe. Pour d'autres identifiants, copier `config/database.local.example.php` en `config/database.local.php` (ignoré par git).

Les migrations datées sont dans `database/migrations/`, le contenu initial (provisoire, à remplacer depuis la page d'édition) dans `database/seeds/`. Les deux sont relançables.

## Page d'édition

`/edit` permet de modifier tout le contenu public (À propos, Projets et leurs images, Vidéo FR / EN) et d'activer le mode maintenance. Connexion par email + code à 6 chiffres :

1. copier `config/auth.local.example.php` en `config/auth.local.php` (ignoré par git) et y mettre les adresses autorisées ;
2. configurer l'envoi d'emails (`config/mail.local.php`, voir plus bas) : le code part par email ;
3. ouvrir http://localhost:8000/login.

Les images envoyées vont dans `uploads/` (ignoré par git, sauf son `.htaccess`). Les images d'origine de `assets/img/` ne sont jamais supprimées du disque depuis la page d'édition.

Maintenance : interrupteur sur `/edit`, ou `enabled` dans `config/maintenance.local.php` (voir `config/maintenance.local.example.php`, avec `allowed_ips`).

## Traductions

- Textes d'interface : `lang/fr.php` et `lang/en.php` (mêmes clés, `t('clé')` dans les vues). Une clé absente en anglais s'affiche en français.
- Contenu : colonnes `_fr` / `_en` en base. Un champ anglais vide affiche la valeur française.

## Emails (formulaire de contact, code de connexion)

Par défaut (`driver` = `log`), les messages ne partent pas : ils sont écrits dans `storage/mail.log`.
Pour envoyer pour de vrai, copier `config/mail.local.example.php` en `config/mail.local.php` (ignoré par git) et remplir le SMTP et `contact_to`.

## Images

- `ghozi/` : originaux de l'artiste. Ne jamais les modifier.
- `assets/img/` : copies pour le web (1600 px et `-800` = 800 px de grand côté, sans métadonnées EXIF ni GPS). Les PNG à fond transparent restent en PNG.
