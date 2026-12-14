package com.example.sportshop.data.api

import android.os.Build
import com.example.sportshop.BuildConfig
import okhttp3.Interceptor
import okhttp3.OkHttpClient
import okhttp3.logging.HttpLoggingInterceptor
import retrofit2.Retrofit
import retrofit2.converter.gson.GsonConverterFactory
import java.util.concurrent.TimeUnit

object ApiClient {

    fun isRunningOnEmulator(): Boolean {
        val fingerprint = Build.FINGERPRINT ?: ""
        val model = Build.MODEL ?: ""
        val manufacturer = Build.MANUFACTURER ?: ""
        val brand = Build.BRAND ?: ""
        val device = Build.DEVICE ?: ""
        val product = Build.PRODUCT ?: ""
        val hardware = Build.HARDWARE ?: ""

        return fingerprint.startsWith("generic") ||
            fingerprint.startsWith("unknown") ||
            model.contains("google_sdk", ignoreCase = true) ||
            model.contains("Emulator", ignoreCase = true) ||
            model.contains("Android SDK", ignoreCase = true) ||
            manufacturer.contains("Genymotion", ignoreCase = true) ||
            (brand.startsWith("generic") && device.startsWith("generic")) ||
            product.contains("sdk", ignoreCase = true) ||
            hardware.contains("goldfish", ignoreCase = true) ||
            hardware.contains("ranchu", ignoreCase = true)
    }

    private fun getInitialBaseUrl(): String {
        val configuredUrl = BuildConfig.BASE_URL
        val configuredHost = java.net.URI.create(configuredUrl).host
        return if (isRunningOnEmulator() && configuredHost == BuildConfig.HOST_IP) {
            BuildConfig.EMULATOR_BASE_URL
        } else {
            configuredUrl
        }
    }

    @Volatile
    var baseUrl: String = getInitialBaseUrl()
        private set

    val BASE_URL: String get() = baseUrl

    private fun isLocalHost(host: String?): Boolean =
        host != null && host in setOf("10.0.2.2", "127.0.0.1", "localhost", BuildConfig.HOST_IP)

    fun isUsingLocalBaseUrl(): Boolean =
        isLocalHost(java.net.URI.create(baseUrl).host)

    fun resolveUrl(url: String?): String {
        if (url.isNullOrBlank()) return ""
        val source = try {
            java.net.URI.create(url)
        } catch (_: IllegalArgumentException) {
            return url
        }
        if (!isLocalHost(source.host)) return url

        val base = java.net.URI.create(baseUrl)
        val remoteBase = !isLocalHost(base.host)
        val targetHost = if (remoteBase) {
            base.host
        } else if (isRunningOnEmulator()) {
            "10.0.2.2"
        } else {
            BuildConfig.HOST_IP
        }
        val targetScheme = if (remoteBase) base.scheme else source.scheme
        val targetPort = if (remoteBase) base.port else source.port

        return java.net.URI(
            targetScheme,
            source.userInfo,
            targetHost,
            targetPort,
            source.path,
            source.query,
            source.fragment
        ).toString()
    }

    fun resolveStorageUrl(path: String?): String {
        if (path.isNullOrBlank()) return ""
        if (path.startsWith("http://") || path.startsWith("https://")) {
            return resolveUrl(path)
        }

        val normalizedPath = path.trimStart('/')
        val storagePath = if (normalizedPath.startsWith("storage/")) {
            "/$normalizedPath"
        } else {
            "/storage/$normalizedPath"
        }
        val fullUrl = java.net.URI.create(baseUrl).resolve(storagePath).toString()
        return resolveUrl(fullUrl)
    }

    private var tokenProvider: (() -> String?)? = null
    private var onUnauthorized: (() -> Unit)? = null

    @Volatile
    private var serviceInstance: ApiService? = null

    val service: ApiService
        get() = serviceInstance ?: synchronized(this) {
            serviceInstance ?: buildService().also { serviceInstance = it }
        }

    fun setBaseUrl(url: String) {
        val sanitized = if (url.endsWith("/")) url else "$url/"
        if (baseUrl != sanitized) {
            baseUrl = sanitized
            synchronized(this) {
                serviceInstance = buildService()
            }
        }
    }

    fun init(provider: () -> String?, onUnauthorizedCallback: (() -> Unit)? = null) {
        tokenProvider = provider
        onUnauthorized = onUnauthorizedCallback
    }

    private val authInterceptor = Interceptor { chain ->
        val token = tokenProvider?.invoke()
        val requestBuilder = chain.request().newBuilder()
            .addHeader("Accept", "application/json")

        if (!token.isNullOrBlank()) {
            requestBuilder.addHeader("Authorization", "Bearer $token")
        }

        val response = chain.proceed(requestBuilder.build())

        if (response.code == 401) {
            val path = chain.request().url.encodedPath
            if (!path.endsWith("/login") && !path.endsWith("/register")) {
                onUnauthorized?.invoke()
            }
        }

        response
    }

    private val loggingInterceptor = HttpLoggingInterceptor().apply {
        level = HttpLoggingInterceptor.Level.BODY
    }

    private val failoverInterceptor = Interceptor { chain ->
        val originalRequest = chain.request()
        try {
            chain.proceed(originalRequest)
        } catch (e: java.io.IOException) {
            val originalHttpUrl = originalRequest.url
            val originalHost = originalHttpUrl.host
            if (!isLocalHost(originalHost)) throw e

            val candidates = (
                if (isRunningOnEmulator()) {
                    listOf("10.0.2.2", BuildConfig.HOST_IP)
                } else {
                    listOf(BuildConfig.HOST_IP)
                }
            ).filter { it.isNotBlank() && it != originalHost }

            for (candidate in candidates) {
                val newUrl = originalHttpUrl.newBuilder().host(candidate).build()
                val retryRequest = originalRequest.newBuilder().url(newUrl).build()
                try {
                    val response = chain.proceed(retryRequest)
                    setBaseUrl(baseUrl.replace(originalHost, candidate))
                    return@Interceptor response
                } catch (_: Exception) {
                    // Coba kandidat berikutnya
                }
            }
            throw e
        }
    }

    private val okHttpClient = OkHttpClient.Builder()
        .addInterceptor(authInterceptor)
        .addInterceptor(failoverInterceptor)
        .addInterceptor(loggingInterceptor)
        .connectTimeout(15, TimeUnit.SECONDS)
        .readTimeout(15, TimeUnit.SECONDS)
        .build()

    private fun buildService(): ApiService {
        return Retrofit.Builder()
            .baseUrl(baseUrl)
            .client(okHttpClient)
            .addConverterFactory(GsonConverterFactory.create())
            .build()
            .create(ApiService::class.java)
    }
}
