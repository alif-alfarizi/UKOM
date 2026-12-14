package com.example.sportshop.ui.screens.auth

import android.widget.Toast
import androidx.activity.ComponentActivity
import androidx.activity.compose.BackHandler
import androidx.credentials.CredentialManager
import androidx.credentials.CustomCredential
import androidx.credentials.GetCredentialRequest
import androidx.credentials.exceptions.GetCredentialCancellationException
import androidx.credentials.exceptions.GetCredentialException
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.Image
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardActions
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.focus.FocusDirection
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.platform.LocalFocusManager
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.input.VisualTransformation
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.compose.runtime.rememberCoroutineScope
import com.example.sportshop.BuildConfig
import com.example.sportshop.R
import com.google.android.libraries.identity.googleid.GetGoogleIdOption
import com.google.android.libraries.identity.googleid.GoogleIdTokenCredential
import com.google.android.libraries.identity.googleid.GoogleIdTokenParsingException
import kotlinx.coroutines.launch
import com.example.sportshop.ui.theme.*
import com.example.sportshop.viewmodel.AuthState
import com.example.sportshop.viewmodel.AuthViewModel

@Composable
fun LoginScreen(
    viewModel: AuthViewModel,
    onLoginSuccess: () -> Unit,
    onNavigateToRegister: () -> Unit,
    onNavigateToForgotPassword: () -> Unit
) {
    val context = LocalContext.current
    BackHandler { (context as? ComponentActivity)?.finish() }

    var usernameOrEmail by remember { mutableStateOf("") }
    var password by remember { mutableStateOf("") }
    var showPassword by remember { mutableStateOf(false) }
    var localErrorMessage by remember { mutableStateOf<String?>(null) }
    var isGoogleLoading by remember { mutableStateOf(false) }
    var turnstileToken by remember { mutableStateOf<String?>(null) }
    var captchaRefreshKey by remember { mutableIntStateOf(0) }
    var captchaWidgetError by remember { mutableStateOf(false) }

    val authState by viewModel.authState.collectAsState()
    val turnstileConfig by viewModel.turnstileConfig.collectAsState()
    val captchaSiteKey = turnstileConfig.siteKey
    val captchaHostname = turnstileConfig.hostname
    val focusManager = LocalFocusManager.current
    val coroutineScope = rememberCoroutineScope()
    val credentialManager = remember(context) { CredentialManager.create(context) }

    LaunchedEffect(Unit) { viewModel.loadTurnstileConfig() }

    LaunchedEffect(authState) {
        if (authState is AuthState.Success) {
            val user = (authState as AuthState.Success).data.user
            Toast.makeText(context, "Selamat datang, ${user.name}!", Toast.LENGTH_SHORT).show()
            viewModel.resetState()
            onLoginSuccess()
        }
    }

    fun performLogin() {
        focusManager.clearFocus()
        val trimmedInput = usernameOrEmail.trim()
        val trimmedPassword = password.trim()
        if (trimmedInput.isEmpty()) { localErrorMessage = "Email atau username tidak boleh kosong."; return }
        if (trimmedPassword.isEmpty()) { localErrorMessage = "Password tidak boleh kosong."; return }
        val captcha = turnstileToken
        if (captcha.isNullOrBlank()) {
            localErrorMessage = "Selesaikan verifikasi keamanan terlebih dahulu."
            return
        }
        localErrorMessage = null
        viewModel.login(trimmedInput, trimmedPassword, captcha)
        turnstileToken = null
        captchaRefreshKey++
    }

    fun performGoogleLogin() {
        if (BuildConfig.GOOGLE_WEB_CLIENT_ID.isBlank()) {
            localErrorMessage = "Google Sign-In belum dikonfigurasi untuk aplikasi ini."
            return
        }

        if (captchaSiteKey == null || captchaHostname == null) {
            localErrorMessage = turnstileConfig.error ?: "Verifikasi keamanan belum tersedia. Coba muat ulang."
            return
        }

        localErrorMessage = null
        isGoogleLoading = true
        coroutineScope.launch {
            try {
                val googleIdOption = GetGoogleIdOption.Builder()
                    .setServerClientId(BuildConfig.GOOGLE_WEB_CLIENT_ID)
                    .setFilterByAuthorizedAccounts(false)
                    .setAutoSelectEnabled(false)
                    .build()
                val request = GetCredentialRequest.Builder()
                    .addCredentialOption(googleIdOption)
                    .build()
                val result = credentialManager.getCredential(context, request)
                val credential = result.credential

                if (credential is CustomCredential &&
                    credential.type == GoogleIdTokenCredential.TYPE_GOOGLE_ID_TOKEN_CREDENTIAL
                ) {
                    val googleCredential = GoogleIdTokenCredential.createFrom(credential.data)
                    val captcha = turnstileToken
                    if (captcha.isNullOrBlank()) {
                        localErrorMessage = "Selesaikan verifikasi keamanan, lalu tekan Masuk dengan Google kembali."
                    } else {
                        viewModel.loginWithGoogle(googleCredential.idToken, captcha)
                        turnstileToken = null
                        captchaRefreshKey++
                    }
                } else {
                    localErrorMessage = "Google tidak mengembalikan kredensial yang didukung."
                }
            } catch (e: GetCredentialCancellationException) {
                localErrorMessage = "Login dengan Google dibatalkan."
            } catch (e: GoogleIdTokenParsingException) {
                localErrorMessage = "Token akun Google tidak dapat dibaca. Coba pilih akun lagi."
            } catch (e: GetCredentialException) {
                localErrorMessage = e.message ?: "Google Sign-In gagal. Periksa koneksi dan coba lagi."
            } finally {
                isGoogleLoading = false
            }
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
                color = Color.White,
                shadowElevation = 8.dp,
                modifier = Modifier.size(80.dp)
            ) {
                Image(
                    painter = painterResource(R.drawable.sport_shop_logo),
                    contentDescription = "Logo SportShop",
                    modifier = Modifier.fillMaxSize(),
                    contentScale = ContentScale.Crop
                )
            }

            Spacer(Modifier.height(18.dp))

            Text(
                text = "Selamat Datang!",
                fontSize = 24.sp,
                fontWeight = FontWeight.ExtraBold,
                color = SportInk,
                textAlign = TextAlign.Center
            )
            Text(
                text = "Masuk untuk melanjutkan belanja di SportShop",
                color = SportMuted,
                fontSize = 13.sp,
                textAlign = TextAlign.Center,
                lineHeight = 19.sp
            )

            Spacer(Modifier.height(24.dp))

            // ── Error Banner ──
            val displayError = localErrorMessage ?: (authState as? AuthState.Error)?.message
            if (displayError != null) {
                Surface(
                    shape = RoundedCornerShape(12.dp),
                    color = SportErrorLight,
                    border = BorderStroke(1.dp, Color(0xFFFCA5A5)),
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Row(modifier = Modifier.padding(12.dp), verticalAlignment = Alignment.CenterVertically) {
                        Icon(Icons.Default.Warning, null, tint = SportError, modifier = Modifier.size(18.dp))
                        Spacer(Modifier.width(8.dp))
                        Text(displayError, color = SportError, fontSize = 12.5.sp, fontWeight = FontWeight.Medium, lineHeight = 18.sp)
                    }
                }
                Spacer(Modifier.height(14.dp))
            }

            // ── Email Input ──
            OutlinedTextField(
                value = usernameOrEmail,
                onValueChange = { usernameOrEmail = it; localErrorMessage = null },
                label = { Text("Email atau Username") },
                placeholder = { Text("sheva@sportshop.test") },
                leadingIcon = { Icon(Icons.Default.Person, null, tint = SportGreen, modifier = Modifier.size(20.dp)) },
                keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Email, imeAction = ImeAction.Next),
                keyboardActions = KeyboardActions(onNext = { focusManager.moveFocus(FocusDirection.Down) }),
                modifier = Modifier.fillMaxWidth(),
                singleLine = true,
                shape = RoundedCornerShape(13.dp),
                colors = OutlinedTextFieldDefaults.colors(
                    focusedContainerColor = Color.White,
                    unfocusedContainerColor = Color.White,
                    focusedBorderColor = SportGreen,
                    unfocusedBorderColor = SportLine
                )
            )

            Spacer(Modifier.height(12.dp))

            // ── Password Input ──
            OutlinedTextField(
                value = password,
                onValueChange = { password = it; localErrorMessage = null },
                label = { Text("Password") },
                placeholder = { Text("Masukkan password") },
                leadingIcon = { Icon(Icons.Default.Lock, null, tint = SportGreen, modifier = Modifier.size(20.dp)) },
                trailingIcon = {
                    IconButton(onClick = { showPassword = !showPassword }) {
                        Icon(
                            if (showPassword) Icons.Default.VisibilityOff else Icons.Default.Visibility,
                            contentDescription = if (showPassword) "Sembunyikan" else "Tampilkan",
                            tint = SportMuted, modifier = Modifier.size(20.dp)
                        )
                    }
                },
                visualTransformation = if (showPassword) VisualTransformation.None else PasswordVisualTransformation(),
                keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Password, imeAction = ImeAction.Done),
                keyboardActions = KeyboardActions(onDone = { performLogin() }),
                modifier = Modifier.fillMaxWidth(),
                singleLine = true,
                shape = RoundedCornerShape(13.dp),
                colors = OutlinedTextFieldDefaults.colors(
                    focusedContainerColor = Color.White,
                    unfocusedContainerColor = Color.White,
                    focusedBorderColor = SportGreen,
                    unfocusedBorderColor = SportLine
                )
            )

            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.End
            ) {
                TextButton(onClick = onNavigateToForgotPassword) {
                    Text("Lupa password?", color = SportGreen, fontWeight = FontWeight.SemiBold)
                }
            }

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
                    action = "login",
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

            // ── Login Button ──
            Button(
                onClick = { performLogin() },
                modifier = Modifier.fillMaxWidth().height(52.dp),
                enabled = authState !is AuthState.Loading && !isGoogleLoading && !turnstileToken.isNullOrBlank(),
                shape = RoundedCornerShape(13.dp),
                colors = ButtonDefaults.buttonColors(containerColor = SportGreen)
            ) {
                if (authState is AuthState.Loading) {
                    CircularProgressIndicator(color = Color.White, modifier = Modifier.size(22.dp), strokeWidth = 2.dp)
                } else {
                    Text("Masuk Sekarang", fontSize = 15.sp, fontWeight = FontWeight.ExtraBold)
                }
            }

            Spacer(Modifier.height(12.dp))

            Row(
                modifier = Modifier.fillMaxWidth(),
                verticalAlignment = Alignment.CenterVertically
            ) {
                HorizontalDivider(modifier = Modifier.weight(1f), color = SportLine)
                Text(
                    text = "ATAU",
                    modifier = Modifier.padding(horizontal = 12.dp),
                    color = SportMuted,
                    fontSize = 11.sp,
                    fontWeight = FontWeight.Bold
                )
                HorizontalDivider(modifier = Modifier.weight(1f), color = SportLine)
            }

            Spacer(Modifier.height(12.dp))

            OutlinedButton(
                onClick = { performGoogleLogin() },
                modifier = Modifier.fillMaxWidth().height(50.dp),
                enabled = authState !is AuthState.Loading && !isGoogleLoading,
                shape = RoundedCornerShape(13.dp),
                border = BorderStroke(1.dp, SportLine),
                colors = ButtonDefaults.outlinedButtonColors(
                    containerColor = Color.White,
                    contentColor = SportInk
                )
            ) {
                if (isGoogleLoading || authState is AuthState.Loading) {
                    CircularProgressIndicator(
                        modifier = Modifier.size(20.dp),
                        strokeWidth = 2.dp,
                        color = SportGreen
                    )
                } else {
                    Image(
                        painter = painterResource(R.drawable.google_g_logo),
                        contentDescription = "Google",
                        modifier = Modifier.size(20.dp)
                    )
                    Spacer(Modifier.width(10.dp))
                    Text("Masuk dengan Google", fontSize = 14.sp, fontWeight = FontWeight.SemiBold)
                }
            }

            Spacer(Modifier.height(12.dp))

            // ── Register Navigation ──
            OutlinedButton(
                onClick = onNavigateToRegister,
                modifier = Modifier.fillMaxWidth().height(50.dp),
                shape = RoundedCornerShape(13.dp),
                border = BorderStroke(1.5.dp, SportGreen),
                colors = ButtonDefaults.outlinedButtonColors(contentColor = SportGreen)
            ) {
                Text("Belum punya akun? Daftar Sekarang", fontSize = 14.sp, fontWeight = FontWeight.SemiBold)
            }

            Spacer(Modifier.height(32.dp))
        }
    }
}
