<?php
session_start();
header('Location: ' . (empty($_SESSION['user']) ? 'auth/login.php' : 'pages/dashboard.php'));
