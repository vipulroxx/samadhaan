<?php
include "connection.php";
require_admin();
include "lib/ui.php";
include "lib/people.php";
$success = get_flash('success');
$error = get_flash('error');
$societies = societies();
$people = people();
$pick = isset($_GET['society']) && $_GET['society'] !== '' ? (int) $_GET['society'] : null;
$q = isset($_GET['q']) ? trim((string) $_GET['q']) : '';

$sum = array_fill_keys(array_keys($societies), ['people' => 0, 'accounts' => 0, 'concerns' => 0]);
$shown = [];
foreach ($people as $p) {
    $sid = isset($societies[$p['society']]) ? $p['society'] : 0;
    if (!isset($sum[$sid])) {
        $sum[$sid] = ['people' => 0, 'accounts' => 0, 'concerns' => 0];
    }
    $sum[$sid]['people']++;
    $sum[$sid]['accounts'] += $p['users'] ? 1 : 0;
    $sum[$sid]['concerns'] += $p['concerns'];
    if (($pick === null || $pick === $sid) && ($q === '' || stripos($p['name'] . ' ' . $p['employee_id'], $q) !== false)) {
        $shown[] = $p + ['sid' => $sid];
    }
}
$society_name = function ($id) use ($societies) {
    return isset($societies[$id]) ? $societies[$id]['name'] : t('No society yet');
};
$society_options = function ($selected = null) use ($societies) {
    foreach ($societies as $s) {
        echo '<option value="' . (int) $s['id'] . '"' . ((int) $s['id'] === $selected ? ' selected' : '') . '>' . e($s['name']) . '</option>';
    }
};
$limit = 500;
page_start(t('People'), 'people.php');
?>
<div class="page-title"><h1><?php echo te('People and societies'); ?></h1><p class="muted"><?php echo te('Only people on this list can create an account.'); ?></p></div>
<?php notice_box($success, 'success'); notice_box($error, 'error'); ?>

<div class="grid">
    <?php foreach ($sum as $id => $n) { ?>
    <section class="card">
        <h2><?php echo e($society_name($id)); ?></h2>
        <dl class="facts facts-3">
            <div><dt><?php echo te('People'); ?></dt><dd><?php echo $n['people']; ?></dd></div>
            <div><dt><?php echo te('Accounts'); ?></dt><dd><?php echo $n['accounts']; ?></dd></div>
            <div><dt><?php echo te('Concerns'); ?></dt><dd><?php echo $n['concerns']; ?></dd></div>
        </dl>
        <div class="actions">
            <a class="btn btn-small" href="people.php?society=<?php echo $id; ?>#list"><?php echo te('See people'); ?></a>
            <a class="btn btn-small" href="admin.php?society=<?php echo $id; ?>"><?php echo te('Dashboard'); ?></a>
        </div>
        <?php if ($id) { ?>
        <details><summary><?php echo te('Rename'); ?></summary>
            <form action="people_save.php" method="POST">
                <?php echo csrf_field(); ?><input type="hidden" name="do" value="rename"><input type="hidden" name="society" value="<?php echo $id; ?>">
                <label><?php echo te('Society or colony name'); ?><input type="text" name="name" maxlength="120" required value="<?php echo e($society_name($id)); ?>"></label>
                <button class="btn btn-small"><?php echo te('Save'); ?></button>
            </form></details>
        <?php } ?>
    </section>
    <?php } ?>
    <form class="card" action="people_save.php" method="POST">
        <h2><?php echo te('Add a society'); ?></h2>
        <?php echo csrf_field(); ?><input type="hidden" name="do" value="society">
        <label><?php echo te('Society or colony name'); ?><input type="text" name="name" maxlength="120" required></label>
        <button class="btn btn-main btn-wide"><?php echo icon('plus') . te('Add'); ?></button>
    </form>
</div>

<?php if ($societies) { ?>
<form class="card" action="people_save.php" method="POST">
    <h2><?php echo te('Add people'); ?></h2>
    <?php echo csrf_field(); ?><input type="hidden" name="do" value="people">
    <label><?php echo te('Society'); ?><select name="society"><?php $society_options($pick); ?></select></label>
    <label><?php echo te('One person per line: Employee ID, full name'); ?>
        <textarea name="lines" rows="4" required placeholder="EMP00123, Ravi Kumar"></textarea></label>
    <p class="muted"><?php echo te('You can paste two columns from Excel. IDs already on the list are left as they are.'); ?></p>
    <button class="btn btn-main"><?php echo icon('users') . te('Add people'); ?></button>
</form>
<?php } ?>

<section id="list">
    <div class="row-head"><h2><?php echo $pick === null ? te('Everyone') : e($society_name($pick)); ?> (<?php echo count($shown); ?>)</h2></div>
    <form class="filters card" method="GET" action="people.php#list">
        <label class="field-search"><?php echo icon('search'); ?><span class="sr"><?php echo te('Search people'); ?></span>
            <input type="search" name="q" value="<?php echo e($q); ?>" placeholder="<?php echo te('Name or Employee ID'); ?>"></label>
        <label><span class="sr"><?php echo te('Society'); ?></span><select name="society"><option value=""><?php echo te('Every society'); ?></option><?php $society_options($pick); ?>
            <?php if (isset($sum[0])) { ?><option value="0" <?php echo $pick === 0 ? 'selected' : ''; ?>><?php echo te('No society yet'); ?></option><?php } ?></select></label>
        <button class="btn"><?php echo te('Show'); ?></button>
    </form>
    <?php if ($shown) { ?>
    <form action="people_save.php" method="POST" data-movers>
        <?php echo csrf_field(); ?><input type="hidden" name="do" value="move">
        <div class="table-wrap card">
            <label class="tick-all" hidden><input class="tick" type="checkbox" data-all><?php echo te('Tick everyone shown'); ?></label>
            <table class="list list-people">
            <thead><tr><th scope="col"><span class="sr"><?php echo te('Select'); ?></span></th><th scope="col"><?php echo te('Full name'); ?></th><th scope="col"><?php echo te('Society'); ?></th><th scope="col"><?php echo te('Account'); ?></th><th scope="col" class="num"><?php echo te('Concerns'); ?></th></tr></thead>
            <tbody>
            <?php foreach (array_slice($shown, 0, $limit) as $p) { ?>
            <tr><td class="cell-tick"><input class="tick" type="checkbox" name="ids[]" value="<?php echo e($p['employee_id']); ?>" aria-label="<?php echo e($p['name']); ?>"></td>
                <td class="cell-main"><div class="who"><?php echo avatar($p['name']); ?><div><b><?php echo e(ucwords(strtolower((string) $p['name']))); ?></b><small><?php echo e($p['employee_id']); ?></small></div></div></td>
                <td data-label="<?php echo te('Society'); ?>"><span class="place<?php echo $p['sid'] ? '' : ' place-none'; ?>"><?php echo icon('building') . e($society_name($p['sid'])); ?></span></td>
                <td data-label="<?php echo te('Account'); ?>"><span class="chip chip-<?php echo $p['users'] ? 'done' : 'open'; ?>"><?php echo icon($p['users'] ? 'check' : 'clock') . te($p['users'] ? 'Yes' : 'Not yet'); ?></span></td>
                <td class="num" data-label="<?php echo te('Concerns'); ?>"><?php echo $p['concerns'] ? '<b class="count">' . $p['concerns'] . '</b>' : '<span class="muted">0</span>'; ?></td></tr>
            <?php } ?>
            </tbody></table>
        </div>
        <?php if (count($shown) > $limit) { ?><p class="muted"><?php echo te('Showing the first %s. Search to find others.', $limit); ?></p><?php } ?>
        <?php if ($societies) { ?>
        <div class="card move-people move-bar"><b data-ticked></b><label><?php echo te('Move ticked people to'); ?><select name="society"><?php $society_options(); ?></select></label>
            <button class="btn btn-main"><?php echo te('Move'); ?></button></div>
        <?php } ?>
    </form>
    <?php } else { ?><p class="muted"><?php echo te('Nobody matches.'); ?></p><?php } ?>
</section>
<?php page_end();
