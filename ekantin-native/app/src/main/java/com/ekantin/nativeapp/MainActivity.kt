package com.ekantin.nativeapp

import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.lifecycle.viewmodel.compose.viewModel
import com.ekantin.nativeapp.ui.navigation.EKantinRoot
import com.ekantin.nativeapp.ui.theme.EKantinTheme
import com.ekantin.nativeapp.ui.viewmodel.MainViewModel
import com.ekantin.nativeapp.ui.viewmodel.MainViewModelFactory

class MainActivity : ComponentActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        enableEdgeToEdge()
        val app = application as EKantinApp
        setContent {
            val viewModel: MainViewModel = viewModel(
                factory = MainViewModelFactory(app.repository)
            )
            EKantinTheme {
                EKantinRoot(viewModel = viewModel)
            }
        }
    }
}
