<?php
require_once __DIR__ . '/../../config/config.php';
requireAdmin();

$pdo   = getDB();
$error = '';

// Editar usuario
$editUser = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editUser = $stmt->fetch();
}

// Guardar edición
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'edit') {
        $id     = (int)$_POST['id'];
        $nombre = trim($_POST['nombre'] ?? '');
        $email  = trim($_POST['email']  ?? '');
        $rol    = in_array($_POST['rol'], ['user','admin']) ? $_POST['rol'] : 'user';
        $activo = isset($_POST['activo']) ? 1 : 0;

        if (!$nombre || !$email) {
            $error = 'Nombre y email son obligatorios.';
        } else {
            // Evitar cambiar propio rol si es el único admin
            $pdo->prepare("UPDATE usuarios SET nombre=?, email=?, rol=?, activo=? WHERE id=?")
                ->execute([$nombre, $email, $rol, $activo, $id]);

            // Cambiar contraseña si se envía
            if (!empty($_POST['new_pass']) && strlen($_POST['new_pass']) >= 6) {
                $pdo->prepare("UPDATE usuarios SET password=? WHERE id=?")
                    ->execute([password_hash($_POST['new_pass'], PASSWORD_BCRYPT), $id]);
            }
            setFlash('success', 'Usuario actualizado correctamente.');
            redirect(APP_URL . '/pages/admin/usuarios.php');
        }
    }

    if ($_POST['action'] === 'delete') {
        $id = (int)$_POST['id'];
        if ($id === (int)$_SESSION['user_id']) {
            setFlash('error', 'No puedes eliminar tu propia cuenta.');
        } else {
            $pdo->prepare("DELETE FROM usuarios WHERE id = ?")->execute([$id]);
            setFlash('success', 'Usuario eliminado.');
        }
        redirect(APP_URL . '/pages/admin/usuarios.php');
    }
}

// Búsqueda
$q    = trim($_GET['q'] ?? '');
$sql  = "SELECT u.*, (SELECT COUNT(*) FROM entradas_diario WHERE usuario_id = u.id) AS n_entradas FROM usuarios u";
$params = [];
if ($q) { $sql .= " WHERE u.nombre LIKE ? OR u.email LIKE ?"; $params = ["%$q%", "%$q%"]; }
$sql .= " ORDER BY u.fecha_registro DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$usuarios = $stmt->fetchAll();

$pageTitle  = 'Gestión de usuarios';
$activePage = 'admin-usuarios';
include __DIR__ . '/../../includes/head.php';
?>
<div class="app-layout">
  <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <button id="menu-toggle" style="display:none;background:none;border:none;font-size:1.2rem;"><i class="fa-solid fa-bars"></i></button>
      <span class="topbar-title">Gestión de usuarios</span>
    </div>
    <div class="page-body">

      <?php $flash = getFlash(); if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>"><?= e($flash['msg']) ?></div>
      <?php endif; ?>
      <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

      <?php if ($editUser): ?>
        <!-- Formulario edición -->
        <div class="card" style="max-width:560px;margin-bottom:24px;">
          <h3 style="margin-bottom:16px;"><i class="fa-solid fa-user-pen" style="color:var(--c-accent);"></i> Editar usuario</h3>
          <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" value="<?= $editUser['id'] ?>">
            <div class="form-group">
              <label>Nombre</label>
              <input type="text" name="nombre" class="form-control" value="<?= e($editUser['nombre']) ?>" required>
            </div>
            <div class="form-group">
              <label>Email</label>
              <input type="email" name="email" class="form-control" value="<?= e($editUser['email']) ?>" required>
            </div>
            <div class="form-group">
              <label>Rol</label>
              <select name="rol" class="form-control">
                <option value="user"  <?= $editUser['rol'] === 'user'  ? 'selected' : '' ?>>Usuario</option>
                <option value="admin" <?= $editUser['rol'] === 'admin' ? 'selected' : '' ?>>Administrador</option>
              </select>
            </div>
            <div class="form-group">
              <label>Nueva contraseña (dejar vacío para no cambiar)</label>
              <input type="password" name="new_pass" class="form-control" placeholder="Mínimo 6 caracteres">
            </div>
            <div class="form-group" style="display:flex;align-items:center;gap:10px;">
              <input type="checkbox" name="activo" id="activo" value="1" <?= $editUser['activo'] ? 'checked' : '' ?>>
              <label for="activo" style="margin:0;">Cuenta activa</label>
            </div>
            <div style="display:flex;gap:10px;">
              <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-floppy-disk"></i> Guardar
              </button>
              <a href="<?= APP_URL ?>/pages/admin/usuarios.php" class="btn btn-ghost">Cancelar</a>
            </div>
          </form>
        </div>
      <?php endif; ?>

      <!-- Buscador -->
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;gap:12px;flex-wrap:wrap;">
        <form method="GET" style="display:flex;gap:8px;">
          <input type="text" name="q" class="form-control" placeholder="Buscar usuario..."
                 value="<?= e($q) ?>" style="width:260px;">
          <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-magnifying-glass"></i></button>
          <?php if ($q): ?><a href="?" class="btn btn-ghost btn-sm">Limpiar</a><?php endif; ?>
        </form>
        <span class="text-muted"><?= count($usuarios) ?> usuario<?= count($usuarios) !== 1 ? 's' : '' ?></span>
      </div>

      <!-- Tabla -->
      <div class="card">
        <div class="table-wrapper">
          <table>
            <thead>
              <tr>
                <th>Usuario</th>
                <th>Email</th>
                <th>Rol</th>
                <th>Estado</th>
                <th>Entradas</th>
                <th>Registro</th>
                <th>Acciones</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($usuarios as $u): ?>
                <tr>
                  <td>
                    <div style="display:flex;align-items:center;gap:8px;">
                      <img src="<?= e(avatarUrl($u['avatar'])) ?>"
                           style="width:32px;height:32px;border-radius:50%;object-fit:cover;border:2px solid var(--c-border);">
                      <span style="font-weight:500;"><?= e($u['nombre']) ?></span>
                    </div>
                  </td>
                  <td class="text-muted"><?= e($u['email']) ?></td>
                  <td>
                    <span class="badge" style="background:<?= $u['rol'] === 'admin' ? 'var(--c-accent-lt)' : '#f5f5f5' ?>;
                                                           color:<?= $u['rol'] === 'admin' ? 'var(--c-accent)' : 'var(--c-muted)' ?>;">
                      <?= $u['rol'] ?>
                    </span>
                  </td>
                  <td>
                    <span class="badge" style="background:<?= $u['activo'] ? '#e8f8f0' : '#fdecea' ?>;
                                                           color:<?= $u['activo'] ? 'var(--c-green)' : 'var(--c-red)' ?>;">
                      <?= $u['activo'] ? 'Activo' : 'Inactivo' ?>
                    </span>
                  </td>
                  <td><?= (int)$u['n_entradas'] ?></td>
                  <td class="text-muted"><?= date('d/m/Y', strtotime($u['fecha_registro'])) ?></td>
                  <td>
                    <div style="display:flex;gap:4px;">
                      <a href="?edit=<?= $u['id'] ?>" class="btn btn-ghost btn-sm" title="Editar">
                        <i class="fa-solid fa-pen"></i>
                      </a>
                      <?php if ($u['id'] !== (int)$_SESSION['user_id']): ?>
                        <form method="POST" style="display:inline;">
                          <input type="hidden" name="action" value="delete">
                          <input type="hidden" name="id" value="<?= $u['id'] ?>">
                          <button type="submit" class="btn btn-ghost btn-sm" title="Eliminar"
                                  data-confirm="¿Eliminar a <?= e($u['nombre']) ?>? Esta acción no se puede deshacer."
                                  style="color:var(--c-red);">
                            <i class="fa-solid fa-trash"></i>
                          </button>
                        </form>
                      <?php endif; ?>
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
