package com.ekantin.nativeapp.data.local

import androidx.room.Dao
import androidx.room.Insert
import androidx.room.OnConflictStrategy
import androidx.room.Query
import androidx.room.Transaction
import androidx.room.Update
import kotlinx.coroutines.flow.Flow

@Dao
interface UserDao {
    @Query("SELECT * FROM users ORDER BY id ASC")
    fun observeAll(): Flow<List<UserEntity>>

    @Query("SELECT * FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1")
    suspend fun findByEmail(email: String): UserEntity?

    @Query("SELECT * FROM users WHERE id = :id LIMIT 1")
    suspend fun findById(id: Long): UserEntity?

    @Query("SELECT COUNT(*) FROM users")
    suspend fun count(): Int

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun insert(user: UserEntity): Long

    @Update
    suspend fun update(user: UserEntity)
}

@Dao
interface SettingDao {
    @Query("SELECT * FROM settings ORDER BY id ASC")
    fun observeAll(): Flow<List<SettingEntity>>

    @Query("SELECT * FROM settings ORDER BY id ASC")
    suspend fun getAllSnapshot(): List<SettingEntity>

    @Query("SELECT * FROM settings WHERE `key` = :key LIMIT 1")
    suspend fun findByKey(key: String): SettingEntity?

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun upsert(setting: SettingEntity): Long

    @Query("UPDATE settings SET value = :value, updated_at = :updatedAt WHERE `key` = :key")
    suspend fun updateByKey(key: String, value: String?, updatedAt: String): Int
}

@Dao
interface SantriDao {
    @Query("SELECT * FROM santri WHERE deleted_at IS NULL ORDER BY nama ASC")
    fun observeAllActiveList(): Flow<List<SantriEntity>>

    @Query("SELECT * FROM santri WHERE deleted_at IS NULL ORDER BY id ASC")
    suspend fun getAllActiveSnapshot(): List<SantriEntity>

    @Query("SELECT * FROM santri WHERE id = :id LIMIT 1")
    suspend fun findById(id: Long): SantriEntity?

    @Query("SELECT * FROM santri WHERE id = :id LIMIT 1")
    fun observeById(id: Long): Flow<SantriEntity?>

    @Query("SELECT * FROM santri WHERE nomor_induk = :nomorInduk AND deleted_at IS NULL LIMIT 1")
    suspend fun findByNomorInduk(nomorInduk: String): SantriEntity?

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun insert(santri: SantriEntity): Long

    @Update
    suspend fun update(santri: SantriEntity)

    @Query("UPDATE santri SET deleted_at = :deletedAt, is_active = 0, updated_at = :deletedAt WHERE id = :id")
    suspend fun softDelete(id: Long, deletedAt: String)
}

@Dao
interface ProductDao {
    @Query("SELECT * FROM products ORDER BY nama_produk ASC")
    fun observeAll(): Flow<List<ProductEntity>>

    @Query("SELECT * FROM products ORDER BY id ASC")
    suspend fun getAllSnapshot(): List<ProductEntity>

    @Query("SELECT * FROM products WHERE is_active = 1 ORDER BY nama_produk ASC")
    fun observeActive(): Flow<List<ProductEntity>>

    @Query("SELECT * FROM products WHERE id = :id LIMIT 1")
    suspend fun findById(id: Long): ProductEntity?

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun insert(product: ProductEntity): Long

    @Update
    suspend fun update(product: ProductEntity)

    @Query("DELETE FROM products WHERE id = :id")
    suspend fun deleteById(id: Long)
}

@Dao
interface TransactionDao {
    @Transaction
    @Query("SELECT * FROM transactions ORDER BY transaction_date DESC, id DESC LIMIT :limit")
    fun observeRecentWithDetails(limit: Int = 200): Flow<List<TransactionWithDetails>>

    @Transaction
    @Query("SELECT * FROM transactions ORDER BY transaction_date DESC, id DESC LIMIT :limit")
    suspend fun getRecentWithDetailsSnapshot(limit: Int = 50): List<TransactionWithDetails>

    @Query("SELECT * FROM transactions WHERE transaction_code = :code LIMIT 1")
    suspend fun findByTransactionCode(code: String): TransactionEntity?

    @Transaction
    @Query("SELECT * FROM transactions WHERE transaction_date LIKE :datePrefix || '%' ORDER BY transaction_date DESC, id DESC")
    fun observeByDatePrefixWithDetails(datePrefix: String): Flow<List<TransactionWithDetails>>

    @Transaction
    @Query("SELECT * FROM transactions WHERE santri_id = :santriId ORDER BY transaction_date DESC, id DESC")
    fun observeBySantriWithDetails(santriId: Long): Flow<List<TransactionWithDetails>>

    @Transaction
    @Query("SELECT * FROM transactions WHERE id = :id LIMIT 1")
    suspend fun findWithDetailsById(id: Long): TransactionWithDetails?

    @Query("SELECT * FROM transactions WHERE santri_id = :santriId ORDER BY transaction_date ASC, id ASC")
    suspend fun getChronologicalBySantri(santriId: Long): List<TransactionEntity>

    @Query("UPDATE transactions SET saldo_sebelum = :saldoSebelum, saldo_sesudah = :saldoSesudah WHERE id = :id")
    suspend fun updateSaldoSnapshot(id: Long, saldoSebelum: Double, saldoSesudah: Double)

    @Query(
        """
        SELECT
            COALESCE(SUM(CASE WHEN transaction_type = 'pembelian_cash' THEN total_amount ELSE 0 END), 0.0) AS cashSales,
            COALESCE(SUM(CASE WHEN transaction_type = 'pembelian_deposit' THEN total_amount ELSE 0 END), 0.0) AS depositSales,
            COALESCE(SUM(CASE WHEN transaction_type = 'pembelian_hutang' THEN total_amount ELSE 0 END), 0.0) AS debtSales,
            COALESCE(SUM(CASE WHEN transaction_type = 'deposit_masuk' THEN total_amount ELSE 0 END), 0.0) AS depositIn,
            COALESCE(SUM(CASE WHEN transaction_type = 'pembayaran_hutang' THEN total_amount ELSE 0 END), 0.0) AS debtPaid,
            COALESCE(SUM(CASE WHEN transaction_type = 'penarikan_saldo' THEN total_amount ELSE 0 END), 0.0) AS withdrawal,
            COUNT(*) AS trxCount
        FROM transactions
        WHERE transaction_date LIKE :datePrefix || '%'
        """
    )
    fun observeAggregateByDatePrefix(datePrefix: String): Flow<PeriodSalesAggregate>

    @Query(
        """
        SELECT COALESCE(SUM(total_amount), 0.0)
        FROM transactions
        WHERE transaction_type IN ('pembelian_cash', 'pembelian_deposit', 'pembelian_hutang')
          AND transaction_date LIKE :datePrefix || '%'
        """
    )
    fun observeSalesTotalByDatePrefix(datePrefix: String): Flow<Double>

    @Query("SELECT MAX(transaction_date) FROM transactions")
    fun observeLatestTransactionDate(): Flow<String?>

    @Query(
        """
        SELECT td.nama_produk AS namaProduk,
               SUM(td.quantity) AS totalQty,
               SUM(td.subtotal) AS totalSales
        FROM transaction_details td
        INNER JOIN transactions t ON td.transaction_id = t.id
        WHERE t.transaction_type IN ('pembelian_cash', 'pembelian_deposit', 'pembelian_hutang')
          AND (:datePrefix IS NULL OR t.transaction_date LIKE :datePrefix || '%')
        GROUP BY td.nama_produk
        ORDER BY totalQty DESC
        LIMIT :limit
        """
    )
    fun observeTopProducts(datePrefix: String? = null, limit: Int = 10): Flow<List<TopProductStat>>

    @Query("SELECT COUNT(*) FROM transactions")
    fun observeTotalCount(): Flow<Int>

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun insertTransaction(transaction: TransactionEntity): Long

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun insertDetails(details: List<TransactionDetailEntity>)

    @Query("DELETE FROM transaction_details WHERE transaction_id = :transactionId")
    suspend fun deleteDetailsByTransactionId(transactionId: Long)

    @Query("DELETE FROM transactions WHERE id = :transactionId")
    suspend fun deleteTransactionById(transactionId: Long)
}

@Dao
interface ApprovalHistoryDao {
    @Query("SELECT * FROM santri_approval_history WHERE santri_id = :santriId ORDER BY created_at DESC, id DESC")
    fun observeBySantri(santriId: Long): Flow<List<SantriApprovalHistoryEntity>>

    @Query("SELECT * FROM santri_approval_history ORDER BY created_at DESC, id DESC LIMIT 100")
    fun observeRecent(): Flow<List<SantriApprovalHistoryEntity>>

    @Query("SELECT COUNT(*) FROM santri_approval_history WHERE santri_id = :santriId AND created_at = :createdAt")
    suspend fun countBySantriAndCreatedAt(santriId: Long, createdAt: String): Int

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun insert(history: SantriApprovalHistoryEntity): Long
}
