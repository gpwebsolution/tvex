@extends('layouts.app')
@section('title', 'Política de privacidade')
@section('content')
<div class="container py-4" style="max-width:860px">
  <h1 class="h2 fw-bold mb-3">Política de privacidade</h1>
  <p class="text-secondary">Última atualização: 30/12/2026. Esta política explica como o TVEX trata dados pessoais em conformidade com a LGPD (Lei nº 13.709/2018).</p>
  <h2 class="h5 mt-4">Dados coletados</h2>
  <ul>
    <li>Cadastro: nome, e-mail, senha armazenada com hash e, opcionalmente, foto de perfil.</li>
    <li>Uso: favoritos, histórico de reprodução, posição e duração assistidas.</li>
    <li>Técnicos: sessão, endereço IP e registros de acesso necessários à segurança.</li>
  </ul>
  <h2 class="h5 mt-4">Finalidade e base legal</h2>
  <p>Os dados são usados para autenticar a conta, manter sua lista e histórico, recomendar a continuação da reprodução, proteger a plataforma contra abuso e cumprir obrigações legais. O tratamento se baseia na execução do contrato de uso e no legítimo interesse de segurança.</p>
  <h2 class="h5 mt-4">Compartilhamento</h2>
  <p>Não vendemos dados pessoais. Integrações com TMDB, TVmaze e Internet Archive enviam apenas consultas de catálogo, sem suas credenciais. Provedores de hospedagem e banco de dados podem processar dados estritamente para operar o serviço.</p>
  <h2 class="h5 mt-4">Seus direitos</h2>
  <p>Você pode acessar, corrigir ou excluir seus dados na página <a href="{{ route('profile.edit') }}">Meu perfil</a>. A exclusão da conta remove favoritos e histórico. Para outros pedidos, use os canais de contato do responsável pelo site.</p>
  <h2 class="h5 mt-4">Retenção e segurança</h2>
  <p>Os dados ficam armazenados enquanto a conta existir, salvo obrigação legal de retenção. Adotamos controle de acesso, senhas com hash, CSRF, rate limit e validação de entradas.</p>
  <h2 class="h5 mt-4">Cookies e sessão</h2>
  <p>Usamos cookies essenciais de sessão e proteção CSRF. Não utilizamos rastreadores de publicidade neste projeto.</p>
</div>
@endsection
