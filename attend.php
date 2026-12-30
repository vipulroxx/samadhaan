<?php
    include "connection.php";
    require_admin();
    include "lib/ui.php";
    $id = isset($_GET['concern-id']) ? (int) $_GET['concern-id'] : 0;
    $row = $id > 0 ? mysqli_fetch_assoc(db_query("SELECT id FROM concern WHERE id = ?", 'i', [$id])) : null;
    $error = get_flash('error');
    $old = get_flash('old', []);
    function old($k) { global $old; return isset($old[$k]) ? e($old[$k]) : ''; }
    page_start(t('Attend with a photo'), 'admin.php#board');
    if ($row) { ?>
<a class="back" href="concern.php?concern-id=<?php echo (int) $row['id']; ?>"><?php echo icon('chevron') . te('Back'); ?></a>
<form class="card narrow" action="assign.php" method="POST" enctype="multipart/form-data">
    <h1><?php echo te('Attend with a photo'); ?></h1>
    <?php echo csrf_field(); ?>
    <input type="hidden" name="concern-id" value="<?php echo (int) $row['id']; ?>">
    <?php notice_box($error, 'error'); ?>
    <label><?php echo te('Attended by'); ?><input type="text" name="attendee-name" required maxlength="255" value="<?php echo old('attendee-name'); ?>"></label>
    <label><?php echo te('Agency'); ?><input type="text" name="agency" required maxlength="255" value="<?php echo old('agency'); ?>"></label>
    <label><?php echo te('Cost in rupees'); ?><input type="number" min="0" max="2147483647" name="price" required value="<?php echo old('price'); ?>"></label>
    <fieldset class="pick"><legend><?php echo te('Status'); ?></legend>
        <?php foreach (['ONGOING' => 'ongoing', 'COMPLETED' => 'done'] as $v => $k) { ?>
        <label><input type="radio" name="status" required value="<?php echo $v; ?>" <?php echo isset($old['status']) && $old['status'] === $v ? 'checked' : ''; ?>><?php echo e(status_label($k)); ?></label><?php } ?>
    </fieldset>
    <label class="drop" data-drop><input type="file" name="file" accept="image/*" required><?php echo icon('camera'); ?><b><?php echo te('Signature or photo of the finished work'); ?></b><img alt="<?php echo te('Your photo'); ?>" hidden></label>
    <button class="btn btn-main btn-wide" type="submit"><?php echo te('Save'); ?></button>
</form>
<?php } else {
        empty_state('Concern not found', 'It may have been removed.');
    }
    page_end();
