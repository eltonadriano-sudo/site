<?php
// Contador anônimo: soma totais por dia, sem cookie, sem IP e sem nada que identifique a pessoa.
// Os números ficam fora da pasta pública e fora do repositório, em ../contador-dados/AAAA-MM.json
header('Cache-Control: no-store');
function sai($c) { http_response_code($c); exit; }

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') sai(405);
$casa = preg_replace('/^www\.|:\d+$/', '', strtolower($_SERVER['HTTP_HOST'] ?? ''));
$de = parse_url($_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_HOST);
if (!$de || preg_replace('/^www\./', '', strtolower($de)) !== $casa) sai(403);
if (preg_match('/bot|crawl|spider|slurp|headless|lighthouse|preview/i', $_SERVER['HTTP_USER_AGENT'] ?? 'bot')) sai(204);

$treinos = ['seg', 'qua', 'pe', 'qui', 'sex'];
$fixos = ['abertura' => ['app', 'navegador'], 'instalacao' => ['android', 'iphone', 'computador'],
  // app Força (/forca/): só quantos, nunca cargas, peso corporal ou quem treinou
  'forca_abertura' => ['app', 'navegador'], 'forca_instalacao' => ['android', 'iphone', 'computador'],
  'forca_inicio' => $treinos, 'forca_treino' => $treinos];
$e = $_POST['e'] ?? ''; $k = $_POST['k'] ?? '';
if (!is_string($e) || !is_string($k)) sai(400);
if (isset($fixos[$e])) { if (!in_array($k, $fixos[$e], true)) sai(400); }
elseif ($e === 'cupom' || $e === 'prova') {
  if (!preg_match('//u', $k)) sai(400);
  $k = trim(preg_replace('/[\x00-\x1F\x7F<>]/u', '', $k));
  if ($k === '' || strlen($k) > 200) sai(400);
} else sai(400);

date_default_timezone_set('America/Sao_Paulo');
$dir = dirname($_SERVER['DOCUMENT_ROOT']) . '/contador-dados';
if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) sai(500);
$f = @fopen($dir . '/' . date('Y-m') . '.json', 'c+');
if (!$f || !flock($f, LOCK_EX)) sai(500);
$bruto = stream_get_contents($f);
$d = json_decode($bruto, true);
if (!is_array($d)) { if (trim($bruto) !== '') sai(500); $d = []; }
$hoje = date('Y-m-d');
$dia = $d[$hoje][$e] ?? [];
if (!isset($dia[$k]) && count($dia) >= 400) sai(204); // trava contra nomes inventados
$d[$hoje][$e][$k] = ($dia[$k] ?? 0) + 1;
$novo = json_encode($d, JSON_UNESCAPED_UNICODE);
if ($novo === false) sai(500);
rewind($f); fwrite($f, $novo); ftruncate($f, strlen($novo)); fflush($f);
flock($f, LOCK_UN);
sai(204);
