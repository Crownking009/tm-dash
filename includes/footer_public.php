<?php // Public Footer ?>
<footer class="site-footer">
  <div class="footer-top">
    <div class="container">
      <div class="footer-grid">
        <div class="footer-brand">
          <a href="<?= SITE_URL ?>/" class="footer-logo">🍛 <strong>TM<span>-Dash</span></strong></a>
          <p>The fastest way to order food from your favourite restaurants in Ogun State, Nigeria.</p>
          <div class="footer-social">
            <a href="<?= getSetting('facebook_url') ?: '#' ?>" aria-label="Facebook">📘</a>
            <a href="<?= getSetting('instagram_url') ?: '#' ?>" aria-label="Instagram">📸</a>
            <a href="<?= getSetting('twitter_url') ?: '#' ?>" aria-label="Twitter">🐦</a>
            <a href="https://wa.me/<?= preg_replace('/\D/','',$sitPhone=getSetting('whatsapp_number')?:'') ?>" aria-label="WhatsApp">💬</a>
          </div>
        </div>
        <div class="footer-links">
          <h4>Company</h4>
          <ul>
            <li><a href="<?= SITE_URL ?>/public/about.php">About Us</a></li>
            <li><a href="<?= SITE_URL ?>/public/contact.php">Contact</a></li>
            <li><a href="<?= SITE_URL ?>/public/careers.php">Careers</a></li>
            <li><a href="<?= SITE_URL ?>/public/blog.php">Blog</a></li>
          </ul>
        </div>
        <div class="footer-links">
          <h4>For Restaurants</h4>
          <ul>
            <li><a href="<?= SITE_URL ?>/vendor/register.php">Partner With Us</a></li>
            <li><a href="<?= SITE_URL ?>/vendor/login.php">Restaurant Login</a></li>
            <li><a href="<?= SITE_URL ?>/public/faq.php">FAQ</a></li>
          </ul>
        </div>
        <div class="footer-links">
          <h4>Legal</h4>
          <ul>
            <li><a href="<?= SITE_URL ?>/public/terms.php">Terms of Service</a></li>
            <li><a href="<?= SITE_URL ?>/public/privacy.php">Privacy Policy</a></li>
            <li><a href="<?= SITE_URL ?>/public/refund.php">Refund Policy</a></li>
          </ul>
        </div>
        <div class="footer-contact">
          <h4>Contact Us</h4>
          <p>📧 <?= getSetting('site_email') ?: 'admin@tm-dash.com' ?></p>
          <p>📞 <?= getSetting('site_phone') ?: '+234 000 000 0000' ?></p>
          <p>📍 Ogun State, Nigeria</p>
          <div style="margin-top:16px">
            <p style="font-size:13px;color:var(--gray-500);margin-bottom:8px">We deliver across all of Ogun State</p>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="footer-bottom">
    <div class="container">
      <p>&copy; <?= date('Y') ?> TM-Dash. All rights reserved. Made with ❤️ in Ogun State.</p>
      <div class="payment-icons">
        <span>💳 Paystack</span>
        <span>🏦 Bank Transfer</span>
      </div>
    </div>
  </div>
</footer>

<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>

<style>
.site-footer { background: var(--dark); color: rgba(255,255,255,0.7); margin-top: auto; }
.footer-top { padding: 60px 0 40px; }
.footer-grid { display: grid; grid-template-columns: 2fr 1fr 1fr 1fr 1.5fr; gap: 40px; }
.footer-brand .footer-logo { font-family: var(--font-display); font-size: 1.4rem; color: var(--white); text-decoration: none; display: inline-flex; align-items: center; gap: 8px; margin-bottom: 16px; }
.footer-brand .footer-logo span { color: var(--orange); }
.footer-brand p { font-size: 14px; line-height: 1.7; max-width: 240px; }
.footer-social { display: flex; gap: 10px; margin-top: 20px; }
.footer-social a { width: 38px; height: 38px; background: rgba(255,255,255,0.08); border-radius: var(--radius-sm); display: flex; align-items: center; justify-content: center; font-size: 16px; text-decoration: none; transition: var(--transition); }
.footer-social a:hover { background: var(--orange); }
.footer-links h4, .footer-contact h4 { color: var(--white); font-size: 14px; font-weight: 700; margin-bottom: 16px; text-transform: uppercase; letter-spacing: 0.06em; }
.footer-links ul { list-style: none; }
.footer-links ul li { margin-bottom: 10px; }
.footer-links ul li a { color: rgba(255,255,255,0.65); font-size: 14px; text-decoration: none; transition: var(--transition); }
.footer-links ul li a:hover { color: var(--orange); }
.footer-contact p { font-size: 14px; margin-bottom: 10px; }
.footer-bottom { border-top: 1px solid rgba(255,255,255,0.1); padding: 20px 0; }
.footer-bottom .container { display: flex; align-items: center; justify-content: space-between; }
.footer-bottom p { font-size: 13px; }
.payment-icons { display: flex; gap: 12px; }
.payment-icons span { font-size: 12px; background: rgba(255,255,255,0.08); padding: 4px 10px; border-radius: 100px; }
@media(max-width:1024px) { .footer-grid { grid-template-columns: repeat(3,1fr); } .footer-brand { grid-column: 1/-1; } }
@media(max-width:600px) { .footer-grid { grid-template-columns: repeat(2,1fr); } .footer-bottom .container { flex-direction: column; gap: 12px; text-align: center; } }
</style>
