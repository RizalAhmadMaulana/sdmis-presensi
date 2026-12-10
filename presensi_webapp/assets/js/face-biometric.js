/**
 * Face Biometric System - SD Mentari Islamic School (TemanMIS)
 * Multi-Angle Guided Scanner & Attendance Verification Bridge
 * Dynamically handles Localhost vs Production (Hostinger)
 */
(function(window) {
  'use strict';

  // 1. Dynamic API Base URL (Localhost, LAN IP, Staging mentariku.org, & Production sdmis.sch.id)
  function getDynamicApiBase() {
    const host = window.location.hostname || '';
    const path = window.location.pathname || '/';
    const pwIdx = path.indexOf('/presensi_webapp/');
    const sdmisIdx = path.indexOf('/sdmis/');
    const detectedPrefix = pwIdx !== -1
      ? path.substring(0, pwIdx + 1)
      : (sdmisIdx !== -1 ? path.substring(0, sdmisIdx + 7) : '/mis_dev/sdmis/');

    const isLocal = host === 'localhost' || host === '127.0.0.1' ||
      host.startsWith('192.168.') || host.startsWith('10.') || host.startsWith('172.');
    if (isLocal) {
      return window.location.origin + detectedPrefix + 'api/';
    }

    // Jika dibuka dari subdomain portal guru (misal: presensi.administrasi.mentariku.org atau presensi.sdmis.sch.id),
    // arahkan API ke domain utama backend-nya (administrasi.mentariku.org / sdmis.sch.id).
    if (/^presensi\./i.test(host)) {
      return window.location.protocol + '//' + host.replace(/^presensi\./i, '') + '/api/';
    }

    // Fallback jika dibuka langsung via subfolder host utama (misal: https://administrasi.mentariku.org/presensi_webapp/)
    const prodPrefix = pwIdx !== -1
      ? path.substring(0, pwIdx + 1)
      : (sdmisIdx !== -1 ? path.substring(0, sdmisIdx + 7) : '/');
    return window.location.origin + prodPrefix + 'api/';
  }
  const API_BASE = getDynamicApiBase();
  const MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api/model/';

  // 2. Global State
  const state = {
    isModelsLoaded: false,
    currentUser: null,
    biometricStatus: null, // { is_registered, is_verified, foto_sample }
    isLoadingStatus: false,
    statusError: null,
    lastStatusFetchAt: 0,
    activeStream: null,
    currentStepIndex: 0,
    isSubmitting: false,
    baseline: { yawRatio: 0.5, pitchRatio: 0.72 },
    lastAttendanceVerification: null,
    capturedData: {
      front: null,
      right: null,
      left: null,
      up: null,
      down: null,
      foto_sample: null
    },
    steps: [
      { id: 'front', label: 'Depan', hint: '🙂 Lurus ke Kamera', title: '1/5 • Hadap Lurus ke Depan', desc: 'Posisikan wajah di tengah oval dan tatap lurus kamera' },
      { id: 'right', label: 'Kanan', hint: '➡️ Tengok Kanan', title: '2/5 • Tengok Sedikit ke Kanan', desc: 'Putar wajah perlahan ke kanan (atau tekan Ambil Manual)' },
      { id: 'left', label: 'Kiri', hint: '⬅️ Tengok Kiri', title: '3/5 • Tengok Sedikit ke Kiri', desc: 'Putar wajah perlahan ke kiri (atau tekan Ambil Manual)' },
      { id: 'up', label: 'Atas', hint: '⬆️ Angkat Dagu', title: '4/5 • Angkat Dagu Sedikit', desc: 'Arahkan dagu sedikit ke atas sambil tetap menghadap kamera' },
      { id: 'down', label: 'Bawah', hint: '⬇️ Tunduk Bawah', title: '5/5 • Tundukkan Kepala Sedikit', desc: 'Tundukkan kepala sedikit ke bawah untuk melengkapi scan' }
    ]
  };

  async function fetchWithTimeout(url, options = {}, timeoutMs = 20000) {
    const controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
    const timer = controller ? setTimeout(() => controller.abort(), timeoutMs) : null;
    try {
      const opts = controller ? { ...options, signal: controller.signal } : options;
      return await fetch(url, opts);
    } catch (err) {
      if (err && err.name === 'AbortError') {
        throw new Error('Koneksi ke server timeout (terlalu lama). Periksa jaringan internet Anda.');
      }
      throw err;
    } finally {
      if (timer) clearTimeout(timer);
    }
  }

  // 3. Audio Chime (Web Audio API Synthesizer)
  function playTone(freq = 880, duration = 0.15) {
    try {
      const AudioCtx = window.AudioContext || window.webkitAudioContext;
      if (!AudioCtx) return;
      const ctx = new AudioCtx();
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.type = 'sine';
      osc.frequency.setValueAtTime(freq, ctx.currentTime);
      gain.gain.setValueAtTime(0.2, ctx.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + duration);
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start();
      osc.stop(ctx.currentTime + duration);
      setTimeout(() => ctx.close(), (duration * 1000) + 100);
    } catch (e) {
      console.warn('Audio chime error:', e);
    }
  }

  // 3b. Custom Floating Toast Notification (Auto-Dismissing Modern Pop-up)
  function showToast(title, message, type = 'success', duration = 4500) {
    let container = document.getElementById('face-toast-container');
    if (!container) {
      container = document.createElement('div');
      container.id = 'face-toast-container';
      container.className = 'face-toast-container';
      document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = `face-toast-card ${type}`;

    let iconSvg = '';
    if (type === 'success') {
      iconSvg = `<div class="face-toast-icon success">
        <svg viewBox="0 0 24 24" width="22" height="22" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round">
          <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
          <polyline points="22 4 12 14.01 9 11.01"></polyline>
        </svg>
      </div>`;
    } else if (type === 'warning') {
      iconSvg = `<div class="face-toast-icon warning">
        <svg viewBox="0 0 24 24" width="22" height="22" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="12" cy="12" r="10"></circle>
          <line x1="12" y1="8" x2="12" y2="12"></line>
          <line x1="12" y1="16" x2="12.01" y2="16"></line>
        </svg>
      </div>`;
    } else {
      iconSvg = `<div class="face-toast-icon error">
        <svg viewBox="0 0 24 24" width="22" height="22" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="12" cy="12" r="10"></circle>
          <line x1="15" y1="9" x2="9" y2="15"></line>
          <line x1="9" y1="9" x2="15" y2="15"></line>
        </svg>
      </div>`;
    }

    toast.innerHTML = `
      ${iconSvg}
      <div class="face-toast-body">
        <div class="face-toast-title">${title}</div>
        <div class="face-toast-msg">${message}</div>
      </div>
      <button class="face-toast-close" type="button" aria-label="Tutup">✕</button>
      <div class="face-toast-progress" style="animation-duration: ${duration}ms;"></div>
    `;

    container.appendChild(toast);

    let isDismissed = false;
    const dismiss = () => {
      if (isDismissed) return;
      isDismissed = true;
      toast.classList.add('hide');
      setTimeout(() => {
        if (toast.parentNode) toast.parentNode.removeChild(toast);
      }, 350);
    };

    const closeBtn = toast.querySelector('.face-toast-close');
    if (closeBtn) closeBtn.onclick = (e) => { e.stopPropagation(); dismiss(); };

    setTimeout(dismiss, duration);
  }

  // 4. Model Loader
  async function loadFaceModels() {
    if (state.isModelsLoaded) return true;
    if (typeof faceapi === 'undefined') {
      console.error('FaceAPI script is not yet loaded.');
      return false;
    }
    try {
      console.log('Loading Face-API neural network models...');
      await Promise.all([
        faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
        faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL),
        faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL)
      ]);
      state.isModelsLoaded = true;
      console.log('Face-API models successfully loaded.');
      return true;
    } catch (err) {
      console.warn('Failed loading models from primary CDN, retrying...', err);
      try {
        await Promise.all([
          faceapi.nets.tinyFaceDetector.loadFromUri('https://raw.githubusercontent.com/vladmandic/face-api/master/model/'),
          faceapi.nets.faceLandmark68Net.loadFromUri('https://raw.githubusercontent.com/vladmandic/face-api/master/model/'),
          faceapi.nets.faceRecognitionNet.loadFromUri('https://raw.githubusercontent.com/vladmandic/face-api/master/model/')
        ]);
        state.isModelsLoaded = true;
        return true;
      } catch (e2) {
        console.error('All Face-API model load attempts failed:', e2);
        return false;
      }
    }
  }

  // 5. Auth / User Session Retriever
  async function getCurrentUser() {
    if (state.currentUser && state.currentUser.pegawai_id) {
      return state.currentUser;
    }

    // Try reading localStorage directly
    for (let i = 0; i < localStorage.length; i++) {
      const key = localStorage.key(i);
      if (key && key.includes('storage_auth')) {
        try {
          const val = JSON.parse(localStorage.getItem(key));
          if (val && val.pegawai_id) {
            state.currentUser = val;
            return val;
          }
        } catch (e) {}
      }
    }

    // Try IndexedDB _ionicstorage
    try {
      const req = indexedDB.open('_ionicstorage');
      await new Promise(resolve => {
        req.onsuccess = (e) => {
          const db = e.target.result;
          if (!db.objectStoreNames.contains('_ionickv')) return resolve();
          const tx = db.transaction('_ionickv', 'readonly');
          const store = tx.objectStore('_ionickv');
          const getReq = store.get('storage_auth');
          getReq.onsuccess = () => {
            if (getReq.result && getReq.result.pegawai_id) {
              state.currentUser = getReq.result;
            }
            resolve();
          };
          getReq.onerror = () => resolve();
        };
        req.onerror = () => resolve();
      });
    } catch (e) {}

    return state.currentUser;
  }

  // 6. Check Face Status from Backend
  async function fetchFaceStatus(userId) {
    if (!userId) return null;
    state.isLoadingStatus = true;
    state.statusError = null;
    state.lastStatusFetchAt = Date.now();
    updateUIStatus(state.biometricStatus);

    try {
      const res = await fetchWithTimeout(API_BASE + 'rest_post/face_status', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: userId })
      }, 15000);
      if (!res.ok) {
        throw new Error('HTTP ' + res.status);
      }
      const data = await res.json();
      state.isLoadingStatus = false;
      state.statusError = null;
      state.biometricStatus = data;
      updateUIStatus(data);
      return data;
    } catch (e) {
      console.warn('Error fetching face status:', e);
      state.isLoadingStatus = false;
      state.statusError = (e && e.message) ? e.message : 'Koneksi gagal';
      updateUIStatus(state.biometricStatus);
      return null;
    }
  }

  // 7. UI: Update Home Card and FAB
  function getOrInjectHomeCard() {
    let card = document.getElementById('face-id-home-card');

    const home = document.querySelector('app-home:not(.ion-page-hidden)') || document.querySelector('app-home');
    if (!home) {
      if (card) card.style.display = 'none';
      return null;
    }

    const contentCard = home.querySelector('.content-card');
    if (!contentCard) {
      if (card) card.style.display = 'none';
      return null;
    }

    if (!card) {
      card = document.createElement('div');
      card.id = 'face-id-home-card';
      card.className = 'face-id-home-card';
      card.style.display = 'none';
    }

    // Ensure card is strictly placed as the first child of .content-card so it pushes down alerts/buttons naturally
    if (card.parentElement !== contentCard || card !== contentCard.firstElementChild) {
      contentCard.insertBefore(card, contentCard.firstElementChild);
    }

    return card;
  }

  function updateUIStatus(statusData) {
    const homeCard = getOrInjectHomeCard();
    if (homeCard) {
      if (state.isLoadingStatus && !statusData) {
        homeCard.className = 'face-id-home-card loading';
        homeCard.innerHTML = `
          <div class="face-card-left">
            <div class="face-card-icon loading">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 16 14"></polyline>
              </svg>
            </div>
            <div class="face-card-info">
              <div class="face-card-title-row">
                <span class="face-card-title">Memeriksa Status Face ID</span>
                <span class="face-card-badge loading">Sinkron</span>
              </div>
              <div class="face-card-subtitle">Sedang mengecek data biometrik wajah Anda ke server...</div>
            </div>
          </div>
          <div class="face-card-actions">
            <button type="button" class="face-card-btn loading" onclick="window.FaceBiometric.openScanner()">
              <span>Buka Scanner</span>
            </button>
          </div>
        `;
        homeCard.style.display = 'flex';
      } else if (statusData && statusData.is_verified) {
        homeCard.className = 'face-id-home-card success';
        homeCard.innerHTML = `
          <div class="face-card-left">
            <div class="face-card-icon success">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                <polyline points="9 12 11 14 15 10"></polyline>
              </svg>
            </div>
            <div class="face-card-info">
              <div class="face-card-title-row">
                <span class="face-card-title">Face ID Aktif</span>
                <span class="face-card-badge success">Terverifikasi</span>
              </div>
              <div class="face-card-subtitle">Presensi siap dengan deteksi wajah otomatis</div>
            </div>
          </div>
          <div class="face-card-actions">
            <button type="button" class="face-card-btn success" onclick="window.FaceBiometric.openScanner()">
              <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                <circle cx="12" cy="13" r="4"></circle>
              </svg>
              <span>Uji Face ID</span>
            </button>
          </div>
        `;
        homeCard.style.display = 'flex';
      } else if (statusData && statusData.is_registered && !statusData.is_verified) {
        homeCard.className = 'face-id-home-card warning';
        homeCard.innerHTML = `
          <div class="face-card-left">
            <div class="face-card-icon warning">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 16 14"></polyline>
              </svg>
            </div>
            <div class="face-card-info">
              <div class="face-card-title-row">
                <span class="face-card-title">Menunggu Verifikasi Admin</span>
                <span class="face-card-badge warning">Pending</span>
              </div>
              <div class="face-card-subtitle">Wajah berhasil direkam, menunggu persetujuan Admin/HRD sekolah</div>
            </div>
          </div>
          <div class="face-card-actions">
            <button type="button" class="face-card-btn warning" onclick="window.FaceBiometric.openScanner()">
              <span>Scan Ulang</span>
            </button>
          </div>
        `;
        homeCard.style.display = 'flex';
      } else {
        const subtitleText = state.statusError
          ? 'Belum terhubung ke server status (' + state.statusError + '). Anda tetap bisa langsung scan wajah.'
          : 'Scan 5 sudut wajah (~10 detik) sebelum melakukan absensi pertama kali';
        homeCard.className = 'face-id-home-card danger';
        homeCard.innerHTML = `
          <div class="face-card-left">
            <div class="face-card-icon danger">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                <circle cx="12" cy="13" r="4"></circle>
              </svg>
            </div>
            <div class="face-card-info">
              <div class="face-card-title-row">
                <span class="face-card-title">Perekaman Wajah Diperlukan</span>
                <span class="face-card-badge danger">Wajib</span>
              </div>
              <div class="face-card-subtitle">${subtitleText}</div>
            </div>
          </div>
          <div class="face-card-actions">
            ${state.statusError ? `<button type="button" class="face-card-btn loading" onclick="window.FaceBiometric.refreshStatus()"><span>Muat Ulang</span></button>` : ''}
            <button type="button" class="face-card-btn danger" onclick="window.FaceBiometric.openScanner()">
              <span>Mulai Rekam Wajah ➔</span>
            </button>
          </div>
        `;
        homeCard.style.display = 'flex';
      }
    }

    const fab = document.getElementById('face-id-fab');
    if (fab) {
      const path = window.location.pathname || '';
      const hash = window.location.hash || '';
      const isNonHome = path.includes('/request') || hash.includes('/request') ||
                        path.includes('/history') || hash.includes('/history') ||
                        path.includes('/profile') || hash.includes('/profile') ||
                        path.includes('/camera')  || hash.includes('/camera') ||
                        path.includes('/signin')  || hash.includes('/signin');

      const activeAppRequest = document.querySelector('app-request:not(.ion-page-hidden)');
      const activeAppHistory = document.querySelector('app-history:not(.ion-page-hidden)');
      const activeAppProfile = document.querySelector('app-profile:not(.ion-page-hidden)');
      const homeCardVisible = !!(homeCard && homeCard.style.display === 'flex' && document.querySelector('app-home:not(.ion-page-hidden)'));

      // Sembunyikan floating button jika kartu status sudah tampil rapi di Beranda, agar tidak menimpa tombol Request Izin
      if (isNonHome || activeAppRequest || activeAppHistory || activeAppProfile || homeCardVisible || !state.currentUser) {
        fab.style.display = 'none';
      } else {
        fab.style.display = 'flex';
      }

      fab.classList.remove('verified', 'unregistered');
      if (statusData && statusData.is_verified) {
        fab.classList.add('verified');
      } else if (!statusData || !statusData.is_registered) {
        fab.classList.add('unregistered');
      }
    }
  }

  async function refreshStatus() {
    const user = await getCurrentUser();
    if (user && user.pegawai_id) {
      return fetchFaceStatus(user.pegawai_id);
    }
    return null;
  }

  // 8. Inject DOM Elements (FAB & Modal)
  function injectElements() {
    if (document.getElementById('face-id-fab')) return;

    // A. Floating Button
    const fab = document.createElement('button');
    fab.id = 'face-id-fab';
    fab.className = 'face-id-fab unregistered';
    fab.innerHTML = `
      <svg class="fab-icon" viewBox="0 0 24 24">
        <path d="M4 8V6a2 2 0 0 1 2-2h2M4 16v2a2 2 0 0 0 2 2h2M16 4h2a2 2 0 0 1 2 2v2M16 20h2a2 2 0 0 0 2-2v-2M9 10h.01M15 10h.01M9.5 15a3.5 3.5 0 0 0 5 0" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
      </svg>
      <span>Face ID</span>
      <span class="fab-badge"></span>
    `;
    fab.onclick = () => window.FaceBiometric.openScanner();
    document.body.appendChild(fab);

    // B. Fullscreen Scanner Modal (Responsive Wrapper)
    const modal = document.createElement('div');
    modal.id = 'face-scanner-modal';
    modal.className = 'face-scanner-overlay';
    modal.innerHTML = `
      <div class="face-scanner-sheet">
        <div class="face-scanner-header">
          <div>
            <h3>Perekaman Biometrik Wajah</h3>
            <small>Langkah mudah 5 sudut — otomatis atau klik Ambil Sudut Ini</small>
          </div>
          <button type="button" class="face-scanner-close" aria-label="Tutup" onclick="window.FaceBiometric.closeScanner()">✕</button>
        </div>

        <div class="face-angle-stepper" id="face-stepper">
          <div class="angle-step-pill active" id="step-pill-0">1. Depan</div>
          <div class="angle-step-pill" id="step-pill-1">2. Kanan</div>
          <div class="angle-step-pill" id="step-pill-2">3. Kiri</div>
          <div class="angle-step-pill" id="step-pill-3">4. Atas</div>
          <div class="angle-step-pill" id="step-pill-4">5. Bawah</div>
        </div>

        <div class="face-viewfinder-wrap">
          <div class="face-viewfinder-container">
            <video id="face-scanner-video" autoplay playsinline webkit-playsinline muted></video>
            <canvas id="face-scanner-canvas"></canvas>
            <div class="face-scanner-radar scanning" id="face-scanner-radar"></div>
            <div class="face-direction-hint" id="face-direction-hint">🙂 Lurus ke Kamera</div>
          </div>
        </div>

        <div class="face-prompt-box" id="face-prompt-box">
          <div class="prompt-angle-title" id="face-prompt-title">1/5 • Hadap Lurus ke Depan</div>
          <p class="prompt-instruction" id="face-prompt-desc">Posisikan wajah tepat di lingkaran dan tatap lurus kamera.</p>
          <div class="face-hold-track">
            <div class="face-hold-fill" id="face-hold-fill"></div>
          </div>
          <div id="face-status-text" class="face-status-text">Menyiapkan kamera & model AI...</div>
        </div>

        <div class="face-upload-retry-box" id="face-upload-retry-box" style="display:none;">
          <div class="retry-title">⚠️ Gagal Mengirim Data Wajah</div>
          <p class="retry-desc" id="face-retry-error-msg">Terjadi gangguan koneksi. Data scan 5 sudut Anda masih tersimpan.</p>
          <div class="retry-actions">
            <button type="button" class="btn-retry-upload" id="btn-retry-upload">🔄 Kirim Ulang</button>
            <button type="button" class="btn-rescan-upload" id="btn-rescan-upload">📸 Scan Ulang</button>
          </div>
        </div>

        <div class="face-scanner-actions" id="face-scanner-actions">
          <button type="button" class="btn-cancel-scan" id="btn-cancel-scan" onclick="window.FaceBiometric.closeScanner()">Batal</button>
          <button type="button" class="btn-manual-snap" id="btn-manual-snap" onclick="window.FaceBiometric.snapCurrentAngle()">📸 Ambil Sudut Ini</button>
        </div>
      </div>
    `;
    document.body.appendChild(modal);

    const retryBtn = document.getElementById('btn-retry-upload');
    if (retryBtn) {
      retryBtn.onclick = () => {
        if (!state.isSubmitting) submitBiometricRegistration();
      };
    }
    const rescanBtn = document.getElementById('btn-rescan-upload');
    if (rescanBtn) {
      rescanBtn.onclick = () => openScanner();
    }
  }

  function setHoldProgress(pct) {
    const fill = document.getElementById('face-hold-fill');
    if (fill) {
      const clamped = Math.max(0, Math.min(100, pct));
      fill.style.width = clamped + '%';
    }
  }

  function setScannerBusy(busy) {
    const snapBtn = document.getElementById('btn-manual-snap');
    const cancelBtn = document.getElementById('btn-cancel-scan');
    if (snapBtn) snapBtn.disabled = !!busy;
    if (cancelBtn) cancelBtn.disabled = !!busy;
  }

  // 9. Camera Lifecycle for Scanner
  async function startCamera() {
    const video = document.getElementById('face-scanner-video');
    if (!video) return false;
    video.setAttribute('playsinline', '');
    video.setAttribute('webkit-playsinline', '');
    video.muted = true;

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      showToast('Kamera Tidak Didukung', 'Browser ini tidak mendukung akses kamera. Gunakan Chrome atau Safari versi terbaru melalui HTTPS.', 'warning', 5000);
      closeScanner();
      return false;
    }

    try {
      const constraints = {
        video: {
          facingMode: 'user',
          width: { ideal: 640 },
          height: { ideal: 480 }
        },
        audio: false
      };
      const stream = await navigator.mediaDevices.getUserMedia(constraints);
      const modalEl = document.getElementById('face-scanner-modal');
      if (!modalEl || !modalEl.classList.contains('active')) {
        stream.getTracks().forEach(track => track.stop());
        return false;
      }
      state.activeStream = stream;
      video.srcObject = stream;
      await new Promise(res => {
        if (video.readyState >= 1) return res();
        video.onloadedmetadata = () => res();
      });
      await video.play();
      return true;
    } catch (err) {
      showToast('Izin Kamera Dibutuhkan', 'Gagal mengakses kamera: ' + err.message + '. Pastikan izin kamera telah diberikan di browser.', 'warning', 5000);
      closeScanner();
      return false;
    }
  }

  function stopCamera() {
    if (state.activeStream) {
      state.activeStream.getTracks().forEach(track => track.stop());
      state.activeStream = null;
    }
    const video = document.getElementById('face-scanner-video');
    if (video) video.srcObject = null;
  }

  // 10. Open & Close Guided Scanner
  async function openScanner() {
    const user = await getCurrentUser();
    if (!user || !user.pegawai_id) {
      showToast('Perlu Login', 'Silakan login terlebih dahulu untuk mengakses pendaftaran wajah.', 'warning', 4000);
      return;
    }

    const modal = document.getElementById('face-scanner-modal');
    if (!modal) return;

    stopCamera();
    modal.classList.add('active');
    state.currentStepIndex = 0;
    state.isSubmitting = false;
    state.baseline = { yawRatio: 0.5, pitchRatio: 0.72 };
    isProcessingFrame = false;
    isSnapping = false;
    angleHoldCounter = 0;
    state.capturedData = { front: null, right: null, left: null, up: null, down: null, foto_sample: null };

    const retryBox = document.getElementById('face-upload-retry-box');
    const actionsBox = document.getElementById('face-scanner-actions');
    if (retryBox) retryBox.style.display = 'none';
    if (actionsBox) actionsBox.style.display = 'flex';
    setScannerBusy(false);
    setHoldProgress(0);
    updateStepUI();

    const statusText = document.getElementById('face-status-text');
    if (statusText) statusText.innerText = 'Menyiapkan kamera & modul AI wajah...';

    // Muat kamera dan model AI secara paralel agar jauh lebih cepat
    const [okCamera, okModels] = await Promise.all([
      startCamera(),
      loadFaceModels()
    ]);

    if (!okCamera || !state.activeStream) return;

    if (!okModels) {
      if (statusText) statusText.innerText = 'Gagal memuat model AI wajah. Periksa koneksi internet Anda lalu coba lagi.';
      return;
    }

    if (statusText) statusText.innerText = 'Kamera siap! Posisikan wajah di dalam oval.';
    startScanningLoop();
  }

  function closeScanner() {
    state.isSubmitting = false;
    isProcessingFrame = false;
    isSnapping = false;
    angleHoldCounter = 0;
    const modal = document.getElementById('face-scanner-modal');
    if (modal) modal.classList.remove('active');
    stopCamera();
  }

  function updateStepUI() {
    const step = state.steps[state.currentStepIndex];
    if (!step) return;

    const titleEl = document.getElementById('face-prompt-title');
    const descEl = document.getElementById('face-prompt-desc');
    const hintEl = document.getElementById('face-direction-hint');
    if (titleEl) titleEl.innerText = step.title;
    if (descEl) descEl.innerText = step.desc;
    if (hintEl) hintEl.innerText = step.hint;
    setHoldProgress(0);

    for (let i = 0; i < state.steps.length; i++) {
      const pill = document.getElementById('step-pill-' + i);
      if (pill) {
        pill.classList.remove('active', 'completed');
        if (i < state.currentStepIndex) pill.classList.add('completed');
        else if (i === state.currentStepIndex) pill.classList.add('active');
      }
    }
  }

  // 11. Scanner Real-Time Loop & Angle Estimation
  let isProcessingFrame = false;
  let isSnapping = false;
  let angleHoldCounter = 0;
  const HOLD_FRAMES_REQUIRED = 3;

  function computeHeadPoseMetrics(landmarks) {
    const nose = landmarks.getNose()[3]; // Tip of nose
    const leftEye = landmarks.getLeftEye()[0];
    const rightEye = landmarks.getRightEye()[3];
    const jaw = landmarks.getJawOutline();
    const leftCheek = jaw[1];
    const rightCheek = jaw[15];

    const faceWidth = Math.max(20, Math.abs(rightCheek.x - leftCheek.x));
    const facePosRatio = (nose.x - leftCheek.x) / faceWidth; // ~0.50 centered

    const eyeMidY = (leftEye.y + rightEye.y) / 2;
    const chinY = jaw[8].y;
    const pitchRatio = (nose.y - eyeMidY) / Math.max(10, chinY - nose.y);

    return { facePosRatio, pitchRatio };
  }

  async function startScanningLoop() {
    const video = document.getElementById('face-scanner-video');
    const radar = document.getElementById('face-scanner-radar');
    const statusText = document.getElementById('face-status-text');

    async function frame() {
      if (!state.activeStream || state.isSubmitting) return;

      if (!isProcessingFrame && !isSnapping && state.isModelsLoaded && video && video.readyState >= 2) {
        isProcessingFrame = true;
        try {
          const detection = await faceapi.detectSingleFace(
            video,
            new faceapi.TinyFaceDetectorOptions({ inputSize: 224, scoreThreshold: 0.45 })
          ).withFaceLandmarks().withFaceDescriptor();

          if (!state.activeStream || state.isSubmitting) {
            isProcessingFrame = false;
            return;
          }

          const currentStepObj = state.steps[state.currentStepIndex];
          if (!currentStepObj) {
            isProcessingFrame = false;
            return;
          }

          if (detection) {
            if (radar) radar.classList.add('scanning');
            const metrics = computeHeadPoseMetrics(detection.landmarks);
            const { facePosRatio, pitchRatio } = metrics;
            const currentStep = currentStepObj.id;
            let angleMatches = false;

            // Catatan: <video> dicerminkan dengan CSS scaleX(-1), sehingga arah "Kanan" di layar = sisi kiri piksel video (ratio kecil).
            if (currentStep === 'front') {
              angleMatches = (facePosRatio >= 0.36 && facePosRatio <= 0.64);
            } else if (currentStep === 'right') {
              angleMatches = (facePosRatio <= Math.min(0.43, state.baseline.yawRatio - 0.055));
            } else if (currentStep === 'left') {
              angleMatches = (facePosRatio >= Math.max(0.57, state.baseline.yawRatio + 0.055));
            } else if (currentStep === 'up') {
              angleMatches = (pitchRatio <= state.baseline.pitchRatio * 0.86);
            } else if (currentStep === 'down') {
              angleMatches = (pitchRatio >= state.baseline.pitchRatio * 1.16);
            }

            if (angleMatches) {
              angleHoldCounter++;
              setHoldProgress((angleHoldCounter / HOLD_FRAMES_REQUIRED) * 100);
              if (statusText) statusText.innerText = `Sudut pas! Tahan sebentar... (${angleHoldCounter}/${HOLD_FRAMES_REQUIRED})`;
              if (angleHoldCounter >= HOLD_FRAMES_REQUIRED) {
                angleHoldCounter = 0;
                await snapCurrentAngle(detection.descriptor, metrics);
              }
            } else {
              angleHoldCounter = 0;
              setHoldProgress(12);
              if (statusText) statusText.innerText = 'Wajah terdeteksi — ikuti arah gerakan atau klik Ambil Sudut Ini.';
            }
          } else {
            angleHoldCounter = 0;
            setHoldProgress(0);
            if (radar) radar.classList.remove('scanning');
            if (statusText) statusText.innerText = 'Wajah belum terlihat jelas. Pastikan pencahayaan terang.';
          }
        } catch (e) {
          console.warn('Frame processing error:', e);
        }
        isProcessingFrame = false;
      }

      if (state.activeStream && !state.isSubmitting) {
        requestAnimationFrame(frame);
      }
    }

    requestAnimationFrame(frame);
  }

  // 12. Snap Current Angle Descriptor
  async function snapCurrentAngle(directDescriptor = null, poseMetrics = null) {
    if (state.isSubmitting || isSnapping) return;
    const stepObj = state.steps[state.currentStepIndex];
    if (!stepObj) return;

    isSnapping = true;
    const video = document.getElementById('face-scanner-video');
    const statusText = document.getElementById('face-status-text');
    const radar = document.getElementById('face-scanner-radar');

    try {
      let desc = directDescriptor;
      let metrics = poseMetrics;
      if (!desc) {
        setScannerBusy(true);
        if (statusText) statusText.innerText = 'Mengambil sampel wajah...';
        try {
          const detection = await faceapi.detectSingleFace(
            video,
            new faceapi.TinyFaceDetectorOptions({ inputSize: 224, scoreThreshold: 0.3 })
          ).withFaceLandmarks().withFaceDescriptor();
          if (detection) {
            desc = detection.descriptor;
            metrics = computeHeadPoseMetrics(detection.landmarks);
          }
        } catch (e) {}
        setScannerBusy(false);
      }

      if (!desc) {
        if (statusText) statusText.innerText = 'Wajah belum terdeteksi! Dekatkan wajah & pastikan cahaya cukup.';
        showToast('Wajah Kurang Jelas', 'Wajah tidak terdeteksi secara jelas! Pastikan wajah berada di dalam oval & terang.', 'warning', 3200);
        return;
      }

      // Audio & visual feedback
      playTone(1046, 0.16);
      setHoldProgress(100);
      if (radar) {
        radar.classList.add('matched');
        setTimeout(() => radar.classList.remove('matched'), 450);
      }

      const stepId = stepObj.id;
      state.capturedData[stepId] = Array.from(desc);

      if (stepId === 'front' && metrics) {
        state.baseline = {
          yawRatio: metrics.facePosRatio,
          pitchRatio: metrics.pitchRatio
        };
      }

      // Capture compressed photo sample (~30-45 KB) on front step (or if none yet)
      if (stepId === 'front' || !state.capturedData.foto_sample) {
        const vw = video.videoWidth || 640;
        const vh = video.videoHeight || 480;
        const maxDim = 480;
        const scale = Math.min(1, maxDim / Math.max(vw, vh));
        const snapCanvas = document.createElement('canvas');
        snapCanvas.width = Math.max(160, Math.round(vw * scale));
        snapCanvas.height = Math.max(120, Math.round(vh * scale));
        const ctx = snapCanvas.getContext('2d');
        ctx.translate(snapCanvas.width, 0);
        ctx.scale(-1, 1);
        ctx.drawImage(video, 0, 0, snapCanvas.width, snapCanvas.height);
        state.capturedData.foto_sample = snapCanvas.toDataURL('image/jpeg', 0.78);
      }

      state.currentStepIndex++;
      if (state.currentStepIndex < state.steps.length) {
        angleHoldCounter = 0;
        updateStepUI();
      } else {
        // Tandai semua pill selesai
        for (let i = 0; i < state.steps.length; i++) {
          const pill = document.getElementById('step-pill-' + i);
          if (pill) {
            pill.classList.remove('active');
            pill.classList.add('completed');
          }
        }
        // Matikan kamera dulu agar hemat baterai & UI siap kirim data
        stopCamera();
        submitBiometricRegistration();
      }
    } finally {
      isSnapping = false;
    }
  }

  // 13. Verification Loader Helpers
  function showVerifyLoader(text = 'Memverifikasi wajah biometrik...') {
    let el = document.getElementById('face-verify-loader');
    if (!el) {
      el = document.createElement('div');
      el.id = 'face-verify-loader';
      el.className = 'face-verify-overlay';
      el.innerHTML = `
        <div class="face-verify-card">
          <div class="face-verify-spinner"></div>
          <h4 id="face-verify-loader-text">${text}</h4>
          <p>Menganalisis kemiripan biometrik & anti-titip absen...</p>
        </div>
      `;
      document.body.appendChild(el);
    } else {
      const t = document.getElementById('face-verify-loader-text');
      if (t) t.innerText = text;
      el.style.display = 'flex';
    }
  }

  function hideVerifyLoader() {
    const el = document.getElementById('face-verify-loader');
    if (el) el.style.display = 'none';
  }

  // 14. Submit 5-Angle Registration to Backend (With Retry Protection & Progress UI)
  async function submitBiometricRegistration() {
    if (state.isSubmitting) return;
    state.isSubmitting = true;

    const statusText = document.getElementById('face-status-text');
    const titleEl = document.getElementById('face-prompt-title');
    const descEl = document.getElementById('face-prompt-desc');
    const retryBox = document.getElementById('face-upload-retry-box');
    const retryMsg = document.getElementById('face-retry-error-msg');
    const actionsBox = document.getElementById('face-scanner-actions');

    if (retryBox) retryBox.style.display = 'none';
    if (actionsBox) actionsBox.style.display = 'flex';
    setScannerBusy(true);
    setHoldProgress(100);
    if (titleEl) titleEl.innerText = 'Menyimpan Data Wajah...';
    if (descEl) descEl.innerText = 'Mohon tunggu sebentar, sedang mengirim data biometrik ke server sekolah.';
    if (statusText) statusText.innerText = '⏳ Perekaman 5 sudut selesai! Mengunggah ke server...';

    const user = await getCurrentUser();
    if (!user || !user.pegawai_id) {
      state.isSubmitting = false;
      setScannerBusy(false);
      showToast('Sesi Berakhir', 'ID Pegawai tidak ditemukan. Silakan login kembali.', 'error', 4500);
      closeScanner();
      return;
    }

    const payload = {
      id: user.pegawai_id,
      foto_sample: state.capturedData.foto_sample,
      descriptor_front: JSON.stringify(state.capturedData.front),
      descriptor_right: JSON.stringify(state.capturedData.right || state.capturedData.front),
      descriptor_left: JSON.stringify(state.capturedData.left || state.capturedData.front),
      descriptor_up: JSON.stringify(state.capturedData.up || state.capturedData.front),
      descriptor_down: JSON.stringify(state.capturedData.down || state.capturedData.front)
    };

    try {
      const res = await fetchWithTimeout(API_BASE + 'rest_post/face_register', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      }, 25000);

      if (!res.ok) {
        throw new Error('Server mengembalikan status HTTP ' + res.status);
      }

      let data = null;
      try {
        data = await res.json();
      } catch (parseErr) {
        throw new Error('Respon server bukan JSON yang valid.');
      }

      if (!data || data.status === false) {
        throw new Error((data && data.msg) ? data.msg : 'Gagal menyimpan data biometrik di server.');
      }

      state.biometricStatus = {
        status: true,
        is_registered: true,
        is_verified: false,
        foto_sample: data.foto_sample || ''
      };
      state.statusError = null;
      state.isSubmitting = false;

      closeScanner();
      updateUIStatus(state.biometricStatus);

      playTone(1318, 0.3); // High E confirmation
      const successMsg = data.msg || 'Perekaman wajah biometrik berhasil disimpan! Menunggu verifikasi dan persetujuan dari Admin/HRD sekolah.';
      showToast('Perekaman Wajah Berhasil', successMsg, 'success', 5500);
      fetchFaceStatus(user.pegawai_id);
    } catch (err) {
      state.isSubmitting = false;
      setScannerBusy(false);
      const errMsg = (err && err.message) ? err.message : 'Koneksi gagal';
      if (statusText) statusText.innerText = '❌ Gagal mengunggah: ' + errMsg;
      if (titleEl) titleEl.innerText = 'Upload Tertunda';
      if (descEl) descEl.innerText = 'Data 5 sudut Anda masih tersimpan. Klik Kirim Ulang untuk mencoba lagi.';
      if (retryMsg) retryMsg.innerText = 'Detail: ' + errMsg + '. Data scan 5 sudut Anda tetap aman — klik Kirim Ulang.';
      if (retryBox) retryBox.style.display = 'block';
      if (actionsBox) actionsBox.style.display = 'none';
      showToast('Gagal Mengunggah', 'Gagal mengunggah data biometrik: ' + errMsg, 'error', 5000);
    }
  }

  // 15. Attendance Verification Bridge (Used by CameraPage before submit)
  async function verifyAttendance(userId, base64Image) {
    if (!userId) {
      return { allowed: false, message: 'ID Karyawan tidak valid. Silakan login kembali.' };
    }
    if (!base64Image) {
      return { allowed: false, message: 'Foto absensi tidak ditemukan. Harap ambil foto terlebih dahulu.' };
    }

    // 0. Gunakan hasil verifikasi sinkronisasi live jika baru diverifikasi (< 60 detik)
    if (state.lastAttendanceVerification && (Date.now() - state.lastAttendanceVerification.timestamp) < 60000) {
      return state.lastAttendanceVerification;
    }

    showVerifyLoader('Memvalidasi biometrik wajah...');

    try {
      // 1. Fetch employee registered descriptors from backend
      let descData = null;
      try {
        const res = await fetch(API_BASE + 'rest_post/face_get_descriptors', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ id: userId })
        });
        descData = await res.json();
      } catch (e) {
        console.warn('Network error fetching face descriptors:', e);
        // Fallback: If network issue to verify endpoint, allow graceful fallback
        return { allowed: true, similarity: 0, status: 'bypassed', message: 'Offline fallback' };
      }

      if (!descData || !descData.is_registered) {
        return {
          allowed: false,
          message: '⚠️ Wajah Anda BELUM TERDAFTAR dalam sistem biometrik. Silakan klik tombol Face ID untuk melakukan scan wajah 5 sudut terlebih dahulu.'
        };
      }

      if (!descData.is_verified) {
        return {
          allowed: false,
          message: '⏳ Biometrik wajah Anda masih MENUNGGU VERIFIKASI dari Admin SDMIS. Absensi belum dapat dilakukan sebelum disetujui admin.'
        };
      }

      // 2. Load models
      const okModels = await loadFaceModels();
      if (!okModels) {
        // If AI models cannot be loaded, permit graceful bypass so teachers aren't blocked from work
        return { allowed: true, similarity: 0, status: 'bypassed' };
      }

      // 3. Load image
      const img = new Image();
      img.src = base64Image;
      await new Promise(r => { img.onload = () => r(); });

      // 4. Detect face on the captured attendance photo
      const detection = await faceapi.detectSingleFace(
        img,
        new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.5 })
      ).withFaceLandmarks().withFaceDescriptor();

      if (!detection) {
        return {
          allowed: false,
          message: '⛔ Wajah tidak terdeteksi pada foto absensi! Pastikan wajah Anda terlihat jelas, tidak tertutup, dan berada di tempat terang.'
        };
      }

      const inputDesc = detection.descriptor;
      const registered = descData.result;
      const targets = [
        registered.descriptor_front,
        registered.descriptor_right,
        registered.descriptor_left,
        registered.descriptor_up,
        registered.descriptor_down
      ].filter(Boolean);

      // Compute minimum Euclidean distance across the 5 recorded angles
      let minDistance = 999;
      for (const targetDesc of targets) {
        const d = faceapi.euclideanDistance(inputDesc, targetDesc);
        if (d < minDistance) minDistance = d;
      }

      const threshold = 0.54; // Optimal Euclidean distance threshold for 128-dim vectors
      const similarity = Math.max(0.1, Math.min(0.99, 1 - (minDistance * 0.8)));

      if (minDistance <= threshold) {
        // MATCH!
        playTone(1046, 0.15);
        return {
          allowed: true,
          similarity: similarity.toFixed(2),
          status: 'verified',
          distance: minDistance.toFixed(3),
          message: `Wajah terverifikasi cocok! (Akurasi: ${Math.round(similarity * 100)}%)`
        };
      } else {
        // MISMATCH! (Titip absen / foto orang lain / foto dari hp lain)
        playTone(300, 0.35); // Error low buzz
        return {
          allowed: false,
          similarity: similarity.toFixed(2),
          status: 'mismatch',
          distance: minDistance.toFixed(3),
          message: `⛔ ABSENSI DITOLAK!\nWajah pada foto TIDAK SESUAI dengan biometrik wajah Anda yang terdaftar di sekolah (Kecocokan rendah: ${Math.round(similarity * 100)}%). Dilarang menitipkan absensi!`
        };
      }
    } finally {
      hideVerifyLoader();
    }
  }

  // 15b. Real-Time Live Attendance Face Watcher & Auto-Capture (Opsi 1)
  const liveWatcher = {
    isActive: false,
    intervalId: null,
    consecutiveMatches: 0,
    requiredMatches: 3, // ~1.2s - 1.5s match stabil
    isCapturing: false,
    cachedUserDescriptors: null,
    targetPegawaiId: null
  };

  function stopLiveAttendanceWatcher() {
    if (liveWatcher.intervalId) {
      clearInterval(liveWatcher.intervalId);
      liveWatcher.intervalId = null;
    }
    liveWatcher.isActive = false;
    liveWatcher.isCapturing = false;
    liveWatcher.consecutiveMatches = 0;
    const hud = document.getElementById('face-live-hud');
    if (hud) hud.remove();
    updateUIStatus(state.biometricStatus);
  }

  async function checkAndAttachLiveAttendanceWatcher() {
    const href = window.location.href;
    const isCameraRoute = href.includes('/camera/');

    const captureParent = document.querySelector('.cordova-camera-capture');
    const video = captureParent ? captureParent.querySelector('video') : document.querySelector('video');

    if (!isCameraRoute || !captureParent || !video) {
      if (liveWatcher.isActive && !captureParent) {
        stopLiveAttendanceWatcher();
      }
      return;
    }

    // Sembunyikan floating button Face ID saat kamera absensi sedang aktif
    const fab = document.getElementById('face-id-fab');
    if (fab) fab.style.display = 'none';

    if (liveWatcher.isActive) return;

    liveWatcher.isActive = true;
    liveWatcher.consecutiveMatches = 0;
    liveWatcher.isCapturing = false;

    // Sembunyikan tombol capture default agar otomatis terkontrol oleh AI
    const captureBtn = captureParent.querySelector('button');
    if (captureBtn) {
      captureBtn.style.opacity = '0';
      captureBtn.style.pointerEvents = 'none';
      captureBtn.style.position = 'absolute';
    }

    video.style.borderRadius = '16px';

    // Inject HUD Overlay ke dalam container video
    let hud = document.getElementById('face-live-hud');
    if (!hud) {
      hud = document.createElement('div');
      hud.id = 'face-live-hud';
      hud.className = 'face-live-hud-overlay';
      hud.innerHTML = `
        <div id="face-live-pill" class="face-live-status-pill searching">
          <span class="pill-dot"></span>
          <span id="face-live-pill-text">🔍 Memuat Face Recognition...</span>
        </div>
        <div id="face-live-radar" class="face-live-radar-box searching">
          <div class="face-live-laser-line"></div>
          <div id="face-live-countdown" class="face-live-countdown-text" style="display:none;"></div>
        </div>
        <div class="face-live-status-pill" style="margin-bottom:15px; font-size:12px; opacity:0.85;">
          <span>Posisikan wajah tepat di lingkaran untuk Auto-Capture</span>
        </div>
      `;
      captureParent.appendChild(hud);
    }

    // Load AI models
    await loadFaceModels();

    // Dapatkan data pegawai yang login
    const user = await getCurrentUser();
    if (!user || !user.pegawai_id) {
      liveWatcher.isActive = false;
      return;
    }

    // Ambil deskriptor guru dari server
    let descData = null;
    try {
      const res = await fetch(API_BASE + 'rest_post/face_get_descriptors', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: user.pegawai_id })
      });
      descData = await res.json();
    } catch (e) {
      console.warn('Gagal memuat deskriptor guru:', e);
    }

    // Skenario 1: Belum Merekam Face ID
    if (!descData || !descData.is_registered) {
      hud.innerHTML = `
        <div class="face-live-gate-card danger">
          <div class="gate-icon">⚠️</div>
          <h4>Belum Rekam Face ID</h4>
          <p>Anda belum merekam data biometrik wajah. Silakan rekam wajah 5 sudut terlebih dahulu untuk dapat melakukan absensi.</p>
          <button class="btn-gate-action" onclick="window.FaceBiometric.openScanner()">
            📸 Rekam Wajah Sekarang
          </button>
          <button class="btn-gate-close" onclick="window.history.back()">Batal / Kembali</button>
        </div>
      `;
      return;
    }

    // Skenario 2: Menunggu Verifikasi Admin
    if (!descData.is_verified) {
      hud.innerHTML = `
        <div class="face-live-gate-card warning">
          <div class="gate-icon">⏳</div>
          <h4>Menunggu Verifikasi Admin</h4>
          <p>Data biometrik wajah Anda telah tersimpan dan sedang menunggu persetujuan dari Admin / HRD SDMIS.</p>
          <button class="btn-gate-action" style="background:#f59e0b;" onclick="window.history.back()">
            Kembali ke Beranda
          </button>
        </div>
      `;
      return;
    }

    // Skenario 3: Siap Verifikasi Live Wajah
    const registered = descData.result;
    liveWatcher.cachedUserDescriptors = [
      registered.descriptor_front,
      registered.descriptor_right,
      registered.descriptor_left,
      registered.descriptor_up,
      registered.descriptor_down
    ].filter(Boolean);

    const pill = document.getElementById('face-live-pill');
    const pillText = document.getElementById('face-live-pill-text');
    const radar = document.getElementById('face-live-radar');
    const countdown = document.getElementById('face-live-countdown');

    function updateHUD(type, msg) {
      if (pill) pill.className = `face-live-status-pill ${type}`;
      if (pillText) pillText.innerText = msg;
      if (radar) radar.className = `face-live-radar-box ${type}`;
    }

    updateHUD('searching', '🔍 Posisikan wajah di lingkaran...');

    // Live Detection & Auto-Capture Loop (Setiap 380ms)
    liveWatcher.intervalId = setInterval(async () => {
      if (!liveWatcher.isActive || liveWatcher.isCapturing) return;
      if (!video || video.paused || video.ended || video.readyState < 2) return;

      try {
        const detection = await faceapi.detectSingleFace(
          video,
          new faceapi.TinyFaceDetectorOptions({ inputSize: 256, scoreThreshold: 0.5 })
        ).withFaceLandmarks().withFaceDescriptor();

        if (!detection) {
          liveWatcher.consecutiveMatches = 0;
          if (countdown) countdown.style.display = 'none';
          updateHUD('searching', '🔍 Arahkan wajah ke lingkaran...');
          return;
        }

        const inputDesc = detection.descriptor;
        let minDistance = 999;
        for (const targetDesc of liveWatcher.cachedUserDescriptors) {
          const d = faceapi.euclideanDistance(inputDesc, targetDesc);
          if (d < minDistance) minDistance = d;
        }

        const threshold = 0.54;
        const similarity = Math.max(0.1, Math.min(0.99, 1 - (minDistance * 0.8)));
        const simPercent = Math.round(similarity * 100);

        if (minDistance > threshold) {
          // MISMATCH (Bukan Guru Bersangkutan / Titip Absen)
          liveWatcher.consecutiveMatches = 0;
          if (countdown) countdown.style.display = 'none';
          updateHUD('mismatch', `⛔ Wajah Tidak Cocok (${simPercent}%)`);
          playTone(300, 0.1);
        } else {
          // MATCH! (Guru Terverifikasi)
          liveWatcher.consecutiveMatches++;
          updateHUD('matched', `✅ Wajah Cocok (${simPercent}%) - Tahan Posisi...`);

          if (countdown) {
            countdown.style.display = 'block';
            const count = Math.max(1, 4 - liveWatcher.consecutiveMatches);
            countdown.innerText = count <= 1 ? '📸' : count.toString();
          }

          playTone(880, 0.08); // Feedback sinkronisasi

          if (liveWatcher.consecutiveMatches >= 3 && !liveWatcher.isCapturing) {
            // MATCH STABIL 3 FRAME (~1.2s)! AUTO-CAPTURE TERPICU
            liveWatcher.isCapturing = true;
            playTone(1318, 0.25); // Nada shutter sukses

            state.lastAttendanceVerification = {
              allowed: true,
              similarity: similarity.toFixed(2),
              status: 'verified',
              distance: minDistance.toFixed(3),
              message: `Wajah terverifikasi cocok! (Akurasi: ${simPercent}%)`,
              timestamp: Date.now()
            };

            // Trigger capture
            if (captureBtn) {
              captureBtn.click();
            } else {
              const anyBtn = captureParent.querySelector('button');
              if (anyBtn) anyBtn.click();
            }

            stopLiveAttendanceWatcher();
          }
        }
      } catch (err) {
        console.warn('Face detection live loop error:', err);
      }
    }, 380);
  }

  // 15b. Empty State Helper for Request Izin
  function checkAndRenderRequestEmptyState() {
    const appRequest = document.querySelector('app-request:not(.ion-page-hidden)');
    if (!appRequest) {
      const existing = document.getElementById('request-empty-state-card');
      if (existing) existing.style.display = 'none';
      return;
    }

    const reqContent = appRequest.querySelector('ion-content');
    if (!reqContent) return;

    // Check if there are ion-items (requests) or if skeleton loading is active
    const hasItems = appRequest.querySelector('ion-item');
    const isLoading = appRequest.querySelector('ion-skeleton-text');

    let emptyBox = document.getElementById('request-empty-state-card');

    if (!hasItems && !isLoading) {
      if (!emptyBox) {
        emptyBox = document.createElement('div');
        emptyBox.id = 'request-empty-state-card';
        emptyBox.className = 'request-empty-state-card';
        emptyBox.innerHTML = `
          <div class="empty-state-icon">
            <svg viewBox="0 0 24 24" width="40" height="40" fill="none" stroke="#64748b" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
              <polyline points="14 2 14 8 20 8"></polyline>
              <line x1="16" y1="13" x2="8" y2="13"></line>
              <line x1="16" y1="17" x2="8" y2="17"></line>
              <polyline points="10 9 9 9 8 9"></polyline>
            </svg>
          </div>
          <h4>Belum Ada Pengajuan Izin</h4>
          <p>Daftar riwayat izin kerja atau dinas Anda akan tampil di sini.</p>
          <div class="empty-state-hint">
            <span>💡 Tap tombol <b>(+)</b> di pojok kanan bawah untuk mengajukan izin baru</span>
          </div>
        `;
        reqContent.appendChild(emptyBox);
      }
      emptyBox.style.display = 'flex';
    } else {
      if (emptyBox) emptyBox.style.display = 'none';
    }
  }

  // 16. Auto-Initialize
  async function init() {
    injectElements();

    // Check user & fetch status
    const user = await getCurrentUser();
    if (user && user.pegawai_id) {
      fetchFaceStatus(user.pegawai_id);
    }

    // Periodically re-check login, refresh UI, and monitor camera presence
    setInterval(async () => {
      checkAndAttachLiveAttendanceWatcher();
      checkAndRenderRequestEmptyState();

      if (!state.currentUser) {
        const u = await getCurrentUser();
        if (u && u.pegawai_id) {
          fetchFaceStatus(u.pegawai_id);
        } else {
          updateUIStatus(null);
        }
      } else {
        updateUIStatus(state.biometricStatus);
        if (state.statusError && !state.isLoadingStatus && (Date.now() - state.lastStatusFetchAt) > 10000) {
          fetchFaceStatus(state.currentUser.pegawai_id);
        }
      }
    }, 800);

    window.addEventListener('popstate', () => {
      setTimeout(() => updateUIStatus(state.biometricStatus), 350);
      setTimeout(checkAndAttachLiveAttendanceWatcher, 300);
    });
  }

  // Run on DOM ready
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }

  // Export public API
  window.FaceBiometric = {
    openScanner,
    closeScanner,
    snapCurrentAngle,
    verifyAttendance,
    fetchFaceStatus,
    refreshStatus,
    getCurrentUser,
    showToast,
    checkAndAttachLiveAttendanceWatcher,
    stopLiveAttendanceWatcher
  };

})(window);

