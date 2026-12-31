<?php
/* Dashboard graphs, drawn with plain HTML so they need no library. Include it after lib/ui.php. */

/** One bar per label. */
function bars(array $data, $format = null)
{
    $max = $data ? max(1, max($data)) : 1;
    echo '<ul class="bars">';
    foreach ($data as $label => $n) {
        $shown = $format ? $format($n) : $n;
        echo '<li data-tip="' . e($label . ': ' . $shown) . '"><span>' . e($label) . '</span><i><u style="width:' . round($n / $max * 100, 1) . '%"></u></i><b>' . e($shown) . '</b></li>';
    }
    echo '</ul>';
}

/** One bar per label, split into not started, ongoing and completed. $data: label => status_counts(). */
function status_bars(array $data)
{
    $max = 1;
    foreach ($data as $c) {
        $max = max($max, array_sum($c));
    }
    echo '<p class="legend">';
    foreach (['open', 'ongoing', 'done'] as $k) {
        echo '<span><i class="c-' . $k . '"></i>' . e(status_label($k)) . '</span>';
    }
    echo '</p><ul class="bars bars-split">';
    foreach ($data as $label => $c) {
        $parts = '';
        $tips = [];
        foreach ($c as $k => $n) {
            $tips[] = status_label($k) . ' ' . $n;
            if ($n) {
                $parts .= '<u class="c-' . $k . '" style="width:' . round($n / $max * 100, 2) . '%" data-tip="' . e($label . ' · ' . status_label($k) . ' ' . $n) . '"></u>';
            }
        }
        echo '<li aria-label="' . e($label . ': ' . implode(', ', $tips)) . '"><span>' . e($label) . '</span><i>' . $parts . '</i><b>' . array_sum($c) . '</b></li>';
    }
    echo '</ul>';
}

/** Concerns raised on each of the last 30 days. $days: Y-m-d => number, oldest first. */
function day_columns(array $days)
{
    $max = max(1, max($days));
    echo '<div class="days-top"><span>' . $max . '</span></div><div class="days">';
    foreach ($days as $day => $n) {
        echo '<div data-tip="' . e(ui_date($day) . ' · ' . t('Raised') . ' ' . $n) . '"><i style="height:' . round($n / $max * 100, 1) . '%"></i></div>';
    }
    $keys = array_keys($days);
    echo '</div><div class="days-axis"><span>' . e(ui_date($keys[0])) . '</span><span>' . e(ui_date($keys[(int) (count($keys) / 2)])) . '</span><span>' . te('Today') . '</span></div>';
    echo '<details><summary>' . te('Show as a table') . '</summary><table class="mini"><tr><th>' . te('Day') . '</th><th>' . te('Raised') . '</th></tr>';
    foreach (array_reverse(array_filter($days), true) as $day => $n) {
        echo '<tr><td>' . e(ui_date($day)) . '</td><td>' . $n . '</td></tr>';
    }
    echo '</table></details>';
}
