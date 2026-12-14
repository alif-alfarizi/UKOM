package com.example.sportshop.data.repository

import com.example.sportshop.data.api.ApiClient
import com.example.sportshop.data.model.*
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext

class OrderRepository {

    private val api get() = ApiClient.service

    private suspend fun <T> safeCall(block: suspend () -> T): Result<T> =
        withContext(Dispatchers.IO) {
            try {
                Result.Success(block())
            } catch (e: Exception) {
                Result.Error(e.message ?: "Terjadi kesalahan jaringan")
            }
        }

    suspend fun createOrder(request: CreateOrderRequest): Result<OrderModel> = safeCall {
        val response = api.createOrder(request)
        if (response.isSuccessful) {
            response.body()?.data ?: throw Exception("Respons kosong dari server")
        } else {
            val errorMsg = response.errorBody()?.string() ?: "Gagal membuat pesanan"
            throw Exception(parseErrorMessage(errorMsg))
        }
    }

    suspend fun requestPayment(orderId: Int): Result<PaymentResponse> = safeCall {
        val response = api.createPayment(orderId)
        if (response.isSuccessful) {
            response.body() ?: throw Exception("Respons pembayaran kosong")
        } else {
            val errorMsg = response.errorBody()?.string() ?: "Gagal membuat transaksi pembayaran"
            throw Exception(parseErrorMessage(errorMsg))
        }
    }

    suspend fun checkPaymentStatus(orderId: Int): Result<OrderModel> = safeCall {
        val response = api.checkPaymentStatus(orderId)
        if (response.isSuccessful) {
            val body = response.body()
            body?.order ?: throw Exception("Data pesanan tidak ditemukan")
        } else {
            val errorMsg = response.errorBody()?.string() ?: "Gagal memeriksa status pembayaran"
            throw Exception(parseErrorMessage(errorMsg))
        }
    }

    suspend fun getHistory(page: Int = 1, status: String? = null): Result<OrderListResponse> = safeCall {
        val response = api.getOrderHistory(page, status)
        if (response.isSuccessful) {
            response.body() ?: throw Exception("Respons kosong")
        } else {
            throw Exception("Gagal memuat riwayat pesanan")
        }
    }

    suspend fun getOrder(id: Int): Result<OrderModel> = safeCall {
        val response = api.getOrder(id)
        if (response.isSuccessful) {
            response.body()?.data ?: throw Exception("Pesanan tidak ditemukan")
        } else {
            throw Exception("Gagal memuat detail pesanan")
        }
    }

    suspend fun cancelOrder(id: Int): Result<Unit> = safeCall {
        val response = api.cancelOrder(id)
        if (response.isSuccessful) Unit
        else {
            val errorMsg = response.errorBody()?.string() ?: "Gagal membatalkan pesanan"
            throw Exception(parseErrorMessage(errorMsg))
        }
    }

    private fun parseErrorMessage(raw: String): String {
        return try {
            val json = org.json.JSONObject(raw)
            json.optString("message", raw)
        } catch (_: Exception) {
            raw.take(200)
        }
    }
}
