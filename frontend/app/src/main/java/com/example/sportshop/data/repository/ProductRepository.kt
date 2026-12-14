package com.example.sportshop.data.repository

import com.example.sportshop.data.api.ApiClient
import com.example.sportshop.data.model.CategoryModel
import com.example.sportshop.data.model.ProductListResponse
import com.example.sportshop.data.model.ProductModel
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext

class ProductRepository {

    private val api get() = ApiClient.service

    suspend fun getProducts(
        page: Int = 1,
        perPage: Int = 12,
        categoryId: Int? = null,
        categorySlug: String? = null,
        brand: String? = null,
        minPrice: Long? = null,
        maxPrice: Long? = null,
        sort: String? = null,
        query: String? = null,
        fieldType: String? = null
    ): Result<ProductListResponse> = withContext(Dispatchers.IO) {
        try {
            val response = api.getProducts(
                page = page,
                perPage = perPage,
                categoryId = categoryId,
                categorySlug = categorySlug,
                brand = brand,
                minPrice = minPrice,
                maxPrice = maxPrice,
                sort = sort,
                query = query,
                fieldType = fieldType
            )
            if (response.isSuccessful && response.body() != null) {
                return@withContext Result.Success(response.body()!!)
            }
            return@withContext Result.Error("Gagal memuat katalog produk dari server (HTTP ${response.code()}).")
        } catch (exception: Exception) {
            return@withContext Result.Error("Koneksi katalog gagal: ${exception.localizedMessage ?: "periksa koneksi server."}")
        }
    }

    suspend fun getProduct(id: Int): Result<ProductModel> = withContext(Dispatchers.IO) {
        try {
            val response = api.getProduct(id)
            if (response.isSuccessful && response.body() != null) {
                return@withContext Result.Success(response.body()!!.data)
            }
            if (response.code() == 404) {
                return@withContext Result.Error("Produk tidak ditemukan.")
            }
            return@withContext Result.Error("Gagal memuat detail produk dari server (HTTP ${response.code()}).")
        } catch (exception: Exception) {
            return@withContext Result.Error("Koneksi katalog gagal: ${exception.localizedMessage ?: "periksa koneksi server."}")
        }
    }

    suspend fun getFeatured(): Result<ProductListResponse> = withContext(Dispatchers.IO) {
        try {
            val response = api.getFeaturedProducts()
            if (response.isSuccessful && response.body() != null) {
                return@withContext Result.Success(response.body()!!)
            }
            return@withContext Result.Error("Gagal memuat produk unggulan dari server (HTTP ${response.code()}).")
        } catch (exception: Exception) {
            return@withContext Result.Error("Koneksi katalog gagal: ${exception.localizedMessage ?: "periksa koneksi server."}")
        }
    }

    suspend fun getNewArrivals(): Result<ProductListResponse> = withContext(Dispatchers.IO) {
        try {
            val response = api.getNewArrivals()
            if (response.isSuccessful && response.body() != null) {
                return@withContext Result.Success(response.body()!!)
            }
            return@withContext Result.Error("Gagal memuat produk terbaru dari server (HTTP ${response.code()}).")
        } catch (exception: Exception) {
            return@withContext Result.Error("Koneksi katalog gagal: ${exception.localizedMessage ?: "periksa koneksi server."}")
        }
    }

    suspend fun getOnSale(): Result<ProductListResponse> = withContext(Dispatchers.IO) {
        try {
            val response = api.getOnSaleProducts()
            if (response.isSuccessful && response.body() != null) {
                return@withContext Result.Success(response.body()!!)
            }
            return@withContext Result.Error("Gagal memuat produk promo dari server (HTTP ${response.code()}).")
        } catch (exception: Exception) {
            return@withContext Result.Error("Koneksi katalog gagal: ${exception.localizedMessage ?: "periksa koneksi server."}")
        }
    }

    suspend fun search(query: String, page: Int = 1): Result<ProductListResponse> {
        return getProducts(page = page, query = query)
    }

    suspend fun getCategories(): Result<List<CategoryModel>> = withContext(Dispatchers.IO) {
        try {
            val response = api.getCategories()
            if (response.isSuccessful && response.body() != null) {
                return@withContext Result.Success(response.body()!!.data)
            }
            return@withContext Result.Error("Gagal memuat kategori dari server (HTTP ${response.code()}).")
        } catch (exception: Exception) {
            return@withContext Result.Error("Koneksi katalog gagal: ${exception.localizedMessage ?: "periksa koneksi server."}")
        }
    }
}
