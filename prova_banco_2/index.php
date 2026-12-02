<?php
// Dashboard gerencial | Health Analytics
// Este arquivo só exibe os dados; as consultas SQL estão em consultas.php
require_once __DIR__ . '/consultas.php';

$nomesMes = ['01'=>'Jan','02'=>'Fev','03'=>'Mar','04'=>'Abr','05'=>'Mai','06'=>'Jun','07'=>'Jul','08'=>'Ago','09'=>'Set','10'=>'Out','11'=>'Nov','12'=>'Dez'];
$mes = (isset($_GET['mes']) && preg_match('/^\d{4}-\d{2}$/', $_GET['mes'])) ? $_GET['mes'] : '';

try {
    extract(buscarDados($mes));   // $k1, $k2, $k3, $kpot, $k4, $k5, $mensal, $pagto
} catch (PDOException $e) {
    http_response_code(500);
    echo '<!DOCTYPE html><meta charset="UTF-8"><body style="font-family:sans-serif;padding:30px">'
       . '<h2>Não foi possível consultar o banco</h2>'
       . '<p>Verifique se o MySQL está ligado, se o <code>health_analytics.sql</code> foi importado e se o usuário/senha em <code>conexao.php</code> estão corretos.</p>'
       . '<p style="color:#c94c4c">' . htmlspecialchars($e->getMessage()) . '</p></body>';
    exit;
}

function n($v, $d = 0) { return number_format((float)$v, $d, ',', '.'); }
function rotulo($m) { global $nomesMes; return $nomesMes[substr($m, 5, 2)] . '/' . substr($m, 0, 4); }
function corAlta($v)  { return $v >= 90 ? 'ok' : ($v >= 80 ? 'warn' : 'bad'); }  // quanto maior, melhor
function corBaixa($v) { return $v <= 5 ? 'ok' : ($v <= 10 ? 'warn' : 'bad'); }   // quanto menor, melhor
function brl($v) { return 'R$ ' . n($v, 2); }
?>
<?php $pctPot = (float)$kpot['pct_potencial']; ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Health Analytics | Painel de KPIs</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<style>
  :root { --bg:#e6f1fa; --navy:#0b5394; --teal:#27c4cf; --ink:#1c2b39; --mut:#5d6f80; --line:#b9d6ea; }
  * { box-sizing:border-box; }
  body { margin:0; background:var(--bg); color:var(--ink); font-family:Segoe UI, Roboto, Arial, sans-serif; padding:20px 28px; }
  h1 { text-align:center; font-family:Georgia, 'Times New Roman', serif; font-weight:400; font-size:30px; margin:6px 0 4px; }
  .sub { text-align:center; color:var(--mut); font-size:13px; margin-bottom:18px; }
  .aviso { background:#fff3cd; border:1px solid #ecd48a; padding:8px 12px; border-radius:8px; margin-bottom:12px; font-size:13px; }
  .topo { display:grid; grid-template-columns:200px repeat(3, 1fr); gap:16px; align-items:center; margin-bottom:16px; }
  .ano { background:#fff; border:3px solid var(--navy); border-radius:10px; text-align:center; padding:14px 8px;
         font-family:Georgia, serif; font-weight:700; font-size:18px; }
  .ano select { width:100%; font:inherit; font-size:14px; padding:6px; border:1px solid var(--line); border-radius:6px; background:#f5fafd; cursor:pointer; }
  .kpi { background:#fff; border:1px solid var(--line); border-radius:6px; padding:14px 16px; display:flex; align-items:center; gap:14px; }
  .ico { width:42px; height:42px; border-radius:50%; border:2px solid var(--teal); display:grid; place-items:center; flex:none; }
  .ico svg { width:26px; height:26px; stroke:var(--teal); fill:none; stroke-width:2; stroke-linecap:round; stroke-linejoin:round; }
  .kpi .v { font-size:clamp(18px, 1.8vw, 24px); font-weight:700; line-height:1.1; white-space:nowrap; }
  .kpi { gap:12px; padding:12px 14px; }
  .kpi .main { flex:1; min-width:0; }
  .kpi .l { color:var(--mut); font-size:12px; margin-bottom:2px; white-space:nowrap; }
  .kpi .cmp { text-align:right; white-space:nowrap; flex:none; font-size:11px; color:var(--mut); line-height:1.5; }
  .kpi .cmp b { font-size:15px; }
  .ok { color:#2e9e6b; } .warn { color:#d99a00; } .bad { color:#c94c4c; }
  .corpo { display:grid; grid-template-columns:5fr 7fr; gap:16px; }
  .col { display:contents; }
  .painel { display:flex; flex-direction:column; background:#fff; border:1px solid var(--line); border-radius:6px; padding:14px 16px; }
  .painel h2 { font-family:Georgia, serif; font-size:15px; margin:0 0 10px; text-align:center; }
  table { width:100%; border-collapse:collapse; font-size:13px; }
  th { background:var(--teal); color:#fff; padding:9px 6px; font-weight:600; }
  td { padding:9px 6px; border-bottom:1px solid #dbe9f3; text-align:center; }
  td:first-child, th:first-child { text-align:left; }
  tr.dest td { background:#eaf8fa; font-weight:600; }
  .graf { position:relative; flex:1 1 0; min-height:300px; }
  .mini { margin-top:14px; }
  .mini h3 { font-family:Georgia, serif; font-size:13px; margin:0 0 6px; text-align:center; }
  .nota { font-size:11px; color:var(--mut); text-align:center; margin-top:8px; }
  footer { text-align:center; color:var(--mut); font-size:11px; margin-top:14px; }
  @media (max-width:1000px) { .topo { grid-template-columns:1fr; } .corpo { grid-template-columns:1fr; } .painel { grid-area:auto !important; } }
</style>
</head>
<body>
  <h1>Análise de desempenho da clínica com painel de KPIs</h1>
  <div class="sub">Health Analytics: atendimentos, especialidades e eficiência operacional</div>


  <section class="topo">
    <form class="ano" method="get">
      <label for="mes" style="display:block;font-size:12px;font-weight:400;color:#5d6f80;margin-bottom:4px">Período</label>
      <select id="mes" name="mes" onchange="this.form.submit()">
        <option value="">Ano 2026 (todos)</option>
        <?php foreach ($mensal as $m): ?>
          <option value="<?= $m['mes'] ?>" <?= $mes === $m['mes'] ? 'selected' : '' ?>><?= rotulo($m['mes']) ?></option>
        <?php endforeach; ?>
      </select>
    </form>

    <div class="kpi">
      <div class="ico"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M8 2v4M16 2v4M3 10h18M9 15l2 2 4-4"/></svg></div>
      <div class="main"><div class="l">Atendimentos realizados</div>
        <div class="v"><?= n($k1['total_realizados']) ?></div></div>
      <div class="cmp"><b class="<?= corAlta($k1['taxa_realizacao_pct']) ?>"><?= n($k1['taxa_realizacao_pct'],1) ?>%</b><br>de <?= n($k1['total_agendados']) ?></div>
    </div>

    <div class="kpi">
      <div class="ico"><svg viewBox="0 0 24 24"><path d="M12 2v20M17 6.5C16 5 14.5 4.5 12 4.5c-2.8 0-4.5 1.3-4.5 3.2 0 4.8 9.5 2.2 9.5 7 0 2-1.8 3.3-5 3.3-2.5 0-4.3-.8-5.3-2.3"/></svg></div>
      <div class="main"><div class="l">Faturamento</div>
        <div class="v"><?= brl($k3['faturamento_total']) ?></div></div>
      <div class="cmp" title="Previsto = valor de todos os atendimentos agendados, se todos tivessem sido realizados"><b class="<?= corAlta($pctPot) ?>"><?= n($pctPot,1) ?>%</b> do previsto<br><?= brl($k3['valor_medio_por_atendimento']) ?> por consulta</div>
    </div>

    <div class="kpi">
      <div class="ico"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M9 9l6 6M15 9l-6 6"/></svg></div>
      <div class="main"><div class="l">Perda de agenda</div>
        <div class="v"><?= n($k2['taxa_perda_total_pct'],1) ?>%</div></div>
      <div class="cmp"><b class="<?= corBaixa($k2['taxa_cancelamento_pct']) ?>"><?= n($k2['taxa_cancelamento_pct'],1) ?>%</b> cancel.<br><b class="<?= corBaixa($k2['taxa_faltas_pct']) ?>"><?= n($k2['taxa_faltas_pct'],1) ?>%</b> faltas</div>
    </div>
  </section>

  <section class="corpo">
    <div class="col">
      <div class="painel" style="grid-area:1/1">
        <h2>Desempenho por especialidade</h2>
        <table>
          <tr><th>Especialidade</th><th>Realizados</th><th>Faturamento</th><th>Perda</th></tr>
          <?php foreach ($k5 as $i => $r): ?>
          <tr class="<?= $i === 0 ? 'dest' : '' ?>">
            <td><?= htmlspecialchars($r['especialidade']) ?></td>
            <td><?= n($r['realizados']) ?></td>
            <td><?= brl($r['faturamento']) ?></td>
            <td><?= n($r['taxa_perda_pct'],1) ?>%</td>
          </tr>
          <?php endforeach; ?>
        </table>
        <div class="mini">
          <h3>Perda de agenda por tipo de pagamento</h3>
          <table>
            <tr><th>Tipo</th><th>Agendados</th><th>Perda</th></tr>
            <?php foreach ($pagto as $r): ?>
            <tr><td><?= htmlspecialchars($r['tipo_pagamento']) ?></td><td><?= n($r['total_agendados']) ?></td><td><?= n($r['taxa_perda_pct'],1) ?>%</td></tr>
            <?php endforeach; ?>
          </table>
        </div>
      </div>
      <div class="painel" style="grid-area:2/1">
        <h2>Status dos atendimentos<?= $mes ? ' | ' . rotulo($mes) : '' ?></h2>
        <div class="graf"><canvas id="gSt"></canvas></div>
      </div>
    </div>

    <div class="col">
      <div class="painel" style="grid-area:1/2">
        <h2>Faturamento por mês (R$)</h2>
        <div class="graf"><canvas id="gMes"></canvas></div>
      </div>
      <div class="painel" style="grid-area:2/2">
        <h2>Espera média por especialidade (min) &nbsp;|&nbsp; média geral: <?= n($k4['espera_media_min'],1) ?> min</h2>
        <div class="graf"><canvas id="gEsp"></canvas></div>
        <div class="nota">Duração média da consulta: <?= n($k4['duracao_media_min'],1) ?> min · maior espera: <?= n($k4['maior_espera_min']) ?> min</div>
      </div>
    </div>
  </section>

  <footer>Fonte: banco health_analytics (dados fictícios) · SENAC</footer>

<script>
  const esp = <?= json_encode($k5, JSON_UNESCAPED_UNICODE) ?>;
  const mes = <?= json_encode($mensal, JSON_UNESCAPED_UNICODE) ?>;
  const navy = '#0b5394', teal = '#27c4cf';
  const sel = <?= json_encode($mes) ?>;
  const raio = mes.map(r => r.mes === sel ? 8 : 4);
  const corPt = mes.map(r => r.mes === sel ? '#d9822b' : '#fff');
  new Chart(document.getElementById('gMes'), { type:'line',
    data:{ labels:mes.map(r=>r.mes), datasets:[{ data:mes.map(r=>+r.faturamento), borderColor:navy,
      backgroundColor:'rgba(39,196,207,.35)', fill:true, tension:.35, pointRadius:raio, pointBackgroundColor:corPt, pointBorderColor:navy }] },
    options:{ maintainAspectRatio:false, plugins:{legend:{display:false}}, scales:{ y:{ beginAtZero:true } } } });
  new Chart(document.getElementById('gEsp'), { type:'bar',
    data:{ labels:esp.map(r=>r.especialidade), datasets:[{ data:esp.map(r=>+r.espera_media_min), backgroundColor:teal }] },
    options:{ maintainAspectRatio:false, plugins:{legend:{display:false}}, scales:{ y:{ beginAtZero:true } } } });
  new Chart(document.getElementById('gSt'), { type:'doughnut',
    data:{ labels:['Realizado','Cancelado','Faltou'],
      datasets:[{ data:[<?= (int)$k1['total_realizados'] ?>, <?= (int)$k2['cancelados'] ?>, <?= (int)$k2['faltas'] ?>],
        backgroundColor:[navy, teal, '#9db8cc'] }] },
    options:{ maintainAspectRatio:false, plugins:{ legend:{ position:'right' } } } });
</script>
</body>
</html>