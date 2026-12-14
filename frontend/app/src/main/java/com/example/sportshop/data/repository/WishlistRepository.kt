package com.example.sportshop.data.repository

import com.example.sportshop.data.api.ApiClient
import com.example.sportshop.data.model.WishlistResponse
import com.example.sportshop.data.model.WishlistToggleResponse
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext

class WishlistRepository {

    private val api get() = ApiClient.service

    suspend fun getWishlist(): Result<WishlistResponse> = withContext(Dispatchers.IO) {
        try {
            val res = api.getWishlist()
            if (res.isSuccessful && res.body() != null) {
                Result.Success(res.body()!!)
            } else {
                Result.Error("Gagal memuat wishlist.")
            }
        } catch (e: Exception) {
            Result.Error(e.message ?: "Kesalahan koneksi saat memuat wishlist.")
        }
    }

    suspend fun toggle(productId: Int): Result<WishlistToggleResponse> = withContext(Dispatchers.IO) {
        try {
            val res = api.toggleWishlist(mapOf("product_id" to productId))
            if (res.isSuccessful && res.body() != null) {
                Result.Success(res.body()!!)
            } else {
                Result.Error("Gagal mengubah status wishlist.")
            }
        } catch (e: Exception) {
            Result.Error(e.message ?: "Kesalahan koneksi.")
        }
    }

    suspend fun remove(productId: Int): Result<Unit> = withContext(Dispatchers.IO) {
        try {
            val res = api.removeFromWishlist(productId)
            if (res.isSuccessful) {
                Result.Success(Unit)
            } else {
                Result.Error("Gagal menghapus dari wishlist.")
            }
        } catch (e: Exception) {
            Result.Error(e.message ?: "Kesalahan koneksi.")
        }
    }
}
