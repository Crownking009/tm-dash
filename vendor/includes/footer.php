    </div><!-- .dash-content -->
  </div><!-- .dash-main -->
</div><!-- .dash-layout -->

<div id="toast-container"></div>
<audio id="order-sound" preload="auto">
  <source src="<?= SITE_URL ?>/assets/sounds/new-order.mp3" type="audio/mpeg">
</audio>

<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
<script>
// Mobile sidebar
const sidebarToggle = document.getElementById('sidebar-toggle');
if (sidebarToggle) {
  sidebarToggle.style.display = 'flex';
  document.getElementById('dash-sidebar').addEventListener('click', function(e) {
    if (window.innerWidth <= 1024 && e.target === this) {
      document.getElementById('dash-layout').classList.remove('sidebar-open');
    }
  });
}

// Notifications dropdown
function toggleNotifications() {
  const d = document.getElementById('notif-dropdown');
  d.style.display = d.style.display === 'none' ? 'block' : 'none';
}
document.addEventListener('click', function(e) {
  if (!document.getElementById('notif-btn')?.contains(e.target)) {
    document.getElementById('notif-dropdown').style.display = 'none';
  }
});

// Poll for new orders
pollNewOrders(function(orders) {
  document.getElementById('new-order-badge').style.display = 'flex';
  showToast('🔔 New order received!', 'success', 6000);
});
</script>
</body>
</html>
