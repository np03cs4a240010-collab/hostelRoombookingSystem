<?php
// ==================== SECURE SESSION SETTINGS ====================
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
session_start();

require_once "../config/db.php";
require_once "../includes/header.php";

/* ===== ADMIN PROTECTION ===== */
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Access denied. Admin only.");
}

/* ===== GET ROOM ID ===== */
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    die("Room ID missing or invalid.");
}

/* ===== FETCH ROOM DATA ===== */
$stmt = $pdo->prepare("SELECT * FROM rooms WHERE id = ?");
$stmt->execute([$id]);
$room = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$room) {
    die("Room not found.");
}

/* ===== HELPER FUNCTION ===== */
function sanitize_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/* ===== UPDATE ROOM ===== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_room'])) {

    $room_number = sanitize_input($_POST['room_number']);
    $room_type   = sanitize_input($_POST['room_type']);
    $price       = filter_var($_POST['price'], FILTER_VALIDATE_FLOAT);
    $status      = in_array($_POST['status'], ['Available', 'Booked']) ? $_POST['status'] : 'Available';

    if (!$room_number || !$room_type || $price === false) {
        $error = "Please provide valid inputs.";
    } else {
        $stmt = $pdo->prepare(
            "UPDATE rooms SET room_number = ?, room_type = ?, price = ?, status = ? WHERE id = ?"
        );
        $stmt->execute([$room_number, $room_type, $price, $status, $id]);
        header("Location: index.php?success=room_updated");
        exit;
    }
}
?>

<div class="form-container">
    <h2>Edit Room</h2>

    <?php if (isset($error)) echo "<p class='error'>" . sanitize_input($error) . "</p>"; ?>

    <form method="POST" class="room-form">
        <input type="text" name="room_number" value="<?= sanitize_input($room['room_number']) ?>" required>
        <input type="text" name="room_type" value="<?= sanitize_input($room['room_type']) ?>" required>
        <input type="number" step="0.01" name="price" value="<?= sanitize_input($room['price']) ?>" required>
        <select name="status">
            <option value="Available" <?= $room['status']=='Available'?'selected':'' ?>>Available</option>
            <option value="Booked" <?= $room['status']=='Booked'?'selected':'' ?>>Booked</option>
        </select>
        <button type="submit" name="update_room">Edit Room</button>
    </form>
</div>
