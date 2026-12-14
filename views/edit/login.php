<?php
/**
 * Connexion, étape 1 : adresse email.
 *
 * @var string|null $error
 * @var string|null $info
 */
?>
<section class="auth wrap">
    <h1>Connexion</h1>
    <p>Indiquez votre adresse email : vous recevrez un code à 6 chiffres pour accéder à la page d’édition.</p>

    <?php if ($error): ?>
        <p class="form-status form-status--error" role="alert"><?= e($error) ?></p>
    <?php elseif ($info): ?>
        <p class="form-status form-status--success" role="status"><?= e($info) ?></p>
    <?php endif; ?>

    <form class="auth__form" method="post" action="/login">
        <?= \Core\Csrf::field() ?>
        <div class="field">
            <label for="login-email">Adresse email</label>
            <input id="login-email" name="email" type="email" autocomplete="email" required maxlength="254" autofocus>
        </div>
        <button class="btn" type="submit">Recevoir un code</button>
    </form>
</section>
