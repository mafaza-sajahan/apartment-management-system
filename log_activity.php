<?php
function logActivity($conn, $user_id, $user_name, $role, $action, $module) {
    $stmt = $conn->prepare("INSERT INTO activity_log (user_id, user_name, role, action, module) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $user_id, $user_name, $role, $action, $module);
    $stmt->execute();
}
?>