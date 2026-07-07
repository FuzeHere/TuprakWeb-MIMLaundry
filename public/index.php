<?php
/**
 * Company Profile — MIM Laundry (Public Landing Page)
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// If already logged in, redirect to dashboard
if (isLoggedIn()) {
    $user = getCurrentUser();
    if ($user['role'] === 'admin') {
        header('Location: ' . BASE_URL . '/admin/');
    } else {
        header('Location: ' . BASE_URL . '/customer/');
    }
    exit;
}

$pageTitle = 'Layanan Laundry Terpercaya';
$isPublic = true;
include __DIR__ . '/../includes/header.php';
?>

<!-- Navbar -->
<nav class="navbar" id="navbar">
    <div class="nav-container">
        <a href="#" class="nav-brand">
            <img src="<?= BASE_URL ?>/assets/img/logo.jpg" alt="MIM Laundry">
            <span>MIM Laundry</span>
        </a>
        <ul class="nav-links" id="navLinks">
            <li><a href="#layanan">Layanan</a></li>
            <li><a href="#keunggulan">Keunggulan</a></li>
            <li><a href="#testimoni">Testimoni</a></li>
            <li><a href="#kontak">Kontak</a></li>
            <li><a href="<?= BASE_URL ?>/public/login.php" class="nav-btn">Masuk</a></li>
        </ul>
        <button class="nav-mobile-toggle" id="navToggle" onclick="toggleNav()">
            <span></span><span></span><span></span>
        </button>
    </div>
</nav>

<!-- Hero Section -->
<section class="hero">
    <div class="hero-container">
        <div class="hero-content">
            <div class="hero-badge">Laundry Profesional #1</div>
            <h1>Cucian Bersih, <span>Hidup Lebih</span> Nyaman</h1>
            <p>MIM Laundry hadir untuk memastikan pakaian Anda selalu bersih, wangi, dan terawat. Track cucian secara real-time dan nikmati layanan laundry terbaik.</p>
            <div class="hero-buttons">
                <a href="<?= BASE_URL ?>/public/register.php" class="hero-btn-primary">Daftar Gratis</a>
                <a href="#layanan" class="hero-btn-secondary">Lihat Layanan →</a>
            </div>
        </div>
        <div class="hero-visual">
            <div class="hero-card">
                <div class="hero-stats">
                    <div class="hero-stat">
                        <div class="hero-stat-value">500+</div>
                        <div class="hero-stat-label">Pelanggan Puas</div>
                    </div>
                    <div class="hero-stat">
                        <div class="hero-stat-value">5K+</div>
                        <div class="hero-stat-label">Pesanan Selesai</div>
                    </div>
                    <div class="hero-stat">
                        <div class="hero-stat-value">4.9</div>
                        <div class="hero-stat-label">Rating</div>
                    </div>
                    <div class="hero-stat">
                        <div class="hero-stat-value">3+</div>
                        <div class="hero-stat-label">Tahun Pengalaman</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Services Section -->
<section class="section" id="layanan">
    <div class="section-header">
        <span class="section-label">Layanan Kami</span>
        <h2>Pilihan Layanan Laundry Terbaik</h2>
        <p>Kami menyediakan berbagai layanan laundry untuk memenuhi kebutuhan Anda, dari cuci harian hingga perawatan premium.</p>
    </div>
    <div class="services-grid">
        <div class="service-card">
            <div class="service-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.38 3.46L16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.85 5.68a2 2 0 0 0 2 1.71h2.1a2 2 0 0 1 2 2v6.23A1.7 1.7 0 0 0 11 23h2a1.7 1.7 0 0 0 1.7-1.7v-6.23a2 2 0 0 1 2-2h2.1a2 2 0 0 0 2-1.71l.85-5.68a2 2 0 0 0-1.34-2.23z"></path></svg></div>
            <h3>Cuci Biasa</h3>
            <p>Layanan cuci standar dengan deterjen berkualitas. Cocok untuk pakaian sehari-hari.</p>
            <div class="service-price">Rp 7.000 <span>/kg</span></div>
        </div>
        <div class="service-card">
            <div class="service-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a3 3 0 0 0-3 3h6a3 3 0 0 0-3-3zM2 17l10-8 10 8a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1z"/></svg></div>
            <h3>Cuci Setrika</h3>
            <p>Cuci bersih dan setrika rapi. Pakaian siap pakai langsung tanpa repot.</p>
            <div class="service-price">Rp 10.000 <span>/kg</span></div>
        </div>
        <div class="service-card">
            <div class="service-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg></div>
            <h3>Express</h3>
            <p>Layanan kilat selesai dalam 1 hari. Prioritas utama pengerjaan untuk Anda.</p>
            <div class="service-price">Rp 15.000 <span>/kg</span></div>
        </div>
        <div class="service-card">
            <div class="service-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg></div>
            <h3>Dry Clean</h3>
            <p>Perawatan khusus untuk jas, gaun, dan bahan sensitif dengan teknologi modern.</p>
            <div class="service-price">Rp 25.000 <span>/kg</span></div>
        </div>
        <div class="service-card">
            <div class="service-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18v-2a6 6 0 0 0-6-6H9a6 6 0 0 0-6 6v2zM12 3v10M8 7h8"/></svg></div>
            <h3>Cuci Sepatu</h3>
            <p>Layanan cuci sepatu menyeluruh termasuk sol dan bagian dalam sepatu.</p>
            <div class="service-price">Rp 30.000 <span>/pasang</span></div>
        </div>
    </div>
</section>

<!-- Why Us Section -->
<section class="why-section" id="keunggulan">
    <div class="section-header">
        <span class="section-label">Mengapa MIM Laundry?</span>
        <h2>Keunggulan Layanan Kami</h2>
        <p>Kami memberikan pelayanan terbaik dengan standar kualitas tinggi untuk kepuasan Anda.</p>
    </div>
    <div class="why-grid">
        <div class="why-card">
            <div class="why-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"></path></svg></div>
            <h3>Bersih & Wangi</h3>
            <p>Menggunakan deterjen premium dan pewangi berkualitas untuk hasil cucian yang sempurna.</p>
        </div>
        <div class="why-card">
            <div class="why-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4.5 16.5c-1.5 1.25-2.5 3.5-2.5 3.5s2.25-1 3.5-2.5M12 5l-8 8v3l5-2 5 5 2-5h3l8-8zM19 9l-4-4"/></svg></div>
            <h3>Cepat & Tepat Waktu</h3>
            <p>Pesanan dikerjakan sesuai estimasi. Layanan express tersedia untuk kebutuhan mendesak.</p>
        </div>
        <div class="why-card">
            <div class="why-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="2" ry="2"></rect><line x1="12" y1="18" x2="12.01" y2="18"></line></svg></div>
            <h3>Tracking Real-Time</h3>
            <p>Pantau status cucian Anda kapan saja melalui portal pelanggan kami yang mudah digunakan.</p>
        </div>
        <div class="why-card">
            <div class="why-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg></div>
            <h3>Harga Terjangkau</h3>
            <p>Kualitas premium dengan harga yang ramah di kantong. Tanpa biaya tersembunyi.</p>
        </div>
        <div class="why-card">
            <div class="why-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg></div>
            <h3>Aman & Terpercaya</h3>
            <p>Pakaian Anda dijaga dengan penuh tanggung jawab. Garansi ganti rugi jika terjadi kerusakan.</p>
        </div>
        <div class="why-card">
            <div class="why-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 3.5 1 8.2a7 7 0 0 1-9 9.8z"/><path d="M19 2L11 20"/></svg></div>
            <h3>Ramah Lingkungan</h3>
            <p>Produk pembersih biodegradable dan proses hemat air untuk keberlanjutan lingkungan.</p>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section class="section" id="testimoni">
    <div class="section-header">
        <span class="section-label">Testimoni</span>
        <h2>Apa Kata Pelanggan Kami?</h2>
        <p>Kepuasan pelanggan adalah prioritas utama kami. Berikut pengalaman mereka bersama MIM Laundry.</p>
    </div>
    <div class="testimonial-grid">
        <div class="testimonial-card">
            <div class="testimonial-stars">★★★★★</div>
            <p class="testimonial-text">"Hasilnya selalu bersih dan wangi. Fitur tracking sangat membantu, saya bisa tahu kapan cucian saya selesai. Recommended banget!"</p>
            <div class="testimonial-author">
                <div class="testimonial-avatar">A</div>
                <div>
                    <div class="testimonial-name">Ahmad Rizki</div>
                    <div class="testimonial-role">Pelanggan Setia</div>
                </div>
            </div>
        </div>
        <div class="testimonial-card">
            <div class="testimonial-stars">★★★★★</div>
            <p class="testimonial-text">"Layanan express-nya luar biasa! Pagi antar, sore sudah bisa diambil. Kualitas cuciannya juga sangat baik. Top!"</p>
            <div class="testimonial-author">
                <div class="testimonial-avatar">S</div>
                <div>
                    <div class="testimonial-name">Siti Nurhaliza</div>
                    <div class="testimonial-role">Pelanggan Reguler</div>
                </div>
            </div>
        </div>
        <div class="testimonial-card">
            <div class="testimonial-stars">★★★★★</div>
            <p class="testimonial-text">"Dry clean untuk jas saya hasilnya sempurna. Harga juga reasonable untuk kualitas yang diberikan. Sangat puas!"</p>
            <div class="testimonial-author">
                <div class="testimonial-avatar">B</div>
                <div>
                    <div class="testimonial-name">Budi Santoso</div>
                    <div class="testimonial-role">Profesional</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Contact Section -->
<section class="section" id="kontak" style="background: var(--bg-gradient-soft); padding: 80px 24px; max-width: 100%;">
    <div style="max-width: 1200px; margin: 0 auto;">
        <div class="section-header">
            <span class="section-label">Hubungi Kami</span>
            <h2>Informasi Kontak</h2>
            <p>Jangan ragu untuk menghubungi kami jika ada pertanyaan atau ingin menggunakan layanan kami.</p>
        </div>
        <div class="contact-grid">
            <div class="contact-card">
                <div class="contact-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom:8px;"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg></div>
                <h3>Alamat</h3>
                <p>Jl. Laundry No. 1<br>Makassar, Indonesia</p>
            </div>
            <div class="contact-card">
                <div class="contact-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom:8px;"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg></div>
                <h3>Telepon</h3>
                <p>081-234-567-890<br>Senin - Sabtu, 07:00 - 21:00</p>
            </div>
            <div class="contact-card">
                <div class="contact-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom:8px;"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg></div>
                <h3>Email</h3>
                <p>info@mimlaundry.com<br>Respon dalam 24 jam</p>
            </div>
            <div class="contact-card">
                <div class="contact-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom:8px;"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg></div>
                <h3>Jam Operasional</h3>
                <p>Senin - Sabtu: 07:00 - 21:00<br>Minggu: 08:00 - 18:00</p>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="cta-section">
    <h2>Siap Menikmati Layanan Kami?</h2>
    <p>Daftar sekarang dan nikmati kemudahan laundry dengan tracking real-time.</p>
    <div class="hero-buttons" style="justify-content: center;">
        <a href="<?= BASE_URL ?>/public/register.php" class="hero-btn-primary">Daftar Sekarang</a>
        <a href="<?= BASE_URL ?>/public/login.php" class="hero-btn-secondary">Masuk →</a>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
