<?php
    include "connection.php";
    require_login();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('home.php');
    }
    csrf_verify();

    $housetype   = isset($_POST['house-type']) ? strtoupper(trim((string) $_POST['house-type'])) : '';
    $housenumber = isset($_POST['house-number']) ? strtoupper(trim((string) $_POST['house-number'])) : '';
    $category    = isset($_POST['category']) ? strtolower(trim((string) $_POST['category'])) : '';
    $concern     = isset($_POST['concern']) ? trim((string) $_POST['concern']) : '';

    $categories = ['civil', 'electrical', 'plumbing', 'housekeeping', 'others'];

    if (!preg_match('/^[A-Z]{1,5}$/', $housetype) || !preg_match('/^[0-9A-Z]{1,6}$/', $housenumber)) {
        flash('error', 'Please select a valid house type and number');
        redirect('home.php');
    }
    if (!in_array($category, $categories, true)) {
        flash('error', 'Please select a category');
        redirect('home.php');
    }
    if ($concern === '' || (function_exists('mb_strlen') ? mb_strlen($concern, 'UTF-8') : strlen($concern)) > 2000) {
        flash('error', 'Please explain your concern (max 2000 characters)');
        redirect('home.php');
    }
    $image = read_uploaded_image('file');
    if ($image === null) {
        flash('error', 'Please upload a valid photo (JPG, PNG or GIF, max 5 MB)');
        redirect('home.php');
    }

    $houseid = $housetype . $housenumber;
    $userid = (int) $_SESSION['id'];
    $name = $_SESSION['name'];
    $issuedon = date('Y-m-d H:i:s');
    $concern_id = date('YmdHis') . $userid;

    db_query(
        "INSERT INTO concern (userid, concernid, name, houseid, category, concern, issuedon, image, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'NOT STARTED')",
        'isssssss',
        [$userid, $concern_id, $name, $houseid, $category, $concern, $issuedon, $image]
    );
?>
<!DOCTYPE html>
<html>
    <head>
        <title>Samadhaan</title>
        <link rel="stylesheet" type="text/css" href="style.css">
    </head>
    <body>
        <div id="greeting">
            <h1 style="font-size:30px;">Hello, <?php echo e($_SESSION['name']); ?>!</h1>
            <a style="position:absolute; right: 7%;"href="past.php">My Concerns</a>
            <a style="position:absolute; right: 0px;"href="logout.php">Logout</a>
        </div>
        <form>
            <h2>Your concern has been submitted!</h2>
            <p style="text-align:center"><b><u>CONCERN DETAILS</u></b></p>
            <label>HOUSE</label>
            <?php echo e($houseid) ?><br><br>
            <label>CONCERN ID</label>
            <?php echo e($concern_id) ?><br><br>
            <label>CATEGORY</label>
            <?php echo e(strtoupper($category)) ?><br><br>
            <label>CONCERN</label>
            <?php echo nl2br(e($concern)) ?><br>
            <a style="text-decoration: none; color: #1690A7; float:left; margin-left: 24%; margin-top: 40px;" href="home.php">SUBMIT ANOTHER CONCERN</a>
        </form>
    </body>
</html>
