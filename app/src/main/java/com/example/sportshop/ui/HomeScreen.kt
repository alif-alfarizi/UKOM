package com.example.sportshop.ui

import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.*
import androidx.compose.runtime.Composable
import androidx.compose.runtime.remember
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import coil.compose.AsyncImage
import com.example.sportshop.R

@Composable
fun HomeScreen() {
    Column(
        modifier = Modifier
            .fillMaxSize()
            .background(Color(0xFFF8F6F6))
            .verticalScroll(rememberScrollState())
    ) {
        HomeHeader()
        FlashSaleHero()
        CategorySection()
        NewArrivalsSection()
        Spacer(modifier = Modifier.height(80.dp)) // For bottom nav bar
    }
    BottomNavBar()
}

@Composable
fun HomeHeader() {
    Surface(
        shadowElevation = 4.dp,
        color = Color(0xFFF8F6F6),
        modifier = Modifier.fillMaxWidth()
    ) {
        Row(
            modifier = Modifier
                .padding(16.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            TextField(
                value = "",
                onValueChange = {},
                placeholder = { Text("Search for gear...") },
                leadingIcon = { Icon(Icons.Default.Search, contentDescription = null) },
                modifier = Modifier.weight(1f),
                shape = CircleShape,
                colors = TextFieldDefaults.textFieldColors(
                    containerColor = Color.White,
                    unfocusedIndicatorColor = Color.Transparent,
                    focusedIndicatorColor = Color.Transparent
                )
            )
            Spacer(modifier = Modifier.width(12.dp))
            Box {
                IconButton(onClick = {}) {
                    Icon(Icons.Default.Notifications, contentDescription = null)
                }
                Box(
                    modifier = Modifier
                        .size(10.dp)
                        .background(Color(0xFFEC131E), CircleShape)
                        .align(Alignment.TopEnd)
                ) {}
            }
        }
    }
}

@Composable
fun FlashSaleHero() {
    Box(
        modifier = Modifier
            .padding(16.dp)
            .fillMaxWidth()
            .aspectRatio(16f / 9f)
            .clip(RoundedCornerShape(20.dp))
    ) {
        AsyncImage(
            model = "https://lh3.googleusercontent.com/aida-public/AB6AXuCfFs6WWxmwtATB27dvloL3irWXJKQ3PwFIuN1m6aJZ5wsq2dNly_hUoH6t8JVXj4uK2WufTYLh5x8HhJpbov7y_WPpBIvjQa_6KHkQZ2uXuvPgKDw8hGVl4En_3-zJ_7SDHu2p89NJTIx_ycy-r8mTXTmGZ4yrhpzdjt6EtSNiEVCm1FhMgLiS8DRPlUcanbq8_DduqFrrHv8wLzwIEHsLsuBH7GDiWBITPoioJ0EqHs594Ik73OHKP1eNnfR7OAxn0oC7HuZnpVQ",
            contentDescription = null,
            contentScale = ContentScale.Crop,
            modifier = Modifier.matchParentSize()
        )
        Box(
            modifier = Modifier
                .matchParentSize()
                .background(
                    brush = androidx.compose.ui.graphics.Brush.verticalGradient(
                        colors = listOf(Color.Black.copy(alpha = 0.8f), Color.Transparent),
                        startY = Float.POSITIVE_INFINITY,
                        endY = 0f
                    )
                )
        )
        Column(
            modifier = Modifier
                .align(Alignment.BottomStart)
                .padding(16.dp)
        ) {
            Text(
                text = "FLASH SALE",
                color = Color.White,
                fontSize = 10.sp,
                fontWeight = FontWeight.Bold,
                modifier = Modifier
                    .background(Color(0xFFEC131E), RoundedCornerShape(8.dp))
                    .padding(horizontal = 8.dp, vertical = 2.dp)
            )
            Text(
                text = "SPEED DEALS",
                color = Color.White,
                fontSize = 24.sp,
                fontWeight = FontWeight.Bold,
                modifier = Modifier.padding(top = 4.dp)
            )
            Text(
                text = "Up to 50% off performance gear",
                color = Color(0xFFCCCCCC),
                fontSize = 14.sp,
                modifier = Modifier.padding(top = 2.dp, bottom = 8.dp)
            )
            Row(
                verticalAlignment = Alignment.CenterVertically
            ) {
                TimerBox("02", "Hrs")
                Spacer(modifier = Modifier.width(8.dp))
                TimerBox("45", "Min")
                Spacer(modifier = Modifier.width(8.dp))
                TimerBox("12", "Sec", highlight = true)
            }
        }
        Button(
            onClick = {},
            colors = ButtonDefaults.buttonColors(containerColor = Color.White),
            modifier = Modifier
                .align(Alignment.BottomEnd)
                .padding(16.dp),
            shape = CircleShape
        ) {
            Text("Shop Now", color = Color.Black, fontWeight = FontWeight.Bold)
        }
    }
}

@Composable
fun TimerBox(time: String, label: String, highlight: Boolean = false) {
    Column(horizontalAlignment = Alignment.CenterHorizontally) {
        Box(
            modifier = Modifier
                .size(40.dp)
                .clip(RoundedCornerShape(10.dp))
                .background(if (highlight) Color(0xFFEC131E) else Color.White.copy(alpha = 0.2f)),
            contentAlignment = Alignment.Center
        ) {
            Text(
                text = time,
                color = Color.White,
                fontWeight = FontWeight.Bold
            )
        }
        Text(
            text = label,
            color = Color(0xFFCCCCCC),
            fontSize = 10.sp,
            modifier = Modifier.padding(top = 2.dp)
        )
    }
}

@Composable
fun CategorySection() {
    Column(modifier = Modifier.padding(vertical = 16.dp)) {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = 16.dp),
            horizontalArrangement = Arrangement.SpaceBetween,
            verticalAlignment = Alignment.CenterVertically
        ) {
            Text("Categories", fontWeight = FontWeight.Bold, fontSize = 18.sp)
            Text("View All", color = Color(0xFFEC131E), fontSize = 12.sp, fontWeight = FontWeight.Bold)
        }
        val categories = remember {
            listOf(
                Category("Football", "https://lh3.googleusercontent.com/aida-public/AB6AXuD0E-om9TH1D5dXeAYiYod2UXH_9kahxlAnzFq8YLwnlOa_J0VUrVxK5T0fIIWrQXQEyvgiqtF_1cZJ8g4wvtpWhFdZ_jRb707yBatSk3yonDIDWKTP-EhDenaBy7k20Bn4gPvOusWIBzaU0oyuub7dgnR3b2JRUAVPKHHZlLJRG5fayQeEEqryrDsshuaI7oE9fv9kgBLXk0hTszayHZbg2SVOd9keBUgdu2-cPgbDAmruL1bLD1XQGdSh8zrpYY16r_j8wywFJtQ"),
                Category("Basketball", "https://lh3.googleusercontent.com/aida-public/AB6AXuCQ8BU2A75uFyyh_2ZZ2hqc8DZmwy3x_FRuSignZzfWLcnznnvjjI3BQMdnJ7oACgSuuKj4_SdTCs77VVKblWZ1BGbG8ku_gP21-tYtL5ETeIoZjHPhlJitqojeNKYP5HYwNQM4oMVUY3wd78jIiP3quGlgbs_ZdIL__HsWpIv_On5VzlGFm0XCPqhqjdLZj4CQ_2-Bj2ZZKgRD0elspUZD6xYjH9NjaFuZ_r7cy0h4yljS71RG-sog3R6hSmiOmpWGG4q91JfXAIQ"),
                Category("Running", "https://lh3.googleusercontent.com/aida-public/AB6AXuDxxU974CZM1g0TCKKzjiO3p2IL5I_waWjdEZnoQNRNxxzWDaVFfB_EjZu6nhyhkV7RUYTJx0F20PNNptvtSCX054H3QA51XoUM7MRPdZB2V1ybQOnc30-FB7APPOfx-eLlJ1fzdRanjyvz14Hc7XHnxzBHb3YTLxnOZxXEp6sXXX53xcWvnjww5hjAlc1NxoqIXkHxx-8sEihUu49Ob9VqEZCpP-wyWeAmvl0m57Fsp61kOzvlxZjklsEhQ08OIUosWttmKd1P4iM"),
                Category("Fitness", "https://lh3.googleusercontent.com/aida-public/AB6AXuAfa3-o8w3sHSAnOKAHgFOPNCvRz0gaEaowQdfNU45cgipZJV7o_U4NOPZ3Kw2cuKf9RUPQzwIceLGw_9oL6yOVj3sShq8FMyb2QZHw0MQL2b46CGBlj1SZnCWWeqHOIqfwBOj9Z4A4pk3b4r_uuQQ_8YecAmUJvK2HcnRslPW-mEEBTDF4uGtpWbSi4B5iMJKHOXiu8GaiDX6Hb3n2Cs_tfBqkb0hC3t_TEfnzMxvoPQVxQBHV26-F59p_I1DhvyTi41QjqBpuEQU"),
                Category("Yoga", "https://lh3.googleusercontent.com/aida-public/AB6AXuCoiT-3xa_gDEH7mG69PhXj2hpQh8e_z2xIat4NByXrhVzoMUWdSkT9E3WzKjOAK98oxOBAsic9GynYGAqqMdIRfVVNdHWvMKqctugTXl1IBPaYftikaGwB_3MOGCv8g7ZQ-IVUMKGb5zyYtMYjQlFhZ4aVpf4b1LMJE8gSiIC-6o4c8fCcIi0oXVfB-CV0CRfuVQeVh3ui-jXcfT59Td9KJ_J11b4r5BTlOaUq73jD4uJiaae1MZPt46VzPB-5BwKEtpdlYopVSpc")
            )
        }
        LazyRow(
            modifier = Modifier.padding(top = 8.dp),
            horizontalArrangement = Arrangement.spacedBy(16.dp),
            contentPadding = PaddingValues(horizontal = 16.dp)
        ) {
            items(categories) { category ->
                Column(horizontalAlignment = Alignment.CenterHorizontally) {
                    AsyncImage(
                        model = category.imageUrl,
                        contentDescription = category.name,
                        modifier = Modifier
                            .size(64.dp)
                            .clip(CircleShape)
                            .background(Color(0xFFF3F3F3)),
                        contentScale = ContentScale.Crop
                    )
                    Text(category.name, fontSize = 12.sp, fontWeight = FontWeight.Medium)
                }
            }
        }
    }
}

data class Category(val name: String, val imageUrl: String)

@Composable
fun NewArrivalsSection() {
    Column(modifier = Modifier.padding(horizontal = 16.dp, vertical = 8.dp)) {
        Text("New Arrivals", fontWeight = FontWeight.Bold, fontSize = 18.sp, modifier = Modifier.padding(bottom = 8.dp))
        val products = remember {
            listOf(
                Product("Aero-Stride Pro", "Running", "https://lh3.googleusercontent.com/aida-public/AB6AXuCRPAOUHEaozi7pna_71GSZ3X_V1JQwYKos3KuiddOcQ63DICAgjgjcfFa1FY8h3ADE5tvxOMz2o53KI790-0927Nh1G4qTMySFgvJtfvvf-_Shu9nS4cSkiE4UYijieg-6shQhU0MHP-iyyS7Jdmyd7z4eNDd1wrFZyGiXxUlTPh-Q7PFdaQdJy6qLytQPCHifA8oHy_Xgh45Jdjsdq87sAdeRfbxSNBOnfYA4ueT1WU9JrwH1lB3o-nYnx6mme2fo1uxByi1vagQ", "$120.00", "$150.00", true, "-20%"),
                Product("Elite V-Jersey", "Football", "https://lh3.googleusercontent.com/aida-public/AB6AXuAOfjuz3bJjQU-HNnWHid4GSK8xxkQBLuwK-J6uN6Q6NSfDUzFYVU-xZVci2Fbh8-02ds3jSIwLD6Z58RgtV8Rs32BQQ_tFD3z_BeY-mchCOA0ASisKSqRDp8lOIy9bosye1x0h3VsLXfrRbmUjDu6nGSwVp3oWUG-25c9LTRElFBzwwLhYj7zuNqHFBw-wu8LyW0_TgEmAk-bV3MZw3adYh_vWIfZKR0V7NBeUDSHS6MOcnamm6QCgz3zO6emPBuOAaSNFNCJRlAk", "$45.00", null, false, "New"),
                Product("Court Legend X", "Basketball", "https://lh3.googleusercontent.com/aida-public/AB6AXuC5fhH7xZYlBRRpj7M3gQrwkkaCpGUz03reABrfz8hS5bFx9M1l87iPgJROWiRuChqP_Rh-GEQ1nwIaPxB6vUuhhuma4YQqj8kgDlE_DxiGSGQ9-WZ289-B0C7OCLckfjHf1lCAUVan5ZwRB1ZGWX4Yt7xVRKJaPQMJRjZBufvnpsNpj1wDMmwh13Xu8a0v_tvMFYEMTSy-3zUbplJ8tDpApLTvkSBJ3lT_rMTm0JzNLEEW0sGJGgTF_PykzoTidg7sHIRHTQ_bvCY", "$85.00", "$100.00", true, "-15%"),
                Product("Hydra-Core Flask", "Accessories", "https://lh3.googleusercontent.com/aida-public/AB6AXuAN-124OMfXUR3mR-_cMp_OXivrZs-UM8FFFizHZHQgCtD7aK3axAae-T3QiROA2R3f_9e8H1T65Xj3YcLu3YLMA7gSQJ6invYMJD_yNq6ZIsRB_LBxLDVqhW2RB0z2fc38CO-nggx9uLORsT-bKvedUBsYwuTnahRjbJPxZ1gLyMTLSyJuFBjhNN3XNyLAbwwOHCLZCxzmHxiHD9TytvcvpKdQ25opCynauWEGMKGtLwxjXVDiu35gbftDHh3W6yYys0kD7gMTUyU", "$24.99", null, false, null)
            )
        }
        androidx.compose.foundation.lazy.LazyVerticalGrid(
            columns = androidx.compose.foundation.lazy.grid.GridCells.Fixed(2),
            verticalArrangement = Arrangement.spacedBy(12.dp),
            horizontalArrangement = Arrangement.spacedBy(12.dp),
            modifier = Modifier.heightIn(max = 600.dp)
        ) {
            items(products.size) { i ->
                ProductCard(product = products[i])
            }
        }
    }
}

data class Product(
    val name: String,
    val category: String,
    val imageUrl: String,
    val price: String,
    val oldPrice: String?,
    val hasDiscount: Boolean,
    val badge: String?
)

@Composable
fun ProductCard(product: Product) {
    Card(
        shape = RoundedCornerShape(16.dp),
        modifier = Modifier.fillMaxWidth(),
        elevation = CardDefaults.cardElevation(4.dp)
    ) {
        Box(modifier = Modifier.aspectRatio(4f / 5f)) {
            AsyncImage(
                model = product.imageUrl,
                contentDescription = product.name,
                contentScale = ContentScale.Crop,
                modifier = Modifier.fillMaxSize()
            )
            if (product.badge != null) {
                Text(
                    text = product.badge,
                    color = Color.White,
                    fontSize = 10.sp,
                    fontWeight = FontWeight.Bold,
                    modifier = Modifier
                        .background(
                            if (product.hasDiscount) Color(0xFFEC131E) else Color(0xFF222222),
                            RoundedCornerShape(8.dp)
                        )
                        .padding(horizontal = 8.dp, vertical = 2.dp)
                        .align(Alignment.TopStart)
                        .padding(8.dp)
                )
            }
            IconButton(
                onClick = {},
                modifier = Modifier.align(Alignment.TopEnd)
            ) {
                Icon(Icons.Default.FavoriteBorder, contentDescription = null)
            }
        }
        Column(modifier = Modifier.padding(12.dp)) {
            Text(product.category.uppercase(), color = Color.Gray, fontSize = 10.sp)
            Text(product.name, fontWeight = FontWeight.Bold, fontSize = 14.sp, maxLines = 1)
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.SpaceBetween,
                verticalAlignment = Alignment.CenterVertically
            ) {
                Column {
                    Text(product.price, color = if (product.hasDiscount) Color(0xFFEC131E) else Color.Black, fontWeight = FontWeight.Bold)
                    if (product.oldPrice != null) {
                        Text(product.oldPrice, color = Color.Gray, fontSize = 10.sp, textAlign = TextAlign.Start, textDecoration = androidx.compose.ui.text.style.TextDecoration.LineThrough)
                    }
                }
                IconButton(onClick = {}) {
                    Icon(Icons.Default.AddShoppingCart, contentDescription = null)
                }
            }
        }
    }
}

@Composable
fun BottomNavBar() {
    Box(
        modifier = Modifier
            .fillMaxWidth()
            .height(64.dp)
            .background(Color.White)
            .align(Alignment.BottomCenter)
    ) {
        Row(
            modifier = Modifier
                .fillMaxSize()
                .padding(horizontal = 32.dp),
            horizontalArrangement = Arrangement.SpaceBetween,
            verticalAlignment = Alignment.CenterVertically
        ) {
            BottomNavItem("Home", true)
            BottomNavItem("Discover")
            BottomNavItem("Cart", badgeCount = 3)
            BottomNavItem("Profile")
        }
    }
}

@Composable
fun BottomNavItem(label: String, selected: Boolean = false, badgeCount: Int = 0) {
    Column(horizontalAlignment = Alignment.CenterHorizontally) {
        Box {
            Icon(
                imageVector = when (label) {
                    "Home" -> Icons.Default.Home
                    "Discover" -> Icons.Default.Explore
                    "Cart" -> Icons.Default.ShoppingBag
                    "Profile" -> Icons.Default.Person
                    else -> Icons.Default.Home
                },
                contentDescription = label,
                tint = if (selected) Color(0xFFEC131E) else Color.Gray
            )
            if (badgeCount > 0) {
                Box(
                    modifier = Modifier
                        .size(14.dp)
                        .background(Color(0xFFEC131E), CircleShape)
                        .align(Alignment.TopEnd),
                    contentAlignment = Alignment.Center
                ) {
                    Text(badgeCount.toString(), color = Color.White, fontSize = 8.sp)
                }
            }
        }
        Text(label, fontSize = 10.sp, color = if (selected) Color(0xFFEC131E) else Color.Gray, fontWeight = if (selected) FontWeight.Bold else FontWeight.Normal)
    }
}
