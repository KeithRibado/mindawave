<?php
require_once __DIR__ . '/../../config/config.php';
requireAdmin();

$pdo = getDB();

// Totales
$totales = [];
foreach (['usuarios' => 'usuarios', 'recursos' => 'recursos', 'entradas' => 'entradas_diario', 'valoraciones' => 'valoraciones'] as $k => $t) {
    $totales[$k] = (int)$pdo->query("SELECT COUNT(*) FROM $t")->fetchColumn();
}

// Nuevos usuarios últimos 7 días
$nuevosUsuarios = (int)$pdo->query("SELECT COUNT(*) FROM usuarios WHERE fecha_registro >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();

// Distribución estados de ánimo
$moodDist = $pdo->query("SELECT estado_animo, COUNT(*) AS cnt FROM entradas_diario GROUP BY estado_animo ORDER BY estado_animo")->fetchAll();
$moodData = array_fill(1, 5, 0);
foreach ($moodDist as $m) $moodData[(int)$m['estado_animo']] = (int)$m['cnt'];

// Recursos por categoría
$resCat = $pdo->query("SELECT c.nombre, COUNT(r.id) AS cnt FROM categorias c LEFT JOIN recursos r ON r.categoria_id = c.id GROUP BY c.id")->fetchAll();

// Últimos usuarios registrados
$ultimosUsuarios = $pdo->query("SELECT * FROM usuarios ORDER BY fecha_registro DESC LIMIT 6")->fetchAll();

// Entradas diario últimos 14 días
$actividadDiaria = $pdo->query("
    SELECT DATE(fecha_creacion) AS dia, COUNT(*) AS cnt
    FROM entradas_diario
    WHERE fecha_creacion >= DATE_SUB(NOW(), INTERVAL 13 DAY)
    GROUP BY dia ORDER BY dia ASC
")->fetchAll();

$pageTitle  = 'Panel de administración';
$activePage = 'admin-dashboard';
include __DIR__ . '/../../includes/head.php';
?>
<div class="app-layout">
  <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <button id="menu-toggle" style="display:none;background:none;border:none;font-size:1.2rem;"><i class="fa-solid fa-bars"></i></button>
      <span class="topbar-title">Panel de administración</span>
      <div class="topbar-actions">
        <span class="badge" style="background:var(--c-accent-lt);color:var(--c-accent);">
          <i class="fa-solid fa-shield"></i> Admin
        </span>
      </div>
    </div>
    <div class="page-body">

      <?php $flash = getFlash(); if ($flash): ?>
        <div class="alert alert-success"><?= e($flash['msg']) ?></div>
      <?php endif; ?>

      <!-- Stats principales -->
      <div class="stats-grid" style="margin-bottom:28px;">
        <div class="stat-card">
          <div class="stat-icon" style="background:#ede9ff;color:#5b4fcf;"><i class="fa-solid fa-users"></i></div>
          <div class="stat-value"><?= $totales['usuarios'] ?></div>
          <div class="stat-label">Usuarios totales</div>
          <small class="text-muted">+<?= $nuevosUsuarios ?> esta semana</small>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#e8f8f0;color:#27ae60;"><i class="fa-solid fa-book-open"></i></div>
          <div class="stat-value"><?= $totales['recursos'] ?></div>
          <div class="stat-label">Recursos publicados</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#fef9e7;color:#f39c12;"><i class="fa-solid fa-book"></i></div>
          <div class="stat-value"><?= $totales['entradas'] ?></div>
          <div class="stat-label">Entradas de diario</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#eaf4fd;color:#3498db;"><i class="fa-solid fa-star"></i></div>
          <div class="stat-value"><?= $totales['valoraciones'] ?></div>
          <div class="stat-label">Valoraciones</div>
        </div>
      </div>

      <!-- Gráficas -->
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:24px;">
        <div class="card">
          <h3 style="margin-bottom:16px;">Distribución de ánimo</h3>
          <div class="chart-container"><canvas id="adminMoodChart"></canvas></div>
        </div>
        <div class="card">
          <h3 style="margin-bottom:16px;">Recursos por categoría</h3>
          <div class="chart-container"><canvas id="adminResourceChart"></canvas></div>
        </div>
      </div>

      <!-- Últimos usuarios + accesos rápidos -->
      <div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;">
        <div class="card">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
            <h3>Últimos registros</h3>
            <a href="<?= APP_URL ?>/pages/admin/usuarios.php" class="btn btn-ghost btn-sm">Ver todos</a>
          </div>
          <div class="table-wrapper">
            <table>
              <thead>
                <tr>
                  <th>Usuario</th>
                  <th>Email</th>
                  <th>Rol</th>
                  <th>Registro</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($ultimosUsuarios as $u): ?>
                  <tr>
                    <td>
                      <div style="display:flex;align-items:center;gap:8px;">
                        <img src="<?= e(avatarUrl($u['avatar'])) ?>" style="width:28px;height:28px;border-radius:50%;object-fit:cover;">
                        <?= e($u['nombre']) ?>
                      </div>
                    </td>
                    <td class="text-muted"><?= e($u['email']) ?></td>
                    <td>
                      <span class="badge" style="background:<?= $u['rol'] === 'admin' ? 'var(--c-accent-lt)' : 'var(--c-bg)' ?>;
                                                             color:<?= $u['rol'] === 'admin' ? 'var(--c-accent)' : 'var(--c-muted)' ?>;">
                        <?= $u['rol'] ?>
                      </span>
                    </td>
                    <td class="text-muted"><?= timeAgo($u['fecha_registro']) ?></td>
                    <td>
                      <a href="<?= APP_URL ?>/pages/admin/usuarios.php?edit=<?= $u['id'] ?>"
                         class="btn btn-ghost btn-sm"><i class="fa-solid fa-pen"></i></a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Accesos rápidos -->
        <div class="card">
          <h3 style="margin-bottom:16px;">Accesos rápidos</h3>
          <div style="display:flex;flex-direction:column;gap:10px;">
            <a href="<?= APP_URL ?>/pages/admin/recursos.php?action=new" class="btn btn-primary" style="justify-content:center;">
              <i class="fa-solid fa-plus"></i> Nuevo recurso
            </a>
            <a href="<?= APP_URL ?>/pages/admin/categorias.php" class="btn btn-ghost" style="justify-content:center;">
              <i class="fa-solid fa-tags"></i> Gestionar categorías
            </a>
            <a href="<?= APP_URL ?>/pages/admin/usuarios.php" class="btn btn-ghost" style="justify-content:center;">
              <i class="fa-solid fa-users"></i> Gestionar usuarios
            </a>
            <a href="<?= APP_URL ?>/pages/admin/recursos.php" class="btn btn-ghost" style="justify-content:center;">
              <i class="fa-solid fa-book-open"></i> Gestionar recursos
            </a>
          </div>
        </div>
      </div>

    </div>
  </div>
</div>
<script src="<?= APP_URL ?>/public/js/main.js"></script>
<script>
renderAdminCharts(
  <?= json_encode(array_values($moodData)) ?>,
  {
    labels: <?= json_encode(array_column($resCat, 'nombre')) ?>,
    values: <?= json_encode(array_map(fn($r) => (int)$r['cnt'], $resCat)) ?>
  }
);
</script>
</body>
</html>
