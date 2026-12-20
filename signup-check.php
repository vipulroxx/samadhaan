<?php
include "connection.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST'
    || !isset($_POST['employeeid'], $_POST['password'], $_POST['name'], $_POST['re_password'])) {
    redirect('signup.php');
}
csrf_verify();

// Same name normalisation as before: upper-case, strip honorific prefixes.
function normalize_name($data)
{
    $data = strtoupper(trim(stripslashes($data)));
    $prefix = array("MR.", "MS.", "MRS.", "DR.", "MR", "MS", "MRS", "DR");
    foreach ($prefix as $p) {
        if (substr($data, 0, strlen($p)) == $p) {
            $data = substr($data, strlen($p));
        }
    }
    return trim($data);
}

$name = normalize_name((string) $_POST['name']);
$employeeid = trim((string) $_POST['employeeid']);
$email = trim(isset($_POST['email']) ? (string) $_POST['email'] : '');
$pass = (string) $_POST['password'];
$re_pass = (string) $_POST['re_password'];

function fail($msg)
{
    global $name, $employeeid, $email;
    flash('error', $msg);
    flash('old', ['name' => $name, 'employeeid' => $employeeid, 'email' => $email]);
    redirect('signup.php');
}

if ($name === '') {
    fail('Name is required');
} elseif ($employeeid === '') {
    fail('Employee ID is required');
} elseif ($email === '') {
    fail('Email is required');
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fail('Please enter a valid email address');
} elseif ($pass === '') {
    fail('Password is required');
} elseif (strlen($pass) < 8) {
    fail('Password must be at least 8 characters long');
} elseif ($re_pass === '') {
    fail('Re Password is required');
} elseif (!hash_equals($pass, $re_pass)) {
    fail('The confirmation password does not match');
}

$res = db_query("SELECT id FROM users WHERE email = ? OR employee_id = ? LIMIT 1", 'ss', [$email, $employeeid]);
if (mysqli_num_rows($res) > 0) {
    fail('An account already exists for this email or Employee ID');
}

$res = db_query("SELECT 1 FROM idtable WHERE employee_id = ? AND name = ?", 'ss', [$employeeid, $name]);
if (mysqli_num_rows($res) != 1) {
    fail('Incorrect Employee ID or Name or Both');
}

db_query(
    "INSERT INTO users (employee_id, email, password, name, user_name) VALUES (?, ?, ?, ?, ?)",
    'sssss',
    [$employeeid, $email, password_hash($pass, PASSWORD_DEFAULT), $name, $employeeid]
);

flash('success', 'Your account has been created successfully');
redirect('signup.php');
