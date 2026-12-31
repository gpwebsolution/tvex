package com.tvex.tv;

import org.json.JSONArray;
import org.json.JSONException;
import org.json.JSONObject;

import java.io.BufferedReader;
import java.io.IOException;
import java.io.InputStream;
import java.io.InputStreamReader;
import java.io.OutputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.nio.charset.StandardCharsets;

public class ApiClient {
    public static final class ApiException extends Exception {
        public final int status;
        public final String code;

        public ApiException(int status, String code, String message) {
            super(message != null && !message.isEmpty() ? message : code);
            this.status = status;
            this.code = code;
        }
    }

    public String baseUrl = "http://10.0.2.2:8000/api/v1";
    public String token;
    public String profileId;
    public String profilePin;

    public JSONObject request(String method, String path, JSONObject body) throws ApiException {
        HttpURLConnection connection = null;
        try {
            URL url = new URL(stripTrailingSlash(baseUrl) + path);
            connection = (HttpURLConnection) url.openConnection();
            connection.setRequestMethod(method);
            connection.setConnectTimeout(15000);
            connection.setReadTimeout(20000);
            connection.setRequestProperty("Accept", "application/json");
            connection.setRequestProperty("Content-Type", "application/json; charset=utf-8");
            if (token != null && !token.isEmpty()) {
                connection.setRequestProperty("Authorization", "Bearer " + token);
            }
            if (profileId != null && !profileId.isEmpty()) {
                connection.setRequestProperty("X-Profile-Id", profileId);
            }
            if (profilePin != null && !profilePin.isEmpty()) {
                connection.setRequestProperty("X-Profile-Pin", profilePin);
            }

            if (body != null && !"GET".equals(method)) {
                connection.setDoOutput(true);
                byte[] payload = body.toString().getBytes(StandardCharsets.UTF_8);
                try (OutputStream output = connection.getOutputStream()) {
                    output.write(payload);
                }
            }

            int status = connection.getResponseCode();
            InputStream stream = status >= 400 ? connection.getErrorStream() : connection.getInputStream();
            String raw = readAll(stream);
            JSONObject json = raw.isEmpty() ? new JSONObject() : new JSONObject(raw);

            if (status >= 400) {
                JSONObject error = json.optJSONObject("error");
                String code = error != null ? error.optString("code", "http_" + status) : "http_" + status;
                String message = error != null ? error.optString("message", "Erro HTTP " + status) : "Erro HTTP " + status;
                if (error != null && error.has("details") && !error.isNull("details")) {
                    message = message + " " + error.optJSONObject("details");
                }
                throw new ApiException(status, code, message);
            }
            return json;
        } catch (ApiException e) {
            throw e;
        } catch (IOException | JSONException e) {
            throw new ApiException(0, "network_error", "Falha de rede: " + e.getMessage());
        } finally {
            if (connection != null) {
                connection.disconnect();
            }
        }
    }

    public JSONObject dataObject(String method, String path, JSONObject body) throws ApiException {
        JSONObject response = request(method, path, body);
        JSONObject data = response.optJSONObject("data");
        return data != null ? data : response;
    }

    public JSONArray dataArray(String method, String path, JSONObject body) throws ApiException {
        JSONObject response = request(method, path, body);
        JSONArray data = response.optJSONArray("data");
        return data != null ? data : new JSONArray();
    }

    private static String readAll(InputStream stream) throws IOException {
        if (stream == null) {
            return "";
        }
        StringBuilder builder = new StringBuilder();
        try (BufferedReader reader = new BufferedReader(new InputStreamReader(stream, StandardCharsets.UTF_8))) {
            String line;
            while ((line = reader.readLine()) != null) {
                builder.append(line);
            }
        }
        return builder.toString();
    }

    private static String stripTrailingSlash(String value) {
        String result = value == null ? "" : value.trim();
        while (result.endsWith("/")) {
            result = result.substring(0, result.length() - 1);
        }
        return result;
    }
}
