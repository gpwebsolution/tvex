package com.tvex.tv.ui

import android.app.Application
import android.net.Uri
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewModelScope
import androidx.media3.common.C
import androidx.media3.common.MediaItem as ExoMediaItem
import androidx.media3.common.MimeTypes
import androidx.media3.common.PlaybackException
import androidx.media3.common.Player
import androidx.media3.common.TrackSelectionOverride
import androidx.media3.common.Tracks
import androidx.media3.exoplayer.ExoPlayer
import androidx.media3.exoplayer.trackselection.DefaultTrackSelector
import com.tvex.tv.BuildConfig
import com.tvex.tv.data.ApiException
import com.tvex.tv.data.DeviceStart
import com.tvex.tv.data.ErrorMessages
import com.tvex.tv.data.FavoriteEntry
import com.tvex.tv.data.HistoryEntry
import com.tvex.tv.data.HomeData
import com.tvex.tv.data.MediaItem
import com.tvex.tv.data.Playback
import com.tvex.tv.data.Profile
import com.tvex.tv.data.SearchResult
import com.tvex.tv.data.SessionStore
import com.tvex.tv.data.SharedPrefsStore
import com.tvex.tv.data.TvexApi
import com.tvex.tv.data.TvexRepository
import com.tvex.tv.data.UrlPolicy
import com.tvex.tv.data.KeystoreSecretCipher
import com.tvex.tv.data.tvexPrefs
import com.tvex.tv.player.HistoryProgress
import com.tvex.tv.player.PlaybackErrors
import com.tvex.tv.player.PlaybackPlanner
import com.tvex.tv.player.PlaybackSourceCandidate
import com.tvex.tv.util.DeviceIdentity
import com.tvex.tv.util.UpdateChecker
import com.tvex.tv.util.UpdateInfo
import java.util.concurrent.atomic.AtomicBoolean
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.Job
import kotlinx.coroutines.async
import kotlinx.coroutines.coroutineScope
import kotlinx.coroutines.delay
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.isActive
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext

sealed interface Screen {
    data object Login : Screen
    data object DeviceCode : Screen
    data object Profiles : Screen
    data object Home : Screen
    data class Catalog(val kind: String, val title: String) : Screen
    data class Detail(val type: String, val id: Int) : Screen
    data object Search : Screen
    data object Favorites : Screen
    data object Continue : Screen
    data object History : Screen
    data object Settings : Screen
}

sealed interface PageState {
    data object Loading : PageState
    data class Error(val message: String, val allowLogout: Boolean = false) : PageState
    data class Login(val error: String? = null) : PageState
    data class DeviceCode(
        val data: DeviceStart? = null,
        val status: String = "",
        val error: String? = null,
    ) : PageState

    data class Profiles(
        val profiles: List<Profile> = emptyList(),
        val notice: String? = null,
    ) : PageState

    data class Home(
        val home: HomeData = HomeData(),
        val continueWatching: List<HistoryEntry> = emptyList(),
    ) : PageState

    data class Catalog(val items: List<MediaItem> = emptyList()) : PageState
    data class Detail(
        val item: MediaItem = MediaItem(),
        val favoriteId: Int? = null,
        val isFavorite: Boolean = false,
        val favoriteBusy: Boolean = false,
    ) : PageState
    data class Search(
        val query: String = "",
        val results: SearchResult = SearchResult(),
        val searching: Boolean = false,
        val error: String? = null,
    ) : PageState

    data class Favorites(val entries: List<FavoriteEntry> = emptyList()) : PageState
    data class Continue(val entries: List<HistoryEntry> = emptyList()) : PageState
    data class History(val entries: List<HistoryEntry> = emptyList()) : PageState
    data class Settings(
        val versionName: String = "",
        val versionCode: Int = 0,
        val baseUrl: String = "",
    ) : PageState
}

data class PinPrompt(
    val profile: Profile,
    val error: String? = null,
    val submitting: Boolean = false,
)

data class AppState(
    val booting: Boolean = true,
    val screen: Screen = Screen.Login,
    val page: PageState = PageState.Loading,
    val canGoBack: Boolean = false,
    val baseUrl: String = "",
    val hasToken: Boolean = false,
    val user: com.tvex.tv.data.User? = null,
    val profiles: List<Profile> = emptyList(),
    val activeProfile: Profile? = null,
    val loginMessage: String? = null,
    val pinPrompt: PinPrompt? = null,
    val clearHistoryConfirm: Boolean = false,
    val updateInfo: UpdateInfo? = null,
    val showUpdateDialog: Boolean = false,
    val updateMessage: String? = null,
    val snackbar: String? = null,
)

data class TrackChoice(
    val id: String,
    val label: String,
    val groupIndex: Int = -1,
    val trackIndex: Int = -1,
)

data class PlayerUiState(
    val title: String = "",
    val playback: Playback? = null,
    val activeSourceIndex: Int = 0,
    val sourceCount: Int = 0,
    val status: String = "Carregando vídeo...",
    val isPlaying: Boolean = false,
    val isBuffering: Boolean = true,
    val positionMs: Long = 0L,
    val durationMs: Long = 0L,
    val error: String? = null,
    val canRetry: Boolean = true,
    val speed: Float = 1f,
    val quality: String = QUALITY_AUTO,
    val audioOptions: List<TrackChoice> = DEFAULT_AUDIO,
    val selectedAudioId: String = AUDIO_AUTO,
    val subtitleOptions: List<TrackChoice> = DEFAULT_SUBTITLES,
    val selectedSubtitleId: String = SUBTITLE_OFF,
    val previousEpisodeId: Int? = null,
    val nextEpisodeId: Int? = null,
    val isLive: Boolean = false,
    val showSettings: Boolean = false,
    val controlsVisible: Boolean = true,
    val playerToken: Int = 0,
) {
    companion object {
        const val QUALITY_AUTO = "auto"
        const val AUDIO_AUTO = "auto"
        const val SUBTITLE_OFF = "off"
        val DEFAULT_AUDIO = listOf(TrackChoice(AUDIO_AUTO, "Padrão"))
        val DEFAULT_SUBTITLES = listOf(TrackChoice(SUBTITLE_OFF, "Desligado"))
        val QUALITY_OPTIONS = listOf(
            QUALITY_AUTO to "Automático",
            "1080p" to "1080p",
            "720p" to "720p",
            "480p" to "480p",
            "360p" to "360p",
        )
        val SPEED_OPTIONS = listOf(0.5f, 0.75f, 1f, 1.25f, 1.5f, 2f)
    }
}

private data class PlayRequest(
    val type: String,
    val id: Int,
    val title: String?,
    val startPositionSec: Int?,
)

class TvexViewModel(application: Application) : AndroidViewModel(application) {
    private val prefsStore = SharedPrefsStore(application.tvexPrefs())
    private val sessionStore = SessionStore(prefsStore, KeystoreSecretCipher())
    private val api = TvexApi()
    private val repository = TvexRepository(api)
    private val defaultBaseUrl = BuildConfig.API_BASE_URL.trim()

    private val _state = MutableStateFlow(AppState(baseUrl = defaultBaseUrl))
    val state: StateFlow<AppState> = _state.asStateFlow()

    private val _playerState = MutableStateFlow<PlayerUiState?>(null)
    val playerState: StateFlow<PlayerUiState?> = _playerState.asStateFlow()

    private data class BackEntry(val screen: Screen, val page: PageState)

    private val backStack = ArrayDeque<BackEntry>()
    private var screenJob: Job? = null
    private var pollJob: Job? = null
    private var searchJob: Job? = null
    private var playerFetchJob: Job? = null
    private var progressJob: Job? = null
    private var generation = 0
    private var updateChecked = false

    private var player: ExoPlayer? = null
    private var trackSelector: DefaultTrackSelector? = null
    private var playerListener: Player.Listener? = null
    private var activePlayback: Playback? = null
    private var candidates: List<PlaybackSourceCandidate> = emptyList()
    private var activeSourceIndex = 0
    private var pendingPlay: PlayRequest? = null
    private var resumeOnForeground = false
    private var lastHistoryReportAt = 0L
    private var playerTokenCounter = 0
    private val historySaving = AtomicBoolean(false)

    fun playerInstance(): ExoPlayer? = player

    init {
        boot()
    }

    private fun baseUrlFromStorage(): String {
        val saved = sessionStore.loadBaseUrl()
        val candidate = when {
            saved != null && UrlPolicy.validationError(saved, BuildConfig.ALLOW_HTTP) == null -> saved
            defaultBaseUrl.isNotBlank() && UrlPolicy.validationError(defaultBaseUrl, BuildConfig.ALLOW_HTTP) == null -> defaultBaseUrl
            else -> saved ?: defaultBaseUrl
        }
        return UrlPolicy.normalize(candidate)
    }

    private fun boot() {
        viewModelScope.launch {
            _state.update { it.copy(booting = true, page = PageState.Loading) }
            val baseUrl = baseUrlFromStorage()
            val token = withContext(Dispatchers.IO) { sessionStore.loadToken() }
            api.configure(baseUrl, token)
            if (token.isNullOrBlank()) {
                backStack.clear()
                _state.update {
                    it.copy(
                        booting = false,
                        baseUrl = baseUrl,
                        hasToken = false,
                        screen = Screen.Login,
                        page = PageState.Login(),
                        canGoBack = false,
                    )
                }
                return@launch
            }
            try {
                val user = repository.me()
                val profiles = repository.profiles()
                _state.update {
                    it.copy(
                        booting = false,
                        baseUrl = baseUrl,
                        hasToken = true,
                        user = user,
                        profiles = profiles,
                        screen = Screen.Profiles,
                    )
                }
                show(Screen.Profiles, profilesOverride = profiles)
            } catch (error: ApiException) {
                if (error.code == "unauthenticated" || error.code == "user_blocked") {
                    expireSession(if (error.code == "user_blocked") "Sua conta está bloqueada." else "Sessão expirada. Entre novamente.")
                } else {
                    _state.update {
                        it.copy(
                            booting = false,
                            baseUrl = baseUrl,
                            hasToken = true,
                            screen = Screen.Profiles,
                            page = PageState.Error(ErrorMessages.friendly(error), allowLogout = true),
                            canGoBack = false,
                        )
                    }
                }
            }
        }
    }

    fun retry() {
        val current = _state.value.screen
        if (current == Screen.Profiles && _state.value.user == null && _state.value.hasToken) {
            boot()
            return
        }
        loadScreen(current)
    }

    fun back(): Boolean {
        if (_playerState.value != null) {
            closePlayer(report = true)
            return true
        }
        if (backStack.isEmpty()) return false
        val previous = backStack.removeLast()
        if (previous.screen != Screen.DeviceCode) stopPolling()
        _state.update {
            it.copy(
                screen = previous.screen,
                page = previous.page,
                canGoBack = backStack.isNotEmpty(),
                pinPrompt = null,
                clearHistoryConfirm = false,
            )
        }
        if (previous.page is PageState.Loading || previous.page is PageState.Error) {
            loadScreen(previous.screen)
        }
        return true
    }

    fun consumeSnackbar() {
        _state.update { it.copy(snackbar = null) }
    }

    private fun snackbar(message: String) {
        _state.update { it.copy(snackbar = message) }
    }

    private fun navigate(screen: Screen) {
        val current = _state.value
        if (current.screen != screen) backStack.addLast(BackEntry(current.screen, current.page))
        show(screen)
    }

    private fun openRoot(screen: Screen) {
        backStack.clear()
        show(screen)
    }

    private fun show(
        screen: Screen,
        profilesOverride: List<Profile>? = null,
    ) {
        if (screen != Screen.DeviceCode) stopPolling()
        _state.update {
            it.copy(
                screen = screen,
                canGoBack = backStack.isNotEmpty(),
                pinPrompt = null,
                clearHistoryConfirm = false,
            )
        }
        if (screen == Screen.Profiles && profilesOverride != null) {
            _state.update {
                it.copy(page = PageState.Profiles(profilesOverride), profiles = profilesOverride)
            }
            return
        }
        if (screen == Screen.Login) {
            _state.update { it.copy(page = PageState.Login()) }
            return
        }
        loadScreen(screen)
    }

    private fun loadScreen(screen: Screen) {
        val requestGeneration = ++generation
        screenJob?.cancel()
        if (screen != Screen.DeviceCode) {
            _state.update { it.copy(page = PageState.Loading) }
        }
        screenJob = viewModelScope.launch {
            try {
                when (screen) {
                    Screen.Login -> _state.update { it.copy(page = PageState.Login()) }
                    Screen.DeviceCode -> Unit
                    Screen.Profiles -> {
                        val profiles = repository.profiles()
                        if (requestGeneration != generation) return@launch
                        _state.update {
                            it.copy(
                                profiles = profiles,
                                page = PageState.Profiles(profiles),
                                canGoBack = backStack.isNotEmpty(),
                            )
                        }
                    }
                    Screen.Home -> {
                        val page = loadHome()
                        if (requestGeneration != generation) return@launch
                        _state.update { it.copy(page = page) }
                        maybeCheckUpdates(manual = false)
                    }
                    is Screen.Catalog -> {
                        val items = when (screen.kind) {
                            "movies" -> repository.movies()
                            "series" -> repository.series()
                            "cartoons" -> repository.cartoons()
                            "documentaries" -> repository.documentaries()
                            "channels" -> repository.channels()
                            else -> repository.catalog("/${screen.kind}?per_page=50")
                        }
                        if (requestGeneration != generation) return@launch
                        _state.update { it.copy(page = PageState.Catalog(items)) }
                    }
                    is Screen.Detail -> {
                        val item = when (screen.type) {
                            "movie" -> repository.movie(screen.id)
                            "series" -> repository.seriesDetail(screen.id)
                            "channel" -> repository.channel(screen.id)
                            else -> throw ApiException(404, "not_found")
                        }
                        if (requestGeneration != generation) return@launch
                        val favorite = runCatching {
                            repository.favorites().firstOrNull {
                                it.type == screen.type && it.item?.id == screen.id
                            }
                        }.getOrNull()
                        if (requestGeneration != generation) return@launch
                        _state.update {
                            it.copy(
                                page = PageState.Detail(
                                    item = item,
                                    favoriteId = favorite?.id,
                                    isFavorite = favorite != null,
                                ),
                            )
                        }
                    }
                    Screen.Search -> {
                        _state.update { it.copy(page = PageState.Search()) }
                    }
                    Screen.Favorites -> {
                        val entries = repository.favorites()
                        if (requestGeneration != generation) return@launch
                        _state.update { it.copy(page = PageState.Favorites(entries)) }
                    }
                    Screen.Continue -> {
                        val entries = repository.continueWatching()
                        if (requestGeneration != generation) return@launch
                        _state.update { it.copy(page = PageState.Continue(entries)) }
                    }
                    Screen.History -> {
                        val entries = repository.history()
                        if (requestGeneration != generation) return@launch
                        _state.update { it.copy(page = PageState.History(entries)) }
                    }
                    Screen.Settings -> {
                        _state.update {
                            it.copy(
                                page = PageState.Settings(
                                    versionName = BuildConfig.VERSION_NAME,
                                    versionCode = BuildConfig.VERSION_CODE,
                                    baseUrl = _state.value.baseUrl,
                                ),
                            )
                        }
                    }
                }
            } catch (error: ApiException) {
                if (requestGeneration != generation) return@launch
                if (error.code == "unauthenticated" || error.code == "user_blocked") {
                    expireSession(if (error.code == "user_blocked") "Sua conta está bloqueada." else "Sessão expirada. Entre novamente.")
                    return@launch
                }
                _state.update {
                    it.copy(
                        page = PageState.Error(
                            message = ErrorMessages.friendly(error),
                            allowLogout = screen == Screen.Profiles,
                        ),
                    )
                }
            } catch (error: Exception) {
                if (requestGeneration != generation) return@launch
                _state.update {
                    it.copy(page = PageState.Error("Não foi possível carregar esta tela. Tente novamente."))
                }
            }
        }
    }

    private suspend fun loadHome(): PageState.Home = coroutineScope {
        val home = async { repository.home() }
        val continueWatching = async {
            runCatching { repository.continueWatching() }.getOrDefault(emptyList())
        }
        PageState.Home(home.await(), continueWatching.await())
    }

    // Login por código da TV

    fun submitLogin(baseUrlInput: String) {
        val validation = UrlPolicy.validationError(baseUrlInput, BuildConfig.ALLOW_HTTP)
        if (validation != null) {
            _state.update { it.copy(page = PageState.Login(validation)) }
            return
        }
        val baseUrl = UrlPolicy.normalize(baseUrlInput)
        sessionStore.saveBaseUrl(baseUrl)
        api.configure(baseUrl, null)
        backStack.clear()
        backStack.addLast(BackEntry(Screen.Login, _state.value.page))
        _state.update {
            it.copy(
                baseUrl = baseUrl,
                hasToken = false,
                loginMessage = null,
                page = PageState.DeviceCode(status = "Gerando código..."),
            )
        }
        show(Screen.DeviceCode)
        _state.update { it.copy(canGoBack = true) }
        startDeviceFlow()
    }

    private fun startDeviceFlow() {
        pollJob?.cancel()
        stopPolling()
        _state.update { it.copy(page = PageState.DeviceCode(status = "Gerando código...")) }
        pollJob = viewModelScope.launch {
            try {
                val start = repository.startDeviceLogin(
                    DeviceIdentity.format(android.os.Build.MANUFACTURER, android.os.Build.MODEL),
                )
                if (_state.value.screen != Screen.DeviceCode) return@launch
                _state.update {
                    it.copy(
                        page = PageState.DeviceCode(
                            data = start,
                            status = "Aguardando autorização no site...",
                        ),
                    )
                }
                pollDevice(start)
            } catch (error: ApiException) {
                if (_state.value.screen != Screen.DeviceCode) return@launch
                _state.update {
                    it.copy(page = PageState.DeviceCode(error = ErrorMessages.friendly(error)))
                }
            } catch (error: Exception) {
                _state.update {
                    it.copy(page = PageState.DeviceCode(error = "Não foi possível gerar o código. Tente novamente."))
                }
            }
        }
    }

    fun retryDeviceStart() {
        val baseUrl = _state.value.baseUrl
        api.configure(baseUrl, null)
        startDeviceFlow()
    }

    private suspend fun pollDevice(start: DeviceStart) {
        val interval = maxOf(2, start.interval)
        while (viewModelScope.isActive && _state.value.screen == Screen.DeviceCode) {
            delay(interval * 1000L)
            if (_state.value.screen != Screen.DeviceCode) break
            try {
                val poll = repository.pollDevice(start.device_code)
                if (poll.status == "approved" && !poll.token.isNullOrBlank()) {
                    val token = poll.token
                    sessionStore.saveToken(token)
                    api.configure(_state.value.baseUrl, token)
                    api.clearProfile()
                    stopPolling()
                    _state.update {
                        it.copy(
                            hasToken = true,
                            user = poll.user ?: it.user,
                            activeProfile = null,
                            profiles = emptyList(),
                            loginMessage = null,
                        )
                    }
                    backStack.clear()
                    _state.update { it.copy(screen = Screen.Profiles, canGoBack = false) }
                    loadScreen(Screen.Profiles)
                    return
                }
            } catch (error: ApiException) {
                if (error.code in TERMINAL_DEVICE_ERRORS) {
                    _state.update { it.copy(page = PageState.DeviceCode(data = start, error = ErrorMessages.friendly(error))) }
                    return
                }
                val temporary = if (error.code == "network_error") {
                    "Sem conexão. Tentando novamente..."
                } else {
                    "Falha temporária. Tentando novamente..."
                }
                _state.update {
                    it.copy(page = PageState.DeviceCode(data = start, status = temporary))
                }
                delay(5000L)
            }
        }
    }

    private fun stopPolling() {
        pollJob?.cancel()
        pollJob = null
    }

    // Perfis

    fun selectProfile(profile: Profile) {
        if (profile.has_pin) {
            _state.update { it.copy(pinPrompt = PinPrompt(profile)) }
        } else {
            validateProfile(profile, null, fromDialog = false)
        }
    }

    fun submitPin(pin: String) {
        val prompt = _state.value.pinPrompt ?: return
        val clean = pin.trim()
        if (clean.isEmpty()) {
            _state.update { it.copy(pinPrompt = prompt.copy(error = "Informe o PIN.")) }
            return
        }
        if (clean.length !in 4..6 || clean.any { !it.isDigit() }) {
            _state.update { it.copy(pinPrompt = prompt.copy(error = "O PIN tem de 4 a 6 dígitos.")) }
            return
        }
        validateProfile(prompt.profile, clean, fromDialog = true)
    }

    fun dismissPin() {
        _state.update { it.copy(pinPrompt = null) }
    }

    private fun validateProfile(profile: Profile, pin: String?, fromDialog: Boolean) {
        _state.update {
            it.copy(
                pinPrompt = if (fromDialog) it.pinPrompt?.copy(submitting = true, error = null) else it.pinPrompt,
            )
        }
        viewModelScope.launch {
            try {
                repository.validateProfile(profile.id, pin)
                _state.update {
                    it.copy(
                        pinPrompt = null,
                        activeProfile = profile,
                        profiles = it.profiles.map { item -> if (item.id == profile.id) profile else item },
                        screen = Screen.Home,
                        page = PageState.Loading,
                        canGoBack = false,
                    )
                }
                backStack.clear()
                historySaving.set(false)
                loadScreen(Screen.Home)
            } catch (error: ApiException) {
                repository.clearProfile()
                if (error.code == "unauthenticated" || error.code == "user_blocked") {
                    _state.update { it.copy(pinPrompt = null) }
                    expireSession(if (error.code == "user_blocked") "Sua conta está bloqueada." else "Sessão expirada. Entre novamente.")
                    return@launch
                }
                val message = ErrorMessages.friendly(error)
                if (fromDialog && error.code in PIN_ERRORS) {
                    _state.update { it.copy(pinPrompt = it.pinPrompt?.copy(submitting = false, error = message)) }
                } else if (error.code in PIN_ERRORS) {
                    _state.update { it.copy(pinPrompt = PinPrompt(profile, error = message)) }
                } else {
                    _state.update {
                        it.copy(
                            pinPrompt = null,
                            page = PageState.Profiles(it.profiles, notice = message),
                        )
                    }
                }
            }
        }
    }

    fun switchProfile() {
        closePlayer(report = true)
        repository.clearProfile()
        backStack.clear()
        _state.update {
            it.copy(
                activeProfile = null,
                screen = Screen.Profiles,
                page = PageState.Loading,
                canGoBack = false,
            )
        }
        loadScreen(Screen.Profiles)
    }

    // Logout

    fun logout() {
        val token = api.token
        val baseUrl = api.baseUrl
        stopPolling()
        closePlayer(report = false)
        sessionStore.clearToken()
        api.configure(_state.value.baseUrl, null)
        api.clearProfile()
        backStack.clear()
        generation++
        _state.update {
            it.copy(
                hasToken = false,
                user = null,
                profiles = emptyList(),
                activeProfile = null,
                screen = Screen.Login,
                page = PageState.Login(),
                canGoBack = false,
                pinPrompt = null,
                clearHistoryConfirm = false,
                loginMessage = "Sessão encerrada.",
                updateInfo = null,
                showUpdateDialog = false,
                snackbar = null,
            )
        }
        if (!token.isNullOrBlank()) {
            viewModelScope.launch {
                runCatching { repository.logout(token, baseUrl) }
            }
        }
    }

    private fun expireSession(message: String) {
        stopPolling()
        closePlayer(report = false)
        sessionStore.clearToken()
        api.configure(_state.value.baseUrl, null)
        api.clearProfile()
        backStack.clear()
        generation++
        _state.update {
            it.copy(
                hasToken = false,
                user = null,
                profiles = emptyList(),
                activeProfile = null,
                screen = Screen.Login,
                page = PageState.Login(),
                canGoBack = false,
                pinPrompt = null,
                loginMessage = message,
                updateInfo = null,
                showUpdateDialog = false,
            )
        }
    }

    // Catálogo e ações

    fun openItem(item: MediaItem) {
        when (item.type) {
            "movie", "series", "channel" -> navigate(Screen.Detail(item.type, item.id))
            "episode" -> play("episode", item.id, item.displayTitle())
        }
    }

    fun openCatalog(kind: String, title: String) {
        navigate(Screen.Catalog(kind, title))
    }

    fun openFavorites() = navigate(Screen.Favorites)
    fun openContinue() = navigate(Screen.Continue)
    fun openHistory() = navigate(Screen.History)
    fun openSearch() = navigate(Screen.Search)
    fun openSettings() = openRoot(Screen.Settings)
    fun openHome() = openRoot(Screen.Home)
    fun openProfilesRoot() = openRoot(Screen.Profiles)

    fun updateSearchQuery(query: String) {
        val page = _state.value.page as? PageState.Search ?: return
        val updated = page.copy(query = query, error = null)
        _state.update { it.copy(page = updated) }
        searchJob?.cancel()
        val term = query.trim()
        if (term.length < 2) {
            _state.update {
                val current = it.page as? PageState.Search
                if (current != null && current.query == query) {
                    it.copy(page = current.copy(results = SearchResult(), searching = false, error = null))
                } else it
            }
            return
        }
        searchJob = viewModelScope.launch {
            delay(400)
            _state.update {
                val current = it.page as? PageState.Search
                if (current != null && current.query == query) {
                    it.copy(page = current.copy(searching = true))
                } else it
            }
            try {
                val result = repository.search(term)
                _state.update {
                    val current = it.page as? PageState.Search
                    if (current != null && current.query == query) {
                        it.copy(page = current.copy(results = result, searching = false, error = null))
                    } else it
                }
            } catch (error: ApiException) {
                if (error.code == "unauthenticated") {
                    expireSession("Sessão expirada. Entre novamente.")
                    return@launch
                }
                _state.update {
                    val current = it.page as? PageState.Search
                    if (current != null && current.query == query) {
                        it.copy(page = current.copy(searching = false, error = ErrorMessages.friendly(error)))
                    } else it
                }
            }
        }
    }

    fun toggleFavorite() {
        val page = _state.value.page as? PageState.Detail ?: return
        if (page.favoriteBusy) return
        val item = page.item
        if (item.type !in setOf("movie", "series", "channel") || item.id <= 0) return
        _state.update {
            val current = it.page as? PageState.Detail
            if (current != null && current.item.id == item.id) {
                it.copy(page = current.copy(favoriteBusy = true))
            } else it
        }
        viewModelScope.launch {
            try {
                if (page.favoriteId != null) {
                    repository.removeFavorite(page.favoriteId)
                    _state.update {
                        val current = it.page as? PageState.Detail
                        if (current != null && current.item.id == item.id) {
                            it.copy(page = current.copy(favoriteId = null, isFavorite = false, favoriteBusy = false))
                        } else it
                    }
                    snackbar("Favorito removido.")
                } else {
                    repository.addFavorite(item.type, item.id)
                    val favoriteId = runCatching {
                        repository.favorites().firstOrNull {
                            it.type == item.type && it.item?.id == item.id
                        }?.id
                    }.getOrNull()
                    _state.update {
                        val current = it.page as? PageState.Detail
                        if (current != null && current.item.id == item.id) {
                            it.copy(
                                page = current.copy(
                                    favoriteId = favoriteId,
                                    isFavorite = true,
                                    favoriteBusy = false,
                                ),
                            )
                        } else it
                    }
                    snackbar("Adicionado aos favoritos.")
                }
            } catch (error: ApiException) {
                _state.update {
                    val current = it.page as? PageState.Detail
                    if (current != null && current.item.id == item.id) {
                        it.copy(page = current.copy(favoriteBusy = false))
                    } else it
                }
                if (error.code == "unauthenticated") {
                    expireSession("Sessão expirada. Entre novamente.")
                } else {
                    snackbar(ErrorMessages.friendly(error))
                }
            }
        }
    }

    fun addFavorite(type: String, id: Int) {
        viewModelScope.launch {
            try {
                repository.addFavorite(type, id)
                snackbar("Adicionado aos favoritos.")
            } catch (error: ApiException) {
                if (error.code == "unauthenticated") {
                    expireSession("Sessão expirada. Entre novamente.")
                } else {
                    snackbar(ErrorMessages.friendly(error))
                }
            }
        }
    }

    fun removeFavorite(id: Int) {
        viewModelScope.launch {
            try {
                repository.removeFavorite(id)
                snackbar("Favorito removido.")
                loadScreen(Screen.Favorites)
            } catch (error: ApiException) {
                if (error.code == "unauthenticated") {
                    expireSession("Sessão expirada. Entre novamente.")
                } else {
                    snackbar(ErrorMessages.friendly(error))
                }
            }
        }
    }

    fun removeHistory(id: Int, fromHistory: Boolean) {
        viewModelScope.launch {
            try {
                repository.removeHistory(id)
                snackbar("Histórico removido.")
                loadScreen(if (fromHistory) Screen.History else Screen.Continue)
            } catch (error: ApiException) {
                if (error.code == "unauthenticated") {
                    expireSession("Sessão expirada. Entre novamente.")
                } else {
                    snackbar(ErrorMessages.friendly(error))
                }
            }
        }
    }

    fun askClearHistory() {
        _state.update { it.copy(clearHistoryConfirm = true) }
    }

    fun cancelClearHistory() {
        _state.update { it.copy(clearHistoryConfirm = false) }
    }

    fun clearHistory() {
        _state.update { it.copy(clearHistoryConfirm = false) }
        viewModelScope.launch {
            try {
                repository.clearHistory()
                snackbar("Histórico limpo.")
                loadScreen(Screen.History)
            } catch (error: ApiException) {
                if (error.code == "unauthenticated") {
                    expireSession("Sessão expirada. Entre novamente.")
                } else {
                    snackbar(ErrorMessages.friendly(error))
                }
            }
        }
    }

    fun openContinueEntry(entry: HistoryEntry) {
        val item = entry.item ?: return
        val type = entry.type.ifBlank { item.type }
        if (type == "channel") {
            navigate(Screen.Detail("channel", item.id))
        } else {
            play(type, item.id, item.displayTitle(), entry.position)
        }
    }

    fun openHistoryEntry(entry: HistoryEntry) {
        val item = entry.item ?: return
        openItem(item)
    }

    fun openFavoriteEntry(entry: FavoriteEntry) {
        entry.item?.let(::openItem)
    }

    fun playFromDetail(item: MediaItem) {
        play(item.type, item.id, item.displayTitle())
    }

    fun playEpisode(item: MediaItem, seriesTitle: String? = null) {
        val prefix = seriesTitle?.takeIf { it.isNotBlank() }?.let { "$it · " }.orEmpty()
        play("episode", item.id, prefix + item.displayTitle())
    }

    // Atualizações

    fun checkUpdatesManually() {
        maybeCheckUpdates(manual = true)
    }

    private fun maybeCheckUpdates(manual: Boolean) {
        if (!manual && updateChecked) return
        updateChecked = true
        viewModelScope.launch {
            try {
                val result = repository.appVersion()
                val available = UpdateChecker.available(BuildConfig.VERSION_CODE, result)
                if (available != null) {
                    _state.update { it.copy(updateInfo = available, showUpdateDialog = true) }
                } else if (manual) {
                    snackbar("Você está na versão mais recente.")
                }
            } catch (error: Exception) {
                if (manual) snackbar("Não foi possível verificar atualizações agora.")
            }
        }
    }

    fun dismissUpdateDialog() {
        _state.update { it.copy(showUpdateDialog = false) }
    }

    // Player

    fun play(type: String, id: Int, title: String? = null, startPositionSec: Int? = null) {
        if (type == "channel") stopPlayerInternal(report = true)
        else closePlayer(report = true)
        playerTokenCounter++
        pendingPlay = PlayRequest(type, id, title, startPositionSec)
        _playerState.value = PlayerUiState(
            title = title ?: "Carregando...",
            status = "Carregando vídeo...",
            controlsVisible = true,
            playerToken = playerTokenCounter,
        )
        playerFetchJob?.cancel()
        playerFetchJob = viewModelScope.launch {
            try {
                val playback = repository.playback(type, id)
                val startMs = when {
                    playback.is_live -> 0L
                    startPositionSec != null -> (startPositionSec * 1000L).coerceAtLeast(0L)
                    else -> repository.resumePositionMs(playback.type, playback.id)
                }
                preparePlayback(playback, startMs)
            } catch (error: ApiException) {
                if (error.code == "unauthenticated") {
                    closePlayer(report = false)
                    expireSession("Sessão expirada. Entre novamente.")
                    return@launch
                }
                _playerState.update {
                    it?.copy(
                        status = "",
                        error = ErrorMessages.friendly(error),
                        canRetry = true,
                        isBuffering = false,
                    )
                }
            } catch (error: Exception) {
                _playerState.update {
                    it?.copy(
                        status = "",
                        error = "Não foi possível iniciar a reprodução.",
                        canRetry = true,
                        isBuffering = false,
                    )
                }
            }
        }
    }

    private fun preparePlayback(playback: Playback, startMs: Long) {
        activePlayback = playback
        candidates = PlaybackPlanner.sources(playback)
        activeSourceIndex = 0
        lastHistoryReportAt = 0L
        val title = playback.displayTitle()
        if (candidates.isEmpty()) {
            _playerState.update {
                it?.copy(
                    title = title,
                    playback = playback,
                    status = "",
                    error = "Nenhuma fonte de reprodução disponível.",
                    canRetry = false,
                    isBuffering = false,
                    isLive = playback.is_live,
                )
            }
            return
        }
        ensurePlayer()
        resetTrackSelection()
        _playerState.update {
            it?.copy(
                title = title,
                playback = playback,
                sourceCount = candidates.size,
                activeSourceIndex = 0,
                status = "Carregando vídeo...",
                error = null,
                canRetry = true,
                isBuffering = true,
                isLive = playback.is_live,
                previousEpisodeId = playback.previous_episode_id,
                nextEpisodeId = playback.next_episode_id,
                positionMs = startMs,
                durationMs = 0L,
                isPlaying = false,
                playerToken = maxOf(it.playerToken, playerTokenCounter),
            )
        }
        prepareSource(0, startMs)
    }

    private fun ensurePlayer() {
        if (player != null) return
        val selector = DefaultTrackSelector(getApplication())
        val exo = ExoPlayer.Builder(getApplication())
            .setTrackSelector(selector)
            .build()
        val listener = object : Player.Listener {
            override fun onPlaybackStateChanged(playbackState: Int) {
                val state = _playerState.value ?: return
                when (playbackState) {
                    Player.STATE_BUFFERING -> _playerState.update {
                        it?.copy(isBuffering = true, status = if (state.error == null) "Carregando vídeo..." else it.status)
                    }
                    Player.STATE_READY -> {
                        val exoPlayer = player ?: return
                        val duration = exoPlayer.duration.takeIf { it > 0 } ?: 0L
                        _playerState.update {
                            it?.copy(
                                isBuffering = false,
                                durationMs = duration,
                                status = if (state.isLive) "AO VIVO" else "",
                                error = null,
                            )
                        }
                        startProgressLoop()
                    }
                    Player.STATE_ENDED -> handlePlaybackEnded()
                    Player.STATE_IDLE -> Unit
                }
            }

            override fun onIsPlayingChanged(isPlaying: Boolean) {
                _playerState.update { it?.copy(isPlaying = isPlaying) }
                if (!isPlaying) saveHistorySnapshot(force = true)
            }

            override fun onPlayerError(error: PlaybackException) {
                handlePlayerError(error)
            }

            override fun onTracksChanged(tracks: Tracks) {
                refreshTracks(tracks)
            }
        }
        exo.addListener(listener)
        player = exo
        trackSelector = selector
        playerListener = listener
    }

    private fun prepareSource(index: Int, startMs: Long) {
        val exo = player ?: return
        val source = candidates.getOrNull(index) ?: return
        activeSourceIndex = index
        lastHistoryReportAt = 0L
        val subtitleConfigs = source.subtitles
            .filter { it.url.isNotBlank() }
            .mapIndexed { position, track ->
                ExoMediaItem.SubtitleConfiguration.Builder(Uri.parse(track.url))
                    .setMimeType(MimeTypes.TEXT_VTT)
                    .setLanguage(track.lang)
                    .setLabel(track.label ?: track.lang ?: "Legenda ${position + 1}")
                    .setSelectionFlags(0)
                    .build()
            }
        val mimeType = when {
            source.mime.equals("application/x-mpegURL", ignoreCase = true) -> MimeTypes.APPLICATION_M3U8
            source.format.equals("hls", ignoreCase = true) -> MimeTypes.APPLICATION_M3U8
            source.format.equals("webm", ignoreCase = true) -> MimeTypes.VIDEO_WEBM
            else -> MimeTypes.VIDEO_MP4
        }
        val mediaItem = ExoMediaItem.Builder()
            .setUri(source.url)
            .setMimeType(mimeType)
            .setSubtitleConfigurations(subtitleConfigs)
            .build()
        resetTrackSelection()
        _playerState.update {
            it?.copy(
                activeSourceIndex = index,
                status = if (index > 0) {
                    "Tentando fonte alternativa ${index + 1} de ${candidates.size}..."
                } else {
                    "Carregando vídeo..."
                },
                isBuffering = true,
                isPlaying = false,
                error = null,
                positionMs = startMs,
                audioOptions = PlayerUiState.DEFAULT_AUDIO,
                selectedAudioId = PlayerUiState.AUDIO_AUTO,
                subtitleOptions = PlayerUiState.DEFAULT_SUBTITLES,
                selectedSubtitleId = PlayerUiState.SUBTITLE_OFF,
            )
        }
        exo.setMediaItem(mediaItem, startMs.coerceAtLeast(0L))
        exo.prepare()
        exo.playWhenReady = true
    }

    private fun handlePlayerError(error: PlaybackException) {
        val exo = player ?: return
        val currentPosition = maxOf(exo.currentPosition.coerceAtLeast(0L), _playerState.value?.positionMs ?: 0L)
        val nextIndex = activeSourceIndex + 1
        if (nextIndex < candidates.size) {
            _playerState.update {
                it?.copy(
                    status = "Fonte falhou. Tentando alternativa ${nextIndex + 1} de ${candidates.size}...",
                    isBuffering = true,
                    error = null,
                    positionMs = currentPosition,
                )
            }
            prepareSource(nextIndex, currentPosition)
            return
        }
        _playerState.update {
            it?.copy(
                status = "",
                isBuffering = false,
                isPlaying = false,
                error = PlaybackErrors.friendly(error.errorCode),
                canRetry = true,
                controlsVisible = true,
            )
        }
    }

    private fun handlePlaybackEnded() {
        val playback = activePlayback
        val state = _playerState.value ?: return
        val duration = state.durationMs.takeIf { it > 0 }
            ?: player?.duration?.takeIf { it > 0 }
            ?: state.positionMs
        saveHistoryPayload(positionMs = duration, durationMs = duration)
        val nextId = playback?.next_episode_id
        if (nextId != null && !state.isLive) {
            _playerState.update {
                it?.copy(
                    status = "Carregando próximo episódio...",
                    isBuffering = true,
                    isPlaying = false,
                    positionMs = 0L,
                )
            }
            playerFetchJob?.cancel()
            playerFetchJob = viewModelScope.launch {
                try {
                    val next = repository.playback("episode", nextId)
                    preparePlayback(next, 0L)
                } catch (error: ApiException) {
                    _playerState.update {
                        it?.copy(
                            status = "",
                            error = ErrorMessages.friendly(error),
                            isBuffering = false,
                            canRetry = false,
                        )
                    }
                }
            }
        } else {
            _playerState.update {
                it?.copy(
                    status = "Reprodução concluída: ${playback?.displayTitle() ?: state.title}",
                    isPlaying = false,
                    isBuffering = false,
                    positionMs = duration,
                    durationMs = duration,
                    controlsVisible = true,
                )
            }
        }
    }

    fun togglePlayPause() {
        val exo = player ?: return
        if (_playerState.value?.error != null) return
        if (exo.isPlaying) {
            exo.pause()
        } else if (exo.playbackState == Player.STATE_ENDED) {
            exo.seekTo(0)
            exo.play()
        } else {
            exo.play()
        }
        _playerState.update { it?.copy(controlsVisible = true) }
    }

    fun seekBy(deltaMs: Long) {
        val exo = player ?: return
        if (_playerState.value?.isLive == true) return
        val duration = exo.duration.takeIf { it > 0 } ?: Long.MAX_VALUE
        val target = (exo.currentPosition + deltaMs).coerceIn(0L, duration)
        exo.seekTo(target)
        _playerState.update { it?.copy(positionMs = target, controlsVisible = true) }
    }

    fun seekTo(positionMs: Long) {
        val exo = player ?: return
        if (_playerState.value?.isLive == true) return
        val duration = exo.duration.takeIf { it > 0 } ?: positionMs.coerceAtLeast(0L)
        val target = positionMs.coerceIn(0L, duration)
        exo.seekTo(target)
        _playerState.update { it?.copy(positionMs = target, controlsVisible = true) }
    }

    fun setSpeed(speed: Float) {
        player?.setPlaybackSpeed(speed)
        _playerState.update { it?.copy(speed = speed) }
    }

    fun setQuality(quality: String) {
        val selector = trackSelector ?: return
        val builder = selector.buildUponParameters()
            .clearOverridesOfType(C.TRACK_TYPE_VIDEO)
            .setMaxVideoSize(Int.MAX_VALUE, Int.MAX_VALUE)
            .setMaxVideoBitrate(Int.MAX_VALUE)
            .setMaxVideoFrameRate(Int.MAX_VALUE)
        when (quality) {
            "1080p" -> builder.setMaxVideoSize(1920, 1080)
            "720p" -> builder.setMaxVideoSize(1280, 720)
            "480p" -> builder.setMaxVideoSize(854, 480)
            "360p" -> builder.setMaxVideoSize(640, 360)
        }
        selector.setParameters(builder.build())
        _playerState.update { it?.copy(quality = quality) }
    }

    fun setAudioTrack(choice: TrackChoice) {
        val exo = player ?: return
        val parameters = exo.trackSelectionParameters.buildUpon()
        if (choice.groupIndex < 0 || choice.trackIndex < 0) {
            parameters.clearOverridesOfType(C.TRACK_TYPE_AUDIO)
        } else {
            val group = exo.currentTracks.groups.getOrNull(choice.groupIndex) ?: return
            parameters.setOverrideForType(
                TrackSelectionOverride(group.mediaTrackGroup, choice.trackIndex),
            )
        }
        exo.trackSelectionParameters = parameters.build()
        _playerState.update { it?.copy(selectedAudioId = choice.id) }
    }

    fun setSubtitleTrack(choice: TrackChoice) {
        val exo = player ?: return
        val parameters = exo.trackSelectionParameters.buildUpon()
        if (choice.groupIndex < 0 || choice.trackIndex < 0) {
            parameters.setTrackTypeDisabled(C.TRACK_TYPE_TEXT, true)
            parameters.clearOverridesOfType(C.TRACK_TYPE_TEXT)
        } else {
            val group = exo.currentTracks.groups.getOrNull(choice.groupIndex) ?: return
            parameters.setTrackTypeDisabled(C.TRACK_TYPE_TEXT, false)
            parameters.setOverrideForType(
                TrackSelectionOverride(group.mediaTrackGroup, choice.trackIndex),
            )
        }
        exo.trackSelectionParameters = parameters.build()
        _playerState.update { it?.copy(selectedSubtitleId = choice.id) }
        refreshTracks(exo.currentTracks)
    }

    fun toggleSettings() {
        _playerState.update { it?.copy(showSettings = !it.showSettings, controlsVisible = true) }
    }

    fun showControls() {
        _playerState.update { it?.copy(controlsVisible = true) }
    }

    fun hideControls() {
        val state = _playerState.value ?: return
        if (state.isPlaying && state.error == null && !state.showSettings) {
            _playerState.update { it?.copy(controlsVisible = false) }
        }
    }

    fun retryPlayer() {
        val request = pendingPlay
        if (player == null && request != null) {
            play(request.type, request.id, request.title, request.startPositionSec)
            return
        }
        val exo = player ?: return
        val start = maxOf(exo.currentPosition.coerceAtLeast(0L), _playerState.value?.positionMs ?: 0L)
        prepareSource(activeSourceIndex.coerceIn(0, (candidates.size - 1).coerceAtLeast(0)), start)
    }

    fun playNextEpisode() {
        val nextId = activePlayback?.next_episode_id ?: return
        switchEpisode(nextId)
    }

    fun playPreviousEpisode() {
        val previousId = activePlayback?.previous_episode_id ?: return
        switchEpisode(previousId)
    }

    private fun switchEpisode(episodeId: Int) {
        saveHistorySnapshot(force = true)
        _playerState.update {
            it?.copy(
                status = "Carregando episódio...",
                isBuffering = true,
                error = null,
                showSettings = false,
                positionMs = 0L,
                controlsVisible = true,
            )
        }
        playerFetchJob?.cancel()
        playerFetchJob = viewModelScope.launch {
            try {
                val next = repository.playback("episode", episodeId)
                preparePlayback(next, 0L)
            } catch (error: ApiException) {
                _playerState.update {
                    it?.copy(
                        status = "",
                        error = ErrorMessages.friendly(error),
                        isBuffering = false,
                        canRetry = false,
                    )
                }
            }
        }
    }

    fun closePlayer(report: Boolean) {
        stopPlayerInternal(report)
    }

    private fun stopPlayerInternal(report: Boolean) {
        playerFetchJob?.cancel()
        playerFetchJob = null
        progressJob?.cancel()
        progressJob = null
        if (report) saveHistorySnapshot(force = true)
        resumeOnForeground = false
        pendingPlay = null
        activePlayback = null
        candidates = emptyList()
        activeSourceIndex = 0
        playerListener?.let { listener -> player?.removeListener(listener) }
        player?.release()
        player = null
        playerListener = null
        trackSelector = null
        _playerState.value = null
    }

    private fun resetTrackSelection() {
        val selector = trackSelector ?: return
        val builder = selector.buildUponParameters()
            .clearOverridesOfType(C.TRACK_TYPE_AUDIO)
            .clearOverridesOfType(C.TRACK_TYPE_TEXT)
            .clearOverridesOfType(C.TRACK_TYPE_VIDEO)
            .setTrackTypeDisabled(C.TRACK_TYPE_TEXT, true)
            .setMaxVideoSize(Int.MAX_VALUE, Int.MAX_VALUE)
            .setMaxVideoBitrate(Int.MAX_VALUE)
            .setMaxVideoFrameRate(Int.MAX_VALUE)
        val quality = _playerState.value?.quality ?: PlayerUiState.QUALITY_AUTO
        when (quality) {
            "1080p" -> builder.setMaxVideoSize(1920, 1080)
            "720p" -> builder.setMaxVideoSize(1280, 720)
            "480p" -> builder.setMaxVideoSize(854, 480)
            "360p" -> builder.setMaxVideoSize(640, 360)
        }
        selector.setParameters(builder.build())
        _playerState.update {
            it?.copy(
                selectedAudioId = PlayerUiState.AUDIO_AUTO,
                selectedSubtitleId = PlayerUiState.SUBTITLE_OFF,
            )
        }
    }

    private fun refreshTracks(tracks: Tracks) {
        val exo = player ?: return
        val audio = mutableListOf(TrackChoice(PlayerUiState.AUDIO_AUTO, "Padrão"))
        val subtitles = mutableListOf(TrackChoice(PlayerUiState.SUBTITLE_OFF, "Desligado"))
        var selectedAudio = PlayerUiState.AUDIO_AUTO
        val subtitlesDisabled = exo.trackSelectionParameters.disabledTrackTypes.contains(C.TRACK_TYPE_TEXT)
        var selectedSubtitle = if (subtitlesDisabled) PlayerUiState.SUBTITLE_OFF else null
        tracks.groups.forEachIndexed { groupIndex, group ->
            val type = group.type
            if (type != C.TRACK_TYPE_AUDIO && type != C.TRACK_TYPE_TEXT) return@forEachIndexed
            for (trackIndex in 0 until group.length) {
                val format = group.getTrackFormat(trackIndex)
                val id = "g${groupIndex}t$trackIndex"
                val fallback = if (type == C.TRACK_TYPE_AUDIO) "Áudio ${trackIndex + 1}" else "Legenda ${trackIndex + 1}"
                val label = format.label?.takeIf { it.isNotBlank() }
                    ?: format.language?.takeIf { it.isNotBlank() }
                    ?: fallback
                val choice = TrackChoice(id, label, groupIndex, trackIndex)
                if (type == C.TRACK_TYPE_AUDIO) {
                    audio.add(choice)
                    if (group.isSelected && group.isTrackSelected(trackIndex)) selectedAudio = id
                } else {
                    subtitles.add(choice)
                    if (!subtitlesDisabled && group.isSelected && group.isTrackSelected(trackIndex)) {
                        selectedSubtitle = id
                    }
                }
            }
        }
        _playerState.update {
            it?.copy(
                audioOptions = audio,
                selectedAudioId = selectedAudio,
                subtitleOptions = subtitles,
                selectedSubtitleId = selectedSubtitle ?: PlayerUiState.SUBTITLE_OFF,
            )
        }
    }

    private fun startProgressLoop() {
        if (progressJob?.isActive == true) return
        progressJob?.cancel()
        progressJob = viewModelScope.launch {
            while (isActive && _playerState.value != null) {
                val exo = player ?: break
                val state = _playerState.value ?: break
                val position = exo.currentPosition.coerceAtLeast(0L)
                val duration = exo.duration.takeIf { it > 0 } ?: state.durationMs
                _playerState.update { it?.copy(positionMs = position, durationMs = duration) }
                val now = System.currentTimeMillis()
                if (exo.isPlaying && !state.isLive && now - lastHistoryReportAt >= 10_000L) {
                    lastHistoryReportAt = now
                    saveHistorySnapshot()
                }
                delay(1000L)
            }
        }
    }

    private fun saveHistorySnapshot(force: Boolean = false) {
        val state = _playerState.value ?: return
        if (state.isLive) return
        val playback = activePlayback ?: return
        val exo = player
        val position = exo?.currentPosition?.takeIf { it > 0 } ?: state.positionMs
        val duration = exo?.duration?.takeIf { it > 0 } ?: state.durationMs
        if (!force && position <= 0) return
        saveHistoryPayload(position, duration, playback)
    }

    private fun saveHistoryPayload(positionMs: Long, durationMs: Long, playback: Playback? = activePlayback) {
        val payload = HistoryProgress.payload(playback, positionMs, durationMs) ?: return
        if (!historySaving.compareAndSet(false, true)) return
        viewModelScope.launch {
            try {
                repository.saveHistory(payload.type, payload.id, payload.positionSeconds, payload.durationSeconds)
            } catch (_: Exception) {
                // progresso será reenviado no próximo ciclo
            } finally {
                historySaving.set(false)
            }
        }
    }

    fun onBackground() {
        val exo = player ?: return
        if (exo.isPlaying && _playerState.value?.error == null) {
            resumeOnForeground = true
            exo.pause()
            saveHistorySnapshot(force = true)
        }
    }

    fun onForeground() {
        val exo = player ?: return
        val state = _playerState.value ?: return
        if (resumeOnForeground && state.error == null && state.playback != null) {
            resumeOnForeground = false
            exo.play()
        }
    }

    override fun onCleared() {
        stopPlayerInternal(report = true)
        super.onCleared()
    }

    companion object {
        private val TERMINAL_DEVICE_ERRORS = setOf(
            "device_code_expired",
            "device_code_consumed",
            "invalid_device_code",
            "too_many_requests",
            "user_blocked",
        )
        private val PIN_ERRORS = setOf(
            "profile_pin_required",
            "profile_pin_invalid",
            "profile_locked",
        )
    }
}
