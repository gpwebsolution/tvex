package com.tvex.tv.player

import androidx.media3.common.PlaybackException
import com.tvex.tv.data.Playback
import com.tvex.tv.data.PlaybackSource
import com.tvex.tv.data.SubtitleTrack
import org.junit.Assert.assertEquals
import org.junit.Assert.assertNull
import org.junit.Assert.assertTrue
import org.junit.Test

class PlayerSupportTest {
    @Test
    fun plannerKeepsPrimaryThenDeduplicatedAlternatives() {
        val playback = Playback(
            type = "movie",
            id = 1,
            url = "https://cdn.example/primary.m3u8",
            format = "hls",
            mime = "application/x-mpegURL",
            subtitles = listOf(SubtitleTrack("Português", "pt", "https://cdn.example/pt.vtt")),
            alternatives = listOf(
                PlaybackSource("https://cdn.example/primary.m3u8", "hls", "application/x-mpegURL"),
                PlaybackSource("https://cdn.example/backup.mp4", "mp4", "video/mp4"),
                PlaybackSource("  ", "mp4", "video/mp4"),
                PlaybackSource("https://cdn.example/backup.mp4", "mp4", "video/mp4"),
                PlaybackSource("https://cdn.example/last.mp4", format = "mp4"),
            ),
        )
        val sources = PlaybackPlanner.sources(playback)
        assertEquals(3, sources.size)
        assertEquals("https://cdn.example/primary.m3u8", sources[0].url)
        assertEquals("pt", sources[0].subtitles.single().lang)
        assertEquals("https://cdn.example/backup.mp4", sources[1].url)
        assertEquals("https://cdn.example/last.mp4", sources[2].url)
    }

    @Test
    fun plannerUsesAlternativesWhenPrimaryIsBlank() {
        val playback = Playback(
            alternatives = listOf(PlaybackSource("https://cdn.example/a.mp4", "mp4", "video/mp4")),
        )
        val sources = PlaybackPlanner.sources(playback)
        assertEquals(1, sources.size)
        assertEquals("https://cdn.example/a.mp4", sources[0].url)
        assertTrue(PlaybackPlanner.sources(Playback()).isEmpty())
    }

    @Test
    fun historyProgressIgnoresLiveChannelsAndZeroPositions() {
        val movie = Playback(type = "movie", id = 10)
        assertNull(HistoryProgress.payload(null, 10_000, 60_000))
        assertNull(HistoryProgress.payload(movie, 0, 60_000))
        assertNull(HistoryProgress.payload(Playback(type = "channel", id = 3), 10_000, 60_000))
        val payload = HistoryProgress.payload(movie, 90_500, 180_000)
        assertEquals("movie", payload?.type)
        assertEquals(10, payload?.id)
        assertEquals(90, payload?.positionSeconds)
        assertEquals(180, payload?.durationSeconds)
        assertEquals(50, HistoryProgress.percent(90_000, 180_000))
        assertEquals(0, HistoryProgress.percent(10_000, 0))
        assertEquals(100, HistoryProgress.percent(400_000, 180_000))
    }

    @Test
    fun playbackErrorsAreFriendlyByCategory() {
        assertEquals(
            "Falha de conexão ao carregar o vídeo. Verifique sua internet e tente novamente.",
            PlaybackErrors.friendly(PlaybackException.ERROR_CODE_IO_NETWORK_CONNECTION_FAILED),
        )
        assertEquals(
            "Conteúdo indisponível no momento. Tente novamente mais tarde.",
            PlaybackErrors.friendly(PlaybackException.ERROR_CODE_IO_BAD_HTTP_STATUS),
        )
        assertEquals(
            "Formato de vídeo não suportado neste aparelho.",
            PlaybackErrors.friendly(PlaybackException.ERROR_CODE_PARSING_CONTAINER_UNSUPPORTED),
        )
        assertEquals(
            "Este conteúdo protegido não pode ser reproduzido neste aparelho.",
            PlaybackErrors.friendly(PlaybackException.ERROR_CODE_DRM_LICENSE_ACQUISITION_FAILED),
        )
        assertEquals(
            "Não foi possível reproduzir este conteúdo. Tente novamente.",
            PlaybackErrors.friendly(123456789),
        )
        assertTrue(PlaybackErrors.friendly(PlaybackException.ERROR_CODE_IO_UNSPECIFIED).isNotBlank())
    }

    @Test
    fun timeFormatHandlesHoursAndSpeeds() {
        assertEquals("00:00", TimeFormat.clock(0))
        assertEquals("01:05", TimeFormat.clock(65_000))
        assertEquals("1:00:00", TimeFormat.clock(3_600_000))
        assertEquals("1x", TimeFormat.speechRateLabel(1f))
        assertEquals("1.5x", TimeFormat.speechRateLabel(1.5f))
        assertEquals("0.75x", TimeFormat.speechRateLabel(0.75f))
        assertEquals("2x", TimeFormat.speechRateLabel(2f))
    }
}
