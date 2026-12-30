<?php
include "connection.php";
require_login();
include "lib/ui.php";
page_start(t('Home care'), 'tools.php');
?>
<div class="page-title"><h1><?php echo te('Home care'); ?></h1><p class="muted"><?php echo te('Reminders are kept on this device only.'); ?></p></div>
<section class="card">
    <h2><?php echo te('Upkeep reminders'); ?></h2>
    <div class="care" data-care></div>
    <form class="care-add" data-care-add>
        <label><?php echo te('Add your own'); ?><input type="text" name="what" maxlength="60" required placeholder="<?php echo te('For example, geyser service'); ?>"></label>
        <label><?php echo te('Every how many months'); ?><input type="number" name="every" min="1" max="60" value="6" required></label>
        <button class="btn btn-main"><?php echo icon('plus') . te('Add'); ?></button>
    </form>
</section>
<section class="card">
    <h2><?php echo te('Split a shared cost'); ?></h2>
    <p class="muted"><?php echo te('For tank cleaning, festival decorations or a common repair.'); ?></p>
    <form class="two splitter" data-split>
        <label><?php echo te('Total in rupees'); ?><input type="number" name="total" min="1" inputmode="numeric"></label>
        <label><?php echo te('Number of homes'); ?><input type="number" name="homes" min="1" value="4" inputmode="numeric"></label>
    </form>
    <p class="split-out" aria-live="polite" data-split-out></p>
    <a class="btn" data-split-share target="_blank" rel="noopener noreferrer" hidden><?php echo icon('share') . te('Share on WhatsApp'); ?></a>
</section>
<?php page_end();
