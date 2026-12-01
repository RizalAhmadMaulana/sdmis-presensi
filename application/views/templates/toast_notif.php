<?php
/**
 * Shared Floating Toast Notification Component (Auto-Dismiss 3.2 detik)
 * Digunakan di Modul Penggajian & Modul Karyawan agar notifikasi tampil bersih lalu hilang otomatis.
 */

$toast = $this->session->flashdata('gaji_toast');
$legacy_msg = $this->session->flashdata('message');

// Langsung bersihkan flashdata & userdata agar TIDAK PERNAH muncul lagi di halaman/menu lain
$this->session->unset_userdata(['gaji_toast', 'message']);
$this->session->unmark_flash(['gaji_toast', 'message']);

$toast_type = '';
$toast_text = '';

if (!empty($toast) && is_array($toast)) {
    $toast_type = $toast['type'] ?? 'success';
    $toast_text = $toast['message'] ?? '';
} elseif (!empty($legacy_msg)) {
    if (strpos($legacy_msg, 'alert-danger') !== false) {
        $toast_type = 'danger';
    } elseif (strpos($legacy_msg, 'alert-warning') !== false) {
        $toast_type = 'warning';
    } else {
        $toast_type = 'success';
    }
    $toast_text = trim(strip_tags($legacy_msg));
    $toast_text = str_replace(["\r", "\n"], ' ', $toast_text);
    $toast_text = preg_replace('/\s+/', ' ', $toast_text);
}
?>

<style>
.gaji-toast-container {
  position: fixed;
  top: 24px;
  left: 50%;
  transform: translateX(-50%);
  z-index: 999999;
  pointer-events: none;
  max-width: calc(100vw - 24px);
}
.gaji-toast-pill {
  display: inline-flex;
  align-items: center;
  gap: 12px;
  background-color: #1e293b;
  color: #ffffff;
  padding: 10px 18px 10px 20px;
  border-radius: 50px;
  font-size: 14px;
  font-weight: 600;
  box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.35), 0 8px 10px -6px rgba(0, 0, 0, 0.25);
  border: 1px solid rgba(255, 255, 255, 0.15);
  animation: gajiToastSlideIn 0.35s cubic-bezier(0.16, 1, 0.3, 1) forwards;
  pointer-events: auto;
  max-width: 100%;
}
.gaji-toast-icon {
  width: 26px;
  height: 26px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 15px;
  flex-shrink: 0;
}
.gaji-toast-text {
  line-height: 1.35;
}
.gaji-toast-close {
  background: transparent;
  border: none;
  color: rgba(255, 255, 255, 0.65);
  cursor: pointer;
  padding: 0 2px;
  font-size: 16px;
  line-height: 1;
  flex-shrink: 0;
}
.gaji-toast-close:hover {
  color: #ffffff;
}
.gaji-toast-pill.success .gaji-toast-icon {
  background-color: #10b981;
  color: #ffffff;
}
.gaji-toast-pill.danger .gaji-toast-icon {
  background-color: #ef4444;
  color: #ffffff;
}
.gaji-toast-pill.warning .gaji-toast-icon {
  background-color: #f59e0b;
  color: #ffffff;
}
@media (max-width: 576px) {
  .gaji-toast-pill {
    border-radius: 16px;
    font-size: 13px;
    padding: 10px 14px;
  }
}
@keyframes gajiToastSlideIn {
  from {
    opacity: 0;
    transform: translateY(-20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}
@keyframes gajiToastSlideOut {
  from {
    opacity: 1;
    transform: translateY(0);
  }
  to {
    opacity: 0;
    transform: translateY(-20px);
  }
}
</style>

<?php if (!empty($toast_text)) : ?>
<div class="gaji-toast-container" id="gajiToastBox">
  <div class="gaji-toast-pill <?=htmlspecialchars($toast_type);?>">
    <div class="gaji-toast-icon">
      <?php if ($toast_type === 'success') { ?>
        <i class="ti ti-check"></i>
      <?php } elseif ($toast_type === 'danger') { ?>
        <i class="ti ti-x"></i>
      <?php } else { ?>
        <i class="ti ti-alert-circle"></i>
      <?php } ?>
    </div>
    <div class="gaji-toast-text">
      <?=htmlspecialchars($toast_text);?>
    </div>
    <button type="button" class="gaji-toast-close" id="gajiToastCloseBtn" aria-label="Tutup">&times;</button>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  var box = document.getElementById('gajiToastBox');
  if (!box) return;
  if (box.parentNode !== document.body) {
    document.body.appendChild(box);
  }
  var dismissed = false;
  function dismissToast() {
    if (dismissed) return;
    dismissed = true;
    var pill = box.querySelector('.gaji-toast-pill');
    if (pill) {
      pill.style.animation = 'gajiToastSlideOut 0.4s ease forwards';
    }
    setTimeout(function() {
      if (box && box.parentNode) box.parentNode.removeChild(box);
    }, 400);
  }
  var closeBtn = document.getElementById('gajiToastCloseBtn');
  if (closeBtn) {
    closeBtn.addEventListener('click', dismissToast);
  }
  setTimeout(dismissToast, 3200);
});
</script>
<?php endif; ?>
