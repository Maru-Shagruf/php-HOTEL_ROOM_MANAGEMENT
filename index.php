<?php
// Entry view; routes ?page=
session_start();
require_once __DIR__.'/db.php';
require_once __DIR__.'/auth.php';
require_once __DIR__.'/functions.php';
$page = isset($_GET['page']) ? $_GET['page'] : (isset($_SESSION['user_id']) ? 'dashboard' : 'login');
?><!DOCTYPE html>
<html lang="en"><head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Room Booking SaaS</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;700&family=Inter:wght@400;600&display=swap" rel="stylesheet">
</head><body>
<?php $user = current_user(); ?>
<?php if ($page != 'login' && $page != 'register'): ?>
<!-- Brand Gradient Header -->
<div class="header-gradient mb-4">
  <div class="container d-flex justify-content-between align-items-center">
    <div class="navbar-brand"><i class="bi bi-calendar2-week"></i> RoomBook</div>
    <div>
      <span class="me-2"><i class="bi bi-person"></i> <?=e($user['name'])?></span>
      <a href="action.php?action=logout" class="btn btn-light btn-sm ms-2">Logout</a>
    </div>
  </div>
  <nav class="container navbar navbar-expand mt-3">
    <ul class="navbar-nav">
      <li class="nav-item"><a class="nav-link text-white<?=($page=='dashboard'?' fw-bold':'')?>" href="?page=dashboard">Dashboard</a></li>
      <li class="nav-item"><a class="nav-link text-white<?=($page=='rooms'?' fw-bold':'')?>" href="?page=rooms">Rooms</a></li>
      <li class="nav-item"><a class="nav-link text-white<?=($page=='bookings'?' fw-bold':'')?>" href="?page=bookings">Bookings</a></li>
    </ul>
  </nav>
</div>
<?php endif; ?>

<div class="container">
<?php foreach(get_flash() as $f): ?>
  <div class="alert alert-<?=$f['type']?> flash alert-dismissible fade show" role="alert">
    <?=e($f['msg'])?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endforeach; ?>

<?php
// Page Routing Logic
if ($page == 'login') {
    // --- Login Page ---
    ?>
    <div class="row justify-content-center mt-5">
      <div class="col-md-5">
        <div class="card p-4">
          <h3 class="mb-3">Sign In</h3>
          <form method="post" action="action.php?action=login">
            <div class="mb-3">
              <label>Email</label>
              <input type="email" name="email" class="form-control" required>
            </div>
            <div class="mb-3">
              <label>Password</label>
              <input type="password" name="password" class="form-control" required>
            </div>
            <button class="btn btn-primary w-100">Login</button>
            <div class="mt-3 text-center">
              <a href="?page=register">No account? Register</a>
            </div>
          </form>
        </div>
      </div>
    </div>
    <?php
} elseif ($page == 'register') {
    // --- Register Page ---
    ?>
    <div class="row justify-content-center mt-5">
      <div class="col-md-5">
        <div class="card p-4">
          <h3 class="mb-3">Create Account</h3>
          <form method="post" action="action.php?action=register">
            <div class="mb-3">
              <label>Name</label>
              <input type="text" name="name" class="form-control" required>
            </div>
            <div class="mb-3">
              <label>Email</label>
              <input type="email" name="email" class="form-control" required>
            </div>
            <div class="mb-3">
              <label>Password</label>
              <input type="password" name="password" class="form-control" required>
            </div>
            <button class="btn btn-success w-100">Register</button>
            <div class="mt-3 text-center">
              <a href="?page=login">Already have account?</a>
            </div>
          </form>
        </div>
      </div>
    </div>
    <?php
} else {
    require_login();
    if ($page == 'dashboard') {
        // --- DASHBOARD ---
        $roomsTotal = $conn->query("SELECT COUNT(*) AS c FROM rooms")->fetch_assoc()['c'];
        $roomsAvailable = $conn->query("SELECT COUNT(*) AS c FROM rooms WHERE id NOT IN (SELECT room_id FROM bookings WHERE end_date >= CURDATE())")->fetch_assoc()['c'];
        $roomsBooked = $roomsTotal - $roomsAvailable;
        $rBookings = $conn->query("SELECT * FROM bookings ORDER BY created_at DESC LIMIT 6");
        ?>
        <div class="row card-group mb-4">
          <div class="col-md-4 mb-3"><div class="card text-center p-3">
            <div><i class="bi bi-collection" style="font-size:2rem"></i></div>
            <div class="fw-bold mt-2">Total Rooms</div>
            <div class="fs-3"><?=$roomsTotal?></div>
          </div></div>
          <div class="col-md-4 mb-3"><div class="card text-center p-3">
            <div><i class="bi bi-check-circle" style="font-size:2rem;color:#3DC777"></i></div>
            <div class="fw-bold mt-2">Available</div>
            <div class="fs-3"><?=$roomsAvailable?></div>
          </div></div>
          <div class="col-md-4 mb-3"><div class="card text-center p-3">
            <div><i class="bi bi-calendar-x" style="font-size:2rem;color:#E94444"></i></div>
            <div class="fw-bold mt-2">Booked</div>
            <div class="fs-3"><?=$roomsBooked?></div>
          </div></div>
        </div>
        <div class="card mb-4">
          <div class="card-header bg-light">
            <i class="bi bi-calendar"></i> Recent Bookings
          </div>
          <div class="card-body px-2 py-0">
            <table class="table mb-0">
              <thead>
                <tr><th>Room</th><th>Guest</th><th>Dates</th><th>Summary</th></tr>
              </thead>
              <tbody>
              <?php while($b = $rBookings->fetch_assoc()): ?>
                <tr>
                  <td><?=e($b['room_number'])?> <span class="badge bg-info"><?=e($b['room_type'])?></span></td>
                  <td><?=e($b['guest_name'])?></td>
                  <td><?=e($b['start_date'])?> → <?=e($b['end_date'])?></td>
                  <td><?=e($b['booking_summary'])?></td>
                </tr>
              <?php endwhile;?>
              </tbody>
            </table>
          </div>
        </div>
        <?php
    } elseif ($page == 'rooms') {
        // --- ROOMS PAGE ---
        $rooms = $conn->query("SELECT * FROM rooms ORDER BY created_at DESC");
        ?>
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h4><i class="bi bi-door-open"></i> Rooms</h4>
          <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#roomModal" onclick="openRoomModal()">Add Room</button>
        </div>
        <div class="row">
          <?php while($r = $rooms->fetch_assoc()):
              $isAvailable = !$conn->query("SELECT 1 FROM bookings WHERE room_id={$r['id']} AND end_date>=CURDATE()")->fetch_assoc();
          ?>
            <div class="col-md-4 mb-3"><div class="card p-3">
              <div class="d-flex justify-content-between">
                <div>
                  <span class="fs-5"><?=e($r['room_number'])?></span>
                  <span class="badge bg-secondary"><?=e($r['type'])?></span>
                </div>
                <span class="badge <?=$isAvailable?'badge-available':'badge-booked'?>">
                  <?=$isAvailable?'Available':'Booked'?>
                </span>
              </div>
              <div class="mt-2 text-muted">Price: ₹<?=e($r['price'])?></div>
              <?php if($r['last_booked_guest_name']): ?>
                <div class="mt-2"><i class="bi bi-person"></i> <?=e($r['last_booked_guest_name'])?></div>
                <div class="text-muted small"><?=e($r['last_booking_summary'])?></div>
              <?php endif;?>
              <div class="mt-2">
                <!-- UPDATED: use json_encode for all JS params -->
                <button class="btn btn-sm btn-outline-primary me-1"
                  onclick='openRoomModal(<?=json_encode($r["id"])?>,<?=json_encode($r["room_number"])?>,<?=json_encode($r["type"])?>,<?=json_encode($r["price"])?>)'
                  data-bs-toggle="modal" data-bs-target="#roomModal">Edit</button>
                <a href="action.php?action=delete_room&id=<?=e($r['id'])?>" class="btn btn-sm btn-outline-danger"
                  onclick="return confirm('Delete this room?')">Delete</a>
              </div>
            </div></div>
          <?php endwhile;?>
        </div>
        <!-- Bootstrap Modal for Add/Edit -->
        <div class="modal fade" id="roomModal" tabindex="-1">
          <div class="modal-dialog"><form class="modal-content" method="post" action="action.php?action=save_room">
            <div class="modal-header">
              <h5 class="modal-title" id="roomModalLabel">Add / Edit Room</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
              <input type="hidden" name="id" id="room_id">
              <div class="mb-3">
                <label>Room Number</label>
                <input type="text" name="room_number" id="room_number" class="form-control" required>
              </div>
              <div class="mb-3">
                <label>Type</label>
                <input type="text" name="type" id="room_type" class="form-control" required>
              </div>
              <div class="mb-3">
                <label>Price</label>
                <input type="number" name="price" id="room_price" class="form-control" min="0" required>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-success">Save</button>
            </div>
          </form></div>
        </div>
        <script>
        function openRoomModal(id='',n='',t='',p='') {
          document.getElementById('room_id').value = id;
          document.getElementById('room_number').value = n;
          document.getElementById('room_type').value = t;
          document.getElementById('room_price').value = p;
        }
        </script>
        <?php
    } elseif ($page == 'bookings') {
        // --- BOOKINGS PAGE ---
        $bookings = $conn->query("SELECT * FROM bookings ORDER BY created_at DESC LIMIT 18");
        $roomsList = $conn->query("SELECT id, room_number, type FROM rooms");
        ?>
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h4><i class="bi bi-calendar"></i> Bookings</h4>
          <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#bookingModal"
            onclick="openBookingModal()">Add Booking</button>
        </div>
        <div class="table-responsive card p-2">
          <table class="table align-middle mb-0">
            <thead>
              <tr><th>Room</th><th>Guest</th><th>Phone</th><th>Dates</th><th>Status</th><th>Summary</th><th></th></tr>
            </thead>
            <tbody>
            <?php while($b = $bookings->fetch_assoc()): $isActive = strtotime($b['end_date'])>=strtotime(date('Y-m-d')); ?>
              <tr>
                <td><?=e($b['room_number'])?> <span class="badge bg-secondary"><?=e($b['room_type'])?></span></td>
                <td><?=e($b['guest_name'])?></td>
                <td><?=e($b['guest_phone'])?></td>
                <td><?=e($b['start_date'])?> → <?=e($b['end_date'])?></td>
                <td><span class="badge <?=$isActive?'badge-booked':'badge-available'?>">
                  <?=$isActive?'Booked':'Completed'?></span></td>
                <td><?=e($b['booking_summary'])?></td>
                <td>
                  <!-- UPDATED: use json_encode for all JS params -->
                  <button class="btn btn-sm btn-outline-primary me-1"
                    onclick='openBookingModal(<?=json_encode($b["id"])?>,<?=json_encode($b["room_id"])?>,<?=json_encode($b["guest_name"])?>,<?=json_encode($b["guest_phone"])?>,<?=json_encode($b["start_date"])?>,<?=json_encode($b["end_date"])?>)'
                    data-bs-toggle="modal" data-bs-target="#bookingModal">Edit</button>
                  <a href="action.php?action=delete_booking&id=<?=e($b['id'])?>" class="btn btn-sm btn-outline-danger"
                    onclick="return confirm('Delete this booking?')">Delete</a>
                </td>
              </tr>
            <?php endwhile;?>
            </tbody>
          </table>
        </div>
        <!-- Modal for Add/Edit Booking -->
        <div class="modal fade" id="bookingModal" tabindex="-1">
          <div class="modal-dialog"><form class="modal-content" method="post" action="action.php?action=save_booking">
            <div class="modal-header">
              <h5 class="modal-title" id="bookingModalLabel">Add / Edit Booking</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
              <input type="hidden" name="id" id="booking_id">
              <div class="mb-3">
                <label>Room</label>
                <select name="room_id" id="booking_room_id" class="form-control" required>
                  <option value="">Select Room</option>
                  <?php while($r = $roomsList->fetch_assoc()): ?>
                    <option value="<?=$r['id']?>"><?=e($r['room_number'].' - '.$r['type'])?></option>
                  <?php endwhile;?>
                </select>
              </div>
              <div class="mb-3">
                <label>Guest Name</label>
                <input type="text" name="guest_name" id="booking_guest_name" class="form-control" required>
              </div>
              <div class="mb-3">
                <label>Guest Phone</label>
                <input type="text" name="guest_phone" id="booking_guest_phone" class="form-control">
              </div>
              <div class="mb-3">
                <label>Start Date</label>
                <input type="date" name="start_date" id="booking_start_date" class="form-control" required>
              </div>
              <div class="mb-3">
                <label>End Date</label>
                <input type="date" name="end_date" id="booking_end_date" class="form-control" required>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-success">Save</button>
            </div>
          </form></div>
        </div>
        <script>
        function openBookingModal(id='',roomId='',guest='',phone='',start='',end='') {
          document.getElementById('booking_id').value = id;
          document.getElementById('booking_room_id').value = roomId;
          document.getElementById('booking_guest_name').value = guest;
          document.getElementById('booking_guest_phone').value = phone;
          document.getElementById('booking_start_date').value = start;
          document.getElementById('booking_end_date').value = end;
        }
        </script>
        <?php
    }
}
?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
