<?php
require_once __DIR__ . '/../../config/config.php';
requireLogin();

$pdo    = getDB();
$userId = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT r.*, c.nombre AS cat_nombre, c.color AS cat_color,
           (SELECT AVG(puntuacion) FROM valoraciones WHERE recurso_id = r.id) AS media,
           f.fecha AS fav_fecha
    FROM favoritos f
    JOIN recursos r    ON r.id = f.recurso_id
    JOIN categorias c  ON c.id = r.categoria_id
    WHERE f.usuario_id = ? AND r.publicado = 1
    ORDER BY f.fecha DESC
");
$stmt->execute([$userId]);
$favoritos = $stmt->fetchAll();

$tiposIconos = ['articulo' => 'fa-newspaper', 'audio' => 'fa-headphones', 'video' => 'fa-play-circle', 'ejercicio' => 'fa-dumbbell'];

$pageTitle  = 'Mis favoritos';
$activePage = 'favoritos';
include __DIR__ . '/../../includes/head.php';
?>
<div class="app-layout">
  <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <button id="menu-toggle" style="display:none;background:none;border:none;font-size:1.2rem;"><i class="fa-solid fa-bars"></i></button>
      <span class="topbar-title">Mis favoritos</span>
    </div>
    <div class="page-body">

      <?php if (empty($favoritos)): ?>
        <div class="card" style="text-align:center;padding:70px 20px;">
          <i class="fa-regular fa-heart" style="font-size:3rem;opacity:.2;display:block;margin-bottom:14px;"></i>
          <h3>Aún no tienes favoritos</h3>
          <p class="text-muted mt-1">Guarda los recursos que más te ayuden para tenerlos siempre a mano.</p>
          <a href="<?= APP_URL ?>/pages/user/recursos.php" class="btn btn-primary" style="margin-top:20px;">
            <i class="fa-solid fa-compass"></i> Explorar recursos
          </a>
        </div>
      <?php else: ?>
        <p class="text-muted" style="margin-bottom:18px;"><?= count($favoritos) ?> recurso<?= count($favoritos) !== 1 ? 's' : '' ?> guardado<?= count($favoritos) !== 1 ? 's' : '' ?></p>
        <div class="resource-grid">
          <?php foreach ($favoritos as $r):
            $iconoCls = $tiposIconos[$r['tipo']] ?? 'fa-file';
            $media    = $r['media'] ? round((float)$r['media'], 1) : null;
          ?>
            <div class="resource-card">
              <div class="rc-header">
                <div class="rc-type" style="color:<?= e($r['cat_color']) ?>;">
                  <i class="fa-solid <?= $iconoCls ?>"></i>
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
                  <div style="display:flex;align-items:center;gap:8px;">
                    <?php if ($media): ?>
                      <span style="font-size:.8rem;color:var(--c-amber);">
                        <i class="fa-solid fa-star"></i> <?= $media ?>
                      </span>
                    <?php endif; ?>
                    <form method="POST" action="<?= APP_URL ?>/pages/user/toggle-fav.php">
                      <input type="hidden" name="recurso_id" value="<?= $r['id'] ?>">
                      <input type="hidden" name="redirect" value="<?= e($_SERVER['REQUEST_URI']) ?>">
                      <button type="submit" class="btn btn-ghost btn-sm" title="Quitar de favoritos"
                              style="color:var(--c-red);">
                        <i class="fa-solid fa-heart-crack"></i>
                      </button>
                    </form>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    </div>
  </div>
</div>
<script src="<?= APP_URL ?>/public/js/main.js"></script>
</body>
</html>
