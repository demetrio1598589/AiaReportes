<head>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<footer class="app-footer">
    <div class="footer-inner">
        <div class="footer-grid">
            <div class="footer-item footer-logo">
                <img src="<?= (defined('BASE_PATH') ? BASE_PATH : '') ?>public/img/logoByN.png" alt="Logo empresa"
                    class="footer-logo-img" loading="lazy">
                <!-- <p>AIA INGENIEROS</p> -->
            </div>

            <div class="footer-item footer-social">
                <h4>Síguenos</h4>
                <div class="social-icons" id="socialIcons">
                    <a href="https://www.facebook.com/people/AIA-Consultores-y-Constructores/61580107301241/#"
                        target="_blank" rel="noopener" data-network="Facebook" aria-label="Facebook"
                        class="social-link">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                    <a href="https://www.tiktok.com/@aiaingenieros" target="_blank" rel="noopener" data-network="TikTok"
                        aria-label="TikTok" class="social-link">
                        <i class="fab fa-tiktok"></i>
                    </a>
                    <a href="https://wa.me/924774733" target="_blank" rel="noopener" data-network="WhatsApp"
                        aria-label="WhatsApp" class="social-link">
                        <i class="fab fa-whatsapp"></i>
                    </a>
                </div>
            </div>

            <div class="footer-item footer-slogan">
                <p>“Más compromiso, más puntualidad, más productividad.”</p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>© <?= date('Y') ?> AIA Ingenieros. Todos los derechos reservados.</p>
        </div>
</footer>
