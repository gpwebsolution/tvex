package com.tvex.tv.ui.screens

import androidx.activity.compose.BackHandler
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.heightIn
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Slider
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.DisposableEffect
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.focus.FocusRequester
import androidx.compose.ui.focus.focusRequester
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.input.key.Key
import androidx.compose.ui.input.key.KeyEventType
import androidx.compose.ui.input.key.key
import androidx.compose.ui.input.key.onPreviewKeyEvent
import androidx.compose.ui.input.key.type
import androidx.compose.ui.platform.LocalView
import androidx.compose.ui.semantics.contentDescription
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.viewinterop.AndroidView
import androidx.core.view.WindowCompat
import androidx.core.view.WindowInsetsCompat
import androidx.core.view.WindowInsetsControllerCompat
import androidx.media3.ui.AspectRatioFrameLayout
import androidx.media3.ui.PlayerView
import com.tvex.tv.ui.TrackChoice
import com.tvex.tv.player.TimeFormat
import com.tvex.tv.ui.PlayerUiState
import com.tvex.tv.ui.TvexAccent
import com.tvex.tv.ui.TvexBg
import com.tvex.tv.ui.TvexBorder
import com.tvex.tv.ui.TvexButton
import com.tvex.tv.ui.TvexCard
import com.tvex.tv.ui.TvexMuted
import com.tvex.tv.ui.TvexSurface
import com.tvex.tv.ui.TvexText
import com.tvex.tv.ui.TvexViewModel
import kotlinx.coroutines.delay

@Composable
fun PlayerScreen(
    vm: TvexViewModel,
    state: PlayerUiState,
    isTv: Boolean,
) {
    val view = LocalView.current
    val exo = vm.playerInstance()
    var interaction by remember { mutableStateOf(0) }
    var scrubMs by remember(state.playerToken) { mutableStateOf<Float?>(null) }
    val playFocus = remember { FocusRequester() }

    DisposableEffect(Unit) {
        val window = (view.context as? android.app.Activity)?.window
        if (window != null) {
            val controller = WindowCompat.getInsetsController(window, view)
            controller.systemBarsBehavior = WindowInsetsControllerCompat.BEHAVIOR_SHOW_TRANSIENT_BARS_BY_SWIPE
            controller.hide(WindowInsetsCompat.Type.systemBars())
        }
        onDispose {
            if (window != null) {
                WindowCompat.getInsetsController(window, view).show(WindowInsetsCompat.Type.systemBars())
            }
        }
    }

    BackHandler(enabled = state.showSettings) {
        vm.toggleSettings()
    }

    fun interact() {
        vm.showControls()
        interaction++
    }

    LaunchedEffect(state.isPlaying, state.controlsVisible, state.showSettings, interaction, state.error) {
        if (state.isPlaying && state.controlsVisible && !state.showSettings && state.error == null) {
            delay(4500)
            vm.hideControls()
        }
    }

    LaunchedEffect(state.playerToken, isTv) {
        if (isTv && state.error == null) {
            delay(350)
            runCatching { playFocus.requestFocus() }
        }
    }

    Box(
        modifier = Modifier
            .fillMaxSize()
            .background(Color.Black)
            .semantics { contentDescription = "screen:player" }
            .onPreviewKeyEvent { event ->
                if (event.type != KeyEventType.KeyDown) return@onPreviewKeyEvent false
                when (event.key) {
                    Key.MediaPlayPause, Key.MediaPlay, Key.MediaPause -> {
                        vm.togglePlayPause()
                        interact()
                        true
                    }
                    Key.DirectionLeft -> {
                        if (state.showSettings || state.error != null) return@onPreviewKeyEvent false
                        if (!state.controlsVisible) interact() else vm.seekBy(-10_000L)
                        !state.isLive
                    }
                    Key.DirectionRight -> {
                        if (state.showSettings || state.error != null) return@onPreviewKeyEvent false
                        if (!state.controlsVisible) interact() else vm.seekBy(10_000L)
                        !state.isLive
                    }
                    Key.DirectionUp, Key.DirectionDown -> {
                        if (!state.controlsVisible && state.error == null) {
                            interact()
                            false
                        } else {
                            false
                        }
                    }
                    Key.DirectionCenter -> {
                        if (!state.controlsVisible && state.error == null) {
                            interact()
                            true
                        } else {
                            false
                        }
                    }
                    else -> false
                }
            },
    ) {
        AndroidView(
            factory = { context ->
                PlayerView(context).apply {
                    useController = false
                    resizeMode = AspectRatioFrameLayout.RESIZE_MODE_FIT
                    setShutterBackgroundColor(android.graphics.Color.BLACK)
                    keepScreenOn = true
                }
            },
            update = { playerView ->
                if (playerView.player !== exo) playerView.player = exo
                playerView.keepScreenOn = true
            },
            modifier = Modifier.fillMaxSize(),
        )

        if (state.error != null) {
            Box(
                modifier = Modifier
                    .fillMaxSize()
                    .background(Color.Black.copy(alpha = 0.72f))
                    .padding(24.dp),
                contentAlignment = Alignment.Center,
            ) {
                Surface(
                    shape = RoundedCornerShape(14.dp),
                    color = TvexSurface,
                    contentColor = TvexText,
                    border = androidx.compose.foundation.BorderStroke(1.dp, TvexBorder),
                    modifier = Modifier.fillMaxWidth().semantics { contentDescription = "player:error" },
                ) {
                    Column(
                        modifier = Modifier.padding(20.dp),
                        verticalArrangement = Arrangement.spacedBy(12.dp),
                        horizontalAlignment = Alignment.CenterHorizontally,
                    ) {
                        Text("Não foi possível reproduzir", style = MaterialTheme.typography.titleLarge)
                        Text(
                            text = state.error,
                            color = TvexMuted,
                            style = MaterialTheme.typography.bodyLarge,
                            modifier = Modifier.semantics { contentDescription = "player_error:${state.error}" },
                        )
                        Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                            if (state.canRetry) {
                                TvexButton(label = "Tentar novamente", onClick = { vm.retryPlayer(); interact() })
                            }
                            TvexButton(label = "Voltar", onClick = { vm.closePlayer(report = true) }, primary = false)
                        }
                    }
                }
            }
            return@Box
        }

        if (state.isBuffering && !state.showSettings) {
            Column(
                modifier = Modifier.align(Alignment.Center),
                horizontalAlignment = Alignment.CenterHorizontally,
                verticalArrangement = Arrangement.spacedBy(10.dp),
            ) {
                CircularProgressIndicator(color = TvexAccent)
                if (state.status.isNotBlank()) {
                    Text(state.status, color = TvexText, style = MaterialTheme.typography.bodyMedium)
                }
            }
        }

        if (!state.controlsVisible && !state.showSettings) {
            Box(
                modifier = Modifier
                    .fillMaxSize()
                    .clickable { interact() }
                    .semantics { contentDescription = "player:tap_to_show" },
            )
            return@Box
        }

        Column(
            modifier = Modifier
                .fillMaxSize()
                .background(
                    Brush.verticalGradient(
                        listOf(
                            Color.Black.copy(alpha = 0.72f),
                            Color.Transparent,
                            Color.Transparent,
                            Color.Black.copy(alpha = 0.82f),
                        ),
                    ),
                )
                .padding(16.dp),
        ) {
            Row(
                modifier = Modifier.fillMaxWidth(),
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.spacedBy(12.dp),
            ) {
                TvexButton(label = "Voltar", onClick = { vm.closePlayer(report = true) }, primary = false, compact = true)
                Column(modifier = Modifier.weight(1f)) {
                    Text(
                        text = state.title.ifBlank { state.playback?.displayTitle() ?: "Reprodução" },
                        color = TvexText,
                        style = MaterialTheme.typography.titleLarge,
                        maxLines = 2,
                        overflow = TextOverflow.Ellipsis,
                    )
                    val subtitle = buildString {
                        if (state.playback?.is_live == true || state.isLive) append("AO VIVO")
                        if (state.status.isNotBlank()) {
                            if (isNotEmpty()) append(" · ")
                            append(state.status)
                        }
                        if (!state.isLive && state.sourceCount > 1) {
                            if (isNotEmpty()) append(" · ")
                            append("Fonte ${state.activeSourceIndex + 1}/${state.sourceCount}")
                        }
                    }
                    if (subtitle.isNotBlank()) {
                        Text(
                            text = subtitle,
                            color = TvexMuted,
                            style = MaterialTheme.typography.bodyMedium,
                            maxLines = 1,
                            overflow = TextOverflow.Ellipsis,
                        )
                    }
                }
            }
            Spacer(Modifier.weight(1f))
            if (state.showSettings) {
                PlayerSettingsPanel(
                    vm = vm,
                    state = state,
                    isTv = isTv,
                    onInteraction = { interact() },
                )
            } else {
                if (!state.isLive && state.durationMs > 0) {
                    val shownMs = scrubMs ?: state.positionMs.toFloat()
                    val clamped = shownMs.coerceIn(0f, state.durationMs.toFloat())
                    Slider(
                        value = clamped,
                        onValueChange = {
                            scrubMs = it
                            interact()
                        },
                        onValueChangeFinished = {
                            scrubMs?.let { vm.seekTo(it.toLong()) }
                            scrubMs = null
                        },
                        valueRange = 0f..state.durationMs.toFloat(),
                        modifier = Modifier
                            .fillMaxWidth()
                            .semantics { contentDescription = "player:seek" },
                    )
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.SpaceBetween,
                    ) {
                        Text(TimeFormat.clock(clamped.toLong()), color = TvexText, style = MaterialTheme.typography.labelMedium)
                        Text(TimeFormat.clock(state.durationMs), color = TvexText, style = MaterialTheme.typography.labelMedium)
                    }
                } else if (state.isLive) {
                    Text(
                        text = "AO VIVO",
                        color = TvexAccent,
                        fontWeight = FontWeight.Bold,
                        style = MaterialTheme.typography.labelLarge,
                    )
                }
                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(top = 8.dp),
                    horizontalArrangement = Arrangement.spacedBy(8.dp),
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    if (state.previousEpisodeId != null) {
                        TvexButton(
                            label = "Ep. anterior",
                            onClick = { vm.playPreviousEpisode(); interact() },
                            primary = false,
                            compact = true,
                        )
                    }
                    if (!state.isLive) {
                        TvexButton(label = "-10s", onClick = { vm.seekBy(-10_000L); interact() }, primary = false, compact = true)
                    }
                    TvexButton(
                        label = if (state.isPlaying) "Pausar" else "Reproduzir",
                        onClick = { vm.togglePlayPause(); interact() },
                        modifier = Modifier.focusRequester(playFocus),
                        compact = true,
                    )
                    if (!state.isLive) {
                        TvexButton(label = "+10s", onClick = { vm.seekBy(10_000L); interact() }, primary = false, compact = true)
                    }
                    TvexButton(
                        label = "Opções",
                        onClick = { vm.toggleSettings(); interact() },
                        primary = false,
                        compact = true,
                    )
                    if (state.nextEpisodeId != null) {
                        TvexButton(
                            label = "Próx. episódio",
                            onClick = { vm.playNextEpisode(); interact() },
                            primary = false,
                            compact = true,
                        )
                    }
                    if (!state.isLive && state.canRetry) {
                        TvexButton(
                            label = "Reiniciar",
                            onClick = { vm.seekTo(0L); interact() },
                            primary = false,
                            compact = true,
                        )
                    }
                }
            }
        }
    }
}

@Composable
private fun PlayerSettingsPanel(
    vm: TvexViewModel,
    state: PlayerUiState,
    isTv: Boolean,
    onInteraction: () -> Unit,
) {
    Surface(
        modifier = Modifier
            .fillMaxWidth()
            .heightIn(max = if (isTv) 460.dp else 360.dp)
            .semantics { contentDescription = "player:settings" },
        shape = RoundedCornerShape(14.dp),
        color = TvexSurface.copy(alpha = 0.97f),
        contentColor = TvexText,
        border = androidx.compose.foundation.BorderStroke(1.dp, TvexBorder),
    ) {
        Column(
            modifier = Modifier
                .verticalScroll(rememberScrollState())
                .padding(14.dp),
            verticalArrangement = Arrangement.spacedBy(10.dp),
        ) {
            Row(
                modifier = Modifier.fillMaxWidth(),
                verticalAlignment = Alignment.CenterVertically,
            ) {
                Text(
                    text = "Reprodução",
                    style = MaterialTheme.typography.titleLarge,
                    modifier = Modifier.weight(1f),
                )
                TvexButton(
                    label = "Fechar",
                    onClick = { vm.toggleSettings(); onInteraction() },
                    primary = false,
                    compact = true,
                )
            }
            OptionSection(
                title = "Qualidade",
                options = PlayerUiState.QUALITY_OPTIONS.map { (id, label) -> id to label },
                selected = state.quality,
                onSelect = { vm.setQuality(it); onInteraction() },
            )
            OptionSection(
                title = "Velocidade",
                options = PlayerUiState.SPEED_OPTIONS.map { speed ->
                    speed.toString() to TimeFormat.speechRateLabel(speed)
                },
                selected = state.speed.toString(),
                onSelect = { vm.setSpeed(it.toFloatOrNull() ?: 1f); onInteraction() },
            )
            TrackSection(
                title = "Áudio",
                options = state.audioOptions,
                selectedId = state.selectedAudioId,
                onSelect = { vm.setAudioTrack(it); onInteraction() },
            )
            TrackSection(
                title = "Legendas",
                options = state.subtitleOptions,
                selectedId = state.selectedSubtitleId,
                onSelect = { vm.setSubtitleTrack(it); onInteraction() },
            )
        }
    }
}

@Composable
private fun OptionSection(
    title: String,
    options: List<Pair<String, String>>,
    selected: String,
    onSelect: (String) -> Unit,
) {
    Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
        Text(title, color = TvexMuted, style = MaterialTheme.typography.labelLarge)
        Row(
            modifier = Modifier.horizontalScroll(rememberScrollState()),
            horizontalArrangement = Arrangement.spacedBy(8.dp),
        ) {
            options.forEach { (id, label) ->
                val active = id == selected
                TvexButton(
                    label = if (active) "✓ $label" else label,
                    onClick = { onSelect(id) },
                    primary = active,
                    compact = true,
                )
            }
        }
    }
}

@Composable
private fun TrackSection(
    title: String,
    options: List<TrackChoice>,
    selectedId: String,
    onSelect: (TrackChoice) -> Unit,
) {
    Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
        Text(title, color = TvexMuted, style = MaterialTheme.typography.labelLarge)
        Row(
            modifier = Modifier.horizontalScroll(rememberScrollState()),
            horizontalArrangement = Arrangement.spacedBy(8.dp),
        ) {
            options.forEach { option ->
                val active = option.id == selectedId
                TvexButton(
                    label = if (active) "✓ ${option.label}" else option.label,
                    onClick = { onSelect(option) },
                    primary = active,
                    compact = true,
                )
            }
        }
    }
}
