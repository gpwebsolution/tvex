package com.tvex.tv.data

import com.google.gson.GsonBuilder
import com.google.gson.JsonParser
import org.junit.Assert.assertEquals
import org.junit.Assert.assertFalse
import org.junit.Assert.assertNull
import org.junit.Assert.assertTrue
import org.junit.Test

class ModelsParsingTest {
    private val gson = GsonBuilder().create()

    @Test
    fun parsesHomePayloadWithOptionalFieldsAndRelativeImages() {
        val json = """
            {
              "banners": [
                {"id": 1, "title": "Destaque", "image_url": "/images/banner.jpg",
                 "item_type": "movie", "item": {"id": 7, "type": "movie", "title": "Filme X",
                 "poster_url": "/images/poster.jpg", "released_on": "2024-05-01", "rating": 8.25}}
              ],
              "rows": [
                {"key": "populares", "title": "Populares", "type": "movies",
                 "items": [{"id": 8, "type": "movie", "title": "Filme Y", "playable": true}]}
              ],
              "channels": [
                {"id": 9, "type": "channel", "name": "Canal Z", "is_live": true}
              ]
            }
        """.trimIndent()
        val home = gson.fromJson(json, HomeData::class.java)
        assertEquals(1, home.banners.size)
        val banner = home.banners[0]
        assertEquals("/images/banner.jpg", banner.image_url)
        assertEquals("Filme X", banner.item?.displayTitle())
        assertEquals("2024", banner.item?.year())
        assertEquals("/images/poster.jpg", banner.item?.imageUrl())
        assertEquals("Populares", home.rows[0].title)
        assertTrue(home.rows[0].items[0].playable)
        assertTrue(home.rows[0].items[0].genres.isEmpty())
        val channel = home.channels.single()
        assertEquals("Canal Z", channel.displayTitle())
        assertTrue(channel.is_live)
        assertTrue(channel.metaLine().contains("AO VIVO"))
    }

    @Test
    fun defaultsPreventMissingFieldsFromBreakingParsing() {
        val item = gson.fromJson("""{"id": 3, "type": "series"}""", MediaItem::class.java)
        assertEquals("Sem título", item.displayTitle())
        assertEquals("", item.summary())
        assertNull(item.imageUrl())
        assertNull(item.backdropUrl())
        assertFalse(item.is_live)
        assertTrue(item.seasons.isEmpty())
        assertEquals("", item.year())
        assertEquals("", item.metaLine())
    }

    @Test
    fun parsesPlaybackAlternativesSubtitlesAndNavigation() {
        val json = """
            {
              "type": "episode", "id": 11, "name": "Piloto", "url": "https://cdn/a.m3u8",
              "format": "hls", "mime": "application/x-mpegURL",
              "subtitles": [{"label": "Português", "lang": "pt", "url": "https://cdn/pt.vtt"}],
              "alternatives": [{"url": "https://cdn/b.mp4", "format": "mp4", "mime": "video/mp4"}],
              "series": {"id": 4, "title": "Série", "slug": "serie"},
              "season": {"id": 5, "number": 1}, "episode_number": 2,
              "previous_episode_id": 10, "next_episode_id": 12
            }
        """.trimIndent()
        val playback = gson.fromJson(json, Playback::class.java)
        assertEquals("Piloto", playback.displayTitle())
        assertEquals("pt", playback.subtitles.single().lang)
        assertEquals("https://cdn/b.mp4", playback.alternatives.single().url)
        assertEquals("Série", playback.series?.title)
        assertEquals(2, playback.episode_number)
        assertEquals(10, playback.previous_episode_id)
        assertEquals(12, playback.next_episode_id)
        assertFalse(playback.is_live)
    }

    @Test
    fun parsesSearchAndPagedCollections() {
        val search = gson.fromJson(
            """{"query":"matrix","movies":[{"id":1,"type":"movie","title":"Matrix"}],"channels":[]}""",
            SearchResult::class.java,
        )
        assertEquals("matrix", search.query)
        assertEquals("Matrix", search.movies.single().displayTitle())
        assertTrue(search.series.isEmpty())
        val page = gson.fromJson(
            """{"data":[{"id":1,"type":"movie","title":"A"},{"id":2,"type":"movie","title":"B"}],"meta":{"total":2}}""",
            PagedMedia::class.java,
        )
        assertEquals(2, page.data.size)
        val empty = gson.fromJson("""{"meta":{"total":0}}""", PagedMedia::class.java)
        assertTrue(empty.data.isEmpty())
    }

    @Test
    fun parsesProfilesUsersAndVersionWithDefaults() {
        val profile = gson.fromJson("""{"id": 5, "name": "Kids", "is_kids": true}""", Profile::class.java)
        assertEquals("Kids", profile.name)
        assertTrue(profile.is_kids)
        assertFalse(profile.has_pin)
        assertNull(profile.avatar_url)
        val user = gson.fromJson("""{"id": 1, "name": "Ana", "email": "ana@example.com"}""", User::class.java)
        assertEquals("Ana", user.name)
        assertTrue(user.profiles.isEmpty())
        val version = gson.fromJson("""{"version_code": 2, "version_name": "1.1.0"}""", AppVersion::class.java)
        assertEquals(2, version.version_code)
        assertNull(version.download_url)
        val errorDetails = JsonParser.parseString("""{"pin":["PIN incorreto."]}""")
        assertTrue(errorDetails.asJsonObject.has("pin"))
    }
}
