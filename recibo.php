<?php
declare(strict_types=1);
session_start();
date_default_timezone_set('America/Sao_Paulo');

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money($value): string
{
    return 'R$ ' . number_format((float)$value, 2, ',', '.');
}

if (empty($_SESSION['logged_in'])) {
    header('Location: index.php');
    exit;
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('Número da OS inválido.');
}

$dbFile = __DIR__ . '/data/techos.sqlite';
if (!is_file($dbFile)) {
    http_response_code(503);
    exit('Banco de dados não encontrado. Abra o sistema para inicializá-lo.');
}

try {
    $pdo = new PDO('sqlite:' . $dbFile, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $query = $pdo->prepare('SELECT id, customer_name, whatsapp, device_model, reported_issue, final_price, status, created_at FROM work_orders WHERE id = ?');
    $query->execute([$id]);
    $os = $query->fetch();
} catch (PDOException $exception) {
    http_response_code(500);
    exit('Não foi possível consultar a ordem de serviço.');
}

if (!$os) {
    http_response_code(404);
    exit('Ordem de serviço não encontrada.');
}

$createdAt = strtotime((string)$os['created_at']);
$date = $createdAt ? date('d/m/Y · H:i', $createdAt) : e($os['created_at']);
$osNumber = str_pad((string)$os['id'], 5, '0', STR_PAD_LEFT);
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f1f5f9">
    <title>Recibo OS #<?= e($osNumber) ?> · TechOS Pro</title>
    <style>
        :root { color-scheme: light; --ink: #142238; --muted: #64748b; --blue: #2563eb; --line: #e2e8f0; --paper: #fff; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 34px 18px 50px; background: #eef2f7; color: var(--ink); font: 14px/1.55 Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        .toolbar { width: min(820px,100%); margin: 0 auto 16px; display: flex; justify-content: space-between; align-items: center; gap: 12px; }
        .toolbar a, .toolbar button { display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-height: 42px; border: 1px solid #d8e0eb; border-radius: 10px; padding: 0 15px; background: #fff; color: #34445c; text-decoration: none; font: inherit; font-size: 13px; font-weight: 650; cursor: pointer; transition: .15s ease; }
        .toolbar a:hover { border-color: #b9c7da; background: #f8fafc; }
        .toolbar button { border-color: #1d4ed8; background: #2563eb; color: #fff; box-shadow: 0 4px 12px #2563eb26; }
        .toolbar button:hover { background: #1d4ed8; }
        .receipt { position: relative; width: min(820px,100%); margin: auto; padding: 48px 54px 34px; overflow: hidden; background: var(--paper); border: 1px solid #e1e7ef; border-radius: 18px; box-shadow: 0 18px 55px #14223812; }
        .receipt::before { position: absolute; inset: 0 0 auto; height: 5px; background: linear-gradient(90deg,#1d4ed8,#4f8df7 58%,#9bbcff); content: ""; }
        .masthead { display: flex; justify-content: space-between; align-items: center; gap: 24px; padding-bottom: 26px; border-bottom: 1px solid var(--line); }
        .brand-lockup { display: flex; align-items: center; gap: 14px; }
        .brand-mark { display: grid; width: 54px; height: 54px; flex: 0 0 54px; place-items: center; border-radius: 16px; background: linear-gradient(145deg,#3478f6,#1e4fc5); box-shadow: 0 7px 16px #2563eb30; }
        .brand-name { color: #17263b; font-size: 25px; font-weight: 820; letter-spacing: -.9px; line-height: 1.1; }
        .brand-name span { color: var(--blue); }
        .brand-tagline { margin-top: 5px; color: #718096; font-size: 11px; letter-spacing: .1px; }
        .doc-type { margin-top: 8px; color: #62738a; font-size: 10px; font-weight: 750; letter-spacing: 1.35px; text-transform: uppercase; }
        .order-block { min-width: 170px; padding: 12px 16px; border: 1px solid #dbe7fb; border-radius: 12px; background: #f5f8ff; text-align: right; }
        .order-label { display: block; color: #718096; font-size: 9px; font-weight: 750; letter-spacing: 1.1px; text-transform: uppercase; }
        .order-number { display: block; margin-top: 2px; color: #1e40af; font-size: 24px; font-weight: 800; letter-spacing: -.5px; }
        .order-meta { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 17px 0 4px; color: #58677c; font-size: 12px; }
        .meta-label { color: #94a3b8; font-size: 10px; font-weight: 750; letter-spacing: .7px; text-transform: uppercase; }
        .status { display: inline-flex; align-items: center; gap: 7px; border: 1px solid #bfdbfe; border-radius: 999px; padding: 5px 10px; background: #eff6ff; color: #1d4ed8; font-size: 11px; font-weight: 700; }
        .status::before { width: 6px; height: 6px; border-radius: 50%; background: currentColor; content: ""; }
        .section { margin-top: 27px; break-inside: avoid; }
        .section-heading { display: flex; align-items: center; gap: 9px; margin: 0 0 11px; color: #33445d; font-size: 11px; font-weight: 800; letter-spacing: .85px; text-transform: uppercase; }
        .section-index { display: grid; width: 22px; height: 22px; place-items: center; border-radius: 7px; background: #edf4ff; color: #2563eb; font-size: 10px; letter-spacing: 0; }
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1px; overflow: hidden; border: 1px solid var(--line); border-radius: 12px; background: var(--line); }
        .info-cell { min-height: 66px; padding: 13px 15px; background: #fff; }
        .info-cell.full { grid-column: 1 / -1; }
        .field-label { display: block; margin-bottom: 4px; color: #8a98aa; font-size: 9px; font-weight: 750; letter-spacing: .85px; text-transform: uppercase; }
        .field-value { display: block; color: #26374e; font-size: 13px; font-weight: 620; overflow-wrap: anywhere; }
        .device-card { display: grid; grid-template-columns: 1fr auto; gap: 14px 20px; padding: 17px 18px; border: 1px solid #dce8fb; border-radius: 12px; background: linear-gradient(135deg,#f7faff,#f2f7ff); }
        .device-model { color: #1c3558; font-size: 17px; font-weight: 750; letter-spacing: -.25px; }
        .device-detail { grid-column: 1 / -1; padding-top: 12px; border-top: 1px solid #dce7f6; }
        .service-value { display: flex; align-items: center; justify-content: space-between; gap: 18px; margin-top: 25px; padding: 18px 20px; border: 1px solid #cbdaf2; border-radius: 13px; background: #f5f8fd; }
        .service-value small { display: block; margin-top: 3px; color: #76869b; font-size: 10px; }
        .service-value strong { color: #173c84; font-size: 24px; font-weight: 800; letter-spacing: -.45px; white-space: nowrap; }
        .warranty { margin-top: 23px; padding: 16px 17px; border: 1px solid #e5eaf1; border-left: 3px solid #8aabdf; border-radius: 10px; background: #fafbfd; color: #5b687a; font-size: 11px; line-height: 1.75; }
        .warranty-title { display: flex; align-items: center; gap: 8px; margin-bottom: 6px; color: #344761; font-size: 11px; font-weight: 780; }
        .warranty-days { margin-left: auto; border-radius: 999px; padding: 3px 8px; background: #edf4ff; color: #2656a5; font-size: 9px; font-weight: 750; letter-spacing: .4px; }
        .signatures { display: grid; grid-template-columns: 1fr 1fr; gap: 54px; margin-top: 58px; padding: 0 8px; text-align: center; }
        .signature-line { height: 1px; margin-bottom: 9px; background: #aab5c4; }
        .signature-label { color: #526176; font-size: 10px; font-weight: 650; }
        .receipt-footer { display: flex; justify-content: space-between; gap: 12px; margin-top: 31px; padding-top: 13px; border-top: 1px solid #e8edf3; color: #96a2b2; font-size: 9px; }
        @media (max-width: 600px) {
            body { padding: 18px 10px 30px; }
            .receipt { padding: 34px 22px 25px; border-radius: 14px; }
            .masthead { align-items: flex-start; gap: 12px; }
            .brand-lockup { gap: 10px; }
            .brand-mark { width: 44px; height: 44px; flex-basis: 44px; border-radius: 13px; }
            .brand-name { font-size: 21px; }
            .brand-tagline { max-width: 185px; font-size: 9px; }
            .order-block { min-width: 112px; padding: 10px; }
            .order-number { font-size: 19px; }
            .info-grid { grid-template-columns: 1fr; }
            .info-cell.full { grid-column: auto; }
            .service-value { padding: 15px; }
            .service-value strong { font-size: 20px; }
            .signatures { gap: 26px; margin-top: 48px; }
            .receipt-footer { flex-direction: column; }
        }
        @media print {
            @page { size: A4; margin: 13mm 15mm; }
            body { padding: 0; background: #fff; color: #17263b; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            .toolbar { display: none !important; }
            .receipt { width: 100%; max-width: none; padding: 7mm 5mm 4mm; overflow: visible; border: 0; border-radius: 0; box-shadow: none; }
            .receipt::before { height: 3px; }
            .section, .device-card, .service-value, .warranty, .signatures { break-inside: avoid; }
            .masthead { padding-bottom: 18px; }
            .signatures { margin-top: 48px; }
        }
    </style>
</head>
<body>
    <nav class="toolbar" aria-label="Ações do recibo">
        <a href="index.php?page=os"><span aria-hidden="true">←</span> Voltar às Ordens</a>
        <button type="button" onclick="window.print()"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 8V3h10v5M7 17H5a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2M7 14h10v7H7z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg> Imprimir recibo</button>
    </nav>

    <main class="receipt">
        <header class="masthead">
            <div>
                <div class="brand-lockup">
                    <div class="brand-mark" aria-label="Símbolo TechOS Pro">
                        <svg width="31" height="31" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                            <rect x="8.3" y="3.4" width="15.4" height="25.2" rx="3.1" stroke="white" stroke-width="1.8"/>
                            <path d="M13 7h6M14.1 24.8h3.8" stroke="white" stroke-width="1.5" stroke-linecap="round"/>
                            <path d="m12.2 16.6 2.4 2.4 5.4-5.6" stroke="#BFE5FF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </div>
                    <div>
                        <div class="brand-name">TechOS <span>Pro</span></div>
                        <div class="brand-tagline">Tecnologia cuidada. Serviço de confiança.</div>
                    </div>
                </div>
                <div class="doc-type">Comprovante de serviço</div>
            </div>
            <div class="order-block"><span class="order-label">Ordem de serviço</span><strong class="order-number">#<?= e($osNumber) ?></strong></div>
        </header>

        <div class="order-meta">
            <div><span class="meta-label">Data de entrada</span><br><strong><?= e($date) ?></strong></div>
            <div><span class="meta-label">Status atual</span><br><span class="status"><?= e($os['status']) ?></span></div>
        </div>

        <section class="section">
            <h2 class="section-heading"><span class="section-index">01</span> Dados do cliente</h2>
            <div class="info-grid">
                <div class="info-cell"><span class="field-label">Nome completo</span><span class="field-value"><?= e($os['customer_name']) ?></span></div>
                <div class="info-cell"><span class="field-label">WhatsApp para contato</span><span class="field-value"><?= e($os['whatsapp']) ?></span></div>
            </div>
        </section>

        <section class="section">
            <h2 class="section-heading"><span class="section-index">02</span> Equipamento recebido</h2>
            <div class="device-card">
                <div><span class="field-label">Aparelho</span><span class="device-model"><?= e($os['device_model']) ?></span></div>
                <div style="text-align:right"><span class="field-label">Identificação</span><span class="field-value">OS #<?= e($osNumber) ?></span></div>
                <div class="device-detail"><span class="field-label">Defeito relatado pelo cliente</span><span class="field-value"><?= nl2br(e($os['reported_issue'])) ?></span></div>
            </div>
        </section>

        <section class="service-value" aria-label="Valor total">
            <div><strong style="font-size:14px;letter-spacing:0;color:#283c58">Valor total do serviço</strong><small>Valor registrado nesta ordem de serviço</small></div>
            <strong><?= e(money($os['final_price'])) ?></strong>
        </section>

        <section class="warranty">
            <div class="warranty-title">
                <svg width="17" height="17" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M10 2.4 16 4.7v4.5c0 4-2.6 6.8-6 8.4-3.4-1.6-6-4.4-6-8.4V4.7l6-2.3Z" stroke="#4772B8" stroke-width="1.4" stroke-linejoin="round"/><path d="m7.4 9.8 1.7 1.7 3.6-3.7" stroke="#4772B8" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Termo de garantia
                <span class="warranty-days">90 DIAS</span>
            </div>
            O serviço executado possui garantia de 90 (noventa) dias, contados a partir da entrega do equipamento, conforme a legislação aplicável. A garantia cobre o serviço realizado e não cobre danos decorrentes de mau uso, quedas, contato com líquidos ou intervenção de terceiros. Este comprovante registra os dados informados na abertura da ordem de serviço.
        </section>

        <section class="signatures" aria-label="Assinaturas">
            <div><div class="signature-line"></div><div class="signature-label">Assinatura do cliente</div></div>
            <div><div class="signature-line"></div><div class="signature-label">Responsável técnico · TechOS Pro</div></div>
        </section>

        <footer class="receipt-footer"><span>TechOS Pro · Comprovante de atendimento técnico</span><span>Documento referente à OS #<?= e($osNumber) ?></span></footer>
    </main>
</body>
</html>
