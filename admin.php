<?php
include "connection.php";
require_admin();
include "lib/ui.php";
include "lib/people.php";
include "lib/charts.php";
$success = get_flash('success');
$error = get_flash('error');
$rows = ui_concerns();
$societies = societies();
$of = user_societies();
$pick = isset($_GET['society']) && $_GET['society'] !== '' ? (int) $_GET['society'] : null;
$bySociety = [];
foreach ($rows as $r) {
    $sid = isset($of[(int) $r['userid']]) ? $of[(int) $r['userid']] : 0;
    $label = isset($societies[$sid]) ? $societies[$sid]['name'] : t('No society yet');
    $bySociety[$label] = (isset($bySociety[$label]) ? $bySociety[$label] : 0) + 1;
}
arsort($bySociety);
if ($pick !== null) {
    $rows = array_values(array_filter($rows, function ($r) use ($of, $pick) {
        return (isset($of[(int) $r['userid']]) ? $of[(int) $r['userid']] : 0) === $pick;
    }));
}
$counts = status_counts($rows);
$total = count($rows);

// ---- Figures for the dashboard ----
$months = [];
for ($i = 5; $i >= 0; $i--) {
    $ts = strtotime(date('Y-m-01') . " -$i month");
    $months[date('Y-m', $ts)] = ['label' => t(date('M', $ts)), 'in' => 0, 'out' => 0];
}
$byBlock = [];
$byAgency = [];
$agencyName = [];
$spent = 0;
$waitDays = [];
$late = 0;
$days = [];
for ($i = 29; $i >= 0; $i--) {
    $days[date('Y-m-d', strtotime("-$i day"))] = 0;
}
$none = ['open' => 0, 'ongoing' => 0, 'done' => 0];
$catStatus = [];
foreach (array_keys(ui_categories()) as $c) {
    $catStatus[category_name($c)] = $none;
}
$waiting = array_fill_keys([t('0 to 2 days'), t('3 to 7 days'), t('8 to 30 days'), t('More than 30 days')], 0);
$homes = [];
$catWait = [];
foreach ($rows as $r) {
    $k = status_key($r['status']);
    $cat = category_name($r['category']);
    $catStatus[$cat][$k]++;
    $day = substr((string) $r['issuedon'], 0, 10);
    if (isset($days[$day])) {
        $days[$day]++;
    }
    if ($k !== 'done') {
        $age = days_since($r['issuedon']);
        $waiting[t($age <= 2 ? '0 to 2 days' : ($age <= 7 ? '3 to 7 days' : ($age <= 30 ? '8 to 30 days' : 'More than 30 days')))]++;
    }
    $home = strtoupper((string) $r['houseid']);
    $homes[$home] = isset($homes[$home]) ? $homes[$home] : $none;
    $homes[$home][$k]++;
    $m = substr((string) $r['issuedon'], 0, 7);
    if (isset($months[$m])) {
        $months[$m]['in']++;
    }
    $m = substr((string) $r['attendedon'], 0, 7);
    if ($k === 'done' && isset($months[$m])) {
        $months[$m]['out']++;
    }
    if (preg_match('/^([A-Z]+)\d/', strtoupper((string) $r['houseid']), $hit)) {
        $byBlock[$hit[1]] = (isset($byBlock[$hit[1]]) ? $byBlock[$hit[1]] : 0) + 1;
    }
    $spent += (int) $r['price'];
    $agency = strtoupper(trim((string) $r['agency']));
    if ($agency !== '' && $r['price']) {
        // One agency can be typed in different cases: count it once, show the first spelling.
        $agencyName[$agency] = isset($agencyName[$agency]) ? $agencyName[$agency] : trim((string) $r['agency']);
        $agency = $agencyName[$agency];
        $byAgency[$agency] = (isset($byAgency[$agency]) ? $byAgency[$agency] : 0) + (int) $r['price'];
    }
    if ($r['attendedon']) {
        $waitDays[] = $catWait[$cat][] = max(0, strtotime($r['attendedon']) - strtotime($r['issuedon'])) / 86400;
    }
    if ($k !== 'done' && days_since($r['issuedon']) > 7) {
        $late++;
    }
}
arsort($byBlock);
arsort($byAgency);
uasort($homes, function ($a, $b) { return array_sum($b) - array_sum($a); });
$catWait = array_map(function ($d) { return round(array_sum($d) / count($d), 1); }, $catWait);
arsort($catWait);
$avg = $waitDays ? round(array_sum($waitDays) / count($waitDays), 1) : null;

uasort($catStatus, function ($a, $b) { return array_sum($b) - array_sum($a); });
$peak = 1;
foreach ($months as $m) {
    $peak = max($peak, $m['in'], $m['out']);
}
page_start(t('Dashboard'), 'admin.php');
notice_box($success, 'success');
notice_box($error, 'error');
?>
<section class="hero">
    <div class="hero-text">
        <h1><?php echo e(greeting()); ?>, <span class="shine"><?php echo e(first_name()); ?></span></h1>
        <p class="lead"><?php echo $late ? te('%s concerns have waited more than a week.', $late) : te('No concern has waited more than a week.'); ?></p>
        <a class="btn btn-ink" href="#board"><?php echo te('Open the board') . icon('arrow'); ?></a>
    </div>
    <?php echo skyline($counts); ?>
    <?php if ($rows) { ?><p class="hero-key"><span><i class="k-gold"></i><?php echo te('Solved'); ?></span><span><i class="k-pink"></i><?php echo te('Still open'); ?></span></p><?php } ?>
</section>

<form class="card move-people" method="GET" action="admin.php">
    <label><?php echo te('Society'); ?><select name="society"><option value=""><?php echo te('Every society'); ?></option>
        <?php foreach ($societies as $s) { ?><option value="<?php echo (int) $s['id']; ?>" <?php echo $pick === (int) $s['id'] ? 'selected' : ''; ?>><?php echo e($s['name']); ?></option><?php } ?>
        <?php if ($pick === 0) { ?><option value="0" selected><?php echo te('No society yet'); ?></option><?php } ?></select></label>
    <button class="btn btn-main"><?php echo te('Show'); ?></button>
    <a class="btn" href="people.php"><?php echo icon('users') . te('People and societies'); ?></a>
</form>

<div class="stats stats-5">
    <?php foreach ($counts as $k => $n) { ?>
    <button type="button" class="card stat glow s-<?php echo $k; ?>" data-pick="<?php echo $k; ?>" aria-pressed="false"><b data-num="<?php echo $n; ?>"><?php echo $n; ?></b><span><?php echo e(status_label($k)); ?></span></button>
    <?php } ?>
    <div class="card stat"><b><?php echo $avg === null ? '–' : e($avg); ?></b><span><?php echo te('Average days to attend'); ?></span></div>
    <div class="card stat"><b><?php echo rupees($spent); ?></b><span><?php echo te('Total cost'); ?></span></div>
</div>

<?php if ($rows) { ?>
<div class="charts">
    <section class="card chart-full"><h2><?php echo te('Raised each day, last 30 days'); ?></h2><?php day_columns($days); ?></section>
    <section class="card chart-wide">
        <h2><?php echo te('Last six months'); ?></h2>
        <p class="legend"><span><i class="c-in"></i><?php echo te('Raised'); ?></span><span><i class="c-out"></i><?php echo te('Completed'); ?></span></p>
        <div class="columns">
            <?php foreach ($months as $m) { ?>
            <div data-tip="<?php echo e($m['label'] . ' · ' . t('Raised') . ' ' . $m['in'] . ' · ' . t('Completed') . ' ' . $m['out']); ?>">
                <div class="pair"><i class="c-in" style="height:<?php echo round($m['in'] / $peak * 100, 1); ?>%"></i><i class="c-out" style="height:<?php echo round($m['out'] / $peak * 100, 1); ?>%"></i></div>
                <span><?php echo e($m['label']); ?></span></div>
            <?php } ?>
        </div>
        <details><summary><?php echo te('Show as a table'); ?></summary><table class="mini"><tr><th><?php echo te('Month'); ?></th><th><?php echo te('Raised'); ?></th><th><?php echo te('Completed'); ?></th></tr>
            <?php foreach ($months as $m) { ?><tr><td><?php echo e($m['label']); ?></td><td><?php echo $m['in']; ?></td><td><?php echo $m['out']; ?></td></tr><?php } ?></table></details>
    </section>
    <section class="card chart-wide"><h2><?php echo te('By category'); ?></h2><?php status_bars($catStatus); ?></section>
    <?php if ($pick === null && count($bySociety) > 1) { ?><section class="card"><h2><?php echo te('By society'); ?></h2><?php bars($bySociety); ?></section><?php } ?>
    <section class="card"><h2><?php echo te('By house type'); ?></h2><?php bars(array_slice($byBlock, 0, 6, true)); ?></section>
    <section class="card"><h2><?php echo te('How long open concerns have waited'); ?></h2><?php bars($waiting); ?></section>
    <?php if ($byAgency) { ?><section class="card"><h2><?php echo te('Cost by agency'); ?></h2><?php bars(array_slice($byAgency, 0, 6, true), 'rupees'); ?></section><?php } ?>
    <section class="card chart-wide"><h2><?php echo te('Homes with the most concerns'); ?></h2><?php status_bars(array_slice($homes, 0, 6, true)); ?></section>
    <?php if ($catWait) { ?><section class="card chart-wide"><h2><?php echo te('Average days to attend, by category'); ?></h2><?php bars($catWait); ?></section><?php } ?>
</div>
<?php } ?>

<section id="board">
    <div class="row-head"><h2><?php echo te('All concerns'); ?></h2></div>
    <?php if (!$total) {
        empty_state('No concerns yet', 'They appear here as soon as a resident raises one.');
    } else {
        concern_filters(['<div class="toggle" role="group" aria-label="' . te('View') . '"><button type="button" data-view="board" aria-pressed="true">' . te('Board') . '</button><button type="button" data-view="table" aria-pressed="false">' . te('Table') . '</button></div>']);
        ?>
    <div class="board" data-board>
        <?php foreach (['open', 'ongoing', 'done'] as $col) { ?>
        <section class="col s-<?php echo $col; ?>" data-col="<?php echo $col; ?>">
            <h3><?php echo e(status_label($col)); ?> <b data-col-count><?php echo $counts[$col]; ?></b></h3>
            <div data-list><?php foreach ($rows as $r) { if (status_key($r['status']) === $col) { concern_card($r, true); } } ?></div>
        </section>
        <?php } ?>
    </div>
    <div class="table-wrap card" data-table hidden></div>
    <p class="none muted" data-none hidden><?php echo te('Nothing matches. Try fewer words or clear the filters.'); ?></p>
    <?php } ?>
</section>
<?php page_end();
