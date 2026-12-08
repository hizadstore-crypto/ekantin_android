package com.ekantin.nativeapp.data.repository

import android.content.Context
import androidx.room.withTransaction
import at.favre.lib.crypto.bcrypt.BCrypt
import com.ekantin.nativeapp.data.local.*
import com.ekantin.nativeapp.util.Formatters
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.withContext
import java.io.File
import kotlin.math.abs

data class CartItem(
    val product: ProductEntity? = null,
    val namaProduk: String,
    val harga: Double,
    val quantity: Int
) {
    val subtotal: Double get() = harga * quantity
    val isManual: Boolean get() = product == null
}

class EKantinRepository(
    private val context: Context,
    private val db: EKantinDatabase
) {
    private val userDao = db.userDao()
    private val settingDao = db.settingDao()
    private val santriDao = db.santriDao()
    private val productDao = db.productDao()
    private val transactionDao = db.transactionDao()
    private val approvalHistoryDao = db.approvalHistoryDao()

    fun observeUsers(): Flow<List<UserEntity>> = userDao.observeAll()
    fun observeSettings(): Flow<List<SettingEntity>> = settingDao.observeAll()
    fun observeSantriList(): Flow<List<SantriEntity>> = santriDao.observeAllActiveList()
    fun observeSantri(id: Long): Flow<SantriEntity?> = santriDao.observeById(id)
    fun observeProducts(): Flow<List<ProductEntity>> = productDao.observeAll()
    fun observeActiveProducts(): Flow<List<ProductEntity>> = productDao.observeActive()
    fun observeRecentTransactions(limit: Int = 250): Flow<List<TransactionWithDetails>> =
        transactionDao.observeRecentWithDetails(limit)
    fun observeAllTransactions(): Flow<List<TransactionWithDetails>> =
        transactionDao.observeAllWithDetails()
    fun observeSantriTransactions(santriId: Long): Flow<List<TransactionWithDetails>> =
        transactionDao.observeBySantriWithDetails(santriId)
    fun observeTopProducts(datePrefix: String? = null, limit: Int = 10): Flow<List<TopProductStat>> =
        transactionDao.observeTopProducts(datePrefix, limit)
    fun observeTotalTransactionCount(): Flow<Int> = transactionDao.observeTotalCount()
    fun observeApprovalHistory(santriId: Long): Flow<List<SantriApprovalHistoryEntity>> =
        approvalHistoryDao.observeBySantri(santriId)

    suspend fun authenticate(email: String, rawPassword: String): Result<UserEntity> =
        withContext(Dispatchers.IO) {
            val user = userDao.findByEmail(email.trim())
                ?: return@withContext Result.failure(Exception("Email tidak ditemukan"))

            val verified = try {
                if (user.password.startsWith("\$2")) {
                    // Support Laravel $2y$ and $2a$ bcrypt hashes
                    BCrypt.verifyer().verify(rawPassword.toCharArray(), user.password).verified
                } else {
                    user.password == rawPassword
                }
            } catch (_: Exception) {
                false
            }

            if (!verified) {
                return@withContext Result.failure(Exception("Password salah"))
            }
            Result.success(user)
        }

    suspend fun createUser(name: String, email: String, password: String, role: String): Result<UserEntity> =
        withContext(Dispatchers.IO) {
            try {
                if (userDao.findByEmail(email.trim()) != null) {
                    return@withContext Result.failure(Exception("Email sudah terdaftar"))
                }
                val hash = BCrypt.with(BCrypt.Version.VERSION_2Y).hashToString(10, password.toCharArray())
                val now = Formatters.nowDbTimestamp()
                val entity = UserEntity(
                    name = name.trim(),
                    email = email.trim(),
                    password = hash,
                    role = role,
                    createdAt = now,
                    updatedAt = now
                )
                val id = userDao.insert(entity)
                Result.success(entity.copy(id = id))
            } catch (e: Exception) {
                Result.failure(e)
            }
        }

    suspend fun updateUserPassword(user: UserEntity, newPassword: String): Result<Unit> =
        withContext(Dispatchers.IO) {
            try {
                val hash = BCrypt.with(BCrypt.Version.VERSION_2Y).hashToString(10, newPassword.toCharArray())
                userDao.update(user.copy(password = hash, updatedAt = Formatters.nowDbTimestamp()))
                Result.success(Unit)
            } catch (e: Exception) {
                Result.failure(e)
            }
        }

    private fun generateTransactionCode(): String {
        val datePart = Formatters.todayDbPrefix().replace("-", "")
        val chars = "ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789"
        val randomPart = (1..6).map { chars.random() }.joinToString("")
        return "TRX-$datePart-$randomPart"
    }

    suspend fun processPurchase(
        santriId: Long,
        items: List<CartItem>,
        paymentMethod: String,
        kasirId: Long,
        keterangan: String? = null
    ): Result<TransactionWithDetails> = withContext(Dispatchers.IO) {
        try {
            if (items.isEmpty()) {
                return@withContext Result.failure(Exception("Keranjang belanja masih kosong"))
            }
            val createdId = db.withTransaction {
                val santri = santriDao.findById(santriId)
                    ?: throw Exception("Data santri tidak ditemukan")
                if (!santri.isActive) {
                    throw Exception("Santri tidak aktif")
                }

                var totalAmount = 0.0
                for (item in items) {
                    if (item.quantity <= 0) throw Exception("Jumlah item harus > 0")
                    if (item.product != null) {
                        val freshProduct = productDao.findById(item.product.id)
                            ?: throw Exception("Produk ${item.namaProduk} tidak ditemukan")
                        if (!freshProduct.isActive) {
                            throw Exception("Produk ${freshProduct.namaProduk} tidak aktif")
                        }
                    }
                    totalAmount += item.subtotal
                }

                when (paymentMethod) {
                    "deposit" -> {
                        if (santri.saldo < totalAmount) {
                            throw Exception(
                                "Saldo tidak mencukupi. Saldo: ${Formatters.rupiahPlain(santri.saldo)}, " +
                                    "Total: ${Formatters.rupiahPlain(totalAmount)}"
                            )
                        }
                    }
                    "hutang" -> {
                        if (santri.statusHutang != "diizinkan") {
                            throw Exception("Santri belum diizinkan berhutang (Status: ${Formatters.statusHutangLabel(santri.statusHutang)})")
                        }
                        val hutangSekarang = if (santri.saldo < 0) abs(santri.saldo) else 0.0
                        val totalHutangBaru = hutangSekarang + totalAmount
                        if (totalHutangBaru > santri.batasHutang) {
                            throw Exception(
                                "Melebihi batas hutang (${Formatters.rupiahPlain(santri.batasHutang)}). " +
                                    "Total setelah belanja: ${Formatters.rupiahPlain(totalHutangBaru)}"
                            )
                        }
                    }
                    "cash" -> Unit
                    else -> throw Exception("Metode pembayaran tidak valid")
                }

                val transactionType = when (paymentMethod) {
                    "cash" -> "pembelian_cash"
                    "deposit" -> "pembelian_deposit"
                    "hutang" -> "pembelian_hutang"
                    else -> throw Exception("Metode pembayaran tidak valid")
                }

                val now = Formatters.nowDbTimestamp()
                val saldoSebelum = santri.saldo
                val saldoSesudah = if (paymentMethod == "cash") saldoSebelum else saldoSebelum - totalAmount

                if (paymentMethod != "cash") {
                    santriDao.update(santri.copy(saldo = saldoSesudah, updatedAt = now))
                }

                val trxId = transactionDao.insertTransaction(
                    TransactionEntity(
                        transactionCode = generateTransactionCode(),
                        santriId = santri.id,
                        kasirId = kasirId,
                        transactionType = transactionType,
                        totalAmount = totalAmount,
                        paymentMethod = paymentMethod,
                        saldoSebelum = saldoSebelum,
                        saldoSesudah = saldoSesudah,
                        keterangan = keterangan?.takeIf { it.isNotBlank() },
                        transactionDate = now,
                        createdAt = now,
                        updatedAt = now
                    )
                )

                val detailEntities = items.map { item ->
                    if (item.product != null) {
                        val freshProduct = productDao.findById(item.product.id)
                        if (freshProduct != null && freshProduct.stok > 0) {
                            val newStock = (freshProduct.stok - item.quantity).coerceAtLeast(0)
                            productDao.update(freshProduct.copy(stok = newStock, updatedAt = now))
                        }
                    }
                    TransactionDetailEntity(
                        transactionId = trxId,
                        productId = item.product?.id,
                        namaProduk = item.namaProduk,
                        harga = item.harga,
                        quantity = item.quantity,
                        subtotal = item.subtotal,
                        createdAt = now,
                        updatedAt = now
                    )
                }
                transactionDao.insertDetails(detailEntities)
                trxId
            }

            val fullTrx = transactionDao.findWithDetailsById(createdId)
                ?: return@withContext Result.failure(Exception("Transaksi tersimpan namun gagal dimuat"))
            Result.success(fullTrx)
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun processDeposit(
        santriId: Long,
        amount: Double,
        kasirId: Long,
        keterangan: String?
    ): Result<TransactionWithDetails> = withContext(Dispatchers.IO) {
        try {
            if (amount <= 0) return@withContext Result.failure(Exception("Jumlah deposit harus lebih dari 0"))
            val trxId = db.withTransaction {
                val santri = santriDao.findById(santriId) ?: throw Exception("Santri tidak ditemukan")
                val now = Formatters.nowDbTimestamp()
                val saldoSebelum = santri.saldo
                val saldoSesudah = saldoSebelum + amount
                santriDao.update(santri.copy(saldo = saldoSesudah, updatedAt = now))
                transactionDao.insertTransaction(
                    TransactionEntity(
                        transactionCode = generateTransactionCode(),
                        santriId = santri.id,
                        kasirId = kasirId,
                        transactionType = "deposit_masuk",
                        totalAmount = amount,
                        paymentMethod = "cash",
                        saldoSebelum = saldoSebelum,
                        saldoSesudah = saldoSesudah,
                        keterangan = keterangan?.takeIf { it.isNotBlank() } ?: "Setor saldo santri",
                        transactionDate = now,
                        createdAt = now,
                        updatedAt = now
                    )
                )
            }
            Result.success(transactionDao.findWithDetailsById(trxId)!!)
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun processDebtPayment(
        santriId: Long,
        amount: Double,
        kasirId: Long,
        keterangan: String?
    ): Result<TransactionWithDetails> = withContext(Dispatchers.IO) {
        try {
            if (amount <= 0) return@withContext Result.failure(Exception("Jumlah pembayaran harus lebih dari 0"))
            val trxId = db.withTransaction {
                val santri = santriDao.findById(santriId) ?: throw Exception("Santri tidak ditemukan")
                if (santri.saldo >= 0) throw Exception("Santri tidak memiliki hutang")
                val now = Formatters.nowDbTimestamp()
                val saldoSebelum = santri.saldo
                val saldoSesudah = saldoSebelum + amount
                santriDao.update(santri.copy(saldo = saldoSesudah, updatedAt = now))
                transactionDao.insertTransaction(
                    TransactionEntity(
                        transactionCode = generateTransactionCode(),
                        santriId = santri.id,
                        kasirId = kasirId,
                        transactionType = "pembayaran_hutang",
                        totalAmount = amount,
                        paymentMethod = "cash",
                        saldoSebelum = saldoSebelum,
                        saldoSesudah = saldoSesudah,
                        keterangan = keterangan?.takeIf { it.isNotBlank() } ?: "Pembayaran hutang santri",
                        transactionDate = now,
                        createdAt = now,
                        updatedAt = now
                    )
                )
            }
            Result.success(transactionDao.findWithDetailsById(trxId)!!)
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun processWithdrawal(
        santriId: Long,
        amount: Double,
        kasirId: Long,
        keterangan: String?
    ): Result<TransactionWithDetails> = withContext(Dispatchers.IO) {
        try {
            if (amount <= 0) return@withContext Result.failure(Exception("Jumlah penarikan harus lebih dari 0"))
            val trxId = db.withTransaction {
                val santri = santriDao.findById(santriId) ?: throw Exception("Santri tidak ditemukan")
                if (santri.saldo < amount) {
                    throw Exception("Saldo tidak mencukupi. Saldo: ${Formatters.rupiahPlain(santri.saldo)}")
                }
                val now = Formatters.nowDbTimestamp()
                val saldoSebelum = santri.saldo
                val saldoSesudah = saldoSebelum - amount
                santriDao.update(santri.copy(saldo = saldoSesudah, updatedAt = now))
                transactionDao.insertTransaction(
                    TransactionEntity(
                        transactionCode = generateTransactionCode(),
                        santriId = santri.id,
                        kasirId = kasirId,
                        transactionType = "penarikan_saldo",
                        totalAmount = amount,
                        paymentMethod = "cash",
                        saldoSebelum = saldoSebelum,
                        saldoSesudah = saldoSesudah,
                        keterangan = keterangan?.takeIf { it.isNotBlank() } ?: "Penarikan saldo santri",
                        transactionDate = now,
                        createdAt = now,
                        updatedAt = now
                    )
                )
            }
            Result.success(transactionDao.findWithDetailsById(trxId)!!)
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun saveSantri(santri: SantriEntity): Result<Unit> = withContext(Dispatchers.IO) {
        try {
            val now = Formatters.nowDbTimestamp()
            if (santri.id == 0L) {
                if (santriDao.findByNomorInduk(santri.nomorInduk.trim()) != null) {
                    return@withContext Result.failure(Exception("Nomor Induk ${santri.nomorInduk} sudah terdaftar"))
                }
                santriDao.insert(santri.copy(createdAt = now, updatedAt = now))
            } else {
                santriDao.update(santri.copy(updatedAt = now))
            }
            Result.success(Unit)
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun approveSantriDebt(
        santriId: Long,
        batasHutang: Double,
        approverId: Long,
        keterangan: String?
    ): Result<Unit> = withContext(Dispatchers.IO) {
        try {
            db.withTransaction {
                val santri = santriDao.findById(santriId) ?: throw Exception("Santri tidak ditemukan")
                val now = Formatters.nowDbTimestamp()
                val statusBefore = santri.statusHutang
                val limitBefore = santri.batasHutang
                santriDao.update(
                    santri.copy(
                        statusHutang = "diizinkan",
                        batasHutang = batasHutang,
                        approvedBy = approverId,
                        approvedAt = now,
                        updatedAt = now
                    )
                )
                approvalHistoryDao.insert(
                    SantriApprovalHistoryEntity(
                        santriId = santri.id,
                        actionType = if (statusBefore == "diizinkan") "limit_changed" else "approved",
                        statusBefore = statusBefore,
                        statusAfter = "diizinkan",
                        batasHutangBefore = limitBefore,
                        batasHutangAfter = batasHutang,
                        approvedBy = approverId,
                        keterangan = keterangan?.takeIf { it.isNotBlank() } ?: "Disetujui untuk berhutang",
                        createdAt = now,
                        updatedAt = now
                    )
                )
            }
            Result.success(Unit)
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun blockSantriDebt(
        santriId: Long,
        approverId: Long,
        keterangan: String
    ): Result<Unit> = withContext(Dispatchers.IO) {
        try {
            db.withTransaction {
                val santri = santriDao.findById(santriId) ?: throw Exception("Santri tidak ditemukan")
                val now = Formatters.nowDbTimestamp()
                val statusBefore = santri.statusHutang
                santriDao.update(
                    santri.copy(
                        statusHutang = "diblokir",
                        approvedBy = approverId,
                        approvedAt = now,
                        updatedAt = now
                    )
                )
                approvalHistoryDao.insert(
                    SantriApprovalHistoryEntity(
                        santriId = santri.id,
                        actionType = "blocked",
                        statusBefore = statusBefore,
                        statusAfter = "diblokir",
                        batasHutangBefore = santri.batasHutang,
                        batasHutangAfter = santri.batasHutang,
                        approvedBy = approverId,
                        keterangan = keterangan.ifBlank { "Diblokir dari berhutang" },
                        createdAt = now,
                        updatedAt = now
                    )
                )
            }
            Result.success(Unit)
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun saveProduct(product: ProductEntity): Result<Unit> = withContext(Dispatchers.IO) {
        try {
            val now = Formatters.nowDbTimestamp()
            if (product.id == 0L) {
                productDao.insert(product.copy(createdAt = now, updatedAt = now))
            } else {
                productDao.update(product.copy(updatedAt = now))
            }
            Result.success(Unit)
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun adjustProductStock(product: ProductEntity, delta: Int): Result<Unit> =
        withContext(Dispatchers.IO) {
            try {
                val newStock = (product.stok + delta).coerceAtLeast(0)
                productDao.update(product.copy(stok = newStock, updatedAt = Formatters.nowDbTimestamp()))
                Result.success(Unit)
            } catch (e: Exception) {
                Result.failure(e)
            }
        }

    suspend fun updateSetting(key: String, value: String?): Result<Unit> =
        withContext(Dispatchers.IO) {
            try {
                val now = Formatters.nowDbTimestamp()
                val updated = settingDao.updateByKey(key, value, now)
                if (updated == 0) {
                    settingDao.upsert(SettingEntity(key = key, value = value, createdAt = now, updatedAt = now))
                }
                Result.success(Unit)
            } catch (e: Exception) {
                Result.failure(e)
            }
        }

    suspend fun reimportSeedBackup(): Result<Unit> = withContext(Dispatchers.IO) {
        try {
            val writableDb = db.openHelper.writableDatabase
            writableDb.beginTransaction()
            try {
                writableDb.execSQL("DELETE FROM transaction_details")
                writableDb.execSQL("DELETE FROM transactions")
                writableDb.execSQL("DELETE FROM santri_approval_history")
                writableDb.execSQL("DELETE FROM products")
                writableDb.execSQL("DELETE FROM santri")
                writableDb.execSQL("DELETE FROM settings")
                writableDb.execSQL("DELETE FROM users")
                writableDb.setTransactionSuccessful()
            } finally {
                writableDb.endTransaction()
            }
            EKantinDatabase.seedDatabaseFromAsset(context.applicationContext, writableDb)
            Result.success(Unit)
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun exportSqlBackupFile(): Result<File> = withContext(Dispatchers.IO) {
        try {
            val backupDir = File(context.getExternalFilesDir(null) ?: context.filesDir, "backups")
            if (!backupDir.exists()) backupDir.mkdirs()
            val timestamp = Formatters.todayDbPrefix().replace("-", "")
            val outFile = File(backupDir, "ekantin_backup_$timestamp.sql")
            val readableDb = db.openHelper.readableDatabase

            val sb = StringBuilder()
            sb.appendLine("-- e-Kantin Pesantren Native SQL Backup")
            sb.appendLine("-- Exported at: ${Formatters.nowDbTimestamp()}")
            sb.appendLine()

            val tables = listOf(
                "users", "settings", "santri", "products",
                "transactions", "transaction_details", "santri_approval_history"
            )
            for (table in tables) {
                val cursor = readableDb.query("SELECT * FROM $table")
                cursor.use { c ->
                    val colCount = c.columnCount
                    val colNames = (0 until colCount).joinToString(", ") { c.getColumnName(it) }
                    while (c.moveToNext()) {
                        val vals = (0 until colCount).joinToString(", ") { idx ->
                            if (c.isNull(idx)) "NULL"
                            else when (c.getType(idx)) {
                                android.database.Cursor.FIELD_TYPE_INTEGER -> c.getLong(idx).toString()
                                android.database.Cursor.FIELD_TYPE_FLOAT -> c.getDouble(idx).toString()
                                else -> "'" + c.getString(idx).replace("'", "''") + "'"
                            }
                        }
                        sb.appendLine("INSERT OR REPLACE INTO $table ($colNames) VALUES ($vals);")
                    }
                }
                sb.appendLine()
            }

            outFile.writeText(sb.toString(), Charsets.UTF_8)
            Result.success(outFile)
        } catch (e: Exception) {
            Result.failure(e)
        }
    }
}
