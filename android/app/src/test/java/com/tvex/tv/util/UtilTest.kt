package com.tvex.tv.util

import com.tvex.tv.data.AppVersion
import org.junit.Assert.assertEquals
import org.junit.Assert.assertNull
import org.junit.Assert.assertTrue
import org.junit.Test

class UtilTest {
    @Test
    fun updateCheckerOnlyOffersNewerBuildWithValidDownloadUrl() {
        val current = 2
        assertNull(UpdateChecker.available(current, AppVersion(version_code = 2, download_url = "https://x.test/app.apk")))
        assertNull(UpdateChecker.available(current, AppVersion(version_code = 1, download_url = "https://x.test/app.apk")))
        assertNull(UpdateChecker.available(current, AppVersion(version_code = 5, download_url = "file:///tmp/app.apk")))
        assertNull(UpdateChecker.available(current, AppVersion(version_code = 5, download_url = "")))
        val info = UpdateChecker.available(
            current,
            AppVersion(
                version_code = 5,
                version_name = "2.0.0",
                download_url = "https://x.test/app.apk",
                notes = "  Novidades  ",
            ),
        )
        assertEquals(5, info?.versionCode)
        assertEquals("2.0.0", info?.versionName)
        assertEquals("https://x.test/app.apk", info?.downloadUrl)
        assertEquals("Novidades", info?.notes)
        assertEquals(
            "6",
            UpdateChecker.available(current, AppVersion(version_code = 6, download_url = "http://x.test/app.apk"))?.versionName,
        )
    }

    @Test
    fun mediaUrlsResolveRelativePathsAgainstApiOrigin() {
        val base = "http://127.0.0.1:8000/api/v1"
        assertEquals("http://127.0.0.1:8000/images/demo/a.jpg", MediaUrls.absolute(base, "/images/demo/a.jpg"))
        assertEquals("http://127.0.0.1:8000/storage/a.jpg", MediaUrls.absolute(base, "storage/a.jpg"))
        assertEquals("https://cdn.example/a.jpg", MediaUrls.absolute(base, "https://cdn.example/a.jpg"))
        assertNull(MediaUrls.absolute(base, "   "))
        assertNull(MediaUrls.absolute(base, null))
        assertEquals("http://example.com/x.jpg", MediaUrls.absolute("http://example.com/api/v1/", "/x.jpg"))
    }

    @Test
    fun deviceIdentityBuildsSanitizedReadableName() {
        assertEquals("TVEX Xiaomi 2201116PG", DeviceIdentity.format(" Xiaomi ", " 2201116PG "))
        assertEquals("TVEX Xiaomi", DeviceIdentity.format("Xiaomi", "xiaomi"))
        assertEquals("TVEX Android", DeviceIdentity.format(null, " "))
        assertEquals("TVEX Android", DeviceIdentity.format("", ""))
        assertTrue(DeviceIdentity.format("A".repeat(200), "").length <= 100)
    }
}
