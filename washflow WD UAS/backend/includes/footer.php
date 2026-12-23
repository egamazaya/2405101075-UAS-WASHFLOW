<?php
/**
 * WashFlow - Footer Layout Component
 */
?>
        </main><!-- /#main-content -->

        <footer class="bg-white border-top py-3 px-4 mt-auto">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 text-muted small">
                <div>
                    <strong>WashFlow</strong> &copy; <?= date('Y') ?> — Sistem Manajemen Cuci Kendaraan Modern.
                </div>
                <div>
                    <span>Versi <?= APP_VERSION ?></span> • <span>Fast, Clean & Automated</span>
                </div>
            </div>
        </footer>
    </div><!-- /#content-wrapper -->
</div><!-- /#wrapper -->

<!-- Bootstrap 5 Bundle JS (Includes Popper) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- WashFlow Custom JS -->
<script src="<?= BASE_URL ?>assets/js/main.js"></script>
</body>
</html>
