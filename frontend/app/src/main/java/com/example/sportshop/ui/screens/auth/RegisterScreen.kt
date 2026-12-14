package com.example.sportshop.ui.screens.auth

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.input.VisualTransformation
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.example.sportshop.ui.theme.*
import com.example.sportshop.viewmodel.AuthState
import com.example.sportshop.viewmodel.AuthViewModel
import kotlinx.coroutines.delay

@Composable
fun RegisterScreen(
    viewModel: AuthViewModel,
    onRegisterSuccess: () -> Unit,
    onNavigateToLogin: () -> Unit
) {
    var name by remember { mutableStateOf("") }
    var email by remember { mutableStateOf("") }
    var phone by remember { mutableStateOf("") }
    var password by remember { mutableStateOf("") }
    var confirmPassword by remember { mutableStateOf("") }
    var showPassword by remember { mutableStateOf(false) }
    var otpCode by remember { mutableStateOf("") }
    var otpSent by remember { mutableStateOf(false) }
    var otpMessage by remember { mutableStateOf("") }
    var resendSeconds by remember { mutableIntStateOf(0) }
    var turnstileToken by remember { mutableStateOf<String?>(null) }
    var captchaRefreshKey by remember { mutableIntStateOf(0) }
    var captchaWidgetError by remember { mutableStateOf(false) }

    val authState by viewModel.authState.collectAsState()
    val turnstileConfig by viewModel.turnstileConfig.collectAsState()
    val captchaSiteKey = turnstileConfig.siteKey
    val captchaHostname = turnstileConfig.hostname

    LaunchedEffect(Unit) { viewModel.loadTurnstileConfig() }

    LaunchedEffect(authState) {
        when (val state = authState) {
            is AuthState.RegistrationOtpSent -> {
                email = state.data.email
                otpMessage = state.data.message
                resendSeconds = state.data.resendAfter
                otpSent = true
            }
            is AuthState.Success -> {
                viewModel.resetState()
                onRegisterSuccess()
            }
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
            Spacer(Modifier.height(32.dp))

            // ── App Logo ──
            Surface(
                shape = RoundedCornerShape(24.dp),
                color = SportGreen,
                shadowElevation = 8.dp,
                modifier = Modifier.size(72.dp)
            ) {
                Box(contentAlignment = Alignment.Center, modifier = Modifier.fillMaxSize()) {
                    Text("⚡", fontSize = 34.sp)
                }
            }

            Spacer(Modifier.height(16.dp))

            Text(
                text = if (otpSent) "Verifikasi Email" else "Buat Akun Baru",
                fontSize = 24.sp,
                fontWeight = FontWeight.ExtraBold,
                color = SportInk,
                textAlign = TextAlign.Center
            )
            Text(
                text = if (otpSent) "Masukkan kode yang dikirim ke $email" else "Daftar dan mulai belanja perlengkapan olahraga",
                color = SportMuted,
                fontSize = 13.sp,
                textAlign = TextAlign.Center,
                lineHeight = 19.sp
            )

            Spacer(Modifier.height(22.dp))

            // ── Error Banner ──
            if (authState is AuthState.Error) {
                Surface(
                    shape = RoundedCornerShape(12.dp),
                    color = SportErrorLight,
                    border = BorderStroke(1.dp, Color(0xFFFCA5A5)),
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Row(modifier = Modifier.padding(12.dp), verticalAlignment = Alignment.CenterVertically) {
                        Icon(Icons.Default.Warning, null, tint = SportError, modifier = Modifier.size(18.dp))
                        Spacer(Modifier.width(8.dp))
                        Text((authState as AuthState.Error).message, color = SportError, fontSize = 12.5.sp, lineHeight = 18.sp)
                    }
                }
                Spacer(Modifier.height(14.dp))
            }

            if (otpSent) {
                // ── OTP Step ──
                Surface(
                    shape = RoundedCornerShape(14.dp),
                    color = SportGreenLight,
                    border = BorderStroke(1.dp, SportGreen.copy(alpha = 0.3f)),
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Row(modifier = Modifier.padding(12.dp), verticalAlignment = Alignment.CenterVertically) {
                        Icon(Icons.Default.Email, null, tint = SportGreen, modifier = Modifier.size(18.dp))
                        Spacer(Modifier.width(8.dp))
                        Text(otpMessage, color = SportGreenDark, fontSize = 12.5.sp, lineHeight = 18.sp)
                    }
                }

                Spacer(Modifier.height(16.dp))

                // OTP Input
                OutlinedTextField(
                    value = otpCode,
                    onValueChange = { otpCode = it.filter(Char::isDigit).take(6) },
                    label = { Text("Kode OTP (6 Digit)") },
                    leadingIcon = { Icon(Icons.Default.Lock, null, tint = SportGreen, modifier = Modifier.size(20.dp)) },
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

                Spacer(Modifier.height(18.dp))

                Button(
                    onClick = { viewModel.verifyRegistrationOtp(email, otpCode) },
                    modifier = Modifier.fillMaxWidth().height(52.dp),
                    enabled = authState !is AuthState.Loading && otpCode.length == 6,
                    shape = RoundedCornerShape(13.dp),
                    colors = ButtonDefaults.buttonColors(containerColor = SportGreen)
                ) {
                    if (authState is AuthState.Loading) {
                        CircularProgressIndicator(color = Color.White, modifier = Modifier.size(22.dp), strokeWidth = 2.dp)
                    } else {
                        Text("Verifikasi & Buat Akun", fontSize = 15.sp, fontWeight = FontWeight.ExtraBold)
                    }
                }

                Spacer(Modifier.height(10.dp))

                TextButton(
                    onClick = { viewModel.resendRegistrationOtp(email) },
                    enabled = authState !is AuthState.Loading && resendSeconds == 0
                ) {
                    Text(
                        if (resendSeconds > 0) "Kirim ulang dalam $resendSeconds detik"
                        else "Kirim ulang kode OTP",
                        color = if (resendSeconds > 0) SportMuted else SportGreen,
                        fontWeight = FontWeight.SemiBold
                    )
                }

                TextButton(onClick = {
                    otpSent = false; otpCode = ""; otpMessage = ""; resendSeconds = 0
                    viewModel.resetState()
                }) {
                    Text("← Kembali ke form pendaftaran", color = SportMuted)
                }
            } else {
                // ── Registration Form ──
                OutlinedTextField(
                    value = name,
                    onValueChange = { name = it },
                    label = { Text("Nama Lengkap") },
                    leadingIcon = { Icon(Icons.Default.Person, null, tint = SportGreen, modifier = Modifier.size(20.dp)) },
                    modifier = Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(13.dp),
                    singleLine = true,
                    colors = OutlinedTextFieldDefaults.colors(
                        focusedContainerColor = Color.White, unfocusedContainerColor = Color.White,
                        focusedBorderColor = SportGreen, unfocusedBorderColor = SportLine
                    )
                )
                Spacer(Modifier.height(10.dp))

                OutlinedTextField(
                    value = email,
                    onValueChange = { email = it },
                    label = { Text("Email") },
                    leadingIcon = { Icon(Icons.Default.Email, null, tint = SportGreen, modifier = Modifier.size(20.dp)) },
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Email),
                    modifier = Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(13.dp),
                    singleLine = true,
                    colors = OutlinedTextFieldDefaults.colors(
                        focusedContainerColor = Color.White, unfocusedContainerColor = Color.White,
                        focusedBorderColor = SportGreen, unfocusedBorderColor = SportLine
                    )
                )
                Spacer(Modifier.height(10.dp))

                OutlinedTextField(
                    value = phone,
                    onValueChange = { phone = it },
                    label = { Text("No. Telepon (opsional)") },
                    leadingIcon = { Icon(Icons.Default.Phone, null, tint = SportGreen, modifier = Modifier.size(20.dp)) },
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Phone),
                    modifier = Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(13.dp),
                    singleLine = true,
                    colors = OutlinedTextFieldDefaults.colors(
                        focusedContainerColor = Color.White, unfocusedContainerColor = Color.White,
                        focusedBorderColor = SportGreen, unfocusedBorderColor = SportLine
                    )
                )
                Spacer(Modifier.height(10.dp))

                OutlinedTextField(
                    value = password,
                    onValueChange = { password = it },
                    label = { Text("Password") },
                    leadingIcon = { Icon(Icons.Default.Lock, null, tint = SportGreen, modifier = Modifier.size(20.dp)) },
                    trailingIcon = {
                        IconButton(onClick = { showPassword = !showPassword }) {
                            Icon(
                                if (showPassword) Icons.Default.VisibilityOff else Icons.Default.Visibility,
                                null, tint = SportMuted, modifier = Modifier.size(20.dp)
                            )
                        }
                    },
                    visualTransformation = if (showPassword) VisualTransformation.None else PasswordVisualTransformation(),
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Password),
                    modifier = Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(13.dp),
                    singleLine = true,
                    colors = OutlinedTextFieldDefaults.colors(
                        focusedContainerColor = Color.White, unfocusedContainerColor = Color.White,
                        focusedBorderColor = SportGreen, unfocusedBorderColor = SportLine
                    )
                )
                Spacer(Modifier.height(10.dp))

                OutlinedTextField(
                    value = confirmPassword,
                    onValueChange = { confirmPassword = it },
                    label = { Text("Konfirmasi Password") },
                    leadingIcon = { Icon(Icons.Default.Lock, null, tint = SportGreen, modifier = Modifier.size(20.dp)) },
                    visualTransformation = PasswordVisualTransformation(),
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Password),
                    isError = confirmPassword.isNotBlank() && password != confirmPassword,
                    supportingText = {
                        if (confirmPassword.isNotBlank() && password != confirmPassword) {
                            Text("Password tidak cocok", color = SportError)
                        }
                    },
                    modifier = Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(13.dp),
                    singleLine = true,
                    colors = OutlinedTextFieldDefaults.colors(
                        focusedContainerColor = Color.White, unfocusedContainerColor = Color.White,
                        focusedBorderColor = SportGreen, unfocusedBorderColor = SportLine
                    )
                )

                if (turnstileConfig.isLoading) {
                    CircularProgressIndicator(
                        modifier = Modifier.size(24.dp),
                        color = SportGreen,
                        strokeWidth = 2.dp
                    )
                    Spacer(Modifier.height(12.dp))
                } else if (captchaSiteKey != null && captchaHostname != null) {
                    TurnstileChallenge(
                        siteKey = captchaSiteKey,
                        hostname = captchaHostname,
                        action = "register",
                        refreshKey = captchaRefreshKey,
                        onTokenChanged = {
                            turnstileToken = it
                            captchaWidgetError = false
                        },
                        onError = {
                            captchaWidgetError = true
                            turnstileToken = null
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
                    Spacer(Modifier.height(10.dp))
                } else {
                    Text(
                        turnstileConfig.error ?: "Verifikasi keamanan belum tersedia. Coba muat ulang.",
                        color = SportError,
                        fontSize = 12.sp,
                        textAlign = TextAlign.Center
                    )
                    TextButton(onClick = { viewModel.loadTurnstileConfig() }) {
                        Text("Coba lagi", color = SportGreen)
                    }
                    Spacer(Modifier.height(10.dp))
                }

                Spacer(Modifier.height(12.dp))

                Button(
                    onClick = {
                        val captcha = turnstileToken
                        if (!captcha.isNullOrBlank()) {
                            viewModel.register(
                                name,
                                email,
                                password,
                                confirmPassword,
                                phone.ifBlank { null },
                                captcha
                            )
                            turnstileToken = null
                            captchaRefreshKey++
                        }
                    },
                    modifier = Modifier.fillMaxWidth().height(52.dp),
                    enabled = authState !is AuthState.Loading &&
                        password == confirmPassword &&
                        name.isNotBlank() &&
                        email.isNotBlank() &&
                        !turnstileToken.isNullOrBlank(),
                    shape = RoundedCornerShape(13.dp),
                    colors = ButtonDefaults.buttonColors(containerColor = SportGreen)
                ) {
                    if (authState is AuthState.Loading) {
                        CircularProgressIndicator(color = Color.White, modifier = Modifier.size(22.dp), strokeWidth = 2.dp)
                    } else {
                        Text("Daftar Sekarang", fontSize = 15.sp, fontWeight = FontWeight.ExtraBold)
                    }
                }
            }

            Spacer(Modifier.height(20.dp))

            // ── Login link ──
            Row(verticalAlignment = Alignment.CenterVertically) {
                Text("Sudah punya akun? ", color = SportMuted, fontSize = 13.sp)
                Text(
                    "Masuk di sini",
                    color = SportGreen,
                    fontWeight = FontWeight.ExtraBold,
                    fontSize = 13.sp,
                    modifier = Modifier.clickable(onClick = onNavigateToLogin)
                )
            }

            Spacer(Modifier.height(32.dp))
        }
    }
}
