<?php
/**
 * Toast Notification & Confirmation Modal Component
 * Modul Penggajian SD Mentari Islamic School (SDMIS)
 * Menyediakan floating toast modern (auto-dismiss 3.2 detik) & konfirmasi hapus interaktif (tanpa dialog browser)
 */

$this->load->view('templates/toast_notif');
?>

<style>
/* Pastikan Modal Konfirmasi selalu di paling atas dan tombolnya 100% clickable */
#modalConfirmDeleteGaji {
  z-index: 99999 !important;
}
#modalConfirmDeleteGaji .modal-dialog {
  z-index: 100000 !important;
  pointer-events: auto !important;
}
#modalConfirmDeleteGaji .modal-content {
  pointer-events: auto !important;
  position: relative;
  z-index: 100001 !important;
}
#modalConfirmDeleteGaji .btn {
  pointer-events: auto !important;
  cursor: pointer !important;
  position: relative;
  z-index: 100002 !important;
}
.modal-backdrop.gaji-confirm-backdrop {
  z-index: 99998 !important;
}
</style>

<!-- MODAL KONFIRMASI HAPUS INTERAKTIF (MENGGANTIKAN DIALOG BROWSER LOCALHOST SAYS) -->
<div class="modal fade" id="modalConfirmDeleteGaji" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content shadow-lg border-0" style="border-radius: 16px; overflow: hidden;">
      <div class="modal-body text-center p-4">
        <div id="modalConfirmIconWrap" class="avatar avatar-xl bg-label-danger mx-auto mb-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
          <i id="modalConfirmIcon" class="ti ti-trash fs-1 text-danger"></i>
        </div>
        <h5 class="fw-bold mb-2 text-dark" id="modalConfirmDeleteTitle">Konfirmasi Hapus</h5>
        <p class="text-muted small mb-4" id="modalConfirmDeleteText">Apakah Anda yakin ingin menghapus data ini?</p>
        <div class="d-flex justify-content-center gap-2">
          <button type="button" class="btn btn-label-secondary px-3 rounded-pill" data-bs-dismiss="modal">
            Batal
          </button>
          <a href="#" id="modalConfirmDeleteBtn" class="btn btn-danger px-4 rounded-pill shadow-sm">
            <i class="ti ti-trash me-1"></i> Ya, Hapus
          </a>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  var modalEl = document.getElementById('modalConfirmDeleteGaji');

  // Pindahkan modal langsung ke <body> agar sejajar dengan .modal-backdrop
  // Ini mencegah modal terjebak di dalam stacking context .container-xxl / .layout-page
  if (modalEl && modalEl.parentNode !== document.body) {
    document.body.appendChild(modalEl);
  }

  // Atur z-index backdrop saat modal ditampilkan
  if (modalEl) {
    modalEl.addEventListener('show.bs.modal', function() {
      setTimeout(function() {
        var backdrops = document.querySelectorAll('.modal-backdrop');
        if (backdrops.length > 0) {
          var latestBackdrop = backdrops[backdrops.length - 1];
          latestBackdrop.style.zIndex = '99998';
          latestBackdrop.classList.add('gaji-confirm-backdrop');
        }
      }, 15);
    });
  }

  // Event listener tombol konfirmasi "Ya, Hapus" / Action
  var confirmBtn = document.getElementById('modalConfirmDeleteBtn');
  if (confirmBtn) {
    confirmBtn.addEventListener('click', function(e) {
      e.preventDefault();
      var targetUrl = this.getAttribute('data-href') || this.getAttribute('href');
      if (targetUrl && targetUrl !== '#' && targetUrl !== '') {
        window.location.href = targetUrl;
      }
    });
  }

  // Delegate event click untuk semua tombol yang memiliki class .btn-confirm-delete
  document.body.addEventListener('click', function(e) {
    var target = e.target.closest('.btn-confirm-delete');
    if (target) {
      e.preventDefault();
      e.stopPropagation();

      var url = target.getAttribute('data-url') || target.getAttribute('href');
      var title = target.getAttribute('data-title') || 'Konfirmasi Hapus';
      var text = target.getAttribute('data-text') || 'Apakah Anda yakin ingin menghapus data ini?';
      var variant = target.getAttribute('data-variant') || 'danger';
      var icon = target.getAttribute('data-icon') || 'ti-trash';
      var btnText = target.getAttribute('data-btn-text') || 'Ya, Hapus';

      document.getElementById('modalConfirmDeleteTitle').textContent = title;
      document.getElementById('modalConfirmDeleteText').innerHTML = text;

      var iconWrap = document.getElementById('modalConfirmIconWrap');
      var iconEl = document.getElementById('modalConfirmIcon');
      if (iconWrap && iconEl) {
        iconWrap.className = 'avatar avatar-xl bg-label-' + variant + ' mx-auto mb-3 rounded-circle d-flex align-items-center justify-content-center';
        iconEl.className = 'ti ' + icon + ' fs-1 text-' + variant;
      }

      var btnHapus = document.getElementById('modalConfirmDeleteBtn');
      btnHapus.className = 'btn btn-' + variant + ' px-4 rounded-pill shadow-sm';
      btnHapus.innerHTML = '<i class="ti ' + icon + ' me-1"></i> ' + btnText;
      btnHapus.setAttribute('href', url);
      btnHapus.setAttribute('data-href', url);

      if (modalEl) {
        var bsModal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl, {
          backdrop: true,
          keyboard: true,
          focus: true
        });
        bsModal.show();
      }
    }
  });
});
</script>
