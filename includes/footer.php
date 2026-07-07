<?php
/**
 * Footer Template — MIM Laundry
 */
$isPublic = $isPublic ?? false;
?>

<?php if ($isPublic): ?>
<footer class="public-footer">
    <div class="footer-container">
        <div class="footer-grid">
            <div class="footer-col">
                <h3>MIM Laundry</h3>
                <p>Layanan laundry profesional dan terpercaya. Kami menjaga pakaian Anda dengan penuh perhatian.</p>
            </div>
            <div class="footer-col">
                <h4>Layanan</h4>
                <ul>
                    <li>Cuci Biasa</li>
                    <li>Cuci Setrika</li>
                    <li>Express</li>
                    <li>Dry Clean</li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Kontak</h4>
                <ul>
                    <li><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;margin-right:6px;"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg> Jl. Laundry No. 1, Makassar</li>
                    <li><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;margin-right:6px;"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg> 081-234-567-890</li>
                    <li><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;margin-right:6px;"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg> info@mimlaundry.com</li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Jam Operasional</h4>
                <ul>
                    <li>Senin - Sabtu: 07:00 - 21:00</li>
                    <li>Minggu: 08:00 - 18:00</li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?= date('Y') ?> MIM Laundry. All rights reserved.</p>
        </div>
    </div>
</footer>
<?php else: ?>
<footer class="app-footer">
    <p>&copy; <?= date('Y') ?> MIM Laundry. All rights reserved.</p>
</footer>
<?php endif; ?>

<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
