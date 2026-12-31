package com.tvex.tv.player

import androidx.media3.common.PlaybackException
import com.tvex.tv.data.Playback
import com.tvex.tv.data.PlaybackSource
import com.tvex.tv.data.SubtitleTrack
import java.util.Locale

data class PlaybackSourceCandidate(
    val url: String,
    val format: String,
    val mime: String,
    val subtitles: List<SubtitleTrack>,
)

object PlaybackPlanner {
    fun sources(playback: Playback): List<PlaybackSourceCandidate> {
        val list = mutableListOf<PlaybackSourceCandidate>()
        if (playback.url.isNotBlank()) {
            list.add(
                PlaybackSourceCandidate(
                    url = playback.url,
                    format = playback.format,
                    mime = playback.mime,
                    subtitles = playback.subtitles,
                ),
            )
        }
        playback.alternatives.forEach { alternative ->
            if (alternative.url.isNotBlank() && list.none { it.url == alternative.url }) {
                list.add(alternative.toCandidate())
            }
        }
        return list
    }

    private fun PlaybackSource.toCandidate() = PlaybackSourceCandidate(
        url = url,
        format = format,
        mime = mime,
        subtitles = subtitles,
    )
}

object PlaybackErrors {
    fun friendly(errorCode: Int): String = when (errorCode) {
        PlaybackException.ERROR_CODE_IO_NETWORK_CONNECTION_FAILED,
        PlaybackException.ERROR_CODE_IO_NETWORK_CONNECTION_TIMEOUT,
        PlaybackException.ERROR_CODE_IO_UNSPECIFIED,
        -> "Falha de conexão ao carregar o vídeo. Verifique sua internet e tente novamente."
        PlaybackException.ERROR_CODE_IO_BAD_HTTP_STATUS,
        PlaybackException.ERROR_CODE_IO_FILE_NOT_FOUND,
        -> "Conteúdo indisponível no momento. Tente novamente mais tarde."
        PlaybackException.ERROR_CODE_PARSING_CONTAINER_MALFORMED,
        PlaybackException.ERROR_CODE_PARSING_CONTAINER_UNSUPPORTED,
        PlaybackException.ERROR_CODE_PARSING_MANIFEST_MALFORMED,
        PlaybackException.ERROR_CODE_PARSING_MANIFEST_UNSUPPORTED,
        PlaybackException.ERROR_CODE_DECODER_INIT_FAILED,
        PlaybackException.ERROR_CODE_DECODER_QUERY_FAILED,
        -> "Formato de vídeo não suportado neste aparelho."
        PlaybackException.ERROR_CODE_DRM_LICENSE_ACQUISITION_FAILED,
        PlaybackException.ERROR_CODE_DRM_UNSPECIFIED,
        PlaybackException.ERROR_CODE_DRM_SYSTEM_ERROR,
        -> "Este conteúdo protegido não pode ser reproduzido neste aparelho."
        else -> "Não foi possível reproduzir este conteúdo. Tente novamente."
    }
}

data class HistoryPayload(
    val type: String,
    val id: Int,
    val positionSeconds: Int,
    val durationSeconds: Int,
)

object HistoryProgress {
    fun payload(playback: Playback?, positionMs: Long, durationMs: Long): HistoryPayload? {
        if (playback == null) return null
        if (playback.type == "channel" || playback.id == 0) return null
        if (positionMs <= 0) return null
        val position = (positionMs / 1000L).toInt().coerceAtLeast(0)
        val duration = (durationMs / 1000L).toInt().coerceAtLeast(0)
        if (position <= 0) return null
        return HistoryPayload(playback.type, playback.id, position, duration)
    }

    fun percent(positionMs: Long, durationMs: Long): Int {
        if (durationMs <= 0) return 0
        return ((positionMs * 100.0) / durationMs).toInt().coerceIn(0, 100)
    }
}

object TimeFormat {
    fun clock(ms: Long): String {
        val totalSeconds = (ms.coerceAtLeast(0) / 1000L)
        val hours = totalSeconds / 3600
        val minutes = (totalSeconds % 3600) / 60
        val seconds = totalSeconds % 60
        return if (hours > 0) {
            String.format(Locale.ROOT, "%d:%02d:%02d", hours, minutes, seconds)
        } else {
            String.format(Locale.ROOT, "%02d:%02d", minutes, seconds)
        }
    }

    fun speechRateLabel(speed: Float): String {
        val value = String.format(Locale.ROOT, "%.2f", speed).trimEnd('0').trimEnd('.')
        return "${value}x"
    }
}
