package com.tvex.tv.ui

import androidx.compose.animation.core.animateFloatAsState
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.border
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
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.ArrowBack
import androidx.compose.material.icons.filled.Info
import androidx.compose.material.icons.filled.PlayArrow
import androidx.compose.material.icons.filled.Refresh
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.CompositionLocalProvider
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.runtime.staticCompositionLocalOf
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.focus.onFocusChanged
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.graphicsLayer
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.semantics.contentDescription
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.Dp
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import coil3.compose.AsyncImage
import com.tvex.tv.data.MediaItem
import com.tvex.tv.util.MediaUrls

val LocalBaseUrl = staticCompositionLocalOf { "" }

@Composable
fun ProvideBaseUrl(baseUrl: String, content: @Composable () -> Unit) {
    CompositionLocalProvider(LocalBaseUrl provides baseUrl, content = content)
}

@Composable
fun TvexAsyncImage(
    url: String?,
    contentDescription: String?,
    modifier: Modifier = Modifier,
    contentScale: ContentScale = ContentScale.Crop,
) {
    val baseUrl = LocalBaseUrl.current
    val resolved = remember(url, baseUrl) { MediaUrls.absolute(baseUrl, url) }
    Box(
        modifier = modifier.background(TvexCard),
        contentAlignment = Alignment.Center,
    ) {
        if (resolved != null) {
            AsyncImage(
                model = resolved,
                contentDescription = contentDescription,
                contentScale = contentScale,
                modifier = Modifier.fillMaxSize(),
            )
        } else {
            Icon(
                imageVector = Icons.Filled.PlayArrow,
                contentDescription = null,
                tint = TvexMuted,
                modifier = Modifier.size(34.dp),
            )
        }
    }
}

@Composable
fun TvexButton(
    label: String,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
    enabled: Boolean = true,
    primary: Boolean = true,
    compact: Boolean = false,
) {
    var focused by remember { mutableStateOf(false) }
    val scale by animateFloatAsState(if (focused) 1.04f else 1f, label = "buttonScale")
    val background = when {
        !enabled -> TvexCard
        primary -> TvexBlue
        else -> TvexCard
    }
    Surface(
        onClick = onClick,
        enabled = enabled,
        modifier = modifier
            .onFocusChanged { focused = it.isFocused }
            .graphicsLayer { scaleX = scale; scaleY = scale },
        shape = RoundedCornerShape(10.dp),
        color = background,
        contentColor = if (enabled) TvexText else TvexMuted,
        border = if (focused) BorderStroke(2.dp, TvexAccent) else BorderStroke(1.dp, TvexBorder),
    ) {
        Row(
            modifier = Modifier.padding(
                horizontal = if (compact) 12.dp else 18.dp,
                vertical = if (compact) 7.dp else 10.dp,
            ),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.spacedBy(8.dp),
        ) {
            Text(
                text = label,
                style = MaterialTheme.typography.labelLarge,
                maxLines = 1,
                overflow = TextOverflow.Ellipsis,
            )
        }
    }
}

@Composable
fun TvexIconButton(
    label: String,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
    icon: androidx.compose.ui.graphics.vector.ImageVector? = null,
    enabled: Boolean = true,
) {
    TvexButton(
        label = label,
        onClick = onClick,
        modifier = modifier,
        enabled = enabled,
        primary = false,
        compact = true,
    )
}

@Composable
fun ScreenHeader(
    title: String,
    onBack: (() -> Unit)? = null,
    subtitle: String? = null,
    actions: @Composable () -> Unit = {},
) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .padding(horizontal = 16.dp, vertical = 12.dp),
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.spacedBy(10.dp),
    ) {
        if (onBack != null) {
            TvexButton(label = "Voltar", onClick = onBack, primary = false, compact = true)
        }
        Column(modifier = Modifier.weight(1f)) {
            Text(
                text = title,
                style = MaterialTheme.typography.headlineMedium,
                color = TvexText,
                maxLines = 2,
                overflow = TextOverflow.Ellipsis,
            )
            if (!subtitle.isNullOrBlank()) {
                Text(
                    text = subtitle,
                    style = MaterialTheme.typography.bodyMedium,
                    color = TvexMuted,
                    maxLines = 2,
                    overflow = TextOverflow.Ellipsis,
                )
            }
        }
        actions()
    }
}

@Composable
fun LoadingState(message: String = "Carregando...") {
    Box(
        modifier = Modifier
            .fillMaxSize()
            .semantics { contentDescription = "screen:loading" },
        contentAlignment = Alignment.Center,
    ) {
        Column(horizontalAlignment = Alignment.CenterHorizontally) {
            CircularProgressIndicator(color = TvexAccent)
            Spacer(Modifier.height(12.dp))
            Text(message, color = TvexMuted, style = MaterialTheme.typography.bodyLarge)
        }
    }
}

@Composable
fun ErrorState(
    message: String,
    onRetry: () -> Unit,
    onBack: (() -> Unit)? = null,
    onLogout: (() -> Unit)? = null,
) {
    Box(
        modifier = Modifier
            .fillMaxSize()
            .padding(24.dp)
            .semantics { contentDescription = "screen:error" },
        contentAlignment = Alignment.Center,
    ) {
        Column(
            horizontalAlignment = Alignment.CenterHorizontally,
            verticalArrangement = Arrangement.spacedBy(14.dp),
        ) {
            Icon(
                imageVector = Icons.Filled.Info,
                contentDescription = null,
                tint = TvexAccent,
                modifier = Modifier.size(44.dp),
            )
            Text("Algo não saiu como esperado", style = MaterialTheme.typography.titleLarge)
            Text(
                text = message,
                color = TvexMuted,
                style = MaterialTheme.typography.bodyLarge,
                modifier = Modifier.semantics { contentDescription = "error_message:$message" },
            )
            Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                TvexButton(label = "Tentar novamente", onClick = onRetry)
                if (onBack != null) TvexButton(label = "Voltar", onClick = onBack, primary = false)
                if (onLogout != null) TvexButton(label = "Sair", onClick = onLogout, primary = false)
            }
        }
    }
}

@Composable
fun EmptyState(message: String) {
    Box(
        modifier = Modifier
            .fillMaxSize()
            .padding(24.dp)
            .semantics { contentDescription = "empty:$message" },
        contentAlignment = Alignment.Center,
    ) {
        Text(message, color = TvexMuted, style = MaterialTheme.typography.bodyLarge)
    }
}

@Composable
fun NoticeCard(message: String, modifier: Modifier = Modifier) {
    Surface(
        modifier = modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = 4.dp),
        shape = RoundedCornerShape(10.dp),
        color = Color(0xFF1E3A5F),
        contentColor = TvexText,
        border = BorderStroke(1.dp, TvexAccent.copy(alpha = 0.5f)),
    ) {
        Text(
            text = message,
            modifier = Modifier.padding(12.dp),
            style = MaterialTheme.typography.bodyMedium,
        )
    }
}

@Composable
fun SectionTitle(title: String, modifier: Modifier = Modifier) {
    Text(
        text = title,
        style = MaterialTheme.typography.titleLarge,
        color = TvexText,
        modifier = modifier.padding(horizontal = 16.dp, vertical = 8.dp),
    )
}

@Composable
fun MediaCard(
    item: MediaItem,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
    progressPercent: Int? = null,
    cardWidth: Dp? = 142.dp,
) {
    var focused by remember { mutableStateOf(false) }
    val scale by animateFloatAsState(if (focused) 1.05f else 1f, label = "cardScale")
    Surface(
        onClick = onClick,
        modifier = modifier
            .then(if (cardWidth != null) Modifier.width(cardWidth) else Modifier)
            .onFocusChanged { focused = it.isFocused }
            .graphicsLayer { scaleX = scale; scaleY = scale }
            .semantics {
                contentDescription = "item:${item.type}:${item.id}:${item.displayTitle()}"
            },
        shape = RoundedCornerShape(12.dp),
        color = if (focused) Color(0xFF1B2940) else TvexCard,
        contentColor = TvexText,
        border = if (focused) BorderStroke(2.dp, TvexAccent) else BorderStroke(1.dp, TvexBorder),
    ) {
        Column {
            Box {
                TvexAsyncImage(
                    url = item.imageUrl(),
                    contentDescription = item.displayTitle(),
                    modifier = Modifier
                        .fillMaxWidth()
                        .aspectRatio(2f / 3f)
                        .clip(RoundedCornerShape(topStart = 12.dp, topEnd = 12.dp)),
                )
                if (progressPercent != null) {
                    Box(
                        modifier = Modifier
                            .align(Alignment.BottomCenter)
                            .fillMaxWidth()
                            .height(4.dp)
                            .background(Color.Black.copy(alpha = 0.55f)),
                    ) {
                        Box(
                            modifier = Modifier
                                .fillMaxWidth((progressPercent.coerceIn(0, 100) / 100f))
                                .height(4.dp)
                                .background(TvexAccent),
                        )
                    }
                }
            }
            Column(modifier = Modifier.padding(8.dp)) {
                Text(
                    text = item.displayTitle(),
                    style = MaterialTheme.typography.titleMedium,
                    color = TvexText,
                    maxLines = 2,
                    overflow = TextOverflow.Ellipsis,
                )
                val meta = item.metaLine()
                if (meta.isNotBlank()) {
                    Text(
                        text = meta,
                        style = MaterialTheme.typography.labelMedium,
                        color = TvexMuted,
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis,
                    )
                }
                if (item.type == "channel" || item.is_live) {
                    Text(
                        text = "AO VIVO",
                        style = MaterialTheme.typography.labelMedium,
                        color = TvexAccent,
                        fontWeight = FontWeight.Bold,
                    )
                }
            }
        }
    }
}

@Composable
fun MediaRow(
    title: String,
    items: List<MediaItem>,
    onItem: (MediaItem) -> Unit,
    modifier: Modifier = Modifier,
    progressFor: (MediaItem) -> Int? = { null },
    onSeeAll: (() -> Unit)? = null,
) {
    if (items.isEmpty()) return
    Column(modifier = modifier.fillMaxWidth()) {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = 16.dp, vertical = 6.dp),
            verticalAlignment = Alignment.CenterVertically,
        ) {
            Text(
                text = title,
                style = MaterialTheme.typography.titleLarge,
                color = TvexText,
                modifier = Modifier.weight(1f),
            )
            if (onSeeAll != null) {
                TvexButton(label = "Ver tudo", onClick = onSeeAll, primary = false, compact = true)
            }
        }
        LazyRow(
            contentPadding = PaddingValues(horizontal = 16.dp, vertical = 8.dp),
            horizontalArrangement = Arrangement.spacedBy(12.dp),
        ) {
            items(items, key = { "${it.type}-${it.id}" }) { item ->
                MediaCard(
                    item = item,
                    onClick = { onItem(item) },
                    progressPercent = progressFor(item),
                )
            }
        }
    }
}

@Composable
fun EntryRow(
    title: String,
    subtitle: String,
    posterUrl: String?,
    actionLabel: String,
    onAction: () -> Unit,
    modifier: Modifier = Modifier,
    progressPercent: Int? = null,
    secondaryLabel: String? = null,
    onSecondary: (() -> Unit)? = null,
    trailingLabel: String? = null,
    onTrailing: (() -> Unit)? = null,
) {
    var focused by remember { mutableStateOf(false) }
    Surface(
        modifier = modifier
            .fillMaxWidth()
            .onFocusChanged { focused = it.isFocused }
            .semantics { contentDescription = "entry:$title" },
        shape = RoundedCornerShape(12.dp),
        color = if (focused) Color(0xFF1B2940) else TvexCard,
        contentColor = TvexText,
        border = if (focused) BorderStroke(2.dp, TvexAccent) else BorderStroke(1.dp, TvexBorder),
    ) {
        Row(
            modifier = Modifier.padding(10.dp),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.spacedBy(12.dp),
        ) {
            TvexAsyncImage(
                url = posterUrl,
                contentDescription = title,
                modifier = Modifier
                    .width(64.dp)
                    .aspectRatio(2f / 3f)
                    .clip(RoundedCornerShape(8.dp)),
            )
            Column(modifier = Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(3.dp)) {
                Text(
                    text = title,
                    style = MaterialTheme.typography.titleMedium,
                    color = TvexText,
                    maxLines = 2,
                    overflow = TextOverflow.Ellipsis,
                )
                if (subtitle.isNotBlank()) {
                    Text(
                        text = subtitle,
                        style = MaterialTheme.typography.bodyMedium,
                        color = TvexMuted,
                        maxLines = 2,
                        overflow = TextOverflow.Ellipsis,
                    )
                }
                if (progressPercent != null) {
                    Box(
                        modifier = Modifier
                            .fillMaxWidth()
                            .height(5.dp)
                            .clip(RoundedCornerShape(3.dp))
                            .background(TvexBorder),
                    ) {
                        Box(
                            modifier = Modifier
                                .fillMaxWidth(progressPercent.coerceIn(0, 100) / 100f)
                                .height(5.dp)
                                .background(TvexAccent),
                        )
                    }
                }
            }
            Column(horizontalAlignment = Alignment.End, verticalArrangement = Arrangement.spacedBy(6.dp)) {
                TvexButton(label = actionLabel, onClick = onAction, compact = true)
                if (secondaryLabel != null && onSecondary != null) {
                    TvexButton(label = secondaryLabel, onClick = onSecondary, primary = false, compact = true)
                }
                if (trailingLabel != null && onTrailing != null) {
                    TvexButton(label = trailingLabel, onClick = onTrailing, primary = false, compact = true)
                }
            }
        }
    }
}
