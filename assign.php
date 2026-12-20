<?php
    include "connection.php";
    require_admin();
    csrf_verify();

    $id = isset($_POST['concern-id']) ? (int) $_POST['concern-id'] : 0;
    if ($id <= 0) {
        die("Invalid request.");
    }
    $attendee_name = isset($_POST['attendee-name']) ? trim((string) $_POST['attendee-name']) : '';
    $agency_name = isset($_POST['agency']) ? trim((string) $_POST['agency']) : '';
    $price = isset($_POST['price']) ? trim((string) $_POST['price']) : '';
    $status = isset($_POST['status']) ? (string) $_POST['status'] : '';

    function back($msg)
    {
        global $id, $attendee_name, $agency_name, $price, $status;
        flash('error', $msg);
        flash('old', ['attendee-name' => $attendee_name, 'agency' => $agency_name, 'price' => $price, 'status' => $status]);
        redirect('attend.php?concern-id=' . $id);
    }

    if ($attendee_name === '') {
        back('Attendee name is required');
    } elseif ($agency_name === '') {
        back('Agency name is required');
    } elseif ($price === '' || !ctype_digit($price)) {
        back('Price is required and must be a whole number');
    } elseif (!in_array($status, ['ONGOING', 'COMPLETED'], true)) {
        back('Status is required');
    }
    $image = read_uploaded_image('file');
    if ($image === null) {
        back('A valid confirmation photo (JPG, PNG or GIF, max 5 MB) is required');
    }

    db_query(
        "UPDATE concern SET attendedon = ?, attendedby = ?, agency = ?, price = ?, status = ?, completed = ? WHERE id = ?",
        'sssissi',
        [date('Y-m-d H:i:s'), $attendee_name, $agency_name, (int) $price, $status, $image, $id]
    );

    flash('success', 'Concern has been attended successfully');
    redirect('admin.php');
