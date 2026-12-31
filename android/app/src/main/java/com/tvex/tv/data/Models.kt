package com.tvex.tv.data

import com.google.gson.JsonElement

data class Profile(
    val id: Int = 0,
    val name: String = "Perfil",
    val avatar_url: String? = null,
    val is_kids: Boolean = false,
    val is_main: Boolean = false,
    val has_pin: Boolean = false,
)

data class User(
    val id: Int = 0,
    val name: String = "",
    val email: String = "",
    val avatar_url: String? = null,
    val profiles: List<Profile> = emptyList(),
)

data class NamedRef(
    val id: Int = 0,
    val name: String = "",
    val slug: String = "",
)

data class SeasonRef(
    val id: Int = 0,
    val number: Int = 0,
    val title: String? = null,
)

data class SeriesRef(
    val id: Int = 0,
    val title: String = "",
    val slug: String = "",
)

data class Season(
    val id: Int = 0,
    val number: Int = 0,
    val title: String? = null,
    val episodes: List<MediaItem> = emptyList(),
)

data class MediaItem(
    val id: Int = 0,
    val type: String = "",
    val title: String = "",
    val name: String = "",
    val slug: String = "",
    val original_title: String? = null,
    val overview: String? = null,
    val description: String? = null,
    val kind: String? = null,
    val released_on: String? = null,
    val runtime: Int? = null,
    val rating: Double? = null,
    val age_rating: String? = null,
    val poster_url: String? = null,
    val backdrop_url: String? = null,
    val image_url: String? = null,
    val logo_url: String? = null,
    val trailer_url: String? = null,
    val country: String? = null,
    val language: String? = null,
    val category: NamedRef? = null,
    val genres: List<NamedRef> = emptyList(),
    val credits: JsonElement? = null,
    val playable: Boolean = false,
    val seasons: List<Season> = emptyList(),
    val number: Int? = null,
    val season: SeasonRef? = null,
    val series: SeriesRef? = null,
    val is_live: Boolean = false,
) {
    fun displayTitle(): String = title.ifBlank { name.ifBlank { "Sem título" } }
    fun summary(): String = (overview ?: description).orEmpty().trim()
    fun imageUrl(): String? = poster_url ?: image_url ?: backdrop_url ?: logo_url
    fun backdropUrl(): String? = backdrop_url ?: image_url ?: poster_url
    fun year(): String = released_on?.take(4).orEmpty()
    fun metaLine(): String {
        val parts = mutableListOf<String>()
        year().takeIf { it.isNotBlank() }?.let(parts::add)
        rating?.let { parts.add("Nota %.1f".format(it)) }
        age_rating?.takeIf { it.isNotBlank() }?.let(parts::add)
        category?.name?.takeIf { it.isNotBlank() }?.let(parts::add)
        if (is_live) parts.add("AO VIVO")
        return parts.joinToString(" · ")
    }
}

data class Banner(
    val id: Int = 0,
    val title: String = "",
    val description: String = "",
    val image_url: String? = null,
    val position: Int = 0,
    val item_type: String = "",
    val item: MediaItem? = null,
)

data class HomeRow(
    val key: String = "",
    val title: String = "",
    val type: String = "",
    val items: List<MediaItem> = emptyList(),
)

data class HomeData(
    val banners: List<Banner> = emptyList(),
    val rows: List<HomeRow> = emptyList(),
    val channels: List<MediaItem> = emptyList(),
)

data class SubtitleTrack(
    val label: String? = null,
    val lang: String? = null,
    val url: String = "",
)

data class PlaybackSource(
    val url: String = "",
    val format: String = "",
    val mime: String = "",
    val subtitles: List<SubtitleTrack> = emptyList(),
)

data class Playback(
    val type: String = "",
    val id: Int = 0,
    val title: String = "",
    val name: String = "",
    val is_live: Boolean = false,
    val url: String = "",
    val format: String = "",
    val mime: String = "",
    val subtitles: List<SubtitleTrack> = emptyList(),
    val alternatives: List<PlaybackSource> = emptyList(),
    val series: SeriesRef? = null,
    val season: SeasonRef? = null,
    val episode_number: Int? = null,
    val previous_episode_id: Int? = null,
    val next_episode_id: Int? = null,
) {
    fun displayTitle(): String = title.ifBlank { name.ifBlank { "Reprodução" } }
}

data class FavoriteEntry(
    val id: Int = 0,
    val type: String = "",
    val created_at: String? = null,
    val item: MediaItem? = null,
)

data class HistoryEntry(
    val id: Int = 0,
    val type: String = "",
    val position: Int = 0,
    val duration: Int = 0,
    val progress: Int = 0,
    val watched_at: String? = null,
    val item: MediaItem? = null,
)

data class SearchResult(
    val query: String = "",
    val movies: List<MediaItem> = emptyList(),
    val cartoons: List<MediaItem> = emptyList(),
    val documentaries: List<MediaItem> = emptyList(),
    val series: List<MediaItem> = emptyList(),
    val channels: List<MediaItem> = emptyList(),
)

data class PagedMedia(
    val data: List<MediaItem> = emptyList(),
)

data class DeviceStart(
    val device_code: String = "",
    val user_code: String = "",
    val device_name: String? = null,
    val verification_url: String = "",
    val expires_at: String? = null,
    val interval: Int = 5,
)

data class DevicePoll(
    val status: String = "",
    val token: String? = null,
    val expires_at: String? = null,
    val interval: Int? = null,
    val user: User? = null,
)

data class AppVersion(
    val version_code: Int = 0,
    val version_name: String? = null,
    val download_url: String? = null,
    val notes: String? = null,
)
