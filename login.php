<?php
include "connection.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['employeeid'], $_POST['password'])) {
    redirect('index.php');
}
csrf_verify();

$employeeid = trim((string) $_POST['employeeid']);
$pass = (string) $_POST['password'];

if ($employeeid === '') {
    flash('error', 'Employee ID is required');
    redirect('index.php');
}
if ($pass === '') {
    flash('error', 'Password is required');
    redirect('index.php');
}

// ---- Brute-force throttling: max 10 failures per IP or per account in 15 minutes ----
$ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
$res = db_query(
    "SELECT COUNT(*) AS c FROM login_attempts
     WHERE (ip = ? OR employee_id = ?) AND attempted_at > (NOW() - INTERVAL 15 MINUTE)",
    'ss', [$ip, $employeeid]
);
if ((int) mysqli_fetch_assoc($res)['c'] >= 10) {
    flash('error', 'Too many failed attempts. Please wait 15 minutes and try again.');
    redirect('index.php');
}

$res = db_query("SELECT * FROM users WHERE employee_id = ? LIMIT 2", 's', [$employeeid]);
$row = mysqli_num_rows($res) === 1 ? mysqli_fetch_assoc($res) : null;

$ok = false;
if ($row) {
    $stored = (string) $row['password'];
    if (preg_match('/^[a-f0-9]{32}$/i', $stored)) {
        // Legacy MD5 hash (old code hashed the trimmed/stripslashed/escaped password).
        $legacy = md5(htmlspecialchars(stripslashes(trim($pass))));
        if (hash_equals(strtolower($stored), $legacy)) {
            $ok = true;
            db_query("UPDATE users SET password = ? WHERE id = ?", 'si',
                     [password_hash($pass, PASSWORD_DEFAULT), $row['id']]);
        }
    } elseif (password_verify($pass, $stored)) {
        $ok = true;
        if (password_needs_rehash($stored, PASSWORD_DEFAULT)) {
            db_query("UPDATE users SET password = ? WHERE id = ?", 'si',
                     [password_hash($pass, PASSWORD_DEFAULT), $row['id']]);
        }
    }
}

if (!$ok) {
    db_query("INSERT INTO login_attempts (ip, employee_id, attempted_at) VALUES (?, ?, NOW())",
             'ss', [$ip, $employeeid]);
    flash('error', 'Incorrect Employee ID or Password');
    redirect('index.php');
}

db_query("DELETE FROM login_attempts WHERE employee_id = ?", 's', [$employeeid]);

session_regenerate_id(true);
$_SESSION['employee_id'] = $row['employee_id'];
$_SESSION['name'] = $row['name'];
$_SESSION['id'] = (int) $row['id'];
$_SESSION['email'] = $row['email'];
unset($_SESSION['csrf_token']);

redirect(is_admin() ? 'admin.php' : 'home.php');
