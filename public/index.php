<?php
// ==================== SECURE SESSION SETTINGS ====================
ini_set('session.cookie_httponly', 1); // Protect cookie from JS
ini_set('session.use_strict_mode', 1); // Only accept valid session IDs

session_start(); // Start session AFTER ini_set()

// Regenerate session ID after starting session
session_regenerate_id(true);

require_once "../config/db.php";
require_once "../includes/header.php";


// ==================== LOGOUT ====================
if (isset($_GET['logout'])) {
    session_unset(); // Clear session data
    session_destroy();
    header("Location: index.php");
    exit;
}

// ==================== HELPER FUNCTIONS ====================
function sanitize_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

function redirect($url) {
    header("Location: $url");
    exit;
}

// ==================== LOGIN ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = filter_var($_POST['email'], FILTER_VALIDATE_EMAIL); // Validate email
    $password = $_POST['password'];

    if ($email && $password) {
        $stmt = $pdo->prepare("SELECT id, full_name, password, role FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            // Set session securely
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            redirect("index.php");
        } else {
            $error = "Invalid login credentials";
        }
    } else {
        $error = "Invalid input";
    }
}

// ==================== REGISTER ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $full_name = sanitize_input($_POST['full_name']);
    $email = filter_var($_POST['email'], FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'];

    if ($full_name && $email && $password) {
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = "Email already registered";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                "INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, 'user')"
            );
            $stmt->execute([$full_name, $email, $hashed_password]);
            redirect("index.php?login=true");
        }
    } else {
        $error = "Invalid input";
    }
}

// ==================== SEARCH + FETCH ROOMS ====================
$search = sanitize_input($_GET['search'] ?? '');
$stmt = $pdo->prepare(
    "SELECT id, room_number, room_type, price, status FROM rooms
     WHERE room_number LIKE ? OR room_type LIKE ?"
);
$search_param = "%$search%";
$stmt->execute([$search_param, $search_param]);
$rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<div class="container">

<!-- ==================== NAVBAR ==================== -->
<div class="navbar">
<?php if (!isset($_SESSION['user_id'])): ?>
    <a href="index.php?login=true">Login</a>
    <a href="index.php?register=true">Register</a>
<?php else: ?>
    Welcome, <strong><?= sanitize_input($_SESSION['user_name']) ?></strong>
    <a href="index.php?logout=true">Logout</a>
<?php endif; ?>
</div>

<!-- ==================== LOGIN FORM ==================== -->
<?php if (isset($_GET['login'])): ?>
<div class="card">
<h2>Login</h2>
<?php if (isset($error)): ?>
    <p class="error"><?= sanitize_input($error) ?></p>
<?php endif; ?>

<form method="POST" autocomplete="off">
    <input type="email" name="email" placeholder="Email" required>
    <input type="password" name="password" placeholder="Password" required>
    <button name="login">Login</button>
</form>
</div>

<!-- ==================== REGISTER FORM ==================== -->
<?php elseif (isset($_GET['register'])): ?>
<div class="card">
<h2>Register</h2>
<?php if (isset($error)): ?>
    <p class="error"><?= sanitize_input($error) ?></p>
<?php endif; ?>
<form method="POST" autocomplete="off">
    <input type="text" name="full_name" placeholder="Full Name" required>
    <input type="email" name="email" placeholder="Email" required>
    <input type="password" name="password" placeholder="Password" required>
    <button name="register">Register</button>
</form>
</div>

<!-- ==================== HOMEPAGE ==================== -->
<?php else: ?>

<h1 class="page-title">Hostel Room Booking System</h1>

<!-- SEARCH -->
<form method="GET" class="search-bar">
    <input type="text" id="search" name="search" placeholder="Search room"
           value="<?= sanitize_input($search) ?>">
    <button class="btn btn-search">Search</button>
</form>

<table class="room-table">
<tr>
    <th>Room No</th>
    <th>Type</th>
    <th>Price</th>
    <th>Status</th>
    <th>Action</th>
</tr>

<?php foreach ($rooms as $room): ?>
<tr>
    <td><?= sanitize_input($room['room_number']) ?></td>
    <td><?= sanitize_input($room['room_type']) ?></td>
    <td><?= sanitize_input($room['price']) ?></td>
    <td>
        <span class="status <?= strtolower(sanitize_input($room['status'])) ?>">
            <?= sanitize_input($room['status']) ?>
        </span>
    </td>
    <td>
        <?php if ($room['status'] === 'available'): ?>
            <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'user'): ?>
                <form action="book_room.php" method="GET">
                    <input type="hidden" name="room_id" value="<?= $room['id'] ?>">
                    <button type="submit" name="book_room">Book</button>
                </form>
            <?php else: ?>
                <a href="index.php?login=true">Login to Book</a>
            <?php endif; ?>
        <?php else: ?>
            <strong>Booked</strong>
        <?php endif; ?>

        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            | <a href="edit_room.php?id=<?= $room['id'] ?>">Edit</a>
            | <a href="add_room.php" class="btn">Add Room</a>
            | <a href="delete_room.php?id=<?= $room['id'] ?>"
                 onclick="return confirm('Delete this room?')">Delete</a>
        <?php endif; ?>
    </td>
</tr>
<?php endforeach; ?>
</table>

<?php endif; ?>

</div>
<?php require_once "../includes/footer.php"; ?>
