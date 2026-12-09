package com.ekantin.nativeapp.data.local

import androidx.room.ColumnInfo
import androidx.room.Embedded
import androidx.room.Entity
import androidx.room.PrimaryKey
import androidx.room.Relation

@Entity(tableName = "users")
data class UserEntity(
    @PrimaryKey(autoGenerate = true)
    val id: Long = 0L,
    val name: String,
    val email: String,
    @ColumnInfo(name = "email_verified_at")
    val emailVerifiedAt: String? = null,
    val password: String,
    val role: String = "kasir",
    @ColumnInfo(name = "remember_token")
    val rememberToken: String? = null,
    @ColumnInfo(name = "created_at")
    val createdAt: String? = null,
    @ColumnInfo(name = "updated_at")
    val updatedAt: String? = null
)

@Entity(tableName = "settings")
data class SettingEntity(
    @PrimaryKey(autoGenerate = true)
    val id: Long = 0L,
    val key: String,
    val value: String? = null,
    @ColumnInfo(name = "created_at")
    val createdAt: String? = null,
    @ColumnInfo(name = "updated_at")
    val updatedAt: String? = null
)

@Entity(tableName = "santri")
data class SantriEntity(
    @PrimaryKey(autoGenerate = true)
    val id: Long = 0L,
    @ColumnInfo(name = "nomor_induk")
    val nomorInduk: String,
    val nama: String,
    @ColumnInfo(name = "kelas_kamar")
    val kelasKamar: String,
    @ColumnInfo(name = "nama_orang_tua")
    val namaOrangTua: String,
    @ColumnInfo(name = "no_hp_orang_tua")
    val noHpOrangTua: String,
    val saldo: Double = 0.0,
    @ColumnInfo(name = "status_hutang")
    val statusHutang: String = "belum_diizinkan",
    @ColumnInfo(name = "batas_hutang")
    val batasHutang: Double = 0.0,
    @ColumnInfo(name = "is_active")
    val isActive: Boolean = true,
    @ColumnInfo(name = "approved_by")
    val approvedBy: Long? = null,
    @ColumnInfo(name = "approved_at")
    val approvedAt: String? = null,
    @ColumnInfo(name = "created_at")
    val createdAt: String? = null,
    @ColumnInfo(name = "updated_at")
    val updatedAt: String? = null,
    @ColumnInfo(name = "deleted_at")
    val deletedAt: String? = null
) {
    val isDebt: Boolean get() = saldo < 0
    val currentDebt: Double get() = if (saldo < 0) -saldo else 0.0
    val remainingDebtLimit: Double get() = (batasHutang - currentDebt).coerceAtLeast(0.0)
    val debtPercentage: Float
        get() = if (batasHutang <= 0.0) 0f else ((currentDebt / batasHutang) * 100.0).toFloat()
    val isApproachingLimit: Boolean get() = isDebt && debtPercentage >= 80f
}

@Entity(tableName = "products")
data class ProductEntity(
    @PrimaryKey(autoGenerate = true)
    val id: Long = 0L,
    @ColumnInfo(name = "kode_produk")
    val kodeProduk: String,
    @ColumnInfo(name = "nama_produk")
    val namaProduk: String,
    val harga: Double,
    val stok: Int = 0,
    val kategori: String? = null,
    @ColumnInfo(name = "is_active")
    val isActive: Boolean = true,
    @ColumnInfo(name = "created_at")
    val createdAt: String? = null,
    @ColumnInfo(name = "updated_at")
    val updatedAt: String? = null
)

@Entity(tableName = "transactions")
data class TransactionEntity(
    @PrimaryKey(autoGenerate = true)
    val id: Long = 0L,
    @ColumnInfo(name = "transaction_code")
    val transactionCode: String,
    @ColumnInfo(name = "santri_id")
    val santriId: Long,
    @ColumnInfo(name = "kasir_id")
    val kasirId: Long,
    @ColumnInfo(name = "transaction_type")
    val transactionType: String,
    @ColumnInfo(name = "total_amount")
    val totalAmount: Double,
    @ColumnInfo(name = "payment_method")
    val paymentMethod: String,
    @ColumnInfo(name = "saldo_sebelum")
    val saldoSebelum: Double,
    @ColumnInfo(name = "saldo_sesudah")
    val saldoSesudah: Double,
    val keterangan: String? = null,
    @ColumnInfo(name = "transaction_date")
    val transactionDate: String,
    @ColumnInfo(name = "created_at")
    val createdAt: String? = null,
    @ColumnInfo(name = "updated_at")
    val updatedAt: String? = null
)

@Entity(tableName = "transaction_details")
data class TransactionDetailEntity(
    @PrimaryKey(autoGenerate = true)
    val id: Long = 0L,
    @ColumnInfo(name = "transaction_id")
    val transactionId: Long,
    @ColumnInfo(name = "product_id")
    val productId: Long? = null,
    @ColumnInfo(name = "nama_produk")
    val namaProduk: String,
    val harga: Double,
    val quantity: Int,
    val subtotal: Double,
    @ColumnInfo(name = "created_at")
    val createdAt: String? = null,
    @ColumnInfo(name = "updated_at")
    val updatedAt: String? = null
)

@Entity(tableName = "santri_approval_history")
data class SantriApprovalHistoryEntity(
    @PrimaryKey(autoGenerate = true)
    val id: Long = 0L,
    @ColumnInfo(name = "santri_id")
    val santriId: Long,
    @ColumnInfo(name = "action_type")
    val actionType: String,
    @ColumnInfo(name = "status_before")
    val statusBefore: String,
    @ColumnInfo(name = "status_after")
    val statusAfter: String,
    @ColumnInfo(name = "batas_hutang_before")
    val batasHutangBefore: Double,
    @ColumnInfo(name = "batas_hutang_after")
    val batasHutangAfter: Double,
    @ColumnInfo(name = "approved_by")
    val approvedBy: Long,
    val keterangan: String? = null,
    @ColumnInfo(name = "created_at")
    val createdAt: String? = null,
    @ColumnInfo(name = "updated_at")
    val updatedAt: String? = null
)

data class TransactionWithDetails(
    @Embedded val transaction: TransactionEntity,
    @Relation(
        parentColumn = "santri_id",
        entityColumn = "id"
    )
    val santri: SantriEntity?,
    @Relation(
        parentColumn = "kasir_id",
        entityColumn = "id"
    )
    val kasir: UserEntity?,
    @Relation(
        parentColumn = "id",
        entityColumn = "transaction_id"
    )
    val details: List<TransactionDetailEntity>
)

data class TopProductStat(
    val namaProduk: String,
    val totalQty: Int,
    val totalSales: Double
)

data class PeriodSalesAggregate(
    val cashSales: Double,
    val depositSales: Double,
    val debtSales: Double,
    val depositIn: Double,
    val debtPaid: Double,
    val withdrawal: Double,
    val trxCount: Int
) {
    val salesTotal: Double get() = cashSales + depositSales + debtSales
}
