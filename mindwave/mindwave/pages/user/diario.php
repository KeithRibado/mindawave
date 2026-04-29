<?php
require_once __DIR__ . '/../../config/config.php';
requireLogin();

$pdo    = getDB();
$userId = $_SESSION['user_id'];
$error  = '';

// Guardar nueva entrada
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $animo = (int)($_POST['estado_animo'] ?? 0);
    $nota  = trim($_POST['nota'] ?? '');
    $fecha = trim($_POST['fecha'] ?? date('Y-m-d'));

    if ($animo < 1 || $animo > 5) {
        $error = 'Selecciona un estado de ánimo.';
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO entradas_diario (usuario_id, fecha, estado_animo, nota)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE estado_animo = VALUES(estado_animo), nota = VALUES(nota)
        ");
        $stmt->execute([$userId, $fecha, $animo, $nota]);
        setFlash('success', 'Entrada guardada correctamente.');
        redirect(APP_URL . '/pages/user/diario.php');
    }
}

// Eliminar entrada
if (isset($_GET['eliminar'])) {
    $stmt = $pdo->prepare("DELETE FROM entradas_diario WHERE id = ? AND usuario_id = ?");
    $stmt->execute([(int)$_GET['eliminar'], $userId]);
    redirect(APP_URL . '/pages/user/diario.php');
}

// Listado entradas
$entradas = $pdo->prepare("SELECT * FROM entradas_diario WHERE usuario_id = ? ORDER BY fecha DESC LIMIT 30");
$entradas->execute([$userId]);
$entradas = $entradas->fetchAll();

// Gráfica últimas 14 entradas
$chartRows = $pdo->prepare("SELECT fecha, estado_animo FROM entradas_diario WHERE usuario_id = ? ORDER BY fecha DESC LIMIT 14");
$chartRows->execute([$userId]);
$chartRows  = array_reverse($chartRows->fetchAll());
$chartLabels = array_map(fn($r) => date('d/m', strtotime($r['fecha'])), $chartRows);
$chartValues = array_map(fn($r) => (int)$r['estado_animo'], $chartRows);

// Entrada de hoy
$todayEntry = $pdo->prepare("SELECT * FROM entradas_diario WHERE usuario_id = ? AND fecha = CURDATE()");
$todayEntry->execute([$userId]);
$todayEntry = $todayEntry->fetch();

$pageTitle  = 'Mi diario';
$activePage = 'diario';
include __DIR__ . '/../../includes/head.php';
?>
<div class="app-layout">
  <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <button id="menu-toggle" style="display:none;background:none;border:none;font-size:1.2rem;"><i class="fa-solid fa-bars"></i></button>
      <span class="topbar-title">Mi diario emocional</span>
    </div>
    <div class="page-body">

      <?php $flash = getFlash(); if ($flash): ?>
        <div class="alert alert-success"><?= e($flash['msg']) ?></div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
      <?php endif; ?>

      <div style="display:grid;grid-template-columns:1fr 1.6fr;gap:24px;margin-bottom:28px;">

        <!-- Formulario nueva entrada -->
        <div class="card">
          <h3 style="margin-bottom:16px;">
            <i class="fa-solid fa-pen-to-square" style="color:var(--c-accent);"></i>
            <?= $todayEntry ? 'Editar entrada de hoy' : 'Nueva entrada' ?>
          </h3>
          <form method="POST">
            <div class="form-group">
              <label>Fecha</label>
              <input type="date" name="fecha" class="form-control"
                     value="<?= e($todayEntry['fecha'] ?? date('Y-m-d')) ?>" max="<?= date('Y-m-d') ?>">
            </div>
            <div class="form-group">
              <label>¿Cómo te sientes hoy?</label>
              <div class="mood-selector">
                <?php for ($i = 1; $i <= 5; $i++): ?>
                  <button type="button" class="mood-btn <?= ($todayEntry && (int)$todayEntry['estado_animo'] === $i) ? 'selected' : '' ?>"
                          data-value="<?= $i ?>">
                    <span class="emoji"><?= emojiAnimo($i) ?></span>
                    <span><?= labelAnimo($i) ?></span>
                  </button>
                <?php endfor; ?>
              </div>
              <input type="hidden" name="estado_animo" id="estado_animo"
                     value="<?= e($todayEntry['estado_animo'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label>Nota (opcional)</label>
              <textarea name="nota" class="form-control" placeholder="¿Qué ha pasado hoy? ¿Cómo te sientes?..."
                        data-maxlength="500"><?= e($todayEntry['nota'] ?? '') ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">
              <i class="fa-solid fa-floppy-disk"></i> Guardar entrada
            </button>
          </form>
        </div>

        <!-- Gráfica -->
        <div class="card">
          <h3 style="margin-bottom:16px;"><i class="fa-solid fa-chart-line" style="color:var(--c-accent);"></i> Evolución reciente</h3>
          <div class="chart-container" style="height:240px;">
            <canvas id="moodChart"></canvas>
          </div>
        </div>

      </div>

      <!-- Historial -->
      <div class="card">
        <h3 style="margin-bottom:16px;"><i class="fa-solid fa-clock-rotate-left" style="color:var(--c-accent);"></i> Historial de entradas</h3>
        <?php if (empty($entradas)): ?>
          <p class="text-muted" style="text-align:center;padding:40px 0;">
            <i class="fa-solid fa-book-open" style="font-size:2rem;display:block;margin-bottom:10px;opacity:.3;"></i>
            Aún no tienes entradas. ¡Registra cómo te sientes!
          </p>
        <?php else: ?>
          <div style="display:flex;flex-direction:column;gap:10px;">
            <?php foreach ($entradas as $e): ?>
              <div style="display:flex;align-items:flex-start;gap:14px;padding:14px;border-radius:var(--radius-sm);border:1px solid var(--c-border);background:var(--c-bg);">
                <div style="font-size:1.8rem;line-height:1;"><?= emojiAnimo((int)$e['estado_animo']) ?></div>
                <div style="flex:1;">
                  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">
                    <strong style="font-size:.9rem;"><?= date('l, d \d\e F', strtotime($e['fecha'])) ?></strong>
                    <div style="display:flex;gap:6px;align-items:center;">
                      <span class="badge" style="background:<?= colorAnimo((int)$e['estado_animo']) ?>22;color:<?= colorAnimo((int)$e['estado_animo']) ?>;">
                        <?= labelAnimo((int)$e['estado_animo']) ?>
                      </span>
                      <a href="?eliminar=<?= $e['id'] ?>" class="btn btn-ghost btn-sm"
                         data-confirm="¿Eliminar esta entrada?" style="padding:4px 10px;color:var(--c-red);">
                        <i class="fa-solid fa-trash"></i>
                      </a>
                    </div>
                  </div>
                  <?php if ($e['nota']): ?>
                    <p style="font-size:.87rem;color:var(--c-muted);margin:0;"><?= e($e['nota']) ?></p>
                  <?php else: ?>
                    <p style="font-size:.82rem;color:var(--c-border);margin:0;font-style:italic;">Sin nota</p>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

    </div>
  </div>
</div>
<script src="<?= APP_URL ?>/public/js/main.js"></script>
<script>
renderMoodChart(<?= json_encode($chartLabels) ?>, <?= json_encode($chartValues) ?>);
</script>
</body>
</html>
