package com.example.sportshop.data.repository

import com.example.sportshop.data.api.ApiClient
import com.example.sportshop.data.model.ShippingRateModel
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext

class ShippingRepository {

    private val api get() = ApiClient.service

    suspend fun getShippingRates(): Result<List<ShippingRateModel>> =
        withContext(Dispatchers.IO) {
            try {
                val res = api.getShippingRates()
                if (res.isSuccessful) {
                    Result.Success(res.body() ?: emptyList())
                } else {
                    Result.Error("Gagal mengambil tarif pengiriman.")
                }
            } catch (e: Exception) {
                Result.Error(e.message ?: "Terjadi kesalahan jaringan.")
            }
        }
}
