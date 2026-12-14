package com.example.sportshop.data.api

import com.example.sportshop.BuildConfig
import org.junit.After
import org.junit.Assert.assertEquals
import org.junit.Assert.assertFalse
import org.junit.Test

class ApiClientTest {

    private val originalBaseUrl = ApiClient.BASE_URL

    @After
    fun restoreBaseUrl() {
        ApiClient.setBaseUrl(originalBaseUrl)
    }

    @Test
    fun localImageUrlsAreRewrittenToTheConfiguredNgrokOrigin() {
        val ngrokBaseUrl = "https://dentist-unlovely-chatter.ngrok-free.dev/api/"
        ApiClient.setBaseUrl(ngrokBaseUrl)

        assertFalse(ApiClient.isUsingLocalBaseUrl())
        assertEquals(
            "https://dentist-unlovely-chatter.ngrok-free.dev/storage/products/shoe.jpg",
            ApiClient.resolveUrl("http://${BuildConfig.HOST_IP}:8000/storage/products/shoe.jpg")
        )
    }

    @Test
    fun remoteImageUrlsAreNotRewritten() {
        ApiClient.setBaseUrl("https://dentist-unlovely-chatter.ngrok-free.dev/api/")
        val imageUrl = "https://cdn.example.test/products/shoe.jpg"

        assertEquals(imageUrl, ApiClient.resolveUrl(imageUrl))
    }
}
