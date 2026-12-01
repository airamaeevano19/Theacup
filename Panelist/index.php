<?php
session_start();

if (empty($_SESSION['panelist_id'])) {
    header('Location: login.php');
} else {
    header('Location: students.php');
}
exit;
