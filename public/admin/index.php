<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}
require_once '../../core/db.php';

// ==========================================
// LÓGICA DE DADOS (Mantida 100% igual)
// ==========================================
$stmt = $pdo->query("SELECT COUNT(*) as total FROM terminais");
$total_tvs = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM midias");
$total_midias = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT * FROM terminais ORDER BY id DESC LIMIT 3");
$ultimas_tvs = $stmt->fetchAll();

$stmt = $pdo->query("SELECT * FROM midias ORDER BY id DESC LIMIT 3");
$ultimos_anuncios = $stmt->fetchAll();

function calcularTamanhoPasta($dir) {
    $tamanho = 0;
    if (is_dir($dir)) {
        foreach (glob(rtrim($dir, '/').'/*', GLOB_NOSORT) as $cada) {
            $tamanho += is_file($cada) ? filesize($cada) : calcularTamanhoPasta($cada);
        }
    }
    return $tamanho;
}
$tamanho_bytes = calcularTamanhoPasta('../uploads');
$tamanho_mb = round($tamanho_bytes / 1048576, 2); 
$limite_gb = 2; 
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistema Mídia Indoor</title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        /* ==========================================
           VARIÁVEIS DE COR (O Toque Sênior)
           ========================================== */
        :root {
            --bg-body: #f1f5f9;         /* Cinza muito claro pro fundo */
            --bg-sidebar: #0f172a;      /* Azul escuro extremo (Navy) */
            --bg-sidebar-hover: #1e293b;/* Azul escuro intermediário */
            --azul-destaque: #2563eb;   /* Azul royal para botões e detalhes */
            --azul-texto: #3b82f6;      /* Azul um pouco mais claro para ícones */
            --texto-principal: #1e293b; /* Quase preto */
            --texto-secundario: #64748b;/* Cinza chumbo */
            --borda-suave: #e2e8f0;
            --sucesso: #10b981;         /* Verde bonito para status online */
        }

        /* Reset e Base */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', system-ui, sans-serif; }
        body { display: flex; min-height: 100vh; background-color: var(--bg-body); color: var(--texto-principal); }
        
        /* ==========================================
           SIDEBAR (Azul Escuro e Forte)
           ========================================== */
        .sidebar { width: 260px; background-color: var(--bg-sidebar); color: #ffffff; display: flex; flex-direction: column; box-shadow: 4px 0 15px rgba(0,0,0,0.1); z-index: 10; }
        .sidebar-header { padding: 25px 20px; font-size: 22px; font-weight: 700; display: flex; align-items: center; gap: 12px; border-bottom: 1px solid rgba(255,255,255,0.05); letter-spacing: 0.5px; }
        .sidebar-header i { color: var(--azul-texto); font-size: 26px; }
        
        .menu { display: flex; flex-direction: column; padding: 15px 0; flex: 1; }
        .menu a { color: #94a3b8; text-decoration: none; padding: 16px 25px; display: flex; align-items: center; gap: 15px; border-left: 4px solid transparent; transition: all 0.2s ease; font-weight: 500; font-size: 15px; }
        .menu a i { font-size: 18px; width: 20px; text-align: center; transition: color 0.2s; }
        
        .menu a:hover { background-color: var(--bg-sidebar-hover); color: #ffffff; }
        .menu a.ativo { background-color: var(--bg-sidebar-hover); border-left-color: var(--azul-destaque); color: #ffffff; }
        .menu a.ativo i { color: var(--azul-texto); }
        
        .menu-footer { margin-top: auto; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 10px; }
        .menu-footer a:hover { color: #ef4444; }

        /* ==========================================
           MAIN CONTENT & TOPBAR
           ========================================== */
        .main-content { flex: 1; display: flex; flex-direction: column; overflow-y: auto; }
        
        .topbar { background: var(--bg-body); padding: 30px 40px 10px 40px; display: flex; justify-content: space-between; align-items: flex-start; }
        .welcome-text h1 { font-size: 28px; color: var(--texto-principal); font-weight: 700; }
        .welcome-text p { color: var(--texto-secundario); font-size: 15px; margin-top: 5px; }
        
        .topbar-actions { display: flex; gap: 12px; }
        .btn-icon-top { background: #ffffff; border: 1px solid var(--borda-suave); color: var(--texto-secundario); padding: 10px 14px; border-radius: 8px; cursor: pointer; transition: 0.3s; box-shadow: 0 2px 4px rgba(0,0,0,0.02); }
        .btn-icon-top:hover { color: var(--azul-destaque); border-color: var(--azul-destaque); transform: translateY(-2px); }

        .content-area { padding: 20px 40px 40px 40px; display: flex; flex-direction: column; gap: 25px; }

        /* ==========================================
           KPIS CARDS (Os 4 cards superiores)
           ========================================== */
        .kpi-grid { display: flex; gap: 20px; }
        .kpi-card { background: #ffffff; flex: 1; padding: 25px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); display: flex; align-items: center; gap: 20px; border: 1px solid var(--borda-suave); transition: transform 0.3s ease; }
        .kpi-card:hover { transform: translateY(-5px); box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); }
        
        /* O fundo redondinho atrás do ícone */
        .kpi-icon-wrapper { width: 54px; height: 54px; border-radius: 12px; background: rgba(37, 99, 235, 0.1); display: flex; align-items: center; justify-content: center; color: var(--azul-destaque); font-size: 24px; }
        .kpi-icon-wrapper.green { background: rgba(16, 185, 129, 0.1); color: var(--sucesso); }
        
        .kpi-info h3 { font-size: 24px; color: var(--texto-principal); font-weight: 700; line-height: 1.2; }
        .kpi-info p { font-size: 14px; color: var(--texto-secundario); font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px; margin-top: 4px; }
        .status-online { color: var(--sucesso); font-weight: 700; display: flex; align-items: center; gap: 6px; }
        .status-online::before { content: ''; width: 8px; height: 8px; background-color: var(--sucesso); border-radius: 50%; display: inline-block; box-shadow: 0 0 8px var(--sucesso); }

        /* ==========================================
           GRID CENTRAL (Painéis)
           ========================================== */
        .middle-grid { display: flex; gap: 25px; align-items: flex-start; }
        
        .panel { background: #ffffff; border-radius: 12px; padding: 25px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid var(--borda-suave); }
        .panel-header { font-size: 18px; font-weight: 700; margin-bottom: 20px; color: var(--texto-principal); display: flex; justify-content: space-between; align-items: center; }
        
        /* Coluna TVs (Esquerda) */
        .col-tvs { flex: 2; }
        .tv-list { display: flex; flex-direction: column; gap: 0; }
        .tv-item { display: flex; align-items: center; justify-content: space-between; padding: 16px 0; border-bottom: 1px solid var(--borda-suave); }
        .tv-item:last-child { border-bottom: none; padding-bottom: 0; }
        
        .tv-info-wrapper { display: flex; align-items: center; gap: 18px; }
        .tv-thumb { width: 90px; height: 60px; background: var(--bg-body); border-radius: 8px; display: flex; align-items: center; justify-content: center; color: var(--texto-secundario); font-size: 24px; border: 1px solid var(--borda-suave); }
        .tv-text h4 { font-size: 16px; color: var(--texto-principal); font-weight: 600; }
        .tv-text p { font-size: 13px; color: var(--texto-secundario); margin-top: 5px; display: flex; align-items: center; gap: 6px; }
        .tv-text p i { font-size: 11px; }
        
        .tv-actions { display: flex; gap: 8px; }
        .btn-action { background: var(--bg-body); color: var(--texto-principal); border: 1px solid var(--borda-suave); padding: 8px 16px; border-radius: 6px; cursor: pointer; font-size: 13px; font-weight: 600; transition: 0.2s; display: flex; align-items: center; gap: 6px; }
        .btn-action:hover { background: var(--azul-destaque); color: #ffffff; border-color: var(--azul-destaque); }
        .btn-action.outline { background: transparent; }
        .btn-action.outline:hover { background: var(--bg-body); color: var(--azul-destaque); }

        /* Coluna Anúncios (Direita) */
        .col-anuncios { flex: 1; }
        .ad-item { display: flex; align-items: center; gap: 15px; margin-bottom: 16px; padding-bottom: 16px; border-bottom: 1px solid var(--borda-suave); }
        .ad-item:last-of-type { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }
        
        .ad-thumb { width: 56px; height: 42px; background: var(--bg-sidebar); border-radius: 6px; object-fit: cover; display: flex; align-items: center; justify-content: center; color: white; font-size: 16px; }
        .ad-text { flex: 1; }
        .ad-text h4 { font-size: 14px; color: var(--texto-principal); font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 140px; }
        .ad-text p { font-size: 12px; color: var(--texto-secundario); margin-top: 3px; }
        
        .btn-edit-ad { color: var(--texto-secundario); background: transparent; border: none; cursor: pointer; font-size: 16px; padding: 5px; transition: color 0.2s; }
        .btn-edit-ad:hover { color: var(--azul-destaque); }
        
        .btn-add-full { width: 100%; background: var(--azul-destaque); color: white; text-align: center; padding: 12px; border-radius: 8px; text-decoration: none; font-size: 14px; font-weight: 600; display: flex; justify-content: center; align-items: center; gap: 8px; margin-top: 20px; transition: 0.3s; box-shadow: 0 4px 6px rgba(37, 99, 235, 0.2); }
        .btn-add-full:hover { background: #1d4ed8; transform: translateY(-2px); }

        /* ==========================================
           ÁREA DO GRÁFICO
           ========================================== */
        .chart-panel { margin-top: 0; }
        .chart-container { position: relative; height: 280px; width: 100%; margin-top: 15px; }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="sidebar-header">
            <i class="fa-solid fa-layer-group"></i>
            <span>WebLab<span style="color: var(--azul-texto); font-weight: 400;">Signage</span></span>
        </div>
        <nav class="menu">
            <a href="index.php" class="ativo"><i class="fa-solid fa-chart-pie"></i> Dashboard</a>
            <a href="terminais.php"><i class="fa-solid fa-tv"></i> TVs Cadastradas</a>
            <a href="midias.php"><i class="fa-solid fa-bullhorn"></i> Mídias / Anúncios</a>
            <a href="playlists.php"><i class="fa-solid fa-list-check"></i> Playlists</a>
            <a href="#"><i class="fa-solid fa-gear"></i> Configurações</a>
            
            <div class="menu-footer">
                <a href="logout.php"><i class="fa-solid fa-arrow-right-from-bracket"></i> Sair do Sistema</a>
            </div>
        </nav>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <div class="welcome-text">
                <h1>Visão Geral</h1>
                <p>Monitore o desempenho e gerencie as mídias da sua rede.</p>
            </div>
            <div class="topbar-actions">
                <button class="btn-icon-top" onclick="location.reload()" title="Atualizar Dados">
                    <i class="fa-solid fa-rotate-right"></i>
                </button>
                <button class="btn-icon-top" title="Perfil">
                    <i class="fa-solid fa-circle-user"></i>
                </button>
            </div>
        </header>

        <div class="content-area">
            
            <div class="kpi-grid">
                <div class="kpi-card">
                    <div class="kpi-icon-wrapper">
                        <i class="fa-solid fa-display"></i>
                    </div>
                    <div class="kpi-info">
                        <h3><?= $total_tvs ?></h3>
                        <p>TVs Cadastradas</p>
                    </div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-icon-wrapper">
                        <i class="fa-solid fa-images"></i>
                    </div>
                    <div class="kpi-info">
                        <h3><?= $total_midias ?></h3>
                        <p>Mídias Ativas</p>
                    </div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-icon-wrapper">
                        <i class="fa-solid fa-hard-drive"></i>
                    </div>
                    <div class="kpi-info">
                        <h3><?= $tamanho_mb ?> <span style="font-size: 14px; font-weight: normal; color: var(--texto-secundario);">/ <?= $limite_gb ?> GB</span></h3>
                        <p>Armazenamento</p>
                    </div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-icon-wrapper green">
                        <i class="fa-solid fa-server"></i>
                    </div>
                    <div class="kpi-info">
                        <h3>Servidor</h3>
                        <p class="status-online">Sistema Online</p>
                    </div>
                </div>
            </div>

            <div class="middle-grid">
                
                <div class="panel col-tvs">
                    <div class="panel-header">
                        Status dos Terminais
                        <button class="btn-action outline" style="padding: 4px 10px; font-size: 12px;"><i class="fa-solid fa-plus"></i> Nova TV</button>
                    </div>
                    <div class="tv-list">
                        <?php if (count($ultimas_tvs) > 0): ?>
                            <?php foreach($ultimas_tvs as $tv): ?>
                                <div class="tv-item">
                                    <div class="tv-info-wrapper">
                                        <div class="tv-thumb">
                                            <i class="fa-solid fa-tv"></i>
                                        </div>
                                        <div class="tv-text">
                                            <h4><?= htmlspecialchars($tv['nome']) ?></h4>
                                            <p><i class="fa-regular fa-clock"></i> Sem agendamento ativo</p>
                                        </div>
                                    </div>
                                    <div class="tv-actions">
                                        <button class="btn-action outline"><i class="fa-solid fa-eye"></i> Ver</button>
                                        <button class="btn-action"><i class="fa-solid fa-sliders"></i> Gerenciar</button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="color: var(--texto-secundario); text-align: center; padding: 20px;">Nenhuma TV cadastrada ainda.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="panel col-anuncios">
                    <div class="panel-header">Últimos Uploads</div>
                    <div class="ad-list">
                        <?php if (count($ultimos_anuncios) > 0): ?>
                            <?php foreach($ultimos_anuncios as $ad): ?>
                                <div class="ad-item">
                                    <?php if ($ad['tipo'] === 'imagem'): ?>
                                        <img src="../uploads/<?= htmlspecialchars($ad['nome_arquivo']) ?>" class="ad-thumb" alt="Ad">
                                    <?php else: ?>
                                        <div class="ad-thumb"><i class="fa-solid fa-film"></i></div>
                                    <?php endif; ?>
                                    
                                    <div class="ad-text">
                                        <h4><?= htmlspecialchars($ad['nome_arquivo']) ?></h4>
                                        <p><?= date('d/m/Y', strtotime($ad['criado_em'])) ?></p>
                                    </div>
                                    <button class="btn-edit-ad" title="Editar"><i class="fa-solid fa-pen-to-square"></i></button>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="color: var(--texto-secundario); text-align: center; font-size: 13px;">Nenhum anúncio enviado.</p>
                        <?php endif; ?>
                    </div>
                    <a href="midias.php" class="btn-add-full"><i class="fa-solid fa-cloud-arrow-up"></i> Fazer Upload de Mídia</a>
                </div>

            </div>

            <div class="panel chart-panel">
                <div class="panel-header">
                    Desempenho de Exibições
                    <span style="font-size: 13px; font-weight: 500; color: var(--texto-secundario); background: var(--bg-body); padding: 5px 12px; border-radius: 20px; border: 1px solid var(--borda-suave);"><i class="fa-regular fa-calendar"></i> Março 2026</span>
                </div>
                <div class="chart-container">
                    <canvas id="meuGrafico"></canvas>
                </div>
            </div>

        </div>
    </main>

    <script>
        const ctx = document.getElementById('meuGrafico').getContext('2d');
        
        // Efeito de degradê com o nosso azul destaque (#2563eb)
        let gradient = ctx.createLinearGradient(0, 0, 0, 300);
        gradient.addColorStop(0, 'rgba(37, 99, 235, 0.25)'); 
        gradient.addColorStop(1, 'rgba(37, 99, 235, 0.0)'); 

        const meuGrafico = new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Dia 5', 'Dia 10', 'Dia 15', 'Dia 20', 'Dia 25', 'Dia 30'],
                datasets: [{
                    label: 'Inserções na Tela',
                    data: [120, 190, 150, 280, 210, 350], 
                    borderColor: '#2563eb', // O Azul destaque
                    backgroundColor: gradient,
                    borderWidth: 3,
                    pointBackgroundColor: '#ffffff',
                    pointBorderColor: '#2563eb',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    fill: true, 
                    tension: 0.4 
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        titleFont: { size: 13 },
                        bodyFont: { size: 14, weight: 'bold' },
                        padding: 12,
                        cornerRadius: 8,
                        displayColors: false
                    }
                },
                scales: {
                    y: { 
                        beginAtZero: true, 
                        grid: { color: '#e2e8f0', drawBorder: false }, // Linhas horizontais bem suaves
                        ticks: { color: '#64748b', font: { size: 11 } }
                    }, 
                    x: { 
                        grid: { display: false }, 
                        ticks: { color: '#64748b', font: { size: 12 } }
                    } 
                },
                interaction: {
                    intersect: false,
                    mode: 'index',
                },
            }
        });
    </script>
</body>
</html>