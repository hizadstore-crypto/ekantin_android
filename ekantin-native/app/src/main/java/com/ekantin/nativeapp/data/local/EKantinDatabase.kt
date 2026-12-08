package com.ekantin.nativeapp.data.local

import android.content.Context
import android.util.Log
import androidx.room.Database
import androidx.room.Room
import androidx.room.RoomDatabase
import androidx.sqlite.db.SupportSQLiteDatabase
import java.io.BufferedReader
import java.io.InputStreamReader
import java.util.concurrent.Executors

@Database(
    entities = [
        UserEntity::class,
        SettingEntity::class,
        SantriEntity::class,
        ProductEntity::class,
        TransactionEntity::class,
        TransactionDetailEntity::class,
        SantriApprovalHistoryEntity::class
    ],
    version = 1,
    exportSchema = false
)
abstract class EKantinDatabase : RoomDatabase() {
    abstract fun userDao(): UserDao
    abstract fun settingDao(): SettingDao
    abstract fun santriDao(): SantriDao
    abstract fun productDao(): ProductDao
    abstract fun transactionDao(): TransactionDao
    abstract fun approvalHistoryDao(): ApprovalHistoryDao

    companion object {
        private const val TAG = "EKantinDatabase"
        private const val DB_NAME = "ekantin_native.db"

        @Volatile
        private var INSTANCE: EKantinDatabase? = null

        fun getInstance(context: Context): EKantinDatabase {
            return INSTANCE ?: synchronized(this) {
                INSTANCE ?: buildDatabase(context.applicationContext).also { INSTANCE = it }
            }
        }

        private fun buildDatabase(appContext: Context): EKantinDatabase {
            return Room.databaseBuilder(
                appContext,
                EKantinDatabase::class.java,
                DB_NAME
            )
                .addCallback(object : Callback() {
                    override fun onCreate(db: SupportSQLiteDatabase) {
                        super.onCreate(db)
                        seedDatabaseFromAsset(appContext, db)
                    }
                })
                .build()
        }

        fun seedDatabaseFromAsset(context: Context, db: SupportSQLiteDatabase) {
            try {
                db.beginTransaction()
                context.assets.open("ekantin_seed.sql").use { input ->
                    BufferedReader(InputStreamReader(input, Charsets.UTF_8)).use { reader ->
                        var line: String? = reader.readLine()
                        var count = 0
                        while (line != null) {
                            val stmt = line.trim()
                            if (stmt.isNotEmpty() && !stmt.startsWith("--")) {
                                db.execSQL(stmt)
                                count++
                            }
                            line = reader.readLine()
                        }
                        Log.i(TAG, "Successfully imported $count SQL seed statements from backup.")
                    }
                }
                db.setTransactionSuccessful()
            } catch (e: Exception) {
                Log.e(TAG, "Failed seeding database from ekantin_seed.sql", e)
            } finally {
                if (db.inTransaction()) {
                    db.endTransaction()
                }
            }
        }

        fun ensureSeeded(context: Context, database: EKantinDatabase) {
            Executors.newSingleThreadExecutor().execute {
                val db = database.openHelper.writableDatabase
                val cursor = db.query("SELECT COUNT(*) FROM users")
                val userCount = cursor.use {
                    if (it.moveToFirst()) it.getInt(0) else 0
                }
                if (userCount == 0) {
                    seedDatabaseFromAsset(context.applicationContext, db)
                }
            }
        }
    }
}
