package com.tvex.tv.ui.screens

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.widthIn
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.pager.HorizontalPager
import androidx.compose.foundation.pager.rememberPagerState
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.remember
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.semantics.contentDescription
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import com.tvex.tv.data.Banner
import com.tvex.tv.data.HistoryEntry
import com.tvex.tv.data.HomeRow
import com.tvex.tv.data.MediaItem
import com.tvex.tv.ui.ErrorState
import com.tvex.tv.ui.LoadingState
import com.tvex.tv.ui.MediaCard
import com.tvex.tv.ui.MediaRow
import com.tvex.tv.ui.PageState
import com.tvex.tv.ui.TvexAsyncImage
import com.tvex.tv.ui.TvexButton
import com.tvex.tv.ui.TvexMuted
import com.tvex.tv.ui.TvexText
import com.tvex.tv.ui.TvexViewModel
import kotlinx.coroutines.delay

@Composable
fun HomeScreen(
    vm: TvexViewModel,
    page: PageState,
    isTv: Boolean,
) {
    when (page) {
        PageState.Loading -> LoadingState("Carregando catálogo...")
        is PageState.Error -> ErrorState(
            message = page.message,
            onRetry = { vm.retry() },
            onBack = null,
            onLogout = if (page.allowLogout) ({ vm.logout() }) else null,
        )
        is PageState.Home -> HomeContent(vm, page, isTv)
        else -> LoadingState()
    }
}

@Composable
private fun HomeContent(
    vm: TvexViewModel,
    page: PageState.Home,
    isTv: Boolean,
) {
    val home = page.home
    val hasContent = home.banners.isNotEmpty() || home.rows.isNotEmpty() ||
        home.channels.isNotEmpty() || page.continueWatching.isNotEmpty()
    if (!hasContent) {
        LoadingState("Nenhum conteúdo disponível para este perfil.")
        return
    }
    LazyColumn(
        modifier = Modifier
            .fillMaxSize()
            .semantics { contentDescription = "screen:home" },
        contentPadding = PaddingValues(bottom = 28.dp),
    ) {
        if (home.banners.isNotEmpty()) {
            item(key = "banners") {
                BannerPager(banners = home.banners, onPlay = { vm.playFromDetail(it) }, onDetails = { vm.openItem(it) })
            }
        }
        if (page.continueWatching.isNotEmpty()) {
            item(key = "continue") {
                ContinueRow(
                    entries = page.continueWatching,
                    onEntry = { vm.openContinueEntry(it) },
                    onSeeAll = { vm.openContinue() },
                )
            }
        }
        items(home.rows, key = { "row-${it.key}" }) { row ->
            MediaRow(
                title = row.title,
                items = row.items,
                onItem = { vm.openItem(it) },
                onSeeAll = {
                    when (row.key) {
                        "cartoons" -> vm.openCatalog("cartoons", "Desenhos")
                        "documentaries" -> vm.openCatalog("documentaries", "Documentários")
                        "popular_series", "featured_series" -> vm.openCatalog("series", "Séries")
                        else -> vm.openCatalog("movies", "Filmes")
                    }
                },
            )
        }
        if (home.channels.isNotEmpty()) {
            item(key = "channels") {
                MediaRow(
                    title = "TV ao vivo",
                    items = home.channels,
                    onItem = { vm.openItem(it) },
                    onSeeAll = { vm.openCatalog("channels", "Canais") },
                )
            }
        }
    }
}

@Composable
private fun BannerPager(
    banners: List<Banner>,
    onPlay: (MediaItem) -> Unit,
    onDetails: (MediaItem) -> Unit,
) {
    val pagerState = rememberPagerState(pageCount = { banners.size })
    LaunchedEffect(banners.size) {
        if (banners.size <= 1) return@LaunchedEffect
        while (true) {
            delay(7000)
            if (!pagerState.isScrollInProgress) {
                val next = (pagerState.currentPage + 1) % banners.size
                pagerState.animateScrollToPage(next)
            }
        }
    }
    Column(
        modifier = Modifier
            .fillMaxWidth()
            .padding(top = 8.dp),
    ) {
        HorizontalPager(
            state = pagerState,
            contentPadding = PaddingValues(horizontal = 16.dp),
            pageSpacing = 12.dp,
        ) { index ->
            BannerCard(
                banner = banners[index],
                onPlay = { banners[index].item?.let(onPlay) },
                onDetails = { banners[index].item?.let(onDetails) },
            )
        }
        if (banners.size > 1) {
            Row(
                modifier = Modifier.fillMaxWidth().padding(top = 8.dp),
                horizontalArrangement = Arrangement.Center,
            ) {
                banners.indices.forEach { index ->
                    Box(
                        modifier = Modifier
                            .padding(horizontal = 3.dp)
                            .height(6.dp)
                            .widthIn(min = if (index == pagerState.currentPage) 22.dp else 8.dp, max = 22.dp)
                            .background(
                                if (index == pagerState.currentPage) com.tvex.tv.ui.TvexAccent else com.tvex.tv.ui.TvexBorder,
                                androidx.compose.foundation.shape.RoundedCornerShape(4.dp),
                            ),
                    )
                }
            }
        }
    }
}

@Composable
private fun BannerCard(
    banner: Banner,
    onPlay: () -> Unit,
    onDetails: () -> Unit,
) {
    val item = banner.item ?: return
    Box(
        modifier = Modifier
            .fillMaxWidth()
            .height(360.dp)
            .semantics { contentDescription = "banner:${item.type}:${item.id}:${item.displayTitle()}" },
    ) {
        TvexAsyncImage(
            url = banner.image_url ?: item.backdropUrl(),
            contentDescription = item.displayTitle(),
            modifier = Modifier.fillMaxSize(),
        )
        Box(
            modifier = Modifier
                .fillMaxSize()
                .background(
                    Brush.verticalGradient(
                        colors = listOf(
                            Color.Transparent,
                            Color.Black.copy(alpha = 0.45f),
                            com.tvex.tv.ui.TvexBg.copy(alpha = 0.98f),
                        ),
                    ),
                ),
        )
        Column(
            modifier = Modifier
                .align(Alignment.BottomStart)
                .fillMaxWidth()
                .padding(18.dp),
            verticalArrangement = Arrangement.spacedBy(6.dp),
        ) {
            if (!banner.title.isNullOrBlank()) {
                Text(
                    text = banner.title,
                    color = TvexMuted,
                    style = MaterialTheme.typography.labelLarge,
                )
            }
            Text(
                text = item.displayTitle(),
                color = TvexText,
                style = MaterialTheme.typography.headlineLarge,
                maxLines = 2,
                overflow = TextOverflow.Ellipsis,
            )
            val meta = item.metaLine()
            if (meta.isNotBlank()) {
                Text(meta, color = TvexMuted, style = MaterialTheme.typography.bodyMedium)
            }
            val summary = banner.description.takeIf { it.isNotBlank() } ?: item.summary()
            if (summary.isNotBlank()) {
                Text(
                    text = summary,
                    color = TvexText.copy(alpha = 0.88f),
                    style = MaterialTheme.typography.bodyMedium,
                    maxLines = 3,
                    overflow = TextOverflow.Ellipsis,
                )
            }
            Spacer(Modifier.height(4.dp))
            Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                if (item.type == "movie") {
                    TvexButton(label = "Assistir", onClick = onPlay)
                }
                TvexButton(label = "Mais informações", onClick = onDetails, primary = item.type != "movie")
            }
        }
    }
}

@Composable
private fun ContinueRow(
    entries: List<HistoryEntry>,
    onEntry: (HistoryEntry) -> Unit,
    onSeeAll: () -> Unit,
) {
    Column(modifier = Modifier.fillMaxWidth()) {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = 16.dp, vertical = 6.dp),
            verticalAlignment = Alignment.CenterVertically,
        ) {
            Text(
                text = "Continuar assistindo",
                style = MaterialTheme.typography.titleLarge,
                color = TvexText,
                modifier = Modifier.weight(1f),
            )
            TvexButton(label = "Ver tudo", onClick = onSeeAll, primary = false, compact = true)
        }
        LazyRow(
            contentPadding = PaddingValues(horizontal = 16.dp, vertical = 8.dp),
            horizontalArrangement = Arrangement.spacedBy(12.dp),
        ) {
            items(
                entries.mapNotNull { entry -> entry.item?.let { entry to it } },
                key = { (entry, _) -> "continue-${entry.id}" },
            ) { (entry, item) ->
                MediaCard(
                    item = item,
                    onClick = { onEntry(entry) },
                    progressPercent = entry.progress,
                )
            }
        }
    }
}
