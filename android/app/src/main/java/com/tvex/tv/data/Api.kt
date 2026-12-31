package com.tvex.tv.data

import android.content.Context
import android.content.SharedPreferences
import android.security.keystore.KeyGenParameterSpec
import android.security.keystore.KeyProperties
import android.util.Base64
import com.google.gson.Gson
import com.google.gson.GsonBuilder
import com.google.gson.JsonElement
import com.google.gson.JsonObject
import com.google.gson.JsonParser
import com.google.gson.reflect.TypeToken
import java.io.IOException
import java.lang.reflect.Type
import java.net.URI
import java.security.KeyStore
import java.util.concurrent.TimeUnit
import javax.crypto.Cipher
import javax.crypto.KeyGenerator
import javax.crypto.SecretKey
import javax.crypto.spec.GCMParameterSpec
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import okhttp3.MediaType.Companion.toMediaType
import okhttp3.OkHttpClient
import okhttp3.Request
import okhttp3.RequestBody.Companion.toRequestBody

inline fun <reified T> typeToken(): Type = object : TypeToken<T>() {}.type

class ApiException(
    val status: Int,
    val code: String,
    val serverMessage: String? = null,
    val details: JsonObject? = null,
) : Exception(serverMessage ?: code)

object ErrorMessages {
    fun friendly(error: ApiException): String = when {
        error.code == "network_error" || error.status == 0 ->
            "Não foi possível conectar ao servidor. Verifique sua internet e tente novamente."
        error.code == "unauthenticated" ->
            "Sua sessão expirou. Entre novamente."
        error.code == "profile_pin_invalid" ->
            error.serverMessage?.takeIf { it.isNotBlank() } ?: "PIN incorreto. Tente novamente."
        error.code == "profile_pin_required" ->
            "Informe o PIN do perfil para continuar."
        error.code == "profile_locked" ->
            "Perfil temporariamente bloqueado por excesso de tentativas. Aguarde 15 minutos."
        error.code == "too_many_requests" ->
            "Muitas tentativas. Aguarde alguns minutos e tente novamente."
        error.code == "user_blocked" ->
            "Sua conta está bloqueada."
        error.code == "validation_error" ->
            firstDetail(error.details) ?: error.serverMessage?.takeIf { it.isNotBlank() } ?: "Verifique os dados informados."
        error.code == "device_code_expired" || error.code == "device_code_consumed" ->
            "Este código expirou ou já foi utilizado. Gere um novo código."
        error.code == "invalid_device_code" ->
            "Código inválido. Gere um novo código."
        error.code == "not_found" ->
            "Conteúdo não encontrado ou sem fonte autorizada."
        else -> error.serverMessage?.takeIf { it.isNotBlank() }
            ?: "Não foi possível concluir a solicitação. Tente novamente."
    }

    private fun firstDetail(details: JsonObject?): String? {
        if (details == null) return null
        for ((_, value) in details.entrySet()) {
            if (value.isJsonArray) {
                val array = value.asJsonArray
                if (array.size() > 0 && array[0].isJsonPrimitive) {
                    return array[0].asString
                }
            } else if (value.isJsonPrimitive) {
                return value.asString
            }
        }
        return null
    }
}

object UrlPolicy {
    fun normalize(raw: String): String = raw.trim().trimEnd('/')

    fun validationError(raw: String, allowHttp: Boolean): String? {
        val url = normalize(raw)
        if (url.isBlank()) return "Informe a URL da API."
        val uri = runCatching { URI(url) }.getOrNull() ?: return "URL da API inválida."
        val scheme = uri.scheme?.lowercase()
        if (scheme != "http" && scheme != "https") return "A URL deve começar com http:// ou https://."
        if (scheme == "http" && !allowHttp) {
            return "Use HTTPS. HTTP sem criptografia só é permitido em builds de depuração."
        }
        if (uri.host.isNullOrBlank()) return "URL da API inválida."
        return null
    }
}

interface KeyValueStore {
    fun getString(key: String): String?
    fun putString(key: String, value: String)
    fun remove(key: String)
}

class SharedPrefsStore(private val prefs: SharedPreferences) : KeyValueStore {
    override fun getString(key: String): String? = prefs.getString(key, null)
    override fun putString(key: String, value: String) {
        prefs.edit().putString(key, value).apply()
    }

    override fun remove(key: String) {
        prefs.edit().remove(key).apply()
    }
}

interface SecretCipher {
    fun encrypt(plain: String): String
    fun decrypt(encoded: String): String?
}

class KeystoreSecretCipher(private val alias: String = "tvex_token_key") : SecretCipher {
    override fun encrypt(plain: String): String {
        val cipher = Cipher.getInstance("AES/GCM/NoPadding")
        cipher.init(Cipher.ENCRYPT_MODE, getOrCreateKey())
        val payload = cipher.iv + cipher.doFinal(plain.toByteArray(Charsets.UTF_8))
        return Base64.encodeToString(payload, Base64.NO_WRAP)
    }

    override fun decrypt(encoded: String): String? = runCatching {
        val payload = Base64.decode(encoded, Base64.NO_WRAP)
        if (payload.size <= IV_SIZE) return null
        val iv = payload.copyOfRange(0, IV_SIZE)
        val ciphertext = payload.copyOfRange(IV_SIZE, payload.size)
        val cipher = Cipher.getInstance("AES/GCM/NoPadding")
        cipher.init(Cipher.DECRYPT_MODE, getOrCreateKey(), GCMParameterSpec(128, iv))
        String(cipher.doFinal(ciphertext), Charsets.UTF_8)
    }.getOrNull()

    private fun getOrCreateKey(): SecretKey {
        val keyStore = KeyStore.getInstance("AndroidKeyStore").apply { load(null) }
        val existing = (keyStore.getEntry(alias, null) as? KeyStore.SecretKeyEntry)?.secretKey
        if (existing != null) return existing
        val generator = KeyGenerator.getInstance(KeyProperties.KEY_ALGORITHM_AES, "AndroidKeyStore")
        generator.init(
            KeyGenParameterSpec.Builder(
                alias,
                KeyProperties.PURPOSE_ENCRYPT or KeyProperties.PURPOSE_DECRYPT,
            )
                .setBlockModes(KeyProperties.BLOCK_MODE_GCM)
                .setEncryptionPaddings(KeyProperties.ENCRYPTION_PADDING_NONE)
                .setKeySize(256)
                .build(),
        )
        return generator.generateKey()
    }

    companion object {
        private const val IV_SIZE = 12
    }
}

class SessionStore(
    private val store: KeyValueStore,
    private val cipher: SecretCipher,
) {
    fun loadToken(): String? {
        val encrypted = store.getString(KEY_TOKEN)
        if (!encrypted.isNullOrBlank()) {
            val decrypted = cipher.decrypt(encrypted)
            if (!decrypted.isNullOrBlank()) return decrypted
            store.remove(KEY_TOKEN)
        }
        val legacy = store.getString(KEY_LEGACY_TOKEN)
        if (!legacy.isNullOrBlank()) {
            if (saveToken(legacy)) store.remove(KEY_LEGACY_TOKEN)
            return legacy
        }
        return null
    }

    fun saveToken(token: String): Boolean = runCatching {
        store.putString(KEY_TOKEN, cipher.encrypt(token))
        store.remove(KEY_LEGACY_TOKEN)
        true
    }.getOrDefault(false)

    fun clearToken() {
        store.remove(KEY_TOKEN)
        store.remove(KEY_LEGACY_TOKEN)
    }

    fun loadBaseUrl(): String? = store.getString(KEY_BASE_URL)?.takeIf { it.isNotBlank() }

    fun saveBaseUrl(url: String) {
        store.putString(KEY_BASE_URL, UrlPolicy.normalize(url))
    }

    companion object {
        private const val KEY_TOKEN = "token_keystore_v2"
        private const val KEY_LEGACY_TOKEN = "token"
        private const val KEY_BASE_URL = "base_url"
    }
}

class TvexApi(
    private val client: OkHttpClient = defaultClient(),
    val gson: Gson = GsonBuilder().create(),
) {
    var baseUrl: String = ""
    var token: String? = null
    var profileId: String? = null
    var profilePin: String? = null

    fun configure(baseUrl: String, token: String?) {
        this.baseUrl = UrlPolicy.normalize(baseUrl)
        this.token = token
    }

    fun selectProfile(id: Int?, pin: String?) {
        profileId = id?.toString()
        profilePin = pin
    }

    fun clearProfile() {
        profileId = null
        profilePin = null
    }

    suspend fun requestData(method: String, path: String, body: JsonObject? = null): JsonElement? {
        val raw = execute(method, path, body)
        if (raw.isBlank()) return null
        val root = runCatching { JsonParser.parseString(raw) }.getOrNull() ?: return null
        return if (root.isJsonObject) root.asJsonObject.get("data") else null
    }

    suspend fun <T> getData(path: String, type: Type): T? {
        val data = requestData("GET", path, null) ?: return null
        if (data.isJsonNull) return null
        return gson.fromJson(data, type)
    }

    suspend fun <T> postData(path: String, body: JsonObject?, type: Type): T? {
        val data = requestData("POST", path, body) ?: return null
        if (data.isJsonNull) return null
        return gson.fromJson(data, type)
    }

    suspend fun <T> getRoot(path: String, type: Type): T? {
        val raw = execute("GET", path, null)
        if (raw.isBlank()) return null
        return gson.fromJson(raw, type)
    }

    suspend fun post(path: String, body: JsonObject? = null): JsonElement? = requestData("POST", path, body)

    suspend fun delete(path: String): JsonElement? = requestData("DELETE", path, null)

    private suspend fun execute(method: String, path: String, body: JsonObject?): String =
        withContext(Dispatchers.IO) {
            val url = UrlPolicy.normalize(baseUrl) + path
            val builder = Request.Builder()
                .url(url)
                .header("Accept", "application/json")
                .header("Content-Type", "application/json; charset=utf-8")
            token?.takeIf { it.isNotBlank() }?.let { builder.header("Authorization", "Bearer $it") }
            profileId?.takeIf { it.isNotBlank() }?.let { builder.header("X-Profile-Id", it) }
            profilePin?.takeIf { it.isNotBlank() }?.let { builder.header("X-Profile-Pin", it) }
            if (body != null && method != "GET" && method != "HEAD") {
                builder.method(method, body.toString().toRequestBody(JSON_MEDIA_TYPE))
            } else {
                builder.method(method, null)
            }
            try {
                client.newCall(builder.build()).execute().use { response ->
                    val raw = response.body?.string().orEmpty()
                    if (!response.isSuccessful) {
                        throw parseError(response.code, raw)
                    }
                    raw
                }
            } catch (error: ApiException) {
                throw error
            } catch (error: IOException) {
                throw ApiException(0, "network_error")
            } catch (error: IllegalArgumentException) {
                throw ApiException(0, "invalid_url")
            }
        }

    private fun parseError(status: Int, raw: String): ApiException {
        val root = runCatching { JsonParser.parseString(raw) }.getOrNull()
        val error = root?.takeIf { it.isJsonObject }?.asJsonObject?.getAsJsonObject("error")
        val code = error?.get("code")?.takeIf { it.isJsonPrimitive }?.asString ?: "http_$status"
        val message = error?.get("message")?.takeIf { it.isJsonPrimitive }?.asString
        val details = error?.get("details")?.takeIf { it.isJsonObject }?.asJsonObject
        return ApiException(status, code, message, details)
    }

    companion object {
        private val JSON_MEDIA_TYPE = "application/json; charset=utf-8".toMediaType()

        private fun defaultClient(): OkHttpClient = OkHttpClient.Builder()
            .connectTimeout(15, TimeUnit.SECONDS)
            .readTimeout(25, TimeUnit.SECONDS)
            .writeTimeout(20, TimeUnit.SECONDS)
            .build()
    }
}

fun Context.tvexPrefs(): SharedPreferences = getSharedPreferences("tvex", Context.MODE_PRIVATE)
