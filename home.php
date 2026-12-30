<?php
include "connection.php";
require_login();
if (is_admin()) {
    redirect('admin.php');
}
include "lib/ui.php";
include "lib/people.php";
$error = get_flash('error');
$rows = ui_concerns();
$counts = status_counts($rows);
// Only ACC has a fixed list of houses; residents of other societies type theirs.
$society = my_society();
$houses = !$society || $society['acc_houses'] ? require __DIR__ . '/lib/houses.php' : null;
$open = $counts['open'] + $counts['ongoing'];
page_start(t('Home'), 'home.php');
?>
<section class="hero">
    <div class="hero-text">
        <h1><?php echo e(greeting()); ?>, <span class="shine"><?php echo e(first_name()); ?></span></h1>
        <p class="lead"><?php echo $rows ? te('%s of your concerns are open and %s are solved.', $open, $counts['done']) : te('Nothing is reported from your home yet.'); ?></p>
        <a class="btn btn-ink" href="#raise"><?php echo icon('plus') . te('Raise a concern'); ?></a>
    </div>
    <?php echo skyline($counts); ?>
    <?php if ($rows) { ?><p class="hero-key"><span><i class="k-gold"></i><?php echo te('Solved'); ?></span><span><i class="k-pink"></i><?php echo te('Still open'); ?></span></p><?php } ?>
</section>

<div data-changes></div>

<section id="raise" class="card wizard-card">
    <h2><?php echo te('What needs fixing?'); ?></h2>
    <?php notice_box($error, 'error'); ?>
    <form action="submit.php" method="POST" enctype="multipart/form-data" class="wizard" data-wizard>
        <?php echo csrf_field(); ?>
        <ol class="steps" aria-hidden="true"><li><?php echo te('Type'); ?></li><li><?php echo te('House'); ?></li><li><?php echo te('Details'); ?></li><li><?php echo te('Photo'); ?></li></ol>

        <fieldset class="step">
            <legend><?php echo te('Pick the type of problem'); ?></legend>
            <div class="cats">
                <?php foreach (ui_categories() as $key => $c) { ?>
                <label class="cat tilt"><input type="radio" name="category" value="<?php echo $key; ?>" required>
                    <span class="cat-ico"><?php echo icon($key); ?></span><b><?php echo te($c[0]); ?></b><small><?php echo te($c[1]); ?></small></label>
                <?php } ?>
            </div>
        </fieldset>

        <fieldset class="step">
            <legend><?php echo te('Which house?'); ?></legend>
            <?php if ($houses) { ?>
            <div class="two">
                <label><?php echo te('House type'); ?>
                    <select name="house-type" id="house-type"><?php foreach (array_keys($houses) as $h) { ?><option><?php echo $h; ?></option><?php } ?></select></label>
                <label><?php echo te('House number'); ?>
                    <select name="house-number" id="house-number"><?php foreach ($houses['A'] as $n) { ?><option><?php echo $n; ?></option><?php } ?></select></label>
            </div>
            <?php } else { ?>
            <div class="two">
                <label><?php echo te('Block or tower (letters)'); ?>
                    <input type="text" name="house-type" id="house-type" maxlength="5" pattern="[A-Za-z]{1,5}" required autocapitalize="characters" placeholder="B"></label>
                <label><?php echo te('House number'); ?>
                    <input type="text" name="house-number" id="house-number" maxlength="6" pattern="[0-9A-Za-z]{1,6}" required autocapitalize="characters" placeholder="204"></label>
            </div>
            <?php } ?>
            <p class="house-plate" aria-hidden="true"><?php echo icon('home'); ?><span data-plate><?php echo $houses ? 'A1' : ''; ?></span></p>
        </fieldset>

        <fieldset class="step">
            <legend><?php echo te('Explain the problem'); ?></legend>
            <div class="phrases" data-phrases></div>
            <label for="concern" class="sr"><?php echo te('Explain the problem'); ?></label>
            <textarea name="concern" id="concern" rows="6" maxlength="2000" required placeholder="<?php echo te('Where is it, and since when?'); ?>"></textarea>
            <div class="under"><button type="button" class="btn btn-small" data-dictate hidden><?php echo icon('volume') . te('Speak instead'); ?></button><span class="muted" data-left></span></div>
        </fieldset>

        <fieldset class="step">
            <legend><?php echo te('Add a photo'); ?></legend>
            <label class="drop" data-drop><input type="file" name="file" accept="image/*" required>
                <?php echo icon('camera'); ?><b><?php echo te('Take or choose a photo'); ?></b><small><?php echo te('You can also drop it here. Large photos are made smaller for you.'); ?></small>
                <img alt="<?php echo te('Your photo'); ?>" hidden></label>
            <dl class="review" data-review></dl>
        </fieldset>

        <div class="wizard-nav">
            <button type="button" class="btn" data-back><?php echo te('Back'); ?></button>
            <button type="button" class="btn btn-main" data-next><?php echo te('Next') . icon('arrow'); ?></button>
            <button type="submit" class="btn btn-main"><?php echo icon('send') . te('Submit concern'); ?></button>
        </div>
    </form>
    <script type="application/json" id="houses"><?php echo ui_json($houses); ?></script>
</section>

<?php if ($rows) { ?>
<section>
    <div class="row-head"><h2><?php echo te('Latest concerns'); ?></h2><a href="past.php"><?php echo te('See all') . icon('chevron'); ?></a></div>
    <div class="grid"><?php foreach (array_slice($rows, 0, 3) as $r) { concern_card($r); } ?></div>
</section>
<?php }
page_end();
