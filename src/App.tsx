import React from 'react';
import {
  CheckCircle2,
  Database,
  FolderGit2,
  Smartphone,
  ShieldCheck,
  Terminal,
  ShoppingBag,
  Users,
  Receipt,
  MessageCircle,
} from 'lucide-react';

const sqlStats = [
  { label: 'Data Santri', value: '51', sub: '48 Aktif • Saldo & Limit' },
  { label: 'Katalog Produk', value: '33', sub: 'Harga, Stok & Kategori' },
  { label: 'Riwayat Transaksi', value: '3.398', sub: '4.398 Detail Item' },
  { label: 'Approval Hutang', value: '64', sub: 'Audit Trail Lengkap' },
];

const screens = [
  {
    icon: ShieldCheck,
    title: 'Login & Role Guard',
    desc: 'Autentikasi BCrypt ($2y$) kompatibel langsung dengan password hash dari Laravel SQL (Admin, Pengurus, Kasir).',
  },
  {
    icon: ShoppingBag,
    title: 'Kasir POS & 4 Mode Transaksi',
    desc: 'Belanja POS (Deposit, Cash, Hutang + Item Manual), Setor Saldo, Bayar Hutang, Tarik Saldo, dan Struk Digital.',
  },
  {
    icon: Users,
    title: 'Direktori Santri & Approval',
    desc: 'Kartu saldo & progress limit hutang, riwayat per santri, serta persetujuan/blokir batas hutang oleh Pengurus.',
  },
  {
    icon: Receipt,
    title: 'Laporan Keuangan & Backup SQL',
    desc: 'Ringkasan harian/bulanan, daftar piutang, top produk, ekspor & pulihkan backup .sql secara lokal.',
  },
  {
    icon: MessageCircle,
    title: 'Notifikasi WhatsApp Wali',
    desc: 'Kirim tagihan hutang atau struk transaksi via WhatsApp langsung (wa.me) maupun gateway Fonnte.',
  },
];

export default function App() {
  return (
    <div className="min-h-screen bg-slate-50 text-slate-900">
      <header className="bg-emerald-700 text-white px-6 py-8">
        <div className="max-w-5xl mx-auto flex flex-col gap-3">
          <div className="flex items-center gap-2 text-emerald-100 text-sm font-medium">
            <Smartphone className="w-4 h-4" />
            <span>Android Native Remake • Kotlin + Jetpack Compose + Material 3</span>
          </div>
          <h1 className="text-2xl sm:text-3xl font-bold tracking-tight">
            e-Kantin Pesantren Native (ekantin-native/)
          </h1>
          <p className="text-emerald-100 max-w-3xl text-sm sm:text-base">
            Ponpes Anak-Anak Rohmatul Ummah • Backend berdiri sendiri (Room SQLite offline-first) yang telah diisi ulang otomatis dari backup{' '}
            <code className="bg-emerald-800/80 px-1.5 py-0.5 rounded text-xs">edttqdqm_kantinpondok.sql</code>.
          </p>
        </div>
      </header>

      <main className="max-w-5xl mx-auto px-6 py-8 space-y-8">
        <section className="grid grid-cols-2 lg:grid-cols-4 gap-4">
          {sqlStats.map((item) => (
            <div key={item.label} className="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
              <div className="text-xs font-medium text-slate-500">{item.label}</div>
              <div className="text-2xl font-bold text-emerald-700 mt-1 tabular-nums">{item.value}</div>
              <div className="text-xs text-slate-500 mt-1">{item.sub}</div>
            </div>
          ))}
        </section>

        <section className="grid md:grid-cols-2 gap-6">
          <div className="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
            <div className="flex items-center gap-2 font-semibold text-slate-900">
              <FolderGit2 className="w-5 h-5 text-emerald-600" />
              <h2>Lokasi Folder & Sumber Data</h2>
            </div>
            <ul className="space-y-2 text-sm text-slate-600">
              <li className="flex items-start gap-2">
                <CheckCircle2 className="w-4 h-4 text-emerald-600 mt-0.5 shrink-0" />
                <span>
                  Proyek Android Studio: <code className="bg-slate-100 px-1.5 py-0.5 rounded text-slate-800">ekantin-native/</code>
                </span>
              </li>
              <li className="flex items-start gap-2">
                <CheckCircle2 className="w-4 h-4 text-emerald-600 mt-0.5 shrink-0" />
                <span>
                  Salinan Repo Asli: <code className="bg-slate-100 px-1.5 py-0.5 rounded text-slate-800">ekantin-native/legacy-repo/</code>
                </span>
              </li>
              <li className="flex items-start gap-2">
                <Database className="w-4 h-4 text-emerald-600 mt-0.5 shrink-0" />
                <span>
                  Seed SQL Terverifikasi: <code className="bg-slate-100 px-1.5 py-0.5 rounded text-slate-800">app/src/main/assets/ekantin_seed.sql</code> (7.958 baris SQL)
                </span>
              </li>
            </ul>
          </div>

          <div className="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
            <div className="flex items-center gap-2 font-semibold text-slate-900">
              <Terminal className="w-5 h-5 text-emerald-600" />
              <h2>Cara Build File .APK di Komputer Lokal</h2>
            </div>
            <ol className="space-y-2 text-sm text-slate-600 list-decimal list-inside">
              <li>Buka folder <code className="bg-slate-100 px-1.5 py-0.5 rounded text-slate-800">ekantin-native/</code> di Android Studio (JDK 17).</li>
              <li>Tunggu Gradle Sync mengunduh dependensi Compose, Room, dan BCrypt.</li>
              <li>Pilih menu <strong>Build &rarr; Build APK(s)</strong> untuk menghasilkan <code className="bg-slate-100 px-1.5 py-0.5 rounded text-slate-800">app-debug.apk</code>.</li>
            </ol>
          </div>
        </section>

        <section className="space-y-4">
          <h2 className="text-lg font-bold text-slate-900">Fitur Aplikasi Android Native</h2>
          <div className="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
            {screens.map((s) => {
              const Icon = s.icon;
              return (
                <div key={s.title} className="bg-white rounded-2xl border border-slate-200 p-4 space-y-2">
                  <div className="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center">
                    <Icon className="w-5 h-5" />
                  </div>
                  <h3 className="font-semibold text-sm text-slate-900">{s.title}</h3>
                  <p className="text-xs text-slate-600 leading-relaxed">{s.desc}</p>
                </div>
              );
            })}
          </div>
        </section>
      </main>
    </div>
  );
}
