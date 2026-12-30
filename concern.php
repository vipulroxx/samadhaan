<?php
include "connection.php";
require_admin();
include "lib/ui.php";

$id = isset($_GET['concern-id']) ? (int) $_GET['concern-id'] : (isset($_POST['concern-id']) ? (int) $_POST['concern-id'] : 0);
if ($id <= 0) {
    die("Invalid request. Concern ID not provided.");
}

$row = mysqli_fetch_assoc(db_query("SELECT * FROM concern WHERE id = ?", 'i', [$id]));
if (!$row) {
    http_response_code(404);
    die("Concern not found.");
}
$success = get_flash('success');
$error = get_flash('error');
page_start(t('Concern %s', $row['concernid']), 'admin.php#board');
?>
<a class="back" href="admin.php#board"><?php echo icon('chevron') . te('All concerns'); ?></a>
<?php notice_box($success, 'success'); notice_box($error, 'error'); ?>
<div class="split">
<div>
    <section class="card detail s-<?php echo status_key($row['status']); ?>">
        <div class="detail-head"><span class="cat-ico big"><?php echo icon(category_key($row['category'])); ?></span>
            <div><h1><?php echo e(category_name($row['category'])); ?> · <?php echo e($row['houseid']); ?></h1>
            <p class="muted"><?php echo e(ucwords(strtolower($row['name']))); ?> · <?php echo e(ui_date($row['issuedon'], true)); ?></p></div><?php echo status_chip($row['status']); ?></div>
        <p class="say" data-say><?php echo nl2br(e($row['concern'])); ?></p>
        <p class="muted">#<?php echo e($row['concernid']); ?></p>
        <div class="actions no-print">
            <button type="button" class="btn" data-speak><?php echo icon('volume') . te('Read aloud'); ?></button>
            <button type="button" class="btn" data-print><?php echo icon('print') . te('Print job slip'); ?></button>
        </div>
    </section>
    <?php concern_photos($row); ?>
</div>
<div>
    <section class="card"><h2><?php echo te('Progress'); ?></h2><?php concern_timeline($row); ?>
        <a class="btn btn-main btn-wide no-print" href="attend.php?concern-id=<?php echo (int) $row['id']; ?>"><?php echo icon('camera') . te('Attend with a photo'); ?></a></section>
    <form action="update_concern.php" method="POST" class="card no-print">
        <h2><?php echo te('Edit details'); ?></h2>
        <?php echo csrf_field(); ?>
        <input type="hidden" name="concern-id" value="<?php echo (int) $row['id']; ?>">
        <label><?php echo te('Status'); ?><select name="status">
            <?php foreach (['NOT STARTED' => 'open', 'ONGOING' => 'ongoing', 'COMPLETED' => 'done'] as $v => $k) { ?>
            <option value="<?php echo $v; ?>" <?php echo $row['status'] === $v ? 'selected' : ''; ?>><?php echo e(status_label($k)); ?></option><?php } ?>
        </select></label>
        <label><?php echo te('Attended on'); ?><input type="datetime-local" step="1" name="attendedon" value="<?php echo $row['attendedon'] ? e(date('Y-m-d\TH:i:s', strtotime($row['attendedon']))) : ''; ?>"></label>
        <label><?php echo te('Attended by'); ?><input type="text" name="attendedby" maxlength="255" value="<?php echo e($row['attendedby']); ?>"></label>
        <label><?php echo te('Agency'); ?><input type="text" name="agency" maxlength="255" value="<?php echo e($row['agency']); ?>"></label>
        <label><?php echo te('Cost in rupees'); ?><input type="number" name="price" min="0" max="2147483647" value="<?php echo e($row['price']); ?>"></label>
        <button type="submit" class="btn btn-main btn-wide"><?php echo te('Save changes'); ?></button>
    </form>
</div>
</div>
<?php page_end();
