<?php

/**
 * Chaînes d'interface du site public, en français (langue par défaut).
 * Une clé absente de lang/en.php s'affiche en français. Lues par t() / Lang::t().
 */
return [
    // Sélecteur de langue. code et name décrivent CETTE langue (name s'affiche dans sa propre langue).
    'lang.code' => 'FR',
    'lang.name' => 'Français',
    'lang.menu' => 'Choisir la langue, langue actuelle :',

    // Mise en page
    'meta.title'          => 'Rendcoeur · artiste',
    'meta.title_page'     => '{title} · Rendcoeur',
    'meta.description'    => 'Rendcoeur, artiste : fresques, collages, linogravure, broderie.',
    'layout.skip_link'    => 'Aller au contenu',
    'layout.nav_label'    => 'Navigation principale',
    'layout.footer'       => '© {year} Rendcoeur. Toutes les œuvres sont protégées par le droit d’auteur.',

    // Réseaux sociaux (pied de page) : une clé social.<réseau> par entrée de config/social.php.
    'social.label'     => 'Réseaux sociaux',
    'social.instagram' => 'Rendcoeur sur Instagram (nouvel onglet)',
    'social.facebook'  => 'Rendcoeur sur Facebook (nouvel onglet)',
    'social.linkedin'  => 'Rendcoeur sur LinkedIn (nouvel onglet)',

    // En-tête de page : contenu en base (table heroes). hero.title sert quand le titre est vide ;
    // la partie entre crochets est surlignée (marked()).
    'hero.label' => 'Présentation',
    'hero.title' => 'Rend[coeur0420]',

    // Sections
    'about.title'    => 'À propos',
    'projects.title' => 'Projets',
    'video.title'    => 'Vidéo',
    'contact.title'  => 'Contact',

    // Projets (accordéon de bandes)
    'projects.untitled'   => 'Projet {n}',
    'projects.main_image' => 'Image principale : {alt}',
    'projects.pause'      => 'Mettre en pause le défilement',
    'projects.resume'     => 'Reprendre le défilement',

    // Visionneuse des images d'un projet. lightbox.count / status / status_alt sont lues par main.js (#i18n).
    'lightbox.label'         => 'Image agrandie',
    'lightbox.close'         => 'Fermer',
    'lightbox.prev'          => 'Image précédente',
    'lightbox.next'          => 'Image suivante',
    'lightbox.open'          => 'Agrandir l’image : {alt}',
    'lightbox.open_untitled' => 'Agrandir l’image {n}',
    'lightbox.open_main'     => 'Agrandir l’image principale',
    'lightbox.count'         => '{n} / {total}',
    'lightbox.status'        => 'Image {n} sur {total}',
    'lightbox.status_alt'    => 'Image {n} sur {total} : {alt}',

    // Vidéo : rien n'est chargé depuis la plateforme sans l'accord du visiteur.
    'video.consent'  => 'Cette vidéo est hébergée sur {provider}. La lire ici charge le lecteur de {provider}, qui peut déposer des cookies.',
    'video.accept'   => 'Accepter et lire la vidéo',
    'video.refuse'   => 'Refuser',
    'video.refused'  => 'Vous avez refusé les cookies de {provider} : la vidéo n’est pas chargée sur ce site.',
    'video.watch'    => 'Voir sur {provider}',
    'video.play'     => 'Lire la vidéo',
    'video.withdraw' => 'Retirer mon accord pour {provider}',

    // Contact : formulaire
    'contact.intro'          => 'Une commande, une fresque, une collaboration ?',
    'contact.intro_mark'     => 'Écrivez-moi.',
    'contact.name'           => 'Nom',
    'contact.email'          => 'Email',
    'contact.message'        => 'Message',
    'contact.honeypot_label' => 'Ne pas remplir ce champ',
    'contact.submit'         => 'Envoyer',

    // Contact : messages
    'contact.success'           => 'Merci, votre message a bien été envoyé.',
    'contact.error.session'     => 'La session a expiré. Merci de renvoyer le formulaire.',
    'contact.error.throttle'    => 'Un message vient d’être envoyé. Merci de patienter une minute avant de réessayer.',
    'contact.error.technical'   => 'Le message n’a pas pu être envoyé à cause d’un problème technique. Merci de réessayer plus tard.',
    'contact.error.invalid'     => 'Le message n’a pas été envoyé : merci de corriger les champs indiqués.',
    'contact.error.encoding'    => 'Ce champ contient des caractères non valides.',
    'contact.error.name_empty'  => 'Merci d’indiquer votre nom.',
    'contact.error.name_max'    => 'Le nom ne doit pas dépasser {max} caractères.',
    'contact.error.email_empty' => 'Merci d’indiquer votre adresse email.',
    'contact.error.email'       => 'Cette adresse email ne semble pas valide.',
    'contact.error.msg_empty'   => 'Merci d’écrire un message.',
    'contact.error.msg_min'     => 'Le message doit faire au moins {min} caractères.',
    'contact.error.msg_max'     => 'Le message ne doit pas dépasser {max} caractères.',

    // Erreurs
    '404.title' => 'Page introuvable',
    '404.text'  => 'Cette page n’existe pas ou a été déplacée.',
    '404.back'  => 'Retour à l’accueil',
    'error.method_not_allowed' => 'Méthode non autorisée.',

    // Maintenance (interrupteur de la page d'édition ou config/maintenance.php)
    'maintenance.title' => 'Site en maintenance',
    'maintenance.text'  => 'Le site est en cours de mise à jour. Merci de revenir un peu plus tard.',
];
