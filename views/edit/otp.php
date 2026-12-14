<?php
/**
 * Connexion, étape 2 : code reçu par email.
 *
 * @var string      $email
 * @var string|null $error
 * @var string|null $info
 */
?>
<section class="auth wrap">
    <h1>Code de connexion</h1>
    <p>Saisissez le code à 6 chiffres envoyé à <strong><?= e($email) ?></strong>.</p>

    <?php if ($error): ?>
        <p class="form-status form-status--error" role="alert"><?= e($error) ?></p>
    <?php elseif ($info): ?>
        <p class="form-status form-status--success" role="status"><?= e($info) ?></p>
    <?php endif; ?>

    <form class="auth__form" method="post" action="/otp-verify">
        <?= \Core\Csrf::field() ?>
        <div class="field">
            <label for="otp-code">Code</label>
            <input id="otp-code" name="code" type="text" inputmode="numeric" pattern="[0-9 ]{6,7}" maxlength="7"
                   autocomplete="one-time-code" required autofocus>
        </div>
        <button class="btn" type="submit">Se connecter</button>
    </form>

    <p class="auth__alt"><a href="/login">Demander un nouveau code</a></p>
</section>
