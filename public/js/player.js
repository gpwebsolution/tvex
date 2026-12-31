(function () {
  document.addEventListener('DOMContentLoaded', function () {
    var video = document.getElementById('tvex-player');
    if (!video || !window.videojs) return;

    var shell = document.getElementById('tvex-player-shell');
    var settingsPanel = document.getElementById('tvex-settings-panel');
    var settingsToggle = document.getElementById('tvex-settings-toggle');
    var settingsClose = document.getElementById('tvex-settings-close');
    var settings = {
      qualityGroup: document.getElementById('tvex-quality-group'),
      quality: document.getElementById('tvex-quality'),
      audioGroup: document.getElementById('tvex-audio-group'),
      audio: document.getElementById('tvex-audio'),
      subtitles: document.getElementById('tvex-subtitles'),
      speed: document.getElementById('tvex-speed')
    };
    var errorBox = document.getElementById('tvex-player-error');
    var seek = document.getElementById('tvex-seek');
    var currentLabel = document.getElementById('tvex-current');
    var durationLabel = document.getElementById('tvex-duration');
    var volume = document.getElementById('tvex-volume');
    var muteBtn = document.getElementById('tvex-mute');
    var playCenter = document.getElementById('tvex-play-center');
    var playBottom = document.getElementById('tvex-play-bottom');
    var back10 = document.getElementById('tvex-back-10');
    var forward10 = document.getElementById('tvex-forward-10');
    var back10Bottom = document.getElementById('tvex-back-10-bottom');
    var forward10Bottom = document.getElementById('tvex-forward-10-bottom');
    var pipBtn = document.getElementById('tvex-pip');
    var pipSettings = document.getElementById('tvex-pip-settings');
    var fullscreenBtn = document.getElementById('tvex-fullscreen');
    var loading = document.getElementById('tvex-loading');
    var castBadge = document.getElementById('tvex-cast-badge');
    var castStatus = document.getElementById('tvex-cast-status');

    var data = video.dataset;
    var saveUrl = data.saveUrl;
    var watchableType = data.watchableType;
    var watchableId = data.watchableId;
    var isLive = data.isLive === '1';
    var resume = parseInt(data.resume || '0', 10);
    var initialDuration = parseFloat(data.duration || '0') || 0;
    var rawSources = data.sources || '[]';
    var fallbackSourceUrl = data.sourceUrl;
    var fallbackSourceType = data.sourceType || 'video/mp4';

    var options = { controls: false, preload: 'metadata', fluid: true, playbackRates: [0.5, 0.75, 1, 1.25, 1.5, 2] };
    var hasMse = typeof window.MediaSource !== 'undefined'
      && typeof window.MediaSource.isTypeSupported === 'function'
      && window.MediaSource.isTypeSupported('video/mp4; codecs="avc1.42E01E,mp4a.40.2"');
    if (window.videojs.Vhs && hasMse) {
      options.html5 = {
        vhs: { overrideNative: true },
        nativeAudioTracks: false,
        nativeVideoTracks: false
      };
    }
    var player = window.videojs(video, options);
    var mediaEl = (player.el() && player.el().querySelector('video')) || video;
    var playButtons = [playCenter, playBottom].filter(Boolean);

    var hasEnded = false;
    var lastSave = 0;
    var isSeeking = false;
    var lastVolume = 1;
    var idleTimer = null;
    var sourceIndex = 0;
    var sources = [];
    var castContext = null;
    var castSdkLoading = null;

    try {
      var parsedSources = JSON.parse(rawSources);
      if (Array.isArray(parsedSources)) sources = parsedSources;
    } catch (e) {}
    if (!sources.length && fallbackSourceUrl) {
      sources = [{ url: fallbackSourceUrl, type: fallbackSourceType }];
    }

    try {
      var storedVolume = window.localStorage.getItem('tvex-player-volume');
      if (storedVolume !== null && !isNaN(parseFloat(storedVolume))) {
        lastVolume = Math.min(1, Math.max(0, parseFloat(storedVolume)));
        player.volume(lastVolume);
      }
    } catch (e) {}

    function formatTime(value) {
      if (!isFinite(value) || value < 0) value = 0;
      var total = Math.floor(value);
      var hours = Math.floor(total / 3600);
      var minutes = Math.floor((total % 3600) / 60);
      var seconds = total % 60;
      if (hours > 0) return hours + ':' + String(minutes).padStart(2, '0') + ':' + String(seconds).padStart(2, '0');
      return minutes + ':' + String(seconds).padStart(2, '0');
    }

    function loadSource() {
      var current = sources[sourceIndex];
      if (!current) return;
      player.src({ src: current.url, type: current.type || 'video/mp4' });
    }

    function showError(message) {
      if (!errorBox) return;
      errorBox.textContent = message;
      errorBox.classList.remove('d-none');
    }

    function hideError() {
      if (errorBox) errorBox.classList.add('d-none');
    }

    function setLoading(visible) {
      if (loading) loading.classList.toggle('d-none', !visible);
    }

    function saveProgress(force, positionOverride) {
      if (isLive || !saveUrl) return;
      var duration = Math.floor(player.duration() || 0);
      var current = positionOverride !== undefined ? Math.floor(positionOverride) : Math.floor(player.currentTime() || 0);
      if (current <= 0) return;
      var now = Date.now();
      if (!force && now - lastSave < 10000) return;
      lastSave = now;
      var token = document.querySelector('meta[name="csrf-token"]');
      fetch(saveUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': token ? token.content : ''
        },
        body: JSON.stringify({ type: watchableType, id: parseInt(watchableId, 10), position: current, duration: duration }),
        keepalive: true
      }).catch(function () {});
    }

    function setPlayState(playing) {
      if (shell) shell.classList.toggle('is-playing', playing);
      playButtons.forEach(function (button) {
        var playIcon = button.querySelector('.tvex-icon-play');
        var pauseIcon = button.querySelector('.tvex-icon-pause');
        if (playIcon) playIcon.classList.toggle('d-none', playing);
        if (pauseIcon) pauseIcon.classList.toggle('d-none', !playing);
        button.setAttribute('aria-label', playing ? 'Pausar' : 'Reproduzir');
      });
    }

    function togglePlay() {
      if (player.paused()) {
        var attempt = player.play();
        if (attempt && typeof attempt.catch === 'function') attempt.catch(function () {});
      } else {
        player.pause();
      }
    }

    function skip(seconds) {
      if (isLive || !isFinite(player.duration())) return;
      var target = Math.min(Math.max(0, (player.currentTime() || 0) + seconds), player.duration());
      player.currentTime(target);
      showControls();
    }

    function bufferedEnd(current) {
      var end = 0;
      try {
        var buffered = player.buffered();
        for (var i = 0; i < buffered.length; i++) {
          if (buffered.start(i) <= current + 1 && buffered.end(i) > end) end = buffered.end(i);
        }
      } catch (e) {}
      return end;
    }

    function paintSeek(current, duration, buffered) {
      if (!seek) return;
      if (!duration || duration <= 0) {
        seek.style.background = '#374151';
        return;
      }
      var played = Math.min(100, Math.max(0, current / duration * 100));
      var loaded = Math.min(100, Math.max(played, buffered / duration * 100));
      seek.style.background = 'linear-gradient(to right, var(--tv-sky) 0%, var(--tv-sky) ' + played + '%, #94a3b8 ' + played + '%, #94a3b8 ' + loaded + '%, #374151 ' + loaded + '%, #374151 100%)';
    }

    function updateProgressUI() {
      if (isLive) return;
      var duration = player.duration();
      if (!isFinite(duration) || duration <= 0) duration = initialDuration;
      var current = player.currentTime() || 0;
      if (seek) {
        seek.max = duration > 0 ? duration : 100;
        if (!isSeeking) seek.value = duration > 0 ? Math.min(current, duration) : 0;
      }
      if (currentLabel) currentLabel.textContent = formatTime(current);
      if (durationLabel) durationLabel.textContent = duration > 0 ? formatTime(duration) : '0:00';
      paintSeek(current, duration, bufferedEnd(current));
    }

    function updateVolumeUI() {
      if (!volume) return;
      var level = player.volume();
      var muted = player.muted() || level === 0;
      volume.value = muted ? 0 : level;
      if (muteBtn) {
        var normal = muteBtn.querySelector('.tvex-icon-volume');
        var silent = muteBtn.querySelector('.tvex-icon-muted');
        if (normal) normal.classList.toggle('d-none', muted);
        if (silent) silent.classList.toggle('d-none', !muted);
        muteBtn.setAttribute('aria-label', muted ? 'Ativar som' : 'Silenciar');
      }
    }

    function updateFullscreenUI() {
      if (!fullscreenBtn) return;
      var active = document.fullscreenElement || document.webkitFullscreenElement;
      var isFull = active === shell || (active && shell && shell.contains(active));
      var expand = fullscreenBtn.querySelector('.tvex-icon-expand');
      var compress = fullscreenBtn.querySelector('.tvex-icon-compress');
      if (expand) expand.classList.toggle('d-none', !!isFull);
      if (compress) compress.classList.toggle('d-none', !isFull);
      fullscreenBtn.setAttribute('aria-label', isFull ? 'Sair da tela cheia' : 'Tela cheia');
    }

    function showControls() {
      if (!shell) return;
      shell.classList.remove('is-idle');
      if (idleTimer) window.clearTimeout(idleTimer);
      idleTimer = null;
      if (!player.paused() && !shell.classList.contains('settings-open')) {
        idleTimer = window.setTimeout(function () {
          if (player.paused() || !shell || shell.classList.contains('settings-open')) return;
          var active = document.activeElement;
          if (active && (active.tagName === 'INPUT' || active.tagName === 'SELECT') && shell.contains(active)) return;
          shell.classList.add('is-idle');
        }, 3200);
      }
    }

    function toggleSettings(force) {
      if (!settingsPanel || !settingsToggle) return;
      var open = typeof force === 'boolean' ? force : settingsPanel.classList.contains('d-none');
      settingsPanel.classList.toggle('d-none', !open);
      if (shell) shell.classList.toggle('settings-open', open);
      settingsToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open) showControls();
    }

    function togglePip() {
      if (document.pictureInPictureElement) {
        if (document.exitPictureInPicture) document.exitPictureInPicture().catch(function () {});
        return;
      }
      if (mediaEl && document.pictureInPictureEnabled && typeof mediaEl.requestPictureInPicture === 'function') {
        var attempt = mediaEl.requestPictureInPicture();
        if (attempt && typeof attempt.catch === 'function') attempt.catch(function () {});
      }
    }

    function toggleFullscreen() {
      var active = document.fullscreenElement || document.webkitFullscreenElement;
      if (active) {
        if (document.exitFullscreen) document.exitFullscreen().catch(function () {});
        else if (document.webkitExitFullscreen) document.webkitExitFullscreen();
        return;
      }
      if (shell && shell.requestFullscreen) {
        shell.requestFullscreen().catch(function () {
          if (mediaEl && mediaEl.webkitEnterFullscreen) mediaEl.webkitEnterFullscreen();
        });
      } else if (shell && shell.webkitRequestFullscreen) {
        shell.webkitRequestFullscreen();
      } else if (mediaEl && mediaEl.webkitEnterFullscreen) {
        mediaEl.webkitEnterFullscreen();
      }
    }

    function setCastUI(active) {
      if (shell) shell.classList.toggle('is-casting', !!active);
      if (castBadge) castBadge.classList.toggle('d-none', !active);
      if (castStatus && active) castStatus.textContent = 'Transmitindo para TV';
      document.querySelectorAll('.tvex-cast-label').forEach(function (label) {
        label.textContent = active ? 'Transmitindo' : 'Transmitir';
      });
    }

    function isCasting() {
      var session = castContext && typeof castContext.getCurrentSession === 'function' ? castContext.getCurrentSession() : null;
      if (session) return true;
      try {
        if (mediaEl && mediaEl.remote && mediaEl.remote.state === 'connected') return true;
      } catch (e) {}
      return false;
    }

    function showCastHelp() {
      var modal = document.getElementById('tvexCastHelp');
      if (modal && window.bootstrap && window.bootstrap.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(modal).show();
      }
    }

    function currentSource() {
      return sources[sourceIndex] || sources[0] || null;
    }

    function castLoadMedia() {
      var session = castContext && castContext.getCurrentSession();
      var current = currentSource();
      if (!session || !current || !window.chrome || !window.chrome.cast) return;
      try {
        var mime = current.type || 'video/mp4';
        var info = new window.chrome.cast.media.MediaInfo(current.url, mime);
        info.metadata = new window.chrome.cast.media.GenericMediaMetadata();
        info.metadata.title = (shell && shell.dataset.title) || document.title;
        var request = new window.chrome.cast.media.LoadRequest(info);
        request.autoplay = true;
        if (!isLive && player.currentTime && player.currentTime() > 1) request.currentTime = player.currentTime();
        session.loadMedia(request).then(function () {
          setCastUI(true);
          if (!player.paused()) player.pause();
        }).catch(function () {
          showError('Não foi possível transmitir este conteúdo para a TV.');
          setCastUI(false);
        });
      } catch (e) {
        showCastHelp();
      }
    }

    function initCast() {
      var framework = window.cast && window.cast.framework;
      if (castContext || !framework || !framework.CastContext) return;
      try {
        castContext = framework.CastContext.getInstance();
        castContext.setOptions({
          autoJoinPolicy: window.chrome && window.chrome.cast && window.chrome.cast.AutoJoinPolicy
            ? window.chrome.cast.AutoJoinPolicy.ORIGIN_SCOPED
            : 'origin_scoped',
          receiverApplicationId: 'CC1AD845',
          language: 'pt-BR'
        });
        var eventType = framework.CastContextEventType && framework.CastContextEventType.SESSION_STATE_CHANGED;
        if (eventType) {
          castContext.addEventListener(eventType, function (event) {
            var state = event && event.sessionState;
            var states = framework.SessionState || {};
            var started = state === states.SESSION_STARTED || state === states.SESSION_RESUMED || state === 'SESSION_STARTED' || state === 'SESSION_RESUMED';
            var ended = state === states.SESSION_ENDED || state === states.SESSION_ENDED_WITH_ERROR || state === 'SESSION_ENDED' || state === 'SESSION_ENDED_WITH_ERROR';
            if (started) {
              setCastUI(true);
              if (!player.paused()) player.pause();
            } else if (ended) {
              setCastUI(false);
            }
          });
        }
      } catch (e) {
        castContext = null;
      }
    }

    function loadCastSdk() {
      if (window.cast && window.cast.framework && window.cast.framework.CastContext) {
        initCast();
        return Promise.resolve(!!castContext);
      }
      if (castSdkLoading) return castSdkLoading;
      castSdkLoading = new Promise(function (resolve) {
        var settled = false;
        function finish(ok) {
          if (settled) return;
          settled = true;
          resolve(ok);
        }
        window.__onGCastApiAvailable = function (available) {
          if (!available) {
            finish(false);
            return;
          }
          initCast();
          finish(!!castContext);
        };
        var existing = document.querySelector('script[data-tvex-cast]');
        if (existing) {
          if (window.cast && window.cast.framework && window.cast.framework.CastContext) {
            initCast();
            finish(!!castContext);
          } else {
            existing.addEventListener('load', function () {
              initCast();
              if (!settled) finish(!!castContext);
            });
            existing.addEventListener('error', function () { finish(false); });
          }
          return;
        }
        var script = document.createElement('script');
        script.src = 'https://www.gstatic.com/cv/js/sender/v1/cast_sender.js?loadCastFramework=1';
        script.async = true;
        script.dataset.tvexCast = '1';
        script.onload = function () {
          if (window.cast && window.cast.framework) {
            initCast();
            if (!settled) finish(!!castContext);
          }
        };
        script.onerror = function () { finish(false); };
        document.head.appendChild(script);
        window.setTimeout(function () {
          if (window.cast && window.cast.framework) {
            initCast();
            finish(!!castContext);
          } else {
            finish(false);
          }
        }, 8000);
      });
      return castSdkLoading;
    }

    function fallbackCast() {
      if (mediaEl && typeof mediaEl.webkitShowPlaybackTargetPicker === 'function') {
        try {
          mediaEl.webkitShowPlaybackTargetPicker();
          return;
        } catch (e) {}
      }
      if (mediaEl && mediaEl.remote && typeof mediaEl.remote.prompt === 'function') {
        var attempt = mediaEl.remote.prompt();
        if (attempt && typeof attempt.catch === 'function') {
          attempt.catch(function () { showCastHelp(); });
        }
        return;
      }
      showCastHelp();
    }

    function startCast() {
      if (isCasting()) {
        if (castContext && castContext.getCurrentSession()) {
          castContext.endCurrentSession(true);
        } else {
          setCastUI(false);
        }
        return;
      }
      if (window.isSecureContext === false) {
        fallbackCast();
        return;
      }
      loadCastSdk().then(function (available) {
        if (available && castContext) {
          castContext.requestSession().then(function () {
            castLoadMedia();
          }).catch(function (error) {
            var code = error && (error.code || error);
            if (String(code).toLowerCase().indexOf('cancel') !== -1) return;
            fallbackCast();
          });
        } else {
          fallbackCast();
        }
      });
    }

    function setupQuality() {
      var select = settings.quality;
      if (!select || typeof player.qualityLevels !== 'function') return;
      var levels = player.qualityLevels();
      function refresh() {
        var optionsList = [];
        for (var i = 0; i < levels.length; i++) {
          var label = levels[i].height ? levels[i].height + 'p' : 'Nível ' + (i + 1);
          if (levels[i].bitrate) label += ' · ' + Math.round(levels[i].bitrate / 1000) + ' kbps';
          optionsList.push({ index: i, label: label });
        }
        select.innerHTML = '';
        var auto = document.createElement('option');
        auto.value = '-1';
        auto.textContent = 'Automático';
        select.appendChild(auto);
        optionsList.forEach(function (level) {
          var opt = document.createElement('option');
          opt.value = level.index;
          opt.textContent = level.label;
          select.appendChild(opt);
        });
        select.value = '-1';
        if (settings.qualityGroup) settings.qualityGroup.classList.toggle('d-none', optionsList.length < 2);
      }
      if (select.dataset.listenersAttached !== '1') {
        levels.on('addqualitylevel', refresh);
        levels.on('removequalitylevel', refresh);
        select.addEventListener('change', function () {
          var chosen = parseInt(select.value, 10);
          var currentLevels = player.qualityLevels();
          for (var i = 0; i < currentLevels.length; i++) {
            currentLevels[i].enabled = (chosen === -1 || i === chosen);
          }
        });
        select.dataset.listenersAttached = '1';
      }
      refresh();
    }

    function setupAudio() {
      var select = settings.audio;
      if (!select || typeof player.audioTracks !== 'function') return;
      var tracks = player.audioTracks();
      function refresh() {
        select.innerHTML = '';
        for (var i = 0; i < tracks.length; i++) {
          var opt = document.createElement('option');
          opt.value = i;
          opt.textContent = tracks[i].label || tracks[i].language || 'Faixa ' + (i + 1);
          select.appendChild(opt);
        }
        if (settings.audioGroup) settings.audioGroup.classList.toggle('d-none', tracks.length < 2);
      }
      if (select.dataset.listenersAttached !== '1') {
        tracks.addEventListener('addtrack', refresh);
        tracks.addEventListener('removetrack', refresh);
        select.addEventListener('change', function () {
          var currentTracks = player.audioTracks();
          for (var i = 0; i < currentTracks.length; i++) currentTracks[i].enabled = (i === parseInt(select.value, 10));
        });
        select.dataset.listenersAttached = '1';
      }
      refresh();
    }

    function setupSubtitles() {
      var select = settings.subtitles;
      if (!select || typeof player.textTracks !== 'function') return;
      var tracks = player.textTracks();
      function trackList() {
        var list = [];
        for (var i = 0; i < tracks.length; i++) {
          var track = tracks[i];
          if (track.kind === 'subtitles' || track.kind === 'captions') {
            list.push({ index: i, track: track, label: track.label || track.language || 'Legenda ' + (list.length + 1) });
          }
        }
        return list;
      }
      function refresh() {
        var list = trackList();
        var showing = -1;
        select.innerHTML = '';
        var off = document.createElement('option');
        off.value = '-1';
        off.textContent = 'Desativadas';
        select.appendChild(off);
        list.forEach(function (item) {
          var opt = document.createElement('option');
          opt.value = item.index;
          opt.textContent = item.label;
          select.appendChild(opt);
          if (item.track.mode === 'showing') showing = item.index;
        });
        select.value = String(showing);
        select.disabled = list.length === 0;
      }
      if (select.dataset.listenersAttached !== '1') {
        tracks.addEventListener('addtrack', refresh);
        tracks.addEventListener('removetrack', refresh);
        select.addEventListener('change', function () {
          var chosen = parseInt(select.value, 10);
          for (var i = 0; i < tracks.length; i++) {
            var track = tracks[i];
            if (track.kind === 'subtitles' || track.kind === 'captions') {
              track.mode = (i === chosen) ? 'showing' : 'disabled';
            }
          }
        });
        select.dataset.listenersAttached = '1';
      }
      refresh();
    }

    player.on('loadedmetadata', function () {
      if (!isLive && resume > 5 && isFinite(player.duration()) && resume < player.duration() - 5) {
        player.currentTime(resume);
      }
      setupQuality();
      setupAudio();
      setupSubtitles();
      updateProgressUI();
      updateVolumeUI();
    });
    player.on('durationchange', updateProgressUI);
    player.on('timeupdate', function () {
      if (!hasEnded) saveProgress(false);
      updateProgressUI();
    });
    player.on('progress', updateProgressUI);
    player.on('seeking', function () { setLoading(true); });
    player.on('seeked', function () { setLoading(false); updateProgressUI(); });
    player.on('waiting', function () { setLoading(true); });
    player.on('loadstart', function () { updateProgressUI(); });
    player.on('canplay', function () { setLoading(false); });
    player.on('playing', function () {
      hideError();
      setLoading(false);
      setPlayState(true);
      showControls();
    });
    player.on('play', function () {
      setPlayState(true);
      showControls();
    });
    player.on('pause', function () {
      setPlayState(false);
      setLoading(false);
      updateProgressUI();
      if (!hasEnded) saveProgress(true);
      showControls();
    });
    player.on('ended', function () {
      if (isLive || hasEnded) return;
      hasEnded = true;
      setPlayState(false);
      saveProgress(true, player.duration());
      showControls();
    });
    player.on('volumechange', updateVolumeUI);
    player.on('ratechange', function () {
      if (settings.speed && parseFloat(settings.speed.value) !== player.playbackRate()) {
        settings.speed.value = String(player.playbackRate());
      }
    });
    player.on('error', function () {
      setLoading(false);
      if (sourceIndex < sources.length - 1) {
        sourceIndex++;
        showError('Fonte indisponível. Tentando fonte alternativa...');
        loadSource();
        var attempt = player.play();
        if (attempt && typeof attempt.catch === 'function') attempt.catch(function () {});
        return;
      }
      var err = player.error();
      var messages = {
        1: 'Reprodução interrompida pelo usuário.',
        2: 'Falha de conexão com a fonte de vídeo.',
        3: 'Erro ao decodificar o conteúdo.',
        4: 'Formato ou fonte de vídeo inválida ou removida.',
        5: 'Conteúdo indisponível no momento.'
      };
      showError(messages[err && err.code] || 'Não foi possível reproduzir este conteúdo.');
    });

    if (playCenter) playCenter.addEventListener('click', togglePlay);
    if (playBottom) playBottom.addEventListener('click', togglePlay);
    [back10, back10Bottom].forEach(function (button) {
      if (button) button.addEventListener('click', function () { skip(-10); });
    });
    [forward10, forward10Bottom].forEach(function (button) {
      if (button) button.addEventListener('click', function () { skip(10); });
    });
    if (muteBtn) muteBtn.addEventListener('click', function () {
      if (player.muted() || player.volume() === 0) {
        player.muted(false);
        if (player.volume() === 0) player.volume(lastVolume || 1);
      } else {
        player.muted(true);
      }
    });
    if (volume) volume.addEventListener('input', function () {
      var level = Math.min(1, Math.max(0, parseFloat(volume.value) || 0));
      player.volume(level);
      player.muted(level === 0);
      if (level > 0) {
        lastVolume = level;
        try { window.localStorage.setItem('tvex-player-volume', String(level)); } catch (e) {}
      }
    });
    if (settings.speed) settings.speed.addEventListener('change', function () {
      var rate = parseFloat(settings.speed.value) || 1;
      player.playbackRate(rate);
    });
    if (settingsToggle) settingsToggle.addEventListener('click', function () { toggleSettings(); });
    if (settingsClose) settingsClose.addEventListener('click', function () { toggleSettings(false); });
    if (seek) {
      seek.addEventListener('pointerdown', function () { isSeeking = true; });
      seek.addEventListener('input', function () {
        isSeeking = true;
        if (!isFinite(player.duration())) return;
        var target = parseFloat(seek.value) || 0;
        player.currentTime(Math.min(target, player.duration()));
        updateProgressUI();
      });
      function finishSeek() {
        isSeeking = false;
        updateProgressUI();
        saveProgress(true);
      }
      seek.addEventListener('change', finishSeek);
      seek.addEventListener('pointerup', function () {
        if (!isSeeking) return;
        isSeeking = false;
        updateProgressUI();
      });
    }
    [pipBtn, pipSettings].forEach(function (button) {
      if (button) button.addEventListener('click', togglePip);
    });
    if (fullscreenBtn) fullscreenBtn.addEventListener('click', toggleFullscreen);
    document.querySelectorAll('[data-cast-trigger]').forEach(function (button) {
      button.addEventListener('click', startCast);
    });

    if (shell) {
      shell.addEventListener('pointermove', showControls);
      shell.addEventListener('pointerdown', showControls);
      shell.addEventListener('touchstart', showControls, { passive: true });
      shell.addEventListener('click', function (event) {
        if (event.target.closest('button,a,input,select,label,.tvex-settings-panel')) return;
        if (shell.classList.contains('settings-open')) {
          toggleSettings(false);
          return;
        }
        if (shell.classList.contains('is-idle')) {
          showControls();
          return;
        }
        togglePlay();
      });
    }
    document.addEventListener('click', function (event) {
      if (!settingsPanel || settingsPanel.classList.contains('d-none')) return;
      if (settingsPanel.contains(event.target)) return;
      if (settingsToggle && (event.target === settingsToggle || settingsToggle.contains(event.target))) return;
      toggleSettings(false);
    });
    document.addEventListener('fullscreenchange', updateFullscreenUI);
    document.addEventListener('webkitfullscreenchange', updateFullscreenUI);
    document.addEventListener('keydown', function (event) {
      var target = event.target;
      if (target && (target.tagName === 'INPUT' || target.tagName === 'SELECT' || target.tagName === 'TEXTAREA' || target.isContentEditable)) return;
      if (event.ctrlKey || event.metaKey || event.altKey) return;
      var key = event.key;
      if (key === ' ' || key === 'k' || key === 'K') {
        event.preventDefault();
        togglePlay();
      } else if (key === 'ArrowRight' && !isLive) {
        event.preventDefault();
        skip(10);
      } else if (key === 'ArrowLeft' && !isLive) {
        event.preventDefault();
        skip(-10);
      } else if (key === 'ArrowUp') {
        event.preventDefault();
        player.volume(Math.min(1, player.volume() + 0.05));
        player.muted(false);
        showControls();
      } else if (key === 'ArrowDown') {
        event.preventDefault();
        player.volume(Math.max(0, player.volume() - 0.05));
        showControls();
      } else if (key === 'm' || key === 'M') {
        if (muteBtn) muteBtn.click();
      } else if (key === 'f' || key === 'F') {
        toggleFullscreen();
      } else if (key === 'Escape' && settingsPanel && !settingsPanel.classList.contains('d-none')) {
        toggleSettings(false);
      }
    });

    if (pipBtn && !(document.pictureInPictureEnabled)) pipBtn.classList.add('d-none');
    if (pipSettings && !(document.pictureInPictureEnabled)) pipSettings.classList.add('d-none');
    if (volume) volume.value = player.volume();
    updateFullscreenUI();
    updateVolumeUI();
    setPlayState(false);
    try {
      if (mediaEl && mediaEl.remote && typeof mediaEl.remote.addEventListener === 'function') {
        mediaEl.remote.addEventListener('connect', function () { setCastUI(true); });
        mediaEl.remote.addEventListener('disconnect', function () { setCastUI(false); });
      }
    } catch (e) {}

    window.addEventListener('beforeunload', function () { if (!hasEnded) saveProgress(true); });
    if (sources.length) loadSource();
  });
})();
