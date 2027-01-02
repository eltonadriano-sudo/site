<?php
// Página de números do Elton. A senha é criada por ele no primeiro acesso, com o código de liberação.
// Aqui só existe o SHA-256 do código. A senha (em hash) fica fora do repositório, em ../contador-dados/senha.txt
const LIBERACAO = 'aeb04952db259162dcd0a10a8bb677c5ddfe84de269128eeb2628839d66456d3';
date_default_timezone_set('America/Sao_Paulo');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
ini_set('session.use_strict_mode', '1');
session_name('numeros');
session_set_cookie_params(['path' => '/numeros/', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict']);
session_start();

$dir = dirname($_SERVER['DOCUMENT_ROOT']) . '/contador-dados';
$fs = "$dir/senha.txt"; $ft = "$dir/tentativas.txt";
$h = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
$n = function ($v) { return number_format($v, 0, ',', '.'); };
$erro = '';
$temSenha = is_file($fs);

// no máximo 10 tentativas erradas a cada 15 minutos
function erradas($ft) { $t = is_file($ft) ? array_filter(explode("\n", file_get_contents($ft))) : []; return array_values(array_filter($t, fn($x) => (int)$x > time() - 900)); }
function errou($ft) { $t = erradas($ft); $t[] = time(); file_put_contents($ft, implode("\n", $t), LOCK_EX); }

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
  $acao = $_POST['acao'] ?? '';
  $senha = is_string($_POST['senha'] ?? null) ? $_POST['senha'] : '';
  if ($acao === 'sair') { $_SESSION = []; session_destroy(); header('Location: /numeros/'); exit; }
  if (!is_dir($dir)) @mkdir($dir, 0700, true);
  if (count(erradas($ft)) >= 10) $erro = 'Muitas tentativas erradas. Espere 15 minutos.';
  elseif ($acao === 'criar' && !$temSenha) {
    $cod = is_string($_POST['codigo'] ?? null) ? trim($_POST['codigo']) : '';
    if (!hash_equals(LIBERACAO, hash('sha256', $cod))) { errou($ft); $erro = 'Código de liberação incorreto.'; }
    elseif (strlen($senha) < 10) $erro = 'Use uma senha com pelo menos 10 caracteres.';
    elseif (file_put_contents($fs, password_hash($senha, PASSWORD_DEFAULT), LOCK_EX) === false) $erro = 'Não consegui salvar a senha no servidor.';
    else { @chmod($fs, 0600); session_regenerate_id(true); $_SESSION['ok'] = 1; header('Location: /numeros/'); exit; }
  } elseif ($acao === 'entrar' && $temSenha) {
    if (password_verify($senha, trim(file_get_contents($fs)))) { session_regenerate_id(true); $_SESSION['ok'] = 1; header('Location: /numeros/'); exit; }
    errou($ft); $erro = 'Senha incorreta.';
  }
}
$dentro = $temSenha && !empty($_SESSION['ok']);

if ($dentro) {
  $op = ['7' => '7 dias', '30' => '30 dias', '90' => '90 dias', 'tudo' => 'Tudo'];
  $p = isset($op[$_GET['p'] ?? '']) ? (string)$_GET['p'] : '30';
  $desde = $p === 'tudo' ? '0000' : date('Y-m-d', strtotime('-' . ((int)$p - 1) . ' days'));
  $t = ['abertura' => [], 'instalacao' => [], 'cupom' => [], 'prova' => [], 'forca_abertura' => [], 'forca_instalacao' => [], 'forca_inicio' => [], 'forca_treino' => []]; $dias = [];
  foreach (glob("$dir/????-??.json") ?: [] as $arq) {
    if (basename($arq, '.json') < substr($desde, 0, 7)) continue;
    foreach (json_decode(file_get_contents($arq), true) ?: [] as $dia => $evs) {
      if ($dia < $desde) continue;
      if (!empty($evs['abertura'])) $dias[$dia] = $evs['abertura'];
      foreach ($evs as $e => $ks) foreach ($ks as $k => $v) $t[$e][$k] = ($t[$e][$k] ?? 0) + $v;
    }
  }
  ksort($dias); arsort($t['cupom']); arsort($t['prova']);
  $ab = $t['abertura']; $in = $t['instalacao'];
  $totProva = array_sum($t['prova']);
  // app Força: os cupons dele chegam com " · app Força" no fim do nome
  $fa = $t['forca_abertura']; $fi = $t['forca_instalacao'];
  $cupomForca = array_sum(array_filter($t['cupom'], fn($k) => substr((string)$k, -strlen(' · app Força')) === ' · app Força', ARRAY_FILTER_USE_KEY));
  $treinos = ['seg' => 'Superior e core', 'qua' => 'Pernas e salto', 'pe' => 'Pé forte', 'qui' => 'Quadril e core', 'sex' => 'Músculo extra'];
  // cidade e data de cada prova: a próxima edição ou, se já passou, a última
  $info = []; $hoje = date('Y-m-d');
  $cal = json_decode((string)@file_get_contents(__DIR__ . '/../calendario/provas.json'), true);
  foreach ($cal['provas'] ?? [] as $r) {
    $nome = $r['n'] ?? ''; $s = $r['s'] ?? '';
    if ($nome === '' || $s === '') continue;
    $a = $info[$nome]['s'] ?? '';
    if ($a !== '' && !($a < $hoje ? $s > $a : ($s >= $hoje && $s < $a))) continue;
    $reg = $r['reg'] ?? '';
    $info[$nome] = ['s' => $s, 'l' => ($r['city'] ?? '') . (!empty($r['br']) ? " ($reg)" : ', ' . ($r['c'] ?? ''))];
  }
}
?><!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Números | Bariátrico Maratonista</title>
<link rel="icon" href="/marca/icone.svg" type="image/svg+xml">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,400..900&family=IBM+Plex+Mono:wght@400;600&display=swap">
<style>
*{box-sizing:border-box}body{margin:0;background:#f3eee6;color:#171513;font:16px/1.5 Archivo,Arial,sans-serif}
.w{max-width:860px;margin:0 auto;padding:28px 20px 60px}
h1,h2,.v{font-stretch:68%;font-weight:850;text-transform:uppercase;line-height:1}h1{font-size:44px;margin:0 0 18px}h2{font-size:26px;margin:36px 0 10px}
.per{display:flex;flex-wrap:wrap;gap:8px}.per a{padding:8px 14px;border:2px solid #171513;color:inherit;text-decoration:none;font-weight:700}.per a[aria-current]{background:#171513;color:#f3eee6}
.cx{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-top:22px}.cx div{background:#fbf8f2;border:1px solid #cfc7bb;padding:14px 16px}.v{font-size:42px;color:#c9520f;display:block}.cx small{color:#6b625a;display:block}
table{width:100%;border-collapse:collapse}td,th{padding:8px 6px;border-bottom:1px solid #cfc7bb;text-align:left;overflow-wrap:anywhere}td:last-child,th:last-child{text-align:right;font-family:'IBM Plex Mono',monospace;white-space:nowrap}
td.pos{width:44px;font-family:'IBM Plex Mono',monospace;color:#c9520f;font-weight:600}td small{display:block;color:#6b625a}td i{display:block;height:6px;margin-top:6px;background:#e2691e;min-width:3px}h2{scroll-margin-top:16px}.cx a{color:inherit;font-weight:700}
.dica{color:#6b625a;font-size:14px}label{display:block;margin:14px 0 4px;font-weight:700}input{width:100%;padding:12px;font:inherit;border:2px solid #171513;background:#fff}
button{margin-top:18px;padding:12px 20px;border:0;background:#e2691e;color:#171513;font:700 16px Archivo,Arial,sans-serif;cursor:pointer}.erro{color:#b3261e;font-weight:700}form.l{max-width:380px}
</style>
</head>
<body><div class="w">
<?php if (!$dentro): ?>
  <h1>Números</h1>
  <?php if ($erro): ?><p class="erro" role="alert"><?= $h($erro) ?></p><?php endif; ?>
  <form class="l" method="post" action="/numeros/">
  <?php if (!$temSenha): ?>
    <p>Primeiro acesso: crie a sua senha.</p>
    <input type="hidden" name="acao" value="criar">
    <label for="c">Código de liberação</label><input id="c" name="codigo" autocomplete="off" required>
    <label for="s">Nova senha (10 caracteres ou mais)</label><input id="s" type="password" name="senha" minlength="10" autocomplete="new-password" required>
    <button>Criar senha</button>
  <?php else: ?>
    <input type="hidden" name="acao" value="entrar">
    <label for="s">Senha</label><input id="s" type="password" name="senha" autocomplete="current-password" required autofocus>
    <button>Entrar</button>
  <?php endif; ?>
  </form>
<?php else: ?>
  <h1>Números do site</h1>
  <nav class="per" aria-label="Período"><?php foreach ($op as $k => $r): ?><a href="?p=<?= $k ?>"<?= (string)$k === $p ? ' aria-current="page"' : '' ?>><?= $r ?></a><?php endforeach; ?></nav>
  <div class="cx">
    <div><span class="v"><?= $n(array_sum($in)) ?></span>instalações<small>Android <?= $n($in['android'] ?? 0) ?> · iPhone <?= $n($in['iphone'] ?? 0) ?> · computador <?= $n($in['computador'] ?? 0) ?></small></div>
    <div><span class="v"><?= $n($ab['app'] ?? 0) ?></span>aberturas pelo app<small><?= $n($ab['navegador'] ?? 0) ?> pelo navegador</small></div>
    <div><span class="v"><?= $n(array_sum($t['cupom'])) ?></span>cupons copiados</div>
    <div><span class="v"><?= $n(array_sum($t['prova'])) ?></span>cliques em inscrição<small><a href="#provas">ver por prova</a></small></div>
  </div>
  <p class="dica">Aberturas são visitas, não pessoas. No iPhone, a instalação conta na primeira abertura pelo ícone. Cupom copiado não quer dizer compra.</p>
  <h2 id="forca">App Força</h2>
  <div class="cx">
    <div><span class="v"><?= $n(array_sum($fi)) ?></span>instalações<small>Android <?= $n($fi['android'] ?? 0) ?> · iPhone <?= $n($fi['iphone'] ?? 0) ?> · computador <?= $n($fi['computador'] ?? 0) ?></small></div>
    <div><span class="v"><?= $n($fa['app'] ?? 0) ?></span>aberturas pelo app<small><?= $n($fa['navegador'] ?? 0) ?> pelo navegador</small></div>
    <div><span class="v"><?= $n(array_sum($t['forca_treino'])) ?></span>treinos salvos<small><?= $n(array_sum($t['forca_inicio'])) ?> começados</small></div>
    <div><span class="v"><?= $n($cupomForca) ?></span>cupons copiados<small>já somados no total do site</small></div>
  </div>
  <p class="dica">Só totais. Cargas, peso e histórico ficam no aparelho de cada pessoa e não chegam aqui. Treino salvo é o que teve pelo menos uma série marcada. Voltar ao app depois de 30 minutos conta como nova abertura.</p>
  <?php if ($t['forca_inicio'] || $t['forca_treino']): ?>
  <table><tr><th>Treino</th><th>Começados / salvos</th></tr><?php foreach ($treinos as $k => $r): ?><tr><td><?= $h($r) ?></td><td><?= $n($t['forca_inicio'][$k] ?? 0) ?> / <?= $n($t['forca_treino'][$k] ?? 0) ?></td></tr><?php endforeach; ?></table>
  <?php endif; ?>
  <h2 id="provas">Provas com mais cliques em inscrição</h2>
  <?php if (!$t['prova']): ?><p class="dica">Nada registrado nesse período.</p><?php else: $pos = 0; $maior = max($t['prova']); ?>
  <p class="dica">Conta cada toque em "Site oficial e inscrição", na lista e no mapa. Clique não quer dizer inscrição feita. Edições da mesma prova aparecem somadas.</p>
  <table><tr><th>Nº</th><th>Prova</th><th>Cliques</th></tr><?php foreach (array_slice($t['prova'], 0, 50, true) as $k => $v): $pos++; $x = $info[$k] ?? null; ?><tr><td class="pos"><?= $pos ?></td><td><strong><?= $h($k) ?></strong><?php if ($x): ?><small><?= $h($x['l']) ?> · <?= $h(date('d/m/Y', strtotime($x['s']))) ?></small><?php endif; ?><i style="width:<?= round($v / $maior * 100) ?>%"></i></td><td><?= $n($v) ?><small><?= number_format($v / $totProva * 100, 1, ',', '.') ?>%</small></td></tr><?php endforeach; ?></table>
  <?php if (count($t['prova']) > 50): ?><p class="dica">Mostrando as 50 primeiras de <?= $n(count($t['prova'])) ?> provas clicadas.</p><?php endif; ?>
  <?php endif; ?>
  <h2>Cupons mais copiados</h2>
  <?php if (!$t['cupom']): ?><p class="dica">Nada registrado nesse período.</p><?php else: ?>
  <table><tr><th>Cupom</th><th>Cópias</th></tr><?php foreach (array_slice($t['cupom'], 0, 50, true) as $k => $v): ?><tr><td><?= $h($k) ?></td><td><?= $n($v) ?></td></tr><?php endforeach; ?></table>
  <?php endif; ?>
  <h2>Aberturas do site por dia</h2>
  <?php if (!$dias): ?><p class="dica">Nada registrado nesse período.</p><?php else: ?>
  <table><tr><th>Dia</th><th>App / navegador</th></tr><?php foreach (array_reverse($dias, true) as $dia => $a): ?><tr><td><?= $h(date('d/m/Y', strtotime($dia))) ?></td><td><?= $n($a['app'] ?? 0) ?> / <?= $n($a['navegador'] ?? 0) ?></td></tr><?php endforeach; ?></table>
  <?php endif; ?>
  <form method="post" action="/numeros/"><input type="hidden" name="acao" value="sair"><button>Sair</button></form>
<?php endif; ?>
</div></body></html>
