<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}
require_once '../../core/db.php';

$mensagem = '';

// ==========================================
// 1. CADASTRAR NOVA TV (Gerando o Token)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nome_tv'])) {
    $nome_tv = filter_input(INPUT_POST, 'nome_tv', FILTER_SANITIZE_STRING);
    
    if (!empty($nome_tv)) {
        // Magia Sênior: Gera um código de 6 caracteres aleatórios em Maiúsculo
        $chave_acesso = strtoupper(substr(md5(uniqid(rand(), true)), 0, 6));
        
        try {
            $sql = "INSERT INTO terminais (nome, chave_acesso) VALUES (?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$nome_tv, $chave_acesso]);
            $mensagem = "<div class='msg sucesso'><i class='fa-solid fa-circle-check'></i> TV cadastrada com sucesso! Código gerado.</div>";
        } catch (PDOException $e) {
            $mensagem = "<div class='msg erro'><i class='fa-solid fa-circle-exclamation'></i> Erro ao cadastrar. Tente novamente.</div>";
        }
    } else {
        $mensagem = "<div class='msg erro'><i class='fa-solid fa-triangle-exclamation'></i> O nome da TV é obrigatório.</div>";
    }
}

// ==========================================
// 2. EXCLUIR TV
// ==========================================
if (isset($_GET['excluir'])) {
    $id_excluir = filter_input(INPUT_GET, 'excluir', FILTER_VALIDATE_INT);
    if ($id_excluir) {
        // Como configuramos CASCADE no banco, apagar a TV apaga as playlists dela!
        $stmt = $pdo->prepare("DELETE FROM terminais WHERE id = ?");
        $stmt->execute([$id_excluir]);
        header("Location: terminais.php");
        exit;
    }
}

// ==========================================
// 3. BUSCAR TODAS AS TVS
// ==========================================
$stmt = $pdo->query("SELECT * FROM terminais ORDER BY id DESC");
$terminais = $stmt->fetchAll();

// Funçãozinha rápida pra saber se a TV tá online (se deu 'batida' nos últimos 5 minutos)
function statusTV($ultima_batida) {
    if (!$ultima_batida) return ['class' => 'offline', 'texto' => 'Nunca conectada'];
    $agora = new DateTime();
    $batida = new DateTime($ultima_batida);
    $diferenca = $agora->getTimestamp() - $batida->getTimestamp();
    
    // Se respondeu em menos de 300 segundos (5 min), tá online
    if ($diferenca <= 300) {
        return ['class' => 'online', 'texto' => 'Online agora'];
    }
    return ['class' => 'offline', 'texto' => 'Offline (' . $batida->format('d/m H:i') . ')'];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terminais - Sistema Mídia Indoor</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Copiando a base do nosso tema Dark Navy */
        :root {
            --bg-body: #f1f5f9; --bg-sidebar: #0f172a; --bg-sidebar-hover: #1e293b;
            --azul-destaque: #2563eb; --azul-texto: #3b82f6; --texto-principal: #1e293b;
            --texto-secundario: #64748b; --borda-suave: #e2e8f0; --sucesso: #10b981; --erro: #ef4444;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', system-ui, sans-serif; }
        body { display: flex; min-height: 100vh; background-color: var(--bg-body); color: var(--texto-principal); }
        
        /* SIDEBAR & TOPBAR (Padrão) */
        .sidebar { width: 260px; background-color: var(--bg-sidebar); color: #ffffff; display: flex; flex-direction: column; box-shadow: 4px 0 15px rgba(0,0,0,0.1); z-index: 10; }
        .sidebar-header { padding: 25px 20px; font-size: 22px; font-weight: 700; display: flex; align-items: center; gap: 12px; border-bottom: 1px solid rgba(255,255,255,0.05); }
        .sidebar-header i { color: var(--azul-texto); font-size: 26px; }
        .menu { display: flex; flex-direction: column; padding: 15px 0; flex: 1; }
        .menu a { color: #94a3b8; text-decoration: none; padding: 16px 25px; display: flex; align-items: center; gap: 15px; transition: 0.2s; font-weight: 500; font-size: 15px; border-left: 4px solid transparent; }
        .menu a:hover { background-color: var(--bg-sidebar-hover); color: #ffffff; }
        .menu a.ativo { background-color: var(--bg-sidebar-hover); border-left-color: var(--azul-destaque); color: #ffffff; }
        .menu a.ativo i { color: var(--azul-texto); }
        .menu-footer { margin-top: auto; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 10px; }
        
        .main-content { flex: 1; display: flex; flex-direction: column; overflow-y: auto; }
        .topbar { background: var(--bg-body); padding: 30px 40px 10px 40px; }
        .welcome-text h1 { font-size: 28px; font-weight: 700; }
        .welcome-text p { color: var(--texto-secundario); font-size: 15px; margin-top: 5px; }
        .content-area { padding: 20px 40px 40px 40px; display: flex; flex-direction: column; gap: 25px; }

        /* MENSAGENS */
        .msg { padding: 15px 20px; border-radius: 8px; font-weight: 600; display: flex; align-items: center; gap: 10px; font-size: 14px; }
        .msg.sucesso { background-color: #d1fae5; color: #065f46; border: 1px solid #34d399; }
        .msg.erro { background-color: #fee2e2; color: #991b1b; border: 1px solid #f87171; }

        /* FORMULÁRIO DE CADASTRO */
        .panel { background: #ffffff; border-radius: 12px; padding: 25px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid var(--borda-suave); }
        .panel-header { font-size: 18px; font-weight: 700; margin-bottom: 20px; color: var(--texto-principal); }
        
        .form-row { display: flex; gap: 15px; align-items: flex-end; }
        .form-group { display: flex; flex-direction: column; flex: 1; }
        .form-group label { font-size: 13px; font-weight: 600; color: var(--texto-secundario); margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px; }
        .form-group input { padding: 12px 15px; border: 1px solid var(--borda-suave); border-radius: 8px; font-size: 15px; outline: none; transition: 0.2s; }
        .form-group input:focus { border-color: var(--azul-destaque); box-shadow: 0 0 0 3px rgba(37,99,235,0.1); }
        
        .btn-submit { background: var(--azul-destaque); color: white; border: none; padding: 12px 25px; border-radius: 8px; font-weight: 600; font-size: 15px; cursor: pointer; transition: 0.2s; display: flex; align-items: center; gap: 8px; height: 45px; }
        .btn-submit:hover { background: #1d4ed8; transform: translateY(-2px); }

        /* GRID DE TVS (Flexbox Matador) */
        .tv-grid { display: flex; flex-wrap: wrap; gap: 20px; margin-top: 10px; }
        
        .tv-card { background: #ffffff; width: calc(33.333% - 14px); min-width: 280px; border-radius: 12px; border: 1px solid var(--borda-suave); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); display: flex; flex-direction: column; overflow: hidden; transition: 0.3s; }
        .tv-card:hover { transform: translateY(-5px); box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); border-color: #cbd5e1; }
        
        .tv-card-header { padding: 20px; border-bottom: 1px solid var(--borda-suave); display: flex; justify-content: space-between; align-items: flex-start; }
        .tv-icon-title { display: flex; align-items: center; gap: 12px; }
        .tv-icon { width: 45px; height: 45px; background: rgba(15, 23, 42, 0.05); color: var(--bg-sidebar); border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 20px; }
        .tv-title h3 { font-size: 16px; font-weight: 700; color: var(--texto-principal); }
        
        /* O Status de Conexão */
        .tv-status { font-size: 12px; font-weight: 600; display: flex; align-items: center; gap: 5px; margin-top: 4px; }
        .tv-status.online { color: var(--sucesso); }
        .tv-status.offline { color: var(--texto-secundario); }
        .tv-status i { font-size: 10px; }

        /* O Código de Pareamento */
        .tv-code-box { padding: 20px; background: #f8fafc; text-align: center; border-bottom: 1px solid var(--borda-suave); }
        .tv-code-box p { font-size: 12px; color: var(--texto-secundario); font-weight: 600; text-transform: uppercase; margin-bottom: 5px; }
        .tv-code { font-size: 28px; font-family: monospace; font-weight: 700; color: var(--azul-destaque); letter-spacing: 4px; }

        .tv-card-footer { padding: 15px 20px; display: flex; justify-content: space-between; align-items: center; background: #ffffff; }
        .btn-manage { background: var(--bg-body); color: var(--texto-principal); border: 1px solid var(--borda-suave); padding: 8px 15px; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; transition: 0.2s; display: flex; align-items: center; gap: 6px; }
        .btn-manage:hover { background: var(--bg-sidebar); color: white; border-color: var(--bg-sidebar); }
        
        .btn-delete { color: var(--erro); background: transparent; border: none; cursor: pointer; font-size: 15px; padding: 5px; transition: 0.2s; }
        .btn-delete:hover { transform: scale(1.1); }
        
        /* Ajuste para telas menores */
        @media (max-width: 1100px) { .tv-card { width: calc(50% - 10px); } }
        @media (max-width: 768px) { .tv-card { width: 100%; } .form-row { flex-direction: column; align-items: stretch; } .btn-submit { width: 100%; justify-content: center; } }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="sidebar-header">
            <i class="fa-solid fa-layer-group"></i>
            <span>WebLab<span style="color: var(--azul-texto); font-weight: 400;">Signage</span></span>
        </div>
        <nav class="menu">
            <a href="index.php"><i class="fa-solid fa-chart-pie"></i> Dashboard</a>
            <a href="terminais.php" class="ativo"><i class="fa-solid fa-tv"></i> TVs Cadastradas</a>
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
                <h1>Terminais (TVs)</h1>
                <p>Cadastre novos pontos de exibição e pegue o código de pareamento.</p>
            </div>
        </header>

        <div class="content-area">
            <?= $mensagem ?>

            <div class="panel">
                <div class="panel-header"><i class="fa-solid fa-plus"></i> Adicionar Nova TV</div>
                <form action="terminais.php" method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="nome_tv">Nome de Identificação (Ex: TV Recepção, Totem Entrada)</label>
                            <input type="text" id="nome_tv" name="nome_tv" placeholder="Digite o nome do local ou da TV..." required autocomplete="off">
                        </div>
                        <button type="submit" class="btn-submit"><i class="fa-solid fa-check"></i> Gerar Código e Salvar</button>
                    </div>
                </form>
            </div>

            <div class="tv-grid">
                <?php if (count($terminais) > 0): ?>
                    <?php foreach($terminais as $tv): ?>
                        <?php $status = statusTV($tv['ultima_batida']); ?>
                        <div class="tv-card">
                            
                            <div class="tv-card-header">
                                <div class="tv-icon-title">
                                    <div class="tv-icon"><i class="fa-solid fa-tv"></i></div>
                                    <div class="tv-title">
                                        <h3><?= htmlspecialchars($tv['nome']) ?></h3>
                                        <div class="tv-status <?= $status['class'] ?>">
                                            <i class="fa-solid fa-circle"></i> <?= $status['texto'] ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="tv-code-box">
                                <p>Código de Pareamento</p>
                                <div class="tv-code"><?= htmlspecialchars($tv['chave_acesso']) ?></div>
                            </div>
                            
                            <div class="tv-card-footer">
                                <a href="playlists.php?tv=<?= $tv['id'] ?>" class="btn-manage"><i class="fa-solid fa-sliders"></i> Playlist</a>
                                
                                <a href="terminais.php?excluir=<?= $tv['id'] ?>" class="btn-delete" onclick="return confirm('Tem certeza? A TV apagará e deixará de exibir os vídeos imediatamente.');" title="Excluir TV">
                                    <i class="fa-solid fa-trash-can"></i>
                                </a>
                            </div>

                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="width: 100%; text-align: center; padding: 40px; color: var(--texto-secundario); background: white; border-radius: 12px; border: 1px dashed #cbd5e1;">
                        <i class="fa-solid fa-tv" style="font-size: 40px; margin-bottom: 15px; color: #e2e8f0;"></i>
                        <h3>Nenhuma TV encontrada</h3>
                        <p style="margin-top: 5px;">Cadastre sua primeira TV usando o formulário acima.</p>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </main>

</body>
</html>