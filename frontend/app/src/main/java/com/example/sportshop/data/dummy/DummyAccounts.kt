package com.example.sportshop.data.dummy

import com.example.sportshop.data.model.UserModel

data class DummyAccount(
    val id: Int,
    val username: String,
    val email: String,
    val password: String,
    val name: String,
    val role: String, // "USER" atau "ADMIN"
    val phone: String? = "081234567890",
    val avatar: String? = null
) {
    fun toUserModel(): UserModel = UserModel(
        id = id,
        name = name,
        email = email,
        phone = phone,
        role = role,
        avatar = avatar,
        ordersCount = if (username == "sheva") 2 else 0,
        wishlistCount = if (username == "sheva") 3 else 0
    )
}

object DummyAccounts {

    val accounts: List<DummyAccount> = listOf(
        // Akun 1 - Pengguna
        DummyAccount(
            id = 1,
            username = "sheva",
            email = "sheva@sportshop.test",
            password = "Sheva123!",
            name = "Sheva",
            role = "USER",
            phone = "081298765432"
        ),
        // Akun 2 - Admin demonstrasi
        DummyAccount(
            id = 2,
            username = "admin",
            email = "admin@sportshop.test",
            password = "Admin123!",
            name = "Administrator",
            role = "ADMIN",
            phone = "081122334455"
        )
    )

    /**
     * Memverifikasi kredensial login berdasarkan username ATAU email.
     */
    fun authenticate(usernameOrEmail: String, password: String): DummyAccount? {
        val trimmed = usernameOrEmail.trim()
        return accounts.find { account ->
            (account.username.equals(trimmed, ignoreCase = true) ||
             account.email.equals(trimmed, ignoreCase = true)) &&
             account.password == password
        }
    }
}
