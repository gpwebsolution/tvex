# Integrações externas

Todas as chamadas usam `Http`, timeout, retry limitado, validação da resposta e logs sem chaves. Importações rodam em jobs na fila e registram sucesso/falha em `import_runs`, exibidos no admin; o catálogo continua navegável se a API cair. Reimportações preservam edições manuais e o admin permite buscar por nome no TMDB/TVmaze antes de importar.

## TMDB

- Base: `https://api.themoviedb.org/3`
- Autenticação: Bearer token em `TMDB_TOKEN` (lido por `config('services.tmdb.token')`).
- Uso: metadados, imagens e trailers; não fornece vídeos completos.
- Endpoints usados: `/search/movie`, `/movie/{id}`, `/search/tv`, `/tv/{id}`.
- Imagens: `https://image.tmdb.org/t/p/w500` e `w1280`.
- Idioma: `language=pt-BR` por padrão, configurável em `TMDB_LANGUAGE` (`config('services.tmdb.language')`).
- Cache: 1 hora para buscas/detalhes, com o idioma incluído na chave.
- Atribuição obrigatória: "This product uses the TMDB API but is not endorsed or certified by TMDB."
- Termos comerciais precisam de acordo; revisar antes de publicar.

## TVmaze

- Base: `https://api.tvmaze.com`
- Autenticação: nenhuma na API pública.
- Uso: séries, temporadas, episódios e programação.
- Endpoints usados: `/search/shows`, `/shows/{id}?embed[]=episodes&embed[]=cast`.
- Limite: respeitar rate limit; cache de 1 hora.
- Licença dos dados: CC BY-SA.

## Internet Archive

- Base: `https://archive.org`
- Autenticação: nenhuma para leitura.
- Uso: pesquisa de itens e alguns vídeos.
- Endpoint usado: `advancedsearch.php`.
- Falhas de rede/API não são cacheadas (a próxima busca tenta novamente).
- Conferir direitos item a item antes de cadastrar como fonte.

## Emissoras oficiais

- Canais ao vivo somente com autorização/contrato.
- Exigir HTTPS e validar CORS.
- Teste de transmissão feito por job, sem bloquear a página.
