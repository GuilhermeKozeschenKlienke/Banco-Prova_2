<?php
// Executa as consultas SQL no MySQL e devolve os resultados para o index.php
require_once __DIR__ . '/conexao.php';

function buscarDados(string $mes = ''): array
{
    $pdo = conectar();

    // Filtro opcional por mês (formato AAAA-MM)
    $f  = $mes ? " WHERE DATE_FORMAT(data_atendimento,'%Y-%m') = :mes" : "";   // tabela sem alias
    $fa = $mes ? " WHERE DATE_FORMAT(a.data_atendimento,'%Y-%m') = :mes" : "";  // tabela com alias a
    $fw = $mes ? " AND DATE_FORMAT(data_atendimento,'%Y-%m') = :mes" : "";      // após WHERE existente
    $p  = $mes ? [':mes' => $mes] : [];
    $q  = function (string $sql) use ($pdo, $p) {
        $st = $pdo->prepare($sql);
        $st->execute($p);
        return $st;
    };

    // KPI 1 | Volume de atendimentos
    $k1 = $q("SELECT COUNT(*) AS total_agendados, SUM(status='Realizado') AS total_realizados,
        ROUND(SUM(status='Realizado')*100.0/COUNT(*),2) AS taxa_realizacao_pct
        FROM atendimentos$f")->fetch();

    // KPI 2 | Taxa de cancelamento e de faltas
    $k2 = $q("SELECT SUM(status='Cancelado') AS cancelados, SUM(status='Faltou') AS faltas,
        ROUND(SUM(status='Cancelado')*100.0/COUNT(*),2) AS taxa_cancelamento_pct,
        ROUND(SUM(status='Faltou')*100.0/COUNT(*),2) AS taxa_faltas_pct,
        ROUND(SUM(status<>'Realizado')*100.0/COUNT(*),2) AS taxa_perda_total_pct
        FROM atendimentos$f")->fetch();

    // KPI 3 | Faturamento e valor médio por atendimento
    $k3 = $q("SELECT ROUND(SUM(valor_recebido),2) AS faturamento_total,
        ROUND(AVG(valor_recebido),2) AS valor_medio_por_atendimento
        FROM atendimentos WHERE status='Realizado'$fw")->fetch();

    // Apoio ao KPI 3 | % do potencial
    $kpot = $q("SELECT ROUND(SUM(CASE WHEN a.status='Realizado' THEN a.valor_recebido END)*100.0
        / SUM(e.valor_referencia),1) AS pct_potencial
        FROM atendimentos a
        JOIN profissionais p ON p.id = a.profissional_id
        JOIN especialidades e ON e.id = p.especialidade_id$fa")->fetch();

    // KPI 4 | Espera e duração médias
    $k4 = $q("SELECT ROUND(AVG(espera_minutos),1) AS espera_media_min,
        ROUND(AVG(duracao_minutos),1) AS duracao_media_min, MAX(espera_minutos) AS maior_espera_min
        FROM atendimentos WHERE status='Realizado'$fw")->fetch();

    // KPI 5 | Performance por especialidade
    $k5 = $q("SELECT e.nome AS especialidade, COUNT(*) AS total_agendados,
        SUM(a.status='Realizado') AS realizados, ROUND(SUM(a.valor_recebido),2) AS faturamento,
        ROUND(AVG(CASE WHEN a.status='Realizado' THEN a.espera_minutos END),1) AS espera_media_min,
        ROUND(SUM(a.status<>'Realizado')*100.0/COUNT(*),2) AS taxa_perda_pct
        FROM atendimentos a
        JOIN profissionais p ON p.id = a.profissional_id
        JOIN especialidades e ON e.id = p.especialidade_id$fa
        GROUP BY e.id, e.nome ORDER BY faturamento DESC")->fetchAll();

    // Apoio A | Evolução mensal (sempre o ano todo; o mês filtrado é destacado no gráfico)
    $mensal = $pdo->query("SELECT DATE_FORMAT(data_atendimento,'%Y-%m') AS mes,
        SUM(status='Realizado') AS realizados, ROUND(SUM(valor_recebido),2) AS faturamento
        FROM atendimentos GROUP BY mes ORDER BY mes")->fetchAll();

    // Apoio B | Perda de agenda por tipo de pagamento
    $pagto = $q("SELECT pa.tipo_pagamento, COUNT(*) AS total_agendados,
        ROUND(SUM(a.status<>'Realizado')*100.0/COUNT(*),2) AS taxa_perda_pct
        FROM atendimentos a JOIN pacientes pa ON pa.id = a.paciente_id$fa
        GROUP BY pa.tipo_pagamento")->fetchAll();

    return compact('k1', 'k2', 'k3', 'kpot', 'k4', 'k5', 'mensal', 'pagto');
}