package com.example.sportshop

import com.example.sportshop.data.api.ApiService
import com.example.sportshop.data.model.ProductListResponse
import com.google.gson.Gson
import kotlinx.coroutines.runBlocking
import okhttp3.OkHttpClient
import org.junit.Test
import org.junit.Assert.*
import retrofit2.Retrofit
import retrofit2.converter.gson.GsonConverterFactory

class ExampleUnitTest {
    @Test
    fun addition_isCorrect() {
        assertEquals(4, 2 + 2)
    }

    @Test
    fun testProductApiDeserialization() = runBlocking {
        val retrofit = Retrofit.Builder()
            .baseUrl("http://127.0.0.1:8000/api/")
            .addConverterFactory(GsonConverterFactory.create())
            .build()

        val service = retrofit.create(ApiService::class.java)
        val response = service.getProducts()
        assertTrue("HTTP response should be successful", response.isSuccessful)
        val body = response.body()
        assertNotNull("Body should not be null", body)
        assertTrue("Products list should not be empty", body!!.data.isNotEmpty())

        val featuredRes = service.getFeaturedProducts()
        assertTrue("Featured HTTP response should be successful", featuredRes.isSuccessful)
        assertNotNull("Featured body should not be null", featuredRes.body())

        val categoriesRes = service.getCategories()
        assertTrue("Categories HTTP response should be successful", categoriesRes.isSuccessful)
        assertNotNull("Categories body should not be null", categoriesRes.body())
    }
}