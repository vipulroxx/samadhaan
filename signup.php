<?php
include "connection.php";
include "lib/ui.php";
$error = get_flash('error');
$success = get_flash('success');
$old = get_flash('old', []);
auth_page(t('Create an account'), function () use ($error, $success, $old) {
    $val = function ($k) use ($old) { return e(isset($old[$k]) ? $old[$k] : ''); }; ?>
    <form action="signup-check.php" method="POST" <?php echo $success ? 'data-celebrate' : ''; ?>>
        <h2><?php echo te('Join your society'); ?></h2>
        <p class="muted"><?php echo te('Use the name and Employee ID in the society records.'); ?></p>
        <?php echo csrf_field(); ?>
        <?php notice_box($error, 'error'); notice_box($success, 'success'); ?>
        <label for="name"><?php echo te('Full name'); ?></label>
        <input type="text" id="name" name="name" autocomplete="name" required value="<?php echo $val('name'); ?>">
        <label for="employeeid"><?php echo te('Employee ID'); ?></label>
        <input type="text" id="employeeid" name="employeeid" autocomplete="username" required value="<?php echo $val('employeeid'); ?>">
        <label for="email"><?php echo te('Email'); ?></label>
        <input type="email" id="email" name="email" autocomplete="email" required value="<?php echo $val('email'); ?>">
        <label for="password"><?php echo te('Password'); ?></label>
        <div class="pass"><input type="password" id="password" name="password" autocomplete="new-password" minlength="8" required data-strength></div>
        <p class="strength" aria-live="polite"><i></i><span><?php echo te('At least 8 characters'); ?></span></p>
        <label for="re_password"><?php echo te('Repeat password'); ?></label>
        <div class="pass"><input type="password" id="re_password" name="re_password" autocomplete="new-password" required data-match="password"></div>
        <button type="submit" class="btn btn-main btn-wide"><?php echo te('Create account'); ?></button>
        <a href="index.php" class="ca"><?php echo te('Already have an account?'); ?></a>
    </form>
<?php });
