<?php
/**
 * Customer Sidebar — MIM Laundry
 * 
 * Variable: $currentPage — active menu highlight
 */
$currentPage = $currentPage ?? 'dashboard';
$user = $user ?? getCurrentUser();
?>

<aside class="sidebar sidebar-customer" id="sidebar">
    <div class="sidebar-header">
        <img src="<?= BASE_URL ?>/assets/img/logo.jpg" alt="MIM Laundry Logo" class="sidebar-logo">
        <h2 class="sidebar-title">MIM Laundry</h2>
        <span class="sidebar-subtitle">Portal Pelanggan</span>
    </div>

    <nav class="sidebar-nav">
        <a href="<?= BASE_URL ?>/customer/" class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
            <span class="nav-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="sidebar-icon"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg></span>
            <span>Dashboard</span>
        </a>
        <a href="<?= BASE_URL ?>/customer/new-order.php" class="nav-link <?= $currentPage === 'new-order' ? 'active' : '' ?>">
            <span class="nav-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="sidebar-icon"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg></span>
            <span>Buat Pesanan</span>
        </a>
        <a href="<?= BASE_URL ?>/customer/track.php" class="nav-link <?= $currentPage === 'track' ? 'active' : '' ?>">
            <span class="nav-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="sidebar-icon"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg></span>
            <span>Track Cucian</span>
        </a>
        <a href="<?= BASE_URL ?>/customer/history.php" class="nav-link <?= $currentPage === 'history' ? 'active' : '' ?>">
            <span class="nav-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="sidebar-icon"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg></span>
            <span>Riwayat</span>
        </a>
        <a href="<?= BASE_URL ?>/customer/profile.php" class="nav-link <?= $currentPage === 'profile' ? 'active' : '' ?>">
            <span class="nav-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="sidebar-icon"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg></span>
            <span>Profil</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="user-avatar user-avatar-customer"><?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?></div>
            <div class="user-info">
                <span class="user-name"><?= sanitize($user['name'] ?? 'User') ?></span>
                <span class="user-role">Pelanggan</span>
            </div>
        </div>
        <a href="<?= BASE_URL ?>/public/login.php?logout=1" class="nav-link logout-link">
            <span class="nav-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="sidebar-icon"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg></span>
            <span>Keluar</span>
        </a>
    </div>
</aside>

<!-- Mobile overlay -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<!-- Mobile toggle button -->
<button class="sidebar-toggle" id="sidebarToggle" onclick="toggleSidebar()">
    <span></span>
    <span></span>
    <span></span>
</button>
