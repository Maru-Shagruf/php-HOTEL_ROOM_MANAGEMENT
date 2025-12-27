<?php
require_once 'db.php';

function login_user_by_id($id) {
    session_regenerate_id(true);
    $_SESSION['user_id'] = $id;
}
function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: index.php?page=login"); exit;
    }
}
function current_user() {
    global $conn;
    if (empty($_SESSION['user_id'])) return null;
    $stmt = $conn->prepare("SELECT id, name, email FROM users WHERE id=?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $u = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $u;
}
function logout_user() {
    $_SESSION = [];
    session_destroy();
}
?>
