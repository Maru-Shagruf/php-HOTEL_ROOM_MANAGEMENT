<?php
require_once 'db.php';

function e($txt) { return htmlspecialchars($txt ?? '', ENT_QUOTES, 'UTF-8'); }
function flash($msg, $type='success') { $_SESSION['flash'][] = ['msg' => $msg, 'type' => $type]; }
function get_flash() {
    if (!empty($_SESSION['flash'])) {
        $fl = $_SESSION['flash'];
        $_SESSION['flash'] = [];
        return $fl;
    }
    return [];
}
function is_room_available($room_id, $start, $end, $excludeId=null) {
    global $conn;
    $start = date('Y-m-d', strtotime($start));
    $end = date('Y-m-d', strtotime($end));
    if ($end < $start) return false;

    $sql = "SELECT id FROM bookings WHERE room_id=? AND NOT (end_date < ? OR start_date > ?)";
    if ($excludeId !== null) {
        $sql .= " AND id != ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("issi", $room_id, $start, $end, $excludeId);
    } else {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iss", $room_id, $start, $end);
    }
    $stmt->execute();
    $conflict = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return !$conflict;
}
?>
