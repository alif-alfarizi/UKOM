package com.example.sportshop.ui.screens.payment

import android.annotation.SuppressLint
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.graphics.Bitmap
import android.net.Uri
import android.webkit.WebChromeClient
import android.webkit.WebResourceRequest
import android.webkit.WebSettings
import android.webkit.WebView
import android.webkit.WebViewClient
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Close
import androidx.compose.material.icons.filled.Lock
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.compose.ui.viewinterop.AndroidView
import androidx.compose.ui.window.Dialog
import androidx.compose.ui.window.DialogProperties
import com.example.sportshop.ui.theme.SportGreen

// Skema deep-link e-wallet & perbankan yang harus dibuka di aplikasi luar
private val POPUP_DEEP_LINK_SCHEMES = listOf(
    "gojek", "shopeepay", "ovo", "dana", "linkaja", "kredivo",
    "akulaku", "mandiri", "bca", "bri", "bni", "cimb", "market"
)

private fun isFinishPaymentUrl(url: String): Boolean {
    val lower = url.lowercase()
    return lower.contains("/payment/finish") ||
        lower.contains("status_code=200") ||
        lower.contains("status_code=201") ||
        lower.contains("transaction_status=settlement") ||
        lower.contains("transaction_status=capture")
}

@SuppressLint("SetJavaScriptEnabled")
@Composable
fun MidtransPaymentPopupDialog(
    redirectUrl: String,
    orderId: Int,
    onDismiss: () -> Unit,
    onFinished: (orderId: Int) -> Unit
) {
    val context = LocalContext.current
    var isLoading by remember { mutableStateOf(true) }
    var webProgress by remember { mutableIntStateOf(0) }
    var hasFinished by remember { mutableStateOf(false) }

    fun triggerFinish() {
        if (!hasFinished) {
            hasFinished = true
            onFinished(orderId)
        }
    }

    Dialog(
        onDismissRequest = onDismiss,
        properties = DialogProperties(
            usePlatformDefaultWidth = false,
            dismissOnBackPress = true,
            dismissOnClickOutside = false
        )
    ) {
        Card(
            modifier = Modifier
                .fillMaxWidth(0.95f)
                .fillMaxHeight(0.92f)
                .padding(vertical = 12.dp),
            shape = RoundedCornerShape(24.dp),
            colors = CardDefaults.cardColors(containerColor = Color.White),
            elevation = CardDefaults.cardElevation(defaultElevation = 12.dp)
        ) {
            Column(modifier = Modifier.fillMaxSize()) {
                // Header Pop-up Midtrans
                Surface(
                    color = Color(0xFF0F172A),
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(horizontal = 16.dp, vertical = 14.dp),
                        horizontalArrangement = Arrangement.SpaceBetween,
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            Surface(
                                color = Color(0xFF0284C7),
                                shape = RoundedCornerShape(6.dp)
                            ) {
                                Text(
                                    text = "MIDTRANS",
                                    color = Color.White,
                                    fontWeight = FontWeight.Black,
                                    fontSize = 11.sp,
                                    modifier = Modifier.padding(horizontal = 6.dp, vertical = 2.dp)
                                )
                            }
                            Spacer(Modifier.width(8.dp))
                            Column {
                                Text(
                                    text = "Pembayaran Midtrans Snap",
                                    color = Color.White,
                                    fontWeight = FontWeight.Bold,
                                    fontSize = 13.sp
                                )
                                Row(verticalAlignment = Alignment.CenterVertically) {
                                    Icon(
                                        imageVector = Icons.Default.Lock,
                                        contentDescription = null,
                                        tint = Color(0xFF38BDF8),
                                        modifier = Modifier.size(10.dp)
                                    )
                                    Spacer(Modifier.width(3.dp))
                                    Text(
                                        text = "Enkripsi Aman 256-bit",
                                        color = Color(0xFF94A3B8),
                                        fontSize = 10.sp
                                    )
                                }
                            }
                        }

                        IconButton(
                            onClick = onDismiss,
                            modifier = Modifier.size(32.dp)
                        ) {
                            Icon(
                                imageVector = Icons.Default.Close,
                                contentDescription = "Tutup",
                                tint = Color.White,
                                modifier = Modifier.size(18.dp)
                            )
                        }
                    }
                }

                // Progress Bar Loading
                if (isLoading) {
                    LinearProgressIndicator(
                        progress = { webProgress / 100f },
                        modifier = Modifier.fillMaxWidth(),
                        color = SportGreen,
                        trackColor = Color(0xFFE2E8F0)
                    )
                }

                // Area WebView Pop-up
                Box(
                    modifier = Modifier
                        .fillMaxWidth()
                        .weight(1f)
                        .background(Color(0xFFF8FAFC))
                ) {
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
                                        webProgress = newProgress
                                        if (newProgress >= 90) isLoading = false
                                    }
                                }

                                webViewClient = object : WebViewClient() {
                                    override fun onPageStarted(view: WebView?, url: String?, favicon: Bitmap?) {
                                        super.onPageStarted(view, url, favicon)
                                        isLoading = true
                                        if (url != null && isFinishPaymentUrl(url)) {
                                            view?.stopLoading()
                                            triggerFinish()
                                        }
                                    }

                                    override fun onPageFinished(view: WebView?, url: String?) {
                                        super.onPageFinished(view, url)
                                        isLoading = false
                                        if (url != null && isFinishPaymentUrl(url)) {
                                            triggerFinish()
                                        }
                                    }

                                    override fun shouldOverrideUrlLoading(
                                        view: WebView,
                                        request: WebResourceRequest
                                    ): Boolean {
                                        val url = request.url.toString()
                                        return handleDeepLink(view, url, ctx)
                                    }

                                    @Deprecated("Deprecated in Java")
                                    override fun shouldOverrideUrlLoading(view: WebView, url: String): Boolean {
                                        return handleDeepLink(view, url, ctx)
                                    }

                                    private fun handleDeepLink(view: WebView, url: String, androidContext: Context): Boolean {
                                        if (isFinishPaymentUrl(url)) {
                                            triggerFinish()
                                            return true
                                        }

                                        // Tangani Intent scheme
                                        if (url.startsWith("intent://", ignoreCase = true) || url.startsWith("intent:", ignoreCase = true)) {
                                            return try {
                                                val intent = Intent.parseUri(url, Intent.URI_INTENT_SCHEME)
                                                if (intent != null) {
                                                    val pm = androidContext.packageManager
                                                    val info = pm.resolveActivity(intent, PackageManager.MATCH_DEFAULT_ONLY)
                                                    if (info != null) {
                                                        intent.flags = Intent.FLAG_ACTIVITY_NEW_TASK
                                                        androidContext.startActivity(intent)
                                                        return true
                                                    }
                                                    val fallback = intent.getStringExtra("browser_fallback_url")
                                                    if (!fallback.isNullOrBlank()) {
                                                        view.loadUrl(fallback)
                                                        return true
                                                    }
                                                    val pkg = intent.`package`
                                                    if (!pkg.isNullOrBlank()) {
                                                        val mIntent = Intent(Intent.ACTION_VIEW, Uri.parse("market://details?id=$pkg")).apply {
                                                            flags = Intent.FLAG_ACTIVITY_NEW_TASK
                                                        }
                                                        androidContext.startActivity(mIntent)
                                                        return true
                                                    }
                                                }
                                                false
                                            } catch (_: Exception) {
                                                false
                                            }
                                        }

                                        // Tangani deep-link e-wallet
                                        val uri = Uri.parse(url)
                                        val scheme = uri.scheme ?: ""
                                        if (POPUP_DEEP_LINK_SCHEMES.any { scheme.equals(it, ignoreCase = true) }) {
                                            return try {
                                                val intent = Intent(Intent.ACTION_VIEW, uri).apply {
                                                    flags = Intent.FLAG_ACTIVITY_NEW_TASK
                                                }
                                                androidContext.startActivity(intent)
                                                true
                                            } catch (_: Exception) {
                                                false
                                            }
                                        }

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
                                Text(
                                    text = "Memuat Pop-up Pemilihan Pembayaran...",
                                    fontSize = 12.sp,
                                    color = Color.Gray,
                                    fontWeight = FontWeight.Medium
                                )
                            }
                        }
                    }
                }
            }
        }
    }
}
