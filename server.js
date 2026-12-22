import crypto from 'node:crypto';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import express from 'express';
import { initializeApp, getApps } from 'firebase-admin/app';
import { getAuth } from 'firebase-admin/auth';
import { getFirestore, FieldValue } from 'firebase-admin/firestore';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
try {
  process.loadEnvFile?.(path.join(__dirname, '.env'));
} catch (err) {
  if (err?.code !== 'ENOENT') throw err;
}

const firebaseConfig = JSON.parse(
  fs.readFileSync(path.resolve('firebase-applet-config.json'), 'utf8'),
);

const adminApp = getApps().length
  ? getApps()[0]
  : initializeApp({ projectId: firebaseConfig.projectId });
const adminAuth = getAuth(adminApp);
const db = getFirestore(adminApp, firebaseConfig.firestoreDatabaseId);

const ADMIN_EMAIL = 'raymondtompeter99@gmail.com';
const SIMULATOR_PIN = '123456';
const SEAT_HOLD_MS = 15 * 60 * 1000;
const ROWS = ['A', 'B', 'C', 'D'];
const COLS = [1, 2, 3, 4, 5, 6];
const ALL_SEATS = ROWS.flatMap((r) => COLS.map((c) => `${r}${c}`));
const VALID_SEATS = new Set(ALL_SEATS);

const STUDIOS = {
  1: { id: 1, name: 'Studio 1', type: 'Reguler' },
  2: { id: 2, name: 'Studio 2', type: 'Reguler' },
  3: { id: 3, name: 'Studio 3', type: 'Premiere' },
};

const PAYMENT_METHODS = {
  QRIS: { name: 'QRIS', category: 'qris' },
  'Transfer BCA': { name: 'Transfer BCA', category: 'transfer' },
  'Transfer Mandiri': { name: 'Transfer Mandiri', category: 'transfer' },
  'Tunai di Kasir': { name: 'Tunai di Kasir', category: 'tunai' },
};

const SEED_MOVIES = [
  {
    id: 'avengers-doomsday',
    title: 'Avengers: Doomsday',
    genre: 'Aksi',
    durationMinutes: 150,
    ageRating: '13+',
    synopsis:
      'Saat ambisi Doctor Doom memicu tabrakan tiga semesta, para Avengers, Fantastic Four, dan X-Men terpaksa bersatu demi menghentikan kehancuran multiverse.',
    poster: '/assets/posters/avengers-doomsday.jpg',
    demoStars: 5,
  },
  {
    id: 'dune-part-three',
    title: 'Dune: Part Three',
    genre: 'Fiksi Ilmiah',
    durationMinutes: 140,
    ageRating: '13+',
    synopsis:
      'Babak penutup trilogi Denis Villeneuve: Kaisar Paul Atreides menghadapi konsekuensi kekuasaan mutlak, pemberontakan yang memanas, dan konspirasi gelap untuk menggulingkannya.',
    poster: '/assets/posters/dune-part-three.jpg',
    demoStars: 5,
  },
  {
    id: '3726-mdpl',
    title: '3726 MDPL',
    genre: 'Drama Romantis',
    durationMinutes: 94,
    ageRating: '13+',
    synopsis:
      'Setelah empat tahun memendam rasa, Rangga memberanikan diri menyatakan cinta kepada Andini di Puncak Rinjani, namun sosok dari masa lalu kembali menagih kesempatan kedua.',
    poster: '/assets/posters/3726-mdpl.jpg',
    demoStars: 4,
  },
  {
    id: 'pulang-kampung',
    title: 'Pulang Kampung',
    genre: 'Komedi Musikal',
    durationMinutes: 114,
    ageRating: 'SU',
    synopsis:
      'Daniel, pemuda Batak kelahiran Jakarta, terpaksa pulang ke Danau Toba untuk belajar budaya demi perintah ayahnya, namun justru jatuh cinta pada sepupunya, Uli.',
    poster: '/assets/posters/pulang-kampung.jpg',
    demoStars: 4,
  },
  {
    id: 'hajatan-setan',
    title: 'Hajatan Setan',
    genre: 'Horor',
    durationMinutes: 90,
    ageRating: '17+',
    synopsis:
      'Misteri kelam dan ritual tradisi berdarah di sebuah desa di Jawa menuntut tumbal manusia, membuka rahasia turun-temurun yang memicu teror supranatural mengancam nyawa.',
    poster: '/assets/posters/hajatan-setan.jpg',
    demoStars: 3,
  },
  {
    id: 'violent-night-2',
    title: 'Violent Night 2',
    genre: 'Aksi Komedi',
    durationMinutes: 110,
    ageRating: '17+',
    synopsis:
      'Santa Claus bersama Mrs. Claus kembali beraksi di malam Natal yang penuh kekacauan brutal, memadukan humor gelap dan pertempuran sadis demi menyelamatkan liburan.',
    poster: '/assets/posters/violent-night-2.jpg',
    demoStars: 4,
  },
  {
    id: 'ambaleon',
    title: 'Ambaleon',
    genre: 'Sejarah Komedi',
    durationMinutes: 138,
    ageRating: '17+',
    synopsis:
      'Diangkat dari legenda penaklukan epik, Kaisar Ambaleon menunggangi kuda perang menembus badai salju demi menyatukan kekaisaran Ngawi dan menaklukkan Eropa dengan taktik paling tak terduga.',
    poster: '/assets/posters/ambaleon.jpg',
    demoStars: 5,
  },
  {
    id: 'pocong-ngawi',
    title: 'Pocong Ngawi',
    genre: 'Horor Komedi',
    durationMinutes: 96,
    ageRating: '17+',
    synopsis:
      'Warga sebuah kampung terpencil di Ngawi gempar diteror pocong berkain kafan merah yang kerap menjulurkan lidah di kegelapan malam, memaksa sekelompok pemuda nekat menguak misteri di balik tawa seramnya.',
    poster: '/assets/posters/pocong-ngawi.jpg',
    demoStars: 5,
  },
];

// 3 variasi jadwal harian (5 film berbeda per hari, tanpa bentrok jam per studio)
const SCHEDULE_TEMPLATES = [
  // Pola 0: Avengers: Doomsday, Dune: Part Three, 3726 MDPL, Ambaleon, Pocong Ngawi
  [
    { movieId: '3726-mdpl', studioId: 1, time: '10:30', price: 40000 },
    { movieId: 'avengers-doomsday', studioId: 1, time: '12:30', price: 40000 },
    { movieId: 'pocong-ngawi', studioId: 1, time: '19:45', price: 40000 },
    { movieId: 'ambaleon', studioId: 2, time: '13:30', price: 45000 },
    { movieId: '3726-mdpl', studioId: 2, time: '16:30', price: 45000 },
    { movieId: 'dune-part-three', studioId: 2, time: '20:15', price: 45000 },
    { movieId: 'dune-part-three', studioId: 3, time: '13:45', price: 75000 },
    { movieId: 'avengers-doomsday', studioId: 3, time: '16:30', price: 75000 },
    { movieId: 'ambaleon', studioId: 3, time: '19:30', price: 75000 },
    { movieId: 'pocong-ngawi', studioId: 3, time: '22:10', price: 75000 },
  ],
  // Pola 1: Avengers: Doomsday, Pulang Kampung, Hajatan Setan, Violent Night 2, Ambaleon
  [
    { movieId: 'pulang-kampung', studioId: 1, time: '10:30', price: 40000 },
    { movieId: 'avengers-doomsday', studioId: 1, time: '13:00', price: 40000 },
    { movieId: 'hajatan-setan', studioId: 1, time: '17:30', price: 40000 },
    { movieId: 'ambaleon', studioId: 1, time: '20:00', price: 40000 },
    { movieId: 'pulang-kampung', studioId: 2, time: '14:00', price: 45000 },
    { movieId: 'violent-night-2', studioId: 2, time: '16:45', price: 45000 },
    { movieId: 'hajatan-setan', studioId: 2, time: '20:30', price: 45000 },
    { movieId: 'ambaleon', studioId: 3, time: '15:30', price: 75000 },
    { movieId: 'avengers-doomsday', studioId: 3, time: '19:00', price: 75000 },
    { movieId: 'violent-night-2', studioId: 3, time: '21:55', price: 75000 },
  ],
  // Pola 2: Dune: Part Three, 3726 MDPL, Pulang Kampung, Violent Night 2, Pocong Ngawi
  [
    { movieId: '3726-mdpl', studioId: 1, time: '11:00', price: 40000 },
    { movieId: 'pulang-kampung', studioId: 1, time: '14:00', price: 40000 },
    { movieId: 'pocong-ngawi', studioId: 1, time: '17:00', price: 40000 },
    { movieId: 'violent-night-2', studioId: 1, time: '19:30', price: 40000 },
    { movieId: 'dune-part-three', studioId: 2, time: '13:00', price: 45000 },
    { movieId: 'pulang-kampung', studioId: 2, time: '16:15', price: 45000 },
    { movieId: 'violent-night-2', studioId: 2, time: '21:00', price: 45000 },
    { movieId: '3726-mdpl', studioId: 3, time: '14:30', price: 75000 },
    { movieId: 'dune-part-three', studioId: 3, time: '18:30', price: 75000 },
    { movieId: 'pocong-ngawi', studioId: 3, time: '21:30', price: 75000 },
  ],
];

const SCHEDULE_EPOCH_DAY = Math.floor(Date.parse('2026-12-22T00:00:00Z') / 86400000);
const SCHEDULE_SEED_VERSION = 2;

function slotsForDate(dateStr) {
  const dayNum = Math.floor(Date.parse(`${dateStr}T00:00:00Z`) / 86400000);
  const idx = (((dayNum - SCHEDULE_EPOCH_DAY) % SCHEDULE_TEMPLATES.length) + SCHEDULE_TEMPLATES.length) % SCHEDULE_TEMPLATES.length;
  return SCHEDULE_TEMPLATES[idx];
}

function jakartaDateOffset(days = 0) {
  const now = new Date(Date.now() + days * 86400000);
  const parts = new Intl.DateTimeFormat('en-CA', {
    timeZone: 'Asia/Jakarta',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  }).formatToParts(now);
  const get = (t) => parts.find((p) => p.type === t)?.value || '';
  return `${get('year')}-${get('month')}-${get('day')}`;
}

function slugify(str) {
  return (
    String(str || '')
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-|-$/g, '')
      .slice(0, 60) || `film-${Date.now()}`
  );
}

function sanitizePoster(poster) {
  const s = String(poster || '').trim();
  if (!s) return '';
  if (s.startsWith('/assets/posters/') || s.startsWith('assets/posters/')) {
    return s.startsWith('/') ? s : `/${s}`;
  }
  if (/^https?:\/\/.+/i.test(s)) return s;
  return '';
}

let seedPromise = null;
let lastSeedDate = '';

async function ensureCatalogSeeded() {
  const today = jakartaDateOffset(0);
  if (seedPromise && lastSeedDate === today) return seedPromise;
  lastSeedDate = today;

  seedPromise = (async () => {
    const moviesSnap = await db.collection('movies').get();
    const movieMap = new Map();

    if (moviesSnap.empty) {
      const batch = db.batch();
      const createdAt = new Date().toISOString();
      for (const m of SEED_MOVIES) {
        const ref = db.collection('movies').doc(m.id);
        const doc = {
          title: m.title,
          genre: m.genre,
          durationMinutes: m.durationMinutes,
          ageRating: m.ageRating,
          synopsis: m.synopsis,
          poster: m.poster,
          createdAt,
        };
        batch.set(ref, doc);
        movieMap.set(m.id, { id: m.id, ...doc });
      }
      await batch.commit();
    } else {
      for (const d of moviesSnap.docs) {
        movieMap.set(d.id, { id: d.id, ...d.data() });
      }
    }

    // Seed demo star ratings once if ratings collection is empty
    const ratingsSnap = await db.collection('ratings').limit(1).get();
    if (ratingsSnap.empty) {
      const rBatch = db.batch();
      const now = Date.now();
      for (const m of SEED_MOVIES) {
        if (!movieMap.has(m.id)) continue;
        rBatch.set(db.collection('ratings').doc(`demo_${m.id}`), {
          ownerId: 'demo-client',
          movieId: m.id,
          stars: m.demoStars,
          updatedAt: now,
        });
      }
      await rBatch.commit();
    }

    // Seed rolling 3-day varied showtimes (+ one-time migration from v1 repeated schedule)
    const dates = [jakartaDateOffset(0), jakartaDateOffset(1), jakartaDateOffset(2)];
    const seedMetaRef = db.collection('meta').doc('seed');
    const seedMetaSnap = await seedMetaRef.get();
    const needsScheduleMigration =
      !seedMetaSnap.exists || seedMetaSnap.data()?.scheduleVersion !== SCHEDULE_SEED_VERSION;

    const existingShowtimesSnap = await db
      .collection('showtimes')
      .where('date', '>=', today)
      .get();
    const existingById = new Map(existingShowtimesSnap.docs.map((d) => [d.id, d.data()]));

    const expectedIds = new Set();
    const desiredSlots = [];
    for (const date of dates) {
      for (const slot of slotsForDate(date)) {
        const movie = movieMap.get(slot.movieId);
        if (!movie) continue;
        const id = `${date}_s${slot.studioId}_${slot.time.replace(':', '')}`;
        expectedIds.add(id);
        desiredSlots.push({ id, date, slot, movie });
      }
    }

    let batch = db.batch();
    let ops = 0;
    const flushBatch = async () => {
      if (ops > 0) {
        await batch.commit();
        batch = db.batch();
        ops = 0;
      }
    };

    if (needsScheduleMigration) {
      for (const d of existingShowtimesSnap.docs) {
        const data = d.data();
        const hasBookings = Array.isArray(data.bookedSeats) && data.bookedSeats.length > 0;
        if (!expectedIds.has(d.id) && !hasBookings) {
          batch.delete(d.ref);
          ops++;
          if (ops >= 400) await flushBatch();
        }
      }
    }

    for (const { id, date, slot, movie } of desiredSlots) {
      const existing = existingById.get(id);
      if (existing) {
        const hasBookings = Array.isArray(existing.bookedSeats) && existing.bookedSeats.length > 0;
        if (!needsScheduleMigration || hasBookings) continue;
      }
      const studio = STUDIOS[slot.studioId];
      batch.set(db.collection('showtimes').doc(id), {
        movieId: movie.id,
        movieTitle: movie.title,
        studioId: studio.id,
        studioName: studio.name,
        studioType: studio.type,
        date,
        time: slot.time,
        price: slot.price,
        capacity: ALL_SEATS.length,
        bookedSeats: [],
      });
      ops++;
      if (ops >= 400) await flushBatch();
    }

    if (needsScheduleMigration) {
      batch.set(
        seedMetaRef,
        { scheduleVersion: SCHEDULE_SEED_VERSION, updatedAt: Date.now() },
        { merge: true },
      );
      ops++;
    }
    await flushBatch();

    // Seed 2 demo orders for Admin Report & Orders table if orders collection is empty
    const ordersSnap = await db.collection('orders').limit(1).get();
    if (ordersSnap.empty) {
      const now = Date.now();
      const demoSt1 = `${today}_s1_1230`;
      const demoSt2 = `${today}_s2_2015`;
      const oBatch = db.batch();
      oBatch.set(db.collection('orders').doc('demo-order-1'), {
        ownerId: 'demo-client',
        ownerName: 'Andi Pratama (Demo)',
        ownerEmail: 'andi@example.com',
        showtimeId: demoSt1,
        movieId: 'avengers-doomsday',
        movieTitle: 'Avengers: Doomsday',
        studioName: 'Studio 1',
        studioType: 'Reguler',
        date: today,
        time: '12:30',
        seats: ['A1', 'A2'],
        ticketCodes: ['TKT000001', 'TKT000002'],
        totalAmount: 80000,
        paymentMethod: 'QRIS',
        paymentCategory: 'qris',
        paymentCode: 'JKDEMO0001',
        paymentRef: 'REF000000001',
        status: 'lunas',
        expiresAt: now + SEAT_HOLD_MS,
        createdAt: now - 3600000,
        paidAt: now - 3500000,
      });
      oBatch.set(db.collection('orders').doc('demo-order-2'), {
        ownerId: 'demo-client',
        ownerName: 'Siti Rahma (Demo)',
        ownerEmail: 'siti@example.com',
        showtimeId: demoSt2,
        movieId: 'dune-part-three',
        movieTitle: 'Dune: Part Three',
        studioName: 'Studio 2',
        studioType: 'Reguler',
        date: today,
        time: '20:15',
        seats: ['B3'],
        ticketCodes: ['TKT000003'],
        totalAmount: 45000,
        paymentMethod: 'Transfer BCA',
        paymentCategory: 'transfer',
        paymentCode: 'JKDEMO0002',
        paymentRef: 'REF000000002',
        status: 'lunas',
        expiresAt: now + SEAT_HOLD_MS,
        createdAt: now - 1800000,
        paidAt: now - 1700000,
      });
      if (movieMap.has('avengers-doomsday')) {
        oBatch.update(db.collection('showtimes').doc(demoSt1), {
          bookedSeats: FieldValue.arrayUnion('A1', 'A2'),
        });
      }
      if (movieMap.has('dune-part-three')) {
        oBatch.update(db.collection('showtimes').doc(demoSt2), {
          bookedSeats: FieldValue.arrayUnion('B3'),
        });
      }
      await oBatch.commit();
    }
  })().catch((err) => {
    seedPromise = null;
    lastSeedDate = '';
    throw err;
  });

  return seedPromise;
}

async function releaseExpiredOrders() {
  const now = Date.now();
  const snap = await db.collection('orders').where('status', '==', 'menunggu').get();
  for (const orderDoc of snap.docs) {
    const data = orderDoc.data();
    if (!data.expiresAt || data.expiresAt > now) continue;
    await db.runTransaction(async (tx) => {
      const fresh = await tx.get(orderDoc.ref);
      if (!fresh.exists) return;
      const cur = fresh.data();
      if (cur.status !== 'menunggu' || cur.expiresAt > Date.now()) return;
      tx.update(orderDoc.ref, { status: 'batal' });
      if (cur.showtimeId && Array.isArray(cur.seats) && cur.seats.length > 0) {
        const stRef = db.collection('showtimes').doc(cur.showtimeId);
        const stDoc = await tx.get(stRef);
        if (stDoc.exists) {
          tx.update(stRef, {
            bookedSeats: FieldValue.arrayRemove(...cur.seats),
          });
        }
      }
    });
  }
}

async function requireAuth(req, res, next) {
  const header = req.headers.authorization || '';
  const match = header.match(/^Bearer\s+(.+)$/i);
  if (!match) {
    return res.status(401).json({ error: 'Silakan masuk terlebih dahulu.' });
  }
  try {
    const decoded = await adminAuth.verifyIdToken(match[1]);
    const email = (decoded.email || '').toLowerCase();
    const isAdmin = decoded.email_verified === true && email === ADMIN_EMAIL;
    req.user = {
      uid: decoded.uid,
      email: decoded.email || '',
      displayName: decoded.name || decoded.email?.split('@')[0] || 'Penonton',
      photoURL: decoded.picture || '',
      isAdmin,
    };
    return next();
  } catch {
    return res.status(401).json({ error: 'Sesi masuk tidak valid atau sudah kedaluwarsa.' });
  }
}

function requireAdmin(req, res, next) {
  if (!req.user?.isAdmin) {
    return res.status(403).json({ error: 'Akses khusus admin.' });
  }
  return next();
}

const app = express();
app.use(express.json({ limit: '1mb' }));

app.get('/api/health', (_req, res) => {
  res.json({ ok: true });
});

app.post('/api/bootstrap', async (_req, res) => {
  try {
    await ensureCatalogSeeded();
    await releaseExpiredOrders();
    res.json({ ok: true, today: jakartaDateOffset(0) });
  } catch (err) {
    console.error('Bootstrap error:', err);
    res.status(500).json({ error: 'Gagal menyiapkan jadwal bioskop.' });
  }
});

app.get('/api/me', requireAuth, async (req, res) => {
  try {
    const ref = db.collection('users').doc(req.user.uid);
    const snap = await ref.get();
    const now = Date.now();
    const role = req.user.isAdmin ? 'admin' : 'client';
    if (!snap.exists) {
      await ref.set({
        uid: req.user.uid,
        displayName: req.user.displayName,
        email: req.user.email,
        photoURL: req.user.photoURL,
        role,
        createdAt: now,
        updatedAt: now,
      });
    } else {
      await ref.update({
        displayName: req.user.displayName,
        email: req.user.email,
        photoURL: req.user.photoURL,
        role,
        updatedAt: now,
      });
    }
    res.json({
      uid: req.user.uid,
      displayName: req.user.displayName,
      email: req.user.email,
      photoURL: req.user.photoURL,
      role,
    });
  } catch (err) {
    console.error('Profile sync error:', err);
    res.status(500).json({ error: 'Gagal memuat profil pengguna.' });
  }
});

app.post('/api/orders', requireAuth, async (req, res) => {
  const showtimeId = String(req.body?.showtimeId || '').trim();
  const rawSeats = Array.isArray(req.body?.seats) ? req.body.seats : [];
  const seats = [...new Set(rawSeats.map((s) => String(s).trim().toUpperCase()))].filter((s) =>
    VALID_SEATS.has(s),
  );

  if (!showtimeId || seats.length === 0 || seats.length > 6) {
    return res.status(400).json({ error: 'Pilih 1 sampai 6 kursi yang valid.' });
  }

  try {
    await releaseExpiredOrders();
    const orderRef = db.collection('orders').doc();
    const paymentCode = `JK${crypto.randomBytes(5).toString('hex').toUpperCase()}`;
    const now = Date.now();
    const expiresAt = now + SEAT_HOLD_MS;

    const orderData = await db.runTransaction(async (tx) => {
      const stRef = db.collection('showtimes').doc(showtimeId);
      const stDoc = await tx.get(stRef);
      if (!stDoc.exists) {
        throw Object.assign(new Error('Jadwal tayang tidak ditemukan.'), { status: 404 });
      }
      const st = stDoc.data();
      const booked = new Set(Array.isArray(st.bookedSeats) ? st.bookedSeats : []);
      const conflict = seats.filter((s) => booked.has(s));
      if (conflict.length > 0) {
        throw Object.assign(
          new Error(`Kursi ${conflict.join(', ')} sudah dipesan penonton lain.`),
          { status: 409 },
        );
      }

      const nextBooked = [...booked, ...seats];
      tx.update(stRef, { bookedSeats: nextBooked });

      const totalAmount = Number(st.price) * seats.length;
      const order = {
        ownerId: req.user.uid,
        ownerName: req.user.displayName,
        ownerEmail: req.user.email,
        showtimeId,
        movieId: st.movieId,
        movieTitle: st.movieTitle,
        studioName: st.studioName,
        studioType: st.studioType || 'Reguler',
        date: st.date,
        time: st.time,
        seats: seats.sort(),
        ticketCodes: [],
        totalAmount,
        paymentMethod: '',
        paymentCategory: '',
        paymentCode,
        paymentRef: '',
        status: 'menunggu',
        expiresAt,
        createdAt: now,
        paidAt: 0,
      };
      tx.set(orderRef, order);

      const notifRef = db.collection('notifications').doc();
      tx.set(notifRef, {
        ownerId: req.user.uid,
        title: `Pesanan dibuat — ${st.movieTitle}`,
        body: `Kursi ${seats.sort().join(', ')} (${st.studioName}, ${st.time}) ditahan selama 15 menit. Selesaikan pembayaran sebelum batas waktu habis.`,
        read: false,
        createdAt: now,
      });

      return { id: orderRef.id, ...order };
    });

    return res.status(201).json({ order: orderData });
  } catch (err) {
    const status = err.status || 500;
    return res.status(status).json({ error: err.message || 'Gagal membuat pesanan.' });
  }
});

app.post('/api/orders/:id/method', requireAuth, async (req, res) => {
  const methodName = String(req.body?.method || '').trim();
  const method = PAYMENT_METHODS[methodName];
  if (!method) {
    return res.status(400).json({ error: 'Metode pembayaran tidak valid.' });
  }

  try {
    const ref = db.collection('orders').doc(req.params.id);
    const updated = await db.runTransaction(async (tx) => {
      const snap = await tx.get(ref);
      if (!snap.exists) {
        throw Object.assign(new Error('Pesanan tidak ditemukan.'), { status: 404 });
      }
      const cur = snap.data();
      if (cur.ownerId !== req.user.uid) {
        throw Object.assign(new Error('Bukan pemilik pesanan.'), { status: 403 });
      }
      if (cur.status !== 'menunggu') {
        throw Object.assign(new Error('Status pesanan tidak dapat diubah lagi.'), { status: 400 });
      }
      if (cur.expiresAt < Date.now()) {
        throw Object.assign(new Error('Batas waktu pembayaran telah habis.'), { status: 410 });
      }
      tx.update(ref, {
        paymentMethod: method.name,
        paymentCategory: method.category,
      });
      return {
        id: snap.id,
        ...cur,
        paymentMethod: method.name,
        paymentCategory: method.category,
      };
    });
    return res.json({ order: updated });
  } catch (err) {
    return res.status(err.status || 500).json({ error: err.message || 'Gagal memilih metode.' });
  }
});

app.post('/api/orders/:id/pay', requireAuth, async (req, res) => {
  const pin = String(req.body?.pin || '').trim();

  try {
    const ref = db.collection('orders').doc(req.params.id);
    const updated = await db.runTransaction(async (tx) => {
      const snap = await tx.get(ref);
      if (!snap.exists) {
        throw Object.assign(new Error('Pesanan tidak ditemukan.'), { status: 404 });
      }
      const cur = snap.data();
      const isOwner = cur.ownerId === req.user.uid;
      if (!isOwner && !req.user.isAdmin) {
        throw Object.assign(new Error('Akses ditolak.'), { status: 403 });
      }
      if (cur.status === 'lunas') {
        return { id: snap.id, ...cur };
      }
      if (cur.status !== 'menunggu' || cur.expiresAt < Date.now()) {
        throw Object.assign(new Error('Pesanan sudah batal atau melewati batas waktu.'), {
          status: 410,
        });
      }
      if (!cur.paymentMethod) {
        throw Object.assign(new Error('Pilih metode pembayaran terlebih dahulu.'), { status: 400 });
      }
      if (cur.paymentCategory === 'tunai' && !req.user.isAdmin) {
        throw Object.assign(
          new Error('Pembayaran tunai dikonfirmasi langsung oleh kasir/admin.'),
          { status: 403 },
        );
      }
      if (cur.paymentCategory !== 'tunai' && pin !== SIMULATOR_PIN) {
        throw Object.assign(new Error('PIN JomokPay salah. Gunakan PIN demo 123456.'), {
          status: 400,
        });
      }

      const paidAt = Date.now();
      const paymentRef = `REF${crypto.randomBytes(4).toString('hex').toUpperCase()}`;
      const ticketCodes = (cur.seats || []).map(
        () => `TKT${crypto.randomBytes(3).toString('hex').toUpperCase()}`,
      );

      tx.update(ref, {
        status: 'lunas',
        paidAt,
        paymentRef,
        ticketCodes,
      });

      const notifRef = db.collection('notifications').doc();
      tx.set(notifRef, {
        ownerId: cur.ownerId,
        title: `E-Ticket Terbit — ${cur.movieTitle}`,
        body: `Pembayaran via ${cur.paymentMethod} berhasil (${paymentRef}). Kursi ${cur.seats.join(', ')} siap digunakan.`,
        read: false,
        createdAt: paidAt,
      });

      return {
        id: snap.id,
        ...cur,
        status: 'lunas',
        paidAt,
        paymentRef,
        ticketCodes,
      };
    });

    return res.json({ order: updated });
  } catch (err) {
    return res.status(err.status || 500).json({ error: err.message || 'Gagal memproses bayar.' });
  }
});

app.post('/api/orders/:id/cancel', requireAuth, async (req, res) => {
  try {
    const ref = db.collection('orders').doc(req.params.id);
    await db.runTransaction(async (tx) => {
      const snap = await tx.get(ref);
      if (!snap.exists) {
        throw Object.assign(new Error('Pesanan tidak ditemukan.'), { status: 404 });
      }
      const cur = snap.data();
      if (cur.ownerId !== req.user.uid && !req.user.isAdmin) {
        throw Object.assign(new Error('Akses ditolak.'), { status: 403 });
      }
      if (cur.status !== 'menunggu') {
        throw Object.assign(new Error('Hanya pesanan menunggu yang bisa dibatalkan.'), {
          status: 400,
        });
      }
      tx.update(ref, { status: 'batal' });
      if (cur.showtimeId && Array.isArray(cur.seats) && cur.seats.length > 0) {
        const stRef = db.collection('showtimes').doc(cur.showtimeId);
        const stDoc = await tx.get(stRef);
        if (stDoc.exists) {
          tx.update(stRef, { bookedSeats: FieldValue.arrayRemove(...cur.seats) });
        }
      }
    });
    return res.json({ ok: true });
  } catch (err) {
    return res.status(err.status || 500).json({ error: err.message || 'Gagal membatalkan.' });
  }
});

function summarizeOrders(orders, today) {
  const byMovie = {};
  const byDate = {};
  let totalRevenue = 0;
  let totalTickets = 0;
  for (const o of orders) {
    if (o.status !== 'lunas') continue;
    const tickets = Array.isArray(o.seats) ? o.seats.length : 0;
    const rev = Number(o.totalAmount || 0);
    totalRevenue += rev;
    totalTickets += tickets;
    if (!byMovie[o.movieTitle]) {
      byMovie[o.movieTitle] = { title: o.movieTitle, tickets: 0, revenue: 0 };
    }
    byMovie[o.movieTitle].tickets += tickets;
    byMovie[o.movieTitle].revenue += rev;

    const dayKey = o.date || today;
    if (!byDate[dayKey]) {
      byDate[dayKey] = { date: dayKey, tickets: 0, revenue: 0 };
    }
    byDate[dayKey].tickets += tickets;
    byDate[dayKey].revenue += rev;
  }

  return {
    totalRevenue,
    totalTickets,
    paidOrders: orders.filter((o) => o.status === 'lunas').length,
    pendingOrders: orders.filter((o) => o.status === 'menunggu').length,
    byMovie: Object.values(byMovie).sort((a, b) => b.revenue - a.revenue),
    byDate: Object.values(byDate).sort((a, b) => b.date.localeCompare(a.date)),
  };
}

app.get('/api/admin/overview', requireAuth, requireAdmin, async (_req, res) => {
  try {
    await releaseExpiredOrders();
    const today = jakartaDateOffset(0);
    const [moviesSnap, showtimesSnap, ordersSnap] = await Promise.all([
      db.collection('movies').get(),
      db.collection('showtimes').where('date', '>=', today).get(),
      db.collection('orders').get(),
    ]);
    const movies = moviesSnap.docs
      .map((d) => ({ id: d.id, ...d.data() }))
      .sort((a, b) => a.title.localeCompare(b.title));
    const showtimes = showtimesSnap.docs
      .map((d) => ({ id: d.id, ...d.data() }))
      .sort((a, b) => a.date.localeCompare(b.date) || a.time.localeCompare(b.time));
    const orders = ordersSnap.docs
      .map((d) => ({ id: d.id, ...d.data() }))
      .sort((a, b) => (b.createdAt || 0) - (a.createdAt || 0));

    res.json({
      demoMode: false,
      movies,
      showtimes,
      orders: orders.slice(0, 60),
      stats: summarizeOrders(orders, today),
    });
  } catch (err) {
    console.error('Admin overview error:', err);
    res.status(500).json({ error: 'Gagal memuat data panel admin.' });
  }
});

// Safe demo preview of Admin Panel for any signed-in non-admin user:
// strictly scoped to public catalog + synthetic demo orders + caller's own orders (zero other users' PII).
app.get('/api/admin/demo-overview', requireAuth, async (req, res) => {
  try {
    await releaseExpiredOrders();
    const today = jakartaDateOffset(0);
    const [moviesSnap, showtimesSnap, demoOrdersSnap, myOrdersSnap] = await Promise.all([
      db.collection('movies').get(),
      db.collection('showtimes').where('date', '>=', today).get(),
      db.collection('orders').where('ownerId', '==', 'demo-client').get(),
      db.collection('orders').where('ownerId', '==', req.user.uid).get(),
    ]);
    const movies = moviesSnap.docs
      .map((d) => ({ id: d.id, ...d.data() }))
      .sort((a, b) => a.title.localeCompare(b.title));
    const showtimes = showtimesSnap.docs
      .map((d) => ({ id: d.id, ...d.data() }))
      .sort((a, b) => a.date.localeCompare(b.date) || a.time.localeCompare(b.time));

    const orderMap = new Map();
    for (const d of [...demoOrdersSnap.docs, ...myOrdersSnap.docs]) {
      orderMap.set(d.id, { id: d.id, ...d.data() });
    }
    const orders = [...orderMap.values()].sort((a, b) => (b.createdAt || 0) - (a.createdAt || 0));

    res.json({
      demoMode: !req.user.isAdmin,
      movies,
      showtimes,
      orders: orders.slice(0, 60),
      stats: summarizeOrders(orders, today),
    });
  } catch (err) {
    console.error('Demo admin overview error:', err);
    res.status(500).json({ error: 'Gagal memuat pratinjau panel admin.' });
  }
});

// Allows a signed-in user in Demo Admin preview to confirm ONLY their own pending cash order.
app.post('/api/orders/:id/demo-confirm-cash', requireAuth, async (req, res) => {
  try {
    const ref = db.collection('orders').doc(req.params.id);
    const updated = await db.runTransaction(async (tx) => {
      const snap = await tx.get(ref);
      if (!snap.exists) {
        throw Object.assign(new Error('Pesanan tidak ditemukan.'), { status: 404 });
      }
      const cur = snap.data();
      if (cur.ownerId !== req.user.uid && !req.user.isAdmin) {
        throw Object.assign(new Error('Hanya bisa mengonfirmasi pesanan milikmu sendiri di mode demo.'), {
          status: 403,
        });
      }
      if (cur.status !== 'menunggu') {
        throw Object.assign(new Error('Pesanan tidak dalam status menunggu.'), { status: 400 });
      }
      if (cur.paymentCategory !== 'tunai' && !req.user.isAdmin) {
        throw Object.assign(new Error('Konfirmasi kasir hanya untuk metode Tunai di Kasir.'), {
          status: 400,
        });
      }
      const paidAt = Date.now();
      const paymentRef = `CASH${crypto.randomBytes(3).toString('hex').toUpperCase()}`;
      const ticketCodes = (cur.seats || []).map(
        () => `TKT${crypto.randomBytes(3).toString('hex').toUpperCase()}`,
      );
      tx.update(ref, {
        status: 'lunas',
        paymentMethod: cur.paymentMethod || 'Tunai di Kasir',
        paymentCategory: cur.paymentCategory || 'tunai',
        paidAt,
        paymentRef,
        ticketCodes,
      });
      tx.set(db.collection('notifications').doc(), {
        ownerId: cur.ownerId,
        title: `Pembayaran Dikonfirmasi — ${cur.movieTitle}`,
        body: `Kasir mengonfirmasi pesananmu (${paymentRef}). E-ticket kursi ${cur.seats.join(', ')} sudah aktif.`,
        read: false,
        createdAt: paidAt,
      });
      return { id: snap.id, ...cur, status: 'lunas', paidAt, paymentRef, ticketCodes };
    });
    return res.json({ order: updated });
  } catch (err) {
    return res.status(err.status || 500).json({ error: err.message || 'Gagal konfirmasi.' });
  }
});

app.post('/api/admin/movies', requireAuth, requireAdmin, async (req, res) => {
  const title = String(req.body?.title || '').trim().slice(0, 150);
  const genre = String(req.body?.genre || '').trim().slice(0, 50);
  const durationMinutes = Math.max(1, Math.min(400, Number(req.body?.durationMinutes) || 100));
  const ageRating = String(req.body?.ageRating || '13+').trim().slice(0, 5);
  const synopsis = String(req.body?.synopsis || '').trim().slice(0, 1000);
  const poster = sanitizePoster(req.body?.poster);

  if (!title || !genre) {
    return res.status(400).json({ error: 'Judul dan genre film wajib diisi.' });
  }

  try {
    const id = `${slugify(title)}-${crypto.randomBytes(2).toString('hex')}`;
    const doc = {
      title,
      genre,
      durationMinutes,
      ageRating,
      synopsis,
      poster,
      createdAt: new Date().toISOString(),
    };
    await db.collection('movies').doc(id).set(doc);

    const today = jakartaDateOffset(0);
    const tomorrow = jakartaDateOffset(1);
    const batch = db.batch();
    for (const date of [today, tomorrow]) {
      const stId = `${date}_s2_${id.slice(0, 12)}`;
      batch.set(db.collection('showtimes').doc(stId), {
        movieId: id,
        movieTitle: title,
        studioId: 2,
        studioName: 'Studio 2',
        studioType: 'Reguler',
        date,
        time: '15:00',
        price: 45000,
        capacity: ALL_SEATS.length,
        bookedSeats: [],
      });
    }
    await batch.commit();
    return res.status(201).json({ movie: { id, ...doc } });
  } catch (err) {
    console.error('Add movie error:', err);
    return res.status(500).json({ error: 'Gagal menambahkan film.' });
  }
});

app.put('/api/admin/movies/:id', requireAuth, requireAdmin, async (req, res) => {
  const title = String(req.body?.title || '').trim().slice(0, 150);
  const genre = String(req.body?.genre || '').trim().slice(0, 50);
  const durationMinutes = Math.max(1, Math.min(400, Number(req.body?.durationMinutes) || 100));
  const ageRating = String(req.body?.ageRating || '13+').trim().slice(0, 5);
  const synopsis = String(req.body?.synopsis || '').trim().slice(0, 1000);
  const poster = sanitizePoster(req.body?.poster);

  if (!title || !genre) {
    return res.status(400).json({ error: 'Judul dan genre film wajib diisi.' });
  }

  try {
    const ref = db.collection('movies').doc(req.params.id);
    const snap = await ref.get();
    if (!snap.exists) {
      return res.status(404).json({ error: 'Film tidak ditemukan.' });
    }
    await ref.update({ title, genre, durationMinutes, ageRating, synopsis, poster });

    const stSnap = await db.collection('showtimes').where('movieId', '==', req.params.id).get();
    if (!stSnap.empty) {
      const batch = db.batch();
      for (const d of stSnap.docs) {
        batch.update(d.ref, { movieTitle: title });
      }
      await batch.commit();
    }
    return res.json({
      movie: { id: req.params.id, title, genre, durationMinutes, ageRating, synopsis, poster },
    });
  } catch (err) {
    console.error('Edit movie error:', err);
    return res.status(500).json({ error: 'Gagal mengubah film.' });
  }
});

app.delete('/api/admin/movies/:id', requireAuth, requireAdmin, async (req, res) => {
  try {
    const stSnap = await db.collection('showtimes').where('movieId', '==', req.params.id).get();
    const batch = db.batch();
    for (const d of stSnap.docs) batch.delete(d.ref);
    batch.delete(db.collection('movies').doc(req.params.id));
    await batch.commit();
    return res.json({ ok: true });
  } catch (err) {
    console.error('Delete movie error:', err);
    return res.status(500).json({ error: 'Gagal menghapus film.' });
  }
});

app.post('/api/admin/showtimes', requireAuth, requireAdmin, async (req, res) => {
  const movieId = String(req.body?.movieId || '').trim();
  const studioId = Number(req.body?.studioId);
  const date = String(req.body?.date || '').trim();
  const time = String(req.body?.time || '').trim();
  const price = Math.max(10000, Number(req.body?.price) || 40000);

  if (!movieId || !STUDIOS[studioId] || !/^\d{4}-\d{2}-\d{2}$/.test(date) || !/^\d{2}:\d{2}$/.test(time)) {
    return res.status(400).json({ error: 'Data jadwal tayang tidak valid.' });
  }

  try {
    const movieSnap = await db.collection('movies').doc(movieId).get();
    if (!movieSnap.exists) {
      return res.status(404).json({ error: 'Film tidak ditemukan.' });
    }
    const studio = STUDIOS[studioId];
    const id = `${date}_s${studioId}_${time.replace(':', '')}`;
    const docRef = db.collection('showtimes').doc(id);
    const existing = await docRef.get();
    if (existing.exists) {
      return res.status(409).json({ error: 'Studio sudah terisi pada tanggal dan jam tersebut.' });
    }
    const data = {
      movieId,
      movieTitle: movieSnap.data().title,
      studioId: studio.id,
      studioName: studio.name,
      studioType: studio.type,
      date,
      time,
      price,
      capacity: ALL_SEATS.length,
      bookedSeats: [],
    };
    await docRef.set(data);
    return res.status(201).json({ showtime: { id, ...data } });
  } catch (err) {
    console.error('Add showtime error:', err);
    return res.status(500).json({ error: 'Gagal menambahkan jadwal tayang.' });
  }
});

app.delete('/api/admin/showtimes/:id', requireAuth, requireAdmin, async (req, res) => {
  try {
    await db.collection('showtimes').doc(req.params.id).delete();
    return res.json({ ok: true });
  } catch (err) {
    console.error('Delete showtime error:', err);
    return res.status(500).json({ error: 'Gagal menghapus jadwal tayang.' });
  }
});

app.post('/api/admin/orders/:id/confirm', requireAuth, requireAdmin, async (req, res) => {
  try {
    const ref = db.collection('orders').doc(req.params.id);
    const updated = await db.runTransaction(async (tx) => {
      const snap = await tx.get(ref);
      if (!snap.exists) {
        throw Object.assign(new Error('Pesanan tidak ditemukan.'), { status: 404 });
      }
      const cur = snap.data();
      if (cur.status !== 'menunggu') {
        throw Object.assign(new Error('Pesanan tidak dalam status menunggu.'), { status: 400 });
      }
      const paidAt = Date.now();
      const paymentRef = `CASH${crypto.randomBytes(3).toString('hex').toUpperCase()}`;
      const ticketCodes = (cur.seats || []).map(
        () => `TKT${crypto.randomBytes(3).toString('hex').toUpperCase()}`,
      );
      tx.update(ref, {
        status: 'lunas',
        paymentMethod: cur.paymentMethod || 'Tunai di Kasir',
        paymentCategory: cur.paymentCategory || 'tunai',
        paidAt,
        paymentRef,
        ticketCodes,
      });
      tx.set(db.collection('notifications').doc(), {
        ownerId: cur.ownerId,
        title: `Pembayaran Dikonfirmasi — ${cur.movieTitle}`,
        body: `Admin mengonfirmasi pesananmu (${paymentRef}). E-ticket kursi ${cur.seats.join(', ')} sudah aktif.`,
        read: false,
        createdAt: paidAt,
      });
      return { id: snap.id, ...cur, status: 'lunas', paidAt, paymentRef, ticketCodes };
    });
    return res.json({ order: updated });
  } catch (err) {
    return res.status(err.status || 500).json({ error: err.message || 'Gagal konfirmasi.' });
  }
});

app.use('/assets', express.static(path.resolve('assets'), { maxAge: '1d' }));
app.use(express.static(path.resolve('dist')));
app.use((req, res) => {
  if (req.path.startsWith('/api/')) {
    return res.status(404).json({ error: 'Endpoint tidak ditemukan.' });
  }
  return res.sendFile(path.resolve('dist/index.html'));
});

const port = Number(process.env.PORT) || 8080;
const host = process.env.K_SERVICE ? '0.0.0.0' : '127.0.0.1';

app.listen(port, host, () => {
  console.log(`JOMOKCINEMA listening on http://localhost:${port}`);
  ensureCatalogSeeded().catch((err) => console.error('Initial catalog seed failed:', err));
});
