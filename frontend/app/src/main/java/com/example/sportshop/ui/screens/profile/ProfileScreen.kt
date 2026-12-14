package com.example.sportshop.ui.screens.profile

import android.content.Context
import android.net.Uri
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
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
import androidx.compose.material.icons.automirrored.filled.Help
import androidx.compose.material.icons.automirrored.filled.Logout
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import coil.compose.AsyncImage
import com.example.sportshop.data.api.ApiClient
import com.example.sportshop.data.model.ProfileImageUpload
import com.example.sportshop.ui.components.ShopEmptyState
import com.example.sportshop.ui.components.ShopTopAppBar
import com.example.sportshop.ui.theme.*
import com.example.sportshop.viewmodel.AuthViewModel
import com.example.sportshop.viewmodel.ProfileActionState
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import java.io.ByteArrayOutputStream

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun ProfileScreen(
    authViewModel: AuthViewModel,
    isLoggedIn: Boolean,
    onLoginRequired: () -> Unit,
    onOrdersClick: () -> Unit,
    onWishlistClick: () -> Unit,
    onLogout: () -> Unit
) {
    val profile by authViewModel.profile.collectAsState()
    val userName by authViewModel.userNameFlow.collectAsState()
    val userEmail by authViewModel.userEmailFlow.collectAsState()
    val profileActionState by authViewModel.profileActionState.collectAsState()
    val context = LocalContext.current
    val coroutineScope = rememberCoroutineScope()
    var showLogoutConfirmation by remember { mutableStateOf(false) }
    var showEditProfileDialog by remember { mutableStateOf(false) }
    var showChangePasswordDialog by remember { mutableStateOf(false) }
    var editName by remember { mutableStateOf("") }
    var editPhone by remember { mutableStateOf("") }
    var currentPassword by remember { mutableStateOf("") }
    var newPassword by remember { mutableStateOf("") }
    var confirmNewPassword by remember { mutableStateOf("") }
    var passwordFormError by remember { mutableStateOf<String?>(null) }
    var selectedAvatarUri by remember { mutableStateOf<Uri?>(null) }
    var selectedAvatarUpload by remember { mutableStateOf<ProfileImageUpload?>(null) }
    var isReadingAvatar by remember { mutableStateOf(false) }
    var avatarPickerError by remember { mutableStateOf<String?>(null) }
    val galleryPicker = rememberLauncherForActivityResult(ActivityResultContracts.GetContent()) { uri ->
        selectedAvatarUri = uri
        selectedAvatarUpload = null
        avatarPickerError = null
        if (uri != null) {
            isReadingAvatar = true
            coroutineScope.launch {
                try {
                    val mimeType = context.contentResolver.getType(uri)
                        ?: throw IllegalArgumentException("Format foto tidak dapat dikenali.")
                    if (mimeType !in setOf("image/jpeg", "image/png", "image/webp")) {
                        throw IllegalArgumentException("Pilih foto berformat JPG, PNG, atau WEBP.")
                    }
                    val bytes = withContext(Dispatchers.IO) {
                        readProfileImageBytes(context, uri)
                    }
                    if (selectedAvatarUri == uri) {
                        selectedAvatarUpload = ProfileImageUpload(bytes, mimeType)
                    }
                } catch (error: CancellationException) {
                    throw error
                } catch (error: Exception) {
                    if (selectedAvatarUri == uri) {
                        selectedAvatarUri = null
                        avatarPickerError = error.message ?: "Foto tidak dapat dibaca."
                    }
                } finally {
                    if (selectedAvatarUri == uri) isReadingAvatar = false
                }
            }
        }
    }
    val savedAvatarUrl = profile?.avatarUrl
        ?.let { ApiClient.resolveStorageUrl(it) }
        ?.takeIf { it.isNotBlank() }
        ?: profile?.avatar?.let { ApiClient.resolveUrl(it) }?.takeIf { it.isNotBlank() }

    LaunchedEffect(isLoggedIn) {
        if (isLoggedIn) authViewModel.loadProfile()
    }

    LaunchedEffect(profileActionState) {
        if (profileActionState is ProfileActionState.Success && showChangePasswordDialog) {
            currentPassword = ""
            newPassword = ""
            confirmNewPassword = ""
        }
        if (profileActionState is ProfileActionState.Success && showEditProfileDialog) {
            selectedAvatarUri = null
            selectedAvatarUpload = null
            avatarPickerError = null
        }
    }

    Scaffold(
        containerColor = MaterialTheme.colorScheme.background,
        topBar = { ShopTopAppBar(title = "Profil Saya") }
    ) { padding ->
        if (!isLoggedIn) {
            Box(Modifier.fillMaxSize().padding(padding), contentAlignment = Alignment.Center) {
                ShopEmptyState(
                    icon = Icons.Default.AccountCircle,
                    title = "Masuk untuk melihat profil",
                    description = "Kelola pesanan, wishlist, dan informasi akun Anda dengan mudah.",
                    actionLabel = "Masuk Sekarang",
                    onAction = onLoginRequired
                )
            }
            return@Scaffold
        }

        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .verticalScroll(rememberScrollState())
                .background(MaterialTheme.colorScheme.background)
        ) {
            // ── Profile Hero Header ──
            Box(
                modifier = Modifier
                    .fillMaxWidth()
                    .background(
                        Brush.verticalGradient(listOf(SportGreenDark, SportGreen))
                    )
                    .padding(horizontal = 20.dp, vertical = 28.dp)
            ) {
                Column(horizontalAlignment = Alignment.CenterHorizontally, modifier = Modifier.fillMaxWidth()) {
                    // Avatar Circle
                    Surface(
                        shape = CircleShape,
                        color = Color.White.copy(alpha = 0.95f),
                        shadowElevation = 4.dp,
                        modifier = Modifier.size(78.dp)
                    ) {
                        Box(contentAlignment = Alignment.Center, modifier = Modifier.fillMaxSize()) {
                            Text(
                                text = (userName ?: "U").first().toString().uppercase(),
                                fontSize = 32.sp,
                                fontWeight = FontWeight.ExtraBold,
                                color = SportGreen
                            )
                            AsyncImage(
                                model = selectedAvatarUri ?: savedAvatarUrl,
                                contentDescription = "Foto profil",
                                contentScale = ContentScale.Crop,
                                modifier = Modifier.fillMaxSize().clip(CircleShape)
                            )
                        }
                    }
                    Spacer(Modifier.height(12.dp))
                    Text(
                        text = userName ?: "-",
                        color = Color.White,
                        fontWeight = FontWeight.ExtraBold,
                        fontSize = 19.sp
                    )
                    Text(
                        text = userEmail ?: "-",
                        color = Color.White.copy(alpha = 0.78f),
                        fontSize = 12.5.sp
                    )
                    Spacer(Modifier.height(16.dp))

                    // Stats Row
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .background(Color.White.copy(alpha = 0.12f), RoundedCornerShape(14.dp))
                            .padding(vertical = 14.dp),
                        horizontalArrangement = Arrangement.SpaceEvenly
                    ) {
                        ProfileStatItem(
                            value = "${profile?.ordersCount ?: 0}",
                            label = "Pesanan",
                            onClick = onOrdersClick
                        )
                        Box(modifier = Modifier.width(1.dp).height(30.dp).background(Color.White.copy(alpha = 0.3f)))
                        ProfileStatItem(
                            value = "${profile?.wishlistCount ?: 0}",
                            label = "Wishlist",
                            onClick = onWishlistClick
                        )
                        Box(modifier = Modifier.width(1.dp).height(30.dp).background(Color.White.copy(alpha = 0.3f)))
                        ProfileStatItem(
                            value = "Aktif",
                            label = "Status Akun",
                            onClick = {}
                        )
                    }
                }
            }

            Spacer(Modifier.height(16.dp))

            // ── Menu Sections ──
            ProfileMenuSection(title = "Belanja & Aktivitas") {
                ProfileMenuItem(icon = Icons.Default.ShoppingBag, title = "Pesanan Saya",
                    subtitle = "${profile?.ordersCount ?: 0} pesanan", onClick = onOrdersClick)
                HorizontalDivider(color = SportLineLight, modifier = Modifier.padding(start = 56.dp))
                ProfileMenuItem(icon = Icons.Default.Favorite, title = "Daftar Wishlist",
                    subtitle = "${profile?.wishlistCount ?: 0} produk tersimpan", onClick = onWishlistClick)
            }

            Spacer(Modifier.height(10.dp))

            ProfileMenuSection(title = "Pengaturan Akun") {
                ProfileMenuItem(icon = Icons.Default.Person, title = "Edit Profil",
                    subtitle = "Perbarui nama dan nomor telepon", onClick = {
                        editName = profile?.name ?: userName.orEmpty()
                        editPhone = profile?.phone.orEmpty()
                        selectedAvatarUri = null
                        selectedAvatarUpload = null
                        avatarPickerError = null
                        isReadingAvatar = false
                        authViewModel.resetProfileActionState()
                        showEditProfileDialog = true
                    })
                HorizontalDivider(color = SportLineLight, modifier = Modifier.padding(start = 56.dp))
                ProfileMenuItem(icon = Icons.Default.Lock, title = "Ubah Password",
                    subtitle = "Jaga keamanan akun Anda", onClick = {
                        currentPassword = ""
                        newPassword = ""
                        confirmNewPassword = ""
                        passwordFormError = null
                        authViewModel.resetProfileActionState()
                        showChangePasswordDialog = true
                    })
            }

            Spacer(Modifier.height(10.dp))

            ProfileMenuSection(title = "Lainnya") {
                ProfileMenuItem(icon = Icons.AutoMirrored.Filled.Help, title = "Bantuan & FAQ",
                    subtitle = "Panduan penggunaan aplikasi", onClick = { })
                HorizontalDivider(color = SportLineLight, modifier = Modifier.padding(start = 56.dp))
                ProfileMenuItem(icon = Icons.Default.Info, title = "Tentang Aplikasi",
                    subtitle = "Versi 1.0 — SportShop", onClick = { })
            }

            Spacer(Modifier.height(10.dp))

            // ── Logout Card ──
            Surface(
                shape = RoundedCornerShape(16.dp),
                color = Color.White,
                border = BorderStroke(1.dp, Color(0xFFFEE2E2)),
                modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp)
            ) {
                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .clickable { showLogoutConfirmation = true }
                        .padding(horizontal = 16.dp, vertical = 16.dp),
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Surface(
                        shape = CircleShape,
                        color = SportErrorLight,
                        modifier = Modifier.size(38.dp)
                    ) {
                        Box(contentAlignment = Alignment.Center) {
                            Icon(Icons.AutoMirrored.Filled.Logout, null, tint = SportError, modifier = Modifier.size(18.dp))
                        }
                    }
                    Spacer(Modifier.width(14.dp))
                    Column(modifier = Modifier.weight(1f)) {
                        Text("Keluar dari Akun", fontWeight = FontWeight.Bold, fontSize = 14.sp, color = SportError)
                        Text("Sesi Anda akan diakhiri", color = Color(0xFFFCA5A5), fontSize = 11.sp)
                    }
                    Icon(Icons.Default.ChevronRight, null, tint = SportError, modifier = Modifier.size(20.dp))
                }
            }

            Spacer(Modifier.height(88.dp))
        }
    }

    if (showEditProfileDialog) {
        val isLoading = profileActionState is ProfileActionState.Loading
        val isSuccess = profileActionState is ProfileActionState.Success
        AlertDialog(
            onDismissRequest = {
                if (!isLoading) {
                    showEditProfileDialog = false
                    selectedAvatarUri = null
                    selectedAvatarUpload = null
                    isReadingAvatar = false
                    avatarPickerError = null
                    authViewModel.resetProfileActionState()
                }
            },
            shape = RoundedCornerShape(20.dp),
            containerColor = Color.White,
            title = {
                Text("Edit Profil", fontWeight = FontWeight.ExtraBold, color = SportInk)
            },
            text = {
                Column(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                    Row(
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.spacedBy(12.dp)
                    ) {
                        Surface(
                            shape = CircleShape,
                            color = SportGreenLight,
                            modifier = Modifier.size(64.dp)
                        ) {
                            Box(contentAlignment = Alignment.Center) {
                                Text(
                                    text = (userName ?: "U").first().toString().uppercase(),
                                    color = SportGreen,
                                    fontSize = 24.sp,
                                    fontWeight = FontWeight.Bold
                                )
                                AsyncImage(
                                    model = selectedAvatarUri ?: savedAvatarUrl,
                                    contentDescription = "Pratinjau foto profil",
                                    contentScale = ContentScale.Crop,
                                    modifier = Modifier.fillMaxSize().clip(CircleShape)
                                )
                            }
                        }
                        Column(verticalArrangement = Arrangement.spacedBy(4.dp)) {
                            OutlinedButton(
                                onClick = { galleryPicker.launch("image/*") },
                                enabled = !isLoading && !isSuccess && !isReadingAvatar
                            ) {
                                Icon(Icons.Default.AddAPhoto, contentDescription = null)
                                Spacer(Modifier.width(6.dp))
                                Text("Pilih dari galeri")
                            }
                            Text(
                                "JPG, PNG, atau WEBP · Maks. 5 MB",
                                color = SportMuted,
                                fontSize = 11.sp
                            )
                        }
                    }
                    if (isReadingAvatar) {
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            CircularProgressIndicator(modifier = Modifier.size(16.dp), strokeWidth = 2.dp)
                            Spacer(Modifier.width(8.dp))
                            Text("Memuat foto...", color = SportMuted, fontSize = 12.sp)
                        }
                    }
                    avatarPickerError?.let {
                        Text(it, color = SportError, fontSize = 12.sp)
                    }
                    OutlinedTextField(
                        value = editName,
                        onValueChange = { editName = it },
                        label = { Text("Nama") },
                        singleLine = true,
                        enabled = !isLoading && !isSuccess,
                        modifier = Modifier.fillMaxWidth()
                    )
                    OutlinedTextField(
                        value = editPhone,
                        onValueChange = { editPhone = it },
                        label = { Text("Nomor telepon") },
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Phone),
                        singleLine = true,
                        enabled = !isLoading && !isSuccess,
                        modifier = Modifier.fillMaxWidth()
                    )
                    when (val state = profileActionState) {
                        is ProfileActionState.Error -> Text(state.message, color = SportError, fontSize = 12.sp)
                        is ProfileActionState.Success -> Text(state.message, color = SportSuccess, fontSize = 12.sp)
                        else -> Unit
                    }
                }
            },
            confirmButton = {
                TextButton(
                    onClick = {
                        if (isSuccess) {
                            showEditProfileDialog = false
                            selectedAvatarUri = null
                            selectedAvatarUpload = null
                            isReadingAvatar = false
                            authViewModel.resetProfileActionState()
                        } else {
                            authViewModel.updateProfile(
                                editName.trim(),
                                editPhone.trim(),
                                selectedAvatarUpload
                            )
                        }
                    },
                    enabled = !isLoading && !isReadingAvatar && (isSuccess || editName.isNotBlank())
                ) {
                    if (isLoading) {
                        CircularProgressIndicator(modifier = Modifier.size(18.dp), strokeWidth = 2.dp)
                    } else {
                        Text(if (isSuccess) "Selesai" else "Simpan")
                    }
                }
            },
            dismissButton = {
                TextButton(
                    onClick = {
                        showEditProfileDialog = false
                        selectedAvatarUri = null
                        selectedAvatarUpload = null
                        isReadingAvatar = false
                        avatarPickerError = null
                        authViewModel.resetProfileActionState()
                    },
                    enabled = !isLoading
                ) {
                    Text("Batal")
                }
            }
        )
    }

    if (showChangePasswordDialog) {
        val isLoading = profileActionState is ProfileActionState.Loading
        val isSuccess = profileActionState is ProfileActionState.Success
        AlertDialog(
            onDismissRequest = {
                if (!isLoading) {
                    showChangePasswordDialog = false
                    passwordFormError = null
                    authViewModel.resetProfileActionState()
                }
            },
            shape = RoundedCornerShape(20.dp),
            containerColor = Color.White,
            title = {
                Text("Ubah Password", fontWeight = FontWeight.ExtraBold, color = SportInk)
            },
            text = {
                Column(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                    OutlinedTextField(
                        value = currentPassword,
                        onValueChange = { currentPassword = it; passwordFormError = null },
                        label = { Text("Password saat ini") },
                        visualTransformation = PasswordVisualTransformation(),
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Password),
                        singleLine = true,
                        enabled = !isLoading && !isSuccess,
                        modifier = Modifier.fillMaxWidth()
                    )
                    OutlinedTextField(
                        value = newPassword,
                        onValueChange = { newPassword = it; passwordFormError = null },
                        label = { Text("Password baru (minimal 6 karakter)") },
                        visualTransformation = PasswordVisualTransformation(),
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Password),
                        singleLine = true,
                        enabled = !isLoading && !isSuccess,
                        modifier = Modifier.fillMaxWidth()
                    )
                    OutlinedTextField(
                        value = confirmNewPassword,
                        onValueChange = { confirmNewPassword = it; passwordFormError = null },
                        label = { Text("Konfirmasi password baru") },
                        visualTransformation = PasswordVisualTransformation(),
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Password),
                        singleLine = true,
                        enabled = !isLoading && !isSuccess,
                        modifier = Modifier.fillMaxWidth()
                    )
                    passwordFormError?.let {
                        Text(it, color = SportError, fontSize = 12.sp)
                    }
                    when (val state = profileActionState) {
                        is ProfileActionState.Error -> Text(state.message, color = SportError, fontSize = 12.sp)
                        is ProfileActionState.Success -> Text(state.message, color = SportSuccess, fontSize = 12.sp)
                        else -> Unit
                    }
                }
            },
            confirmButton = {
                TextButton(
                    onClick = {
                        if (isSuccess) {
                            showChangePasswordDialog = false
                            passwordFormError = null
                            authViewModel.resetProfileActionState()
                        } else {
                            passwordFormError = when {
                                currentPassword.isBlank() -> "Masukkan password saat ini."
                                newPassword.length < 6 -> "Password baru minimal 6 karakter."
                                newPassword != confirmNewPassword -> "Konfirmasi password tidak cocok."
                                else -> null
                            }
                            if (passwordFormError == null) {
                                authViewModel.changePassword(currentPassword, newPassword)
                            }
                        }
                    },
                    enabled = !isLoading && (
                        isSuccess || (
                            currentPassword.isNotBlank() &&
                                newPassword.isNotBlank() &&
                                confirmNewPassword.isNotBlank()
                            )
                        )
                ) {
                    if (isLoading) {
                        CircularProgressIndicator(modifier = Modifier.size(18.dp), strokeWidth = 2.dp)
                    } else {
                        Text(if (isSuccess) "Selesai" else "Simpan")
                    }
                }
            },
            dismissButton = {
                TextButton(
                    onClick = {
                        showChangePasswordDialog = false
                        currentPassword = ""
                        newPassword = ""
                        confirmNewPassword = ""
                        passwordFormError = null
                        authViewModel.resetProfileActionState()
                    },
                    enabled = !isLoading
                ) {
                    Text("Batal")
                }
            }
        )
    }

    // Logout Confirmation Dialog
    if (showLogoutConfirmation) {
        AlertDialog(
            onDismissRequest = { showLogoutConfirmation = false },
            shape = RoundedCornerShape(20.dp),
            containerColor = Color.White,
            icon = {
                Surface(shape = CircleShape, color = SportErrorLight, modifier = Modifier.size(44.dp)) {
                    Box(contentAlignment = Alignment.Center) {
                        Icon(Icons.AutoMirrored.Filled.Logout, null, tint = SportError, modifier = Modifier.size(22.dp))
                    }
                }
            },
            title = {
                Text("Keluar dari Akun?", fontWeight = FontWeight.ExtraBold, fontSize = 17.sp, color = SportInk)
            },
            text = {
                Text(
                    "Anda perlu masuk kembali untuk mengakses keranjang, wishlist, dan riwayat pesanan.",
                    fontSize = 13.sp,
                    color = SportMuted,
                    lineHeight = 20.sp
                )
            },
            confirmButton = {
                Button(
                    onClick = { showLogoutConfirmation = false; onLogout() },
                    shape = RoundedCornerShape(10.dp),
                    colors = ButtonDefaults.buttonColors(containerColor = SportError)
                ) {
                    Text("Ya, Keluar", fontWeight = FontWeight.Bold)
                }
            },
            dismissButton = {
                OutlinedButton(
                    onClick = { showLogoutConfirmation = false },
                    shape = RoundedCornerShape(10.dp)
                ) {
                    Text("Batal", fontWeight = FontWeight.SemiBold, color = SportInk)
                }
            }
        )
    }
}

private const val MAX_PROFILE_IMAGE_BYTES = 5 * 1024 * 1024

private fun readProfileImageBytes(context: Context, uri: Uri): ByteArray {
    val input = context.contentResolver.openInputStream(uri)
        ?: throw IllegalStateException("Foto tidak dapat dibuka.")
    val output = ByteArrayOutputStream()
    input.use { stream ->
        val buffer = ByteArray(8192)
        while (true) {
            val count = stream.read(buffer)
            if (count < 0) break
            if (output.size() + count > MAX_PROFILE_IMAGE_BYTES) {
                throw IllegalArgumentException("Ukuran foto maksimal 5 MB.")
            }
            output.write(buffer, 0, count)
        }
    }
    if (output.size() == 0) throw IllegalArgumentException("Foto kosong atau tidak dapat dibaca.")
    return output.toByteArray()
}

@Composable
private fun ProfileStatItem(value: String, label: String, onClick: () -> Unit) {
    Column(
        horizontalAlignment = Alignment.CenterHorizontally,
        modifier = Modifier.clickable(onClick = onClick).padding(horizontal = 12.dp)
    ) {
        Text(value, color = Color.White, fontWeight = FontWeight.ExtraBold, fontSize = 20.sp)
        Text(label, color = Color.White.copy(alpha = 0.8f), fontSize = 11.sp)
    }
}

@Composable
private fun ProfileMenuSection(title: String, content: @Composable ColumnScope.() -> Unit) {
    Column(modifier = Modifier.padding(horizontal = 16.dp)) {
        Text(
            text = title,
            fontSize = 11.sp,
            fontWeight = FontWeight.ExtraBold,
            color = SportMuted,
            letterSpacing = 0.5.sp,
            modifier = Modifier.padding(start = 4.dp, bottom = 6.dp)
        )
        Surface(
            shape = RoundedCornerShape(16.dp),
            color = Color.White,
            border = BorderStroke(1.dp, SportLine),
            modifier = Modifier.fillMaxWidth()
        ) {
            Column(content = content)
        }
    }
}

@Composable
fun ProfileMenuItem(
    icon: ImageVector,
    title: String,
    subtitle: String? = null,
    textColor: Color = SportInk,
    onClick: () -> Unit
) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .clickable(onClick = onClick)
            .padding(horizontal = 16.dp, vertical = 13.dp),
        verticalAlignment = Alignment.CenterVertically
    ) {
        Surface(
            shape = CircleShape,
            color = if (textColor == SportError) SportErrorLight else SportGreenLight,
            modifier = Modifier.size(38.dp)
        ) {
            Box(contentAlignment = Alignment.Center) {
                Icon(
                    icon, null,
                    tint = if (textColor == SportError) SportError else SportGreen,
                    modifier = Modifier.size(18.dp)
                )
            }
        }
        Spacer(Modifier.width(14.dp))
        Column(modifier = Modifier.weight(1f)) {
            Text(title, color = textColor, fontWeight = FontWeight.SemiBold, fontSize = 14.sp)
            if (subtitle != null) {
                Text(subtitle, color = SportMuted, fontSize = 11.sp)
            }
        }
        Icon(Icons.Default.ChevronRight, null, tint = SportLine, modifier = Modifier.size(18.dp))
    }
}
