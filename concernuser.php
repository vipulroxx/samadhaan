<?php
    include "connection.php";
    require_login();

    $id = isset($_POST['concern-id']) ? (int) $_POST['concern-id'] : (isset($_GET['concern-id']) ? (int) $_GET['concern-id'] : 0);
    if ($id <= 0) {
        die("Invalid request. Concern ID not provided.");
    }

    // Users may only view their own concerns (admins may view any).
    if (is_admin()) {
        $res = db_query("SELECT * FROM concern WHERE id = ?", 'i', [$id]);
    } else {
        $res = db_query("SELECT * FROM concern WHERE id = ? AND userid = ?", 'ii', [$id, (int) $_SESSION['id']]);
    }
    $row = mysqli_fetch_assoc($res);
    if (!$row) {
        http_response_code(404);
        die("Concern not found.");
    }

    function show($row, $key) {
        return (isset($row[$key]) && $row[$key] !== '' && $row[$key] !== null) ? e(strtoupper($row[$key])) : "Unknown";
    }
?>
<html>
    <head>
        <title>Samadhaan</title>
        <link rel="stylesheet" type="text/css" href="style.css">
        <link rel="manifest" href="/manifest.json">
        <meta name="theme-color" content="#ffffff">
    </head>
    <body>
        <div id="greeting">
            <h1>Hello, <?php echo !empty($_SESSION['name']) ? e($_SESSION['name']) : "User"; ?>!</h1>
            <a href="logout.php">Logout</a>
            <a href="home.php">Home</a>
        </div>
        <div class="concern-container" style="width:80%;">
            <h2>Concern of <?php echo show($row, 'name'); ?></h2>
            <h4>CATEGORY: <u><?php echo show($row, 'category'); ?></u></h4>
            <h4>CONCERN ID: <u><?php echo show($row, 'concernid'); ?></u></h4>
            <h4>ISSUED ON: <u><?php echo show($row, 'issuedon'); ?></u></h4>
            <h4>ATTENDED ON: <u><?php echo show($row, 'attendedon'); ?></u> BY <u><?php echo show($row, 'attendedby'); ?></u></h4>
            <h4>AGENCY: <u><?php echo show($row, 'agency'); ?></u></h4>
            <h4>PRICE: <?php echo !empty($row['price']) ? e($row['price']) . " Rupees" : "Unknown"; ?></h4>
            <h4>CONCERN: <?php echo !empty($row['concern']) ? nl2br(e($row['concern'])) : "Unknown"; ?></h4>

            <?php if (safe_image_src($row['image']) !== '') { ?>
            <figure style="display: inline-block; margin: 10px;">
                <img src="<?php echo safe_image_src($row['image']); ?>">
                <figcaption><b>BEFORE</b></figcaption>
            </figure>
            <?php } ?>
            <?php if (safe_image_src($row['completed']) !== '') { ?>
            <figure style="display: inline-block; margin: 10px;">
                <img src="<?php echo safe_image_src($row['completed']); ?>">
                <figcaption><b>AFTER</b></figcaption>
            </figure><br>
            <?php } ?>
        </div>
    </body>
</html>
