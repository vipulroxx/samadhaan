<?php
    include "connection.php";
    require_login();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('home.php');
    }
    csrf_verify();

    $housetype   = isset($_POST['house-type']) ? strtoupper(trim((string) $_POST['house-type'])) : '';
    $housenumber = isset($_POST['house-number']) ? strtoupper(trim((string) $_POST['house-number'])) : '';
    $category    = isset($_POST['category']) ? strtolower(trim((string) $_POST['category'])) : '';
    $concern     = isset($_POST['concern']) ? trim((string) $_POST['concern']) : '';

    $categories = ['civil', 'electrical', 'plumbing', 'housekeeping', 'others'];

    if (!preg_match('/^[A-Z]{1,5}$/', $housetype) || !preg_match('/^[0-9A-Z]{1,6}$/', $housenumber)) {
        flash('error', 'Please select a valid house type and number');
        redirect('home.php');
    }
    if (!in_array($category, $categories, true)) {
        flash('error', 'Please select a category');
        redirect('home.php');
    }
    if ($concern === '' || (function_exists('mb_strlen') ? mb_strlen($concern, 'UTF-8') : strlen($concern)) > 2000) {
        flash('error', 'Please explain your concern (max 2000 characters)');
        redirect('home.php');
    }
    $image = read_uploaded_image('file');
    if ($image === null) {
        flash('error', 'Please upload a valid photo (JPG, PNG or GIF, max 5 MB)');
        redirect('home.php');
    }

    $houseid = $housetype . $housenumber;
    $userid = (int) $_SESSION['id'];
    $name = $_SESSION['name'];
    $issuedon = date('Y-m-d H:i:s');
    $concern_id = date('YmdHis') . $userid;

    db_query(
        "INSERT INTO concern (userid, concernid, name, houseid, category, concern, issuedon, image, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'NOT STARTED')",
        'isssssss',
        [$userid, $concern_id, $name, $houseid, $category, $concern, $issuedon, $image]
    );

    include "lib/ui.php";
    page_start(t('Concern submitted'), 'home.php');
?>
<section class="card ticket" data-celebrate data-clear-draft>
    <span class="ticket-ok"><?php echo icon('check'); ?></span>
    <h1><?php echo te('Your concern has been submitted'); ?></h1>
    <p class="muted"><?php echo te('Keep this number to follow it.'); ?></p>
    <p class="ticket-no"><?php echo e($concern_id); ?></p>
    <dl class="facts">
        <div><dt><?php echo te('House'); ?></dt><dd><?php echo e($houseid); ?></dd></div>
        <div><dt><?php echo te('Category'); ?></dt><dd><?php echo e(category_name($category)); ?></dd></div>
    </dl>
    <p class="say"><?php echo nl2br(e($concern)); ?></p>
    <div class="actions no-print">
        <a class="btn btn-main" href="past.php"><?php echo te('Follow my concerns'); ?></a>
        <button type="button" class="btn" data-copy="<?php echo e($concern_id); ?>"><?php echo te('Copy number'); ?></button>
        <button type="button" class="btn" data-print><?php echo icon('print') . te('Print'); ?></button>
        <a class="btn" href="home.php#raise"><?php echo te('Raise another'); ?></a>
    </div>
</section>
<?php page_end();
