<?php
// All POST actions: login, register, add/edit/delete room/booking, logout
session_start();
require_once __DIR__.'/db.php';
require_once __DIR__.'/functions.php';
require_once __DIR__.'/auth.php';
$action = $_GET['action'] ?? '';
if ($action=='logout') { logout_user(); header('Location: index.php?page=login'); exit; }

// LOGIN
if ($action=='login' && $_SERVER['REQUEST_METHOD']=='POST') {
    $email = trim($_POST['email']??'');
    $pass = $_POST['password']??'';
    $stmt = $conn->prepare("SELECT id,password FROM users WHERE email=?");
    $stmt->bind_param("s", $email); $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc(); $stmt->close();
    if ($user && password_verify($pass, $user['password'])) {
        login_user_by_id($user['id']);
        flash("Welcome!","success"); header('Location: index.php?page=dashboard'); exit;
    }
    flash("Login failed","danger"); header('Location: index.php?page=login'); exit;
}

// REGISTER
if ($action=='register' && $_SERVER['REQUEST_METHOD']=='POST') {
    $name = trim($_POST['name']??''); $email = trim($_POST['email']??'');
    $pass = $_POST['password']??'';
    if (!$name || !$email || !$pass) {
        flash("Fill all fields.","danger"); header('Location: index.php?page=register'); exit;
    }
    $passHash = password_hash($pass, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (name,email,password) VALUES (?,?,?)");
    $stmt->bind_param("sss",$name,$email,$passHash);
    if ($stmt->execute()) {
        login_user_by_id($stmt->insert_id);
        flash("Registered! Welcome ".$name); header('Location: index.php?page=dashboard'); exit;
    }
    flash("Email already exists.","danger"); header('Location: index.php?page=register'); exit;
}

// ADD/EDIT ROOM
if ($action=='save_room' && $_SERVER['REQUEST_METHOD']=='POST') {
    require_login();
    $id = $_POST['id']??'';
    $room_number = trim($_POST['room_number']??'');
    $type = trim($_POST['type']??''); $price = floatval($_POST['price']??'0');
    if (!$room_number||!$type||$price<0) {
        flash("Invalid room data.","danger"); header('Location: index.php?page=rooms'); exit;
    }
    if ($id) {
        $stmt=$conn->prepare("UPDATE rooms SET room_number=?,type=?,price=? WHERE id=?");
        $stmt->bind_param("ssdi",$room_number,$type,$price,$id);
        $stmt->execute(); $stmt->close();
        flash("Room updated."); header("Location: index.php?page=rooms"); exit;
    } else {
        $stmt=$conn->prepare("INSERT INTO rooms(room_number,type,price)VALUES(?,?,?)");
        $stmt->bind_param("ssd",$room_number,$type,$price);
        $stmt->execute(); $stmt->close();
        flash("Room added."); header("Location: index.php?page=rooms"); exit;
    }
}
if ($action=='delete_room') {
    require_login(); $id=intval($_GET['id']??0);
    $stmt=$conn->prepare("DELETE FROM rooms WHERE id=?"); $stmt->bind_param("i",$id);
    $stmt->execute(); $stmt->close();
    flash("Room deleted.","success"); header("Location: index.php?page=rooms"); exit;
}

// ADD/EDIT BOOKING
if ($action=='save_booking' && $_SERVER['REQUEST_METHOD']=='POST') {
    require_login();
    $id = $_POST['id']??'';
    $room_id=intval($_POST['room_id']??0);
    $guest_name=trim($_POST['guest_name']??'');
    $guest_phone=trim($_POST['guest_phone']??'');
    $start=trim($_POST['start_date']??'');
    $end=trim($_POST['end_date']??'');
    // Validate dates
    if (!$room_id||!$guest_name||!$start||!$end||
          (strtotime($end)<strtotime($start))) {
        flash("Fill valid booking info.","danger"); header('Location: index.php?page=bookings'); exit;
    }
    // Conflict check
    if (!is_room_available($room_id,$start,$end,$id?$id:null)) {
        flash("Room unavailable for these dates.","danger"); header('Location: index.php?page=bookings'); exit;
    }
    // Get room info
    $stmt=$conn->prepare("SELECT room_number,type FROM rooms WHERE id=?");
    $stmt->bind_param("i",$room_id); $stmt->execute();
    $room = $stmt->get_result()->fetch_assoc(); $stmt->close();
    if (!$room) { flash("Room not found.","danger"); header('Location: index.php?page=bookings'); exit; }
    $summary = $guest_name.' — '.$start.' → '.$end;
    if ($id) {
        $stmt=$conn->prepare("UPDATE bookings SET room_id=?,room_number=?,room_type=?,guest_name=?,guest_phone=?,start_date=?,end_date=?,booking_summary=? WHERE id=?");
        $stmt->bind_param("isssssssi",$room_id,$room['room_number'],$room['type'],$guest_name,$guest_phone,$start,$end,$summary,$id);
        $stmt->execute(); $stmt->close();
    } else {
        $stmt=$conn->prepare("INSERT INTO bookings(room_id,room_number,room_type,guest_name,guest_phone,start_date,end_date,booking_summary)VALUES(?,?,?,?,?,?,?,?)");
        $stmt->bind_param("isssssss",$room_id,$room['room_number'],$room['type'],$guest_name,$guest_phone,$start,$end,$summary);
        $stmt->execute(); $stmt->close();
    }
    // Update last booked guest name on room
    $stmt=$conn->prepare("UPDATE rooms SET last_booked_guest_name=?,last_booking_summary=? WHERE id=?");
    $stmt->bind_param("ssi",$guest_name,$summary,$room_id);
    $stmt->execute(); $stmt->close();

    flash("Booking saved.","success"); header("Location: index.php?page=bookings"); exit;
}
if ($action=='delete_booking') {
    require_login(); $id=intval($_GET['id']??0);
    // Get room id first
    $stmt=$conn->prepare("SELECT room_id FROM bookings WHERE id=?"); $stmt->bind_param("i",$id);
    $stmt->execute(); $roomRow=$stmt->get_result()->fetch_assoc(); $stmt->close();
    $stmt=$conn->prepare("DELETE FROM bookings WHERE id=?");
    $stmt->bind_param("i",$id); $stmt->execute();
    // Optionally clear last_booked_guest if no future bookings
    if ($roomRow) {
        $room_id = $roomRow['room_id'];
        $exists = $conn->query("SELECT 1 FROM bookings WHERE room_id=$room_id")->fetch_assoc();
        if (!$exists) {
            $stmt=$conn->prepare("UPDATE rooms SET last_booked_guest_name=NULL,last_booking_summary=NULL WHERE id=?");
            $stmt->bind_param("i",$room_id); $stmt->execute();
        }
    }
    flash("Booking deleted.","success"); header("Location: index.php?page=bookings"); exit;
}

flash("Unknown action.","danger"); header("Location: index.php?page=dashboard"); exit;
?>
