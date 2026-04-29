<?php
require_once __DIR__ . '/../../config/config.php';
requireLogin();

$pdo    = getDB();
$userId = $_SESSION['user_id'];

// Stats
$totalEntradas = $pdo->prepare("SELECT COUNT(*) FROM entradas_diario WHERE usuario_id = ?");
$totalEntradas->execute([$userId]);
$totalEntradas = (int)$totalEntradas->fetchColumn();

$totalFavoritos = $pdo->prepare("SELECT COUNT(*) FROM favoritos WHERE usuario_id = ?");
$totalFavoritos->execute([$userId]);
$totalFavoritos = (int)$totalFavoritos->fetchColumn();

// Última entrada
$lastEntry = $pdo->prepare("SELECT * FROM entradas_diario WHERE usuario_id = ? ORDER BY fecha DESC LIMIT 1");
$lastEntry->execute([$userId]);
$lastEntry = $lastEntry->fetch();

// Entradas últimos 7 días para gráfica
$stmt = $pdo->prepare("
    SELECT fecha, estado_animo FROM entradas_diario
    WHERE usuario_id = ? AND fecha >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    ORDER BY fecha ASC
");
$stmt->execute([$userId]);
$chartData = $stmt->fetchAll();

// Completar días sin entrada
$labels = []; $values = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $labels[] = date('d/m', strtotime($d));
    $found = array_filter($chartData, fn($r) => $r['fecha'] === $d);
    $values[] = $found ? (int)array_values($found)[0]['estado_animo'] : null;
}

// Recursos recientes
$recursos = $pdo->query("SELECT r.*, c.nombre AS cat_nombre, c.color AS cat_color FROM recursos r
    JOIN categorias c ON r.categoria_id = c.id
    WHERE r.publicado = 1 ORDER BY r.fecha DESC LIMIT 4")->fetchAll();

// ¿Ya registró hoy?
$todayEntry = $pdo->prepare("SELECT id FROM entradas_diario WHERE usuario_id = ? AND fecha = CURDATE()");
$todayEntry->execute([$userId]);
$todayEntry = $todayEntry->fetch();

$pageTitle  = 'Inicio';
$activePage = 'dashboard';
include __DIR__ . '/../../includes/head.php';
?>
<div class="app-layout">
  <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <button id="menu-toggle" style="display:none;background:none;border:none;font-size:1.2rem;"><i class="fa-solid fa-bars"></i></button>
      <span class="topbar-title">¡Hola, <?= e(explode(' ', $_SESSION['user_nombre'])[0]) ?>! 👋</span>
      <div class="topbar-actions">
        <a href="<?= APP_URL ?>/pages/user/diario.php" class="btn btn-primary btn-sm">
          <i class="fa-solid fa-plus"></i> Registrar ánimo
        </a>
      </div>
    </div>
    <div class="page-body">

      <?php $flash = getFlash(); if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
          <?= e($flash['msg']) ?>
        </div>
      <?php endif; ?>

      <!-- Stats -->
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-icon" style="background:#ede9ff;color:#5b4fcf;"><i class="fa-solid fa-book"></i></div>
          <div class="stat-value"><?= $totalEntradas ?></div>
          <div class="stat-label">Entradas en el diario</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#fdecea;color:#e74c3c;"><i class="fa-solid fa-heart"></i></div>
          <div class="stat-value"><?= $totalFavoritos ?></div>
          <div class="stat-label">Recursos favoritos</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:<?= $lastEntry ? colorAnimo((int)$lastEntry['estado_animo']) . '22' : '#f5f5f5' ?>;color:<?= $lastEntry ? colorAnimo((int)$lastEntry['estado_animo']) : '#999' ?>;">
            <?= $lastEntry ? emojiAnimo((int)$lastEntry['estado_animo']) : '—' ?>
          </div>
          <div class="stat-value" style="font-size:1.2rem;"><?= $lastEntry ? labelAnimo((int)$lastEntry['estado_animo']) : 'Sin datos' ?></div>
          <div class="stat-label">Último estado registrado</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#e8f8f0;color:#27ae60;"><i class="fa-solid fa-fire"></i></div>
          <?php
            $streak = 0;
            for ($i = 0; $i < 30; $i++) {
                $d = date('Y-m-d', strtotime("-$i days"));
                $s = $pdo->prepare("SELECT id FROM entradas_diario WHERE usuario_id = ? AND fecha = ?");
                $s->execute([$userId, $d]);
                if ($s->fetch()) $streak++; else break;
            }
          ?>
          <div class="stat-value"><?= $streak ?></div>
          <div class="stat-label">Días seguidos</div>
        </div>
      </div>

      <div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;margin-bottom:24px;">
        <!-- Gráfica evolución -->
        <div class="card">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
            <h3>Evolución últimos 7 días</h3>
            <a href="<?= APP_URL ?>/pages/user/diario.php" class="btn btn-ghost btn-sm">Ver diario</a>
          </div>
          <div class="chart-container">
            <canvas id="moodChart"></canvas>
          </div>
        </div>

        <!-- Registro hoy -->
        <div class="card" style="display:flex;flex-direction:column;">
          <h3 style="margin-bottom:8px;">¿Cómo estás hoy?</h3>
          <?php if ($todayEntry): ?>
            <p class="text-muted" style="margin-bottom:12px;">Ya registraste tu ánimo hoy.</p>
            <div style="font-size:3rem;text-align:center;flex:1;display:flex;align-items:center;justify-content:center;">
              <?= emojiAnimo((int)$lastEntry['estado_animo']) ?>
            </div>
            <a href="<?= APP_URL ?>/pages/user/diario.php" class="btn btn-ghost btn-sm" style="justify-content:center;">
              Ver mi diario
            </a>
          <?php else: ?>
            <p class="text-muted" style="margin-bottom:16px;">Aún no has registrado hoy.</p>
            <a href="<?= APP_URL ?>/pages/user/diario.php" class="btn btn-primary" style="justify-content:center;">
              <i class="fa-solid fa-plus"></i> Registrar ahora
            </a>
          <?php endif; ?>
        </div>
      </div>

      <!-- Recursos recientes -->
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
        <h3>Recursos para ti</h3>
        <a href="<?= APP_URL ?>/pages/user/recursos.php" class="btn btn-ghost btn-sm">Ver todos</a>
      </div>
      <div class="resource-grid">
        <?php foreach ($recursos as $r): ?>
          <div class="resource-card">
            <div class="rc-header">
              <div class="rc-type" style="color:<?= e($r['cat_color']) ?>;">
                <?= e($r['cat_nombre']) ?> · <?= ucfirst(e($r['tipo'])) ?>
              </div>
              <div class="rc-title"><?= e($r['titulo']) ?></div>
            </div>
            <div class="rc-body">
              <p class="rc-desc"><?= e(truncate($r['descripcion'], 100)) ?></p>
              <div class="rc-footer">
                <a href="<?= APP_URL ?>/pages/user/recurso.php?id=<?= $r['id'] ?>" class="btn btn-ghost btn-sm">
                  Ver más
                </a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

    </div>
  </div>
</div>

<script src="<?= APP_URL ?>/public/js/main.js"></script>
<script>
renderMoodChart(
  <?= json_encode($labels) ?>,
  <?= json_encode($values) ?>
);
</script>
</body>
</html>
