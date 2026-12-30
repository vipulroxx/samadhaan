<?php
include "connection.php";
include "lib/ui.php";
$error = get_flash('error');
auth_page(t('Log in'), function () use ($error) { ?>
    <form action="login.php" method="post">
        <h2><?php echo te('Welcome home'); ?></h2>
        <p class="muted"><?php echo te('Log in to raise a concern or follow one.'); ?></p>
        <?php echo csrf_field(); ?>
        <?php notice_box($error, 'error'); ?>
        <label for="employeeid"><?php echo te('Employee ID'); ?></label>
        <input type="text" id="employeeid" name="employeeid" autocomplete="username" required autofocus>
        <label for="password"><?php echo te('Password'); ?></label>
        <div class="pass"><input type="password" id="password" name="password" autocomplete="current-password" required></div>
        <button type="submit" class="btn btn-main btn-wide"><?php echo te('Log in') . icon('arrow'); ?></button>
        <a href="signup.php" class="ca"><?php echo te('Create an account'); ?></a>
    </form>
<?php });
