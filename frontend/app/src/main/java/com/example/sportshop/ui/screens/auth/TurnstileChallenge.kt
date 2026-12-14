package com.example.sportshop.ui.screens.auth

import android.annotation.SuppressLint
import android.graphics.Color as AndroidColor
import android.webkit.JavascriptInterface
import android.webkit.WebResourceRequest
import android.webkit.WebView
import android.webkit.WebViewClient
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.runtime.Composable
import androidx.compose.runtime.key
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import androidx.compose.ui.viewinterop.AndroidView
import org.json.JSONObject

@SuppressLint("SetJavaScriptEnabled")
@Composable
fun TurnstileChallenge(
    siteKey: String,
    hostname: String,
    action: String,
    refreshKey: Int,
    onTokenChanged: (String?) -> Unit,
    onError: () -> Unit,
    modifier: Modifier = Modifier
) {
    val validHostname = hostname.takeIf { it.matches(Regex("[A-Za-z0-9.-]+")) }
        ?: return

    key(refreshKey) {
        Box(modifier = modifier.fillMaxWidth().height(78.dp)) {
            AndroidView(
                modifier = Modifier.fillMaxSize(),
                factory = { context ->
                    WebView(context).apply {
                        setBackgroundColor(AndroidColor.TRANSPARENT)
                        settings.javaScriptEnabled = true
                        settings.domStorageEnabled = true
                        settings.allowFileAccess = false
                        settings.allowContentAccess = false
                        settings.javaScriptCanOpenWindowsAutomatically = false
                        settings.setSupportMultipleWindows(false)
                        webViewClient = object : WebViewClient() {
                            override fun shouldOverrideUrlLoading(
                                view: WebView,
                                request: WebResourceRequest
                            ): Boolean = request.isForMainFrame
                        }
                        addJavascriptInterface(object {
                            @JavascriptInterface
                            fun token(value: String) {
                                post { onTokenChanged(value) }
                            }

                            @JavascriptInterface
                            fun expired() {
                                post { onTokenChanged(null) }
                            }

                            @JavascriptInterface
                            fun failed() {
                                post { onError() }
                            }
                        }, "SportShopCaptcha")

                        val html = """
                            <!doctype html>
                            <html>
                            <head>
                                <meta name="viewport" content="width=device-width, initial-scale=1">
                                <style>
                                    html, body { margin: 0; padding: 0; background: transparent; overflow: hidden; }
                                    #widget { width: 100%; }
                                </style>
                                <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
                            </head>
                            <body>
                                <div id="widget"></div>
                                <script>
                                    function renderCaptcha() {
                                        if (!window.turnstile) {
                                            window.setTimeout(renderCaptcha, 100);
                                            return;
                                        }
                                        window.turnstile.render('#widget', {
                                            sitekey: ${JSONObject.quote(siteKey)},
                                            action: ${JSONObject.quote(action)},
                                            size: 'flexible',
                                            callback: function (token) { SportShopCaptcha.token(token); },
                                            'expired-callback': function () { SportShopCaptcha.expired(); },
                                            'error-callback': function () { SportShopCaptcha.failed(); }
                                        });
                                    }
                                    window.addEventListener('load', renderCaptcha);
                                </script>
                            </body>
                            </html>
                        """.trimIndent()
                        loadDataWithBaseURL("https://$validHostname/", html, "text/html", "UTF-8", null)
                    }
                },
                update = {},
                onRelease = {
                    it.stopLoading()
                    it.destroy()
                }
            )
        }
    }
}
