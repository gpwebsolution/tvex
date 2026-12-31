package com.tvex.tv.data

import com.google.gson.JsonParser
import org.junit.Assert.assertEquals
import org.junit.Assert.assertFalse
import org.junit.Assert.assertNull
import org.junit.Assert.assertTrue
import org.junit.Test

class ApiPolicyTest {
    @Test
    fun friendlyErrorKeepsPinMessageAndNeverLeaksDetailsJson() {
        val details = JsonParser.parseString("""{"pin":["PIN incorreto."]}""").asJsonObject
        val pinError = ApiException(422, "profile_pin_invalid", "PIN do perfil incorreto.", details)
        val message = ErrorMessages.friendly(pinError)
        assertEquals("PIN do perfil incorreto.", message)
        assertFalse(message.contains("{"))
        assertFalse(message.contains("PIN incorreto."))
    }

    @Test
    fun friendlyErrorFallsBackToPinTextWithoutServerMessage() {
        assertEquals(
            "PIN incorreto. Tente novamente.",
            ErrorMessages.friendly(ApiException(422, "profile_pin_invalid")),
        )
    }

    @Test
    fun friendlyErrorUsesServerMessageForGenericErrorsAndDetailsForValidation() {
        assertEquals(
            "Sua conta está bloqueada.",
            ErrorMessages.friendly(ApiException(403, "user_blocked", "Conta bloqueada.")),
        )
        val details = JsonParser.parseString("""{"email":["E-mail inválido."]}""").asJsonObject
        assertEquals(
            "E-mail inválido.",
            ErrorMessages.friendly(ApiException(422, "validation_error", "Dados inválidos.", details)),
        )
        assertEquals(
            "Não foi possível conectar ao servidor. Verifique sua internet e tente novamente.",
            ErrorMessages.friendly(ApiException(0, "network_error")),
        )
        assertEquals(
            "Conteúdo não encontrado ou sem fonte autorizada.",
            ErrorMessages.friendly(ApiException(404, "not_found")),
        )
        assertEquals(
            "Mensagem amigável.",
            ErrorMessages.friendly(ApiException(400, "custom", "Mensagem amigável.")),
        )
        assertEquals(
            "Não foi possível concluir a solicitação. Tente novamente.",
            ErrorMessages.friendly(ApiException(400, "custom")),
        )
    }

    @Test
    fun urlPolicyNormalizesValidatesAndEnforcesHttpRule() {
        assertEquals("http://10.0.2.2:8000/api/v1", UrlPolicy.normalize("  http://10.0.2.2:8000/api/v1/ "))
        assertNull(UrlPolicy.validationError("https://api.tvex.example/api/v1", allowHttp = false))
        assertNull(UrlPolicy.validationError("http://10.0.2.2:8000/api/v1", allowHttp = true))
        assertTrue(UrlPolicy.validationError("http://10.0.2.2:8000/api/v1", allowHttp = false)!!.contains("HTTPS"))
        assertEquals("Informe a URL da API.", UrlPolicy.validationError("   ", allowHttp = true))
        assertTrue(UrlPolicy.validationError("ftp://example.com", allowHttp = true)!!.contains("http://"))
        assertTrue(UrlPolicy.validationError("http://", allowHttp = true)!!.contains("inválida"))
    }

    @Test
    fun sessionStoreEncryptsTokenAndMigratesLegacyToken() {
        val store = MemoryStore()
        val cipher = FakeCipher()
        val session = SessionStore(store, cipher)

        assertTrue(session.saveToken("novo-token"))
        assertEquals("enc:novo-token", store.getString("token_keystore_v2"))
        assertNull(store.getString("token"))
        assertEquals("novo-token", session.loadToken())

        store.remove("token_keystore_v2")
        store.putString("token", "token-antigo")
        assertEquals("token-antigo", session.loadToken())
        assertEquals("enc:token-antigo", store.getString("token_keystore_v2"))
        assertNull(store.getString("token"))

        store.putString("token_keystore_v2", "corrompido")
        store.putString("token", "legado")
        assertEquals("legado", session.loadToken())

        session.clearToken()
        assertNull(session.loadToken())
        assertNull(store.getString("token_keystore_v2"))
        assertNull(store.getString("token"))
    }

    @Test
    fun sessionStoreSavesNormalizedBaseUrl() {
        val session = SessionStore(MemoryStore(), FakeCipher())
        session.saveBaseUrl("  http://10.0.2.2:8000/api/v1/ ")
        assertEquals("http://10.0.2.2:8000/api/v1", session.loadBaseUrl())
    }

    private class MemoryStore : KeyValueStore {
        private val values = mutableMapOf<String, String>()
        override fun getString(key: String): String? = values[key]
        override fun putString(key: String, value: String) {
            values[key] = value
        }
        override fun remove(key: String) {
            values.remove(key)
        }
    }

    private class FakeCipher : SecretCipher {
        override fun encrypt(plain: String): String = "enc:$plain"
        override fun decrypt(encoded: String): String? =
            encoded.removePrefix("enc:").takeIf { encoded.startsWith("enc:") }
    }
}
