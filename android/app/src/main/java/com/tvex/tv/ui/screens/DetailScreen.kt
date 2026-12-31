package com.tvex.tv.ui.screens

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.aspectRatio
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalUriHandler
import androidx.compose.ui.semantics.contentDescription
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import com.tvex.tv.data.MediaItem
import com.tvex.tv.ui.EmptyState
import com.tvex.tv.ui.EntryRow
import com.tvex.tv.ui.ErrorState
import com.tvex.tv.ui.LoadingState
import com.tvex.tv.ui.PageState
import com.tvex.tv.ui.ScreenHeader
import com.tvex.tv.ui.TvexAsyncImage
import com.tvex.tv.ui.TvexBg
import com.tvex.tv.ui.TvexButton
import com.tvex.tv.ui.TvexCard
import com.tvex.tv.ui.TvexMuted
import com.tvex.tv.ui.TvexText
import com.tvex.tv.ui.TvexViewModel

@Composable
fun DetailScreen(
    vm: TvexViewModel,
    page: PageState,
    isTv: Boolean,
) {
    Column(
        modifier = Modifier
            .fillMaxSize()
            .background(TvexBg),
    ) {
        when (page) {
            PageState.Loading -> {
                ScreenHeader(title = "Detalhes", onBack = { vm.back() })
                LoadingState()
            }
            is PageState.Error -> {
                ScreenHeader(title = "Detalhes", onBack = { vm.back() })
                ErrorState(
                    message = page.message,
                    onRetry = { vm.retry() },
                    onBack = { vm.back() },
                    onLogout = if (page.allowLogout) ({ vm.logout() }) else null,
                )
            }
            is PageState.Detail -> DetailContent(vm, page, isTv)
            else -> LoadingState()
        }
    }
}

@Composable
private fun DetailContent(
    vm: TvexViewModel,
    page: PageState.Detail,
    isTv: Boolean,
) {
    val item = page.item
    val uriHandler = LocalUriHandler.current
    LazyColumn(
        modifier = Modifier
            .fillMaxSize()
            .semantics { contentDescription = "screen:detail:${item.type}:${item.id}" },
        contentPadding = PaddingValues(bottom = 28.dp),
    ) {
        item(key = "header") {
            Column {
                ScreenHeader(title = item.displayTitle(), onBack = { vm.back() })
                if (isTv) {
                    Row(
                        modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp),
                        horizontalArrangement = Arrangement.spacedBy(20.dp),
                    ) {
                        TvexAsyncImage(
                            url = item.imageUrl(),
                            contentDescription = item.displayTitle(),
                            modifier = Modifier
                                .width(230.dp)
                                .aspectRatio(2f / 3f)
                                .clip(RoundedCornerShape(12.dp)),
                        )
                        Column(
                            modifier = Modifier.weight(1f),
                            verticalArrangement = Arrangement.spacedBy(8.dp),
                        ) {
                            DetailInfo(item)
                            DetailActions(
                                vm = vm,
                                page = page,
                                onTrailer = {
                                    item.trailer_url?.takeIf { it.startsWith("http://") || it.startsWith("https://") }
                                        ?.let { url -> runCatching { uriHandler.openUri(url) } }
                                },
                            )
                        }
                    }
                } else {
                    Box(
                        modifier = Modifier
                            .fillMaxWidth()
                            .height(210.dp),
                    ) {
                        TvexAsyncImage(
                            url = item.backdropUrl() ?: item.imageUrl(),
                            contentDescription = item.displayTitle(),
                            modifier = Modifier.fillMaxSize(),
                        )
                        Box(
                            modifier = Modifier
                                .fillMaxSize()
                                .background(
                                    Brush.verticalGradient(
                                        listOf(Color.Transparent, TvexBg),
                                    ),
                                ),
                        )
                        TvexAsyncImage(
                            url = item.imageUrl(),
                            contentDescription = item.displayTitle(),
                            modifier = Modifier
                                .align(Alignment.BottomStart)
                                .padding(start = 16.dp, bottom = 4.dp)
                                .width(96.dp)
                                .aspectRatio(2f / 3f)
                                .clip(RoundedCornerShape(10.dp)),
                        )
                    }
                    Column(
                        modifier = Modifier.padding(horizontal = 16.dp),
                        verticalArrangement = Arrangement.spacedBy(8.dp),
                    ) {
                        DetailInfo(item)
                        DetailActions(
                            vm = vm,
                            page = page,
                            onTrailer = {
                                item.trailer_url?.takeIf { it.startsWith("http://") || it.startsWith("https://") }
                                    ?.let { url -> runCatching { uriHandler.openUri(url) } }
                            },
                        )
                    }
                }
            }
        }
        if (item.type == "series") {
            if (item.seasons.isEmpty()) {
                item(key = "no-seasons") {
                    EmptyState("Nenhum episódio disponível para esta série.")
                }
            } else {
                item.seasons.forEach { season ->
                    item(key = "season-${season.id}") {
                        Text(
                            text = season.title?.takeIf { it.isNotBlank() }
                                ?: "Temporada ${season.number}",
                            style = MaterialTheme.typography.titleLarge,
                            color = TvexText,
                            modifier = Modifier.padding(horizontal = 16.dp, vertical = 10.dp),
                        )
                    }
                    items(season.episodes, key = { "ep-${it.id}" }) { episode ->
                        val number = episode.number ?: 0
                        EntryRow(
                            title = if (number > 0) "$number. ${episode.displayTitle()}" else episode.displayTitle(),
                            subtitle = buildString {
                                val minutes = episode.runtime
                                if (minutes != null && minutes > 0) append("${minutes} min")
                                val summary = episode.summary()
                                if (summary.isNotBlank()) {
                                    if (isNotEmpty()) append(" · ")
                                    append(summary)
                                }
                            },
                            posterUrl = episode.imageUrl() ?: item.imageUrl(),
                            actionLabel = "Assistir",
                            onAction = { vm.playEpisode(episode, item.displayTitle()) },
                            modifier = Modifier.padding(horizontal = 16.dp, vertical = 6.dp),
                        )
                    }
                }
            }
        }
    }
}

@Composable
private fun DetailInfo(item: MediaItem) {
    val facts = buildList {
        item.year().takeIf { it.isNotBlank() }?.let(::add)
        item.runtime?.takeIf { it > 0 }?.let { minutes ->
            add(if (minutes >= 60) "${minutes / 60}h ${(minutes % 60).toString().padStart(2, '0')}min" else "$minutes min")
        }
        item.rating?.let { add("Nota %.1f".format(it)) }
        item.age_rating?.takeIf { it.isNotBlank() }?.let(::add)
        item.country?.takeIf { it.isNotBlank() }?.let(::add)
        item.category?.name?.takeIf { it.isNotBlank() }?.let(::add)
    }
    if (facts.isNotEmpty()) {
        Text(
            text = facts.joinToString(" · "),
            color = TvexMuted,
            style = MaterialTheme.typography.bodyMedium,
        )
    }
    if (item.type == "channel" || item.is_live) {
        Text(
            text = "AO VIVO",
            color = com.tvex.tv.ui.TvexAccent,
            style = MaterialTheme.typography.labelLarge,
            fontWeight = FontWeight.Bold,
        )
    }
    val genres = item.genres.map { it.name }.filter { it.isNotBlank() }
    if (genres.isNotEmpty()) {
        Text(
            text = genres.joinToString(" · "),
            color = TvexMuted,
            style = MaterialTheme.typography.labelMedium,
        )
    }
    val summary = item.summary()
    if (summary.isNotBlank()) {
        Text(
            text = summary,
            color = TvexText.copy(alpha = 0.9f),
            style = MaterialTheme.typography.bodyLarge,
            maxLines = 12,
            overflow = TextOverflow.Ellipsis,
        )
    }
}

@Composable
private fun DetailActions(
    vm: TvexViewModel,
    page: PageState.Detail,
    onTrailer: () -> Unit,
) {
    val item = page.item
    val showTrailer = item.trailer_url?.startsWith("http") == true
    Row(
        modifier = Modifier.fillMaxWidth().padding(vertical = 4.dp),
        horizontalArrangement = Arrangement.spacedBy(10.dp),
        verticalAlignment = Alignment.CenterVertically,
    ) {
        if (item.type == "movie" || item.type == "channel") {
            TvexButton(
                label = if (item.type == "channel") "Assistir ao vivo" else "Assistir",
                onClick = { vm.playFromDetail(item) },
            )
        }
        if (item.type in setOf("movie", "series", "channel")) {
            TvexButton(
                label = when {
                    page.favoriteBusy -> "Aguarde..."
                    page.isFavorite -> "Remover dos favoritos"
                    else -> "Favoritar"
                },
                onClick = { vm.toggleFavorite() },
                enabled = !page.favoriteBusy,
                primary = !page.isFavorite,
            )
        }
        if (showTrailer) {
            TvexButton(label = "Trailer", onClick = onTrailer, primary = false)
        }
    }
    Spacer(Modifier.height(4.dp))
}
