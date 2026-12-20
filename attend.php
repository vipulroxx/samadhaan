<?php
    include "connection.php";
    require_admin();
    $id = isset($_GET['concern-id']) ? (int) $_GET['concern-id'] : 0;
    $row = $id > 0 ? mysqli_fetch_assoc(db_query("SELECT id FROM concern WHERE id = ?", 'i', [$id])) : null;
    $error = get_flash('error');
    $old = get_flash('old', []);
    function old($k) { global $old; return isset($old[$k]) ? e($old[$k]) : ''; }
?>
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
        <?php if ($row) { ?>
        <div id="greeting">
            <h1>Hello, <?php echo e($_SESSION['name']); ?>!</h1>
            <a href="logout.php">Logout</a>
            <a href="admin.php">Home</a>
        </div>
        <form class="attend-form" action="assign.php" method="POST" enctype="multipart/form-data">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="concern-id" value="<?php echo (int) $row['id']; ?>">
            <?php if ($error) { ?>
                <p class="error"><?php echo e($error); ?></p>
            <?php } ?>

            <label>ATTENDEE NAME</label>
            <input type="text" name="attendee-name" value="<?php echo old('attendee-name'); ?>"><br>

            <label>AGENCY NAME</label>
            <input type="text" name="agency" value="<?php echo old('agency'); ?>"><br>

            <label>TOTAL PRICE</label>
            <input type="number" min="0" name="price" value="<?php echo old('price'); ?>"><br>

            <label>UPLOAD SIGNATURE</label>
            <input type="file" name="file"><br>

            <div class="controls">
                <label>STATUS</label>
                <label style="color:black;" class="radio">
                    <input type="radio" name="status" <?php if (isset($old['status']) && $old['status']=="ONGOING") echo "checked";?> value="ONGOING">
                    ONGOING
                </label>
                <label style="color:black;" class="radio">
                    <input type="radio" name="status" <?php if (isset($old['status']) && $old['status']=="COMPLETED") echo "checked";?> value="COMPLETED">
                    COMPLETED
                </label>
            </div>
            <input class="attend-submit" type="submit" value="Submit">
        </form>
        <?php } else { ?>
        <p>Concern not found.</p>
        <?php } ?>
    </body>
</html>