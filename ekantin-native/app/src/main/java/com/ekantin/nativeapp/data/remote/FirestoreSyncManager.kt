package com.ekantin.nativeapp.data.remote

import android.app.Activity
import android.content.Context
import android.util.Log
import androidx.room.withTransaction
import com.ekantin.nativeapp.data.local.*
import com.ekantin.nativeapp.data.repository.CartItem
import com.ekantin.nativeapp.util.Formatters
import com.google.firebase.FirebaseApp
import com.google.firebase.FirebaseOptions
import com.google.firebase.auth.FirebaseAuth
import com.google.firebase.auth.FirebaseUser
import com.google.firebase.auth.OAuthProvider
import com.google.firebase.firestore.*
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.SupervisorJob
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch
import kotlinx.coroutines.tasks.await
import org.json.JSONObject

object CloudConfig {
    const val PROJECT_ID = "summer-bank-s4cnq"
    const val APP_ID = "1:348931485857:web:e96d780366149edb46c0e0"
    const val API_KEY = "AIzaSyC_s-TRs1HRrIO_GMcL_RmaYOqQQwr9hjU"
    const val STORAGE_BUCKET = "summer-bank-s4cnq.firebasestorage.app"
    const val DATABASE_ID = "ai-studio-30dc90d0-2e45-4a5f-a928-3a1ff859ae0f"
    const val BOOTSTRAPPED_ADMIN_EMAIL = "supersayya93@gmail.com"
    const val PACKAGE_NAME = "com.ekantin.nativeapp"
    const val APP_SHA1 = "A9:27:8C:9D:84:FF:E5:A8:8B:BD:10:86:20:8D:EB:21:2D:78:13:EE"
    const val APP_SHA256 = "60:53:5A:0F:49:49:59:2D:BE:06:D5:78:B3:90:BB:E9:27:1E:6F:4E:71:78:F8:65:9A:55:63:99:3C:3A:08:DE"
}

data class StaffInviteInfo(
    val id: String,
    val email: String,
    val name: String,
    val role: String,
    val active: Boolean
)

data class CloudSyncStatus(
    val isSignedIn: Boolean = false,
    val isAuthorizedStaff: Boolean = false,
    val email: String? = null,
    val displayName: String? = null,
    val role: String? = null,
    val uid: String? = null,
    val isSyncing: Boolean = false,
    val isSeededToCloud: Boolean = false,
    val lastSyncedAt: String? = null,
    val errorMessage: String? = null
)

class FirestoreSyncManager(
    context: Context,
    private val db: EKantinDatabase
) {
    private val TAG = "FirestoreSyncManager"
    private val scope = CoroutineScope(SupervisorJob() + Dispatchers.IO)

    val auth: FirebaseAuth
    val firestore: FirebaseFirestore

    private val _status = MutableStateFlow(CloudSyncStatus())
    val status: StateFlow<CloudSyncStatus> = _status.asStateFlow()

    private val _staffInvites = MutableStateFlow<List<StaffInviteInfo>>(emptyList())
    val staffInvites: StateFlow<List<StaffInviteInfo>> = _staffInvites.asStateFlow()

    private val listeners = mutableListOf<ListenerRegistration>()

    init {
        val appCtx = context.applicationContext
        if (FirebaseApp.getApps(appCtx).isEmpty()) {
            val options = FirebaseOptions.Builder()
                .setProjectId(CloudConfig.PROJECT_ID)
                .setApplicationId(CloudConfig.APP_ID)
                .setApiKey(CloudConfig.API_KEY)
                .setStorageBucket(CloudConfig.STORAGE_BUCKET)
                .build()
            FirebaseApp.initializeApp(appCtx, options)
        }
        auth = FirebaseAuth.getInstance()
        firestore = FirebaseFirestore.getInstance(FirebaseApp.getInstance(), CloudConfig.DATABASE_ID).apply {
            firestoreSettings = firestoreSettings {
                setLocalCacheSettings(PersistentCacheSettings.newBuilder().build())
            }
        }

        // Restore any active Firebase session immediately
        auth.currentUser?.let { user ->
            scope.launch {
                activateSessionForUser(user)
            }
        }
    }

    fun isCloudReady(): Boolean {
        val s = _status.value
        return s.isSignedIn && s.isAuthorizedStaff && auth.currentUser != null
    }

    fun currentUid(): String? = auth.currentUser?.uid

    private fun logFirestoreError(error: Exception, operationType: String, path: String) {
        val u = auth.currentUser
        val info = JSONObject().apply {
            put("error", error.message ?: error.toString())
            put("operationType", operationType)
            put("path", path)
            put("authInfo", JSONObject().apply {
                put("userId", u?.uid)
                put("email", u?.email)
                put("emailVerified", u?.isEmailVerified)
            })
        }
        Log.e(TAG, "Firestore Error: $info", error)
    }

    suspend fun testConnection() {
        try {
            firestore.collection("test").document("connection").get(Source.SERVER).await()
        } catch (e: Exception) {
            val msg = e.message.orEmpty()
            if (msg.contains("offline", ignoreCase = true)) {
                Log.w(TAG, "Firestore client appears offline during startup check: $msg")
            } else if (!msg.contains("PERMISSION_DENIED", ignoreCase = true)) {
                Log.d(TAG, "Connection probe response: $msg")
            }
        }
    }

    suspend fun signInWithGoogle(activity: Activity): Result<CloudSyncStatus> {
        return try {
            val provider = OAuthProvider.newBuilder("google.com")
                .addCustomParameter("prompt", "select_account")
                .build()
            val result = auth.startActivityForSignInWithProvider(activity, provider).await()
            val user = result.user ?: return Result.failure(Exception("Login Google dibatalkan"))
            val activated = activateSessionForUser(user)
            if (!activated.isAuthorizedStaff) {
                Result.failure(
                    Exception(
                        activated.errorMessage
                            ?: "Email ${user.email} belum diundang oleh Admin sebagai petugas kantin"
                    )
                )
            } else {
                Result.success(activated)
            }
        } catch (e: Exception) {
            val raw = e.message.orEmpty()
            val friendly = when {
                raw.contains("certificate hash", ignoreCase = true) ||
                    raw.contains("DEVELOPER_ERROR", ignoreCase = true) ||
                    raw.contains("10:", ignoreCase = true) ->
                    "Aplikasi Android belum terdaftar di Firebase Console. Tambahkan paket ${CloudConfig.PACKAGE_NAME} & SHA-1 di Pengaturan Firebase."
                else -> raw.ifBlank { "Gagal login Google" }
            }
            _status.value = _status.value.copy(errorMessage = friendly)
            Result.failure(Exception(friendly))
        }
    }

    fun signOutCloud() {
        stopListeners()
        auth.signOut()
        _staffInvites.value = emptyList()
        _status.value = CloudSyncStatus()
    }

    private suspend fun activateSessionForUser(user: FirebaseUser): CloudSyncStatus {
        val email = user.email?.trim()?.lowercase().orEmpty()
        if (!user.isEmailVerified || email.isBlank()) {
            val s = CloudSyncStatus(
                isSignedIn = true,
                isAuthorizedStaff = false,
                email = email,
                displayName = user.displayName,
                uid = user.uid,
                errorMessage = "Email Google belum terverifikasi"
            )
            _status.value = s
            return s
        }

        testConnection()

        return try {
            var resolvedRole: String? = if (email == CloudConfig.BOOTSTRAPPED_ADMIN_EMAIL) "admin" else null
            var resolvedName = user.displayName?.takeIf { it.isNotBlank() } ?: email.substringBefore("@")

            val staffRef = firestore.collection("staff").document(user.uid)
            val existingStaff = try {
                staffRef.get().await()
            } catch (_: Exception) {
                null
            }

            if (existingStaff != null && existingStaff.exists() && existingStaff.getBoolean("active") == true) {
                resolvedRole = existingStaff.getString("role") ?: resolvedRole
                resolvedName = existingStaff.getString("name") ?: resolvedName
            } else if (resolvedRole == "admin") {
                // Ensure bootstrapped admin has a staff document for clean identification
                val payload = mapOf(
                    "uid" to user.uid,
                    "email" to email,
                    "name" to resolvedName.take(120),
                    "role" to "admin",
                    "active" to true,
                    "inviteId" to "bootstrap",
                    "createdAt" to FieldValue.serverTimestamp(),
                    "updatedAt" to FieldValue.serverTimestamp()
                )
                try {
                    staffRef.set(payload).await()
                } catch (_: Exception) {
                    // Bootstrapped admin works even without staff doc
                }
            } else {
                // Check if invited via staff_invites
                val invites = firestore.collection("staff_invites")
                    .whereEqualTo("email", email)
                    .limit(5)
                    .get()
                    .await()
                val activeInvite = invites.documents.firstOrNull { it.getBoolean("active") == true }
                if (activeInvite != null) {
                    val invRole = activeInvite.getString("role") ?: "kasir"
                    val invName = activeInvite.getString("name") ?: resolvedName
                    val claimPayload = mapOf(
                        "uid" to user.uid,
                        "email" to email,
                        "name" to invName.take(120),
                        "role" to invRole,
                        "active" to true,
                        "inviteId" to activeInvite.id,
                        "createdAt" to FieldValue.serverTimestamp(),
                        "updatedAt" to FieldValue.serverTimestamp()
                    )
                    staffRef.set(claimPayload).await()
                    resolvedRole = invRole
                    resolvedName = invName
                }
            }

            if (resolvedRole == null) {
                val denied = CloudSyncStatus(
                    isSignedIn = true,
                    isAuthorizedStaff = false,
                    email = email,
                    displayName = resolvedName,
                    uid = user.uid,
                    errorMessage = "Akun $email belum diundang oleh Admin kantin."
                )
                _status.value = denied
                return denied
            }

            val seedDoc = try {
                firestore.collection("metadata").document("seed_state").get().await()
            } catch (_: Exception) {
                null
            }

            val authorized = CloudSyncStatus(
                isSignedIn = true,
                isAuthorizedStaff = true,
                email = email,
                displayName = resolvedName,
                role = resolvedRole,
                uid = user.uid,
                isSyncing = true,
                isSeededToCloud = seedDoc?.exists() == true,
                errorMessage = null
            )
            _status.value = authorized
            startRealtimeListeners(resolvedRole)
            authorized
        } catch (e: Exception) {
            logFirestoreError(e, "GET", "staff/${user.uid}")
            val errStatus = CloudSyncStatus(
                isSignedIn = true,
                isAuthorizedStaff = false,
                email = email,
                displayName = user.displayName,
                uid = user.uid,
                errorMessage = e.message ?: "Gagal memverifikasi akses cloud"
            )
            _status.value = errStatus
            errStatus
        }
    }

    private fun stopListeners() {
        listeners.forEach { it.remove() }
        listeners.clear()
    }

    private fun startRealtimeListeners(role: String) {
        stopListeners()

        // 1. Santri Listener
        listeners += firestore.collection("santri")
            .limit(500)
            .addSnapshotListener { snap, err ->
                if (err != null) {
                    logFirestoreError(err, "LIST", "santri")
                    return@addSnapshotListener
                }
                if (snap == null) return@addSnapshotListener
                scope.launch { applyRemoteSantriSnapshot(snap.documents) }
            }

        // 2. Products Listener
        listeners += firestore.collection("products")
            .limit(500)
            .addSnapshotListener { snap, err ->
                if (err != null) {
                    logFirestoreError(err, "LIST", "products")
                    return@addSnapshotListener
                }
                if (snap == null) return@addSnapshotListener
                scope.launch { applyRemoteProductsSnapshot(snap) }
            }

        // 3. Settings Listener
        listeners += firestore.collection("settings")
            .limit(100)
            .addSnapshotListener { snap, err ->
                if (err != null) {
                    logFirestoreError(err, "LIST", "settings")
                    return@addSnapshotListener
                }
                if (snap == null) return@addSnapshotListener
                scope.launch { applyRemoteSettingsSnapshot(snap.documents) }
            }

        // 4. Transactions Listener (bounded latest 150)
        listeners += firestore.collection("transactions")
            .orderBy("transactionDate", Query.Direction.DESCENDING)
            .limit(150)
            .addSnapshotListener { snap, err ->
                if (err != null) {
                    logFirestoreError(err, "LIST", "transactions")
                    return@addSnapshotListener
                }
                if (snap == null) return@addSnapshotListener
                scope.launch { applyRemoteTransactionChanges(snap.documentChanges) }
            }

        // 5. Approval History + Staff Invites for Pengurus/Admin
        if (role == "admin" || role == "pengurus") {
            listeners += firestore.collection("approval_history")
                .orderBy("createdAt", Query.Direction.DESCENDING)
                .limit(100)
                .addSnapshotListener { snap, err ->
                    if (err != null) {
                        logFirestoreError(err, "LIST", "approval_history")
                        return@addSnapshotListener
                    }
                    if (snap == null) return@addSnapshotListener
                    scope.launch { applyRemoteApprovalsSnapshot(snap.documents) }
                }
        }

        if (role == "admin") {
            listeners += firestore.collection("admin_secrets")
                .limit(5)
                .addSnapshotListener { snap, err ->
                    if (err != null) return@addSnapshotListener
                    val fonnte = snap?.documents?.firstOrNull { it.id == "fonnte" }
                    val token = fonnte?.getString("whatsappToken")
                    if (!token.isNullOrBlank()) {
                        scope.launch {
                            val now = Formatters.nowDbTimestamp()
                            val updated = db.settingDao().updateByKey("whatsapp_token", token, now)
                            if (updated == 0) {
                                db.settingDao().upsert(SettingEntity(key = "whatsapp_token", value = token, createdAt = now, updatedAt = now))
                            }
                        }
                    }
                }

            listeners += firestore.collection("staff_invites")
                .limit(100)
                .addSnapshotListener { snap, err ->
                    if (err != null) return@addSnapshotListener
                    if (snap != null) {
                        _staffInvites.value = snap.documents.mapNotNull { doc ->
                            val email = doc.getString("email") ?: return@mapNotNull null
                            StaffInviteInfo(
                                id = doc.id,
                                email = email,
                                name = doc.getString("name") ?: email,
                                role = doc.getString("role") ?: "kasir",
                                active = doc.getBoolean("active") ?: true
                            )
                        }
                    }
                }
        }

        // Metadata seed watcher
        listeners += firestore.collection("metadata").document("seed_state")
            .addSnapshotListener { doc, _ ->
                if (doc != null && doc.exists()) {
                    _status.value = _status.value.copy(
                        isSeededToCloud = true,
                        isSyncing = false,
                        lastSyncedAt = Formatters.nowDbTimestamp()
                    )
                }
            }
    }

    private suspend fun applyRemoteSantriSnapshot(docs: List<DocumentSnapshot>) {
        if (docs.isEmpty()) return
        val santriDao = db.santriDao()
        val now = Formatters.nowDbTimestamp()
        db.withTransaction {
            for (doc in docs) {
                val localId = doc.getLong("localId") ?: continue
                if (localId <= 0) continue
                val entity = SantriEntity(
                    id = localId,
                    nomorInduk = doc.getString("nomorInduk") ?: continue,
                    nama = doc.getString("nama") ?: continue,
                    kelasKamar = doc.getString("kelasKamar") ?: "-",
                    namaOrangTua = doc.getString("namaOrangTua") ?: "",
                    noHpOrangTua = doc.getString("noHpOrangTua") ?: "",
                    saldo = doc.getDouble("saldo") ?: 0.0,
                    statusHutang = doc.getString("statusHutang") ?: "belum_diizinkan",
                    batasHutang = doc.getDouble("batasHutang") ?: 0.0,
                    isActive = doc.getBoolean("isActive") ?: true,
                    deletedAt = doc.getString("deletedAt"),
                    createdAt = now,
                    updatedAt = now
                )
                val existing = santriDao.findById(localId)
                if (existing == null) {
                    santriDao.insert(entity)
                } else if (
                    existing.saldo != entity.saldo ||
                    existing.statusHutang != entity.statusHutang ||
                    existing.batasHutang != entity.batasHutang ||
                    existing.nama != entity.nama ||
                    existing.isActive != entity.isActive ||
                    existing.deletedAt != entity.deletedAt ||
                    existing.noHpOrangTua != entity.noHpOrangTua ||
                    existing.kelasKamar != entity.kelasKamar
                ) {
                    santriDao.update(entity.copy(createdAt = existing.createdAt))
                }
            }
        }
        _status.value = _status.value.copy(isSyncing = false, lastSyncedAt = Formatters.nowDbTimestamp())
    }

    private suspend fun applyRemoteProductsSnapshot(snap: QuerySnapshot) {
        val productDao = db.productDao()
        val now = Formatters.nowDbTimestamp()
        db.withTransaction {
            for (change in snap.documentChanges) {
                val doc = change.document
                val localId = doc.getLong("localId") ?: continue
                if (localId <= 0) continue
                if (change.type == DocumentChange.Type.REMOVED) {
                    productDao.deleteById(localId)
                    continue
                }
                val entity = ProductEntity(
                    id = localId,
                    kodeProduk = doc.getString("kodeProduk") ?: continue,
                    namaProduk = doc.getString("namaProduk") ?: continue,
                    harga = doc.getDouble("harga") ?: 0.0,
                    stok = (doc.getLong("stok") ?: 0L).toInt(),
                    kategori = doc.getString("kategori"),
                    isActive = doc.getBoolean("isActive") ?: true,
                    createdAt = now,
                    updatedAt = now
                )
                val existing = productDao.findById(localId)
                if (existing == null) {
                    productDao.insert(entity)
                } else if (
                    existing.stok != entity.stok ||
                    existing.harga != entity.harga ||
                    existing.namaProduk != entity.namaProduk ||
                    existing.kodeProduk != entity.kodeProduk ||
                    existing.kategori != entity.kategori ||
                    existing.isActive != entity.isActive
                ) {
                    productDao.update(entity.copy(createdAt = existing.createdAt))
                }
            }
        }
        _status.value = _status.value.copy(isSyncing = false, lastSyncedAt = Formatters.nowDbTimestamp())
    }

    private suspend fun applyRemoteSettingsSnapshot(docs: List<DocumentSnapshot>) {
        if (docs.isEmpty()) return
        val settingDao = db.settingDao()
        val now = Formatters.nowDbTimestamp()
        db.withTransaction {
            for (doc in docs) {
                val key = doc.getString("key") ?: doc.id
                val value = doc.getString("value") ?: ""
                val existing = settingDao.findByKey(key)
                if (existing == null) {
                    settingDao.upsert(SettingEntity(key = key, value = value, createdAt = now, updatedAt = now))
                } else if (existing.value != value) {
                    settingDao.updateByKey(key, value, now)
                }
            }
        }
    }

    private suspend fun applyRemoteTransactionChanges(changes: List<DocumentChange>) {
        if (changes.isEmpty()) return
        val trxDao = db.transactionDao()
        for (change in changes) {
            val doc = change.document
            val code = doc.getString("transactionCode") ?: doc.id
            if (change.type == DocumentChange.Type.REMOVED) {
                val existing = trxDao.findByTransactionCode(code)
                if (existing != null) {
                    db.withTransaction {
                        trxDao.deleteDetailsByTransactionId(existing.id)
                        trxDao.deleteTransactionById(existing.id)
                    }
                }
                continue
            }

            val existing = trxDao.findByTransactionCode(code)
            val trxDate = doc.getString("transactionDate") ?: continue
            val santriLocalId = doc.getLong("santriLocalId") ?: continue
            val kasirLocalId = doc.getLong("kasirLocalId") ?: 1L
            val trxType = doc.getString("transactionType") ?: continue
            val totalAmount = doc.getDouble("totalAmount") ?: 0.0
            val paymentMethod = doc.getString("paymentMethod") ?: "cash"
            val saldoSebelum = doc.getDouble("saldoSebelum") ?: 0.0
            val saldoSesudah = doc.getDouble("saldoSesudah") ?: 0.0
            val keterangan = doc.getString("keterangan")

            if (existing == null) {
                // Fetch line-item subcollection once for new synced transaction
                val detailDocs = try {
                    doc.reference.collection("details").get().await().documents
                } catch (_: Exception) {
                    emptyList()
                }
                val now = Formatters.nowDbTimestamp()
                db.withTransaction {
                    // Re-check inside transaction to avoid race with local insert
                    if (trxDao.findByTransactionCode(code) != null) return@withTransaction
                    val newId = trxDao.insertTransaction(
                        TransactionEntity(
                            transactionCode = code,
                            santriId = santriLocalId,
                            kasirId = kasirLocalId,
                            transactionType = trxType,
                            totalAmount = totalAmount,
                            paymentMethod = paymentMethod,
                            saldoSebelum = saldoSebelum,
                            saldoSesudah = saldoSesudah,
                            keterangan = keterangan,
                            transactionDate = trxDate,
                            createdAt = trxDate,
                            updatedAt = now
                        )
                    )
                    if (detailDocs.isNotEmpty()) {
                        val details = detailDocs.map { d ->
                            TransactionDetailEntity(
                                transactionId = newId,
                                productId = d.getLong("productLocalId"),
                                namaProduk = d.getString("namaProduk") ?: "Item",
                                harga = d.getDouble("harga") ?: 0.0,
                                quantity = (d.getLong("quantity") ?: 1L).toInt(),
                                subtotal = d.getDouble("subtotal") ?: 0.0,
                                createdAt = trxDate,
                                updatedAt = now
                            )
                        }
                        trxDao.insertDetails(details)
                    }
                }
            } else if (existing.saldoSebelum != saldoSebelum || existing.saldoSesudah != saldoSesudah) {
                trxDao.updateSaldoSnapshot(existing.id, saldoSebelum, saldoSesudah)
            }
        }
        _status.value = _status.value.copy(isSyncing = false, lastSyncedAt = Formatters.nowDbTimestamp())
    }

    private suspend fun applyRemoteApprovalsSnapshot(docs: List<DocumentSnapshot>) {
        if (docs.isEmpty()) return
        val historyDao = db.approvalHistoryDao()
        for (doc in docs) {
            val santriLocalId = doc.getLong("santriLocalId") ?: continue
            val createdStr = doc.getTimestamp("createdAt")?.toDate()?.let {
                java.text.SimpleDateFormat("yyyy-MM-dd HH:mm:ss", java.util.Locale.US).format(it)
            } ?: continue
            if (historyDao.countBySantriAndCreatedAt(santriLocalId, createdStr) == 0) {
                historyDao.insert(
                    SantriApprovalHistoryEntity(
                        santriId = santriLocalId,
                        actionType = doc.getString("actionType") ?: "approved",
                        statusBefore = doc.getString("statusBefore") ?: "belum_diizinkan",
                        statusAfter = doc.getString("statusAfter") ?: "diizinkan",
                        batasHutangBefore = doc.getDouble("batasHutangBefore") ?: 0.0,
                        batasHutangAfter = doc.getDouble("batasHutangAfter") ?: 0.0,
                        approvedBy = 1L,
                        keterangan = doc.getString("keterangan"),
                        createdAt = createdStr,
                        updatedAt = createdStr
                    )
                )
            }
        }
    }

    // ==================== CLOUD WRITES (CALLED BY REPOSITORY) ====================

    private fun santriDocId(localId: Long) = "santri_$localId"
    private fun productDocId(localId: Long) = "prod_$localId"

    suspend fun pushPurchaseAtomic(
        santri: SantriEntity,
        items: List<CartItem>,
        trx: TransactionEntity,
        kasirName: String
    ) {
        val uid = currentUid() ?: return
        if (!isCloudReady()) return

        val sDocId = santriDocId(santri.id)
        val santriRef = firestore.collection("santri").document(sDocId)
        val trxRef = firestore.collection("transactions").document(trx.transactionCode)

        val summary = items.take(3).joinToString(", ") { "${it.quantity}x ${it.namaProduk}" }.take(280)

        try {
            val batch = firestore.batch()
            if (trx.paymentMethod != "cash") {
                batch.update(
                    santriRef,
                    mapOf(
                        "saldo" to trx.saldoSesudah,
                        "updatedByUid" to uid,
                        "updatedAt" to FieldValue.serverTimestamp()
                    )
                )
            }
            for (item in items) {
                val p = item.product ?: continue
                val pRef = firestore.collection("products").document(productDocId(p.id))
                batch.update(
                    pRef,
                    mapOf(
                        "stok" to (p.stok - item.quantity).coerceAtLeast(0),
                        "updatedByUid" to uid,
                        "updatedAt" to FieldValue.serverTimestamp()
                    )
                )
            }

            val trxPayload = buildTransactionMap(
                trx = trx,
                santriDocId = sDocId,
                santriNama = santri.nama,
                kasirUid = uid,
                kasirName = kasirName,
                summaryText = summary.ifBlank { null }
            )
            batch.set(trxRef, trxPayload)

            items.forEachIndexed { idx, item ->
                val detailRef = trxRef.collection("details").document("d_$idx")
                val dMap = mutableMapOf<String, Any>(
                    "namaProduk" to item.namaProduk.take(160),
                    "harga" to item.harga,
                    "quantity" to item.quantity,
                    "subtotal" to item.subtotal,
                    "createdAt" to FieldValue.serverTimestamp()
                )
                if (item.product != null) {
                    dMap["productDocId"] = productDocId(item.product.id)
                    dMap["productLocalId"] = item.product.id
                }
                batch.set(detailRef, dMap)
            }

            batch.commit().await()
        } catch (e: Exception) {
            logFirestoreError(e, "WRITE", "transactions/${trx.transactionCode}")
        }
    }

    suspend fun pushBalanceTransaction(
        santri: SantriEntity,
        trx: TransactionEntity,
        kasirName: String
    ) {
        val uid = currentUid() ?: return
        if (!isCloudReady()) return
        val sDocId = santriDocId(santri.id)
        try {
            val batch = firestore.batch()
            batch.update(
                firestore.collection("santri").document(sDocId),
                mapOf(
                    "saldo" to trx.saldoSesudah,
                    "updatedByUid" to uid,
                    "updatedAt" to FieldValue.serverTimestamp()
                )
            )
            batch.set(
                firestore.collection("transactions").document(trx.transactionCode),
                buildTransactionMap(
                    trx = trx,
                    santriDocId = sDocId,
                    santriNama = santri.nama,
                    kasirUid = uid,
                    kasirName = kasirName,
                    summaryText = null
                )
            )
            batch.commit().await()
        } catch (e: Exception) {
            logFirestoreError(e, "WRITE", "transactions/${trx.transactionCode}")
        }
    }

    suspend fun pushVoidTransaction(
        trx: TransactionWithDetails,
        restoredSaldo: Double?,
        restoredProducts: List<ProductEntity>
    ) {
        val uid = currentUid() ?: return
        if (!isCloudReady()) return
        try {
            val trxRef = firestore.collection("transactions").document(trx.transaction.transactionCode)
            val detailDocs = try {
                trxRef.collection("details").get().await().documents
            } catch (_: Exception) {
                emptyList()
            }
            val batch = firestore.batch()
            if (restoredSaldo != null && trx.santri != null) {
                batch.update(
                    firestore.collection("santri").document(santriDocId(trx.santri.id)),
                    mapOf(
                        "saldo" to restoredSaldo,
                        "updatedByUid" to uid,
                        "updatedAt" to FieldValue.serverTimestamp()
                    )
                )
            }
            for (p in restoredProducts) {
                batch.update(
                    firestore.collection("products").document(productDocId(p.id)),
                    mapOf(
                        "stok" to p.stok,
                        "updatedByUid" to uid,
                        "updatedAt" to FieldValue.serverTimestamp()
                    )
                )
            }
            for (d in detailDocs) {
                batch.delete(d.reference)
            }
            batch.delete(trxRef)
            batch.commit().await()
        } catch (e: Exception) {
            logFirestoreError(e, "DELETE", "transactions/${trx.transaction.transactionCode}")
        }
    }

    suspend fun pushSantri(santri: SantriEntity, isNew: Boolean) {
        val uid = currentUid() ?: return
        if (!isCloudReady()) return
        try {
            val ref = firestore.collection("santri").document(santriDocId(santri.id))
            val map = buildSantriMap(santri, uid, includeCreatedAt = isNew)
            if (isNew) {
                ref.set(map).await()
            } else {
                // Use set(merge) or update safely if doc exists
                val snap = ref.get().await()
                if (snap.exists()) {
                    map.remove("createdAt")
                    map.remove("localId")
                    ref.update(map).await()
                } else {
                    map["createdAt"] = FieldValue.serverTimestamp()
                    ref.set(map).await()
                }
            }
        } catch (e: Exception) {
            logFirestoreError(e, "WRITE", "santri/${santriDocId(santri.id)}")
        }
    }

    suspend fun pushApprovalHistory(santri: SantriEntity, history: SantriApprovalHistoryEntity) {
        val uid = currentUid() ?: return
        if (!isCloudReady()) return
        try {
            val histId = "hist_${System.currentTimeMillis()}_${(100..999).random()}"
            val payload = mapOf(
                "santriDocId" to santriDocId(santri.id),
                "santriLocalId" to santri.id,
                "actionType" to history.actionType,
                "statusBefore" to history.statusBefore,
                "statusAfter" to history.statusAfter,
                "batasHutangBefore" to history.batasHutangBefore,
                "batasHutangAfter" to history.batasHutangAfter,
                "approvedByUid" to uid,
                "keterangan" to (history.keterangan ?: "").take(300),
                "createdAt" to FieldValue.serverTimestamp()
            )
            firestore.collection("approval_history").document(histId).set(payload).await()
        } catch (e: Exception) {
            logFirestoreError(e, "CREATE", "approval_history")
        }
    }

    suspend fun pushProduct(product: ProductEntity, isNew: Boolean) {
        val uid = currentUid() ?: return
        if (!isCloudReady()) return
        try {
            val ref = firestore.collection("products").document(productDocId(product.id))
            val map = buildProductMap(product, uid)
            if (isNew) {
                ref.set(map).await()
            } else {
                val snap = ref.get().await()
                if (snap.exists()) {
                    map.remove("createdAt")
                    map.remove("localId")
                    ref.update(map).await()
                } else {
                    ref.set(map).await()
                }
            }
        } catch (e: Exception) {
            logFirestoreError(e, "WRITE", "products/${productDocId(product.id)}")
        }
    }

    suspend fun pushDeleteProduct(productId: Long) {
        if (!isCloudReady()) return
        try {
            firestore.collection("products").document(productDocId(productId)).delete().await()
        } catch (e: Exception) {
            logFirestoreError(e, "DELETE", "products/${productDocId(productId)}")
        }
    }

    suspend fun pushSetting(key: String, value: String) {
        val uid = currentUid() ?: return
        if (!isCloudReady()) return
        try {
            if (key == "whatsapp_token") {
                val ref = firestore.collection("admin_secrets").document("fonnte")
                val snap = ref.get().await()
                if (snap.exists()) {
                    ref.update(
                        mapOf(
                            "whatsappToken" to value.take(300),
                            "updatedBy" to uid,
                            "updatedAt" to FieldValue.serverTimestamp()
                        )
                    ).await()
                } else {
                    ref.set(
                        mapOf(
                            "whatsappToken" to value.take(300),
                            "updatedBy" to uid,
                            "createdAt" to FieldValue.serverTimestamp(),
                            "updatedAt" to FieldValue.serverTimestamp()
                        )
                    ).await()
                }
            } else {
                val cleanKey = key.lowercase().replace(Regex("[^a-z0-9_]"), "_").take(80)
                val ref = firestore.collection("settings").document(cleanKey)
                val snap = ref.get().await()
                if (snap.exists()) {
                    ref.update(
                        mapOf(
                            "value" to value.take(500),
                            "updatedBy" to uid,
                            "updatedAt" to FieldValue.serverTimestamp()
                        )
                    ).await()
                } else {
                    ref.set(
                        mapOf(
                            "key" to cleanKey,
                            "value" to value.take(500),
                            "updatedBy" to uid,
                            "createdAt" to FieldValue.serverTimestamp(),
                            "updatedAt" to FieldValue.serverTimestamp()
                        )
                    ).await()
                }
            }
        } catch (e: Exception) {
            logFirestoreError(e, "WRITE", "settings/$key")
        }
    }

    suspend fun inviteStaff(email: String, name: String, role: String): Result<Unit> {
        val uid = currentUid() ?: return Result.failure(Exception("Belum login Google"))
        if (_status.value.role != "admin") {
            return Result.failure(Exception("Hanya Admin yang dapat mengundang petugas"))
        }
        return try {
            val cleanEmail = email.trim().lowercase()
            val inviteId = "inv_${System.currentTimeMillis()}"
            firestore.collection("staff_invites").document(inviteId).set(
                mapOf(
                    "email" to cleanEmail.take(160),
                    "name" to name.trim().take(120).ifBlank { cleanEmail.substringBefore("@") },
                    "role" to role,
                    "active" to true,
                    "createdBy" to uid,
                    "createdAt" to FieldValue.serverTimestamp(),
                    "updatedAt" to FieldValue.serverTimestamp()
                )
            ).await()
            Result.success(Unit)
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun revokeStaffInvite(inviteId: String): Result<Unit> {
        if (_status.value.role != "admin") {
            return Result.failure(Exception("Hanya Admin yang dapat menghapus undangan"))
        }
        return try {
            firestore.collection("staff_invites").document(inviteId).delete().await()
            Result.success(Unit)
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    /**
     * Quota-safe one-time upload of master santri, products, settings, and latest 50 transactions
     * from Room SQLite seed into Cloud Firestore. Guarded by /metadata/seed_state.
     */
    suspend fun seedInitialDataToCloud(force: Boolean = false): Result<String> {
        val uid = currentUid() ?: return Result.failure(Exception("Hubungkan akun Google terlebih dahulu"))
        if (_status.value.role != "admin") {
            return Result.failure(Exception("Hanya Admin yang dapat mengunggah data awal ke Cloud"))
        }
        return try {
            val seedRef = firestore.collection("metadata").document("seed_state")
            val existingSeed = seedRef.get().await()
            if (existingSeed.exists() && !force) {
                return Result.success("Data cloud sudah diinisialisasi sebelumnya")
            }

            val santris = db.santriDao().getAllActiveSnapshot()
            val products = db.productDao().getAllSnapshot()
            val settings = db.settingDao().getAllSnapshot()
            val recentTrx = db.transactionDao().getRecentWithDetailsSnapshot(40)
                .filter { it.transaction.totalAmount > 0 }

            var batch = firestore.batch()
            var ops = 0
            suspend fun flushIfNeeded(forceFlush: Boolean = false) {
                if (ops >= 350 || (forceFlush && ops > 0)) {
                    batch.commit().await()
                    batch = firestore.batch()
                    ops = 0
                }
            }

            for (s in santris) {
                val ref = firestore.collection("santri").document(santriDocId(s.id))
                batch.set(ref, buildSantriMap(s, uid, includeCreatedAt = true))
                ops++
                flushIfNeeded()
            }

            for (p in products) {
                val ref = firestore.collection("products").document(productDocId(p.id))
                batch.set(ref, buildProductMap(p, uid))
                ops++
                flushIfNeeded()
            }

            for (st in settings) {
                if (st.key == "whatsapp_token") {
                    val secRef = firestore.collection("admin_secrets").document("fonnte")
                    batch.set(
                        secRef,
                        mapOf(
                            "whatsappToken" to (st.value ?: "").take(300),
                            "updatedBy" to uid,
                            "createdAt" to FieldValue.serverTimestamp(),
                            "updatedAt" to FieldValue.serverTimestamp()
                        )
                    )
                    ops++
                    flushIfNeeded()
                } else {
                    val cleanKey = st.key.lowercase().replace(Regex("[^a-z0-9_]"), "_").take(80)
                    val ref = firestore.collection("settings").document(cleanKey)
                    batch.set(
                        ref,
                        mapOf(
                            "key" to cleanKey,
                            "value" to (st.value ?: "").take(500),
                            "updatedBy" to uid,
                            "createdAt" to FieldValue.serverTimestamp(),
                            "updatedAt" to FieldValue.serverTimestamp()
                        )
                    )
                    ops++
                    flushIfNeeded()
                }
            }

            val santriNameById = santris.associate { it.id to it.nama }
            for (t in recentTrx) {
                val sName = t.santri?.nama ?: santriNameById[t.transaction.santriId] ?: "Santri #${t.transaction.santriId}"
                val kName = t.kasir?.name ?: "Kasir"
                val trxRef = firestore.collection("transactions").document(t.transaction.transactionCode)
                batch.set(
                    trxRef,
                    buildTransactionMap(
                        trx = t.transaction,
                        santriDocId = santriDocId(t.transaction.santriId),
                        santriNama = sName,
                        kasirUid = uid,
                        kasirName = kName,
                        summaryText = t.details.take(3).joinToString(", ") { "${it.quantity}x ${it.namaProduk}" }.take(280).ifBlank { null }
                    )
                )
                ops++
                flushIfNeeded()
            }

            batch.set(
                seedRef,
                mapOf(
                    "seededBy" to uid,
                    "santriCount" to santris.size,
                    "productCount" to products.size,
                    "transactionCount" to recentTrx.size,
                    "createdAt" to FieldValue.serverTimestamp(),
                    "updatedAt" to FieldValue.serverTimestamp()
                )
            )
            ops++
            flushIfNeeded(forceFlush = true)

            _status.value = _status.value.copy(
                isSeededToCloud = true,
                lastSyncedAt = Formatters.nowDbTimestamp()
            )
            Result.success("Berhasil sinkron ${santris.size} santri, ${products.size} produk, & ${recentTrx.size} transaksi ke Cloud")
        } catch (e: Exception) {
            logFirestoreError(e, "WRITE", "metadata/seed_state")
            Result.failure(e)
        }
    }

    private fun buildSantriMap(s: SantriEntity, uid: String, includeCreatedAt: Boolean): MutableMap<String, Any> {
        val m = mutableMapOf<String, Any>(
            "localId" to s.id,
            "nomorInduk" to s.nomorInduk.take(40).ifBlank { "S-${s.id}" },
            "nama" to s.nama.take(120).ifBlank { "Santri ${s.id}" },
            "kelasKamar" to s.kelasKamar.take(80).ifBlank { "-" },
            "namaOrangTua" to s.namaOrangTua.take(120),
            "noHpOrangTua" to s.noHpOrangTua.take(30),
            "saldo" to s.saldo,
            "statusHutang" to s.statusHutang,
            "batasHutang" to s.batasHutang.coerceAtLeast(0.0),
            "isActive" to s.isActive,
            "updatedByUid" to uid,
            "updatedAt" to FieldValue.serverTimestamp()
        )
        if (!s.deletedAt.isNullOrBlank()) {
            m["deletedAt"] = s.deletedAt.take(40)
        }
        if (includeCreatedAt) {
            m["createdAt"] = FieldValue.serverTimestamp()
        }
        return m
    }

    private fun buildProductMap(p: ProductEntity, uid: String): MutableMap<String, Any> {
        val m = mutableMapOf<String, Any>(
            "localId" to p.id,
            "kodeProduk" to p.kodeProduk.take(60).ifBlank { "P-${p.id}" },
            "namaProduk" to p.namaProduk.take(160).ifBlank { "Produk ${p.id}" },
            "harga" to p.harga.coerceAtLeast(1.0),
            "stok" to p.stok.coerceAtLeast(0),
            "isActive" to p.isActive,
            "updatedByUid" to uid,
            "createdAt" to FieldValue.serverTimestamp(),
            "updatedAt" to FieldValue.serverTimestamp()
        )
        if (!p.kategori.isNullOrBlank()) {
            m["kategori"] = p.kategori.take(80)
        }
        return m
    }

    private fun buildTransactionMap(
        trx: TransactionEntity,
        santriDocId: String,
        santriNama: String,
        kasirUid: String,
        kasirName: String,
        summaryText: String?
    ): MutableMap<String, Any> {
        val m = mutableMapOf<String, Any>(
            "localId" to trx.id,
            "transactionCode" to trx.transactionCode.replace(Regex("[^a-zA-Z0-9_\\-]"), "-").take(60),
            "santriDocId" to santriDocId,
            "santriLocalId" to trx.santriId,
            "santriNama" to santriNama.take(120).ifBlank { "Santri" },
            "kasirUid" to kasirUid,
            "kasirName" to kasirName.take(120).ifBlank { "Kasir" },
            "kasirLocalId" to trx.kasirId,
            "transactionType" to trx.transactionType,
            "totalAmount" to trx.totalAmount.coerceAtLeast(1.0),
            "paymentMethod" to trx.paymentMethod,
            "saldoSebelum" to trx.saldoSebelum,
            "saldoSesudah" to trx.saldoSesudah,
            "transactionDate" to trx.transactionDate.take(32),
            "createdAt" to FieldValue.serverTimestamp(),
            "updatedAt" to FieldValue.serverTimestamp()
        )
        if (!trx.keterangan.isNullOrBlank()) {
            m["keterangan"] = trx.keterangan.take(300)
        }
        if (!summaryText.isNullOrBlank()) {
            m["summaryText"] = summaryText.take(300)
        }
        return m
    }
}
