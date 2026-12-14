package com.example.sportshop.data.repository

import com.example.sportshop.data.api.ApiClient
import com.example.sportshop.data.model.AddToCartRequest
import com.example.sportshop.data.model.CartResponse
import com.example.sportshop.data.model.UpdateCartRequest
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import org.json.JSONObject

class CartRepository {

    private val api get() = ApiClient.service

    suspend fun getCart(): Result<CartResponse> = withContext(Dispatchers.IO) {
        try {
            val response = api.getCart()
            if (response.isSuccessful && response.body() != null) {
                Result.Success(response.body()!!)
            } else {
                val err = response.errorBody()?.string() ?: ""
                Result.Error(parseErrorMessage(err, "Gagal memuat keranjang belanja."))
            }
        } catch (e: Exception) {
            Result.Error(e.message ?: "Kesalahan koneksi saat memuat keranjang.")
        }
    }

    suspend fun addToCart(productId: Int, quantity: Int, size: String?): Result<CartResponse> = withContext(Dispatchers.IO) {
        try {
            val response = api.addToCart(
                AddToCartRequest(
                    productId = productId,
                    quantity = quantity,
                    size = size
                )
            )
            if (response.isSuccessful && response.body() != null) {
                Result.Success(response.body()!!)
            } else {
                val err = response.errorBody()?.string() ?: ""
                Result.Error(parseErrorMessage(err, "Gagal menambahkan produk ke keranjang."))
            }
        } catch (e: Exception) {
            Result.Error(e.message ?: "Kesalahan koneksi.")
        }
    }

    suspend fun updateItem(cartItemId: Int, quantity: Int): Result<CartResponse> = withContext(Dispatchers.IO) {
        try {
            val response = api.updateCartItem(cartItemId, UpdateCartRequest(quantity))
            if (response.isSuccessful && response.body() != null) {
                Result.Success(response.body()!!)
            } else {
                val err = response.errorBody()?.string() ?: ""
                Result.Error(parseErrorMessage(err, "Gagal memperbarui kuantitas."))
            }
        } catch (e: Exception) {
            Result.Error(e.message ?: "Kesalahan koneksi.")
        }
    }

    suspend fun removeItem(cartItemId: Int): Result<CartResponse> = withContext(Dispatchers.IO) {
        try {
            val response = api.removeCartItem(cartItemId)
            if (response.isSuccessful && response.body() != null) {
                Result.Success(response.body()!!)
            } else {
                val err = response.errorBody()?.string() ?: ""
                Result.Error(parseErrorMessage(err, "Gagal menghapus produk dari keranjang."))
            }
        } catch (e: Exception) {
            Result.Error(e.message ?: "Kesalahan koneksi.")
        }
    }

    suspend fun clearCart(): Result<Unit> = withContext(Dispatchers.IO) {
        try {
            api.clearCart()
            Result.Success(Unit)
        } catch (e: Exception) {
            Result.Error(e.message ?: "Gagal mengosongkan keranjang.")
        }
    }

    private fun parseErrorMessage(raw: String, fallback: String): String {
        return try {
            val json = JSONObject(raw)
            json.optString("message", fallback)
        } catch (_: Exception) {
            fallback
        }
    }
}
