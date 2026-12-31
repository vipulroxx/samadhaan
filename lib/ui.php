<?php
/*
 * Look and feel shared by every page: page frame, navigation, icons, language and
 * small display helpers. Include it after connection.php. It only reads data.
 */

/** Current language: 'en' or 'hi' (the language button stores it in a cookie). */
function ui_lang()
{
    return (isset($_COOKIE['lang']) && $_COOKIE['lang'] === 'hi') ? 'hi' : 'en';
}

function ui_dictionary()
{
    static $dict = null;
    if ($dict === null) {
        $dict = ui_lang() === 'hi' ? require __DIR__ . '/hi.php' : [];
    }
    return $dict;
}

/** Translate an English string; extra arguments fill its %s places. Returns plain text. */
function t($text, ...$args)
{
    $dict = ui_dictionary();
    $out = isset($dict[$text]) ? $dict[$text] : $text;
    return $args ? vsprintf($out, $args) : $out;
}

/** Translate and escape for HTML. */
function te($text, ...$args)
{
    return e(t($text, ...$args));
}

function icon($name, $class = '')
{
    static $icons = null;
    if ($icons === null) {
        $icons = require __DIR__ . '/icons.php';
    }
    return '<svg class="icon ' . $class . '" viewBox="0 0 24 24" aria-hidden="true">'
        . (isset($icons[$name]) ? $icons[$name] : '') . '</svg>';
}

function asset($path)
{
    return $path . '?v=' . (int) @filemtime(__DIR__ . '/../' . $path);
}

/** JSON that is safe inside a <script type="application/json"> block. */
function ui_json($data)
{
    return json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
}

function ui_categories()
{
    return [
        'civil'        => ['Civil', 'Walls, doors, seepage'],
        'electrical'   => ['Electrical', 'Power, lights, wiring'],
        'plumbing'     => ['Plumbing', 'Leaks, taps, drains'],
        'housekeeping' => ['Housekeeping', 'Cleaning, waste, garden'],
        'others'       => ['Others', 'Anything else'],
    ];
}

function category_key($value)
{
    $key = strtolower((string) $value);
    return array_key_exists($key, ui_categories()) ? $key : 'others';
}

function category_name($value)
{
    return t(ui_categories()[category_key($value)][0]);
}

/** 'open', 'ongoing' or 'done' */
function status_key($status)
{
    if ($status === 'COMPLETED') {
        return 'done';
    }
    return $status === 'ONGOING' ? 'ongoing' : 'open';
}

function status_label($key)
{
    $labels = ['open' => 'Not started', 'ongoing' => 'Ongoing', 'done' => 'Completed'];
    return t($labels[$key]);
}

function status_chip($status)
{
    $k = status_key($status);
    $icons = ['open' => 'clock', 'ongoing' => 'plumbing', 'done' => 'check'];
    return '<span class="chip chip-' . $k . '">' . icon($icons[$k]) . e(status_label($k)) . '</span>';
}

function ui_date($value, $withTime = false)
{
    $ts = $value ? strtotime((string) $value) : false;
    if (!$ts) {
        return '';
    }
    return date('j', $ts) . ' ' . t(date('M', $ts)) . ' ' . date($withTime ? 'Y, g:i A' : 'Y', $ts);
}

function days_since($value)
{
    $ts = $value ? strtotime((string) $value) : false;
    return $ts ? max(0, (int) floor((time() - $ts) / 86400)) : 0;
}

function rupees($amount)
{
    // Indian grouping: 12,34,567
    $s = (string) (int) $amount;
    $last = substr($s, -3);
    $rest = substr($s, 0, -3);
    if ($rest !== '' && $rest !== false) {
        $last = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest) . ',' . $last;
    }
    return '₹' . $last;
}

/** Concerns without their photos: all of them for admins, a resident's own otherwise. */
function ui_concerns()
{
    static $rows = null;
    if ($rows === null) {
        $sql = "SELECT id, userid, concernid, name, houseid, category, concern, issuedon, attendedon,
                       attendedby, agency, price, status FROM concern ";
        $res = is_admin()
            ? db_query($sql . "ORDER BY issuedon DESC")
            : db_query($sql . "WHERE userid = ? ORDER BY issuedon DESC", 'i', [(int) $_SESSION['id']]);
        $rows = mysqli_fetch_all($res, MYSQLI_ASSOC);
    }
    return $rows;
}

function status_counts(array $rows)
{
    $c = ['open' => 0, 'ongoing' => 0, 'done' => 0];
    foreach ($rows as $r) {
        $c[status_key($r['status'])]++;
    }
    return $c;
}

function first_name()
{
    $name = isset($_SESSION['name']) ? trim((string) $_SESSION['name']) : '';
    $first = preg_split('/\s+/', $name)[0];
    return $first === '' ? t('neighbour') : ucfirst(strtolower($first));
}

function greeting()
{
    $h = (int) date('G');
    return $h < 12 ? t('Good morning') : ($h < 17 ? t('Good afternoon') : t('Good evening'));
}

/** The skyline: gold windows are solved concerns, pink ones are still open. */
function skyline($counts = null)
{
    $data = $counts ? ' data-done="' . $counts['done'] . '" data-open="' . ($counts['open'] + $counts['ongoing']) . '"' : '';
    return '<div class="skyline" aria-hidden="true"' . $data . '></div>';
}

function nav_items()
{
    if (is_admin()) {
        return [
            ['admin.php', 'chart', 'Dashboard'],
            ['admin.php#board', 'list', 'All concerns'],
            ['people.php', 'users', 'People'],
            ['tools.php', 'sparkles', 'Home care'],
            ['help.php', 'phone', 'Emergency'],
        ];
    }
    return [
        ['home.php', 'home', 'Home'],
        ['past.php', 'list', 'My concerns'],
        ['tools.php', 'sparkles', 'Home care'],
        ['help.php', 'phone', 'Emergency'],
    ];
}

function page_head($title)
{
    ?><!DOCTYPE html>
<html lang="<?php echo ui_lang(); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?php echo e($title); ?> · Samadhaan</title>
    <script>(function(){var m=document.cookie.match(/(?:^|; )theme=(dark|light)/);document.documentElement.dataset.theme=m?m[1]:(matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light');document.documentElement.classList.add('js')})()</script>
    <link rel="preload" href="assets/fonts/mukta-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?php echo asset('style.css'); ?>">
    <link rel="icon" type="image/png" sizes="32x32" href="icon/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="192x192" href="icon/android-icon-192x192.png">
    <link rel="apple-touch-icon" sizes="180x180" href="icon/apple-icon-180x180.png">
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#ffe3ee">
    <script src="<?php echo asset('app.js'); ?>" defer></script>
</head>
    <?php
}

function pref_buttons()
{
    ?>
    <button type="button" class="icon-btn lang-btn" data-lang="<?php echo ui_lang() === 'hi' ? 'en' : 'hi'; ?>"
            lang="<?php echo ui_lang() === 'hi' ? 'en' : 'hi'; ?>"><?php echo ui_lang() === 'hi' ? 'English' : 'हिन्दी'; ?></button>
    <button type="button" class="icon-btn" data-theme-toggle aria-label="<?php echo te('Light or dark mode'); ?>"><?php echo icon('moon', 'when-light') . icon('sun', 'when-dark'); ?></button>
    <?php
}

/** Opens a signed-in page: sidebar on wide screens, bottom bar on phones. */
function page_start($title, $active)
{
    page_head($title);
    $items = nav_items();
    ?>
<body>
<a class="skip" href="#main"><?php echo te('Skip to content'); ?></a>
<div class="aurora" aria-hidden="true"><i></i><i></i><i></i></div>
<div class="shell">
    <aside class="side">
        <a class="brand" href="<?php echo $items[0][0]; ?>"><span class="brand-mark"><?php echo icon('building'); ?></span><span>Samadhaan</span></a>
        <nav aria-label="<?php echo te('Main menu'); ?>">
            <?php foreach ($items as $i) { ?>
            <a href="<?php echo $i[0]; ?>" <?php echo $i[0] === $active ? 'aria-current="page"' : ''; ?>><?php echo icon($i[1]) . te($i[2]); ?></a>
            <?php } ?>
        </nav>
        <?php if (!is_admin()) { ?>
        <a class="btn btn-main side-cta" href="home.php#raise"><?php echo icon('plus') . te('Raise a concern'); ?></a>
        <?php } ?>
        <a class="side-out" href="logout.php"><?php echo icon('logout') . te('Log out'); ?></a>
    </aside>
    <div class="page">
        <header class="top">
            <a class="brand brand-small" href="<?php echo $items[0][0]; ?>"><span class="brand-mark"><?php echo icon('building'); ?></span><span>Samadhaan</span></a>
            <button type="button" class="search-open" data-palette><?php echo icon('search'); ?><span><?php echo te('Search anything'); ?></span><kbd>Ctrl K</kbd></button>
            <div class="top-actions">
                <?php pref_buttons(); ?>
                <button type="button" class="icon-btn bell" data-bell aria-label="<?php echo te('Updates'); ?>"><?php echo icon('bell'); ?><b hidden></b></button>
                <a class="icon-btn only-small" href="logout.php" aria-label="<?php echo te('Log out'); ?>"><?php echo icon('logout'); ?></a>
            </div>
        </header>
        <main id="main">
    <?php
}

function page_end()
{
    $items = nav_items();
    $brief = array_map(function ($r) {
        $text = html_entity_decode((string) $r['concern'], ENT_QUOTES, 'UTF-8');
        return [
            'id' => (int) $r['id'], 'no' => $r['concernid'], 'house' => $r['houseid'], 'cat' => category_name($r['category']),
            'status' => status_key($r['status']), 'on' => ui_date($r['issuedon']), 'age' => days_since($r['issuedon']),
            'by' => $r['attendedby'], 'price' => $r['price'] === null ? null : (int) $r['price'],
            'text' => implode(' ', array_slice(preg_split('/\s+/', $text), 0, 12)),
        ];
    }, array_slice(ui_concerns(), 0, 300));
    $counts = status_counts(ui_concerns());
    ?>
        </main>
    </div>
</div>
<nav class="bottom" aria-label="<?php echo te('Main menu'); ?>">
    <?php // Admins reach the board through the middle button.
    foreach (array_values(array_filter($items, function ($i) { return $i[0] !== 'admin.php#board'; })) as $n => $i) {
        if ($n === 2) { ?>
    <a class="bottom-main" href="<?php echo is_admin() ? 'admin.php#board' : 'home.php#raise'; ?>"><span><?php echo icon(is_admin() ? 'search' : 'plus'); ?></span><?php echo te(is_admin() ? 'Find' : 'Raise'); ?></a>
        <?php } ?>
    <a href="<?php echo $i[0]; ?>"><?php echo icon($i[1]) . te($i[2]); ?></a>
    <?php } ?>
</nav>
<button type="button" class="helper-open" data-helper aria-label="<?php echo te('Open the helper'); ?>"><?php echo icon('chat'); ?></button>
<script type="application/json" id="app-data"><?php echo ui_json([
        'user' => (int) $_SESSION['id'], 'admin' => is_admin(), 'concerns' => $brief, 'counts' => $counts,
        'page' => is_admin() ? 'concern.php' : 'concernuser.php', 'csrf' => csrf_token(), 'dict' => (object) ui_dictionary(), 'lang' => ui_lang(),
        'nav' => array_map(function ($i) { return [$i[0], t($i[2])]; }, $items),
    ]); ?></script>
</body>
</html>
    <?php
}

/** The page around the login and signup forms. */
function auth_page($title, $form)
{
    page_head($title);
    ?>
<body class="auth">
<div class="aurora" aria-hidden="true"><i></i><i></i><i></i></div>
<div class="auth-prefs"><?php pref_buttons(); ?></div>
<main class="auth-grid">
    <section class="auth-hero">
        <p class="brand"><span class="brand-mark"><?php echo icon('building'); ?></span><span>Samadhaan</span></p>
        <h1><?php echo te('Every problem at home has a samadhaan.'); ?></h1>
        <p class="lead"><?php echo te('A leaking tap, a dark stairwell, a broken lift button: report it with a photo and watch it get fixed.'); ?></p>
        <?php echo skyline(); ?>
    </section>
    <section class="auth-card card"><?php $form(); ?></section>
</main>
<script type="application/json" id="app-data"><?php echo ui_json(['dict' => (object) ui_dictionary(), 'lang' => ui_lang()]); ?></script>
</body>
</html>
    <?php
}

function notice_box($text, $kind)
{
    if ($text) {
        echo '<p class="' . $kind . '" role="' . ($kind === 'error' ? 'alert' : 'status') . '">'
            . icon($kind === 'error' ? 'flag' : 'check') . '<span>' . te($text) . '</span></p>';
    }
}

/** Search text and filter values that app.js reads from each concern. */
function concern_attrs(array $r)
{
    $search = implode(' ', [$r['name'], $r['concernid'], $r['houseid'], category_name($r['category']), $r['category'],
        $r['agency'], $r['attendedby'], $r['concern'], $r['status']]);
    $a = [
        'id' => (int) $r['id'], 'status' => status_key($r['status']), 'cat' => category_key($r['category']),
        'time' => (int) strtotime((string) $r['issuedon']), 'price' => (int) $r['price'], 'search' => $search,
        'csv' => ui_json([$r['concernid'], $r['name'], $r['houseid'], $r['category'], $r['concern'], $r['issuedon'],
            $r['attendedon'], $r['attendedby'], $r['agency'], $r['price'], $r['status']]),
        'raised' => ui_date($r['issuedon']), 'attended' => ui_date($r['attendedon']),
        'cost' => $r['price'] ? rupees($r['price']) : '', 'wait' => status_key($r['status']) === 'done' ? 0 : days_since($r['issuedon']),
    ];
    $out = 'data-concern';
    foreach ($a as $k => $v) {
        // Not e(): it leaves existing entities alone, which would change the JSON.
        $out .= ' data-' . $k . '="' . htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
    }
    return $out;
}

/** Round badge with a person's initials; app.js draws the same one in the concerns table. */
function avatar($name)
{
    $words = preg_split('/\s+/', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY);
    $letters = '';
    foreach (array_slice($words, 0, 2) as $w) {
        $letters .= preg_match('/^./u', $w, $m) ? $m[0] : '';
    }
    return '<span class="avatar tone-' . (strlen((string) $name) % 4) . '" aria-hidden="true">' . e(strtoupper($letters)) . '</span>';
}

function concern_card(array $r, $admin = false)
{
    $k = status_key($r['status']);
    $age = days_since($r['issuedon']);
    $href = ($admin ? 'concern.php' : 'concernuser.php') . '?concern-id=' . (int) $r['id'];
    ?>
    <article class="card concern glow s-<?php echo $k; ?>" <?php echo concern_attrs($r); ?><?php echo $admin ? ' draggable="true"' : ''; ?>>
        <div class="concern-top">
            <span class="cat-ico"><?php echo icon(category_key($r['category'])); ?></span>
            <div><h3><a href="<?php echo $href; ?>"><?php echo e(category_name($r['category'])); ?> · <?php echo e($r['houseid']); ?></a></h3>
            <p class="muted"><?php echo $admin ? e(ucwords(strtolower((string) $r['name']))) . ' · ' : ''; ?><?php echo e(ui_date($r['issuedon'])); ?></p></div>
            <?php if (!$admin) { echo status_chip($r['status']); } ?>
        </div>
        <p class="clamp"><?php echo e($r['concern']); ?></p>
        <?php if (!$admin) { ?>
        <div class="track" aria-hidden="true"><i class="on"></i><i class="<?php echo $k !== 'open' ? 'on' : ''; ?>"></i><i class="<?php echo $k === 'done' ? 'on' : ''; ?>"></i></div>
        <?php } ?>
        <div class="concern-foot">
            <span class="muted">#<?php echo e($r['concernid']); ?></span>
            <?php if ($k !== 'done' && $age > 7) { ?><span class="late"><?php echo icon('clock') . te('%s days waiting', $age); ?></span><?php } ?>
            <?php if ($r['price']) { ?><span class="price"><?php echo rupees($r['price']); ?></span><?php } ?>
        </div>
        <?php if ($admin) { ?>
        <label class="move"><span><?php echo te('Move to'); ?></span><select data-move>
            <?php foreach (['open', 'ongoing', 'done'] as $s) { ?><option value="<?php echo $s; ?>" <?php echo $s === $k ? 'selected' : ''; ?>><?php echo e(status_label($s)); ?></option><?php } ?>
        </select></label>
        <?php } ?>
    </article>
    <?php
}

/** Search box, filters and sorting; app.js applies them to every [data-concern] on the page. */
function concern_filters(array $extra = [])
{
    ?>
    <div class="filters card" data-filters>
        <label class="field-search"><?php echo icon('search'); ?><span class="sr"><?php echo te('Search concerns'); ?></span>
            <input type="search" id="search-input" placeholder="<?php echo te('Search by house, number, words'); ?>"></label>
        <label><span class="sr"><?php echo te('Status'); ?></span><select data-f="status"><option value=""><?php echo te('Every status'); ?></option>
            <?php foreach (['open', 'ongoing', 'done'] as $s) { ?><option value="<?php echo $s; ?>"><?php echo e(status_label($s)); ?></option><?php } ?></select></label>
        <label><span class="sr"><?php echo te('Category'); ?></span><select data-f="cat"><option value=""><?php echo te('Every category'); ?></option>
            <?php foreach (ui_categories() as $k => $c) { ?><option value="<?php echo $k; ?>"><?php echo te($c[0]); ?></option><?php } ?></select></label>
        <label><span class="sr"><?php echo te('Sort'); ?></span><select data-sort><option value="new"><?php echo te('Newest first'); ?></option>
            <option value="old"><?php echo te('Oldest first'); ?></option><option value="price"><?php echo te('Highest cost'); ?></option></select></label>
        <?php foreach ($extra as $html) { echo $html; } ?>
        <button type="button" class="btn" data-csv><?php echo icon('download') . te('Download CSV'); ?></button>
        <p class="muted filter-count" aria-live="polite" data-count></p>
    </div>
    <?php
}

/** Photos: a drag-to-compare slider when both exist. */
function concern_photos(array $row)
{
    $before = safe_image_src($row['image']);
    $after = safe_image_src($row['completed']);
    if ($before === '' && $after === '') {
        return;
    }
    echo '<section class="card"><h2>' . te($before !== '' && $after !== '' ? 'Before and after' : 'Photo') . '</h2>';
    if ($before !== '' && $after !== '') { ?>
        <div class="compare" style="--cut:50%">
            <img src="<?php echo $after; ?>" alt="<?php echo te('After'); ?>">
            <img class="compare-top" src="<?php echo $before; ?>" alt="<?php echo te('Before'); ?>">
            <b class="tag-l"><?php echo te('Before'); ?></b><b class="tag-r"><?php echo te('After'); ?></b>
            <input type="range" min="0" max="100" value="50" aria-label="<?php echo te('Slide to compare'); ?>">
        </div>
    <?php } else { ?>
        <button type="button" class="photo" data-zoom><img src="<?php echo $before !== '' ? $before : $after; ?>" alt="<?php echo te($before !== '' ? 'Before' : 'After'); ?>"></button>
    <?php }
    echo '</section>';
}

function concern_timeline(array $row)
{
    $k = status_key($row['status']);
    $who = trim((string) $row['attendedby']);
    $steps = [
        [true, 'Concern raised', ui_date($row['issuedon'], true)],
        [$k !== 'open' || $row['attendedon'], 'Attended', trim(ui_date($row['attendedon'], true) . ($who !== '' ? ' · ' . $who : ''))],
        [$k === 'done', 'Completed', $k === 'done' ? t('All done') : t('Waiting')],
    ];
    echo '<ol class="timeline">';
    foreach ($steps as $s) {
        echo '<li class="' . ($s[0] ? 'on' : '') . '"><b>' . te($s[1]) . '</b><span class="muted">' . e($s[2] !== '' ? $s[2] : t('Waiting')) . '</span></li>';
    }
    echo '</ol>';
}

function empty_state($title, $text)
{
    echo '<div class="empty">' . skyline() . '<h3>' . te($title) . '</h3><p class="muted">' . te($text) . '</p></div>';
}
