# API `/api/v1` — TVEX

Status: **não implementada** (Etapa 4 do plano).

Este documento será preenchido durante a Etapa 4 com, para cada endpoint:

- método e caminho;
- autenticação (Bearer Sanctum, público ou login por código da TV);
- parâmetros de entrada e paginação;
- exemplo de resposta JSON;
- códigos e formato padronizado de erro;
- regras de visibilidade (somente conteúdo ativo com fonte autorizada, sem campos internos, usuário bloqueado sem acesso).

## Endpoints planejados

- Autenticação: login, logout, usuário atual e login da TV por código (gerar, confirmar no site, consultar).
- Catálogo: home (banners e fileiras), filmes, séries/temporadas/episódios, desenhos, documentários, canais e categorias, busca.
- Reprodução: fonte de reprodução (URL, formato, legendas, alternativas).
- Usuário: favoritos e histórico.
