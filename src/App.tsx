import React, { useEffect, useMemo, useState } from 'react';
import {
  User,
  onAuthStateChanged,
  signInWithPopup,
  signOut,
} from 'firebase/auth';
import {
  collection,
  deleteDoc,
  doc,
  getDoc,
  getDocs,
  limit,
  onSnapshot,
  orderBy,
  query,
  serverTimestamp,
  setDoc,
  where,
  writeBatch,
} from 'firebase/firestore';
import {
  CheckCircle2,
  Cloud,
  CloudUpload,
  Copy,
  Database,
  ExternalLink,
  LogIn,
  LogOut,
  Package,
  Receipt,
  RefreshCw,
  ShieldCheck,
  Smartphone,
  Trash2,
  UserPlus,
  Users,
} from 'lucide-react';
import {
  ANDROID_PACKAGE_NAME,
  ANDROID_SHA1,
  auth,
  BOOTSTRAPPED_ADMIN_EMAIL,
  db,
  googleProvider,
  handleFirestoreError,
  OperationType,
} from './firebase';
import firebaseConfig from '../firebase-applet-config.json';
import initialSeed from './data/initialSeed.json';

interface CloudSantri {
  id: string;
  localId: number;
  nomorInduk: string;
  nama: string;
  kelasKamar: string;
  saldo: number;
  statusHutang: string;
  batasHutang: number;
  isActive: boolean;
}

interface CloudProduct {
  id: string;
  localId: number;
  kodeProduk: string;
  namaProduk: string;
  harga: number;
  stok: number;
  kategori?: string;
  isActive: boolean;
}

interface CloudTrx {
  id: string;
  transactionCode: string;
  santriNama: string;
  kasirName: string;
  transactionType: string;
  totalAmount: number;
  paymentMethod: string;
  transactionDate: string;
}

interface StaffInvite {
  id: string;
  email: string;
  name: string;
  role: string;
  active: boolean;
}

function formatRupiah(amount: number): string {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
  }).format(amount);
}

export default function App() {
  const [authReady, setAuthReady] = useState(false);
  const [user, setUser] = useState<User | null>(null);
  const [staffRole, setStaffRole] = useState<string | null>(null);
  const [authMessage, setAuthMessage] = useState<string | null>(null);

  const [santriList, setSantriList] = useState<CloudSantri[]>([]);
  const [products, setProducts] = useState<CloudProduct[]>([]);
  const [transactions, setTransactions] = useState<CloudTrx[]>([]);
  const [invites, setInvites] = useState<StaffInvite[]>([]);
  const [isSeeded, setIsSeeded] = useState(false);
  const [busyMsg, setBusyMsg] = useState<string | null>(null);
  const [statusNotice, setStatusNotice] = useState<string | null>(null);

  const [activeTab, setActiveTab] = useState<'overview' | 'santri' | 'products' | 'staff'>('overview');
  const [inviteEmail, setInviteEmail] = useState('');
  const [inviteName, setInviteName] = useState('');
  const [inviteRole, setInviteRole] = useState<'kasir' | 'pengurus' | 'admin'>('kasir');

  useEffect(() => {
    const unsub = onAuthStateChanged(auth, async (u) => {
      setUser(u);
      setAuthMessage(null);
      if (!u) {
        setStaffRole(null);
        setAuthReady(true);
        return;
      }
      const email = (u.email || '').trim().toLowerCase();
      if (!u.emailVerified || !email) {
        setStaffRole(null);
        setAuthMessage('Email Google belum terverifikasi.');
        setAuthReady(true);
        return;
      }

      try {
        if (email === BOOTSTRAPPED_ADMIN_EMAIL) {
          setStaffRole('admin');
          const staffRef = doc(db, 'staff', u.uid);
          const snap = await getDoc(staffRef);
          if (!snap.exists()) {
            await setDoc(staffRef, {
              uid: u.uid,
              email,
              name: (u.displayName || 'Admin e-Kantin').slice(0, 120),
              role: 'admin',
              active: true,
              inviteId: 'bootstrap',
              createdAt: serverTimestamp(),
              updatedAt: serverTimestamp(),
            });
          }
        } else {
          const staffRef = doc(db, 'staff', u.uid);
          const snap = await getDoc(staffRef);
          if (snap.exists() && snap.data().active === true) {
            setStaffRole(String(snap.data().role || 'kasir'));
          } else {
            const invQ = query(
              collection(db, 'staff_invites'),
              where('email', '==', email),
              limit(5)
            );
            const invSnap = await getDocs(invQ);
            const activeInv = invSnap.docs.find((d) => d.data().active === true);
            if (activeInv) {
              const invData = activeInv.data();
              const role = String(invData.role || 'kasir');
              await setDoc(staffRef, {
                uid: u.uid,
                email,
                name: String(invData.name || u.displayName || email).slice(0, 120),
                role,
                active: true,
                inviteId: activeInv.id,
                createdAt: serverTimestamp(),
                updatedAt: serverTimestamp(),
              });
              setStaffRole(role);
            } else {
              setStaffRole(null);
              setAuthMessage(`Akun ${email} belum diundang oleh Admin (${BOOTSTRAPPED_ADMIN_EMAIL}).`);
            }
          }
        }
      } catch (err) {
        handleFirestoreError(err, OperationType.GET, `staff/${u.uid}`);
      } finally {
        setAuthReady(true);
      }
    });
    return unsub;
  }, []);

  useEffect(() => {
    if (!authReady || !user || !staffRole) {
      setSantriList([]);
      setProducts([]);
      setTransactions([]);
      setInvites([]);
      return;
    }

    const unsubSeed = onSnapshot(
      doc(db, 'metadata', 'seed_state'),
      (snap) => {
        setIsSeeded(snap.exists());
      },
      (err) => handleFirestoreError(err, OperationType.GET, 'metadata/seed_state')
    );

    const unsubSantri = onSnapshot(
      query(collection(db, 'santri'), limit(500)),
      (snap) => {
        setSantriList(
          snap.docs
            .map((d) => ({ id: d.id, ...(d.data() as Omit<CloudSantri, 'id'>) }))
            .filter((s) => s.isActive)
            .sort((a, b) => a.nama.localeCompare(b.nama))
        );
      },
      (err) => handleFirestoreError(err, OperationType.LIST, 'santri')
    );

    const unsubProducts = onSnapshot(
      query(collection(db, 'products'), limit(500)),
      (snap) => {
        setProducts(
          snap.docs
            .map((d) => ({ id: d.id, ...(d.data() as Omit<CloudProduct, 'id'>) }))
            .sort((a, b) => a.namaProduk.localeCompare(b.namaProduk))
        );
      },
      (err) => handleFirestoreError(err, OperationType.LIST, 'products')
    );

    const unsubTrx = onSnapshot(
      query(collection(db, 'transactions'), orderBy('transactionDate', 'desc'), limit(100)),
      (snap) => {
        setTransactions(
          snap.docs.map((d) => ({ id: d.id, ...(d.data() as Omit<CloudTrx, 'id'>) }))
        );
      },
      (err) => handleFirestoreError(err, OperationType.LIST, 'transactions')
    );

    let unsubInvites: (() => void) | undefined;
    if (staffRole === 'admin') {
      unsubInvites = onSnapshot(
        query(collection(db, 'staff_invites'), limit(100)),
        (snap) => {
          setInvites(
            snap.docs.map((d) => ({ id: d.id, ...(d.data() as Omit<StaffInvite, 'id'>) }))
          );
        },
        (err) => handleFirestoreError(err, OperationType.LIST, 'staff_invites')
      );
    }

    return () => {
      unsubSeed();
      unsubSantri();
      unsubProducts();
      unsubTrx();
      unsubInvites?.();
    };
  }, [authReady, user, staffRole]);

  const summary = useMemo(() => {
    const totalDeposit = santriList.filter((s) => s.saldo > 0).reduce((acc, s) => acc + s.saldo, 0);
    const totalDebt = santriList.filter((s) => s.saldo < 0).reduce((acc, s) => acc + Math.abs(s.saldo), 0);
    return {
      totalDeposit,
      totalDebt,
      activeSantri: santriList.length,
      productCount: products.length,
    };
  }, [santriList, products]);

  async function handleLogin() {
    setAuthMessage(null);
    try {
      await signInWithPopup(auth, googleProvider);
    } catch (err) {
      setAuthMessage(err instanceof Error ? err.message : 'Gagal login Google');
    }
  }

  async function handleSeedToCloud() {
    if (!user || staffRole !== 'admin') return;
    setBusyMsg('Mengunggah data awal dari backup SQL ke Cloud Firestore...');
    setStatusNotice(null);
    try {
      let batch = writeBatch(db);
      let ops = 0;

      const commitIfNeeded = async (force = false) => {
        if (ops >= 350 || (force && ops > 0)) {
          await batch.commit();
          batch = writeBatch(db);
          ops = 0;
        }
      };

      const santriNameMap = new Map<number, string>();
      for (const s of initialSeed.santri) {
        santriNameMap.set(s.id, s.nama);
        const payload: Record<string, unknown> = {
          localId: s.id,
          nomorInduk: String(s.nomor_induk || `S-${s.id}`).slice(0, 40),
          nama: String(s.nama || `Santri ${s.id}`).slice(0, 120),
          kelasKamar: String(s.kelas_kamar || '-').slice(0, 80),
          namaOrangTua: String(s.nama_orang_tua || '').slice(0, 120),
          noHpOrangTua: String(s.no_hp_orang_tua || '').slice(0, 30),
          saldo: Number(s.saldo || 0),
          statusHutang: s.status_hutang || 'belum_diizinkan',
          batasHutang: Math.max(0, Number(s.batas_hutang || 0)),
          isActive: Boolean(s.is_active),
          updatedByUid: user.uid,
          createdAt: serverTimestamp(),
          updatedAt: serverTimestamp(),
        };
        if (s.deleted_at) {
          payload.deletedAt = String(s.deleted_at).slice(0, 40);
        }
        batch.set(doc(db, 'santri', `santri_${s.id}`), payload);
        ops++;
        await commitIfNeeded();
      }

      for (const p of initialSeed.products) {
        const payload: Record<string, unknown> = {
          localId: p.id,
          kodeProduk: String(p.kode_produk || `P-${p.id}`).slice(0, 60),
          namaProduk: String(p.nama_produk || `Produk ${p.id}`).slice(0, 160),
          harga: Math.max(1, Number(p.harga || 1)),
          stok: Math.max(0, Math.round(Number(p.stok || 0))),
          isActive: Boolean(p.is_active),
          updatedByUid: user.uid,
          createdAt: serverTimestamp(),
          updatedAt: serverTimestamp(),
        };
        if (p.kategori) {
          payload.kategori = String(p.kategori).slice(0, 80);
        }
        batch.set(doc(db, 'products', `prod_${p.id}`), payload);
        ops++;
        await commitIfNeeded();
      }

      for (const st of initialSeed.settings) {
        if (st.key === 'whatsapp_token') {
          batch.set(doc(db, 'admin_secrets', 'fonnte'), {
            whatsappToken: String(st.value || '').slice(0, 300),
            updatedBy: user.uid,
            createdAt: serverTimestamp(),
            updatedAt: serverTimestamp(),
          });
        } else {
          const cleanKey = String(st.key).toLowerCase().replace(/[^a-z0-9_]/g, '_').slice(0, 80);
          batch.set(doc(db, 'settings', cleanKey), {
            key: cleanKey,
            value: String(st.value || '').slice(0, 500),
            updatedBy: user.uid,
            createdAt: serverTimestamp(),
            updatedAt: serverTimestamp(),
          });
        }
        ops++;
        await commitIfNeeded();
      }

      for (const t of initialSeed.transactions) {
        const cleanCode = String(t.transaction_code).replace(/[^a-zA-Z0-9_-]/g, '-').slice(0, 60);
        const payload: Record<string, unknown> = {
          localId: t.id,
          transactionCode: cleanCode,
          santriDocId: `santri_${t.santri_id}`,
          santriLocalId: t.santri_id,
          santriNama: String(t.santri_nama || santriNameMap.get(t.santri_id) || 'Santri').slice(0, 120),
          kasirUid: user.uid,
          kasirName: String(t.kasir_name || 'Kasir').slice(0, 120),
          kasirLocalId: t.kasir_id,
          transactionType: t.transaction_type,
          totalAmount: Math.max(1, Number(t.total_amount)),
          paymentMethod: t.payment_method,
          saldoSebelum: Number(t.saldo_sebelum),
          saldoSesudah: Number(t.saldo_sesudah),
          transactionDate: String(t.transaction_date).slice(0, 32),
          createdAt: serverTimestamp(),
          updatedAt: serverTimestamp(),
        };
        if (t.keterangan) {
          payload.keterangan = String(t.keterangan).slice(0, 300);
        }
        batch.set(doc(db, 'transactions', cleanCode), payload);
        ops++;
        await commitIfNeeded();
      }

      batch.set(doc(db, 'metadata', 'seed_state'), {
        seededBy: user.uid,
        santriCount: initialSeed.santri.length,
        productCount: initialSeed.products.length,
        transactionCount: initialSeed.transactions.length,
        createdAt: serverTimestamp(),
        updatedAt: serverTimestamp(),
      });
      ops++;
      await commitIfNeeded(true);

      setStatusNotice(
        `Berhasil mengunggah ${initialSeed.santri.length} santri, ${initialSeed.products.length} produk, dan ${initialSeed.transactions.length} transaksi ke Cloud Firestore.`
      );
    } catch (err) {
      handleFirestoreError(err, OperationType.WRITE, 'metadata/seed_state');
    } finally {
      setBusyMsg(null);
    }
  }

  async function handleAddInvite(e: React.FormEvent) {
    e.preventDefault();
    if (!user || staffRole !== 'admin') return;
    const email = inviteEmail.trim().toLowerCase();
    if (!email.includes('@')) return;
    const id = `inv_${Date.now()}`;
    try {
      await setDoc(doc(db, 'staff_invites', id), {
        email: email.slice(0, 160),
        name: (inviteName.trim() || email.split('@')[0]).slice(0, 120),
        role: inviteRole,
        active: true,
        createdBy: user.uid,
        createdAt: serverTimestamp(),
        updatedAt: serverTimestamp(),
      });
      setInviteEmail('');
      setInviteName('');
      setStatusNotice(`Undangan cloud ditambahkan untuk ${email}`);
    } catch (err) {
      handleFirestoreError(err, OperationType.CREATE, `staff_invites/${id}`);
    }
  }

  async function handleRevokeInvite(inviteId: string) {
    try {
      await deleteDoc(doc(db, 'staff_invites', inviteId));
    } catch (err) {
      handleFirestoreError(err, OperationType.DELETE, `staff_invites/${inviteId}`);
    }
  }

  return (
    <div className="min-h-screen bg-slate-50 text-slate-900">
      <header className="bg-emerald-700 text-white px-6 py-6">
        <div className="max-w-5xl mx-auto flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
          <div className="space-y-1">
            <div className="flex items-center gap-2 text-emerald-100 text-xs font-medium">
              <Cloud className="w-4 h-4" />
              <span>Cloud Sync Pusat • Android Native (ekantin-native/) & Web Console</span>
            </div>
            <h1 className="text-xl sm:text-2xl font-bold tracking-tight">
              e-Kantin Pesantren — Sinkronisasi Multi-HP
            </h1>
            <p className="text-emerald-100 text-xs sm:text-sm">
              Ponpes Anak-Anak Rohmatul Ummah • Database Cloud Real-Time
            </p>
          </div>

          {user && (
            <div className="flex items-center gap-3 bg-emerald-800/70 px-3.5 py-2 rounded-xl">
              <div className="text-right">
                <div className="text-xs font-semibold">{user.email}</div>
                <div className="text-[11px] text-emerald-200 uppercase">
                  {staffRole || 'Menunggu Akses'}
                </div>
              </div>
              <button
                type="button"
                onClick={() => signOut(auth)}
                className="p-2 rounded-lg bg-emerald-900/60 hover:bg-emerald-900 text-white"
                title="Keluar"
              >
                <LogOut className="w-4 h-4" />
              </button>
            </div>
          )}
        </div>
      </header>

      <main className="max-w-5xl mx-auto px-6 py-6 space-y-6">
        {!authReady ? (
          <div className="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
            Memeriksa status autentikasi cloud...
          </div>
        ) : !user || !staffRole ? (
          <div className="grid md:grid-cols-2 gap-6 items-start">
            <div className="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
              <div className="flex items-center gap-2 font-bold text-slate-900">
                <ShieldCheck className="w-5 h-5 text-emerald-600" />
                <h2>Masuk Dashboard Sinkronisasi Cloud</h2>
              </div>
              <p className="text-sm text-slate-600 leading-relaxed">
                Masuk dengan akun Google Admin (<code className="bg-slate-100 px-1.5 py-0.5 rounded text-xs">{BOOTSTRAPPED_ADMIN_EMAIL}</code>) atau email petugas yang sudah diundang untuk mengunggah data awal <code className="bg-slate-100 px-1.5 py-0.5 rounded text-xs">.sql</code> ke cloud, mengundang HP kasir lain, dan memantau saldo secara real-time.
              </p>
              {authMessage && (
                <div className="rounded-xl bg-red-50 border border-red-200 p-3 text-xs text-red-700">
                  {authMessage}
                </div>
              )}
              <button
                type="button"
                onClick={handleLogin}
                className="w-full flex items-center justify-center gap-2 py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-sm"
              >
                <LogIn className="w-4 h-4" />
                <span>Masuk dengan Google</span>
              </button>
            </div>

            <div className="bg-white rounded-2xl border border-slate-200 p-6 space-y-3">
              <div className="flex items-center gap-2 font-bold text-slate-900">
                <Smartphone className="w-5 h-5 text-emerald-600" />
                <h2>Pengaturan Sekali Saja untuk Login Google di APK</h2>
              </div>
              <p className="text-xs text-slate-600 leading-relaxed">
                Agar tombol <strong>Masuk Google (Sync Multi-HP)</strong> di aplikasi Android APK berjalan di semua HP, daftarkan aplikasi Android berikut satu kali di Firebase Console:
              </p>
              <div className="bg-slate-50 rounded-xl p-3 space-y-2 text-xs font-mono">
                <div>
                  <span className="text-slate-500">Package:</span> {ANDROID_PACKAGE_NAME}
                </div>
                <div className="break-all">
                  <span className="text-slate-500">SHA-1:</span> {ANDROID_SHA1}
                </div>
              </div>
              <a
                href={`https://console.firebase.google.com/project/${firebaseConfig.projectId}/settings/general`}
                target="_blank"
                rel="noreferrer"
                className="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 hover:underline"
              >
                <span>Buka Project Settings Firebase Console</span>
                <ExternalLink className="w-3.5 h-3.5" />
              </a>
            </div>
          </div>
        ) : (
          <>
            {statusNotice && (
              <div className="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800 flex items-center justify-between">
                <span>{statusNotice}</span>
                <button type="button" onClick={() => setStatusNotice(null)} className="text-xs font-semibold underline">
                  Tutup
                </button>
              </div>
            )}

            {/* KPI Cards */}
            <section className="grid grid-cols-2 lg:grid-cols-4 gap-4">
              <div className="bg-white rounded-2xl border border-slate-200 p-4">
                <div className="text-xs text-slate-500">Total Deposit Cloud</div>
                <div className="text-xl font-bold text-emerald-700 mt-1 tabular-nums">
                  {formatRupiah(summary.totalDeposit)}
                </div>
              </div>
              <div className="bg-white rounded-2xl border border-slate-200 p-4">
                <div className="text-xs text-slate-500">Total Piutang Cloud</div>
                <div className="text-xl font-bold text-red-600 mt-1 tabular-nums">
                  {formatRupiah(summary.totalDebt)}
                </div>
              </div>
              <div className="bg-white rounded-2xl border border-slate-200 p-4">
                <div className="text-xs text-slate-500">Santri Aktif</div>
                <div className="text-xl font-bold text-slate-900 mt-1 tabular-nums">
                  {summary.activeSantri}
                </div>
              </div>
              <div className="bg-white rounded-2xl border border-slate-200 p-4">
                <div className="text-xs text-slate-500">Produk Cloud</div>
                <div className="text-xl font-bold text-slate-900 mt-1 tabular-nums">
                  {summary.productCount}
                </div>
              </div>
            </section>

            {/* Navigation Tabs */}
            <div className="flex flex-wrap gap-2">
              {[
                { id: 'overview', label: 'Kontrol Cloud & APK', icon: Cloud },
                { id: 'santri', label: `Santri (${santriList.length})`, icon: Users },
                { id: 'products', label: `Produk (${products.length})`, icon: Package },
                { id: 'staff', label: `Petugas HP (${invites.length})`, icon: UserPlus },
              ].map((t) => {
                const Icon = t.icon;
                const active = activeTab === t.id;
                return (
                  <button
                    key={t.id}
                    type="button"
                    onClick={() => setActiveTab(t.id as typeof activeTab)}
                    className={`flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-semibold transition ${
                      active
                        ? 'bg-emerald-600 text-white'
                        : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-100'
                    }`}
                  >
                    <Icon className="w-4 h-4" />
                    <span>{t.label}</span>
                  </button>
                );
              })}
            </div>

            {activeTab === 'overview' && (
              <div className="grid md:grid-cols-2 gap-6">
                <div className="bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
                  <div className="flex items-center justify-between">
                    <div className="flex items-center gap-2 font-bold text-slate-900">
                      <Database className="w-5 h-5 text-emerald-600" />
                      <h2>Inisialisasi Data Backup ke Cloud</h2>
                    </div>
                    <span
                      className={`px-2.5 py-1 rounded-lg text-xs font-semibold ${
                        isSeeded ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'
                      }`}
                    >
                      {isSeeded ? 'Sudah Tersinkron' : 'Belum Diunggah'}
                    </span>
                  </div>
                  <p className="text-xs text-slate-600 leading-relaxed">
                    Klik tombol di bawah untuk mengunggah 51 data santri, 33 produk, pengaturan kantin, dan 40 transaksi terbaru dari file <code className="bg-slate-100 px-1 rounded">.sql</code> Anda ke Cloud Firestore sehingga semua HP langsung melihat data yang sama.
                  </p>
                  {staffRole === 'admin' && (
                    <button
                      type="button"
                      disabled={Boolean(busyMsg)}
                      onClick={handleSeedToCloud}
                      className="w-full flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white text-sm font-semibold"
                    >
                      {busyMsg ? <RefreshCw className="w-4 h-4 animate-spin" /> : <CloudUpload className="w-4 h-4" />}
                      <span>
                        {busyMsg || (isSeeded ? 'Sinkron Ulang Data Awal ke Cloud' : 'Unggah Data Awal (.sql) ke Cloud')}
                      </span>
                    </button>
                  )}
                </div>

                <div className="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
                  <div className="flex items-center gap-2 font-bold text-slate-900">
                    <Smartphone className="w-5 h-5 text-emerald-600" />
                    <h2>Aktivasi Login Google di APK Android</h2>
                  </div>
                  <p className="text-xs text-slate-600 leading-relaxed">
                    Daftarkan app Android berikut di Firebase Console &rarr; Project Settings &rarr; Add App (Android):
                  </p>
                  <div className="bg-slate-50 rounded-xl p-3 space-y-2 text-xs font-mono">
                    <div className="flex items-center justify-between gap-2">
                      <span>Paket: {ANDROID_PACKAGE_NAME}</span>
                      <button
                        type="button"
                        onClick={() => navigator.clipboard.writeText(ANDROID_PACKAGE_NAME)}
                        className="text-emerald-700 hover:underline inline-flex items-center gap-1 font-sans"
                      >
                        <Copy className="w-3 h-3" /> Salin
                      </button>
                    </div>
                    <div className="flex items-center justify-between gap-2">
                      <span className="truncate">SHA-1: {ANDROID_SHA1}</span>
                      <button
                        type="button"
                        onClick={() => {
                          navigator.clipboard.writeText(ANDROID_SHA1);
                          setStatusNotice('SHA-1 berhasil disalin.');
                        }}
                        className="text-emerald-700 hover:underline inline-flex items-center gap-1 font-sans shrink-0"
                      >
                        <Copy className="w-3 h-3" /> Salin
                      </button>
                    </div>
                  </div>
                  <a
                    href={`https://console.firebase.google.com/project/${firebaseConfig.projectId}/settings/general`}
                    target="_blank"
                    rel="noreferrer"
                    className="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 hover:underline"
                  >
                    <span>Buka Firebase Console</span>
                    <ExternalLink className="w-3.5 h-3.5" />
                  </a>
                </div>

                <div className="md:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
                  <div className="flex items-center gap-2 font-bold text-slate-900">
                    <Receipt className="w-5 h-5 text-emerald-600" />
                    <h2>Transaksi Cloud Terbaru ({transactions.length})</h2>
                  </div>
                  <div className="divide-y divide-slate-100">
                    {transactions.slice(0, 12).map((t) => (
                      <div key={t.id} className="py-2.5 flex items-center justify-between text-sm">
                        <div>
                          <div className="font-semibold text-slate-900">{t.santriNama}</div>
                          <div className="text-xs text-slate-500">
                            {t.transactionType} • {t.transactionDate} • {t.kasirName}
                          </div>
                        </div>
                        <div className="font-bold tabular-nums text-emerald-700">
                          {formatRupiah(t.totalAmount)}
                        </div>
                      </div>
                    ))}
                    {transactions.length === 0 && (
                      <div className="py-4 text-xs text-slate-500">
                        Belum ada transaksi di cloud. Klik &ldquo;Unggah Data Awal (.sql) ke Cloud&rdquo; untuk memulai.
                      </div>
                    )}
                  </div>
                </div>
              </div>
            )}

            {activeTab === 'santri' && (
              <div className="bg-white rounded-2xl border border-slate-200 divide-y divide-slate-100">
                {santriList.map((s) => (
                  <div key={s.id} className="p-4 flex items-center justify-between text-sm">
                    <div>
                      <div className="font-semibold text-slate-900">{s.nama}</div>
                      <div className="text-xs text-slate-500">
                        {s.nomorInduk} • {s.kelasKamar}
                      </div>
                    </div>
                    <div
                      className={`font-bold tabular-nums ${
                        s.saldo < 0 ? 'text-red-600' : 'text-emerald-700'
                      }`}
                    >
                      {formatRupiah(s.saldo)}
                    </div>
                  </div>
                ))}
              </div>
            )}

            {activeTab === 'products' && (
              <div className="bg-white rounded-2xl border border-slate-200 divide-y divide-slate-100">
                {products.map((p) => (
                  <div key={p.id} className="p-4 flex items-center justify-between text-sm">
                    <div>
                      <div className="font-semibold text-slate-900">{p.namaProduk}</div>
                      <div className="text-xs text-slate-500">
                        {p.kodeProduk} • Stok: {p.stok}
                      </div>
                    </div>
                    <div className="font-bold tabular-nums text-emerald-700">
                      {formatRupiah(p.harga)}
                    </div>
                  </div>
                ))}
              </div>
            )}

            {activeTab === 'staff' && staffRole === 'admin' && (
              <div className="grid md:grid-cols-2 gap-6">
                <form onSubmit={handleAddInvite} className="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
                  <h2 className="font-bold text-slate-900">Undang HP Kasir / Pengurus Baru</h2>
                  <p className="text-xs text-slate-600">
                    Masukkan alamat Gmail yang dipakai di HP lain agar otomatis dapat login &amp; sinkronisasi.
                  </p>
                  <input
                    type="text"
                    value={inviteName}
                    onChange={(e) => setInviteName(e.target.value)}
                    placeholder="Nama petugas (misal: Kasir Putra)"
                    className="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm"
                  />
                  <input
                    type="email"
                    required
                    value={inviteEmail}
                    onChange={(e) => setInviteEmail(e.target.value)}
                    placeholder="Email Google (contoh: kasir1@gmail.com)"
                    className="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm"
                  />
                  <div className="flex gap-2">
                    {(['kasir', 'pengurus', 'admin'] as const).map((r) => (
                      <button
                        key={r}
                        type="button"
                        onClick={() => setInviteRole(r)}
                        className={`flex-1 py-2 rounded-xl text-xs font-semibold uppercase border ${
                          inviteRole === r
                            ? 'bg-emerald-600 text-white border-emerald-600'
                            : 'bg-slate-50 text-slate-700 border-slate-200'
                        }`}
                      >
                        {r}
                      </button>
                    ))}
                  </div>
                  <button
                    type="submit"
                    className="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold"
                  >
                    Simpan Undangan
                  </button>
                </form>

                <div className="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
                  <h2 className="font-bold text-slate-900">Daftar Email Terundang ({invites.length})</h2>
                  <div className="divide-y divide-slate-100">
                    {invites.map((inv) => (
                      <div key={inv.id} className="py-2.5 flex items-center justify-between">
                        <div>
                          <div className="text-sm font-semibold text-slate-900">{inv.name}</div>
                          <div className="text-xs text-slate-500">
                            {inv.email} • <span className="uppercase font-semibold text-emerald-700">{inv.role}</span>
                          </div>
                        </div>
                        <button
                          type="button"
                          onClick={() => handleRevokeInvite(inv.id)}
                          className="p-2 text-red-600 hover:bg-red-50 rounded-lg"
                          title="Hapus undangan"
                        >
                          <Trash2 className="w-4 h-4" />
                        </button>
                      </div>
                    ))}
                    {invites.length === 0 && (
                      <div className="py-4 text-xs text-slate-500 flex items-center gap-2">
                        <CheckCircle2 className="w-4 h-4 text-emerald-600" />
                        <span>Belum ada undangan tambahan. Admin utama selalu aktif.</span>
                      </div>
                    )}
                  </div>
                </div>
              </div>
            )}
          </>
        )}
      </main>
    </div>
  );
}
