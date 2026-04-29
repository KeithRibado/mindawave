<?php
require_once __DIR__ . '/../../config/config.php';
requireAdmin();

$pdo   = getDB();
$error = '';

$editCat = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM categorias WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editCat = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    if ($_POST['action'] === 'save') {
        $id     = (int)($_POST['id'] ?? 0);
        $nombre = trim($_POST['nombre'] ?? '');
        $color  = trim($_POST['color']  ?? '#6c63ff');
        $icono  = trim($_POST['icono']  ?? 'fa-heart');

        if (!$nombre) {
            $error = 'El nombre es obligatorio.';
        } else {
            if ($id) {
                $pdo->prepare("UPDATE categorias SET nombre=?, color=?, icono=? WHERE id=?")
                    ->execute([$nombre, $color, $icono, $id]);
                setFlash('success', 'Categoría actualizada.');
            } else {
                $pdo->prepare("INSERT INTO categorias (nombre, color, icono) VALUES (?,?,?)")
                    ->execute([$nombre, $color, $icono]);
                setFlash('success', 'Categoría creada.');
            }
            redirect(APP_URL . '/pages/admin/categorias.php');
        }
    }

    if ($_POST['action'] === 'delete') {
        $id = (int)$_POST['id'];
        // Comprobar si tiene recursos asociados
        $check = $pdo->prepare("SELECT COUNT(*) FROM recursos WHERE categoria_id = ?");
        $check->execute([$id]);
        if ((int)$check->fetchColumn() > 0) {
            setFlash('error', 'No se puede eliminar: tiene recursos asociados.');
        } else {
            $pdo->prepare("DELETE FROM categorias WHERE id = ?")->execute([$id]);
            setFlash('success', 'Categoría eliminada.');
        }
        redirect(APP_URL . '/pages/admin/categorias.php');
    }
}

$categorias = $pdo->query("
    SELECT c.*, COUNT(r.id) AS n_recursos
    FROM categorias c
    LEFT JOIN recursos r ON r.categoria_id = c.id
    GROUP BY c.id ORDER BY c.nombre
")->fetchAll();

$iconosDisponibles = ['fa-wind','fa-cloud-rain','fa-leaf','fa-star','fa-heart','fa-moon','fa-brain','fa-smile','fa-fire','fa-bolt','fa-sun','fa-hands-holding-heart'];

$pageTitle  = 'Categorías';
$activePage = 'admin-categorias';
include __DIR__ . '/../../includes/head.php';
?>
<div class="app-layout">
  <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <button id="menu-toggle" style="display:none;background:none;border:none;font-size:1.2rem;"><i class="fa-solid fa-bars"></i></button>
      <span class="topbar-title">Gestión de categorías</span>
      <div class="topbar-actions">
        <a href="?new=1" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Nueva categoría</a>
      </div>
    </div>
    <div class="page-body">

      <?php $flash = getFlash(); if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>"><?= e($flash['msg']) ?></div>
      <?php endif; ?>
      <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

      <div style="display:grid;grid-template-columns:1fr 1.6fr;gap:24px;align-items:start;">

        <!-- Formulario -->
        <div class="card">
          <h3 style="margin-bottom:16px;">
            <?= $editCat ? 'Editar categoría' : 'Nueva categoría' ?>
          </h3>
          <form method="POST">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= $editCat['id'] ?? '' ?>">
            <div class="form-group">
              <label>Nombre *</label>
              <input type="text" name="nombre" class="form-control" required
                     value="<?= e($editCat['nombre'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label>Color</label>
              <div style="display:flex;gap:8px;align-items:center;">
                <input type="color" name="color" class="form-control" style="width:52px;height:42px;padding:4px;"
                       value="<?= e($editCat['color'] ?? '#6c63ff') ?>">
                <span class="text-muted" style="font-size:.85rem;">Color del badge</span>
              </div>
            </div>
            <div class="form-group">
              <label>Icono (Font Awesome)</label>
              <select name="icono" class="form-control">
                <?php foreach ($iconosDisponibles as $ico): ?>
                  <option value="<?= $ico ?>" <?= ($editCat['icono'] ?? '') === $ico ? 'selected' : '' ?>>
                    <?= $ico ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div style="display:flex;gap:8px;">
              <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-floppy-disk"></i> Guardar
              </button>
              <?php if ($editCat): ?>
                <a href="?" class="btn btn-ghost">Cancelar</a>
              <?php endif; ?>
            </div>
          </form>
        </div>

        <!-- Listado -->
        <div class="card">
          <h3 style="margin-bottom:16px;">Categorías actuales</h3>
          <div style="display:flex;flex-direction:column;gap:8px;">
            <?php foreach ($categorias as $c): ?>
              <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 14px;
                          border-radius:var(--radius-sm);border:1px solid var(--c-border);background:var(--c-bg);">
                <div style="display:flex;align-items:center;gap:12px;">
                  <div style="width:36px;height:36px;border-radius:8px;background:<?= e($c['color']) ?>22;
                               display:flex;align-items:center;justify-content:center;color:<?= e($c['color']) ?>;">
                    <i class="fa-solid <?= e($c['icono']) ?>"></i>
                  </div>
                  <div>
                    <div style="font-weight:500;"><?= e($c['nombre']) ?></div>
                    <div class="text-muted"><?= $c['n_recursos'] ?> recurso<?= $c['n_recursos'] != 1 ? 's' : '' ?></div>
                  </div>
                </div>
                <div style="display:flex;gap:4px;">
                  <a href="?edit=<?= $c['id'] ?>" class="btn btn-ghost btn-sm">
                    <i class="fa-solid fa-pen"></i>
                  </a>
                  <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $c['id'] ?>">
                    <button type="submit" class="btn btn-ghost btn-sm"
                            data-confirm="¿Eliminar la categoría «<?= e($c['nombre']) ?>»?"
                            style="color:var(--c-red);">
                      <i class="fa-solid fa-trash"></i>
                    </button>
                  </form>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

      </div>
    </div>
  </div>
</div>
<script src="<?= APP_URL ?>/public/js/main.js"></script>
</body>
</html>
