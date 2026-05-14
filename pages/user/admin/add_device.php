<?php
include '../../../config/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Pata data kutoka form
    $devname      = $conn->real_escape_string($_POST['devname']);
    $manufacture  = $conn->real_escape_string($_POST['manufacture']);
    $serialnumber = $conn->real_escape_string($_POST['serialnumber']);
    $model        = $conn->real_escape_string($_POST['model']);
    $devtype      = $conn->real_escape_string($_POST['devtype']);
    $value        = floatval($_POST['value']);
    $deprate      = floatval($_POST['deprate']);
    $department   = intval($_POST['department']);
    $status       = $conn->real_escape_string($_POST['status']);

    // Hii itahesabu "current worth" kwa kuanza kama value ya purchase
    $worth = $value;

    // Ingiza data kwanza bila barcode
    $insert = $conn->query("INSERT INTO devices (devname, manufacture, serialnumber, model, devtype, value, deprate, worth, department, status) VALUES (
        '$devname',
        '$manufacture',
        '$serialnumber',
        '$model',
        '$devtype',
        '$value',
        '$deprate',
        '$worth',
        $department,
        '$status'
    )");

    if ($insert) {
        // Pata last inserted id
        $device_id = $conn->insert_id;

        // Tengeneza barcode kiotomatiki: DEP + ID + YEAR
        $year = date('Y');
        $barcode = "DEP{$department}-ID{$device_id}-{$year}";

        // Update device na barcode
        $conn->query("UPDATE devices SET barcode='$barcode' WHERE id=$device_id");

        // Redirect na success message
        header("Location: devices.php?success=Device added successfully!");
        exit;
    } else {
        // Error
        $error = $conn->error;
        header("Location: devices.php?error=Failed to add device: $error");
        exit;
    }
} else {
    // Direct access, redirect
    header("Location: devices.php");
    exit;
}
?>
