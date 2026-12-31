package com.tvex.tv.ui.screens

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.aspectRatio
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.widthIn
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.focus.onFocusChanged
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalUriHandler
import androidx.compose.ui.semantics.contentDescription
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.tvex.tv.data.Profile
import com.tvex.tv.ui.AppState
import com.tvex.tv.ui.ErrorState
import com.tvex.tv.ui.LoadingState
import com.tvex.tv.ui.NoticeCard
import com.tvex.tv.ui.PageState
import com.tvex.tv.ui.PinPrompt
import com.tvex.tv.ui.TvexAsyncImage
import com.tvex.tv.ui.TvexButton
import com.tvex.tv.ui.TvexMuted
import com.tvex.tv.ui.TvexText
import com.tvex.tv.ui.TvexViewModel
import com.tvex.tv.ui.TvexAccent
import com.tvex.tv.ui.TvexBg
import com.tvex.tv.ui.TvexBorder
import com.tvex.tv.ui.TvexPurple
import com.tvex.tv.ui.TvexCard
import com.tvex.tv.ui.TvexSurface
import com.tvex.tv.ui.ScreenHeader

@Composable
fun LoginScreen(
    vm: TvexViewModel,
    state: AppState,
    isTv: Boolean,
) {
    val page = state.page as? PageState.Login ?: PageState.Login()
    var baseUrl by rememberSaveable { mutableStateOf(state.baseUrl) }
    Column(
        modifier = Modifier
            .fillMaxSize()
            .background(TvexBg)
            .verticalScroll(rememberScrollState())
            .padding(24.dp),
        horizontalAlignment = Alignment.CenterHorizontally,
        verticalArrangement = Arrangement.Center,
    ) {
        Column(
            modifier = Modifier.widthIn(max = 560.dp).fillMaxWidth(),
            horizontalAlignment = Alignment.CenterHorizontally,
        ) {
            Text(
                text = "TVEX",
                color = TvexText,
                fontSize = 44.sp,
                fontWeight = FontWeight.ExtraBold,
            )
            Text(
                text = "Movies, Series & Live TV",
                color = TvexMuted,
                style = MaterialTheme.typography.bodyLarge,
            )
            Spacer(Modifier.height(28.dp))
            Text(
                text = "Entrar na TV",
                style = MaterialTheme.typography.headlineMedium,
                modifier = Modifier.semantics { contentDescription = "screen:login" },
            )
            if (!state.loginMessage.isNullOrBlank()) {
                Spacer(Modifier.height(8.dp))
                NoticeCard(state.loginMessage)
            }
            Spacer(Modifier.height(14.dp))
            Text(
                text = "URL da API",
                modifier = Modifier.fillMaxWidth(),
                color = TvexMuted,
                style = MaterialTheme.typography.labelLarge,
            )
            Spacer(Modifier.height(6.dp))
            OutlinedTextField(
                value = baseUrl,
                onValueChange = { baseUrl = it },
                modifier = Modifier
                    .fillMaxWidth()
                    .semantics { contentDescription = "input:base_url" },
                singleLine = true,
                isError = page.error != null,
                placeholder = { Text("https://seu-servidor/api/v1") },
                keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Uri),
                supportingText = {
                    if (page.error != null) {
                        Text(page.error, color = com.tvex.tv.ui.TvexError)
                    } else {
                        Text(if (isTv) "Configure a URL do servidor TVEX." else "Informe o endereço da API do TVEX.")
                    }
                },
            )
            Spacer(Modifier.height(12.dp))
            TvexButton(
                label = "Gerar código de acesso",
                onClick = { vm.submitLogin(baseUrl) },
                modifier = Modifier.fillMaxWidth(),
            )
            Spacer(Modifier.height(14.dp))
            Text(
                text = "O app mostra um código curto. No site do TVEX, entre na sua conta e autorize em /tv/entrar.",
                color = TvexMuted,
                style = MaterialTheme.typography.bodyMedium,
                textAlign = TextAlign.Center,
            )
            Spacer(Modifier.height(18.dp))
            Text(
                text = "Versão ${com.tvex.tv.BuildConfig.VERSION_NAME} (${com.tvex.tv.BuildConfig.VERSION_CODE})",
                color = TvexMuted,
                style = MaterialTheme.typography.labelMedium,
            )
        }
    }
}

@Composable
fun DeviceCodeScreen(
    vm: TvexViewModel,
    state: AppState,
    isTv: Boolean,
) {
    val page = state.page as? PageState.DeviceCode ?: PageState.DeviceCode(status = "Gerando código...")
    val uriHandler = LocalUriHandler.current
    Column(
        modifier = Modifier
            .fillMaxSize()
            .background(TvexBg)
            .verticalScroll(rememberScrollState())
            .padding(24.dp),
        horizontalAlignment = Alignment.CenterHorizontally,
        verticalArrangement = Arrangement.Center,
    ) {
        Column(
            modifier = Modifier.widthIn(max = 620.dp).fillMaxWidth(),
            horizontalAlignment = Alignment.CenterHorizontally,
        ) {
            ScreenHeader(title = "Código da TV", onBack = { vm.back() })
            if (page.error != null) {
                NoticeCard(page.error)
                Spacer(Modifier.height(14.dp))
                TvexButton(label = "Tentar novamente", onClick = { vm.retryDeviceStart() })
            } else if (page.data == null) {
                CircularProgressIndicator(color = TvexAccent)
                Spacer(Modifier.height(12.dp))
                Text(page.status.ifBlank { "Gerando código..." }, color = TvexMuted)
            } else {
                Text(
                    text = page.data.user_code,
                    color = TvexAccent,
                    fontSize = if (isTv) 54.sp else 42.sp,
                    fontWeight = FontWeight.ExtraBold,
                    modifier = Modifier
                        .padding(vertical = 12.dp)
                        .semantics { contentDescription = "device_user_code:${page.data.user_code}" },
                )
                Text(
                    text = "Acesse no site e confirme o código:",
                    color = TvexMuted,
                    style = MaterialTheme.typography.bodyMedium,
                )
                Text(
                    text = page.data.verification_url,
                    color = TvexText,
                    style = MaterialTheme.typography.bodyLarge,
                    textAlign = TextAlign.Center,
                    modifier = Modifier
                        .padding(top = 6.dp)
                        .semantics { contentDescription = "device_url:${page.data.verification_url}" },
                )
                if (!isTv) {
                    Spacer(Modifier.height(8.dp))
                    TvexButton(
                        label = "Abrir no navegador",
                        onClick = { runCatching { uriHandler.openUri(page.data.verification_url) } },
                        primary = false,
                    )
                }
                Spacer(Modifier.height(18.dp))
                Row(
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.spacedBy(8.dp),
                    modifier = Modifier.semantics { contentDescription = "device_status:${page.status}" },
                ) {
                    CircularProgressIndicator(modifier = Modifier.size(18.dp), strokeWidth = 2.dp, color = TvexAccent)
                    Text(page.status.ifBlank { "Aguardando autorização no site..." }, color = TvexMuted)
                }
                Spacer(Modifier.height(20.dp))
                Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    TvexButton(label = "Gerar outro código", onClick = { vm.retryDeviceStart() }, primary = false)
                    TvexButton(label = "Voltar", onClick = { vm.back() }, primary = false)
                }
            }
        }
    }
}

@Composable
fun ProfilesScreen(
    vm: TvexViewModel,
    state: AppState,
    isTv: Boolean,
) {
    val page = state.page
    Column(
        modifier = Modifier
            .fillMaxSize()
            .background(TvexBg)
            .padding(top = 12.dp),
    ) {
        ScreenHeader(
            title = "Quem está assistindo?",
            subtitle = state.user?.name?.takeIf { it.isNotBlank() }?.let { "Conta de $it" },
            actions = {
                TvexButton(label = "Sair", onClick = { vm.logout() }, primary = false, compact = true)
            },
        )
        when (page) {
            PageState.Loading -> LoadingState("Carregando perfis...")
            is PageState.Error -> ErrorState(
                message = page.message,
                onRetry = { vm.retry() },
                onBack = if (state.canGoBack) ({ vm.back() }) else null,
                onLogout = if (page.allowLogout || !state.hasToken) ({ vm.logout() }) else null,
            )
            is PageState.Profiles -> {
                if (!page.notice.isNullOrBlank()) NoticeCard(page.notice)
                if (page.profiles.isEmpty()) {
                    Text(
                        text = "Nenhum perfil encontrado.",
                        color = TvexMuted,
                        modifier = Modifier.padding(24.dp),
                    )
                } else {
                    Column(
                        modifier = Modifier
                            .fillMaxSize()
                            .verticalScroll(rememberScrollState())
                            .padding(16.dp),
                        verticalArrangement = Arrangement.spacedBy(14.dp),
                    ) {
                        page.profiles.chunked(if (isTv) 4 else 2).forEach { rowProfiles ->
                            Row(
                                modifier = Modifier.fillMaxWidth(),
                                horizontalArrangement = Arrangement.spacedBy(14.dp),
                            ) {
                                rowProfiles.forEach { profile ->
                                    ProfileCard(
                                        profile = profile,
                                        onClick = { vm.selectProfile(profile) },
                                        modifier = Modifier.weight(1f),
                                    )
                                }
                                repeat((if (isTv) 4 else 2) - rowProfiles.size) {
                                    Spacer(Modifier.weight(1f))
                                }
                            }
                        }
                    }
                }
            }
            else -> LoadingState()
        }
    }
    state.pinPrompt?.let { prompt ->
        PinDialog(vm = vm, prompt = prompt)
    }
}

@Composable
private fun ProfileCard(
    profile: Profile,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
) {
    var focused by rememberSaveable { mutableStateOf(false) }
    Surface(
        onClick = onClick,
        modifier = modifier
            .onFocusChanged { focused = it.isFocused }
            .semantics { contentDescription = "profile:${profile.id}:${profile.name}" },
        shape = RoundedCornerShape(14.dp),
        color = if (focused) Color(0xFF1B2940) else TvexCard,
        contentColor = TvexText,
        border = if (focused) BorderStroke(2.dp, TvexAccent) else BorderStroke(1.dp, TvexBorder),
    ) {
        Column(
            modifier = Modifier.padding(14.dp),
            horizontalAlignment = Alignment.CenterHorizontally,
        ) {
            if (!profile.avatar_url.isNullOrBlank()) {
                TvexAsyncImage(
                    url = profile.avatar_url,
                    contentDescription = profile.name,
                    modifier = Modifier
                        .size(84.dp)
                        .clip(CircleShape)
                        .aspectRatio(1f),
                )
            } else {
                Box(
                    modifier = Modifier
                        .size(84.dp)
                        .clip(CircleShape)
                        .background(
                            when {
                                profile.is_kids -> TvexAccent.copy(alpha = 0.25f)
                                profile.is_main -> com.tvex.tv.ui.TvexBlue.copy(alpha = 0.35f)
                                else -> TvexPurple.copy(alpha = 0.35f)
                            },
                        ),
                    contentAlignment = Alignment.Center,
                ) {
                    Text(
                        text = profile.name.trim().take(1).uppercase().ifBlank { "?" },
                        color = TvexText,
                        fontSize = 34.sp,
                        fontWeight = FontWeight.Bold,
                    )
                }
            }
            Spacer(Modifier.height(10.dp))
            Text(
                text = profile.name,
                style = MaterialTheme.typography.titleMedium,
                maxLines = 1,
            )
            val badges = buildList {
                if (profile.is_main) add("Principal")
                if (profile.is_kids) add("Infantil")
                if (profile.has_pin) add("PIN")
            }
            if (badges.isNotEmpty()) {
                Spacer(Modifier.height(4.dp))
                Text(
                    text = badges.joinToString(" · "),
                    color = TvexMuted,
                    style = MaterialTheme.typography.labelMedium,
                )
            }
        }
    }
}

@Composable
private fun PinDialog(vm: TvexViewModel, prompt: PinPrompt) {
    var pin by rememberSaveable(prompt.profile.id) { mutableStateOf("") }
    AlertDialog(
        onDismissRequest = { if (!prompt.submitting) vm.dismissPin() },
        title = { Text("PIN de ${prompt.profile.name}") },
        text = {
            Column(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                Text(
                    text = "Digite o PIN de 4 a 6 dígitos para entrar neste perfil.",
                    color = TvexMuted,
                    style = MaterialTheme.typography.bodyMedium,
                )
                OutlinedTextField(
                    value = pin,
                    onValueChange = { value -> pin = value.filter { it.isDigit() }.take(6) },
                    singleLine = true,
                    isError = prompt.error != null,
                    visualTransformation = PasswordVisualTransformation(),
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.NumberPassword),
                    modifier = Modifier.semantics { contentDescription = "input:profile_pin:${prompt.profile.name}" },
                )
                if (prompt.error != null) {
                    Text(
                        text = prompt.error,
                        color = com.tvex.tv.ui.TvexError,
                        style = MaterialTheme.typography.bodyMedium,
                    )
                }
            }
        },
        confirmButton = {
            TextButton(
                onClick = { vm.submitPin(pin) },
                enabled = !prompt.submitting,
            ) {
                Text(if (prompt.submitting) "Entrando..." else "Entrar")
            }
        },
        dismissButton = {
            TextButton(onClick = { vm.dismissPin() }, enabled = !prompt.submitting) {
                Text("Cancelar")
            }
        },
        containerColor = TvexSurface,
        textContentColor = TvexText,
        titleContentColor = TvexText,
    )
}
