# rendcoeur

Site portfolio de Rendcoeur. PHP MVC sans framework.
Site public bilingue : français à `/` (par défaut), anglais à `/en`. La future page d'édition reste en français.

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

`dev-router.php` imite le `.htaccess` de production : seuls `assets/` et `uploads/` sont servis tels quels, tout le reste passe par `index.php`.

## Base de données

Par défaut : `rendcoeur` sur `127.0.0.1:3306`, utilisateur `root` sans mot de passe. Pour d'autres identifiants, copier `config/database.local.example.php` en `config/database.local.php` (ignoré par git).

Les migrations datées sont dans `database/migrations/`, le contenu initial (provisoire, à remplacer depuis la page d'édition) dans `database/seeds/`. Les deux sont relançables.

## Traductions

- Textes d'interface : `lang/fr.php` et `lang/en.php` (mêmes clés, `t('clé')` dans les vues). Une clé absente en anglais s'affiche en français.
- Contenu : colonnes `_fr` / `_en` en base. Un champ anglais vide affiche la valeur française.

## Emails (formulaire de contact)

Par défaut (`driver` = `log`), les messages ne partent pas : ils sont écrits dans `storage/mail.log`.
Pour envoyer pour de vrai, copier `config/mail.local.example.php` en `config/mail.local.php` (ignoré par git) et remplir le SMTP et `contact_to`.

## Images

- `ghozi/` : originaux de l'artiste. Ne jamais les modifier.
- `assets/img/` : copies pour le web (1600 px et `-800` = 800 px de grand côté, sans métadonnées EXIF ni GPS). Les PNG à fond transparent restent en PNG.
