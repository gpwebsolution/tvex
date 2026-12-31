package com.tvex.tv.data

import com.google.gson.JsonObject

class TvexRepository(private val api: TvexApi) {
    fun configure(baseUrl: String, token: String?) = api.configure(baseUrl, token)
    fun selectProfile(id: Int?, pin: String?) = api.selectProfile(id, pin)
    fun clearProfile() = api.clearProfile()

    suspend fun startDeviceLogin(deviceName: String): DeviceStart {
        val body = JsonObject().apply { addProperty("device_name", deviceName) }
        return api.postData("/auth/device", body, typeToken<DeviceStart>())
            ?: throw ApiException(500, "invalid_response")
    }

    suspend fun pollDevice(deviceCode: String): DevicePoll =
        api.getData("/auth/device/$deviceCode", typeToken<DevicePoll>())
            ?: DevicePoll(status = "pending")

    suspend fun me(): User =
        api.getData("/auth/me", typeToken<User>()) ?: throw ApiException(401, "unauthenticated")

    suspend fun profiles(): List<Profile> =
        api.getData("/profiles", typeToken<List<Profile>>()) ?: emptyList()

    suspend fun validateProfile(profileId: Int, pin: String?) {
        api.selectProfile(profileId, pin)
        api.requestData("GET", "/favorites?per_page=1", null)
    }

    suspend fun logout(token: String, baseUrl: String) {
        val logoutApi = TvexApi().apply { configure(baseUrl, token) }
        logoutApi.post("/auth/logout")
    }

    suspend fun home(): HomeData = api.getData("/home", typeToken<HomeData>()) ?: HomeData()

    suspend fun movies(): List<MediaItem> = paged("/movies?per_page=50")

    suspend fun series(): List<MediaItem> = paged("/series?per_page=50")

    suspend fun cartoons(): List<MediaItem> = paged("/cartoons?per_page=50")

    suspend fun documentaries(): List<MediaItem> = paged("/documentaries?per_page=50")

    suspend fun channels(): List<MediaItem> = paged("/channels?per_page=50")

    suspend fun catalog(path: String): List<MediaItem> = paged(path)

    private suspend fun paged(path: String): List<MediaItem> =
        api.getRoot<PagedMedia>(path, typeToken<PagedMedia>())?.data ?: emptyList()

    suspend fun movie(id: Int): MediaItem =
        api.getData("/movies/$id", typeToken<MediaItem>()) ?: throw notFound()

    suspend fun seriesDetail(id: Int): MediaItem =
        api.getData("/series/$id", typeToken<MediaItem>()) ?: throw notFound()

    suspend fun channel(id: Int): MediaItem =
        api.getData("/channels/$id", typeToken<MediaItem>()) ?: throw notFound()

    suspend fun search(query: String): SearchResult =
        api.getData("/search?q=${encodeQuery(query)}", typeToken<SearchResult>()) ?: SearchResult(query = query)

    suspend fun favorites(): List<FavoriteEntry> =
        api.getRoot<PagedFavorites>("/favorites?per_page=50", typeToken<PagedFavorites>())?.data ?: emptyList()

    suspend fun addFavorite(type: String, id: Int) {
        val body = JsonObject().apply {
            addProperty("type", type)
            addProperty("id", id)
        }
        api.post("/favorites", body)
    }

    suspend fun removeFavorite(id: Int) {
        api.delete("/favorites/$id")
    }

    suspend fun continueWatching(): List<HistoryEntry> =
        api.getData("/continue-watching?limit=20", typeToken<List<HistoryEntry>>()) ?: emptyList()

    suspend fun history(): List<HistoryEntry> =
        api.getRoot<PagedHistory>("/history?per_page=50", typeToken<PagedHistory>())?.data ?: emptyList()

    suspend fun saveHistory(type: String, id: Int, positionSeconds: Int, durationSeconds: Int) {
        if (type == "channel" || id == 0) return
        val body = JsonObject().apply {
            addProperty("type", type)
            addProperty("id", id)
            addProperty("position", positionSeconds.coerceAtLeast(0))
            addProperty("duration", durationSeconds.coerceAtLeast(0))
        }
        api.post("/history", body)
    }

    suspend fun removeHistory(id: Int) {
        api.delete("/history/$id")
    }

    suspend fun clearHistory() {
        api.delete("/history")
    }

    suspend fun playback(type: String, id: Int): Playback {
        val path = when (type) {
            "movie" -> "/playback/movie/$id"
            "episode" -> "/playback/episode/$id"
            "channel" -> "/playback/channel/$id"
            else -> throw ApiException(404, "not_found")
        }
        return api.getData(path, typeToken<Playback>()) ?: throw notFound()
    }

    suspend fun resumePositionMs(type: String, id: Int): Long {
        if (type == "channel") return 0L
        return runCatching {
            history().firstOrNull { entry ->
                entry.type == type && entry.item?.id == id && entry.position > 0
            }?.position?.times(1000L) ?: 0L
        }.getOrDefault(0L)
    }

    suspend fun appVersion(): AppVersion =
        api.getData("/app/version", typeToken<AppVersion>()) ?: AppVersion()

    private fun notFound() = ApiException(404, "not_found")

    private fun encodeQuery(value: String): String =
        java.net.URLEncoder.encode(value, Charsets.UTF_8.name())
}

data class PagedFavorites(val data: List<FavoriteEntry> = emptyList())
data class PagedHistory(val data: List<HistoryEntry> = emptyList())
