<?php
/**
 * Header Template — MIM Laundry
 * Include this at the top of every page
 * 
 * Variables available:
 * $pageTitle - Page title (required)
 * $isPublic  - Is this a public page? (optional, default false)
 */

$pageTitle = $pageTitle ?? 'MIM Laundry';
$isPublic = $isPublic ?? false;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="MIM Laundry — Layanan laundry terpercaya, cepat, dan bersih. Track cucian Anda secara real-time.">
    <title><?= sanitize($pageTitle) ?> — MIM Laundry</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=1.1">
    <?php if ($isPublic): ?>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/public.css?v=1.1">
    <?php endif; ?>
</head>
<body<?php if ($isPublic) echo ' class="public-page"'; ?>>
<?php echo flashMessage(); ?>
