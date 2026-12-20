<?php
include "connection.php";
require_admin();
csrf_verify();

$id = isset($_POST['concern-id']) ? (int) $_POST['concern-id'] : 0;
if ($id <= 0) {
    die("Invalid request.");
}

function nullable_text($key)
{
    $v = isset($_POST[$key]) ? trim((string) $_POST[$key]) : '';
    return ($v === '' || strtoupper($v) === 'UNKNOWN') ? null : mb_substr_safe($v, 255);
}

function mb_substr_safe($v, $len)
{
    return function_exists('mb_substr') ? mb_substr($v, 0, $len, 'UTF-8') : substr($v, 0, $len);
}

$attendedon = isset($_POST['attendedon']) ? trim((string) $_POST['attendedon']) : '';
if ($attendedon === '' || strtoupper($attendedon) === 'UNKNOWN') {
    $attendedon = null;
} else {
    $ts = strtotime($attendedon);
    if ($ts === false) {
        flash('error', 'Attended On must be a valid date (YYYY-MM-DD HH:MM:SS)');
        redirect('concern.php?concern-id=' . $id);
    }
    $attendedon = date('Y-m-d H:i:s', $ts);
}

$attendedby = nullable_text('attendedby');
$agency = nullable_text('agency');

$price = isset($_POST['price']) ? trim((string) $_POST['price']) : '';
if ($price === '') {
    $price = null;
} elseif (!ctype_digit($price)) {
    flash('error', 'Price must be a whole number');
    redirect('concern.php?concern-id=' . $id);
} else {
    $price = (int) $price;
}

$status = isset($_POST['status']) ? (string) $_POST['status'] : '';
if (!in_array($status, ['COMPLETED', 'ONGOING', 'NOT STARTED'], true)) {
    flash('error', 'Invalid status');
    redirect('concern.php?concern-id=' . $id);
}

db_query(
    "UPDATE concern SET attendedon = ?, attendedby = ?, agency = ?, price = ?, status = ? WHERE id = ?",
    'sssisi',
    [$attendedon, $attendedby, $agency, $price, $status, $id]
);

flash('success', 'Concern updated successfully');
redirect('admin.php');
