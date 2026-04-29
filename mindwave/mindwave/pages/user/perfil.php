<?php
require_once __DIR__ . '/../../config/config.php';
requireLogin();

$pdo    = getDB();
$userId = $_SESSION['user_id'];
$user   = getCurrentUser();
$error  = '';

// Actualizar perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    if ($_POST['action'] === 'perfil') {
        $nombre = trim($_POST['nombre'] ?? '');
        $bio    = trim($_POST['bio']    ?? '');
        if (!$nombre) {
            $error = 'El nombre no puede estar vacío.';
        } else {
            // Avatar upload
            $avatar = $user['avatar'];
            if (!empty($_FILES['avatar']['name'])) {
                $ext     = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                if (!in_array($ext, $allowed)) {
                    $error = 'Formato de imagen no permitido.';
                } elseif ($_FILES['avatar']['size'] > 2 * 1024 * 1024) {
                    $error = 'La imagen no puede superar 2 MB.';
                } else {
                    $newName = 'avatar_' . $userId . '_' . time() . '.' . $ext;
                    $dest    = __DIR__ . '/../../uploads/avatars/' . $newName;
                    if (move_uploaded_file($_FILES['avatar']['tmp_name'], $dest)) {
                        // Borrar avatar anterior
                        if ($avatar && file_exists(__DIR__ . '/../../uploads/avatars/' . $avatar)) {
                            unlink(__DIR__ . '/../../uploads/avatars/' . $avatar);
                        }
                        $avatar = $newName;
                    }
                }
            }
            if (!$error) {
                $pdo->prepare("UPDATE usuarios SET nombre = ?, bio = ?, avatar = ? WHERE id = ?")
                    ->execute([$nombre, $bio, $avatar, $userId]);
                $_SESSION['user_nombre'] = $nombre;
                $_SESSION['user_avatar'] = $avatar;
                setFlash('success', 'Perfil actualizado correctamente.');
                redirect(APP_URL . '/pages/user/perfil.php');
            }
        }
    }

    if ($_POST['action'] === 'password') {
        $actual  = $_POST['actual']   ?? '';
        $nueva   = $_POST['nueva']    ?? '';
        $confirm = $_POST['confirm2'] ?? '';
        if (!password_verify($actual, $user['password'])) {
            $error = 'La contraseña actual no es correcta.';
        } elseif (strlen($nueva) < 6) {
            $error = 'La nueva contraseña debe tener al menos 6 caracteres.';
        } elseif ($nueva !== $confirm) {
            $error = 'Las contraseñas nuevas no coinciden.';
        } else {
            $hash = password_hash($nueva, PASSWORD_BCRYPT);
            $pdo->prepare("UPDATE usuarios SET password = ? WHERE id = ?")->execute([$hash, $userId]);
            setFlash('success', 'Contraseña cambiada correctamente.');
            redirect(APP_URL . '/pages/user/perfil.php');
        }
    }
}

// Estadísticas del perfil
$stats = [];
$stats['entradas'] = (int)$pdo->prepare("SELECT COUNT(*) FROM entradas_diario WHERE usuario_id = ?")->execute([$userId]) ? $pdo->query("SELECT COUNT(*) FROM entradas_diario WHERE usuario_id = $userId")->fetchColumn() : 0;

$s = $pdo->prepare("SELECT COUNT(*) FROM entradas_diario WHERE usuario_id = ?"); $s->execute([$userId]); $stats['entradas'] = (int)$s->fetchColumn();
$s = $pdo->prepare("SELECT COUNT(*) FROM favoritos WHERE usuario_id = ?");       $s->execute([$userId]); $stats['favoritos'] = (int)$s->fetchColumn();
$s = $pdo->prepare("SELECT COUNT(*) FROM valoraciones WHERE usuario_id = ?");    $s->execute([$userId]); $stats['valoraciones'] = (int)$s->fetchColumn();
$s = $pdo->prepare("SELECT AVG(estado_animo) FROM entradas_diario WHERE usuario_id = ?"); $s->execute([$userId]); $stats['media_animo'] = round((float)$s->fetchColumn(), 1);

$flash      = getFlash();
$pageTitle  = 'Mi perfil';
$activePage = 'perfil';
include __DIR__ . '/../../includes/head.php';
?>
<div class="app-layout">
  <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <button id="menu-toggle" style="display:none;background:none;border:none;font-size:1.2rem;"><i class="fa-solid fa-bars"></i></button>
      <span class="topbar-title">Mi perfil</span>
    </div>
    <div class="page-body" style="max-width:760px;">

      <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>"><?= e($flash['msg']) ?></div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
      <?php endif; ?>

      <!-- Cabecera perfil -->
      <div class="card" style="display:flex;align-items:center;gap:20px;margin-bottom:20px;flex-wrap:wrap;">
        <img src="<?= e(avatarUrl($user['avatar'])) ?>" alt="Avatar"
             style="width:80px;height:80px;border-radius:50%;object-fit:cover;border:3px solid var(--c-border);">
        <div>
          <h2 style="margin-bottom:2px;"><?= e($user['nombre']) ?></h2>
          <p class="text-muted"><?= e($user['email']) ?> · Miembro desde <?= date('d/m/Y', strtotime($user['fecha_registro'])) ?></p>
          <?php if ($user['bio']): ?>
            <p style="margin-top:6px;font-size:.9rem;"><?= e($user['bio']) ?></p>
          <?php endif; ?>
        </div>
      </div>

      <!-- Mini stats -->
      <div class="stats-grid" style="margin-bottom:20px;">
        <div class="stat-card">
          <div class="stat-icon" style="background:#ede9ff;color:#5b4fcf;"><i class="fa-solid fa-book"></i></div>
          <div class="stat-value"><?= $stats['entradas'] ?></div>
          <div class="stat-label">Entradas diario</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#fdecea;color:#e74c3c;"><i class="fa-solid fa-heart"></i></div>
          <div class="stat-value"><?= $stats['favoritos'] ?></div>
          <div class="stat-label">Favoritos</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#fef9e7;color:#f39c12;"><i class="fa-solid fa-star"></i></div>
          <div class="stat-value"><?= $stats['valoraciones'] ?></div>
          <div class="stat-label">Valoraciones</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#e8f8f0;color:#27ae60;"><?= emojiAnimo((int)round($stats['media_animo'])) ?></div>
          <div class="stat-value"><?= $stats['media_animo'] ?: '—' ?></div>
          <div class="stat-label">Ánimo medio</div>
        </div>
      </div>

      <!-- Editar perfil -->
      <div class="card" style="margin-bottom:20px;">
        <h3 style="margin-bottom:18px;"><i class="fa-solid fa-user-pen" style="color:var(--c-accent);"></i> Editar perfil</h3>
        <form method="POST" enctype="multipart/form-data">
          <input type="hidden" name="action" value="perfil">
          <div class="form-group">
            <label>Foto de perfil</label>
            <input type="file" name="avatar" class="form-control" accept="image/*">
            <small class="text-muted">JPG, PNG, WEBP. Máx. 2 MB.</small>
          </div>
          <div class="form-group">
            <label>Nombre</label>
            <input type="text" name="nombre" class="form-control" value="<?= e($user['nombre']) ?>" required>
          </div>
          <div class="form-group">
            <label>Sobre mí (opcional)</label>
            <textarea name="bio" class="form-control" placeholder="Cuéntanos algo sobre ti..." data-maxlength="300"><?= e($user['bio'] ?? '') ?></textarea>
          </div>
          <button type="submit" class="btn btn-primary">
            <i class="fa-solid fa-floppy-disk"></i> Guardar cambios
          </button>
        </form>
      </div>

      <!-- Cambiar contraseña -->
      <div class="card">
        <h3 style="margin-bottom:18px;"><i class="fa-solid fa-lock" style="color:var(--c-accent);"></i> Cambiar contraseña</h3>
        <form method="POST">
          <input type="hidden" name="action" value="password">
          <div class="form-group">
            <label>Contraseña actual</label>
            <input type="password" name="actual" class="form-control" required>
          </div>
          <div class="form-group">
            <label>Nueva contraseña</label>
            <input type="password" name="nueva" class="form-control" placeholder="Mínimo 6 caracteres" required>
          </div>
          <div class="form-group">
            <label>Confirmar nueva contraseña</label>
            <input type="password" name="confirm2" class="form-control" required>
          </div>
          <button type="submit" class="btn btn-primary">
            <i class="fa-solid fa-key"></i> Cambiar contraseña
          </button>
        </form>
      </div>

    </div>
  </div>
</div>
<script src="<?= APP_URL ?>/public/js/main.js"></script>
</body>
</html>
