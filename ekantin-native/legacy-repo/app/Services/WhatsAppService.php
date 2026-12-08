<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    /**
     * Send message via Fonnte
     */
    public function sendMessage($to, $message)
    {
        $status = setting('whatsapp_status', 'inactive');
        $token = setting('whatsapp_token');

        if ($status !== 'active') {
            Log::warning("WhatsApp failed: Status is inactive");
            return ['success' => false, 'message' => 'Status WhatsApp tidak aktif di pengaturan.'];
        }
        if (empty($token)) {
            Log::warning("WhatsApp failed: Token is empty");
            return ['success' => false, 'message' => 'Token WhatsApp (Fonnte) belum diisi di pengaturan.'];
        }
        if (empty($to)) {
            Log::warning("WhatsApp failed: Target number is empty");
            return ['success' => false, 'message' => 'Nomor WhatsApp tujuan tidak ditemukan.'];
        }

        // Add footer if exists
        $footer = setting('whatsapp_footer');
        if (!empty($footer)) {
            $message .= "\n\n" . $footer;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => $token
            ])
                ->withoutVerifying()
                ->timeout(15) // Add timeout for hosting
                ->post('https://api.fonnte.com/send', [
                    'target' => $to,
                    'message' => $message,
                    'countryCode' => '62', // Default Indonesia
                ]);

            if ($response->successful()) {
                Log::info("WhatsApp sent to {$to}: " . $response->body());
                return ['success' => true, 'message' => 'Notifikasi berhasil dikirim!'];
            } else {
                $errorData = $response->json();
                $errorMessage = $errorData['reason'] ?? $response->body();
                Log::error("WhatsApp failed to {$to}: " . $response->body());
                return ['success' => false, 'message' => 'Gagal dari Fonnte: ' . $errorMessage];
            }
        } catch (\Exception $e) {
            Log::error("WhatsApp error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Kesalahan koneksi: ' . $e->getMessage()];
        }
    }

    /**
     * Send notification for a transaction
     */
    public function sendNotification(Transaction $transaction)
    {
        $santri = $transaction->santri;
        if (!$santri || empty($santri->no_hp_orang_tua)) {
            return ['success' => false, 'message' => 'Nomor HP orang tua tidak terdaftar.'];
        }

        $message = $this->formatMessage($transaction);
        if (!$message) {
            return ['success' => false, 'message' => 'Gagal memformat pesan.'];
        }

        $result = $this->sendMessage($santri->no_hp_orang_tua, $message);

        if ($result['success']) {
            $transaction->update(['wa_sent_at' => now()]);
        }

        return $result;
    }

    /**
     * Send debt summary notification
     */
    public function sendDebtSummary(\App\Models\Santri $santri)
    {
        if (empty($santri->no_hp_orang_tua)) {
            Log::warning("WhatsApp Debt Summary failed: Parent phone number is empty for Santri ID {$santri->id}");
            return ['success' => false, 'message' => 'Nomor HP orang tua tidak terdaftar untuk santri ini.'];
        }

        if ($santri->saldo >= 0) {
            Log::warning("WhatsApp Debt Summary failed: Santri ID {$santri->id} has no debt (Saldo: {$santri->saldo})");
            return ['success' => false, 'message' => 'Santri tidak memiliki hutang (saldo positif).'];
        }

        $hutang = number_format(abs((float) $santri->saldo), 0, ',', '.');
        $pesantren = setting('pesantren_name', 'Kantin Pesantren');

        $message = "*PEMBERITAHUAN TANGGUNGAN KOPERASI - {$pesantren}*\n";
        $message .= "------------------------------------------\n";
        $message .= "Nama: *{$santri->nama}*\n";
        $message .= "ID: {$santri->nomor_induk}\n";
        $message .= "------------------------------------------\n\n";
        $message .= "Assalamu'alaikum Wr. Wb.\n\n";
        $message .= "Menginfokan bahwa saat ini Ananda *{$santri->nama}* memiliki saldo minus sebesar:\n";
        $message .= "💰 *Rp {$hutang}*\n\n";
        $message .= "Mohon kepada bapak/ibu wali santri untuk segera melakukan pelunasan tanggungan yang ada. Sekian Terima kasih.\n";

        return $this->sendMessage($santri->no_hp_orang_tua, $message);
    }

    /**
     * Format message based on transaction type
     */
    protected function formatMessage(Transaction $transaction)
    {
        $santri = $transaction->santri;
        $type = $transaction->transaction_type;
        $amount = number_format((float) $transaction->total_amount, 0, ',', '.');
        $code = $transaction->transaction_code;
        $date = $transaction->transaction_date->format('d/m/Y H:i');
        $pesantren = setting('pesantren_name', 'Kantin Pesantren');

        $message = "*NOTIFIKASI TRANSAKSI - {$pesantren}*\n";
        $message .= "------------------------------------------\n";
        $message .= "Nama: *{$santri->nama}*\n";
        $message .= "ID: {$santri->nomor_induk}\n";
        $message .= "Waktu: {$date}\n";
        $message .= "Kode: `{$code}`\n";
        $message .= "------------------------------------------\n\n";

        switch ($type) {
            case 'deposit_masuk':
                $message .= "💰 *INFO DEPOSIT (TAMBAH SALDO)*\n";
                $message .= "Jumlah: *Rp {$amount}*\n";
                $message .= "Saldo Akhir: *Rp " . number_format((float) $transaction->saldo_sesudah, 0, ',', '.') . "*\n";
                $message .= "\nAlhamdulillah, saldo telah berhasil ditambahkan.";
                break;

            case 'pembelian_cash':
            case 'pembelian_deposit':
            case 'pembelian_hutang':
                $title = $type === 'pembelian_hutang' ? "🛒 *INFO BELANJA (HUTANG)*" : "🛒 *INFO BELANJA*";
                $message .= "{$title}\n";
                $message .= "Total Belanja: *Rp {$amount}*\n";

                if ($type === 'pembelian_deposit') {
                    $message .= "Sisa Saldo: *Rp " . number_format((float) $transaction->saldo_sesudah, 0, ',', '.') . "*\n";
                } elseif ($type === 'pembelian_hutang' || $transaction->saldo_sesudah < 0) {
                    $message .= "Sisa Hutang: *Rp " . number_format(abs((float) $transaction->saldo_sesudah), 0, ',', '.') . "*\n";
                }

                if ($transaction->details->count() > 0) {
                    $message .= "\n*Rincian Barang:*\n";
                    foreach ($transaction->details as $detail) {
                        $message .= "- {$detail->nama_produk} ({$detail->quantity}x)\n";
                    }
                }
                break;

            case 'pembayaran_hutang':
                $message .= "✅ *INFO PEMBAYARAN HUTANG*\n";
                $message .= "Jumlah Bayar: *Rp {$amount}*\n";
                $message .= "Sisa Hutang: *Rp " . number_format(abs((float) $transaction->saldo_sesudah), 0, ',', '.') . "*\n";
                $message .= "\nTerima kasih, pembayaran hutang telah kami terima.";
                break;

            case 'penarikan_saldo':
                $message .= "💸 *INFO PENARIKAN SALDO*\n";
                $message .= "Jumlah Tarik: *Rp {$amount}*\n";
                $message .= "Sisa Saldo: *Rp " . number_format((float) $transaction->saldo_sesudah, 0, ',', '.') . "*\n";
                break;

            default:
                return null;
        }

        return $message;
    }
}
