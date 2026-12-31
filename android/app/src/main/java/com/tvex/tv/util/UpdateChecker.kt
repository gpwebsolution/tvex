package com.tvex.tv.util

import com.tvex.tv.data.AppVersion

data class UpdateInfo(
    val versionCode: Int,
    val versionName: String,
    val downloadUrl: String,
    val notes: String,
)

object UpdateChecker {
    fun available(currentVersionCode: Int, remote: AppVersion): UpdateInfo? {
        val url = remote.download_url?.trim().orEmpty()
        if (remote.version_code <= currentVersionCode) return null
        if (!url.startsWith("https://") && !url.startsWith("http://")) return null
        return UpdateInfo(
            versionCode = remote.version_code,
            versionName = remote.version_name?.takeIf { it.isNotBlank() } ?: remote.version_code.toString(),
            downloadUrl = url,
            notes = remote.notes?.trim().orEmpty(),
        )
    }
}
