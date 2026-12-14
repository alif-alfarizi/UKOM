package com.example.sportshop.data.repository

import com.example.sportshop.data.api.ApiClient
import com.example.sportshop.data.local.TokenManager
import com.example.sportshop.data.model.AuthResponse
import com.example.sportshop.data.model.ConfirmPasswordResetRequest
import com.example.sportshop.data.model.GoogleSignInRequest
import com.example.sportshop.data.model.LoginRequest
import com.example.sportshop.data.model.PasswordResetRequest
import com.example.sportshop.data.model.ProfileImageUpload
import com.example.sportshop.data.model.RegistrationOtpResponse
import com.example.sportshop.data.model.ResendRegistrationOtpRequest
import com.example.sportshop.data.model.RegisterRequest
import com.example.sportshop.data.model.TurnstileConfigResponse
import com.example.sportshop.data.model.UserModel
import com.example.sportshop.data.model.VerifyRegistrationOtpRequest
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.withContext
import okhttp3.MediaType.Companion.toMediaType
import okhttp3.MediaType.Companion.toMediaTypeOrNull
import okhttp3.MultipartBody
import okhttp3.RequestBody.Companion.toRequestBody
import org.json.JSONObject

sealed class Result<out T> {
    data class Success<T>(val data: T) : Result<T>()
    data class Error(val message: String) : Result<Nothing>()
}

class AuthRepository(private val tokenManager: TokenManager) {

    private val api get() = ApiClient.service

    suspend fun getTurnstileConfig(): Result<TurnstileConfigResponse> = withContext(Dispatchers.IO) {
        try {
            val response = api.getTurnstileConfig()
            if (response.isSuccessful && response.body() != null) {
                Result.Success(response.body()!!)
            } else {
                val error = response.errorBody()?.string().orEmpty()
                Result.Error(parseErrorMessage(error, "Verifikasi keamanan belum tersedia."))
            }
        } catch (e: Exception) {
            Result.Error(e.message ?: "Tidak dapat memuat verifikasi keamanan.")
        }
    }

    suspend fun requestPasswordReset(email: String, turnstileToken: String): Result<String> =
        withContext(Dispatchers.IO) {
            try {
                val response = api.requestPasswordReset(PasswordResetRequest(email, turnstileToken))
                if (response.isSuccessful && response.body() != null) {
                    Result.Success(response.body()!!.message)
                } else {
                    val error = response.errorBody()?.string().orEmpty()
                    Result.Error(parseErrorMessage(error, "Permintaan reset password gagal."))
                }
            } catch (e: Exception) {
                Result.Error(e.message ?: "Tidak dapat menghubungi server.")
            }
        }

    suspend fun resetPassword(
        email: String,
        code: String,
        password: String,
        passwordConfirmation: String
    ): Result<String> = withContext(Dispatchers.IO) {
        try {
            val response = api.confirmPasswordReset(
                ConfirmPasswordResetRequest(email, code, password, passwordConfirmation)
            )
            if (response.isSuccessful && response.body() != null) {
                Result.Success(response.body()!!.message)
            } else {
                val error = response.errorBody()?.string().orEmpty()
                Result.Error(parseErrorMessage(error, "Password gagal diubah."))
            }
        } catch (e: Exception) {
            Result.Error(e.message ?: "Tidak dapat menghubungi server.")
        }
    }

    suspend fun login(usernameOrEmail: String, password: String, turnstileToken: String): Result<AuthResponse> =
        withContext(Dispatchers.IO) {
            try {
                val response = api.login(
                    LoginRequest(
                        email = usernameOrEmail,
                        password = password,
                        turnstileToken = turnstileToken
                    )
                )
                if (response.isSuccessful && response.body() != null) {
                    val authData = response.body()!!
                    saveAuthData(authData)
                    Result.Success(authData)
                } else {
                    val err = response.errorBody()?.string() ?: "Kredensial tidak valid"
                    Result.Error(parseErrorMessage(err, "Username/email atau password salah."))
                }
            } catch (e: Exception) {
                Result.Error(e.message ?: "Tidak dapat terhubung ke server.")
            }
        }

    suspend fun loginWithGoogle(idToken: String, turnstileToken: String): Result<AuthResponse> = withContext(Dispatchers.IO) {
        try {
            val response = api.googleLogin(GoogleSignInRequest(idToken, turnstileToken))
            if (response.isSuccessful && response.body() != null) {
                val authData = response.body()!!
                saveAuthData(authData)
                Result.Success(authData)
            } else {
                val error = response.errorBody()?.string().orEmpty()
                Result.Error(parseErrorMessage(error, "Google Sign-In gagal. Coba lagi."))
            }
        } catch (e: Exception) {
            Result.Error(e.message ?: "Tidak dapat menghubungi server untuk Google Sign-In.")
        }
    }

    suspend fun register(
        name: String, email: String, password: String,
        passwordConfirmation: String, phone: String?, turnstileToken: String
    ): Result<RegistrationOtpResponse> = withContext(Dispatchers.IO) {
        if (password != passwordConfirmation) {
            return@withContext Result.Error("Konfirmasi password tidak cocok!")
        }
        try {
            val req = RegisterRequest(
                name = name,
                email = email,
                password = password,
                passwordConfirmation = passwordConfirmation,
                turnstileToken = turnstileToken,
                phone = phone
            )
            val response = api.register(req)
            if (response.isSuccessful && response.body() != null) {
                Result.Success(response.body()!!)
            } else {
                val err = response.errorBody()?.string() ?: "Gagal melakukan pendaftaran"
                Result.Error(parseErrorMessage(err, "Pendaftaran gagal. Periksa kembali data Anda."))
            }
        } catch (e: Exception) {
            Result.Error(e.message ?: "Tidak dapat terhubung ke server.")
        }
    }

    suspend fun verifyRegistrationOtp(email: String, code: String): Result<AuthResponse> =
        withContext(Dispatchers.IO) {
            try {
                val response = api.verifyRegistrationOtp(VerifyRegistrationOtpRequest(email, code))
                if (response.isSuccessful && response.body() != null) {
                    val authData = response.body()!!
                    saveAuthData(authData)
                    Result.Success(authData)
                } else {
                    val err = response.errorBody()?.string() ?: "Verifikasi OTP gagal"
                    Result.Error(parseErrorMessage(err, "Kode OTP tidak valid."))
                }
            } catch (e: Exception) {
                Result.Error(e.message ?: "Tidak dapat terhubung ke server.")
            }
        }

    suspend fun resendRegistrationOtp(email: String): Result<RegistrationOtpResponse> =
        withContext(Dispatchers.IO) {
            try {
                val response = api.resendRegistrationOtp(ResendRegistrationOtpRequest(email))
                if (response.isSuccessful && response.body() != null) {
                    Result.Success(response.body()!!)
                } else {
                    val err = response.errorBody()?.string() ?: "Gagal mengirim ulang kode OTP"
                    Result.Error(parseErrorMessage(err, "Kode OTP tidak dapat dikirim ulang."))
                }
            } catch (e: Exception) {
                Result.Error(e.message ?: "Tidak dapat terhubung ke server.")
            }
        }

    private suspend fun saveAuthData(authData: AuthResponse) {
        tokenManager.saveToken(authData.token)
        tokenManager.saveUser(
            id = authData.user.id,
            name = authData.user.name,
            email = authData.user.email,
            role = authData.user.role
        )
    }

    suspend fun logout(): Result<Unit> = withContext(Dispatchers.IO) {
        try {
            api.logout()
        } catch (_: Exception) {
            // Abaikan kesalahan jaringan saat logout
        } finally {
            tokenManager.clearAll()
        }
        Result.Success(Unit)
    }

    suspend fun getProfile(): Result<UserModel> = withContext(Dispatchers.IO) {
        try {
            val response = api.getProfile()
            if (response.isSuccessful && response.body() != null) {
                val user = response.body()!!
                tokenManager.saveUser(user.id, user.name, user.email, user.role)
                Result.Success(user)
            } else {
                fallbackLocalProfile()
            }
        } catch (_: Exception) {
            fallbackLocalProfile()
        }
    }

    suspend fun updateProfile(
        name: String,
        phone: String,
        avatar: ProfileImageUpload? = null
    ): Result<UserModel> = withContext(Dispatchers.IO) {
        try {
            val response = if (avatar == null) {
                api.updateProfile(mapOf("name" to name, "phone" to phone))
            } else {
                val mediaType = avatar.mimeType.toMediaTypeOrNull()
                    ?: return@withContext Result.Error("Format foto profil tidak didukung.")
                val extension = when (avatar.mimeType) {
                    "image/jpeg" -> "jpg"
                    else -> avatar.mimeType.substringAfter('/')
                }
                val imagePart = MultipartBody.Part.createFormData(
                    "avatar_file",
                    "profile-avatar.$extension",
                    avatar.bytes.toRequestBody(mediaType)
                )
                val textType = "text/plain; charset=utf-8".toMediaType()
                api.updateProfileWithAvatar(
                    method = "PUT".toRequestBody(textType),
                    name = name.toRequestBody(textType),
                    phone = phone.toRequestBody(textType),
                    avatarFile = imagePart
                )
            }
            if (response.isSuccessful && response.body() != null) {
                val user = response.body()!!
                tokenManager.saveUser(user.id, user.name, user.email, user.role)
                Result.Success(user)
            } else {
                val error = response.errorBody()?.string().orEmpty()
                Result.Error(parseErrorMessage(error, "Profil gagal diperbarui."))
            }
        } catch (e: Exception) {
            Result.Error(e.message ?: "Tidak dapat terhubung ke server.")
        }
    }

    suspend fun changePassword(currentPassword: String, newPassword: String): Result<String> =
        withContext(Dispatchers.IO) {
            try {
                val response = api.changePassword(
                    mapOf(
                        "current_password" to currentPassword,
                        "new_password" to newPassword
                    )
                )
                if (response.isSuccessful) {
                    val body = response.body()
                        ?: return@withContext Result.Error("Server tidak mengirim konfirmasi perubahan password.")
                    Result.Success(body.message)
                } else {
                    val error = response.errorBody()?.string().orEmpty()
                    Result.Error(parseErrorMessage(error, "Password gagal diperbarui."))
                }
            } catch (e: Exception) {
                Result.Error(e.message ?: "Tidak dapat terhubung ke server.")
            }
        }

    private suspend fun fallbackLocalProfile(): Result<UserModel> {
        val userName = tokenManager.userNameFlow.first() ?: "Pengguna"
        val userEmail = tokenManager.userEmailFlow.first() ?: ""
        val userRole = tokenManager.userRoleFlow.first() ?: "USER"
        return Result.Success(
            UserModel(
                id = 1,
                name = userName,
                email = userEmail,
                phone = null,
                role = userRole,
                avatar = null,
                ordersCount = 0,
                wishlistCount = 0
            )
        )
    }

    private fun parseErrorMessage(raw: String, fallback: String): String {
        return try {
            val json = JSONObject(raw)
            if (json.has("message")) {
                json.getString("message")
            } else {
                fallback
            }
        } catch (_: Exception) {
            fallback
        }
    }
}
