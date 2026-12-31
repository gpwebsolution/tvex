package com.tvex.tv.ui.screens

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.semantics.contentDescription
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.unit.dp
import androidx.compose.foundation.BorderStroke
import com.tvex.tv.ui.ErrorState
import com.tvex.tv.ui.LoadingState
import com.tvex.tv.ui.PageState
import com.tvex.tv.ui.ScreenHeader
import com.tvex.tv.ui.TvexBg
import com.tvex.tv.ui.TvexBorder
import com.tvex.tv.ui.TvexButton
import com.tvex.tv.ui.TvexCard
import com.tvex.tv.ui.TvexMuted
import com.tvex.tv.ui.TvexText
import com.tvex.tv.ui.TvexViewModel
import com.tvex.tv.ui.AppState

@Composable
fun SettingsScreen(
    vm: TvexViewModel,
    state: AppState,
    page: PageState,
) {
    Column(
        modifier = Modifier
            .fillMaxSize()
            .background(TvexBg)
            .semantics { contentDescription = "screen:settings" },
    ) {
        ScreenHeader(title = "Configurações", onBack = { vm.back() })
        when (page) {
            PageState.Loading -> LoadingState()
            is PageState.Error -> ErrorState(
                message = page.message,
                onRetry = { vm.retry() },
                onBack = { vm.back() },
                onLogout = if (page.allowLogout) ({ vm.logout() }) else null,
            )
            is PageState.Settings -> Column(
                modifier = Modifier
                    .fillMaxSize()
                    .verticalScroll(rememberScrollState())
                    .padding(16.dp),
                verticalArrangement = Arrangement.spacedBy(14.dp),
            ) {
                SettingsCard(title = "Conta e perfil") {
                    Text(
                        text = state.activeProfile?.name?.let { "Perfil ativo: $it" } ?: "Perfil ativo: --",
                        color = TvexText,
                        style = MaterialTheme.typography.bodyLarge,
                    )
                    state.user?.let { user ->
                        if (user.name.isNotBlank() || user.email.isNotBlank()) {
                            Text(
                                text = listOf(user.name, user.email).filter { it.isNotBlank() }.joinToString(" · "),
                                color = TvexMuted,
                                style = MaterialTheme.typography.bodyMedium,
                            )
                        }
                    }
                    Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                        TvexButton(label = "Trocar de perfil", onClick = { vm.switchProfile() }, compact = true)
                        TvexButton(label = "Sair da conta", onClick = { vm.logout() }, primary = false, compact = true)
                    }
                }
                SettingsCard(title = "Atalhos") {
                    Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                        TvexButton(label = "Buscar", onClick = { vm.openSearch() }, primary = false, compact = true)
                        TvexButton(label = "Favoritos", onClick = { vm.openFavorites() }, primary = false, compact = true)
                    }
                    Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                        TvexButton(label = "Continuar", onClick = { vm.openContinue() }, primary = false, compact = true)
                        TvexButton(label = "Histórico", onClick = { vm.openHistory() }, primary = false, compact = true)
                    }
                }
                SettingsCard(title = "Aplicativo") {
                    Text(
                        text = "TVEX ${page.versionName} (build ${page.versionCode})",
                        color = TvexText,
                        style = MaterialTheme.typography.bodyLarge,
                    )
                    Text(
                        text = "Servidor: ${page.baseUrl}",
                        color = TvexMuted,
                        style = MaterialTheme.typography.bodyMedium,
                    )
                    TvexButton(
                        label = "Verificar atualizações",
                        onClick = { vm.checkUpdatesManually() },
                        primary = false,
                        compact = true,
                    )
                    val update = state.updateInfo
                    if (update != null) {
                        Text(
                            text = "Nova versão disponível: ${update.versionName}",
                            color = com.tvex.tv.ui.TvexAccent,
                            style = MaterialTheme.typography.bodyMedium,
                        )
                    }
                }
                Text(
                    text = "Conteúdos exibidos conforme disponibilidade do servidor e autorização de cada perfil.",
                    color = TvexMuted,
                    style = MaterialTheme.typography.labelMedium,
                    modifier = Modifier.padding(horizontal = 4.dp),
                )
            }
            else -> LoadingState()
        }
    }
}

@Composable
private fun SettingsCard(
    title: String,
    content: @Composable () -> Unit,
) {
    Surface(
        modifier = Modifier.fillMaxWidth(),
        shape = RoundedCornerShape(12.dp),
        color = TvexCard,
        contentColor = TvexText,
        border = BorderStroke(1.dp, TvexBorder),
    ) {
        Column(
            modifier = Modifier.padding(14.dp),
            verticalArrangement = Arrangement.spacedBy(10.dp),
        ) {
            Text(text = title, style = MaterialTheme.typography.titleMedium, color = TvexText)
            content()
        }
    }
}
