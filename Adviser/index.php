<?php
session_start();

if (empty($_SESSION['adviser_id'])) {
    header('Location: login.php');
} else {
    header('Location: students.php');
}
exit;
