<?php
session_start();
unset($_SESSION['antrian_nomor']);
unset($_SESSION['antrian_nama']);
header("Location: index.php");
exit;