package com.ekantin.nativeapp.util

import android.content.Context
import android.content.Intent
import android.net.Uri
import androidx.core.content.FileProvider
import com.ekantin.nativeapp.data.local.SantriEntity
import com.ekantin.nativeapp.data.local.TransactionWithDetails
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import org.json.JSONObject
import java.io.File
import java.io.OutputStreamWriter
import java.net.HttpURLConnection
import java.net.URL
import java.net.URLEncoder
import java.text.NumberFormat
import java.time.LocalDate
import java.time.LocalDateTime
import java.time.YearMonth
import java.time.format.DateTimeFormatter
import java.util.Locale

object Formatters {
    private val indonesiaLocale = Locale("id", "ID")
    private val currencyFormat = NumberFormat.getCurrencyInstance(indonesiaLocale).apply {
        maximumFractionDigits = 0
    }
    private val dbDateTimeFormatter = DateTimeFormatter.ofPattern("yyyy-MM-dd HH:mm:ss")
    private val displayDateTimeFormatter = DateTimeFormatter.ofPattern("dd MMM yyyy, HH:mm", indonesiaLocale)
    private val displayDateFormatter = DateTimeFormatter.ofPattern("dd MMM yyyy", indonesiaLocale)
    private val displayMonthFormatter = DateTimeFormatter.ofPattern("MMMM yyyy", indonesiaLocale)

    fun rupiah(amount: Double): String {
        return currencyFormat.format(amount).replace("Rp", "Rp ").replace("  ", " ")
    }

    fun rupiahPlain(amount: Double): String {
        val nf = NumberFormat.getNumberInstance(indonesiaLocale).apply {
            maximumFractionDigits = 0
        }
        return "Rp ${nf.format(amount)}"
    }

    fun nowDbTimestamp(): String = LocalDateTime.now().format(dbDateTimeFormatter)

    fun todayDbPrefix(): String = LocalDate.now().format(DateTimeFormatter.ofPattern("yyyy-MM-dd"))

    fun currentMonthPrefix(): String = YearMonth.now().format(DateTimeFormatter.ofPattern("yyyy-MM"))

    fun shiftDatePrefix(datePrefix: String, deltaDays: Long): String {
        return try {
            LocalDate.parse(datePrefix).plusDays(deltaDays).format(DateTimeFormatter.ofPattern("yyyy-MM-dd"))
        } catch (_: Exception) {
            todayDbPrefix()
        }
    }

    fun shiftMonthPrefix(monthPrefix: String, deltaMonths: Long): String {
        return try {
            YearMonth.parse(monthPrefix).plusMonths(deltaMonths).format(DateTimeFormatter.ofPattern("yyyy-MM"))
        } catch (_: Exception) {
            currentMonthPrefix()
        }
    }

    fun formatPeriodLabel(prefix: String, isMonthly: Boolean): String {
        return try {
            if (isMonthly) {
                YearMonth.parse(prefix).format(displayMonthFormatter)
            } else {
                LocalDate.parse(prefix).format(displayDateFormatter)
            }
        } catch (_: Exception) {
            prefix
        }
    }

    fun formatDateTime(raw: String?): String {
        if (raw.isNullOrBlank()) return "-"
        return try {
            val dt = LocalDateTime.parse(raw.take(19), dbDateTimeFormatter)
            dt.format(displayDateTimeFormatter)
        } catch (_: Exception) {
            raw
        }
    }

    fun formatDateOnly(raw: String?): String {
        if (raw.isNullOrBlank()) return "-"
        return try {
            val dt = LocalDateTime.parse(raw.take(19), dbDateTimeFormatter)
            dt.format(displayDateFormatter)
        } catch (_: Exception) {
            raw.take(10)
        }
    }

    fun transactionTypeLabel(type: String): String = when (type) {
        "pembelian_cash" -> "Belanja Cash"
        "pembelian_deposit" -> "Belanja Deposit"
        "pembelian_hutang" -> "Belanja Hutang"
        "deposit_masuk" -> "Setor Saldo"
        "pembayaran_hutang" -> "Bayar Hutang"
        "penarikan_saldo" -> "Tarik Saldo"
        else -> type.replace("_", " ").replaceFirstChar { it.uppercase() }
    }

    fun statusHutangLabel(status: String): String = when (status) {
        "diizinkan" -> "Diizinkan"
        "belum_diizinkan" -> "Belum Diizinkan"
        "diblokir" -> "Diblokir"
        else -> status
    }

    fun formatPhoneForWhatsApp(rawPhone: String): String {
        val digits = rawPhone.filter { it.isDigit() }
        return when {
            digits.startsWith("0") -> "62" + digits.drop(1)
            digits.startsWith("62") -> digits
            digits.isNotEmpty() -> "62$digits"
            else -> ""
        }
    }

    fun buildReceiptText(
        trx: TransactionWithDetails,
        pesantrenName: String,
        footerText: String
    ): String {
        val sb = StringBuilder()
        sb.appendLine("*STRUK TRANSAKSI - $pesantrenName*")
        sb.appendLine("--------------------------------")
        sb.appendLine("Kode     : ${trx.transaction.transactionCode}")
        sb.appendLine("Tanggal  : ${formatDateTime(trx.transaction.transactionDate)}")
        sb.appendLine("Santri   : ${trx.santri?.nama ?: "-"} (${trx.santri?.nomorInduk ?: "-"})")
        sb.appendLine("Kasir    : ${trx.kasir?.name ?: "-"}")
        sb.appendLine("Jenis    : ${transactionTypeLabel(trx.transaction.transactionType)}")
        sb.appendLine("--------------------------------")
        if (trx.details.isNotEmpty()) {
            trx.details.forEach { d ->
                sb.appendLine("${d.namaProduk} (${d.quantity}x ${rupiahPlain(d.harga)}) = ${rupiahPlain(d.subtotal)}")
            }
            sb.appendLine("--------------------------------")
        }
        sb.appendLine("*Total   : ${rupiahPlain(trx.transaction.totalAmount)}*")
        sb.appendLine("Saldo Sebelum : ${rupiahPlain(trx.transaction.saldoSebelum)}")
        sb.appendLine("Saldo Sesudah : ${rupiahPlain(trx.transaction.saldoSesudah)}")
        if (!trx.transaction.keterangan.isNullOrBlank()) {
            sb.appendLine("Catatan  : ${trx.transaction.keterangan}")
        }
        if (footerText.isNotBlank()) {
            sb.appendLine()
            sb.appendLine(footerText)
        }
        return sb.toString().trim()
    }

    fun buildDebtWhatsAppMessage(santri: SantriEntity, pesantrenName: String, footerText: String?): String {
        val hutang = rupiahPlain(santri.currentDebt)
        val sb = StringBuilder()
        sb.appendLine("*PEMBERITAHUAN TANGGUNGAN KOPERASI - $pesantrenName*")
        sb.appendLine("--------------------------------")
        sb.appendLine("Nama : *${santri.nama}*")
        sb.appendLine("ID   : ${santri.nomorInduk} (${santri.kelasKamar})")
        sb.appendLine("--------------------------------")
        sb.appendLine()
        sb.appendLine("Assalamu'alaikum Wr. Wb.")
        sb.appendLine("Menginfokan bahwa saat ini Ananda *${santri.nama}* memiliki saldo minus (hutang) sebesar:")
        sb.appendLine("*$hutang*")
        sb.appendLine()
        sb.appendLine("Mohon kepada Bapak/Ibu wali santri untuk segera melakukan pelunasan tanggungan yang ada. Terima kasih.")
        if (!footerText.isNullOrBlank()) {
            sb.appendLine()
            sb.appendLine(footerText)
        }
        return sb.toString().trim()
    }

    fun openWhatsAppIntent(context: Context, phone: String, message: String): Boolean {
        val waPhone = formatPhoneForWhatsApp(phone)
        if (waPhone.isBlank()) return false
        return try {
            val encoded = URLEncoder.encode(message, "UTF-8")
            val uri = Uri.parse("https://wa.me/$waPhone?text=$encoded")
            val intent = Intent(Intent.ACTION_VIEW, uri).apply {
                addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
            }
            context.startActivity(intent)
            true
        } catch (_: Exception) {
            false
        }
    }

    fun shareTextIntent(context: Context, text: String, title: String = "Bagikan Struk"): Boolean {
        return try {
            val intent = Intent(Intent.ACTION_SEND).apply {
                type = "text/plain"
                putExtra(Intent.EXTRA_TEXT, text)
            }
            val chooser = Intent.createChooser(intent, title).apply {
                addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
            }
            context.startActivity(chooser)
            true
        } catch (_: Exception) {
            false
        }
    }

    fun shareFileIntent(context: Context, file: File, title: String = "Bagikan Backup SQL"): Boolean {
        return try {
            val uri = FileProvider.getUriForFile(context, "${context.packageName}.fileprovider", file)
            val intent = Intent(Intent.ACTION_SEND).apply {
                type = "application/sql"
                putExtra(Intent.EXTRA_STREAM, uri)
                addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)
            }
            val chooser = Intent.createChooser(intent, title).apply {
                addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
            }
            context.startActivity(chooser)
            true
        } catch (_: Exception) {
            false
        }
    }

    suspend fun sendViaFonnte(
        token: String,
        phone: String,
        message: String
    ): Result<String> = withContext(Dispatchers.IO) {
        try {
            val url = URL("https://api.fonnte.com/send")
            val conn = (url.openConnection() as HttpURLConnection).apply {
                requestMethod = "POST"
                connectTimeout = 15000
                readTimeout = 15000
                doOutput = true
                setRequestProperty("Authorization", token)
                setRequestProperty("Content-Type", "application/json")
            }
            val payload = JSONObject().apply {
                put("target", phone)
                put("message", message)
                put("countryCode", "62")
            }
            OutputStreamWriter(conn.outputStream, Charsets.UTF_8).use {
                it.write(payload.toString())
            }
            val code = conn.responseCode
            val body = (if (code in 200..299) conn.inputStream else conn.errorStream)
                ?.bufferedReader()?.readText().orEmpty()
            if (code in 200..299) {
                Result.success("Notifikasi WhatsApp berhasil dikirim via Fonnte")
            } else {
                Result.failure(Exception("Gagal Fonnte ($code): $body"))
            }
        } catch (e: Exception) {
            Result.failure(e)
        }
    }
}
