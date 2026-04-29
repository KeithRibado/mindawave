<?php
require_once __DIR__ . '/../../config/config.php';
requireLogin();

$pdo    = getDB();
$userId = $_SESSION['user_id'];

// Filtros
$catFilter  = (int)($_GET['cat']  ?? 0);
$tipoFilter = trim($_GET['tipo']  ?? '');
$busqueda   = trim($_GET['q']     ?? '');

$sql    = "SELECT r.*, c.nombre AS cat_nombre, c.color AS cat_color,
                  (SELECT AVG(puntuacion) FROM valoraciones WHERE recurso_id = r.id) AS media,
                  (SELECT COUNT(*) FROM favoritos WHERE recurso_id = r.id AND usuario_id = ?) AS es_fav
           FROM recursos r
           JOIN categorias c ON r.categoria_id = c.id
           WHERE r.publicado = 1";
$params = [$userId];

if ($catFilter) { $sql .= " AND r.categoria_id = ?"; $params[] = $catFilter; }
if ($tipoFilter) { $sql .= " AND r.tipo = ?";       $params[] = $tipoFilter; }
if ($busqueda)  { $sql .= " AND (r.titulo LIKE ? OR r.descripcion LIKE ?)"; $params[] = "%$busqueda%"; $params[] = "%$busqueda%"; }
$sql .= " ORDER BY r.fecha DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$recursos = $stmt->fetchAll();

$categorias = $pdo->query("SELECT * FROM categorias ORDER BY nombre")->fetchAll();

$tiposIconos = ['articulo' => 'fa-newspaper', 'audio' => 'fa-headphones', 'video' => 'fa-play-circle', 'ejercicio' => 'fa-dumbbell'];

$pageTitle  = 'Recursos';
$activePage = 'recursos';
include __DIR__ . '/../../includes/head.php';
?>
<div class="app-layout">
  <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <button id="menu-toggle" style="display:none;background:none;border:none;font-size:1.2rem;"><i class="fa-solid fa-bars"></i></button>
      <span class="topbar-title">Biblioteca de recursos</span>
    </div>
    <div class="page-body">

      <!-- Filtros -->
      <div class="card" style="margin-bottom:24px;">
        <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
          <div style="flex:2;min-width:200px;">
            <label style="font-size:.82rem;font-weight:500;margin-bottom:4px;display:block;">Buscar</label>
            <input type="text" name="q" class="form-control" placeholder="Buscar recursos..."
                   value="<?= e($busqueda) ?>">
          </div>
          <div style="flex:1;min-width:150px;">
            <label style="font-size:.82rem;font-weight:500;margin-bottom:4px;display:block;">Categoría</label>
            <select name="cat" class="form-control">
              <option value="">Todas</option>
              <?php foreach ($categorias as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $catFilter === (int)$c['id'] ? 'selected' : '' ?>>
                  <?= e($c['nombre']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div style="flex:1;min-width:130px;">
            <label style="font-size:.82rem;font-weight:500;margin-bottom:4px;display:block;">Tipo</label>
            <select name="tipo" class="form-control">
              <option value="">Todos</option>
              <?php foreach (['articulo' => 'Artículo','audio' => 'Audio','video' => 'Vídeo','ejercicio' => 'Ejercicio'] as $v => $l): ?>
                <option value="<?= $v ?>" <?= $tipoFilter === $v ? 'selected' : '' ?>><?= $l ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <button type="submit" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-magnifying-glass"></i> Filtrar
          </button>
          <?php if ($catFilter || $tipoFilter || $busqueda): ?>
            <a href="<?= APP_URL ?>/pages/user/recursos.php" class="btn btn-ghost btn-sm">Limpiar</a>
          <?php endif; ?>
        </form>
      </div>

      <!-- Resultados -->
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
        <p class="text-muted"><?= count($recursos) ?> recurso<?= count($recursos) !== 1 ? 's' : '' ?> encontrado<?= count($recursos) !== 1 ? 's' : '' ?></p>
      </div>

      <?php if (empty($recursos)): ?>
        <div class="card" style="text-align:center;padding:60px 20px;">
          <i class="fa-solid fa-magnifying-glass" style="font-size:2.5rem;opacity:.2;display:block;margin-bottom:12px;"></i>
          <h3>Sin resultados</h3>
          <p class="text-muted mt-1">Prueba con otros filtros o términos de búsqueda.</p>
        </div>
      <?php else: ?>
        <div class="resource-grid">
          <?php foreach ($recursos as $r):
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
                <p class="rc-desc"><?= e(truncate($r['descripcion'], 110)) ?></p>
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
                      <button type="submit" class="btn btn-ghost btn-sm" title="Favorito"
                              style="color:<?= $r['es_fav'] ? 'var(--c-red)' : 'var(--c-muted)' ?>;">
                        <i class="fa-<?= $r['es_fav'] ? 'solid' : 'regular' ?> fa-heart"></i>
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
