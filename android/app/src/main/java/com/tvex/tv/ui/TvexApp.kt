package com.tvex.tv.ui

import android.content.pm.PackageManager
import android.content.res.Configuration
import androidx.activity.compose.BackHandler
import androidx.compose.foundation.background
import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.WindowInsets
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.layout.safeDrawingPadding
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Favorite
import androidx.compose.material.icons.filled.Home
import androidx.compose.material.icons.automirrored.filled.List
import androidx.compose.material.icons.filled.Search
import androidx.compose.material.icons.filled.Settings
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.NavigationBar
import androidx.compose.material3.NavigationBarItem
import androidx.compose.material3.NavigationBarItemDefaults
import androidx.compose.material3.Scaffold
import androidx.compose.material3.SnackbarHost
import androidx.compose.material3.SnackbarHostState
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.remember
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.platform.LocalUriHandler
import androidx.compose.ui.semantics.contentDescription
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.tvex.tv.ui.screens.CatalogScreen
import com.tvex.tv.ui.screens.ContinueScreen
import com.tvex.tv.ui.screens.DetailScreen
import com.tvex.tv.ui.screens.DeviceCodeScreen
import com.tvex.tv.ui.screens.FavoritesScreen
import com.tvex.tv.ui.screens.HistoryScreen
import com.tvex.tv.ui.screens.HomeScreen
import com.tvex.tv.ui.screens.LoginScreen
import com.tvex.tv.ui.screens.PlayerScreen
import com.tvex.tv.ui.screens.ProfilesScreen
import com.tvex.tv.ui.screens.SearchScreen
import com.tvex.tv.ui.screens.SettingsScreen

private data class NavItem(
    val label: String,
    val icon: ImageVector,
    val screen: Screen,
    val onClick: () -> Unit,
)

@Composable
fun TvexApp(vm: TvexViewModel) {
    val state by vm.state.collectAsState()
    val playerState by vm.playerState.collectAsState()
    val context = LocalContext.current
    val uriHandler = LocalUriHandler.current
    val isTv = remember {
        val pm = context.packageManager
        pm.hasSystemFeature(PackageManager.FEATURE_LEANBACK) ||
            (context.resources.configuration.uiMode and Configuration.UI_MODE_TYPE_MASK) ==
            Configuration.UI_MODE_TYPE_TELEVISION
    }

    val navItems = remember(vm) {
        listOf(
            NavItem("Início", Icons.Filled.Home, Screen.Home) { vm.openHome() },
            NavItem("Busca", Icons.Filled.Search, Screen.Search) { vm.openSearch() },
            NavItem("Favoritos", Icons.Filled.Favorite, Screen.Favorites) { vm.openFavorites() },
            NavItem("Histórico", Icons.AutoMirrored.Filled.List, Screen.History) { vm.openHistory() },
            NavItem("Ajustes", Icons.Filled.Settings, Screen.Settings) { vm.openSettings() },
        )
    }

    TvexTheme(isTv) {
        ProvideBaseUrl(state.baseUrl) {
            Box(
                modifier = Modifier
                    .fillMaxSize()
                    .background(TvexBg),
            ) {
                BackHandler(
                    enabled = playerState != null || (!state.booting && (
                        state.canGoBack ||
                            state.screen == Screen.Settings ||
                            state.screen == Screen.Search ||
                            state.screen == Screen.Favorites ||
                            state.screen == Screen.Continue ||
                            state.screen == Screen.History
                        )),
                ) {
                    if (playerState != null) {
                        vm.closePlayer(report = true)
                    } else if (!vm.back() && state.screen != Screen.Home && state.screen != Screen.Login) {
                        vm.openHome()
                    }
                }
                if (playerState != null) {
                    PlayerScreen(vm, playerState!!, isTv)
                } else {
                    Box(
                        modifier = Modifier
                            .fillMaxSize()
                            .background(TvexBg)
                            .safeDrawingPadding(),
                    ) {
                        if (state.booting) {
                            Splash()
                        } else {
                            AppShell(vm, state, isTv, navItems)
                        }
                    }
                }

                if (state.showUpdateDialog && state.updateInfo != null) {
                    val update = state.updateInfo!!
                    AlertDialog(
                        onDismissRequest = { vm.dismissUpdateDialog() },
                        title = { Text("Nova versão disponível") },
                        text = {
                            Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                                Text("TVEX ${update.versionName} (build ${update.versionCode})")
                                if (update.notes.isNotBlank()) {
                                    Text(update.notes, color = TvexMuted)
                                }
                            }
                        },
                        confirmButton = {
                            TextButton(
                                onClick = {
                                    runCatching { uriHandler.openUri(update.downloadUrl) }
                                    vm.dismissUpdateDialog()
                                },
                            ) { Text("Baixar atualização") }
                        },
                        dismissButton = {
                            TextButton(onClick = { vm.dismissUpdateDialog() }) { Text("Agora não") }
                        },
                        containerColor = TvexSurface,
                        textContentColor = TvexText,
                        titleContentColor = TvexText,
                    )
                }

                if (state.clearHistoryConfirm) {
                    AlertDialog(
                        onDismissRequest = { vm.cancelClearHistory() },
                        title = { Text("Limpar histórico?") },
                        text = { Text("Todo o histórico de reprodução deste perfil será removido.") },
                        confirmButton = {
                            TextButton(onClick = { vm.clearHistory() }) { Text("Limpar") }
                        },
                        dismissButton = {
                            TextButton(onClick = { vm.cancelClearHistory() }) { Text("Cancelar") }
                        },
                        containerColor = TvexSurface,
                        textContentColor = TvexText,
                        titleContentColor = TvexText,
                    )
                }
            }
        }
    }
}

@Composable
private fun AppShell(
    vm: TvexViewModel,
    state: AppState,
    isTv: Boolean,
    navItems: List<NavItem>,
) {
    val snackbarHostState = remember { SnackbarHostState() }
    LaunchedEffect(state.snackbar) {
        val message = state.snackbar
        if (message != null) {
            snackbarHostState.showSnackbar(message)
            vm.consumeSnackbar()
        }
    }
    val showNav = state.hasToken && state.activeProfile != null && when (state.screen) {
        Screen.Home, Screen.Search, Screen.Favorites, Screen.Continue, Screen.History, Screen.Settings -> true
        else -> false
    }
    Scaffold(
        modifier = Modifier.fillMaxSize(),
        containerColor = TvexBg,
        contentWindowInsets = WindowInsets(0, 0, 0, 0),
        snackbarHost = { SnackbarHost(snackbarHostState) },
        topBar = {
            if (showNav && isTv) {
                Surface(color = TvexSurface, contentColor = TvexText) {
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .horizontalScroll(rememberScrollState())
                            .padding(horizontal = 12.dp, vertical = 8.dp),
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.spacedBy(8.dp),
                    ) {
                        Text(
                            text = "TVEX",
                            color = TvexAccent,
                            fontWeight = FontWeight.ExtraBold,
                            fontSize = 20.sp,
                            modifier = Modifier.padding(end = 8.dp),
                        )
                        navItems.forEach { item ->
                            TvexButton(
                                label = item.label,
                                onClick = { if (state.screen != item.screen) item.onClick() },
                                primary = state.screen == item.screen,
                                compact = true,
                            )
                        }
                        Spacer(Modifier.weight(1f))
                        Text(
                            text = state.activeProfile.name,
                            color = TvexMuted,
                            style = MaterialTheme.typography.labelLarge,
                            modifier = Modifier.padding(start = 12.dp),
                        )
                    }
                }
            }
        },
        bottomBar = {
            if (showNav && !isTv) {
                NavigationBar(containerColor = TvexSurface, contentColor = TvexText) {
                    navItems.forEach { item ->
                        val selected = state.screen == item.screen
                        NavigationBarItem(
                            selected = selected,
                            onClick = { if (!selected) item.onClick() },
                            icon = {
                                Icon(
                                    imageVector = item.icon,
                                    contentDescription = item.label,
                                )
                            },
                            label = { Text(item.label) },
                            colors = NavigationBarItemDefaults.colors(
                                selectedIconColor = TvexAccent,
                                selectedTextColor = TvexAccent,
                                indicatorColor = TvexBlue.copy(alpha = 0.28f),
                                unselectedIconColor = TvexMuted,
                                unselectedTextColor = TvexMuted,
                            ),
                        )
                    }
                }
            }
        },
    ) { padding ->
        Box(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding),
        ) {
            when (val screen = state.screen) {
                Screen.Login -> LoginScreen(vm, state, isTv)
                Screen.DeviceCode -> DeviceCodeScreen(vm, state, isTv)
                Screen.Profiles -> ProfilesScreen(vm, state, isTv)
                Screen.Home -> HomeScreen(vm, state.page, isTv)
                is Screen.Catalog -> CatalogScreen(vm, screen, state.page, isTv)
                is Screen.Detail -> DetailScreen(vm, state.page, isTv)
                Screen.Search -> SearchScreen(vm, state.page, isTv)
                Screen.Favorites -> FavoritesScreen(vm, state.page)
                Screen.Continue -> ContinueScreen(vm, state.page)
                Screen.History -> HistoryScreen(vm, state.page)
                Screen.Settings -> SettingsScreen(vm, state, state.page)
            }
        }
    }
}

@Composable
private fun Splash() {
    Box(
        modifier = Modifier
            .fillMaxSize()
            .semantics { contentDescription = "screen:splash" },
        contentAlignment = Alignment.Center,
    ) {
        Column(horizontalAlignment = Alignment.CenterHorizontally) {
            Text(
                text = "TVEX",
                color = TvexText,
                fontSize = 42.sp,
                fontWeight = FontWeight.ExtraBold,
            )
            Spacer(Modifier.padding(8.dp))
            CircularProgressIndicator(color = TvexAccent)
        }
    }
}
