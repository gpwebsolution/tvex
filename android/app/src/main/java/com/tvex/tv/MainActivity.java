package com.tvex.tv;

import android.app.Activity;
import android.app.AlertDialog;
import android.content.Context;
import android.content.SharedPreferences;
import android.graphics.Color;
import android.net.Uri;
import android.os.Bundle;
import android.os.Handler;
import android.os.Looper;
import android.text.InputType;
import android.util.TypedValue;
import android.view.Gravity;
import android.view.View;
import android.view.ViewGroup;
import android.widget.Button;
import android.widget.EditText;
import android.widget.HorizontalScrollView;
import android.widget.LinearLayout;
import android.widget.ScrollView;
import android.widget.TextView;
import android.widget.Toast;
import android.widget.VideoView;

import org.json.JSONArray;
import org.json.JSONException;
import org.json.JSONObject;

import java.util.ArrayList;
import java.util.List;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

public class MainActivity extends Activity {
    private static final int BG = 0xFF0E1117;
    private static final int CARD = 0xFF1E2532;
    private static final int CARD_ALT = 0xFF2B3445;
    private static final int TEXT = 0xFFF5F7FA;
    private static final int MUTED = 0xFFB2BCCB;
    private static final int ACCENT = 0xFFE50914;

    private final ApiClient api = new ApiClient();
    private final ExecutorService executor = Executors.newSingleThreadExecutor();
    private final Handler main = new Handler(Looper.getMainLooper());

    private SharedPreferences prefs;
    private LinearLayout root;
    private TextView headerTitle;
    private HorizontalScrollView navScroll;
    private LinearLayout navBar;
    private ScrollView contentScroll;
    private LinearLayout content;

    private String activeProfileName;
    private boolean profileScreen;
    private int generation;

    private VideoView videoView;
    private JSONObject playingItem;
    private Runnable progressTask;
    private boolean progressReported;

    private Runnable pollRunnable;
    private boolean polling;
    private boolean destroyed;
    private String profileNotice;

    private interface Action {
        void run() throws Exception;
    }

    private interface ObjectHandler {
        void handle(JSONObject data);
    }

    private interface ArrayHandler {
        void handle(JSONArray data);
    }

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        prefs = getSharedPreferences("tvex", Context.MODE_PRIVATE);
        api.baseUrl = prefs.getString("base_url", api.baseUrl);
        api.token = prefs.getString("token", null);

        root = new LinearLayout(this);
        root.setOrientation(LinearLayout.VERTICAL);
        root.setBackgroundColor(BG);
        root.setPadding(dp(16), dp(12), dp(16), dp(8));

        LinearLayout topBar = new LinearLayout(this);
        topBar.setOrientation(LinearLayout.HORIZONTAL);
        topBar.setGravity(Gravity.CENTER_VERTICAL);
        headerTitle = text("TVEX", 22, TEXT, true);
        headerTitle.setContentDescription("header_title");
        topBar.addView(headerTitle, new LinearLayout.LayoutParams(0, ViewGroup.LayoutParams.WRAP_CONTENT, 1f));
        root.addView(topBar);

        navScroll = new HorizontalScrollView(this);
        navScroll.setHorizontalScrollBarEnabled(false);
        navBar = new LinearLayout(this);
        navBar.setOrientation(LinearLayout.HORIZONTAL);
        navScroll.addView(navBar);
        root.addView(navScroll, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT));

        contentScroll = new ScrollView(this);
        contentScroll.setFillViewport(true);
        content = new LinearLayout(this);
        content.setOrientation(LinearLayout.VERTICAL);
        content.setPadding(0, dp(10), 0, dp(20));
        contentScroll.addView(content);
        root.addView(contentScroll, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, 0, 1f));

        setContentView(root);

        if (api.token == null || api.token.isEmpty()) {
            showLogin(null);
        } else {
            showProfiles();
        }
    }

    @Override
    protected void onDestroy() {
        destroyed = true;
        stopPolling();
        releasePlayer(false);
        executor.shutdownNow();
        super.onDestroy();
    }

    @Override
    public void onBackPressed() {
        if (videoView != null) {
            showHome();
        } else if (api.token == null || api.token.isEmpty()) {
            super.onBackPressed();
        } else if (profileScreen) {
            if (activeProfileName != null) {
                showHome();
            } else {
                super.onBackPressed();
            }
        } else if (activeProfileName != null && isHomeScreen()) {
            showProfiles();
        } else if (activeProfileName != null) {
            showHome();
        } else {
            super.onBackPressed();
        }
    }

    private boolean isHomeScreen() {
        View marker = content.findViewWithTag("screen:home");
        return marker != null;
    }

    private int dp(int value) {
        return Math.round(TypedValue.applyDimension(TypedValue.COMPLEX_UNIT_DIP, value, getResources().getDisplayMetrics()));
    }

    private TextView text(String value, float sp, int color, boolean bold) {
        TextView view = new TextView(this);
        view.setText(value);
        view.setTextSize(TypedValue.COMPLEX_UNIT_SP, sp);
        view.setTextColor(color);
        if (bold) {
            view.setTypeface(view.getTypeface(), android.graphics.Typeface.BOLD);
        }
        view.setPadding(0, dp(4), 0, dp(4));
        return view;
    }

    private Button button(String label, String description, View.OnClickListener listener) {
        Button button = new Button(this);
        button.setText(label);
        button.setAllCaps(false);
        button.setTextSize(TypedValue.COMPLEX_UNIT_SP, 15);
        button.setTextColor(TEXT);
        button.setBackgroundColor(CARD_ALT);
        button.setPadding(dp(16), dp(8), dp(16), dp(8));
        button.setFocusable(true);
        if (description != null) {
            button.setContentDescription(description);
        }
        button.setOnClickListener(listener);
        return button;
    }

    private void addView(View view) {
        LinearLayout.LayoutParams params = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT);
        params.setMargins(0, dp(4), 0, dp(4));
        content.addView(view, params);
    }

    private void addTitle(String title, String tag) {
        TextView view = text(title, 24, TEXT, true);
        view.setTag(tag);
        view.setContentDescription(tag);
        addView(view);
    }

    private void addSection(String title) {
        TextView view = text(title, 18, ACCENT, true);
        view.setPadding(0, dp(14), 0, dp(4));
        addView(view);
    }

    private void addInfo(String message) {
        TextView view = text(message, 14, MUTED, false);
        addView(view);
    }

    private void addTaggedInfo(String message, String tag) {
        TextView view = text(message, 15, MUTED, false);
        view.setTag(tag);
        view.setContentDescription(tag + ":" + message);
        addView(view);
    }

    private void addButton(String label, String description, View.OnClickListener listener) {
        addView(button(label, description, listener));
    }

    private void addContent(View view) {
        content.addView(view);
    }

    private void showNav() {
        if (activeProfileName == null) {
            navScroll.setVisibility(View.GONE);
            return;
        }
        headerTitle.setText("TVEX · " + activeProfileName);
        navBar.removeAllViews();
        navScroll.setVisibility(View.VISIBLE);
        addNav("Início", "nav:home", v -> showHome());
        addNav("Filmes", "nav:movies", v -> showMovies());
        addNav("Séries", "nav:series", v -> showSeriesList());
        addNav("Canais", "nav:channels", v -> showChannels());
        addNav("Favoritos", "nav:favorites", v -> showFavorites());
        addNav("Continuar", "nav:continue", v -> showContinue());
        addNav("Histórico", "nav:history", v -> showHistory());
        addNav("Perfis", "nav:profiles", v -> showProfiles());
        addNav("Sair", "nav:logout", v -> logout());
    }

    private void addNav(String label, String description, View.OnClickListener listener) {
        LinearLayout.LayoutParams params = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.WRAP_CONTENT);
        params.setMargins(dp(4), dp(2), dp(4), dp(2));
        navBar.addView(button(label, description, listener), params);
    }

    private void loading() {
        stopPlayerAndReport();
        generation++;
        content.removeAllViews();
        TextView view = text("Carregando...", 16, MUTED, false);
        view.setContentDescription("screen:loading");
        addView(view);
    }

    private void fetchObject(String path, ObjectHandler handler) {
        loading();
        final int requestGeneration = generation;
        runAsync(() -> api.dataObject("GET", path, null), data -> {
            if (requestGeneration != generation) {
                return;
            }
            content.removeAllViews();
            handler.handle(data);
        });
    }

    private void fetchArray(String path, ArrayHandler handler) {
        loading();
        final int requestGeneration = generation;
        runAsync(() -> api.dataArray("GET", path, null), data -> {
            if (requestGeneration != generation) {
                return;
            }
            content.removeAllViews();
            handler.handle(data);
        });
    }

    private interface NetworkCall<T> {
        T call() throws Exception;
    }

    private void runAsync(Action action) {
        runAsync(() -> {
            action.run();
            return null;
        }, result -> {
        });
    }

    private <T> void runAsync(NetworkCall<T> call, ResultHandler<T> onSuccess) {
        runAsync(call, onSuccess, this::handleError);
    }

    private <T> void runAsync(NetworkCall<T> call, ResultHandler<T> onSuccess, ErrorHandler onError) {
        executor.execute(() -> {
            try {
                T result = call.call();
                if (!destroyed) {
                    main.post(() -> {
                        if (!destroyed) {
                            onSuccess.handle(result);
                        }
                    });
                }
            } catch (ApiClient.ApiException e) {
                if (!destroyed) {
                    main.post(() -> {
                        if (!destroyed) {
                            onError.handle(e);
                        }
                    });
                }
            } catch (Exception e) {
                if (!destroyed) {
                    main.post(() -> {
                        if (!destroyed) {
                            onError.handle(new ApiClient.ApiException(0, "network_error", e.getMessage()));
                        }
                    });
                }
            }
        });
    }

    private interface ResultHandler<T> {
        void handle(T result);
    }

    private interface ErrorHandler {
        void handle(ApiClient.ApiException error);
    }

    private void handleError(ApiClient.ApiException error) {
        if (error.status == 401 && api.token != null) {
            clearSession();
            showLogin("Sessão expirada. Entre novamente.");
            return;
        }
        content.removeAllViews();
        addTitle("Erro", "screen:error");
        addTaggedInfo("Erro " + error.code + " (" + error.status + "): " + error.getMessage(), "screen:error");
        addButton("Voltar", "action:back", v -> {
            if (api.token != null) {
                showProfiles();
            } else {
                showLogin(null);
            }
        });
    }

    private void showLogin(String message) {
        stopPolling();
        releasePlayer(false);
        activeProfileName = null;
        profileScreen = false;
        headerTitle.setText("TVEX");
        navScroll.setVisibility(View.GONE);
        generation++;
        content.removeAllViews();
        addTitle("Entrar na TV", "screen:login");
        if (message != null && !message.isEmpty()) {
            addTaggedInfo(message, "login_message");
        }
        addInfo("URL da API");
        final EditText baseUrlInput = new EditText(this);
        baseUrlInput.setText(api.baseUrl);
        baseUrlInput.setTextColor(TEXT);
        baseUrlInput.setHintTextColor(MUTED);
        baseUrlInput.setContentDescription("input:base_url");
        addView(baseUrlInput);
        addButton("Gerar código de acesso", "action:device_start", v -> {
            String url = baseUrlInput.getText().toString().trim();
            if (url.isEmpty()) {
                Toast.makeText(this, "Informe a URL da API.", Toast.LENGTH_SHORT).show();
                return;
            }
            api.baseUrl = url;
            prefs.edit().putString("base_url", url).apply();
            startDeviceLogin();
        });
        addInfo("A TV mostra um código curto. No site do TVEX, entre na sua conta e autorize em /tv/entrar.");
    }

    private void startDeviceLogin() {
        stopPolling();
        releasePlayer(false);
        activeProfileName = null;
        profileScreen = false;
        headerTitle.setText("TVEX");
        navScroll.setVisibility(View.GONE);
        generation++;
        final int requestGeneration = generation;
        content.removeAllViews();
        addTitle("Código da TV", "screen:device_code");
        addInfo("Gerando código...");
        runAsync(() -> {
            JSONObject body = new JSONObject();
            body.put("device_name", "TVEX Android TV (emulador)");
            return api.dataObject("POST", "/auth/device", body);
        }, data -> {
            if (requestGeneration != generation) {
                return;
            }
            renderDeviceCode(data);
        });
    }

    private void renderDeviceCode(JSONObject data) {
        try {
            final String deviceCode = data.getString("device_code");
            final String userCode = data.getString("user_code");
            final String verificationUrl = data.optString("verification_url", "");
            final int interval = Math.max(2, data.optInt("interval", 5));
            content.removeAllViews();
            addTitle("Código da TV", "screen:device_code");
            TextView code = text(userCode, 34, ACCENT, true);
            code.setGravity(Gravity.CENTER);
            code.setContentDescription("device_user_code:" + userCode);
            addView(code);
            addTaggedInfo("Acesse no site: " + verificationUrl, "device_url");
            addTaggedInfo("Aguardando autorização...", "device_status");
            addButton("Gerar outro código", "action:device_restart", v -> startDeviceLogin());
            startPolling(deviceCode, interval);
        } catch (JSONException e) {
            handleError(new ApiClient.ApiException(0, "invalid_response", e.getMessage()));
        }
    }

    private void startPolling(String deviceCode, int intervalSeconds) {
        stopPolling();
        polling = true;
        pollRunnable = new Runnable() {
            @Override
            public void run() {
                if (!polling || destroyed) {
                    return;
                }
                runAsync(() -> api.dataObject("GET", "/auth/device/" + deviceCode, null), data -> {
                    if (!polling) {
                        return;
                    }
                    String status = data.optString("status");
                    if ("approved".equals(status)) {
                        polling = false;
                        api.token = data.optString("token", null);
                        prefs.edit().putString("token", api.token).apply();
                        showProfiles();
                    } else {
                        main.postDelayed(pollRunnable, intervalSeconds * 1000L);
                    }
                }, error -> pollFailed(error));
            }
        };
        main.postDelayed(pollRunnable, intervalSeconds * 1000L);
    }

    private void stopPolling() {
        polling = false;
        if (pollRunnable != null) {
            main.removeCallbacks(pollRunnable);
        }
        pollRunnable = null;
    }

    private void pollFailed(ApiClient.ApiException error) {
        if (!polling) {
            return;
        }
        if (error.code.equals("device_code_expired") || error.code.equals("device_code_consumed")
                || error.code.equals("invalid_device_code") || error.code.equals("too_many_requests")
                || error.code.equals("user_blocked")) {
            stopPolling();
            content.removeAllViews();
            addTitle("Código da TV", "screen:device_code");
            addTaggedInfo("Erro " + error.code + ": " + error.getMessage(), "device_error");
            addButton("Gerar novo código", "action:device_restart", v -> startDeviceLogin());
            addButton("Voltar", "action:back", v -> showLogin(null));
            return;
        }
        TextView status = content.findViewWithTag("device_status");
        if (status != null) {
            status.setText("Falha temporária: " + error.code + ". Tentando novamente...");
        }
        if (polling) {
            main.postDelayed(pollRunnable, 5000);
        }
    }

    private void clearSession() {
        stopPolling();
        releasePlayer(false);
        api.token = null;
        api.profileId = null;
        api.profilePin = null;
        activeProfileName = null;
        prefs.edit().remove("token").apply();
    }

    private void logout() {
        stopPolling();
        final String token = api.token;
        final String baseUrl = api.baseUrl;
        clearSession();
        if (token != null && !token.isEmpty()) {
            ApiClient logoutClient = new ApiClient();
            logoutClient.baseUrl = baseUrl;
            logoutClient.token = token;
            runAsync(() -> logoutClient.request("POST", "/auth/logout", null), ignored -> {
            }, error -> {
            });
        }
        showLogin("Sessão encerrada.");
    }

    private void showProfiles() {
        stopPolling();
        stopPlayerAndReport();
        profileScreen = true;
        if (activeProfileName != null) {
            headerTitle.setText("TVEX · " + activeProfileName);
        } else {
            headerTitle.setText("TVEX · Escolher perfil");
        }
        navScroll.setVisibility(View.GONE);
        generation++;
        content.removeAllViews();
        final int requestGeneration = generation;
        addTitle("Perfis", "screen:profiles");
        addInfo("Carregando...");
        runAsync(() -> api.dataArray("GET", "/profiles", null), profiles -> {
            if (requestGeneration != generation) {
                return;
            }
            content.removeAllViews();
            addTitle("Quem está assistindo?", "screen:profiles");
            if (profileNotice != null && !profileNotice.isEmpty()) {
                addTaggedInfo(profileNotice, "profile_notice");
            }
            if (profiles.length() == 0) {
                addInfo("Nenhum perfil encontrado.");
            }
            for (int i = 0; i < profiles.length(); i++) {
                JSONObject profile = profiles.optJSONObject(i);
                if (profile == null) {
                    continue;
                }
                int id = profile.optInt("id");
                String name = profile.optString("name", "Perfil");
                boolean hasPin = profile.optBoolean("has_pin", false);
                boolean isKids = profile.optBoolean("is_kids", false);
                boolean isMain = profile.optBoolean("is_main", false);
                StringBuilder label = new StringBuilder(name);
                if (isMain) {
                    label.append(" · Principal");
                }
                if (isKids) {
                    label.append(" · Infantil");
                }
                if (hasPin) {
                    label.append(" · PIN");
                }
                addButton(label.toString(), "profile:" + id + ":" + name, v -> selectProfile(profile));
            }
            if (api.token != null && !api.token.isEmpty()) {
                addButton("Sair", "action:logout", v -> logout());
            }
        });
    }

    private void selectProfile(JSONObject profile) {
        final int id = profile.optInt("id");
        final String name = profile.optString("name", "Perfil");
        final boolean hasPin = profile.optBoolean("has_pin", false);
        if (hasPin) {
            promptPin(profile, null);
        } else {
            validateProfile(profile, null);
        }
    }

    private void promptPin(JSONObject profile, String error) {
        final String name = profile.optString("name", "Perfil");
        final EditText input = new EditText(this);
        input.setInputType(InputType.TYPE_CLASS_NUMBER | InputType.TYPE_NUMBER_VARIATION_PASSWORD);
        input.setHint("PIN de 4 a 6 dígitos");
        input.setContentDescription("input:profile_pin:" + name);
        AlertDialog.Builder builder = new AlertDialog.Builder(this)
                .setTitle("PIN de " + name)
                .setView(input)
                .setPositiveButton("Entrar", null)
                .setNegativeButton("Cancelar", null);
        if (error != null) {
            builder.setMessage(error);
        }
        final AlertDialog dialog = builder.create();
        dialog.setOnShowListener(d -> dialog.getButton(AlertDialog.BUTTON_POSITIVE).setOnClickListener(v -> {
            String pin = input.getText().toString().trim();
            if (pin.isEmpty()) {
                input.setError("Informe o PIN.");
                return;
            }
            dialog.dismiss();
            validateProfile(profile, pin);
        }));
        dialog.show();
    }

    private void validateProfile(JSONObject profile, String pin) {
        final int id = profile.optInt("id");
        final String name = profile.optString("name", "Perfil");
        final String oldId = api.profileId;
        final String oldPin = api.profilePin;
        final String oldName = activeProfileName;
        final String oldNotice = profileNotice;
        api.profileId = String.valueOf(id);
        api.profilePin = pin;
        loading();
        final int requestGeneration = generation;
        runAsync(() -> api.request("GET", "/favorites?per_page=1", null), ignored -> {
            if (requestGeneration != generation) {
                return;
            }
            profileNotice = null;
            activeProfileName = name;
            profileScreen = false;
            showNav();
            showHome();
        }, error -> {
            api.profileId = oldId;
            api.profilePin = oldPin;
            activeProfileName = oldName;
            profileNotice = oldNotice;
            if (requestGeneration != generation) {
                return;
            }
            if (error.code.equals("profile_pin_required") || error.code.equals("profile_pin_invalid")) {
                showProfiles();
                promptPin(profile, error.getMessage());
            } else {
                profileNotice = "Erro " + error.code + " (" + error.status + "): " + error.getMessage();
                showProfiles();
            }
        });
    }

    private void showHome() {
        showNav();
        fetchObject("/home", data -> {
            addTitle("Início", "screen:home");
            JSONArray banners = data.optJSONArray("banners");
            if (banners != null && banners.length() > 0) {
                addSection("Destaques");
                for (int i = 0; i < banners.length(); i++) {
                    JSONObject banner = banners.optJSONObject(i);
                    if (banner != null && banner.optJSONObject("item") != null) {
                        addItemCard(banner.optJSONObject("item"), this::showHome);
                    }
                }
            }
            JSONArray rows = data.optJSONArray("rows");
            if (rows != null && rows.length() > 0) {
                for (int i = 0; i < rows.length(); i++) {
                    JSONObject row = rows.optJSONObject(i);
                    if (row == null) {
                        continue;
                    }
                    addSection(row.optString("title", "Conteúdo"));
                    JSONArray items = row.optJSONArray("items");
                    if (items != null) {
                        for (int j = 0; j < items.length(); j++) {
                            JSONObject item = items.optJSONObject(j);
                            if (item != null) {
                                addItemCard(item, this::showHome);
                            }
                        }
                    }
                }
            }
            JSONArray channels = data.optJSONArray("channels");
            if (channels != null && channels.length() > 0) {
                addSection("Canais");
                for (int i = 0; i < channels.length(); i++) {
                    JSONObject item = channels.optJSONObject(i);
                    if (item != null) {
                        addItemCard(item, this::showHome);
                    }
                }
            }
            if (content.getChildCount() == 1) {
                addInfo("Nenhum conteúdo disponível para este perfil.");
            }
        });
    }

    private void showMovies() {
        showNav();
        fetchArray("/movies?per_page=50", items -> {
            addTitle("Filmes", "screen:movies");
            renderItems(items, "Nenhum filme disponível para este perfil.", this::showMovies);
        });
    }

    private void showSeriesList() {
        showNav();
        fetchArray("/series?per_page=50", items -> {
            addTitle("Séries", "screen:series");
            renderItems(items, "Nenhuma série disponível para este perfil.", this::showSeriesList);
        });
    }

    private void showChannels() {
        showNav();
        fetchArray("/channels?per_page=50", items -> {
            addTitle("Canais", "screen:channels");
            renderItems(items, "Nenhum canal disponível para este perfil.", this::showChannels);
        });
    }

    private void renderItems(JSONArray items, String emptyMessage, Runnable back) {
        if (items.length() == 0) {
            addInfo(emptyMessage);
            return;
        }
        for (int i = 0; i < items.length(); i++) {
            JSONObject item = items.optJSONObject(i);
            if (item != null) {
                addItemCard(item, back);
            }
        }
    }

    private void addItemCard(JSONObject item, Runnable back) {
        String type = item.optString("type");
        int id = item.optInt("id");
        String title = "channel".equals(type) ? item.optString("name", "Canal") : item.optString("title", "Sem título");
        StringBuilder label = new StringBuilder(title);
        String age = item.optString("age_rating", "");
        if (!age.isEmpty()) {
            label.append(" · ").append(age);
        }
        if (item.optBoolean("is_live", false)) {
            label.append(" · AO VIVO");
        }
        String description = "item:" + type + ":" + id + ":" + title;
        addButton(label.toString(), description, v -> {
            if ("movie".equals(type)) {
                showMovie(String.valueOf(id), back);
            } else if ("series".equals(type)) {
                showSeries(String.valueOf(id), back);
            } else if ("channel".equals(type)) {
                showChannel(String.valueOf(id), back);
            } else if ("episode".equals(type)) {
                playEpisode(String.valueOf(id), title, back);
            }
        });
    }

    private void showMovie(String id, Runnable back) {
        showNav();
        fetchObject("/movies/" + id, movie -> {
            addTitle(movie.optString("title", "Filme"), "screen:movie");
            addInfo(ratingLine(movie));
            String age = movie.optString("age_rating", "");
            if (!age.isEmpty()) {
                addTaggedInfo("Classificação: " + age, "movie_age_rating");
            }
            String overview = movie.optString("overview", "");
            if (!overview.isEmpty()) {
                addInfo(overview);
            }
            addButton("Assistir", "action:play_movie:" + id, v -> playMovie(movie, back));
            addButton("Favoritar", "action:favorite:movie:" + id, v -> addFavorite("movie", movie.optInt("id")));
            addButton("Voltar", "action:back", v -> back.run());
        });
    }

    private void showSeries(String id, Runnable back) {
        showNav();
        fetchObject("/series/" + id, series -> {
            addTitle(series.optString("title", "Série"), "screen:series_detail");
            addInfo(ratingLine(series));
            String age = series.optString("age_rating", "");
            if (!age.isEmpty()) {
                addTaggedInfo("Classificação: " + age, "series_age_rating");
            }
            String overview = series.optString("overview", "");
            if (!overview.isEmpty()) {
                addInfo(overview);
            }
            addButton("Favoritar série", "action:favorite:series:" + id, v -> addFavorite("series", series.optInt("id")));
            JSONArray seasons = series.optJSONArray("seasons");
            if (seasons != null) {
                for (int i = 0; i < seasons.length(); i++) {
                    JSONObject season = seasons.optJSONObject(i);
                    if (season == null) {
                        continue;
                    }
                    addSection("Temporada " + season.optString("number", "?"));
                    JSONArray episodes = season.optJSONArray("episodes");
                    if (episodes != null) {
                        for (int j = 0; j < episodes.length(); j++) {
                            JSONObject episode = episodes.optJSONObject(j);
                            if (episode == null) {
                                continue;
                            }
                            int epId = episode.optInt("id");
                            String epTitle = episode.optString("title", "Episódio");
                            String label = "T" + season.optInt("number") + "E" + episode.optInt("number") + " · " + epTitle;
                            addButton(label, "episode:" + epId + ":" + epTitle,
                                    v -> playEpisode(String.valueOf(epId), epTitle, () -> showSeries(id, back)));
                        }
                    }
                }
            }
            addButton("Voltar", "action:back", v -> back.run());
        });
    }

    private void showChannel(String id, Runnable back) {
        showNav();
        fetchObject("/channels/" + id, channel -> {
            addTitle(channel.optString("name", "Canal"), "screen:channel");
            String category = channel.optJSONObject("category") != null
                    ? channel.optJSONObject("category").optString("name", "") : "";
            addInfo((category.isEmpty() ? "Canal ao vivo" : category + " · Canal ao vivo"));
            String overview = channel.optString("description", "");
            if (!overview.isEmpty()) {
                addInfo(overview);
            }
            addButton("Assistir ao vivo", "action:play_channel:" + id, v -> playChannel(channel, back));
            addButton("Favoritar", "action:favorite:channel:" + id, v -> addFavorite("channel", channel.optInt("id")));
            addButton("Voltar", "action:back", v -> back.run());
        });
    }

    private String ratingLine(JSONObject item) {
        StringBuilder line = new StringBuilder();
        if (!item.isNull("rating")) {
            line.append("Nota ").append(item.optDouble("rating"));
        }
        if (item.has("released_on") && !item.isNull("released_on")) {
            if (line.length() > 0) {
                line.append(" · ");
            }
            line.append(item.optString("released_on"));
        }
        return line.toString();
    }

    private void addFavorite(String type, int id) {
        runAsync(() -> {
            JSONObject body = new JSONObject();
            body.put("type", type);
            body.put("id", id);
            return api.request("POST", "/favorites", body);
        }, result -> {
            Toast.makeText(this, "Adicionado aos favoritos.", Toast.LENGTH_SHORT).show();
            content.addView(text("Favorito salvo para este perfil.", 14, ACCENT, false));
        });
    }

    private void showFavorites() {
        showNav();
        fetchArray("/favorites?per_page=50", favorites -> {
            addTitle("Favoritos", "screen:favorites");
            if (favorites.length() == 0) {
                addInfo("Nenhum favorito para este perfil.");
            }
            for (int i = 0; i < favorites.length(); i++) {
                JSONObject favorite = favorites.optJSONObject(i);
                if (favorite == null) {
                    continue;
                }
                JSONObject item = favorite.optJSONObject("item");
                if (item == null) {
                    continue;
                }
                int favoriteId = favorite.optInt("id");
                String type = item.optString("type");
                String title = "channel".equals(type) ? item.optString("name", "Canal") : item.optString("title", "Item");
                LinearLayout row = new LinearLayout(this);
                row.setOrientation(LinearLayout.HORIZONTAL);
                Button open = button(title, "favorite:" + favoriteId + ":" + title, v -> openItem(item, this::showFavorites));
                row.addView(open, new LinearLayout.LayoutParams(0, ViewGroup.LayoutParams.WRAP_CONTENT, 1f));
                Button remove = button("Remover", "favorite_remove:" + favoriteId, v -> removeFavorite(favoriteId));
                row.addView(remove, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.WRAP_CONTENT));
                addView(row);
            }
        });
    }

    private void removeFavorite(int favoriteId) {
        runAsync(() -> api.request("DELETE", "/favorites/" + favoriteId, null), ignored -> {
            Toast.makeText(this, "Favorito removido.", Toast.LENGTH_SHORT).show();
            showFavorites();
        });
    }

    private void openItem(JSONObject item, Runnable back) {
        String type = item.optString("type");
        int id = item.optInt("id");
        if ("movie".equals(type)) {
            showMovie(String.valueOf(id), back);
        } else if ("series".equals(type)) {
            showSeries(String.valueOf(id), back);
        } else if ("channel".equals(type)) {
            showChannel(String.valueOf(id), back);
        } else if ("episode".equals(type)) {
            playEpisode(String.valueOf(id), item.optString("title", "Episódio"), back);
        }
    }

    private void showContinue() {
        showNav();
        fetchArray("/continue-watching?limit=20", entries -> {
            addTitle("Continuar assistindo", "screen:continue");
            if (entries.length() == 0) {
                addInfo("Nada em andamento para este perfil.");
            }
            for (int i = 0; i < entries.length(); i++) {
                JSONObject entry = entries.optJSONObject(i);
                if (entry == null) {
                    continue;
                }
                JSONObject item = entry.optJSONObject("item");
                if (item == null) {
                    continue;
                }
                int historyId = entry.optInt("id");
                String type = item.optString("type");
                String title = "channel".equals(type) ? item.optString("name", "Canal") : item.optString("title", "Item");
                String label = title + " · " + entry.optInt("progress") + "%";
                LinearLayout row = new LinearLayout(this);
                row.setOrientation(LinearLayout.HORIZONTAL);
                Button open = button(label, "continue:" + historyId + ":" + title, v -> openItem(item, this::showContinue));
                row.addView(open, new LinearLayout.LayoutParams(0, ViewGroup.LayoutParams.WRAP_CONTENT, 1f));
                Button remove = button("Remover", "history_remove:" + historyId, v -> removeHistory(historyId, false));
                row.addView(remove, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.WRAP_CONTENT));
                addView(row);
            }
        });
    }

    private void showHistory() {
        showNav();
        fetchArray("/history?per_page=50", entries -> {
            addTitle("Histórico", "screen:history");
            if (entries.length() == 0) {
                addInfo("Nenhum item no histórico deste perfil.");
            }
            for (int i = 0; i < entries.length(); i++) {
                JSONObject entry = entries.optJSONObject(i);
                if (entry == null) {
                    continue;
                }
                JSONObject item = entry.optJSONObject("item");
                if (item == null) {
                    continue;
                }
                int historyId = entry.optInt("id");
                String type = item.optString("type");
                String title = "channel".equals(type) ? item.optString("name", "Canal") : item.optString("title", "Item");
                String label = title + " · " + entry.optInt("progress") + "%";
                LinearLayout row = new LinearLayout(this);
                row.setOrientation(LinearLayout.HORIZONTAL);
                Button open = button(label, "history:" + historyId + ":" + title, v -> openItem(item, this::showHistory));
                row.addView(open, new LinearLayout.LayoutParams(0, ViewGroup.LayoutParams.WRAP_CONTENT, 1f));
                Button remove = button("Remover", "history_remove:" + historyId, v -> removeHistory(historyId, true));
                row.addView(remove, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.WRAP_CONTENT));
                addView(row);
            }
        });
    }

    private void removeHistory(int historyId, boolean fromHistory) {
        runAsync(() -> api.request("DELETE", "/history/" + historyId, null), ignored -> {
            Toast.makeText(this, "Histórico removido.", Toast.LENGTH_SHORT).show();
            if (fromHistory) {
                showHistory();
            } else {
                showContinue();
            }
        });
    }

    private void playMovie(JSONObject movie, Runnable back) {
        showNav();
        fetchObject("/playback/movie/" + movie.optInt("id"), playback -> startPlayer(playback, movie.optString("title", "Filme"), back));
    }

    private void playEpisode(String id, String title, Runnable back) {
        showNav();
        fetchObject("/playback/episode/" + id, playback -> startPlayer(playback, title, back));
    }

    private void playChannel(JSONObject channel, Runnable back) {
        showNav();
        fetchObject("/playback/channel/" + channel.optInt("id"), playback -> startPlayer(playback, channel.optString("name", "Canal"), back));
    }

    private void startPlayer(JSONObject playback, String title, Runnable back) {
        stopPlayerAndReport();
        generation++;
        content.removeAllViews();
        playingItem = playback;
        progressReported = false;
        addTitle(title, "screen:player");
        final VideoView view = new VideoView(this);
        videoView = view;
        LinearLayout.LayoutParams videoParams = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, dp(240));
        videoParams.setMargins(0, dp(8), 0, dp(8));
        content.addView(view, videoParams);
        final TextView status = text("Carregando vídeo...", 15, MUTED, false);
        status.setTag("playback_status");
        status.setContentDescription("playback_status:Carregando vídeo...");
        addView(status);
        addButton("Voltar", "action:player_back", v -> {
            stopPlayerAndReport();
            back.run();
        });
        addInfo("URL: " + playback.optString("url", ""));

        final List<String> urls = new ArrayList<>();
        String primary = playback.optString("url", "");
        if (!primary.isEmpty()) {
            urls.add(primary);
        }
        JSONArray alternatives = playback.optJSONArray("alternatives");
        if (alternatives != null) {
            for (int i = 0; i < alternatives.length(); i++) {
                JSONObject alt = alternatives.optJSONObject(i);
                if (alt != null && !alt.optString("url", "").isEmpty()) {
                    urls.add(alt.optString("url"));
                }
            }
        }
        if (urls.isEmpty()) {
            setPlaybackStatus("Nenhuma URL de reprodução disponível.");
            return;
        }
        view.setOnCompletionListener(mp -> {
            setPlaybackStatus("Reprodução concluída: " + title);
            VideoView current = videoView;
            if (current != null && playingItem != null) {
                int pos = Math.max(1, current.getDuration() / 1000);
                postHistory(playingItem, pos, Math.max(1, current.getDuration() / 1000));
            }
        });
        startVideoUrl(view, status, urls, 0, title);
    }

    private void startVideoUrl(VideoView view, TextView status, List<String> urls, int index, String title) {
        String url = urls.get(index);
        setPlaybackStatus("Carregando vídeo... (" + (index + 1) + "/" + urls.size() + ")");
        view.setOnPreparedListener(mp -> {
            setPlaybackStatus("Reproduzindo: " + title);
            view.start();
            startProgressReporting(view, title);
        });
        view.setOnErrorListener((mp, what, extra) -> {
            if (index + 1 < urls.size()) {
                startVideoUrl(view, status, urls, index + 1, title);
            } else {
                setPlaybackStatus("Erro ao reproduzir: " + what + "/" + extra);
            }
            return true;
        });
        view.setVideoURI(Uri.parse(url));
    }

    private void setPlaybackStatus(String message) {
        TextView status = content.findViewWithTag("playback_status");
        if (status != null) {
            status.setText(message);
            status.setContentDescription("playback_status:" + message);
        }
        final String label = message;
        main.postDelayed(() -> {
            if (!destroyed && content.findViewWithTag("playback_status") != null) {
                TextView current = content.findViewWithTag("playback_status");
                current.setContentDescription("playback_status:" + label);
            }
        }, 0);
    }

    private void startProgressReporting(VideoView view, String title) {
        if (progressTask != null) {
            main.removeCallbacks(progressTask);
        }
        progressTask = new Runnable() {
            @Override
            public void run() {
                if (videoView != view || destroyed) {
                    return;
                }
                if (view.isPlaying() && playingItem != null) {
                    int position = view.getCurrentPosition() / 1000;
                    int duration = view.getDuration() / 1000;
                    postHistory(playingItem, position, duration);
                }
                main.postDelayed(this, 10000);
            }
        };
        main.postDelayed(progressTask, 10000);
    }

    private void postHistory(JSONObject playback, int position, int duration) {
        if (playback == null) {
            return;
        }
        String type = playback.optString("type", "");
        int id = playback.optInt("id", 0);
        if (type.isEmpty() || id == 0) {
            return;
        }
        final String historyType = type;
        final int historyId = id;
        final int historyPosition = "channel".equals(type) ? 0 : Math.max(0, position);
        final int historyDuration = "channel".equals(type) ? 0 : Math.max(0, duration);
        runAsync(() -> {
            JSONObject body = new JSONObject();
            body.put("type", historyType);
            body.put("id", historyId);
            body.put("position", historyPosition);
            body.put("duration", historyDuration);
            return api.request("POST", "/history", body);
        }, ignored -> {
        });
    }

    private void stopPlayerAndReport() {
        if (progressTask != null) {
            main.removeCallbacks(progressTask);
            progressTask = null;
        }
        VideoView view = videoView;
        JSONObject item = playingItem;
        if (view != null && item != null && !progressReported) {
            progressReported = true;
            int position = view.getCurrentPosition() / 1000;
            int duration = view.getDuration() / 1000;
            if (position > 0) {
                postHistory(item, position, duration);
            }
            view.stopPlayback();
        }
        videoView = null;
        playingItem = null;
    }

    private void releasePlayer(boolean report) {
        if (!report) {
            if (progressTask != null) {
                main.removeCallbacks(progressTask);
                progressTask = null;
            }
            if (videoView != null) {
                videoView.stopPlayback();
            }
            videoView = null;
            playingItem = null;
        } else {
            stopPlayerAndReport();
        }
    }
}
