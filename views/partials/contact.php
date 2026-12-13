<?php
/**
 * @var array    $contact  voir ContactService::formState()
 * @var callable $number
 */
$errors = $contact['errors'];
$old    = $contact['old'];

$field = function (string $name) use ($errors): string {
    if (!isset($errors[$name])) {
        return '';
    }
    return ' aria-invalid="true" aria-describedby="' . $name . '-erreur"';
};
$error = fn(string $name): string => isset($errors[$name])
    ? '<p class="field__error" id="' . $name . '-erreur">' . e($errors[$name]) . '</p>'
    : '';
?>
<section class="section" id="contact" aria-labelledby="contact-titre">
    <div class="wrap">
        <header class="section-intro">
            <span class="section-intro__num" aria-hidden="true"><?= $number('contact') ?></span>
            <h2 id="contact-titre"><?= e(t('contact.title')) ?></h2>
        </header>

        <div class="contact">
            <p class="contact__intro"><?= e(t('contact.intro')) ?> <span class="mark"><?= e(t('contact.intro_mark')) ?></span></p>

            <form class="contact__form" method="post" action="/contact" novalidate>
                <?php if ($contact['status'] !== null): ?>
                    <div class="form-status form-status--<?= e($contact['status']) ?>"
                         role="<?= $contact['status'] === 'error' ? 'alert' : 'status' ?>" tabindex="-1" data-form-status>
                        <?= e($contact['message']) ?>
                    </div>
                <?php endif; ?>

                <?= \Core\Csrf::field() ?>
                <input type="hidden" name="started" value="<?= e($contact['started']) ?>">
                <input type="hidden" name="lang" value="<?= e(\Core\Lang::get()) ?>">

                <div class="field">
                    <label for="contact-nom"><?= e(t('contact.name')) ?></label>
                    <input id="contact-nom" name="nom" type="text" autocomplete="name" required
                           maxlength="<?= $contact['max']['nom'] ?>" value="<?= e($old['nom']) ?>"<?= $field('nom') ?>>
                    <?= $error('nom') ?>
                </div>

                <div class="field">
                    <label for="contact-email"><?= e(t('contact.email')) ?></label>
                    <input id="contact-email" name="email" type="email" autocomplete="email" required
                           maxlength="<?= $contact['max']['email'] ?>" value="<?= e($old['email']) ?>"<?= $field('email') ?>>
                    <?= $error('email') ?>
                </div>

                <div class="field">
                    <label for="contact-message"><?= e(t('contact.message')) ?></label>
                    <textarea id="contact-message" name="message" rows="7" required
                              minlength="<?= $contact['min']['message'] ?>"
                              maxlength="<?= $contact['max']['message'] ?>"<?= $field('message') ?>><?= e($old['message']) ?></textarea>
                    <?= $error('message') ?>
                </div>

                <?php // Piège à robots : invisible et hors du parcours clavier. Un humain ne le remplit jamais. ?>
                <div class="hp" aria-hidden="true">
                    <label for="contact-<?= e($contact['honeypot']) ?>"><?= e(t('contact.honeypot_label')) ?></label>
                    <input id="contact-<?= e($contact['honeypot']) ?>" name="<?= e($contact['honeypot']) ?>" type="text" tabindex="-1" autocomplete="off">
                </div>

                <button class="btn" type="submit"><?= e(t('contact.submit')) ?></button>
            </form>
        </div>
    </div>
</section>
