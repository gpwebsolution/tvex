package com.tvex.tv.util

import java.net.URI

object MediaUrls {
    fun absolute(baseUrl: String, value: String?): String? {
        val candidate = value?.trim()?.takeIf { it.isNotBlank() } ?: return null
        if (candidate.startsWith("http://") || candidate.startsWith("https://")) return candidate
        val base = baseUrl.trim().trimEnd('/')
        if (base.isBlank()) return candidate
        val origin = runCatching {
            val uri = URI(base)
            if (uri.scheme != null && uri.authority != null) "${uri.scheme}://${uri.authority}" else base
        }.getOrDefault(base)
        return if (candidate.startsWith("/")) origin + candidate else "$origin/$candidate"
    }
}
