<?php
// ==================== SECURE SESSION SETTINGS ====================
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);

session_start(); // Start session after ini_set()
require_once "../config/db.php";
require_once "../includes/header.php";

/* ===== SECURITY CHECK ===== */
// Only logged-in users can access this page
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php?login=true");
    exit;
}

/* ===== HELPER FUNCTION ===== */
function sanitize_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/* ===== GET ROOM ID ===== */
$room_id = filter_input(INPUT_GET, 'room_id', FILTER_VALIDATE_INT);

/* ===== FORM SUBMIT ===== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_booking'])) {

    // Sanitize inputs
    $room_id = filter_input(INPUT_POST, 'room_id', FILTER_VALIDATE_INT);
    $user_id = $_SESSION['user_id'];
    $name    = sanitize_input($_POST['name']);
    $email   = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $phone   = sanitize_input($_POST['phone']);

    // Validate inputs
    if (!$room_id || !$name || !$email || !$phone) {
        $error = "Please provide valid details.";
    } else {
        // Check if room is available
        $stmt = $pdo->prepare("SELECT status FROM rooms WHERE id = ?");
        $stmt->execute([$room_id]);
        $room = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$room) {
            $error = "Room not found.";
        } elseif ($room['status'] === 'Booked') {
            $error = "Room is already booked.";
        } else {
            // 1️⃣ Save booking securely
            $stmt = $pdo->prepare(
                "INSERT INTO bookings (room_id, user_id, name, email, phone)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->execute([$room_id, $user_id, $name, $email, $phone]);

            // 2️⃣ Update room status
            $stmt = $pdo->prepare(
                "UPDATE rooms SET status = 'Booked' WHERE id = ?"
            );
            $stmt->execute([$room_id]);

            header("Location: index.php?success=booked");
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Book Room</title>
</head>
<body>

<div class="form-container">
    <h2>Confirm Room Booking</h2>

    <?php if (isset($error)) : ?>
        <p class="error"><?= sanitize_input($error) ?></p>
    <?php endif; ?>

    <form method="POST" class="room-form" autocomplete="off">
        <input type="hidden" name="room_id" value="<?= sanitize_input($room_id) ?>">

        <label>Name</label>
        <input type="text" name="name" required>

        <label>Email</label>
        <input type="email" name="email" required>

        <label>Phone</label>
        <input type="text" name="phone" required>

        <button class="btn-book" name="confirm_booking" type="submit">
            Book Room
        </button>
    </form>
</div>

</body>
</html>
