<?php
require "../config/db.php";

/* ===== GET SEARCH VALUES SAFELY ===== */
$type   = $_GET['type'] ?? '';
$min    = $_GET['min_price'] ?? '';
$max    = $_GET['max_price'] ?? '';
$status = $_GET['status'] ?? '';


/* ===== BASE QUERY ===== */
$sql = "SELECT * FROM rooms WHERE 1=1";
$params = [];

/* ===== FILTER BY TYPE ===== */
if (!empty($type)) {
    $sql .= " AND room_type LIKE ?";
    $params[] = "%$type%";
}

/* ===== FILTER BY STATUS ===== */
if (!empty($status)) {
    $sql .= " AND status = ?";
    $params[] = $status;
}

/* ===== FILTER BY PRICE RANGE ===== */
if (!empty($min)) {
    $sql .= " AND price >= ?";
    $params[] = $min;
}

if (!empty($max)) {
    $sql .= " AND price <= ?";
    $params[] = $max;
}

/* ===== PREPARE & EXECUTE ===== */
$stmt = $pdo->prepare($sql);
$stmt->execute($params);


/* ===== OUTPUT RESULTS ===== */
$rooms = $stmt->fetchAll();
$userTyped = trim($type) !== '';


if (count($rooms) > 0 && !empty($type)) {
    foreach ($rooms as $room) {
        echo "<p>";
        echo "<strong>Room:</strong> " . htmlspecialchars($room['room_number']) . " | ";
        echo "<strong>Type:</strong> " . htmlspecialchars($room['room_type']) . " | ";
        echo "<strong>Price:</strong> ₹" . htmlspecialchars($room['price']) . " | ";
        echo "<strong>Status:</strong> " . htmlspecialchars($room['status']);
        echo "</p>";
    }
} elseif (!empty($type)) {
    echo "<p>No rooms found</p>";
}

