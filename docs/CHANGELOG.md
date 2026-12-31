# Changelog — correções de links, integrações e API

Registro por etapa: problema, causa, arquivos alterados, teste e como desfazer.

## Etapa 0 — ambiente e diagnóstico

**Problema:** `composer.lock` exige PHP >= 8.4.1 (Symfony 8.2), enquanto `composer.json` e `README.md` pediam PHP 8.3+.

**Causa:** lock gerado em ambiente com PHP 8.4+ resolvendo Symfony 8.2 sem `config.platform.php`, mantendo documentação e `composer.json` desatualizados.

**Solução:** servidor confirmado com PHP 8.5.4. Requisito atualizado para PHP 8.4.1+.

**Arquivos alterados:** `composer.json`, `composer.lock`, `README.md`, `CLAUDE.md`, `docs/PROGRESSO.md`, `docs/CHANGELOG.md`, `docs/api.md`.

**Teste:** `php artisan test` — 50 testes, 739 asserções, todos passando; `composer validate --no-check-publish` válido; `composer check-platform-reqs` sem falhas.

**Como desfazer:** restaurar `composer.json`, `composer.lock`, `README.md` e `CLAUDE.md` do commit anterior e remover os arquivos de documentação criados (`docs/PROGRESSO.md`, `docs/CHANGELOG.md`, `docs/api.md`), ou reverter o commit da Etapa 0.
