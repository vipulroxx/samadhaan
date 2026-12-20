<?php
include "connection.php";
require_admin();

$id = isset($_GET['concern-id']) ? (int) $_GET['concern-id'] : (isset($_POST['concern-id']) ? (int) $_POST['concern-id'] : 0);
if ($id <= 0) {
    die("Invalid request. Concern ID not provided.");
}

$row = mysqli_fetch_assoc(db_query("SELECT * FROM concern WHERE id = ?", 'i', [$id]));
if (!$row) {
    http_response_code(404);
    die("Concern not found.");
}
$success = get_flash('success');
$error = get_flash('error');
?>
<!DOCTYPE html>
<html>
    <head>
        <title>Samadhaan</title>
        <link rel="stylesheet" type="text/css" href="style.css">
        <link rel="apple-touch-icon" sizes="57x57" href="./icon/apple-icon-57x57.png">
        <link rel="apple-touch-icon" sizes="60x60" href="./icon/apple-icon-60x60.png">
        <link rel="apple-touch-icon" sizes="72x72" href="./icon/apple-icon-72x72.png">
        <link rel="apple-touch-icon" sizes="76x76" href="./icon/apple-icon-76x76.png">
        <link rel="apple-touch-icon" sizes="114x114" href="./icon/apple-icon-114x114.png">
        <link rel="apple-touch-icon" sizes="120x120" href="./icon/apple-icon-120x120.png">
        <link rel="apple-touch-icon" sizes="144x144" href="./icon/apple-icon-144x144.png">
        <link rel="apple-touch-icon" sizes="152x152" href="./icon/apple-icon-152x152.png">
        <link rel="apple-touch-icon" sizes="180x180" href="./icon/apple-icon-180x180.png">
        <link rel="icon" type="image/png" sizes="192x192"  href="./icon/android-icon-192x192.png">
        <link rel="icon" type="image/png" sizes="32x32" href="./favicon-32x32.png">
        <link rel="icon" type="image/png" sizes="96x96" href="./favicon-96x96.png">
        <link rel="icon" type="image/png" sizes="16x16" href="./favicon-16x16.png">
        <link rel="manifest" href="/manifest.json">
        <meta name="msapplication-TileColor" content="#ffffff">
        <meta name="msapplication-TileImage" content="./icon/ms-icon-144x144.png">
        <meta name="theme-color" content="#ffffff">
    </head>
    <body>
        <div id="greeting">
            <h1>Hello, <?php echo isset($_SESSION['name']) ? e($_SESSION['name']) : "Admin"; ?>!</h1>
            <a href="logout.php">Logout</a>
            <a href="admin.php">Home</a>
        </div>
        <div class="concern-container" style="width:80%;">
            <h2>Concern of <?php echo e(strtoupper($row['name'])); ?></h2>
            <?php if ($success) { ?><p class="success"><?php echo e($success); ?></p><?php } ?>
            <?php if ($error) { ?><p class="error"><?php echo e($error); ?></p><?php } ?>
            <form action="update_concern.php" method="POST">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="concern-id" value="<?php echo (int) $row['id']; ?>">
                <h4>CATEGORY: <u><?php echo e(strtoupper($row['category'])); ?></u></h4>
                <h4>CONCERN ID: <u><?php echo e(strtoupper($row['concernid'])); ?></u></h4>
                <h4>HOUSE: <u><?php echo e(strtoupper($row['houseid'])); ?></u></h4>
                <h4>ISSUED ON: <u><?php echo e($row['issuedon']); ?></u></h4>
                <h4>CONCERN: <?php echo nl2br(e($row['concern'])); ?></h4>
                <h4>
                    ATTENDED ON: 
                    <input type="text" name="attendedon" value="<?php echo e($row['attendedon']); ?>" placeholder="YYYY-MM-DD HH:MM:SS">
                </h4>
                <h4>
                    ATTENDED BY: 
                    <input type="text" name="attendedby" value="<?php echo e(strtoupper((string) $row['attendedby'])); ?>" placeholder="Attended By">
                </h4>
                <h4>
                    AGENCY: 
                    <input type="text" name="agency" value="<?php echo e(strtoupper((string) $row['agency'])); ?>" placeholder="Agency">
                </h4>
                <h4>
                    PRICE: 
                    <input type="number" name="price" min="0" value="<?php echo e($row['price']); ?>" placeholder="Price">
                </h4>
                <h4>
                    STATUS: 
                    <select name="status">
                        <option value="COMPLETED" <?php echo ($row['status'] == "COMPLETED") ? "selected" : ""; ?>>COMPLETED</option>
                        <option value="ONGOING" <?php echo ($row['status'] == "ONGOING") ? "selected" : ""; ?>>ONGOING</option>
                        <option value="NOT STARTED" <?php echo ($row['status'] == "NOT STARTED") ? "selected" : ""; ?>>NOT STARTED</option>
                    </select>
                </h4>
                <button type="submit">Update</button>
            </form>
            <?php if (safe_image_src($row['image']) !== '') { ?>
            <figure>
                <img src="<?php echo safe_image_src($row['image']); ?>">
                <figcaption><b>BEFORE</b></figcaption>
            </figure>
            <?php } ?>
            <?php if (safe_image_src($row['completed']) !== '') { ?>
            <figure>
                <img src="<?php echo safe_image_src($row['completed']); ?>">
                <figcaption><b>AFTER</b></figcaption>
            </figure><br>
            <?php } ?>
        </div>
    </body>
</html>