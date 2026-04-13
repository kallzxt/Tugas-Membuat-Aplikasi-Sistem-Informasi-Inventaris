<?php
include "koneksi.php";
include "auth_helper.php";

logout_user();

header("Location: login.php?msg=logout_success");
exit();
?>
