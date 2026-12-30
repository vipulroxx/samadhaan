<?php
include "connection.php";
require_login();
include "lib/ui.php";
$rows = ui_concerns();
$counts = status_counts($rows);
page_start(t('My concerns'), 'past.php');
?>
<div class="page-title"><h1><?php echo te('My concerns'); ?></h1></div>
<?php if (!$rows) {
    empty_state('No concerns yet', 'When you raise one, you can follow it here.');
} else { ?>
<div class="stats">
    <?php foreach ($counts as $k => $n) { ?>
    <button type="button" class="card stat glow s-<?php echo $k; ?>" data-pick="<?php echo $k; ?>" aria-pressed="false"><b data-num="<?php echo $n; ?>"><?php echo $n; ?></b><span><?php echo e(status_label($k)); ?></span></button>
    <?php } ?>
</div>
<?php concern_filters(); ?>
<div class="grid" data-list><?php foreach ($rows as $r) { concern_card($r); } ?></div>
<p class="none muted" data-none hidden><?php echo te('Nothing matches. Try fewer words or clear the filters.'); ?></p>
<?php }
page_end();
