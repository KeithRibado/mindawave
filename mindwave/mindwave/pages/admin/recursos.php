<?php
require_once __DIR__ . '/../../config/config.php';
requireAdmin();

$pdo   = getDB();
$error = '';

$categorias = $pdo->query("SELECT * FROM categorias ORDER BY nombre")->fetchAll();

// Nuevo / editar recurso
$editRecurso = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM recursos WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editRecurso = $stmt->fetch();
}
$showForm = isset($_GET['action']) && $_GET['action'] === 'new' || $editRecurso;

// Guardar recurso
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    if ($_POST['action'] === 'save') {
        $id          = (int)($_POST['id'] ?? 0);
        $titulo      = trim($_POST['titulo']      ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $tipo        = $_POST['tipo']        ?? 'articulo';
        $url         = trim($_POST['url']    ?? '') ?: null;
        $cat         = (int)($_POST['categoria_id'] ?? 0);
        $publicado   = isset($_POST['publicado']) ? 1 : 0;

        if (!$titulo || !$descripcion || !$cat) {
            $error = 'Título, descripción y categoría son obligatorios.';
        } else {
            if ($id) {
                $pdo->prepare("UPDATE recursos SET titulo=?, descripcion=?, tipo=?, url=?, categoria_id=?, publicado=? WHERE id=?")
                    ->execute([$titulo, $descripcion, $tipo, $url, $cat, $publicado, $id]);
                setFlash('success', 'Recurso actualizado.');
            } else {
                $pdo->prepare("INSERT INTO recursos (titulo, descripcion, tipo, url, categoria_id, autor_id, publicado) VALUES (?,?,?,?,?,?,?)")
                    ->execute([$titulo, $descripcion, $tipo, $url, $cat, $_SESSION['user_id'], $publicado]);
                setFlash('success', 'Recurso creado correctamente.');
            }
            redirect(APP_URL . '/pages/admin/recursos.php');
        }
    }

    if ($_POST['action'] === 'delete') {
        $pdo->prepare("DELETE FROM recursos WHERE id = ?")->execute([(int)$_POST['id']]);
        setFlash('success', 'Recurso eliminado.');
        redirect(APP_URL . '/pages/admin/recursos.php');
    }

    if ($_POST['action'] === 'toggle') {
        $r = $pdo->prepare("SELECT publicado FROM recursos WHERE id = ?");
        $r->execute([(int)$_POST['id']]);
        $pub = (int)$r->fetchColumn();
        $pdo->prepare("UPDATE recursos SET publicado = ? WHERE id = ?")->execute([($pub ? 0 : 1), (int)$_POST['id']]);
        redirect(APP_URL . '/pages/admin/recursos.php');
    }
}

$recursos = $pdo->query("SELECT r.*, c.nombre AS cat_nombre,
                                 (SELECT COUNT(*) FROM valoraciones WHERE recurso_id = r.id) AS n_val,
                                 (SELECT AVG(puntuacion) FROM valoraciones WHERE recurso_id = r.id) AS media_val
                          FROM recursos r
                          JOIN categorias c ON r.categoria_id = c.id
                          ORDER BY r.fecha DESC")->fetchAll();

$tiposIconos = ['articulo' => 'fa-newspaper', 'audio' => 'fa-headphones', 'video' => 'fa-play-circle', 'ejercicio' => 'fa-dumbbell'];

$pageTitle  = 'Gestión de recursos';
$activePage = 'admin-recursos';
include __DIR__ . '/../../includes/head.php';
?>
<div class="app-layout">
  <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <button id="menu-toggle" style="display:none;background:none;border:none;font-size:1.2rem;"><i class="fa-solid fa-bars"></i></button>
      <span class="topbar-title">Gestión de recursos</span>
      <div class="topbar-actions">
        <a href="?action=new" class="btn btn-primary btn-sm">
          <i class="fa-solid fa-plus"></i> Nuevo recurso
        </a>
      </div>
    </div>
    <div class="page-body">

      <?php $flash = getFlash(); if ($flash): ?>
        <div class="alert alert-success"><?= e($flash['msg']) ?></div>
      <?php endif; ?>
      <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

      <?php if ($showForm): ?>
        <div class="card" style="margin-bottom:24px;max-width:680px;">
          <h3 style="margin-bottom:18px;">
            <i class="fa-solid fa-<?= $editRecurso ? 'pen' : 'plus' ?>" style="color:var(--c-accent);"></i>
            <?= $editRecurso ? 'Editar recurso' : 'Nuevo recurso' ?>
          </h3>
          <form method="POST">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= $editRecurso['id'] ?? '' ?>">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
              <div class="form-group" style="grid-column:1/-1;">
                <label>Título *</label>
                <input type="text" name="titulo" class="form-control" required
                       value="<?= e($editRecurso['titulo'] ?? '') ?>">
              </div>
              <div class="form-group">
                <label>Categoría *</label>
                <select name="categoria_id" class="form-control" required>
                  <option value="">Seleccionar...</option>
                  <?php foreach ($categorias as $c): ?>
                    <option value="<?= $c['id'] ?>"
                      <?= ($editRecurso['categoria_id'] ?? '') == $c['id'] ? 'selected' : '' ?>>
                      <?= e($c['nombre']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label>Tipo</label>
                <select name="tipo" class="form-control">
                  <?php foreach (['articulo' => 'Artículo','audio' => 'Audio','video' => 'Vídeo','ejercicio' => 'Ejercicio'] as $v => $l): ?>
                    <option value="<?= $v ?>" <?= ($editRecurso['tipo'] ?? 'articulo') === $v ? 'selected' : '' ?>><?= $l ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group" style="grid-column:1/-1;">
                <label>Descripción *</label>
                <textarea name="descripcion" class="form-control" rows="5" required
                          data-maxlength="1000"><?= e($editRecurso['descripcion'] ?? '') ?></textarea>
              </div>
              <div class="form-group" style="grid-column:1/-1;">
                <label>URL externa (opcional)</label>
                <input type="url" name="url" class="form-control"
                       placeholder="https://..."
                       value="<?= e($editRecurso['url'] ?? '') ?>">
              </div>
              <div class="form-group" style="display:flex;align-items:center;gap:8px;">
                <input type="checkbox" name="publicado" id="pub" value="1"
                       <?= ($editRecurso['publicado'] ?? 1) ? 'checked' : '' ?>>
                <label for="pub" style="margin:0;">Publicado</label>
              </div>
            </div>
            <div style="display:flex;gap:10px;margin-top:8px;">
              <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-floppy-disk"></i> Guardar
              </button>
              <a href="<?= APP_URL ?>/pages/admin/recursos.php" class="btn btn-ghost">Cancelar</a>
            </div>
          </form>
        </div>
      <?php endif; ?>

      <!-- Tabla -->
      <div class="card">
        <div class="table-wrapper">
          <table>
            <thead>
              <tr>
                <th>Título</th>
                <th>Categoría</th>
                <th>Tipo</th>
                <th>Valoración</th>
                <th>Estado</th>
                <th>Fecha</th>
                <th>Acciones</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recursos as $r): ?>
                <tr>
                  <td style="font-weight:500;max-width:220px;"><?= e(truncate($r['titulo'], 50)) ?></td>
                  <td class="text-muted"><?= e($r['cat_nombre']) ?></td>
                  <td>
                    <i class="fa-solid <?= $tiposIconos[$r['tipo']] ?? 'fa-file' ?>"></i>
                    <?= ucfirst($r['tipo']) ?>
                  </td>
                  <td>
                    <?php if ($r['n_val'] > 0): ?>
                      <span style="color:var(--c-amber);">★</span>
                      <?= round((float)$r['media_val'], 1) ?>
                      <small class="text-muted">(<?= $r['n_val'] ?>)</small>
                    <?php else: ?>
                      <span class="text-muted">—</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <form method="POST" style="display:inline;">
                      <input type="hidden" name="action" value="toggle">
                      <input type="hidden" name="id" value="<?= $r['id'] ?>">
                      <button type="submit" class="badge" style="border:none;cursor:pointer;
                              background:<?= $r['publicado'] ? '#e8f8f0' : '#fdecea' ?>;
                              color:<?= $r['publicado'] ? 'var(--c-green)' : 'var(--c-red)' ?>;">
                        <?= $r['publicado'] ? 'Publicado' : 'Oculto' ?>
                      </button>
                    </form>
                  </td>
                  <td class="text-muted"><?= date('d/m/Y', strtotime($r['fecha'])) ?></td>
                  <td>
                    <div style="display:flex;gap:4px;">
                      <a href="?edit=<?= $r['id'] ?>" class="btn btn-ghost btn-sm">
                        <i class="fa-solid fa-pen"></i>
                      </a>
                      <form method="POST" style="display:inline;">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $r['id'] ?>">
                        <button type="submit" class="btn btn-ghost btn-sm"
                                data-confirm="¿Eliminar «<?= e($r['titulo']) ?>»?"
                                style="color:var(--c-red);">
                          <i class="fa-solid fa-trash"></i>
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </div>
</div>
<script src="<?= APP_URL ?>/public/js/main.js"></script>
</body>
</html>
