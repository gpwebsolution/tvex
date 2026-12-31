package com.tvex.tv.ui.screens

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.semantics.contentDescription
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.unit.dp
import com.tvex.tv.data.FavoriteEntry
import com.tvex.tv.data.HistoryEntry
import com.tvex.tv.player.TimeFormat
import com.tvex.tv.ui.EmptyState
import com.tvex.tv.ui.EntryRow
import com.tvex.tv.ui.ErrorState
import com.tvex.tv.ui.LoadingState
import com.tvex.tv.ui.PageState
import com.tvex.tv.ui.ScreenHeader
import com.tvex.tv.ui.TvexBg
import com.tvex.tv.ui.TvexButton
import com.tvex.tv.ui.TvexViewModel

@Composable
fun FavoritesScreen(vm: TvexViewModel, page: PageState) {
    Column(
        modifier = Modifier
            .fillMaxSize()
            .background(TvexBg)
            .semantics { contentDescription = "screen:favorites" },
    ) {
        ScreenHeader(
            title = "Favoritos",
            onBack = { vm.back() },
            subtitle = (page as? PageState.Favorites)?.let { "${it.entries.size} salvos" },
        )
        when (page) {
            PageState.Loading -> LoadingState("Carregando favoritos...")
            is PageState.Error -> ErrorState(
                message = page.message,
                onRetry = { vm.retry() },
                onBack = { vm.back() },
                onLogout = if (page.allowLogout) ({ vm.logout() }) else null,
            )
            is PageState.Favorites -> {
                if (page.entries.isEmpty()) {
                    EmptyState("Você ainda não adicionou favoritos.")
                } else {
                    LazyColumn(
                        modifier = Modifier.fillMaxSize(),
                        contentPadding = PaddingValues(16.dp),
                        verticalArrangement = Arrangement.spacedBy(10.dp),
                    ) {
                        items(page.entries, key = { it.id }) { entry ->
                            FavoriteRow(entry = entry, vm = vm)
                        }
                    }
                }
            }
            else -> LoadingState()
        }
    }
}

@Composable
private fun FavoriteRow(entry: FavoriteEntry, vm: TvexViewModel) {
    val item = entry.item ?: return
    EntryRow(
        title = item.displayTitle(),
        subtitle = listOfNotNull(
            when (item.type) {
                "movie" -> "Filme"
                "series" -> "Série"
                "channel" -> "Canal"
                else -> item.type
            },
            item.metaLine().takeIf { it.isNotBlank() },
        ).joinToString(" · "),
        posterUrl = item.imageUrl(),
        actionLabel = if (item.type == "movie" || item.type == "channel") "Assistir" else "Detalhes",
        onAction = { vm.openFavoriteEntry(entry) },
        secondaryLabel = if (item.type == "movie" || item.type == "channel") "Detalhes" else null,
        onSecondary = if (item.type == "movie" || item.type == "channel") {
            { vm.openItem(item) }
        } else null,
        trailingLabel = "Remover",
        onTrailing = { vm.removeFavorite(entry.id) },
    )
}

@Composable
fun ContinueScreen(vm: TvexViewModel, page: PageState) {
    Column(
        modifier = Modifier
            .fillMaxSize()
            .background(TvexBg)
            .semantics { contentDescription = "screen:continue" },
    ) {
        ScreenHeader(
            title = "Continuar assistindo",
            onBack = { vm.back() },
            actions = {
                TvexButton(label = "Histórico", onClick = { vm.openHistory() }, primary = false, compact = true)
            },
        )
        when (page) {
            PageState.Loading -> LoadingState("Carregando...")
            is PageState.Error -> ErrorState(
                message = page.message,
                onRetry = { vm.retry() },
                onBack = { vm.back() },
                onLogout = if (page.allowLogout) ({ vm.logout() }) else null,
            )
            is PageState.Continue -> {
                if (page.entries.isEmpty()) {
                    EmptyState("Nada em andamento por aqui.")
                } else {
                    LazyColumn(
                        modifier = Modifier.fillMaxSize(),
                        contentPadding = PaddingValues(16.dp),
                        verticalArrangement = Arrangement.spacedBy(10.dp),
                    ) {
                        items(page.entries, key = { it.id }) { entry ->
                            HistoryRow(
                                entry = entry,
                                vm = vm,
                                onOpen = { vm.openContinueEntry(entry) },
                                onRemove = { vm.removeHistory(entry.id, fromHistory = false) },
                            )
                        }
                    }
                }
            }
            else -> LoadingState()
        }
    }
}

@Composable
fun HistoryScreen(vm: TvexViewModel, page: PageState) {
    Column(
        modifier = Modifier
            .fillMaxSize()
            .background(TvexBg)
            .semantics { contentDescription = "screen:history" },
    ) {
        ScreenHeader(
            title = "Histórico",
            onBack = { vm.back() },
            actions = {
                TvexButton(label = "Limpar", onClick = { vm.askClearHistory() }, primary = false, compact = true)
            },
        )
        when (page) {
            PageState.Loading -> LoadingState("Carregando histórico...")
            is PageState.Error -> ErrorState(
                message = page.message,
                onRetry = { vm.retry() },
                onBack = { vm.back() },
                onLogout = if (page.allowLogout) ({ vm.logout() }) else null,
            )
            is PageState.History -> {
                if (page.entries.isEmpty()) {
                    EmptyState("Seu histórico está vazio.")
                } else {
                    LazyColumn(
                        modifier = Modifier.fillMaxSize(),
                        contentPadding = PaddingValues(16.dp),
                        verticalArrangement = Arrangement.spacedBy(10.dp),
                    ) {
                        items(page.entries, key = { it.id }) { entry ->
                            HistoryRow(
                                entry = entry,
                                vm = vm,
                                onOpen = { vm.openHistoryEntry(entry) },
                                onRemove = { vm.removeHistory(entry.id, fromHistory = true) },
                            )
                        }
                    }
                }
            }
            else -> LoadingState()
        }
    }
}

@Composable
private fun HistoryRow(
    entry: HistoryEntry,
    vm: TvexViewModel,
    onOpen: () -> Unit,
    onRemove: () -> Unit,
) {
    val item = entry.item ?: return
    val details = buildList {
        item.metaLine().takeIf { it.isNotBlank() }?.let(::add)
        if (entry.duration > 0) {
            add("${TimeFormat.clock(entry.position * 1000L)} de ${TimeFormat.clock(entry.duration * 1000L)}")
        }
        if (entry.progress > 0) add("${entry.progress}%")
    }.joinToString(" · ")
    EntryRow(
        title = item.displayTitle(),
        subtitle = details,
        posterUrl = item.imageUrl(),
        actionLabel = if (entry.type == "channel" || item.type == "channel") "Abrir" else "Assistir",
        onAction = onOpen,
        secondaryLabel = if (item.type == "movie" || item.type == "series" || item.type == "channel") "Detalhes" else null,
        onSecondary = if (item.type == "movie" || item.type == "series" || item.type == "channel") {
            { vm.openItem(item) }
        } else null,
        trailingLabel = "Remover",
        onTrailing = onRemove,
        progressPercent = entry.progress.takeIf { it > 0 },
    )
}
