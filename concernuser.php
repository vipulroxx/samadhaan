<?php
    include "connection.php";
    require_login();
    include "lib/ui.php";

    $id = isset($_POST['concern-id']) ? (int) $_POST['concern-id'] : (isset($_GET['concern-id']) ? (int) $_GET['concern-id'] : 0);
    if ($id <= 0) {
        die("Invalid request. Concern ID not provided.");
    }

    // Users may only view their own concerns (admins may view any).
    if (is_admin()) {
        $res = db_query("SELECT * FROM concern WHERE id = ?", 'i', [$id]);
    } else {
        $res = db_query("SELECT * FROM concern WHERE id = ? AND userid = ?", 'ii', [$id, (int) $_SESSION['id']]);
    }
    $row = mysqli_fetch_assoc($res);
    if (!$row) {
        http_response_code(404);
        die("Concern not found.");
    }

    $k = status_key($row['status']);
    $facts = [
        'House' => $row['houseid'], 'Concern ID' => $row['concernid'], 'Agency' => $row['agency'],
        'Attended by' => $row['attendedby'], 'Cost' => $row['price'] ? rupees($row['price']) : '',
    ];
    page_start(t('Concern %s', $row['concernid']), 'past.php');
?>
<a class="back" href="past.php"><?php echo icon('chevron') . te('My concerns'); ?></a>
<section class="card detail s-<?php echo $k; ?>" <?php echo $k === 'done' ? 'data-celebrate-once="' . (int) $row['id'] . '"' : ''; ?>>
    <div class="detail-head"><span class="cat-ico big"><?php echo icon(category_key($row['category'])); ?></span>
        <div><h1><?php echo e(category_name($row['category'])); ?></h1><p class="muted"><?php echo e(ui_date($row['issuedon'], true)); ?></p></div><?php echo status_chip($row['status']); ?></div>
    <p class="say" data-say><?php echo nl2br(e($row['concern'])); ?></p>
    <dl class="facts"><?php foreach ($facts as $label => $v) { ?><div><dt><?php echo te($label); ?></dt><dd><?php echo e((string) $v !== '' ? $v : t('Not yet')); ?></dd></div><?php } ?></dl>
    <div class="actions no-print">
        <button type="button" class="btn" data-speak><?php echo icon('volume') . te('Read aloud'); ?></button>
        <button type="button" class="btn" data-print><?php echo icon('print') . te('Print'); ?></button>
        <a class="btn" target="_blank" rel="noopener noreferrer" href="https://wa.me/?text=<?php echo e(rawurlencode(t('Concern %s', $row['concernid']) . ' · ' . category_name($row['category']) . ' · ' . $row['houseid'] . ' · ' . status_label($k))); ?>"><?php echo icon('share') . te('Share on WhatsApp'); ?></a>
    </div>
</section>
<section class="card"><h2><?php echo te('Progress'); ?></h2><?php concern_timeline($row); ?></section>
<?php concern_photos($row);
page_end();
