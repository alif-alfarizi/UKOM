package com.example.sportshop.data.repository

import com.example.sportshop.data.api.ApiClient
import com.example.sportshop.data.model.AddressModel
import com.example.sportshop.data.model.AddressRequest
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext

class AddressRepository {

    private val api get() = ApiClient.service

    private suspend fun <T> safeCall(block: suspend () -> T): Result<T> =
        withContext(Dispatchers.IO) {
            try {
                Result.Success(block())
            } catch (e: Exception) {
                Result.Error(e.message ?: "Terjadi kesalahan jaringan")
            }
        }

    suspend fun getAddresses(): Result<List<AddressModel>> = safeCall {
        val res = api.getAddresses()
        if (res.isSuccessful) {
            res.body() ?: emptyList()
        } else {
            throw Exception("Gagal memuat daftar alamat.")
        }
    }

    suspend fun createAddress(request: AddressRequest): Result<AddressModel> = safeCall {
        val res = api.createAddress(request)
        if (res.isSuccessful) {
            res.body() ?: throw Exception("Respons server kosong.")
        } else {
            throw Exception("Gagal menyimpan alamat baru.")
        }
    }

    suspend fun updateAddress(id: Int, request: AddressRequest): Result<AddressModel> = safeCall {
        val res = api.updateAddress(id, request)
        if (res.isSuccessful) {
            res.body() ?: throw Exception("Respons server kosong.")
        } else {
            throw Exception("Gagal memperbarui alamat.")
        }
    }

    suspend fun deleteAddress(id: Int): Result<Unit> = safeCall {
        val res = api.deleteAddress(id)
        if (res.isSuccessful) Unit
        else throw Exception("Gagal menghapus alamat.")
    }

    suspend fun setDefault(id: Int): Result<Unit> = safeCall {
        val res = api.setDefaultAddress(id)
        if (res.isSuccessful) Unit
        else throw Exception("Gagal menetapkan alamat utama.")
    }
}
