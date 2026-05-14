<?php
include '../../config/config.php';

// Set JSON header
header('Content-Type: application/json');

// Target IP range (update as needed)
$subnet = "255.255.255.0";

// Run nmap command safely
$output = shell_exec("nmap -sn " . escapeshellarg($subnet) . " 2>&1");
if (!$output) {
    echo json_encode([
        "success" => false,
        "message" => "Nmap command failed or no output.",
        "error_details" => error_get_last()
    ]);
    exit;
}


// Extract live IPs and/or hostnames from output
preg_match_all('/Nmap scan report for (.+)/', $output, $matches);

$response = [
    "success" => false,
    "message" => "No live devices found.",
    "devices" => []
];

if (!empty($matches[1])) {
    $response["success"] = true;
    $response["message"] = "Nmap scan completed. Devices updated.";
    $devices = [];

    foreach ($matches[1] as $ip) {
        $ip_clean = trim($ip);

        // Check if IP exists
        $stmt_check = $conn->prepare("SELECT id FROM devices WHERE ip_address = ?");
        $stmt_check->bind_param("s", $ip_clean);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();

        if ($result_check->num_rows > 0) {
            // Update device status
            $stmt_update = $conn->prepare("UPDATE devices SET status = 'active' WHERE ip_address = ?");
            $stmt_update->bind_param("s", $ip_clean);
            $stmt_update->execute();
            $stmt_update->close();
        } else {
            // Insert new device
            $name = "Unknown Device";
            $location = "Detected by Nmap";
            $status = "active";

            $stmt_insert = $conn->prepare("INSERT INTO devices (device_name, ip_address, location, status) VALUES (?, ?, ?, ?)");
            $stmt_insert->bind_param("ssss", $name, $ip_clean, $location, $status);
            $stmt_insert->execute();
            $stmt_insert->close();
        }
        $stmt_check->close();

        // Log event in network_logs with timestamp
        $event = "Nmap detected device: $ip_clean";
        $stmt_log = $conn->prepare("INSERT INTO network_logs (ip_address, event, status, created_at) VALUES (?, ?, 'active', NOW())");
        $stmt_log->bind_param("ss", $ip_clean, $event);
        $stmt_log->execute();
        $stmt_log->close();

        $devices[] = [
            "ip_address" => $ip_clean,
            "device_name" => ($name ?? "Unknown Device"),
            "status" => "active"
        ];
    }

    $response["devices"] = $devices;
}

// Return JSON response
echo json_encode($response);
exit;
?>
