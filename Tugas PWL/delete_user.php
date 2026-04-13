<?php
include "koneksi.php";
include "auth_helper.php";

check_auth();

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: users_admin.php");
    exit();
}

// Soft Delete (Update deleted_at)
$stmt = $conn->prepare("UPDATE users SET deleted_at = NOW() WHERE id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    log_audit("DELETE_USER", "Admin (" . $_SESSION['username'] . ") menghapus user ID: " . $id);
    header("Location: users_admin.php?msg=deleted");
} else {
    die("Gagal menghapus user.");
}

$stmt->close();
$conn->close();
?>
