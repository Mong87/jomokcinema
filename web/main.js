import QRCode from 'qrcode';
import { setOptions as setMapsOptions, importLibrary as importMapsLibrary } from '@googlemaps/js-api-loader';
import {
  collection,
  doc,
  onSnapshot,
  query,
  setDoc,
  updateDoc,
  where,
} from 'firebase/firestore';
import {
  auth,
  db,
  OperationType,
  handleFirestoreError,
  normalizeLocalhost,
  onAuthStateChanged,
  signInWithGoogle,
  signOutUser,
} from './firebase.js';

normalizeLocalhost();

const ROWS = ['A', 'B', 'C', 'D'];
const COLS = [1, 2, 3, 4, 5, 6];
const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const HARI_KAL = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
const BULAN = [
  'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
  'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];
const BULAN_PENDEK = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

// Grounded cinema branch locations in Indonesia
const CINEMA_BRANCHES = [
  {
    id: 'ngawi',
    name: 'JOMOKCINEMA Ngawi (Pusat)',
    shortName: 'JOMOKCINEMA Ngawi',
    city: 'Ngawi, Jawa Timur',
    address: 'Kawasan Alun-Alun Ngawi, Kec. Ngawi, Kabupaten Ngawi, Jawa Timur',
    hours: 'Setiap hari · 10:00 – 23:30 WIB',
    studios: 'Studio 1 & 2 Reguler · Studio 3 Premiere',
    position: { lat: -7.410556, lng: 111.457778 },
  },
  {
    id: 'jakarta',
    name: 'JOMOKCINEMA Thamrin Jakarta',
    shortName: 'JOMOKCINEMA Jakarta',
    city: 'Jakarta Pusat',
    address: 'Kawasan Jl. M.H. Thamrin No. 1, Menteng, Kota Jakarta Pusat, DKI Jakarta',
    hours: 'Setiap hari · 10:00 – 23:30 WIB',
    studios: 'Studio 1 & 2 Reguler · Studio 3 Premiere',
    position: { lat: -6.19515, lng: 106.81972 },
  },
  {
    id: 'surabaya',
    name: 'JOMOKCINEMA Tunjungan Surabaya',
    shortName: 'JOMOKCINEMA Surabaya',
    city: 'Surabaya, Jawa Timur',
    address: 'Kawasan Jl. Jend. Basuki Rachmat No. 8–12, Kedungdoro, Kota Surabaya, Jawa Timur',
    hours: 'Setiap hari · 10:00 – 23:30 WIB',
    studios: 'Studio 1 & 2 Reguler · Studio 3 Premiere',
    position: { lat: -7.26239, lng: 112.73901 },
  },
];

const state = {
  user: null,
  profile: null,
  viewAsClient: false, // Allows authenticated admin to switch into Client Demo view in 1 click
  adminTab: 'film',
  activeBranchId: 'ngawi',
  today: new Intl.DateTimeFormat('en-CA', {
    timeZone: 'Asia/Jakarta',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  }).format(new Date()),
  movies: [],
  showtimes: [],
  ratings: [],
  orders: [],
  notifications: [],
  filters: { genre: '', tanggal: '', rating: '', bintang: '' },
  calYear: new Date().getFullYear(),
  calMonth: new Date().getMonth(),
  slideIndex: 0,
  slidePaused: false,
  slideTimer: null,
  bookingShowtimeId: null,
  selectedSeats: new Set(),
  activeOrderId: null,
  countdownTimer: null,
  unsubPrivate: [],
  googleMap: null,
  mapInfoWindow: null,
  mapMarkers: new Map(),
};

// --- Helpers ---
function esc(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function rupiah(n) {
  return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
}

function durasiText(m) {
  const mins = Number(m || 0);
  const h = Math.floor(mins / 60);
  const r = mins % 60;
  return h > 0 ? `${h}j ${r}m` : `${r}m`;
}

function tanggalIndo(ymd) {
  const [y, m, d] = String(ymd).split('-').map(Number);
  if (!y || !m || !d) return ymd;
  const dt = new Date(Date.UTC(y, m - 1, d));
  return `${HARI[dt.getUTCDay()]}, ${d} ${BULAN[m - 1]} ${y}`;
}

function tanggalPendek(ymd) {
  const [y, m, d] = String(ymd).split('-').map(Number);
  if (!y || !m || !d) return ymd;
  const dt = new Date(Date.UTC(y, m - 1, d));
  const hariSingkat = HARI[dt.getUTCDay()].slice(0, 3);
  return `${hariSingkat}, ${d} ${BULAN_PENDEK[m - 1]}`;
}

function activeBranch() {
  return CINEMA_BRANCHES.find((b) => b.id === state.activeBranchId) || CINEMA_BRANCHES[0];
}

function posterBg(movie) {
  if (movie.poster) return `url('${esc(movie.poster)}')`;
  return 'linear-gradient(135deg,#7a1f1f,#2b0f0f)';
}

function showToast(msg, type = 'ok') {
  const stack = document.getElementById('toast-stack');
  const el = document.createElement('div');
  el.className = `toast-item ${type === 'err' ? 'is-err' : 'is-ok'}`;
  el.textContent = msg;
  stack.appendChild(el);
  setTimeout(() => el.remove(), 4200);
}

function showAuthFallbackBanner(url, message) {
  const banner = document.getElementById('auth-fallback-banner');
  banner.innerHTML = `
    <div>
      <strong>Masuk dengan Google</strong><br>
      <small class="text-muted">${esc(message || 'Popup login diblokir atau berjalan di jendela pratinjau. Buka langsung di tab browser untuk masuk.')}</small>
    </div>
    <a class="btn btn-sm btn-accent" href="${esc(url)}" target="_blank" rel="noopener noreferrer">Open in Browser to Sign In</a>
  `;
  banner.classList.remove('d-none');
}

function hideAuthFallbackBanner() {
  document.getElementById('auth-fallback-banner').classList.add('d-none');
}

async function apiFetch(url, options = {}) {
  const headers = { 'Content-Type': 'application/json', ...(options.headers || {}) };
  if (auth.currentUser) {
    const token = await auth.currentUser.getIdToken();
    headers.Authorization = `Bearer ${token}`;
  }
  const resp = await fetch(url, { ...options, headers });
  const data = await resp.json().catch(() => ({}));
  if (!resp.ok) {
    throw new Error(data.error || `Permintaan gagal (${resp.status})`);
  }
  return data;
}

async function requireSignedIn() {
  if (auth.currentUser) return auth.currentUser;
  const res = await signInWithGoogle();
  if (res.redirected) return null;
  if (res.needsStandaloneBrowser) {
    showAuthFallbackBanner(res.standaloneUrl);
    showToast('Buka halaman di browser baru untuk masuk dengan Google.', 'err');
    return null;
  }
  hideAuthFallbackBanner();
  return res.user || null;
}

// --- Native <dialog> Light-Dismiss Fallback (Safari) & Close Reset ---
function initDialogs() {
  const dialogs = document.querySelectorAll('dialog.cinema-dialog');
  for (const dialog of dialogs) {
    dialog.addEventListener('close', () => {
      dialog.returnValue = '';
      if (dialog.id === 'modal-checkout' && state.countdownTimer) {
        clearInterval(state.countdownTimer);
        state.countdownTimer = null;
      }
    });
    dialog.querySelectorAll('[data-close-dialog]').forEach((btn) => {
      btn.addEventListener('click', () => dialog.close());
    });
  }

  if (!('closedBy' in HTMLDialogElement.prototype)) {
    const outside = (e, dialog) => {
      const r = dialog.getBoundingClientRect();
      return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
    };
    for (const dialog of document.querySelectorAll('dialog[closedby="any"]')) {
      let pressedOutside = false;
      dialog.addEventListener('pointerdown', (e) => {
        pressedOutside = outside(e, dialog);
      });
      dialog.addEventListener('pointerup', (e) => {
        if (pressedOutside && outside(e, dialog)) dialog.close();
      });
    }
  }
}

// --- Custom Dropdowns & Visual Calendar Picker (Ported from kalender.js) ---
function closeAllDropdowns() {
  document.querySelectorAll('.custom-dd.is-open').forEach((dd) => {
    dd.classList.remove('is-open');
    dd.querySelector('.filter-btn')?.setAttribute('aria-expanded', 'false');
  });
}

function initCustomDropdowns() {
  document.querySelectorAll('.custom-dd').forEach((dd) => {
    const btn = dd.querySelector('.filter-btn');
    btn?.addEventListener('click', (e) => {
      e.stopPropagation();
      const wasOpen = dd.classList.contains('is-open');
      closeAllDropdowns();
      if (!wasOpen) {
        dd.classList.add('is-open');
        btn.setAttribute('aria-expanded', 'true');
      }
    });
  });

  document.addEventListener('click', (e) => {
    if (!e.target.closest('.custom-dd')) closeAllDropdowns();
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeAllDropdowns();
  });

  // Static star-rating menu items
  document.getElementById('dd-bintang-menu').addEventListener('click', (e) => {
    const item = e.target.closest('.dropdown-item');
    if (!item) return;
    setFilterValue('bintang', item.dataset.val || '', item.textContent);
    closeAllDropdowns();
  });

  document.getElementById('dd-genre-menu').addEventListener('click', (e) => {
    const item = e.target.closest('.dropdown-item');
    if (!item) return;
    setFilterValue('genre', item.dataset.val || '', item.textContent);
    closeAllDropdowns();
  });

  document.getElementById('dd-rating-menu').addEventListener('click', (e) => {
    const item = e.target.closest('.dropdown-item');
    if (!item) return;
    setFilterValue('rating', item.dataset.val || '', item.textContent);
    closeAllDropdowns();
  });

  document.getElementById('reset-filter').addEventListener('click', () => {
    state.filters = { genre: '', tanggal: '', rating: '', bintang: '' };
    updateDropdownLabel('genre', '', 'Semua genre');
    updateDropdownLabel('tanggal', '', 'Semua tanggal');
    updateDropdownLabel('rating', '', 'Semua usia');
    updateDropdownLabel('bintang', '', 'Semua bintang');
    renderCatalog();
  });
}

function updateDropdownLabel(key, val, text) {
  const dd = document.querySelector(`.custom-dd[data-dd="${key}"]`);
  if (!dd) return;
  const btn = dd.querySelector('.filter-btn');
  const label = dd.querySelector('.filter-nilai');
  if (label) label.textContent = text;
  btn?.classList.toggle('aktif', val !== '');
  dd.querySelectorAll('.dropdown-item').forEach((item) => {
    item.classList.toggle('active', (item.dataset.val || '') === val);
  });
}

function setFilterValue(key, val, text) {
  state.filters[key] = val;
  const defaults = {
    genre: 'Semua genre',
    tanggal: 'Semua tanggal',
    rating: 'Semua usia',
    bintang: 'Semua bintang',
  };
  updateDropdownLabel(key, val, val ? text : defaults[key]);
  renderCatalog();
}

function renderCalendarWidget(availableDates) {
  const wadah = document.getElementById('kalender-widget');
  if (!wadah) return;
  const sorted = [...availableDates].sort();
  const availSet = new Set(sorted);

  if (sorted.length) {
    const first = sorted[0].split('-').map(Number);
    const last = sorted[sorted.length - 1].split('-').map(Number);
    const curIdx = state.calYear * 12 + state.calMonth;
    const minIdx = first[0] * 12 + (first[1] - 1);
    const maxIdx = last[0] * 12 + (last[1] - 1);
    if (curIdx < minIdx || curIdx > maxIdx) {
      state.calYear = first[0];
      state.calMonth = first[1] - 1;
    }
  }

  const tahun = state.calYear;
  const bulan = state.calMonth;
  const firstParts = sorted.length ? sorted[0].split('-').map(Number) : [tahun, bulan + 1];
  const lastParts = sorted.length ? sorted[sorted.length - 1].split('-').map(Number) : [tahun, bulan + 1];
  const curIdx = tahun * 12 + bulan;
  const minIdx = firstParts[0] * 12 + (firstParts[1] - 1);
  const maxIdx = lastParts[0] * 12 + (lastParts[1] - 1);

  const kosongAwal = (new Date(tahun, bulan, 1).getDay() + 6) % 7;
  const jumlahHari = new Date(tahun, bulan + 1, 0).getDate();
  const dua = (n) => String(n).padStart(2, '0');

  let html = `
    <div class="kal-kepala">
      <button type="button" class="kal-nav" data-kal-nav="-1" aria-label="Bulan sebelumnya"${curIdx <= minIdx ? ' disabled' : ''}>‹</button>
      <strong>${BULAN[bulan]} ${tahun}</strong>
      <button type="button" class="kal-nav" data-kal-nav="1" aria-label="Bulan berikutnya"${curIdx >= maxIdx ? ' disabled' : ''}>›</button>
    </div>
    <div class="kal-grid">
      ${HARI_KAL.map((h) => `<div class="kal-nama">${h}</div>`).join('')}
      ${'<span></span>'.repeat(kosongAwal)}
  `;

  for (let h = 1; h <= jumlahHari; h++) {
    const tgl = `${tahun}-${dua(bulan + 1)}-${dua(h)}`;
    const ada = availSet.has(tgl);
    const dipilih = state.filters.tanggal === tgl;
    const hariIni = tgl === state.today;
    html += `<button type="button" class="kal-hari${ada ? ' ada' : ''}${dipilih ? ' dipilih' : ''}${hariIni ? ' hari-ini' : ''}"${ada ? ` data-kal-tgl="${tgl}"` : ' disabled'}>${h}</button>`;
  }

  html += `
    </div>
    <div class="kal-bawah">
      <button type="button" class="btn btn-link btn-sm text-decoration-none" data-kal-semua>Semua tanggal</button>
    </div>
  `;
  wadah.innerHTML = html;

  wadah.querySelectorAll('[data-kal-nav]').forEach((btn) => {
    btn.addEventListener('click', (e) => {
      e.stopPropagation();
      state.calMonth += Number(btn.dataset.kalNav);
      if (state.calMonth < 0) {
        state.calMonth = 11;
        state.calYear--;
      }
      if (state.calMonth > 11) {
        state.calMonth = 0;
        state.calYear++;
      }
      renderCalendarWidget(sorted);
    });
  });

  wadah.querySelectorAll('[data-kal-tgl]').forEach((btn) => {
    btn.addEventListener('click', (e) => {
      e.stopPropagation();
      const tgl = btn.dataset.kalTgl;
      const next = state.filters.tanggal === tgl ? '' : tgl;
      setFilterValue('tanggal', next, next ? tanggalPendek(next) : 'Semua tanggal');
      closeAllDropdowns();
    });
  });

  wadah.querySelector('[data-kal-semua]')?.addEventListener('click', (e) => {
    e.stopPropagation();
    setFilterValue('tanggal', '', 'Semua tanggal');
    closeAllDropdowns();
  });
}

// --- Lokasi Bioskop + Interactive Google Map ---
function renderBranchList() {
  const listEl = document.getElementById('branch-list');
  const branch = activeBranch();
  document.getElementById('nav-branch-name').textContent = branch.shortName;
  document.getElementById('active-branch-kicker').textContent = branch.shortName;
  const gmapsLink = document.getElementById('btn-open-gmaps');
  if (gmapsLink) {
    gmapsLink.href = `https://www.google.com/maps/search/?api=1&query=${branch.position.lat},${branch.position.lng}`;
  }

  listEl.innerHTML = CINEMA_BRANCHES.map(
    (b) => `
    <button type="button" class="branch-card${b.id === state.activeBranchId ? ' is-active' : ''}" data-branch="${esc(b.id)}">
      <div class="d-flex justify-content-between align-items-center mb-1">
        <strong class="text-light">${esc(b.name)}</strong>
        ${b.id === state.activeBranchId ? '<span class="badge bg-warning text-dark">Dipilih</span>' : ''}
      </div>
      <div class="small text-muted mb-1">${esc(b.address)}</div>
      <div class="small text-warning">${esc(b.hours)} · ${esc(b.studios)}</div>
    </button>
  `,
  ).join('');

  listEl.querySelectorAll('[data-branch]').forEach((btn) => {
    btn.addEventListener('click', () => selectBranch(btn.dataset.branch));
  });
}

function selectBranch(branchId) {
  state.activeBranchId = branchId;
  renderBranchList();
  const branch = activeBranch();
  if (state.googleMap) {
    state.googleMap.panTo(branch.position);
    state.googleMap.setZoom(15);
    const marker = state.mapMarkers.get(branch.id);
    if (marker && state.mapInfoWindow) {
      state.mapInfoWindow.setContent(
        `<div style="color:#1b1916;font-family:Plus Jakarta Sans,sans-serif;max-width:240px;">
          <strong style="font-size:14px;">${esc(branch.name)}</strong><br>
          <span style="font-size:12px;color:#555;">${esc(branch.address)}</span><br>
          <span style="font-size:11px;color:#86121b;font-weight:600;">${esc(branch.hours)}</span>
        </div>`,
      );
      state.mapInfoWindow.open({ anchor: marker, map: state.googleMap });
    }
  }
}

function showMapError(msg) {
  const banner = document.getElementById('maps-error-banner');
  if (!banner) return;
  banner.textContent = msg;
  banner.classList.remove('d-none');
}

async function initCinemaMap() {
  renderBranchList();
  document.getElementById('nav-branch-pill')?.addEventListener('click', () => {
    document.getElementById('lokasi-bioskop')?.scrollIntoView({ behavior: 'smooth' });
  });

  const apiKey = import.meta.env.VITE_GOOGLE_MAPS_API_KEY || '';
  const mapId = import.meta.env.VITE_GOOGLE_MAPS_MAP_ID || 'DEMO_MAP_ID';
  const mapEl = document.getElementById('cinema-map');
  if (!mapEl) return;

  window.gm_authFailure = () => {
    showMapError('Peta tidak dapat dimuat karena autentikasi peta gagal. Periksa pembatasan API key atau muat ulang halaman.');
  };

  if (!apiKey) {
    showMapError('Peta interaktif sedang tidak tersedia. Kamu tetap bisa membuka lokasi langsung di Google Maps lewat tombol di atas.');
    return;
  }

  try {
    setMapsOptions({ key: apiKey, v: 'weekly', language: 'id', region: 'ID' });
    const { Map: GoogleMap, InfoWindow } = await importMapsLibrary('maps');
    const { AdvancedMarkerElement, PinElement } = await importMapsLibrary('marker');

    const initial = activeBranch();
    const map = new GoogleMap(mapEl, {
      center: initial.position,
      zoom: 15,
      mapId,
      gestureHandling: 'cooperative',
      internalUsageAttributionIds: ['gmp_git_agentskills_v1'],
    });
    const infoWindow = new InfoWindow();
    state.googleMap = map;
    state.mapInfoWindow = infoWindow;

    for (const b of CINEMA_BRANCHES) {
      const pin = new PinElement({
        background: '#cf2532',
        borderColor: '#e6b85c',
        glyphColor: '#ffffff',
        glyphText: '🎬',
      });
      const marker = new AdvancedMarkerElement({
        map,
        position: b.position,
        title: b.name,
        content: pin,
      });
      marker.addEventListener('gmp-click', () => selectBranch(b.id));
      state.mapMarkers.set(b.id, marker);
    }

    selectBranch(initial.id);
  } catch (err) {
    console.error('Maps load error:', err);
    showMapError('Gagal memuat peta interaktif. Gunakan tombol Petunjuk Arah di Google Maps di atas.');
  }
}

// --- Catalog Computation ---
function ratingSummary(movieId) {
  const list = state.ratings.filter((r) => r.movieId === movieId);
  if (list.length === 0) return { avg: null, count: 0 };
  const sum = list.reduce((acc, r) => acc + Number(r.stars || 0), 0);
  return { avg: Math.round((sum / list.length) * 10) / 10, count: list.length };
}

function userRatingFor(movieId) {
  if (!state.user) return 0;
  const found = state.ratings.find((r) => r.movieId === movieId && r.ownerId === state.user.uid);
  return found ? Number(found.stars) : 0;
}

function renderStarsHtml(avg, count) {
  if (!avg) return '<span class="text-muted small">Belum ada rating</span>';
  const full = Math.round(avg);
  const stars = '★'.repeat(full) + '☆'.repeat(5 - full);
  return `<span class="text-warning">${stars}</span> <strong class="small">${avg.toFixed(1)}</strong> <span class="text-muted small">(${count})</span>`;
}

function activeCatalog() {
  const activeShowtimes = state.showtimes
    .filter((s) => s.date >= state.today)
    .sort((a, b) => a.date.localeCompare(b.date) || a.time.localeCompare(b.time));

  const byMovie = new Map();
  for (const s of activeShowtimes) {
    if (!byMovie.has(s.movieId)) byMovie.set(s.movieId, []);
    byMovie.get(s.movieId).push(s);
  }

  return [...state.movies]
    .sort((a, b) => a.title.localeCompare(b.title))
    .map((m) => {
      const jadwal = byMovie.get(m.id) || [];
      const perTanggal = {};
      for (const s of jadwal) {
        if (!perTanggal[s.date]) perTanggal[s.date] = [];
        perTanggal[s.date].push(s);
      }
      const { avg, count } = ratingSummary(m.id);
      return { ...m, jadwal, perTanggal, avgRating: avg, ratingCount: count };
    })
    .filter((m) => m.jadwal.length > 0);
}

// --- Rendering: Navbar ---
function renderNav() {
  const el = document.getElementById('nav-actions');
  if (!state.user) {
    el.innerHTML = `
      <button type="button" class="btn btn-sm btn-outline-light rounded-pill" id="btn-open-login-guide">
        Panduan Admin / Demo
      </button>
      <button type="button" class="btn btn-sm btn-accent rounded-pill" id="btn-google-signin">
        Masuk dengan Google
      </button>
    `;
    document.getElementById('btn-open-login-guide').addEventListener('click', () => {
      document.getElementById('modal-login').showModal();
    });
    document.getElementById('btn-google-signin').addEventListener('click', async () => {
      try {
        await requireSignedIn();
      } catch (err) {
        showToast(err.message || 'Gagal masuk.', 'err');
      }
    });
    return;
  }

  const unread = state.notifications.filter((n) => !n.read).length;
  const isAdmin = state.profile?.role === 'admin';
  const showAdminMode = isAdmin && !state.viewAsClient;
  const roleBadge = isAdmin
    ? state.viewAsClient
      ? '<span class="badge bg-warning text-dark">Client Demo</span>'
      : '<span class="badge bg-danger">Admin</span>'
    : '<span class="badge bg-secondary">Client</span>';

  el.innerHTML = `
    ${
      showAdminMode
        ? `
      <button type="button" class="btn btn-sm btn-accent rounded-pill" id="btn-open-admin">⚙ Panel Admin</button>
      <button type="button" class="btn btn-sm btn-outline-light rounded-pill" id="btn-open-laporan">📊 Laporan</button>
      <button type="button" class="btn btn-sm btn-outline-warning rounded-pill" id="btn-toggle-role">👤 Mode Client Demo</button>
    `
        : `
      ${
        isAdmin
          ? '<button type="button" class="btn btn-sm btn-warning text-dark fw-semibold rounded-pill" id="btn-toggle-role">🛡 Kembali ke Admin</button>'
          : '<button type="button" class="btn btn-sm btn-outline-warning rounded-pill" id="btn-open-admin">⚙ Demo Panel Admin</button>'
      }
      <button type="button" class="btn btn-sm btn-outline-light rounded-pill" id="btn-open-riwayat">🎟 Pesanan Saya</button>
      <button type="button" class="btn btn-sm btn-outline-light rounded-pill position-relative" id="btn-open-notif" aria-label="Notifikasi">
        🔔${unread ? `<span class="badge bg-danger position-absolute top-0 start-100 translate-middle rounded-pill">${unread}</span>` : ''}
      </button>
    `
    }
    <span class="small text-muted d-inline-flex align-items-center gap-2 ms-1">
      ${state.user.photoURL ? `<img src="${esc(state.user.photoURL)}" alt="" class="user-avatar" referrerpolicy="no-referrer">` : ''}
      <span class="d-none d-lg-inline">${esc(state.user.displayName || state.user.email)}</span>
      ${roleBadge}
    </span>
    <button type="button" class="btn btn-sm btn-outline-danger rounded-pill" id="btn-signout">Keluar</button>
  `;

  document.getElementById('btn-open-riwayat')?.addEventListener('click', openHistoryModal);
  document.getElementById('btn-open-notif')?.addEventListener('click', openNotifModal);
  document.getElementById('btn-open-admin')?.addEventListener('click', () => {
    state.adminTab = 'film';
    openAdminModal();
  });
  document.getElementById('btn-open-laporan')?.addEventListener('click', () => {
    state.adminTab = 'laporan';
    openAdminModal();
  });
  document.getElementById('btn-toggle-role')?.addEventListener('click', () => {
    state.viewAsClient = !state.viewAsClient;
    renderNav();
    showToast(
      state.viewAsClient
        ? 'Berpindah ke tampilan Client Demo (pesan tiket, e-ticket, rating).'
        : 'Kembali ke tampilan Panel Admin.',
    );
  });
  document.getElementById('btn-signout').addEventListener('click', async () => {
    state.viewAsClient = false;
    await signOutUser();
    showToast('Berhasil keluar. Klik Masuk dengan Google untuk pilih akun lain.');
  });
}

// --- Rendering: Hero Slider ---
function renderSlider(catalog) {
  const sec = document.getElementById('slider-section');
  if (!catalog.length) {
    sec.innerHTML = '';
    return;
  }
  if (state.slideIndex >= catalog.length) state.slideIndex = 0;

  sec.innerHTML = `
    <div class="slider-wrap" id="slider-wrap">
      <div class="slider" id="slider" role="region" aria-roledescription="carousel" aria-label="Film unggulan sedang tayang">
        ${catalog
          .map(
            (m, idx) => `
          <div class="slide${idx === state.slideIndex ? ' is-active' : ''}" style="--poster:${posterBg(m)}">
            <div class="info">
              <div class="slide-tag">🎬 Sedang Tayang</div>
              <h1>${esc(m.title)}</h1>
              <p class="text-muted mb-2">${esc(m.genre)} · ⏱ ${durasiText(m.durationMinutes)}<span class="age">${esc(m.ageRating)}</span></p>
              <p class="mb-2">${renderStarsHtml(m.avgRating, m.ratingCount)}</p>
              <p class="sinopsis">${esc(m.synopsis)}</p>
              <button type="button" class="btn btn-accent" data-book-showtime="${esc(m.jadwal[0].id)}">🎟 Pesan Tiket</button>
            </div>
            ${
              m.poster
                ? `<img class="cover" src="${esc(m.poster)}" alt="Poster ${esc(m.title)}" draggable="false">`
                : `<div class="cover-ph" style="background:${posterBg(m)}"></div>`
            }
          </div>
        `,
          )
          .join('')}
      </div>
      <button type="button" class="slider-btn prev" id="slide-prev" aria-label="Slide sebelumnya">‹</button>
      <button type="button" class="slider-btn next" id="slide-next" aria-label="Slide berikutnya">›</button>
      <div class="slider-controls">
        <div class="dots" id="slide-dots">
          ${catalog
            .map(
              (m, idx) =>
                `<button type="button" class="${idx === state.slideIndex ? 'on' : ''}" data-slide="${idx}" aria-label="Pilih film ${esc(m.title)}"></button>`,
            )
            .join('')}
        </div>
      </div>
    </div>
  `;

  const wrap = sec.querySelector('#slider-wrap');
  wrap?.addEventListener('mouseenter', () => {
    state.slidePaused = true;
    wrap.classList.add('is-paused');
  });
  wrap?.addEventListener('mouseleave', () => {
    state.slidePaused = false;
    wrap.classList.remove('is-paused');
  });
  sec.querySelector('#slide-prev')?.addEventListener('click', () => stepSlide(-1, catalog.length));
  sec.querySelector('#slide-next')?.addEventListener('click', () => stepSlide(1, catalog.length));
  sec.querySelectorAll('[data-slide]').forEach((btn) => {
    btn.addEventListener('click', () => {
      state.slideIndex = Number(btn.dataset.slide);
      renderSlider(activeCatalog());
      resetSlideTimer();
    });
  });
  sec.querySelectorAll('[data-book-showtime]').forEach((btn) => {
    btn.addEventListener('click', () => openSeatModal(btn.dataset.bookShowtime));
  });
}

function stepSlide(delta, total) {
  if (!total) return;
  state.slideIndex = (state.slideIndex + delta + total) % total;
  renderSlider(activeCatalog());
  resetSlideTimer();
}

function resetSlideTimer() {
  if (state.slideTimer) clearInterval(state.slideTimer);
  state.slideTimer = null;
  state.slideTimer = setInterval(() => {
    if (state.slidePaused) return;
    const cat = activeCatalog();
    if (cat.length > 1) {
      state.slideIndex = (state.slideIndex + 1) % cat.length;
      renderSlider(cat);
    }
  }, 6000);
}

// --- Rendering: Filters & Movie Grid ---
function syncFilterMenus(catalog) {
  const genres = [...new Set(catalog.map((m) => m.genre))].sort();
  const ratings = [...new Set(catalog.map((m) => m.ageRating).filter((r) => r && r.toUpperCase() !== 'SU'))].sort();
  const dates = [...new Set(catalog.flatMap((m) => Object.keys(m.perTanggal)))].sort();

  const fillMenu = (id, allLabel, items, currentVal) => {
    const ul = document.getElementById(id);
    if (!ul) return;
    ul.innerHTML =
      `<li><button type="button" class="dropdown-item${currentVal === '' ? ' active' : ''}" data-val="">${allLabel}</button></li>` +
      items
        .map(
          (v) =>
            `<li><button type="button" class="dropdown-item${currentVal === v ? ' active' : ''}" data-val="${esc(v)}">${esc(v)}</button></li>`,
        )
        .join('');
  };

  fillMenu('dd-genre-menu', 'Semua genre', genres, state.filters.genre);
  fillMenu('dd-rating-menu', 'Semua usia', ratings, state.filters.rating);
  renderCalendarWidget(dates);
}

function renderCatalog() {
  const catalog = activeCatalog();
  syncFilterMenus(catalog);
  renderSlider(catalog);

  const { genre, tanggal, rating, bintang } = state.filters;
  const filtered = catalog.filter((m) => {
    if (genre && m.genre !== genre) return false;
    if (rating && m.ageRating !== rating) return false;
    if (tanggal && !m.perTanggal[tanggal]) return false;
    if (bintang && (!m.avgRating || m.avgRating < Number(bintang))) return false;
    return true;
  });

  document.getElementById('jumlah-film').textContent = String(filtered.length);
  const grid = document.getElementById('movie-grid');
  const empty = document.getElementById('film-kosong');

  if (!filtered.length) {
    grid.innerHTML = '';
    empty.classList.remove('d-none');
    return;
  }
  empty.classList.add('d-none');

  grid.innerHTML = filtered
    .map((m) => {
      const dateEntries = Object.entries(m.perTanggal).filter(([d]) => !tanggal || d === tanggal);
      return `
        <div class="col-6 col-md-4 col-lg-3 film-item">
          <div class="card-dark film-card h-100">
            <div class="poster">
              <div class="poster-media" style="background-image:${posterBg(m)}"></div>
              <span class="badge-rate">${esc(m.ageRating)}</span>
              <span class="badge-dur">⏱ ${durasiText(m.durationMinutes)}</span>
            </div>
            <div class="p-3">
              <h6 class="fw-bold mb-1">${esc(m.title)}</h6>
              <div class="text-muted small mb-1">${esc(m.genre)} · ${m.durationMinutes} menit</div>
              <div class="mb-2">${renderStarsHtml(m.avgRating, m.ratingCount)}</div>
              ${dateEntries
                .map(
                  ([d, list]) => `
                <div class="tgl">
                  <div class="small text-muted mt-2 mb-1">${esc(tanggalIndo(d))}</div>
                  ${list
                    .map((s) => {
                      const booked = Array.isArray(s.bookedSeats) ? s.bookedSeats.length : 0;
                      const sisa = Math.max(0, (s.capacity || 24) - booked);
                      return sisa > 0
                        ? `<button type="button" class="chip border-0" data-book-showtime="${esc(s.id)}" title="${esc(s.studioName)} (${esc(s.studioType)}) · Sisa ${sisa} kursi">${esc(s.time)} · ${rupiah(s.price)}</button>`
                        : '<span class="chip opacity-50">Penuh</span>';
                    })
                    .join('')}
                </div>
              `,
                )
                .join('')}
            </div>
          </div>
        </div>
      `;
    })
    .join('');

  grid.querySelectorAll('[data-book-showtime]').forEach((btn) => {
    btn.addEventListener('click', () => openSeatModal(btn.dataset.bookShowtime));
  });
}

// --- Modal 1: Seat Picker ---
function openSeatModal(showtimeId) {
  state.bookingShowtimeId = showtimeId;
  state.selectedSeats.clear();
  renderSeatModal();
  const dialog = document.getElementById('modal-pesan');
  if (!dialog.open) dialog.showModal();
}

function renderSeatModal() {
  const s = state.showtimes.find((x) => x.id === state.bookingShowtimeId);
  const body = document.getElementById('modal-pesan-body');
  if (!s) {
    body.innerHTML = '<p class="text-muted">Jadwal tidak ditemukan.</p>';
    return;
  }

  const branch = activeBranch();
  const booked = new Set(Array.isArray(s.bookedSeats) ? s.bookedSeats : []);
  for (const seat of [...state.selectedSeats]) {
    if (booked.has(seat)) state.selectedSeats.delete(seat);
  }
  const chosen = [...state.selectedSeats].sort();
  const total = chosen.length * Number(s.price || 0);

  body.innerHTML = `
    <div class="row g-4">
      <div class="col-lg-8">
        <h5 class="fw-bold mb-1">${esc(s.movieTitle)}</h5>
        <p class="text-muted small mb-3">📍 ${esc(branch.shortName)} · ${esc(s.studioName)} (${esc(s.studioType)}) · ${esc(tanggalIndo(s.date))} · ${esc(s.time)}</p>
        <div class="screen-wrap">
          <div class="screen"></div>
          <span class="screen-label">Layar Bioskop</span>
        </div>
        <div class="seat-legend mb-3">
          <span>⬜ Tersedia</span>
          <span>🟥 Dipilih</span>
          <span>⬛ Terjual</span>
        </div>
        <div class="d-flex flex-column align-items-center gap-2">
          ${ROWS.map(
            (r) => `
            <div class="d-flex gap-2">
              ${COLS.map((c) => {
                const code = `${r}${c}`;
                const taken = booked.has(code);
                const selected = state.selectedSeats.has(code);
                return `<button type="button" class="seat-btn${selected ? ' is-selected' : ''}" data-seat="${code}" ${taken ? 'disabled' : ''}>${code}</button>`;
              }).join('')}
            </div>
          `,
          ).join('')}
        </div>
      </div>
      <div class="col-lg-4">
        <div class="sim-box h-100 d-flex flex-column justify-content-between">
          <div>
            <h6 class="fw-bold mb-3">🎟 Ringkasan Pesanan</h6>
            <div class="small text-muted mb-3">
              <strong class="text-warning d-block mb-1">📍 ${esc(branch.name)}</strong>
              ${
                state.user
                  ? `<strong class="text-light">${esc(state.user.displayName || state.user.email)}</strong><br>${esc(state.user.email)}`
                  : 'Masuk dengan Google saat menekan tombol lanjut.'
              }
            </div>
            <div class="d-flex justify-content-between mb-2">
              <span class="text-muted">Kursi</span>
              <strong>${chosen.length ? chosen.join(', ') : '-'}</strong>
            </div>
            <div class="d-flex justify-content-between mb-3 pt-2 border-top border-secondary border-opacity-25">
              <span class="text-muted">Total</span>
              <strong class="text-warning fs-5">${rupiah(total)}</strong>
            </div>
          </div>
          <div>
            <button type="button" class="btn btn-accent w-100" id="btn-submit-order" ${chosen.length === 0 ? 'disabled' : ''}>
              ${state.user ? 'Lanjut ke Pembayaran →' : 'Masuk & Lanjut Bayar →'}
            </button>
            <div class="small text-muted text-center mt-2">Maksimal 6 kursi per pesanan · ditahan 15 menit</div>
          </div>
        </div>
      </div>
    </div>
  `;

  body.querySelectorAll('[data-seat]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const code = btn.dataset.seat;
      if (state.selectedSeats.has(code)) {
        state.selectedSeats.delete(code);
      } else {
        if (state.selectedSeats.size >= 6) {
          showToast('Maksimal 6 kursi per transaksi.', 'err');
          return;
        }
        state.selectedSeats.add(code);
      }
      renderSeatModal();
    });
  });

  body.querySelector('#btn-submit-order')?.addEventListener('click', async (e) => {
    const btn = e.currentTarget;
    btn.disabled = true;
    try {
      const user = await requireSignedIn();
      if (!user) {
        btn.disabled = false;
        return;
      }
      const { order } = await apiFetch('/api/orders', {
        method: 'POST',
        body: JSON.stringify({ showtimeId: s.id, seats: [...state.selectedSeats] }),
      });
      document.getElementById('modal-pesan').close();
      openCheckoutModal(order.id, order);
      showToast('Kursi berhasil ditahan selama 15 menit.');
    } catch (err) {
      showToast(err.message || 'Gagal membuat pesanan.', 'err');
      btn.disabled = false;
    }
  });
}

// --- Modal 2: Checkout & JomokPay Simulator ---
function openCheckoutModal(orderId, fallbackOrder = null) {
  state.activeOrderId = orderId;
  renderCheckoutModal(fallbackOrder);
  const dialog = document.getElementById('modal-checkout');
  if (!dialog.open) dialog.showModal();
}

async function renderCheckoutModal(fallbackOrder = null) {
  const order = state.orders.find((o) => o.id === state.activeOrderId) || fallbackOrder;
  const body = document.getElementById('modal-checkout-body');
  if (state.countdownTimer) {
    clearInterval(state.countdownTimer);
    state.countdownTimer = null;
  }
  if (!order) {
    body.innerHTML = '<p class="text-muted">Memuat pesanan...</p>';
    return;
  }
  if (order.status === 'lunas') {
    document.getElementById('modal-checkout').close();
    openTicketModal(order.id, order);
    return;
  }
  if (order.status === 'batal') {
    body.innerHTML = '<div class="alert alert-warning">Pesanan ini sudah dibatalkan atau melewati batas waktu.</div>';
    return;
  }

  const branch = activeBranch();
  const methods = [
    { name: 'QRIS', desc: 'Scan QR atau bayar instan via simulator JomokPay' },
    { name: 'Transfer BCA', desc: 'Virtual Account BCA' },
    { name: 'Transfer Mandiri', desc: 'Virtual Account Mandiri' },
    { name: 'Tunai di Kasir', desc: 'Tunjukkan kode pesanan di loket bioskop' },
  ];

  const vaNumber = `8808${order.paymentCode.replace(/[^0-9A-F]/gi, '').slice(0, 10)}`;

  body.innerHTML = `
    <div class="row g-4">
      <div class="col-lg-7">
        ${
          !order.paymentMethod
            ? `
          <h6 class="fw-bold mb-3">Pilih Metode Pembayaran</h6>
          <div class="d-grid gap-2">
            ${methods
              .map(
                (m) => `
              <button type="button" class="btn btn-outline-light text-start p-3 rounded-3" data-pick-method="${esc(m.name)}">
                <strong>${esc(m.name)}</strong><br>
                <small class="text-muted">${esc(m.desc)}</small>
              </button>
            `,
              )
              .join('')}
          </div>
        `
            : `
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold mb-0">${esc(order.paymentMethod)}</h6>
            <button type="button" class="btn btn-link btn-sm p-0" id="btn-change-method">Ganti metode</button>
          </div>
          <div class="sim-box text-center mb-3">
            ${
              order.paymentCategory === 'qris'
                ? `
              <div id="checkout-qr" class="bg-white p-2 d-inline-block rounded-3 mb-2"></div>
              <p class="small text-muted mb-2">Nominal <strong>${rupiah(order.totalAmount)}</strong> · Kode <code>${esc(order.paymentCode)}</code></p>
            `
                : order.paymentCategory === 'transfer'
                  ? `
              <small class="text-muted">Nomor Virtual Account ${esc(order.paymentMethod)}</small>
              <div class="fs-4 fw-bold my-1">${esc(vaNumber)}</div>
              <button type="button" class="btn btn-sm btn-outline-light mb-2" id="btn-copy-va">Salin Nomor VA</button>
              <p class="small text-muted mb-0">Transfer tepat ${rupiah(order.totalAmount)}</p>
            `
                  : `
              <small class="text-muted">Tunjukkan kode ini ke kasir ${esc(branch.shortName)}</small>
              <div class="fs-3 fw-bold my-2 text-warning">${esc(order.paymentCode)}</div>
              <p class="small text-muted mb-0">Admin akan mengonfirmasi pembayaranmu di Panel Admin → Tab Pesanan.</p>
            `
            }
          </div>
          ${
            order.paymentCategory !== 'tunai'
              ? `
            <form id="form-sim-pay" class="sim-box">
              <div class="small fw-semibold mb-2">⚡ Simulator JomokPay (Demo PIN: <code>123456</code>)</div>
              <div class="input-group">
                <input type="password" inputmode="numeric" maxlength="6" class="form-control bg-dark text-light border-secondary" id="sim-pin" placeholder="Masukkan PIN 123456" value="123456" required>
                <button type="submit" class="btn btn-accent">Bayar Sekarang</button>
              </div>
            </form>
          `
              : ''
          }
        `
        }
      </div>
      <div class="col-lg-5">
        <div class="sim-box">
          <div class="text-center mb-3">
            <small class="text-muted">Selesaikan pembayaran dalam</small>
            <div class="timer" id="checkout-timer">--:--</div>
          </div>
          <h6 class="fw-bold mb-1">${esc(order.movieTitle)}</h6>
          <p class="small text-muted mb-3">
            📍 ${esc(branch.shortName)}<br>
            ${esc(order.studioName)} · ${esc(tanggalIndo(order.date))} · ${esc(order.time)}<br>
            Kursi: <strong>${esc((order.seats || []).join(', '))}</strong> (${(order.seats || []).length} tiket)
          </p>
          <div class="d-flex justify-content-between pt-2 border-top border-secondary border-opacity-25 mb-3">
            <span>Total Bayar</span>
            <strong class="text-warning fs-5">${rupiah(order.totalAmount)}</strong>
          </div>
          <button type="button" class="btn btn-sm btn-outline-danger w-100" id="btn-cancel-order">Batalkan Pesanan</button>
        </div>
      </div>
    </div>
  `;

  if (order.paymentCategory === 'qris') {
    const qrBox = body.querySelector('#checkout-qr');
    if (qrBox) {
      const canvas = document.createElement('canvas');
      await QRCode.toCanvas(canvas, `JOMOKPAY|${order.paymentCode}|${order.totalAmount}`, {
        width: 170,
        margin: 1,
      });
      qrBox.appendChild(canvas);
    }
  }

  const updateTimer = () => {
    const tEl = document.getElementById('checkout-timer');
    if (!tEl) return;
    const rem = Math.max(0, Math.floor((order.expiresAt - Date.now()) / 1000));
    const mm = String(Math.floor(rem / 60)).padStart(2, '0');
    const ss = String(rem % 60).padStart(2, '0');
    tEl.textContent = `${mm}:${ss}`;
  };
  updateTimer();
  state.countdownTimer = setInterval(updateTimer, 1000);

  body.querySelectorAll('[data-pick-method]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      try {
        const { order: updated } = await apiFetch(`/api/orders/${order.id}/method`, {
          method: 'POST',
          body: JSON.stringify({ method: btn.dataset.pickMethod }),
        });
        renderCheckoutModal(updated);
      } catch (err) {
        showToast(err.message, 'err');
      }
    });
  });

  body.querySelector('#btn-change-method')?.addEventListener('click', () => {
    renderCheckoutModal({ ...order, paymentMethod: '', paymentCategory: '' });
  });

  body.querySelector('#btn-copy-va')?.addEventListener('click', async () => {
    await navigator.clipboard.writeText(vaNumber);
    showToast('Nomor VA disalin.');
  });

  body.querySelector('#form-sim-pay')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const pin = document.getElementById('sim-pin').value.trim();
    const submitBtn = e.currentTarget.querySelector('button[type="submit"]');
    submitBtn.disabled = true;
    try {
      const { order: paid } = await apiFetch(`/api/orders/${order.id}/pay`, {
        method: 'POST',
        body: JSON.stringify({ pin }),
      });
      showToast('Pembayaran berhasil! E-Ticket siap.');
      document.getElementById('modal-checkout').close();
      openTicketModal(paid.id, paid);
    } catch (err) {
      showToast(err.message, 'err');
      submitBtn.disabled = false;
    }
  });

  body.querySelector('#btn-cancel-order')?.addEventListener('click', async () => {
    try {
      await apiFetch(`/api/orders/${order.id}/cancel`, { method: 'POST' });
      document.getElementById('modal-checkout').close();
      showToast('Pesanan dibatalkan dan kursi dilepas kembali.');
    } catch (err) {
      showToast(err.message, 'err');
    }
  });
}

// --- Modal 3: E-Ticket & Direct Firestore Star Rating ---
function openTicketModal(orderId, fallbackOrder = null) {
  state.activeOrderId = orderId;
  renderTicketModal(fallbackOrder);
  const dialog = document.getElementById('modal-tiket');
  if (!dialog.open) dialog.showModal();
}

async function renderTicketModal(fallbackOrder = null) {
  const order = state.orders.find((o) => o.id === state.activeOrderId) || fallbackOrder;
  const body = document.getElementById('modal-tiket-body');
  if (!order) {
    body.innerHTML = '<p class="text-muted">E-ticket tidak ditemukan.</p>';
    return;
  }

  const branch = activeBranch();
  const myStars = userRatingFor(order.movieId);
  const waText = encodeURIComponent(
    `E-Ticket ${branch.shortName}\nFilm: ${order.movieTitle}\nJadwal: ${tanggalIndo(order.date)} ${order.time}\nStudio: ${order.studioName}\nKursi: ${(order.seats || []).join(', ')}\nRef: ${order.paymentRef}`,
  );

  body.innerHTML = `
    <div class="text-center mb-4 no-print">
      <div class="fs-2 text-success mb-1">✔</div>
      <h4 class="fw-bold mb-1">Pembayaran Berhasil!</h4>
      <p class="text-muted small mb-0">${esc(order.paymentMethod)} · Ref ${esc(order.paymentRef)} · ${rupiah(order.totalAmount)}</p>
    </div>

    <div class="d-grid gap-3 mb-4">
      ${(order.seats || [])
        .map((seat, idx) => {
          const code = order.ticketCodes?.[idx] || `${order.paymentRef}-${seat}`;
          return `
            <div class="ticket">
              <div class="main">
                <small class="text-muted text-uppercase">🎟 E-Ticket · ${esc(branch.shortName)} · ${esc(order.studioType || 'Reguler')}</small>
                <h5 class="fw-bold mb-3 mt-1">${esc(order.movieTitle)}</h5>
                <div class="row g-2">
                  <div class="col-5"><small class="text-muted">Tanggal</small><br><strong>${esc(tanggalPendek(order.date))}</strong></div>
                  <div class="col-2"><small class="text-muted">Jam</small><br><strong>${esc(order.time)}</strong></div>
                  <div class="col-3"><small class="text-muted">Studio</small><br><strong>${esc(order.studioName)}</strong></div>
                  <div class="col-2"><small class="text-muted">Kursi</small><br><strong class="fs-5 text-warning">${esc(seat)}</strong></div>
                </div>
                <small class="text-muted d-block mt-2">Atas nama ${esc(order.ownerName)} · ${esc(code)}</small>
              </div>
              <div class="stub"><div class="bg-white p-1 rounded" data-ticket-qr="${esc(code)}"></div></div>
            </div>
          `;
        })
        .join('')}
    </div>

    <div class="sim-box mb-4 no-print d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div>
        <strong class="small d-block">Beri Rating untuk ${esc(order.movieTitle)}</strong>
        <small class="text-muted">${myStars ? `Rating kamu saat ini: ${myStars}/5 bintang` : 'Klik bintang untuk memberi ulasan'}</small>
      </div>
      <div class="star-picker" role="group" aria-label="Pilih rating bintang">
        ${[1, 2, 3, 4, 5]
          .map(
            (n) =>
              `<button type="button" class="star-btn${n <= myStars ? ' is-on' : ''}" data-rate-star="${n}" aria-label="${n} bintang">★</button>`,
          )
          .join('')}
      </div>
    </div>

    <div class="d-flex flex-wrap justify-content-center gap-2 no-print">
      <button type="button" class="btn btn-accent" id="btn-print-ticket">🖨 Cetak / Simpan PDF</button>
      <a href="https://wa.me/?text=${waText}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-success">Kirim ke WhatsApp</a>
    </div>
  `;

  for (const box of body.querySelectorAll('[data-ticket-qr]')) {
    const canvas = document.createElement('canvas');
    await QRCode.toCanvas(canvas, box.dataset.ticketQr, { width: 88, margin: 1 });
    box.appendChild(canvas);
  }

  body.querySelector('#btn-print-ticket')?.addEventListener('click', () => window.print());

  body.querySelectorAll('[data-rate-star]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const stars = Number(btn.dataset.rateStar);
      const user = await requireSignedIn();
      if (!user) return;
      const ratingDocId = `${user.uid}_${order.movieId}`;
      try {
        await setDoc(doc(db, 'ratings', ratingDocId), {
          ownerId: user.uid,
          movieId: order.movieId,
          stars,
          updatedAt: Date.now(),
        });
        showToast(`Rating ${stars} bintang tersimpan!`);
        renderTicketModal(order);
      } catch (err) {
        handleFirestoreError(err, OperationType.WRITE, `ratings/${ratingDocId}`);
      }
    });
  });
}

// --- Modal 4: Pesanan Saya ---
function openHistoryModal() {
  renderHistoryModal();
  const dialog = document.getElementById('modal-riwayat');
  if (!dialog.open) dialog.showModal();
}

function renderHistoryModal() {
  const body = document.getElementById('modal-riwayat-body');
  if (!state.orders.length) {
    body.innerHTML = '<p class="text-muted text-center py-4 mb-0">Belum ada pesanan tiket. Pilih jam tayang di beranda untuk memesan kursi.</p>';
    return;
  }

  const badge = (st) =>
    st === 'lunas'
      ? '<span class="badge bg-success">Lunas</span>'
      : st === 'menunggu'
        ? '<span class="badge bg-warning text-dark">Menunggu Bayar</span>'
        : '<span class="badge bg-secondary">Batal</span>';

  body.innerHTML = `
    <div class="d-grid gap-3">
      ${state.orders
        .map(
          (o) => `
        <div class="sim-box d-flex flex-wrap justify-content-between align-items-center gap-3">
          <div>
            <div class="d-flex align-items-center gap-2 mb-1">
              <strong>${esc(o.movieTitle)}</strong>
              ${badge(o.status)}
            </div>
            <div class="small text-muted">
              ${esc(o.studioName)} · ${esc(tanggalIndo(o.date))} · ${esc(o.time)} · Kursi: <strong>${esc((o.seats || []).join(', '))}</strong>
            </div>
            <div class="small text-warning fw-semibold mt-1">${rupiah(o.totalAmount)}</div>
          </div>
          <div class="d-flex gap-2">
            ${
              o.status === 'menunggu'
                ? `<button type="button" class="btn btn-sm btn-accent" data-open-checkout="${esc(o.id)}">Lanjut Bayar</button>`
                : o.status === 'lunas'
                  ? `<button type="button" class="btn btn-sm btn-outline-light" data-open-ticket="${esc(o.id)}">Lihat E-Ticket &amp; Rating</button>`
                  : ''
            }
          </div>
        </div>
      `,
        )
        .join('')}
    </div>
  `;

  body.querySelectorAll('[data-open-checkout]').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.getElementById('modal-riwayat').close();
      openCheckoutModal(btn.dataset.openCheckout);
    });
  });
  body.querySelectorAll('[data-open-ticket]').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.getElementById('modal-riwayat').close();
      openTicketModal(btn.dataset.openTicket);
    });
  });
}

// --- Modal 5: Notifikasi ---
function openNotifModal() {
  renderNotifModal();
  const dialog = document.getElementById('modal-notifikasi');
  if (!dialog.open) dialog.showModal();
}

function renderNotifModal() {
  const body = document.getElementById('modal-notif-body');
  if (!state.notifications.length) {
    body.innerHTML = '<p class="text-muted text-center py-3 mb-0">Belum ada notifikasi.</p>';
    return;
  }

  body.innerHTML = `
    <div class="d-grid gap-2">
      ${state.notifications
        .map(
          (n) => `
        <div class="sim-box ${n.read ? 'opacity-75' : 'border-warning'}">
          <div class="d-flex justify-content-between align-items-start gap-2">
            <strong class="small">${esc(n.title)}</strong>
            ${
              !n.read
                ? `<button type="button" class="btn btn-link btn-sm p-0 text-warning" data-mark-read="${esc(n.id)}">Tandai dibaca</button>`
                : '<span class="small text-muted">Dibaca</span>'
            }
          </div>
          <p class="small text-muted mb-0 mt-1">${esc(n.body)}</p>
        </div>
      `,
        )
        .join('')}
    </div>
  `;

  body.querySelectorAll('[data-mark-read]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const id = btn.dataset.markRead;
      try {
        await updateDoc(doc(db, 'notifications', id), { read: true });
      } catch (err) {
        handleFirestoreError(err, OperationType.UPDATE, `notifications/${id}`);
      }
    });
  });
}

// --- Modal 6: Panel Admin (4 Tabs: Film, Jadwal, Pesanan, Laporan) ---
async function openAdminModal() {
  const dialog = document.getElementById('modal-admin');
  const body = document.getElementById('modal-admin-body');
  const titleEl = document.getElementById('modal-admin-title');
  const isAdmin = state.profile?.role === 'admin';
  if (titleEl) {
    titleEl.textContent = isAdmin ? 'Panel Admin JOMOKCINEMA' : 'Demo Panel Admin JOMOKCINEMA';
  }
  body.innerHTML = '<p class="text-muted">Memuat panel admin...</p>';
  if (!dialog.open) dialog.showModal();

  try {
    const endpoint = isAdmin ? '/api/admin/overview' : '/api/admin/demo-overview';
    const data = await apiFetch(endpoint);
    renderAdminModal(data);
  } catch (err) {
    body.innerHTML = `<div class="alert alert-danger">${esc(err.message)}</div>`;
  }
}

function renderAdminModal(data) {
  const { demoMode = false, movies, showtimes, orders, stats } = data;
  const body = document.getElementById('modal-admin-body');
  const tab = state.adminTab;

  const demoBannerHtml = demoMode
    ? `
    <div class="alert alert-warning small py-2 mb-3 no-print">
      <strong>Mode Pratinjau Panel Admin (Demo):</strong> Kamu masuk sebagai <code>${esc(state.user?.email || 'Client')}</code>.
      Seluruh 4 tab (Film, Jadwal, Pesanan, Laporan + Cetak PDF) bisa langsung ditinjau, dan kamu bisa mengonfirmasi pesanan <strong>Tunai di Kasir</strong> milikmu sendiri.
      Tambah/hapus katalog asli hanya aktif untuk akun Google Admin pemilik.
    </div>
  `
    : '';

  const tabsHtml = `
    ${demoBannerHtml}
    <div class="admin-tabs no-print">
      <button type="button" class="admin-tab-btn${tab === 'film' ? ' is-active' : ''}" data-admin-tab="film">🎬 Film (${movies.length})</button>
      <button type="button" class="admin-tab-btn${tab === 'jadwal' ? ' is-active' : ''}" data-admin-tab="jadwal">📅 Jadwal (${showtimes.length})</button>
      <button type="button" class="admin-tab-btn${tab === 'pesanan' ? ' is-active' : ''}" data-admin-tab="pesanan">🎟 Pesanan (${orders.length})</button>
      <button type="button" class="admin-tab-btn${tab === 'laporan' ? ' is-active' : ''}" data-admin-tab="laporan">📊 Laporan Penjualan</button>
    </div>
  `;

  let contentHtml = '';
  if (tab === 'film') {
    contentHtml = `
      ${
        !demoMode
          ? `
      <div class="sim-box mb-4">
        <h6 class="fw-bold mb-3">Tambah Film Baru</h6>
        <form id="form-admin-add-movie" class="row g-2">
          <div class="col-md-4"><input name="title" class="form-control form-control-sm bg-dark text-light border-secondary" placeholder="Judul Film" required></div>
          <div class="col-md-3"><input name="genre" class="form-control form-control-sm bg-dark text-light border-secondary" placeholder="Genre" required></div>
          <div class="col-md-2"><input name="durationMinutes" type="number" min="1" class="form-control form-control-sm bg-dark text-light border-secondary" placeholder="Durasi (m)" required></div>
          <div class="col-md-3"><input name="ageRating" class="form-control form-control-sm bg-dark text-light border-secondary" placeholder="Rating (SU/13+/17+)" value="13+" required></div>
          <div class="col-md-6"><input name="poster" class="form-control form-control-sm bg-dark text-light border-secondary" placeholder="URL Poster (https://... atau /assets/posters/...)"></div>
          <div class="col-md-6"><input name="synopsis" class="form-control form-control-sm bg-dark text-light border-secondary" placeholder="Sinopsis singkat" required></div>
          <div class="col-12"><button type="submit" class="btn btn-sm btn-accent">+ Tambah Film</button></div>
        </form>
      </div>
      `
          : ''
      }
      <div class="table-responsive">
        <table class="table table-dark table-sm align-middle">
          <thead><tr><th>Poster</th><th>Judul &amp; Sinopsis</th><th>Genre</th><th>Durasi</th><th>Usia</th>${demoMode ? '' : '<th></th>'}</tr></thead>
          <tbody>
            ${movies
              .map(
                (m) => `
              <tr>
                <td><img src="${esc(m.poster)}" alt="" style="width:44px;height:64px;object-fit:cover;border-radius:6px;"></td>
                <td><strong class="d-block">${esc(m.title)}</strong><small class="text-muted">${esc((m.synopsis || '').slice(0, 90))}</small></td>
                <td class="text-muted small">${esc(m.genre)}</td>
                <td class="small">${m.durationMinutes}m</td>
                <td><span class="badge bg-secondary">${esc(m.ageRating)}</span></td>
                ${demoMode ? '' : `<td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-del-movie="${esc(m.id)}">Hapus</button></td>`}
              </tr>
            `,
              )
              .join('')}
          </tbody>
        </table>
      </div>
    `;
  } else if (tab === 'jadwal') {
    contentHtml = `
      ${
        !demoMode
          ? `
      <div class="sim-box mb-4">
        <h6 class="fw-bold mb-3">Tambah Jadwal Tayang</h6>
        <form id="form-admin-add-showtime" class="row g-2">
          <div class="col-md-4">
            <select name="movieId" class="form-select form-select-sm bg-dark text-light border-secondary" required>
              ${movies.map((m) => `<option value="${esc(m.id)}">${esc(m.title)}</option>`).join('')}
            </select>
          </div>
          <div class="col-md-2">
            <select name="studioId" class="form-select form-select-sm bg-dark text-light border-secondary" required>
              <option value="1">Studio 1 (Reguler)</option>
              <option value="2">Studio 2 (Reguler)</option>
              <option value="3">Studio 3 (Premiere)</option>
            </select>
          </div>
          <div class="col-md-2"><input name="date" type="date" value="${esc(state.today)}" class="form-control form-control-sm bg-dark text-light border-secondary" required></div>
          <div class="col-md-2"><input name="time" type="time" value="19:00" class="form-control form-control-sm bg-dark text-light border-secondary" required></div>
          <div class="col-md-2"><input name="price" type="number" step="5000" min="10000" value="45000" class="form-control form-control-sm bg-dark text-light border-secondary" required></div>
          <div class="col-12"><button type="submit" class="btn btn-sm btn-accent">+ Tambah Jadwal</button></div>
        </form>
      </div>
      `
          : ''
      }
      <div class="table-responsive">
        <table class="table table-dark table-sm align-middle">
          <thead><tr><th>Film</th><th>Studio</th><th>Tanggal</th><th>Jam</th><th>Harga</th><th>Terisi</th>${demoMode ? '' : '<th></th>'}</tr></thead>
          <tbody>
            ${showtimes
              .map(
                (s) => `
              <tr>
                <td class="small fw-semibold">${esc(s.movieTitle)}</td>
                <td class="small text-muted">${esc(s.studioName)}</td>
                <td class="small">${esc(s.date)}</td>
                <td class="small">${esc(s.time)}</td>
                <td class="small text-warning">${rupiah(s.price)}</td>
                <td class="small">${(s.bookedSeats || []).length}/${s.capacity || 24}</td>
                ${demoMode ? '' : `<td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-del-showtime="${esc(s.id)}">Hapus</button></td>`}
              </tr>
            `,
              )
              .join('')}
          </tbody>
        </table>
      </div>
    `;
  } else if (tab === 'pesanan') {
    contentHtml = `
      <div class="table-responsive">
        <table class="table table-dark table-sm align-middle">
          <thead><tr><th>Pembeli</th><th>Film &amp; Jadwal</th><th>Kursi</th><th>Metode</th><th>Total</th><th>Status</th><th></th></tr></thead>
          <tbody>
            ${
              orders.length
                ? orders
                    .map((o) => {
                      const canConfirm =
                        o.status === 'menunggu' &&
                        (!demoMode || (o.ownerId === state.user?.uid && o.paymentCategory === 'tunai'));
                      return `
                  <tr>
                    <td class="small">${esc(o.ownerName)}<br><span class="text-muted">${esc(o.ownerEmail)}</span></td>
                    <td class="small">${esc(o.movieTitle)}<br><span class="text-muted">${esc(o.studioName)} · ${esc(o.date)} ${esc(o.time)}</span></td>
                    <td class="small">${esc((o.seats || []).join(', '))}</td>
                    <td class="small">${esc(o.paymentMethod || '-')}</td>
                    <td class="small text-warning">${rupiah(o.totalAmount)}</td>
                    <td class="small"><span class="badge ${o.status === 'lunas' ? 'bg-success' : o.status === 'menunggu' ? 'bg-warning text-dark' : 'bg-secondary'}">${esc(o.status)}</span></td>
                    <td class="text-end">
                      ${
                        canConfirm
                          ? `<button type="button" class="btn btn-sm btn-success" data-confirm-order="${esc(o.id)}" data-confirm-demo="${demoMode ? '1' : '0'}">Konfirmasi Lunas</button>`
                          : ''
                      }
                    </td>
                  </tr>
                `;
                    })
                    .join('')
                : '<tr><td colspan="7" class="text-center text-muted py-3">Belum ada pesanan.</td></tr>'
            }
          </tbody>
        </table>
      </div>
    `;
  } else {
    contentHtml = `
      <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <h6 class="fw-bold mb-0">Ringkasan Penjualan (Pesanan Lunas)</h6>
        <button type="button" class="btn btn-sm btn-accent" id="btn-print-report">🖨 Cetak / Simpan PDF</button>
      </div>
      <div class="row g-3 mb-4">
        <div class="col-6 col-md-3"><div class="sim-box"><small class="text-muted">Total Pendapatan</small><div class="fs-5 fw-bold text-warning">${rupiah(stats.totalRevenue)}</div></div></div>
        <div class="col-6 col-md-3"><div class="sim-box"><small class="text-muted">Tiket Terjual</small><div class="fs-5 fw-bold">${stats.totalTickets}</div></div></div>
        <div class="col-6 col-md-3"><div class="sim-box"><small class="text-muted">Pesanan Lunas</small><div class="fs-5 fw-bold text-success">${stats.paidOrders}</div></div></div>
        <div class="col-6 col-md-3"><div class="sim-box"><small class="text-muted">Menunggu Bayar</small><div class="fs-5 fw-bold">${stats.pendingOrders}</div></div></div>
      </div>
      <div class="row g-4">
        <div class="col-md-7">
          <h6 class="fw-bold mb-2">Pendapatan per Film</h6>
          <table class="table table-dark table-sm align-middle">
            <thead><tr><th>Film</th><th class="text-end">Tiket</th><th class="text-end">Pendapatan</th></tr></thead>
            <tbody>
              ${
                stats.byMovie.length
                  ? stats.byMovie
                      .map(
                        (r) =>
                          `<tr><td>${esc(r.title)}</td><td class="text-end">${r.tickets}</td><td class="text-end text-warning">${rupiah(r.revenue)}</td></tr>`,
                      )
                      .join('')
                  : '<tr><td colspan="3" class="text-center text-muted">Belum ada data penjualan.</td></tr>'
              }
            </tbody>
          </table>
        </div>
        <div class="col-md-5">
          <h6 class="fw-bold mb-2">Pendapatan per Tanggal</h6>
          <table class="table table-dark table-sm align-middle">
            <thead><tr><th>Tanggal</th><th class="text-end">Tiket</th><th class="text-end">Pendapatan</th></tr></thead>
            <tbody>
              ${
                stats.byDate.length
                  ? stats.byDate
                      .map(
                        (r) =>
                          `<tr><td>${esc(r.date)}</td><td class="text-end">${r.tickets}</td><td class="text-end text-warning">${rupiah(r.revenue)}</td></tr>`,
                      )
                      .join('')
                  : '<tr><td colspan="3" class="text-center text-muted">Belum ada data penjualan.</td></tr>'
              }
            </tbody>
          </table>
        </div>
      </div>
    `;
  }

  body.innerHTML = tabsHtml + contentHtml;

  body.querySelectorAll('[data-admin-tab]').forEach((btn) => {
    btn.addEventListener('click', () => {
      state.adminTab = btn.dataset.adminTab;
      renderAdminModal(data);
    });
  });

  body.querySelector('#btn-print-report')?.addEventListener('click', () => window.print());

  body.querySelector('#form-admin-add-movie')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(e.currentTarget);
    try {
      await apiFetch('/api/admin/movies', {
        method: 'POST',
        body: JSON.stringify(Object.fromEntries(fd.entries())),
      });
      showToast('Film baru ditambahkan.');
      openAdminModal();
    } catch (err) {
      showToast(err.message, 'err');
    }
  });

  body.querySelectorAll('[data-del-movie]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      try {
        await apiFetch(`/api/admin/movies/${btn.dataset.delMovie}`, { method: 'DELETE' });
        showToast('Film dihapus.');
        openAdminModal();
      } catch (err) {
        showToast(err.message, 'err');
      }
    });
  });

  body.querySelector('#form-admin-add-showtime')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(e.currentTarget);
    try {
      await apiFetch('/api/admin/showtimes', {
        method: 'POST',
        body: JSON.stringify(Object.fromEntries(fd.entries())),
      });
      showToast('Jadwal tayang ditambahkan.');
      openAdminModal();
    } catch (err) {
      showToast(err.message, 'err');
    }
  });

  body.querySelectorAll('[data-del-showtime]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      try {
        await apiFetch(`/api/admin/showtimes/${btn.dataset.delShowtime}`, { method: 'DELETE' });
        showToast('Jadwal dihapus.');
        openAdminModal();
      } catch (err) {
        showToast(err.message, 'err');
      }
    });
  });

  body.querySelectorAll('[data-confirm-order]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      try {
        const isDemo = btn.dataset.confirmDemo === '1';
        const url = isDemo
          ? `/api/orders/${btn.dataset.confirmOrder}/demo-confirm-cash`
          : `/api/admin/orders/${btn.dataset.confirmOrder}/confirm`;
        await apiFetch(url, { method: 'POST' });
        showToast('Pembayaran dikonfirmasi lunas.');
        openAdminModal();
      } catch (err) {
        showToast(err.message, 'err');
      }
    });
  });
}

// --- Firestore Subscriptions ---
function startPublicListeners() {
  onSnapshot(
    collection(db, 'movies'),
    (snap) => {
      state.movies = snap.docs.map((d) => ({ id: d.id, ...d.data() }));
      renderCatalog();
    },
    (err) => handleFirestoreError(err, OperationType.LIST, 'movies'),
  );

  onSnapshot(
    collection(db, 'showtimes'),
    (snap) => {
      state.showtimes = snap.docs.map((d) => ({ id: d.id, ...d.data() }));
      renderCatalog();
      if (document.getElementById('modal-pesan').open) renderSeatModal();
    },
    (err) => handleFirestoreError(err, OperationType.LIST, 'showtimes'),
  );

  onSnapshot(
    collection(db, 'ratings'),
    (snap) => {
      state.ratings = snap.docs.map((d) => ({ id: d.id, ...d.data() }));
      renderCatalog();
    },
    (err) => handleFirestoreError(err, OperationType.LIST, 'ratings'),
  );
}

function clearPrivateListeners(resetProfile = true) {
  for (const unsub of state.unsubPrivate) unsub();
  state.unsubPrivate = [];
  state.orders = [];
  state.notifications = [];
  if (resetProfile) state.profile = null;
}

function startPrivateListeners(user) {
  clearPrivateListeners(false);

  const ordersQ = query(collection(db, 'orders'), where('ownerId', '==', user.uid));
  state.unsubPrivate.push(
    onSnapshot(
      ordersQ,
      (snap) => {
        state.orders = snap.docs
          .map((d) => ({ id: d.id, ...d.data() }))
          .sort((a, b) => (b.createdAt || 0) - (a.createdAt || 0));
        if (document.getElementById('modal-riwayat').open) renderHistoryModal();
        if (document.getElementById('modal-checkout').open) renderCheckoutModal();
        if (document.getElementById('modal-tiket').open) renderTicketModal();
      },
      (err) => handleFirestoreError(err, OperationType.LIST, 'orders'),
    ),
  );

  const notifQ = query(collection(db, 'notifications'), where('ownerId', '==', user.uid));
  state.unsubPrivate.push(
    onSnapshot(
      notifQ,
      (snap) => {
        state.notifications = snap.docs
          .map((d) => ({ id: d.id, ...d.data() }))
          .sort((a, b) => (b.createdAt || 0) - (a.createdAt || 0));
        renderNav();
        if (document.getElementById('modal-notifikasi').open) renderNotifModal();
      },
      (err) => handleFirestoreError(err, OperationType.LIST, 'notifications'),
    ),
  );

  state.unsubPrivate.push(
    onSnapshot(
      doc(db, 'users', user.uid),
      (snap) => {
        if (snap.exists()) {
          state.profile = snap.data();
          renderNav();
        }
      },
      (err) => handleFirestoreError(err, OperationType.GET, `users/${user.uid}`),
    ),
  );
}

// --- Boot ---
async function boot() {
  initDialogs();
  initCustomDropdowns();
  renderNav();

  document.getElementById('btn-modal-google-signin')?.addEventListener('click', async () => {
    try {
      const user = await requireSignedIn();
      if (user) document.getElementById('modal-login').close();
    } catch (err) {
      showToast(err.message || 'Gagal masuk.', 'err');
    }
  });

  try {
    const info = await apiFetch('/api/bootstrap', { method: 'POST' });
    if (info?.today) state.today = info.today;
  } catch (err) {
    console.warn('Bootstrap notice:', err);
  }

  startPublicListeners();
  resetSlideTimer();
  initCinemaMap();

  let lastNotifiedUid = null;
  onAuthStateChanged(auth, async (user) => {
    state.user = user;
    if (user) {
      hideAuthFallbackBanner();
      try {
        state.profile = await apiFetch('/api/me');
      } catch (err) {
        console.error('Sync profile error:', err);
      }
      renderNav();
      if (lastNotifiedUid !== user.uid) {
        lastNotifiedUid = user.uid;
        if (state.profile?.role === 'admin') {
          showToast(`Masuk sebagai Admin (${user.email}) — klik Panel Admin atau Mode Client Demo di kanan atas.`);
        } else {
          showToast(`Masuk sebagai Client (${user.email}) — klik Demo Panel Admin atau pilih jam tayang untuk pesan tiket.`);
        }
      }
      startPrivateListeners(user);
    } else {
      lastNotifiedUid = null;
      state.viewAsClient = false;
      clearPrivateListeners(true);
      renderNav();
    }
    if (document.getElementById('modal-pesan').open) renderSeatModal();
  });
}

boot();
