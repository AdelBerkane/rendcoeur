# rendcoeur

Site portfolio de Rendcoeur. PHP MVC sans framework, en français uniquement.

## Lancer en local

Prérequis : PHP 8.1+ (extensions `mbstring`, `openssl`) et Composer.

```sh
composer install
php -S localhost:8000 dev-router.php
```

Puis ouvrir http://localhost:8000.

`dev-router.php` imite le `.htaccess` de production : seuls `assets/` et `uploads/` sont servis tels quels, tout le reste passe par `index.php`.

## Emails (formulaire de contact)

Par défaut (`driver` = `log`), les messages ne partent pas : ils sont écrits dans `storage/mail.log`.
Pour envoyer pour de vrai, copier `config/mail.local.example.php` en `config/mail.local.php` (ignoré par git) et remplir le SMTP et `contact_to`.

## Images

- `ghozi/` : originaux de l'artiste. Ne jamais les modifier.
- `assets/img/` : copies pour le web (1600 px et `-800` = 800 px de grand côté, sans métadonnées EXIF ni GPS). Les PNG à fond transparent restent en PNG.
