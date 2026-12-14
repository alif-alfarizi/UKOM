package com.example.sportshop.ui.screens.auth

import androidx.activity.compose.BackHandler
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Email
import androidx.compose.material.icons.filled.Lock
import androidx.compose.material.icons.filled.Warning
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.example.sportshop.ui.theme.*
import com.example.sportshop.viewmodel.AuthViewModel
import com.example.sportshop.viewmodel.PasswordResetState
import kotlinx.coroutines.delay

@Composable
fun ForgotPasswordScreen(
    viewModel: AuthViewModel,
    onBack: () -> Unit
) {
    var email by remember { mutableStateOf("") }
    var code by remember { mutableStateOf("") }
    var password by remember { mutableStateOf("") }
    var passwordConfirmation by remember { mutableStateOf("") }
    var captchaToken by remember { mutableStateOf<String?>(null) }
    var captchaRefreshKey by remember { mutableIntStateOf(0) }
    var captchaWidgetError by remember { mutableStateOf(false) }
    var requestSent by remember { mutableStateOf(false) }
    var completed by remember { mutableStateOf(false) }
    var localError by remember { mutableStateOf<String?>(null) }
    var resendSeconds by remember { mutableIntStateOf(0) }

    val resetState by viewModel.passwordResetState.collectAsState()
    val turnstileConfig by viewModel.turnstileConfig.collectAsState()
    val siteKey = turnstileConfig.siteKey
    val hostname = turnstileConfig.hostname

    LaunchedEffect(Unit) { viewModel.loadTurnstileConfig() }
    BackHandler(onBack = onBack)

    LaunchedEffect(resetState) {
        when (val state = resetState) {
            is PasswordResetState.CodeSent -> {
                requestSent = true
                resendSeconds = 60
            }
            is PasswordResetState.Success -> completed = true
            else -> Unit
        }
    }

    LaunchedEffect(resendSeconds) {
        if (resendSeconds > 0) {
            delay(1_000)
            resendSeconds--
        }
    }

    Box(
        modifier = Modifier.fillMaxSize().background(SportSurface),
        contentAlignment = Alignment.Center
    ) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .widthIn(max = 480.dp)
                .verticalScroll(rememberScrollState())
                .padding(24.dp),
            horizontalAlignment = Alignment.CenterHorizontally
        ) {
            Row(modifier = Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
                IconButton(onClick = onBack) {
                    Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "Kembali", tint = SportInk)
                }
                Text(
                    "Lupa Password",
                    modifier = Modifier.weight(1f).padding(end = 48.dp),
                    color = SportInk,
                    fontSize = 21.sp,
                    fontWeight = FontWeight.ExtraBold,
                    textAlign = TextAlign.Center
                )
            }

            Spacer(Modifier.height(20.dp))

            Surface(
                shape = RoundedCornerShape(20.dp),
                color = SportGreenLight,
                modifier = Modifier.size(68.dp)
            ) {
                Box(contentAlignment = Alignment.Center) {
                    Icon(Icons.Default.Lock, contentDescription = null, tint = SportGreen, modifier = Modifier.size(30.dp))
                }
            }

            Spacer(Modifier.height(16.dp))
            Text(
                when {
                    completed -> "Password berhasil diubah"
                    requestSent -> "Periksa email Anda"
                    else -> "Atur ulang password"
                },
                color = SportInk,
                fontSize = 23.sp,
                fontWeight = FontWeight.ExtraBold,
                textAlign = TextAlign.Center
            )
            Text(
                when {
                    completed -> "Silakan masuk menggunakan password baru."
                    requestSent -> "Jika email terdaftar, kode reset telah dikirim ke $email."
                    else -> "Masukkan email akun Anda untuk menerima kode reset."
                },
                modifier = Modifier.padding(top = 6.dp),
                color = SportMuted,
                fontSize = 13.sp,
                lineHeight = 19.sp,
                textAlign = TextAlign.Center
            )

            Spacer(Modifier.height(24.dp))

            val errorMessage = localError ?: (resetState as? PasswordResetState.Error)?.message
            if (errorMessage != null) {
                Surface(
                    shape = RoundedCornerShape(12.dp),
                    color = SportErrorLight,
                    border = BorderStroke(1.dp, Color(0xFFFCA5A5)),
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Row(modifier = Modifier.padding(12.dp), verticalAlignment = Alignment.CenterVertically) {
                        Icon(Icons.Default.Warning, null, tint = SportError, modifier = Modifier.size(18.dp))
                        Spacer(Modifier.width(8.dp))
                        Text(errorMessage, color = SportError, fontSize = 12.5.sp, lineHeight = 18.sp)
                    }
                }
                Spacer(Modifier.height(14.dp))
            }

            if (completed) {
                Button(
                    onClick = onBack,
                    modifier = Modifier.fillMaxWidth().height(52.dp),
                    shape = RoundedCornerShape(13.dp),
                    colors = ButtonDefaults.buttonColors(containerColor = SportGreen)
                ) {
                    Text("Kembali ke Login", fontSize = 15.sp, fontWeight = FontWeight.ExtraBold)
                }
            } else if (requestSent) {
                OutlinedTextField(
                    value = code,
                    onValueChange = { code = it.filter(Char::isDigit).take(6); localError = null },
                    label = { Text("Kode OTP (6 digit)") },
                    leadingIcon = { Icon(Icons.Default.Email, null, tint = SportGreen) },
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                    modifier = Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(13.dp),
                    singleLine = true,
                    colors = OutlinedTextFieldDefaults.colors(
                        focusedContainerColor = Color.White,
                        unfocusedContainerColor = Color.White,
                        focusedBorderColor = SportGreen,
                        unfocusedBorderColor = SportLine
                    )
                )
                Spacer(Modifier.height(12.dp))
                OutlinedTextField(
                    value = password,
                    onValueChange = { password = it; localError = null },
                    label = { Text("Password baru (minimal 6 karakter)") },
                    leadingIcon = { Icon(Icons.Default.Lock, null, tint = SportGreen) },
                    visualTransformation = PasswordVisualTransformation(),
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Password),
                    modifier = Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(13.dp),
                    singleLine = true,
                    colors = OutlinedTextFieldDefaults.colors(
                        focusedContainerColor = Color.White,
                        unfocusedContainerColor = Color.White,
                        focusedBorderColor = SportGreen,
                        unfocusedBorderColor = SportLine
                    )
                )
                Spacer(Modifier.height(12.dp))
                OutlinedTextField(
                    value = passwordConfirmation,
                    onValueChange = { passwordConfirmation = it; localError = null },
                    label = { Text("Konfirmasi password baru") },
                    leadingIcon = { Icon(Icons.Default.Lock, null, tint = SportGreen) },
                    visualTransformation = PasswordVisualTransformation(),
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Password),
                    modifier = Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(13.dp),
                    singleLine = true,
                    isError = passwordConfirmation.isNotBlank() && password != passwordConfirmation,
                    supportingText = {
                        if (passwordConfirmation.isNotBlank() && password != passwordConfirmation) {
                            Text("Password tidak cocok", color = SportError)
                        }
                    },
                    colors = OutlinedTextFieldDefaults.colors(
                        focusedContainerColor = Color.White,
                        unfocusedContainerColor = Color.White,
                        focusedBorderColor = SportGreen,
                        unfocusedBorderColor = SportLine
                    )
                )
                Spacer(Modifier.height(18.dp))
                Button(
                    onClick = {
                        when {
                            code.length != 6 -> localError = "Masukkan kode OTP 6 digit."
                            password.length < 6 -> localError = "Password minimal 6 karakter."
                            password != passwordConfirmation -> localError = "Konfirmasi password tidak cocok."
                            else -> {
                                localError = null
                                viewModel.resetPassword(email.trim(), code, password, passwordConfirmation)
                            }
                        }
                    },
                    modifier = Modifier.fillMaxWidth().height(52.dp),
                    enabled = resetState !is PasswordResetState.Loading &&
                        code.length == 6 &&
                        password.length >= 6 &&
                        password == passwordConfirmation,
                    shape = RoundedCornerShape(13.dp),
                    colors = ButtonDefaults.buttonColors(containerColor = SportGreen)
                ) {
                    if (resetState is PasswordResetState.Loading) {
                        CircularProgressIndicator(color = Color.White, modifier = Modifier.size(22.dp), strokeWidth = 2.dp)
                    } else {
                        Text("Simpan Password Baru", fontSize = 15.sp, fontWeight = FontWeight.ExtraBold)
                    }
                }
                Spacer(Modifier.height(8.dp))
                TextButton(
                    enabled = resendSeconds == 0 && resetState !is PasswordResetState.Loading,
                    onClick = {
                        requestSent = false
                        code = ""
                        password = ""
                        passwordConfirmation = ""
                        captchaToken = null
                        captchaRefreshKey++
                        localError = null
                        viewModel.clearPasswordResetState()
                    }
                ) {
                    Text(
                        if (resendSeconds > 0) "Kirim ulang kode dalam $resendSeconds detik"
                        else "Kirim ulang kode",
                        color = if (resendSeconds > 0) SportMuted else SportGreen
                    )
                }
            } else {
                OutlinedTextField(
                    value = email,
                    onValueChange = { email = it; localError = null },
                    label = { Text("Email terdaftar") },
                    leadingIcon = { Icon(Icons.Default.Email, null, tint = SportGreen) },
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Email),
                    modifier = Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(13.dp),
                    singleLine = true,
                    colors = OutlinedTextFieldDefaults.colors(
                        focusedContainerColor = Color.White,
                        unfocusedContainerColor = Color.White,
                        focusedBorderColor = SportGreen,
                        unfocusedBorderColor = SportLine
                    )
                )
                Spacer(Modifier.height(14.dp))

                if (turnstileConfig.isLoading) {
                    CircularProgressIndicator(color = SportGreen, modifier = Modifier.size(24.dp), strokeWidth = 2.dp)
                } else if (siteKey != null && hostname != null) {
                    TurnstileChallenge(
                        siteKey = siteKey,
                        hostname = hostname,
                        action = "password_reset",
                        refreshKey = captchaRefreshKey,
                        onTokenChanged = {
                            captchaToken = it
                            captchaWidgetError = false
                        },
                        onError = {
                            captchaToken = null
                            captchaWidgetError = true
                        }
                    )
                    if (captchaWidgetError) {
                        Text(
                            "Verifikasi keamanan gagal dimuat. Muat ulang untuk mencoba lagi.",
                            color = SportError,
                            fontSize = 12.sp,
                            textAlign = TextAlign.Center
                        )
                        TextButton(onClick = {
                            captchaWidgetError = false
                            captchaRefreshKey++
                        }) {
                            Text("Muat ulang verifikasi", color = SportGreen)
                        }
                    }
                } else {
                    Text(
                        turnstileConfig.error ?: "Verifikasi keamanan belum tersedia.",
                        color = SportError,
                        fontSize = 12.sp,
                        textAlign = TextAlign.Center
                    )
                    TextButton(onClick = { viewModel.loadTurnstileConfig() }) {
                        Text("Coba lagi", color = SportGreen)
                    }
                }

                Spacer(Modifier.height(16.dp))
                Button(
                    onClick = {
                        val token = captchaToken
                        when {
                            email.isBlank() -> localError = "Masukkan email akun Anda."
                            token.isNullOrBlank() -> localError = "Selesaikan verifikasi keamanan terlebih dahulu."
                            else -> {
                                localError = null
                                viewModel.requestPasswordReset(email.trim(), token)
                                captchaToken = null
                                captchaRefreshKey++
                            }
                        }
                    },
                    modifier = Modifier.fillMaxWidth().height(52.dp),
                    enabled = resetState !is PasswordResetState.Loading && !captchaToken.isNullOrBlank(),
                    shape = RoundedCornerShape(13.dp),
                    colors = ButtonDefaults.buttonColors(containerColor = SportGreen)
                ) {
                    if (resetState is PasswordResetState.Loading) {
                        CircularProgressIndicator(color = Color.White, modifier = Modifier.size(22.dp), strokeWidth = 2.dp)
                    } else {
                        Text("Kirim Kode Reset", fontSize = 15.sp, fontWeight = FontWeight.ExtraBold)
                    }
                }
            }
        }
    }
}
