(function () {
  document.addEventListener('DOMContentLoaded', function () {
    var video = document.getElementById('tvex-player');
    if (!video || !window.videojs) return;

    var options = { controls: true, preload: 'metadata', fluid: true, playbackRates: [0.5, 1, 1.5, 2] };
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
    var errorBox = document.getElementById('tvex-player-error');
    var saveUrl = video.dataset.saveUrl;
    var watchableType = video.dataset.watchableType;
    var watchableId = video.dataset.watchableId;
    var isLive = video.dataset.isLive === '1';
    var resume = parseInt(video.dataset.resume || '0', 10);
    var hasEnded = false;
    var lastSave = 0;
    var sources = [];
    try {
      var parsedSources = JSON.parse(video.dataset.sources || '[]');
      if (Array.isArray(parsedSources)) sources = parsedSources;
    } catch (e) {}
    if (!sources.length && video.dataset.sourceUrl) {
      sources = [{ url: video.dataset.sourceUrl, type: video.dataset.sourceType || 'video/mp4' }];
    }
    var sourceIndex = 0;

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

    player.on('loadedmetadata', function () {
      if (!isLive && resume > 5 && resume < (player.duration() || 0) - 5) {
        player.currentTime(resume);
      }
    });

    player.on('timeupdate', function () { if (!hasEnded) saveProgress(false); });
    player.on('pause', function () { if (!hasEnded) saveProgress(true); });
    player.on('ended', function () {
      if (isLive || hasEnded) return;
      hasEnded = true;
      saveProgress(true, player.duration());
    });
    player.on('error', function () {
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
    player.on('playing', function () {
      if (errorBox) errorBox.classList.add('d-none');
    });
    function setupQuality() {
      var select = document.getElementById('tvex-quality');
      if (!select || typeof player.qualityLevels !== 'function') return;
      var levels = player.qualityLevels();
      function refresh() {
        var options = [];
        for (var i = 0; i < levels.length; i++) {
          var label = levels[i].height ? levels[i].height + 'p' : 'Nível ' + (i + 1);
          if (levels[i].bitrate) label += ' · ' + Math.round(levels[i].bitrate / 1000) + ' kbps';
          options.push({ index: i, label: label });
        }
        select.innerHTML = '';
        var auto = document.createElement('option');
        auto.value = '-1';
        auto.textContent = 'Automático';
        select.appendChild(auto);
        options.forEach(function (level) {
          var opt = document.createElement('option');
          opt.value = level.index;
          opt.textContent = level.label;
          select.appendChild(opt);
        });
        select.value = '-1';
        select.classList.toggle('d-none', options.length < 2);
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
      var select = document.getElementById('tvex-audio');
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
        select.classList.toggle('d-none', tracks.length < 2);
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
    player.on('loadedmetadata', function () { setupQuality(); setupAudio(); });
    window.addEventListener('beforeunload', function () { if (!hasEnded) saveProgress(true); });
    if (sources.length) loadSource();
  });
})();
