package com.tvex.tv.ui.screens

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.grid.GridCells
import androidx.compose.foundation.lazy.grid.LazyVerticalGrid
import androidx.compose.foundation.lazy.grid.items
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.remember
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.focus.FocusRequester
import androidx.compose.ui.focus.focusRequester
import androidx.compose.ui.semantics.contentDescription
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.unit.dp
import com.tvex.tv.data.MediaItem
import com.tvex.tv.data.SearchResult
import com.tvex.tv.ui.EmptyState
import com.tvex.tv.ui.ErrorState
import com.tvex.tv.ui.LoadingState
import com.tvex.tv.ui.MediaCard
import com.tvex.tv.ui.MediaRow
import com.tvex.tv.ui.NoticeCard
import com.tvex.tv.ui.PageState
import com.tvex.tv.ui.Screen
import com.tvex.tv.ui.ScreenHeader
import com.tvex.tv.ui.TvexAccent
import com.tvex.tv.ui.TvexBg
import com.tvex.tv.ui.TvexError
import com.tvex.tv.ui.TvexMuted
import com.tvex.tv.ui.TvexText
import com.tvex.tv.ui.TvexViewModel

@Composable
fun CatalogScreen(
    vm: TvexViewModel,
    screen: Screen.Catalog,
    page: PageState,
    isTv: Boolean,
) {
    Column(
        modifier = Modifier
            .fillMaxSize()
            .background(TvexBg)
            .semantics { contentDescription = "screen:catalog:${screen.kind}" },
    ) {
        ScreenHeader(
            title = screen.title,
            onBack = { vm.back() },
            subtitle = (page as? PageState.Catalog)?.let { "${it.items.size} títulos" },
        )
        when (page) {
            PageState.Loading -> LoadingState()
            is PageState.Error -> ErrorState(
                message = page.message,
                onRetry = { vm.retry() },
                onBack = { vm.back() },
                onLogout = if (page.allowLogout) ({ vm.logout() }) else null,
            )
            is PageState.Catalog -> {
                if (page.items.isEmpty()) {
                    EmptyState("Nenhum título disponível nesta lista.")
                } else {
                    MediaGrid(items = page.items, onItem = { vm.openItem(it) }, isTv = isTv)
                }
            }
            else -> LoadingState()
        }
    }
}

@Composable
fun MediaGrid(
    items: List<MediaItem>,
    onItem: (MediaItem) -> Unit,
    isTv: Boolean,
    header: (@Composable () -> Unit)? = null,
) {
    LazyVerticalGrid(
        columns = GridCells.Adaptive(minSize = if (isTv) 180.dp else 124.dp),
        modifier = Modifier.fillMaxSize(),
        contentPadding = PaddingValues(16.dp),
        horizontalArrangement = Arrangement.spacedBy(12.dp),
        verticalArrangement = Arrangement.spacedBy(12.dp),
    ) {
        if (header != null) {
            item(span = { androidx.compose.foundation.lazy.grid.GridItemSpan(maxLineSpan) }) {
                header()
            }
        }
        items(items, key = { "${it.type}-${it.id}" }) { item ->
            MediaCard(
                item = item,
                onClick = { onItem(item) },
                modifier = Modifier.fillMaxWidth(),
                cardWidth = null,
            )
        }
    }
}

@Composable
fun SearchScreen(
    vm: TvexViewModel,
    page: PageState,
    isTv: Boolean,
) {
    val search = page as? PageState.Search ?: PageState.Search()
    val focusRequester = remember { FocusRequester() }
    LaunchedEffect(Unit) {
        runCatching { focusRequester.requestFocus() }
    }
    Column(
        modifier = Modifier
            .fillMaxSize()
            .background(TvexBg)
            .semantics { contentDescription = "screen:search" },
    ) {
        ScreenHeader(title = "Busca", onBack = { vm.back() })
        OutlinedTextField(
            value = search.query,
            onValueChange = { vm.updateSearchQuery(it) },
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = 16.dp)
                .focusRequester(focusRequester)
                .semantics { contentDescription = "input:search" },
            singleLine = true,
            placeholder = { Text("Filmes, séries, desenhos, canais...") },
            isError = search.error != null,
            keyboardOptions = KeyboardOptions(imeAction = ImeAction.Search),
            supportingText = {
                if (search.error != null) {
                    Text(search.error, color = TvexError)
                } else {
                    Text("Digite pelo menos 2 letras.", color = TvexMuted)
                }
            },
        )
        if (search.error != null) NoticeCard(search.error)
        val query = search.query.trim()
        when {
            query.length < 2 -> EmptyState("Digite pelo menos 2 letras para buscar.")
            search.searching && search.results.isEmpty() -> LoadingState("Buscando...")
            search.results.isEmpty() -> EmptyState("Nenhum resultado encontrado para \"$query\".")
            else -> SearchResults(
                results = search.results,
                searching = search.searching,
                onItem = { vm.openItem(it) },
            )
        }
    }
}

@Composable
private fun SearchResults(
    results: SearchResult,
    searching: Boolean,
    onItem: (MediaItem) -> Unit,
) {
    val sections = remember(results) {
        listOf(
            "Filmes" to results.movies,
            "Séries" to results.series,
            "Desenhos" to results.cartoons,
            "Documentários" to results.documentaries,
            "Canais" to results.channels,
        ).filter { it.second.isNotEmpty() }
    }
    LazyColumn(
        modifier = Modifier.fillMaxSize(),
        contentPadding = PaddingValues(bottom = 24.dp),
    ) {
        if (searching) {
            item(key = "searching") {
                Box(
                    modifier = Modifier.fillMaxWidth().padding(12.dp),
                    contentAlignment = Alignment.Center,
                ) {
                    CircularProgressIndicator(color = TvexAccent)
                }
            }
        }
        sections.forEach { (title, items) ->
            item(key = "section-$title") {
                MediaRow(title = title, items = items, onItem = onItem)
            }
        }
    }
}

private fun SearchResult.isEmpty(): Boolean =
    movies.isEmpty() && cartoons.isEmpty() && documentaries.isEmpty() &&
        series.isEmpty() && channels.isEmpty()
