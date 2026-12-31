@extends('layouts.app')
@section('title', 'Termos de uso')
@section('content')
<div class="container py-4" style="max-width:860px">
  <h1 class="h2 fw-bold mb-3">Termos de uso</h1>
  <p class="text-secondary">Última atualização: 30/12/2026. Ao usar o TVEX, você concorda com estes termos.</p>
  <h2 class="h5 mt-4">Conteúdo</h2>
  <p>O TVEX reúne apenas conteúdo gratuito, de domínio público, licenciado ou disponibilizado oficialmente. Fontes de vídeo e canais só são exibidos após autorização, verificação técnica e registro de licença. Não hospedamos transmissões piratas nem contornamos DRM.</p>
  <h2 class="h5 mt-4">Conta</h2>
  <p>Você é responsável por manter a senha em sigilo e pelas atividades realizadas na sua conta. Contas que violem estes termos ou a lei podem ser bloqueadas ou removidas.</p>
  <h2 class="h5 mt-4">Disponibilidade</h2>
  <p>O catálogo e os canais podem mudar, ficar temporariamente indisponíveis ou ser removidos por decisão de direitos ou falha de terceiros. O serviço é fornecido no estado em que se encontra, sem garantia de disponibilidade contínua.</p>
  <h2 class="h5 mt-4">Uso permitido</h2>
  <ul>
    <li>Uso pessoal e não comercial da plataforma.</li>
    <li>Proibido tentar burlar autenticação, limites de taxa, autorizações ou restrições técnicas.</li>
    <li>Proibido copiar, redistribuir ou explorar comercialmente conteúdo sem autorização do detentor.</li>
  </ul>
  <h2 class="h5 mt-4">Atribuições</h2>
  <p>Metadados e imagens do TMDB são exibidos com a atribuição exigida: “This product uses the TMDB API but is not endorsed or certified by TMDB.” Dados do TVmaze seguem a licença CC BY-SA.</p>
  <h2 class="h5 mt-4">Privacidade e lei aplicável</h2>
  <p>O tratamento de dados segue nossa <a href="{{ route('legal.privacy') }}">Política de privacidade</a>. Estes termos são regidos pelas leis brasileiras, incluindo o Marco Civil da Internet e a LGPD.</p>
</div>
@endsection
