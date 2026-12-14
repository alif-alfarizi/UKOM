package com.example.sportshop.ui.screens.payment

import android.annotation.SuppressLint
import android.content.Intent
import android.content.pm.PackageManager
import android.graphics.Bitmap
import android.net.Uri
import android.webkit.WebChromeClient
import android.webkit.WebResourceRequest
import android.webkit.WebSettings
import android.webkit.WebView
import android.webkit.WebViewClient
import androidx.activity.compose.BackHandler
import androidx.compose.foundation.layout.*
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.compose.ui.viewinterop.AndroidView
import com.example.sportshop.ui.theme.SportGreen
import com.example.sportshop.ui.components.ShopTopAppBar

// Skema deep-link e-wallet & perbankan yang harus dibuka di aplikasi luar
private val DEEP_LINK_SCHEMES = listOf(
    "gojek", "shopeepay", "ovo", "dana", "linkaja", "kredivo",
    "akulaku", "mandiri", "bca", "bri", "bni", "cimb", "market"
)

// URL penanda bahwa proses pembayaran Snap sudah selesai
private fun isFinishUrl(url: String): Boolean {
    val lower = url.lowercase()
    return lower.contains("/payment/finish") ||
        lower.contains("status_code=200") ||
        lower.contains("status_code=201") ||
        lower.contains("transaction_status=settlement") ||
        lower.contains("transaction_status=capture")
}

@SuppressLint("SetJavaScriptEnabled")
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun PaymentWebViewScreen(
    redirectUrl: String,
    orderId: Int,
    onFinished: (orderId: Int) -> Unit,
    onBack: () -> Unit
) {
    val context = LocalContext.current
    var showExitDialog by remember { mutableStateOf(false) }
    var isLoading by remember { mutableStateOf(true) }
    var hasTriggeredFinish by remember { mutableStateOf(false) }

    fun triggerFinish() {
        if (!hasTriggeredFinish) {
            hasTriggeredFinish = true
            onFinished(orderId)
        }
    }

    // Konfirmasi keluar saat tombol back ditekan
    BackHandler {
        showExitDialog = true
    }

    if (showExitDialog) {
        AlertDialog(
            onDismissRequest = { showExitDialog = false },
            title = { Text("Keluar dari Pembayaran?", fontWeight = FontWeight.Bold) },
            text  = { Text("Pembayaran belum selesai. Anda tetap bisa melanjutkan pembayaran nanti dari halaman riwayat pesanan.") },
            confirmButton = {
                TextButton(onClick = {
                    showExitDialog = false
                    triggerFinish()
                }) {
                    Text("Ya, Keluar", color = Color.Red, fontWeight = FontWeight.Bold)
                }
            },
            dismissButton = {
                TextButton(onClick = { showExitDialog = false }) {
                    Text("Lanjut Bayar", color = SportGreen, fontWeight = FontWeight.Bold)
                }
            }
        )
    }

    Scaffold(
        topBar = {
            ShopTopAppBar(
                title = "Pembayaran Midtrans",
                onBack = { showExitDialog = true }
            )
        }
    ) { padding ->
        Box(modifier = Modifier.fillMaxSize().padding(padding)) {
            AndroidView(
                modifier = Modifier.fillMaxSize(),
                factory = { ctx ->
                    WebView(ctx).apply {
                        settings.javaScriptEnabled = true
                        settings.domStorageEnabled = true
                        settings.javaScriptCanOpenWindowsAutomatically = true
                        settings.setSupportMultipleWindows(true)
                        settings.allowContentAccess = true
                        settings.mixedContentMode = WebSettings.MIXED_CONTENT_ALWAYS_ALLOW
                        settings.cacheMode = WebSettings.LOAD_NO_CACHE

                        webChromeClient = object : WebChromeClient() {
                            override fun onProgressChanged(view: WebView?, newProgress: Int) {
                                super.onProgressChanged(view, newProgress)
                                if (newProgress >= 90) isLoading = false
                            }
                        }

                        webViewClient = object : WebViewClient() {
                            override fun onPageStarted(view: WebView?, url: String?, favicon: Bitmap?) {
                                super.onPageStarted(view, url, favicon)
                                if (url != null && isFinishUrl(url)) {
                                    view?.stopLoading()
                                    triggerFinish()
                                }
                            }

                            override fun onPageFinished(view: WebView?, url: String?) {
                                super.onPageFinished(view, url)
                                isLoading = false
                                if (url != null && isFinishUrl(url)) {
                                    triggerFinish()
                                }
                            }

                            override fun shouldOverrideUrlLoading(
                                view: WebView,
                                request: WebResourceRequest
                            ): Boolean {
                                val url = request.url.toString()
                                return handleCustomUrl(view, url, ctx)
                            }

                            @Deprecated("Deprecated in Java")
                            override fun shouldOverrideUrlLoading(
                                view: WebView,
                                url: String
                            ): Boolean {
                                return handleCustomUrl(view, url, ctx)
                            }

                            private fun handleCustomUrl(
                                view: WebView,
                                url: String,
                                androidContext: android.content.Context
                            ): Boolean {
                                // 1. Deteksi URL finish → transaksi selesai
                                if (isFinishUrl(url)) {
                                    triggerFinish()
                                    return true
                                }

                                // 2. Tangani Intent scheme (seperti intent://...#Intent;scheme=gojek;...)
                                if (url.startsWith("intent://", ignoreCase = true) || url.startsWith("intent:", ignoreCase = true)) {
                                    return try {
                                        val intent = Intent.parseUri(url, Intent.URI_INTENT_SCHEME)
                                        if (intent != null) {
                                            val packageManager = androidContext.packageManager
                                            val info = packageManager.resolveActivity(intent, PackageManager.MATCH_DEFAULT_ONLY)
                                            if (info != null) {
                                                intent.flags = Intent.FLAG_ACTIVITY_NEW_TASK
                                                androidContext.startActivity(intent)
                                                return true
                                            }
                                            // Coba fallback URL jika ada
                                            val fallbackUrl = intent.getStringExtra("browser_fallback_url")
                                            if (!fallbackUrl.isNullOrBlank()) {
                                                view.loadUrl(fallbackUrl)
                                                return true
                                            }
                                            // Jika aplikasi e-wallet belum terpasang, buka Play Store
                                            val appPackage = intent.`package`
                                            if (!appPackage.isNullOrBlank()) {
                                                val marketIntent = Intent(Intent.ACTION_VIEW, Uri.parse("market://details?id=$appPackage"))
                                                marketIntent.flags = Intent.FLAG_ACTIVITY_NEW_TASK
                                                androidContext.startActivity(marketIntent)
                                                return true
                                            }
                                        }
                                        false
                                    } catch (_: Exception) {
                                        false
                                    }
                                }

                                // 3. Tangani deep link e-wallet / market langsung
                                val uri = Uri.parse(url)
                                val scheme = uri.scheme ?: ""
                                if (DEEP_LINK_SCHEMES.any { scheme.equals(it, ignoreCase = true) }) {
                                    return try {
                                        val intent = Intent(Intent.ACTION_VIEW, uri)
                                        intent.flags = Intent.FLAG_ACTIVITY_NEW_TASK
                                        androidContext.startActivity(intent)
                                        true
                                    } catch (_: Exception) {
                                        false
                                    }
                                }

                                // 4. URL HTTP / HTTPS standar tetap dimuat di dalam WebView
                                return false
                            }
                        }

                        loadUrl(com.example.sportshop.data.api.ApiClient.resolveUrl(redirectUrl))
                    }
                }
            )

            if (isLoading) {
                Box(
                    modifier = Modifier.fillMaxSize(),
                    contentAlignment = Alignment.Center
                ) {
                    Column(horizontalAlignment = Alignment.CenterHorizontally) {
                        CircularProgressIndicator(color = SportGreen)
                        Spacer(Modifier.height(12.dp))
                        Text("Memuat pembayaran Midtrans...", color = Color.Gray, fontSize = 13.sp)
                    }
                }
            }
        }
    }
}
