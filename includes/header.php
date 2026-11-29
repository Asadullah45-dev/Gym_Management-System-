<?php /* expects $pageTitle and $base ('../') */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($pageTitle ?? 'Gym Management') ?> - Gym Management</title>
<link rel="stylesheet" href="<?= $base ?>css/style.css">
</head>
<body>
<div class="layout">
<?php include __DIR__ . '/sidebar.php'; ?>
<main class="content">
<div class="topbar">
    <h1><?= h($pageTitle ?? '') ?></h1>
    <div class="right"><span class="user">Logged in as <b><?= h(current_role()) ?></b></span>
        <a class="btn small gray" href="<?= $base ?>auth/logout.php">Logout</a></div>
</div>
