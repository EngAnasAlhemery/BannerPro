<?php

// Prevent unauthorized access to the shared footer.
require_once __DIR__ . '/auth.php';

requireAdmin();

?>

            </main>

            <!-- Shared administration footer -->
            <footer class="admin-footer">

                <div class="admin-footer-left">

                    <span>
                        &copy; <?= date('Y') ?> BannerPro.
                        All rights reserved.
                    </span>

                </div>

                <div class="admin-footer-right">

                    <span class="footer-status">

                        <span class="footer-status-dot"></span>

                        Admin Portal

                    </span>

                    <span class="footer-version">
                        Version 1.0.0
                    </span>

                </div>

            </footer>

        </div>

    </div>

    <!-- Lucide icon library -->
    <script src="assets/js/lucide.min.js"></script>

    <!-- Shared administration JavaScript -->
    <script src="assets/js/admin.js"></script>

    <!-- Initialize Lucide icons -->
    <script>

        if (typeof lucide !== "undefined") {

            lucide.createIcons();

        }

    </script>

</body>

</html>
