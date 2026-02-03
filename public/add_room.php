<?php
// ==================== SECURE SESSION SETTINGS ====================
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
session_start();

require_once "../config/db.php";
require_once "../includes/header.php";

/* ===== ADMIN PROTECTION ===== */
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

/* ===== HELPER FUNCTION ===== */
function sanitize_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/* ===== ADD ROOM LOGIC ===== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_room'])) {

    $room_number = sanitize_input($_POST['room_number']);
    $room_type   = sanitize_input($_POST['room_type']);
    $price       = filter_var($_POST['price'], FILTER_VALIDATE_FLOAT);

    if (!$room_number || !$room_type || $price === false) {
        $error = "Please provide valid inputs.";
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO rooms (room_number, room_type, price, status) VALUES (?, ?, ?, 'Available')"
        );
        $stmt->execute([$room_number, $room_type, $price]);
        header("Location: index.php?success=room_added");
        exit;
    }
}
?>

<div class="form-container">
    <h2>Add Room</h2>

    <?php if (isset($error)) echo "<p class='error'>" . sanitize_input($error) . "</p>"; ?>

    <form method="POST" class="room-form" autocomplete="off">
        <input type="text" name="room_number" placeholder="Room Number" required>
        <input type="text" name="room_type" placeholder="Room Type" required>
        <input type="number" step="0.01" name="price" placeholder="Price" required>
        <button type="submit" name="add_room">Add Room</button>
    </form>
</div>
