<?php
session_start();

/* ===== ADMIN PROTECTION ===== */
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Access denied. Admin only.");
}

require_once "../config/db.php";

/* ===== GET ROOM ID ===== */
if (!isset($_GET['id'])) {
    die("Room ID missing.");
}

$id = $_GET['id'];

/* ===== DELETE ROOM ===== */
$stmt = $pdo->prepare("DELETE FROM rooms WHERE id = ?");
$stmt->execute([$id]);

header("Location: index.php");
exit;
