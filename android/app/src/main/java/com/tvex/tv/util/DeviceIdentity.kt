package com.tvex.tv.util

object DeviceIdentity {
    fun format(manufacturer: String?, model: String?): String {
        val cleanManufacturer = manufacturer?.trim().orEmpty()
        val cleanModel = model?.trim().orEmpty()
        val name = listOf(cleanManufacturer, cleanModel)
            .filter { it.isNotBlank() }
            .distinctBy { it.lowercase() }
            .joinToString(" ")
        return "TVEX ${name.ifBlank { "Android" }}".take(100)
    }
}
