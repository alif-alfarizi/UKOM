package com.example.sportshop.ui.screens

import androidx.compose.animation.core.FastOutSlowInEasing
import androidx.compose.animation.core.RepeatMode
import androidx.compose.animation.core.animateFloat
import androidx.compose.animation.core.infiniteRepeatable
import androidx.compose.animation.core.rememberInfiniteTransition
import androidx.compose.animation.core.tween
import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.alpha
import androidx.compose.ui.draw.clip
import androidx.compose.ui.draw.scale
import androidx.compose.ui.draw.shadow
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.example.sportshop.R
import kotlinx.coroutines.delay

private val SplashBackgroundStart = Color(0xFF0B1423)
private val SplashBackgroundMiddle = Color(0xFF142238)
private val SplashBackgroundEnd = Color(0xFF1B2A41)
private val SplashAccentBlue = Color(0xFF28B8F4)
private val SplashAccentOrange = Color(0xFFFF654F)

@Composable
fun SplashScreen(
    isLoggedIn: Boolean?,
    onNavigateToHome: () -> Unit,
    onNavigateToLogin: () -> Unit
) {
    LaunchedEffect(isLoggedIn) {
        if (isLoggedIn != null) {
            delay(1800)
            if (isLoggedIn) onNavigateToHome() else onNavigateToLogin()
        }
    }

    val animation = rememberInfiniteTransition(label = "splashAnimation")
    val logoScale by animation.animateFloat(
        initialValue = 0.97f,
        targetValue = 1.03f,
        animationSpec = infiniteRepeatable(
            animation = tween(durationMillis = 1800, easing = FastOutSlowInEasing),
            repeatMode = RepeatMode.Reverse
        ),
        label = "logoScale"
    )
    val dotAlpha by animation.animateFloat(
        initialValue = 0.35f,
        targetValue = 1f,
        animationSpec = infiniteRepeatable(
            animation = tween(durationMillis = 750),
            repeatMode = RepeatMode.Reverse
        ),
        label = "loadingDots"
    )

    BoxWithConstraints(
        modifier = Modifier
            .fillMaxSize()
            .background(
                Brush.verticalGradient(
                    listOf(SplashBackgroundStart, SplashBackgroundMiddle, SplashBackgroundEnd)
                )
            )
    ) {
        val logoSize = if (maxHeight < 700.dp) 112.dp else 132.dp

        Box(
            modifier = Modifier
                .size(300.dp)
                .align(Alignment.TopEnd)
                .offset(x = 150.dp, y = (-150).dp)
                .clip(CircleShape)
                .background(
                    Brush.radialGradient(
                        listOf(Color.White.copy(alpha = 0.12f), Color.Transparent)
                    )
                )
        )
        Box(
            modifier = Modifier
                .size(260.dp)
                .align(Alignment.BottomStart)
                .offset(x = (-145).dp, y = 110.dp)
                .clip(CircleShape)
                .background(
                    Brush.radialGradient(
                        listOf(SplashAccentBlue.copy(alpha = 0.16f), Color.Transparent)
                    )
                )
        )

        Column(
            modifier = Modifier
                .align(Alignment.Center)
                .fillMaxWidth()
                .padding(horizontal = 28.dp)
                .alpha(0.98f),
            horizontalAlignment = Alignment.CenterHorizontally
        ) {
            Box(
                modifier = Modifier
                    .scale(logoScale)
                    .size(logoSize)
                    .shadow(24.dp, RoundedCornerShape(34.dp))
                    .clip(RoundedCornerShape(34.dp))
                    .background(Color(0xFF1B2A41))
                    .border(1.dp, Color.White.copy(alpha = 0.22f), RoundedCornerShape(34.dp))
            ) {
                Image(
                    painter = painterResource(R.drawable.sport_shop_logo),
                    contentDescription = "Logo SportShop",
                    contentScale = ContentScale.Crop,
                    modifier = Modifier.fillMaxSize()
                )
            }

            Spacer(Modifier.height(30.dp))

            Text(
                text = "SPORT SHOP",
                color = Color.White,
                fontSize = 31.sp,
                fontWeight = FontWeight.Black,
                letterSpacing = 3.5.sp,
                textAlign = TextAlign.Center
            )

            Spacer(Modifier.height(12.dp))

            Box(
                modifier = Modifier
                    .width(48.dp)
                    .height(3.dp)
                    .clip(CircleShape)
                    .background(Brush.horizontalGradient(listOf(SplashAccentBlue, SplashAccentOrange)))
            )

            Spacer(Modifier.height(14.dp))

            Text(
                text = "Sepatu Pelajar Premium",
                color = Color.White,
                fontSize = 16.sp,
                fontWeight = FontWeight.SemiBold,
                letterSpacing = 0.35.sp,
                textAlign = TextAlign.Center
            )

            Spacer(Modifier.height(7.dp))

            Text(
                text = "Nyaman bergerak, siap meraih prestasi",
                color = Color.White.copy(alpha = 0.72f),
                fontSize = 12.sp,
                fontWeight = FontWeight.Medium,
                letterSpacing = 0.2.sp,
                textAlign = TextAlign.Center
            )

            Spacer(Modifier.height(42.dp))

            Row(
                horizontalArrangement = Arrangement.spacedBy(8.dp),
                verticalAlignment = Alignment.CenterVertically
            ) {
                repeat(3) { index ->
                    Box(
                        modifier = Modifier
                            .size(if (index == 1) 9.dp else 7.dp)
                            .alpha(if (index == 1) dotAlpha else 1f - (dotAlpha * 0.45f))
                            .clip(CircleShape)
                            .background(Color.White.copy(alpha = 0.92f))
                    )
                }
            }
        }

        Text(
            text = "v1.0  •  SPORTSHOP",
            color = Color.White.copy(alpha = 0.58f),
            fontSize = 10.sp,
            fontWeight = FontWeight.Medium,
            letterSpacing = 1.1.sp,
            modifier = Modifier
                .align(Alignment.BottomCenter)
                .padding(bottom = 22.dp)
        )
    }
}
