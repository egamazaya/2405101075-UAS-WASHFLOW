<?php
/**
 * WashFlow - Header Layout Component
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helper.php';

$pageTitle = $pageTitle ?? 'Dashboard';
$currentUser = currentUser();
$styleVer = @filemtime(__DIR__ . '/../../assets/css/style.css') ?: time();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> — <?= APP_NAME ?></title>

    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🚿</text></svg>">

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

    <!-- QRCode.js -->
    <script src="<?= BASE_URL ?>assets/js/qrcode.min.js"></script>

    <!-- Custom Style -->
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css?v=<?= $styleVer ?>">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/print.css?v=<?= $styleVer ?>" media="print">

    <style>
        @media (min-width: 992px) {
            #wrapper { display: block !important; }
            body:not(.sidebar-collapsed) #content-wrapper {
                margin-left: var(--wf-sidebar-width) !important;
                width: calc(100% - var(--wf-sidebar-width)) !important;
                max-width: none !important;
            }
            body.sidebar-collapsed #content-wrapper {
                margin-left: var(--wf-sidebar-collapsed-width) !important;
                width: calc(100% - var(--wf-sidebar-collapsed-width)) !important;
                max-width: none !important;
            }
        }
        @media (max-width: 991.98px) {
            #content-wrapper {
                margin-left: 0 !important;
                width: 100% !important;
                max-width: none !important;
            }
        }
    </style>
</head>
<body>
<div class="sidebar-overlay"></div>
<div id="wrapper">