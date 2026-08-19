<?php
session_start();
require '../db.php';
require '../log_activity.php';

header('Content-Type: application/json');

// Check resident login
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'resident') {
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized access'
    ]);
    exit;
}

$user_id = (int) $_SESSION['user_id'];

// Get resident name and REAL unit number
$stmt = $conn->prepare("
    SELECT 
        u.name,
        un.unit_number
    FROM users u
    LEFT JOIN units un ON u.unit_id = un.id
    WHERE u.id = ?
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$resident = $result->fetch_assoc();

// Check resident exists
if (!$resident) {
    echo json_encode([
        'success' => false,
        'message' => 'Resident not found'
    ]);
    exit;
}

// Prepare correct values
$resident_name = $resident['name'];

$unit_number = !empty($resident['unit_number'])
    ? $resident['unit_number']
    : 'Not Assigned';

// Create correct emergency message
$message = "🚨 EMERGENCY from "
         . $resident_name
         . " - Unit "
         . $unit_number;

// Insert emergency alert
$insert = $conn->prepare("
    INSERT INTO emergency_alerts
        (resident_id, message, status)
    VALUES
        (?, ?, 'new')
");

$insert->bind_param("is", $user_id, $message);

// Execute
if ($insert->execute()) {

    // Log successful emergency action
    logActivity(
        $conn,
        $user_id,
        $resident_name,
        'resident',
        'Sent EMERGENCY ALERT',
        'Emergency'
    );

    echo json_encode([
        'success' => true,
        'message' => 'Emergency alert sent successfully'
    ]);

} else {

    echo json_encode([
        'success' => false,
        'message' => 'Failed to send emergency alert'
    ]);
}
?>