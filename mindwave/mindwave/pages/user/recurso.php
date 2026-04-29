<?php
require_once __DIR__ . '/../../config/config.php';
requireLogin();

$pdo    = getDB();
$userId = $_SESSION['user_id'];
$id     = (int)($_GET['id'] ?? 0);

if (!$id) redirect(APP_URL . '/pages/user/recursos.php');

$stmt = $pdo->prepare("SELECT r.*, c.nombre AS cat_nombre, c.color AS cat_color,
                               u.nombre AS autor_nombre
                        FROM recursos r
                        JOIN categorias c ON r.categoria_id = c.id
                        JOIN usuarios u   ON r.autor_id = u.id
                        WHERE r.id = ? AND r.publicado = 1");
$stmt->execute([$id]);
$recurso = $stmt->fetch();
if (!$recurso) redirect(APP_URL . '/pages/user/recursos.php');

// Favorito
$esFav = $pdo->prepare("SELECT id FROM favoritos WHERE usuario_id = ? AND recurso_id = ?");
$esFav->execute([$userId, $id]);
$esFav = (bool)$esFav->fetch();

// Valoración del usuario
$miVal = $pdo->prepare("SELECT puntuacion FROM valoraciones WHERE usuario_id = ? AND recurso_id = ?");
$miVal->execute([$userId, $id]);
$miVal = $miVal->fetchColumn();

// Guardar valoración
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['puntuacion'])) {
    $pun = (int)$_POST['puntuacion'];
    if ($pun >= 1 && $pun <= 5) {
        $s = $pdo->prepare("INSERT INTO valoraciones (usuario_id, recurso_id, puntuacion) VALUES (?,?,?)
                             ON DUPLICATE KEY UPDATE puntuacion = VALUES(puntuacion)");
        $s->execute([$userId, $id, $pun]);
        redirect(APP_URL . '/pages/user/recurso.php?id=' . $id);
    }
}

// Media valoraciones
$media = $pdo->prepare("SELECT AVG(puntuacion), COUNT(*) FROM valoraciones WHERE recurso_id = ?");
$media->execute([$id]);
[$mediaVal, $totalVal] = $media->fetch(PDO::FETCH_NUM);
$mediaVal = $mediaVal ? round((float)$mediaVal, 1) : null;

$tiposIconos = ['articulo' => 'fa-newspaper', 'audio' => 'fa-headphones', 'video' => 'fa-play-circle', 'ejercicio' => 'fa-dumbbell'];

$pageTitle  = $recurso['titulo'];
$activePage = 'recursos';
include __DIR__ . '/../../includes/head.php';
?>
<div class="app-layout">
  <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <button id="menu-toggle" style="display:none;background:none;border:none;font-size:1.2rem;"><i class="fa-solid fa-bars"></i></button>
      <span class="topbar-title">Recurso</span>
      <div class="topbar-actions">
        <a href="<?= APP_URL ?>/pages/user/recursos.php" class="btn btn-ghost btn-sm">
          <i class="fa-solid fa-arrow-left"></i> Volver
        </a>
      </div>
    </div>
    <div class="page-body" style="max-width:760px;">

      <!-- Cabecera recurso -->
      <div class="card" style="margin-bottom:20px;">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;">
          <div>
            <div style="display:flex;gap:8px;margin-bottom:10px;flex-wrap:wrap;">
              <span class="badge" style="background:<?= e($recurso['cat_color']) ?>22;color:<?= e($recurso['cat_color']) ?>;">
                <?= e($recurso['cat_nombre']) ?>
              </span>
              <span class="badge" style="background:var(--c-bg);color:var(--c-muted);">
                <i class="fa-solid <?= $tiposIconos[$recurso['tipo']] ?? 'fa-file' ?>"></i>
                <?= ucfirst(e($recurso['tipo'])) ?>
              </span>
            </div>
            <h1 style="font-size:1.6rem;margin-bottom:8px;"><?= e($recurso['titulo']) ?></h1>
            <p class="text-muted" style="font-size:.85rem;">
              Por <?= e($recurso['autor_nombre']) ?> · <?= timeAgo($recurso['fecha']) ?>
            </p>
          </div>

          <!-- Favorito toggle -->
          <form method="POST" action="<?= APP_URL ?>/pages/user/toggle-fav.php">
            <input type="hidden" name="recurso_id" value="<?= $id ?>">
            <input type="hidden" name="redirect" value="<?= e($_SERVER['REQUEST_URI']) ?>">
            <button type="submit" class="btn <?= $esFav ? 'btn-danger' : 'btn-ghost' ?>" style="gap:6px;">
              <i class="fa-<?= $esFav ? 'solid' : 'regular' ?> fa-heart"></i>
              <?= $esFav ? 'En favoritos' : 'Guardar' ?>
            </button>
          </form>
        </div>
      </div>

      <!-- Contenido -->
      <div class="card" style="margin-bottom:20px;">
        <p style="font-size:1rem;line-height:1.8;color:var(--c-text);"><?= nl2br(e($recurso['descripcion'])) ?></p>

        <?php if ($recurso['url']): ?>
          <div style="margin-top:20px;padding-top:20px;border-top:1px solid var(--c-border);">
            <a href="<?= e($recurso['url']) ?>" target="_blank" rel="noopener"
               class="btn btn-primary">
              <i class="fa-solid fa-arrow-up-right-from-square"></i>
              <?= $recurso['tipo'] === 'video' ? 'Ver vídeo' : ($recurso['tipo'] === 'audio' ? 'Escuchar audio' : 'Abrir recurso') ?>
            </a>
          </div>
        <?php endif; ?>
      </div>

      <!-- Valoración -->
      <div class="card">
        <h3 style="margin-bottom:14px;"><i class="fa-solid fa-star" style="color:var(--c-amber);"></i> Valoración</h3>
        <?php if ($mediaVal): ?>
          <p class="text-muted" style="margin-bottom:14px;">
            Media: <strong style="color:var(--c-text);"><?= $mediaVal ?>/5</strong>
            (<?= $totalVal ?> valoración<?= $totalVal != 1 ? 'es' : '' ?>)
          </p>
        <?php endif; ?>

        <form method="POST" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
          <span class="text-muted" style="font-size:.9rem;">Tu valoración:</span>
          <?php for ($i = 1; $i <= 5; $i++): ?>
            <button type="submit" name="puntuacion" value="<?= $i ?>"
                    class="btn btn-ghost btn-sm"
                    style="padding:6px 12px;color:<?= ($miVal && $i <= (int)$miVal) ? 'var(--c-amber)' : 'var(--c-muted)' ?>;">
              <i class="fa-<?= ($miVal && $i <= (int)$miVal) ? 'solid' : 'regular' ?> fa-star"></i>
            </button>
          <?php endfor; ?>
          <?php if ($miVal): ?>
            <span style="font-size:.82rem;color:var(--c-muted);">Tu voto: <?= $miVal ?>/5</span>
          <?php endif; ?>
        </form>
      </div>

    </div>
  </div>
</div>
<script src="<?= APP_URL ?>/public/js/main.js"></script>
</body>
</html>
