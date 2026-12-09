package com.ekantin.nativeapp

import android.app.Application
import com.ekantin.nativeapp.data.local.EKantinDatabase
import com.ekantin.nativeapp.data.remote.FirestoreSyncManager
import com.ekantin.nativeapp.data.repository.EKantinRepository

class EKantinApp : Application() {
    val database: EKantinDatabase by lazy { EKantinDatabase.getInstance(this) }
    val cloudSync: FirestoreSyncManager by lazy { FirestoreSyncManager(this, database) }
    val repository: EKantinRepository by lazy { EKantinRepository(this, database, cloudSync) }
}
