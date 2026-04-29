<?php
require_once __DIR__ . '/../../config/config.php';
if (isLoggedIn()) redirect(APP_URL . '/pages/user/dashboard.php');

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre   = trim($_POST['nombre']   ?? '');
    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm  = trim($_POST['confirm']  ?? '');

    if (!$nombre || !$email || !$password || !$confirm) {
        $error = 'Por favor, rellena todos los campos.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'El formato del email no es válido.';
    } elseif (strlen($password) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres.';
    } elseif ($password !== $confirm) {
        $error = 'Las contraseñas no coinciden.';
    } else {
        $pdo  = getDB();
        $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Ya existe una cuenta con ese email.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, email, password) VALUES (?, ?, ?)");
            $stmt->execute([$nombre, $email, $hash]);
            $userId = $pdo->lastInsertId();

            $user = ['id' => $userId, 'nombre' => $nombre, 'email' => $email, 'rol' => 'user', 'avatar' => null];
            loginUser($user);
            setFlash('success', '¡Cuenta creada! Bienvenido/a a MindWave, ' . $nombre . '.');
            redirect(APP_URL . '/pages/user/dashboard.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Crear cuenta — MindWave</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/public/css/style.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-panel left">
    <i class="fa-solid fa-brain" style="font-size:3rem;margin-bottom:20px;opacity:.85;"></i>
    <h2>Únete a MindWave</h2>
    <p>Empieza hoy mismo a cuidar tu bienestar mental de forma sencilla y efectiva.</p>
    <div style="margin-top:40px;display:grid;grid-template-columns:1fr 1fr;gap:12px;width:100%;max-width:300px;">
      <?php foreach(['😊 Diario emocional','📊 Gráficas de evolución','📚 Recursos curados','❤️ Favoritos'] as $f): ?>
        <div style="background:rgba(255,255,255,.1);border-radius:10px;padding:12px;font-size:.8rem;color:rgba(255,255,255,.85);"><?= $f ?></div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="auth-panel right">
    <div class="auth-form-box">
      <a href="<?= APP_URL ?>" style="color:var(--c-muted);font-size:.85rem;display:inline-flex;align-items:center;gap:6px;margin-bottom:28px;">
        <i class="fa-solid fa-arrow-left"></i> Volver al inicio
      </a>
      <h1>Crear cuenta</h1>
      <p class="sub text-muted">Es gratis y sin compromisos</p>

      <?php if ($error): ?>
        <div class="alert alert-error"><i class="fa-solid fa-circle-xmark"></i> <?= e($error) ?></div>
      <?php endif; ?>

      <form method="POST">
        <div class="form-group">
          <label for="nombre"><i class="fa-solid fa-user"></i> Nombre completo</label>
          <input type="text" id="nombre" name="nombre" class="form-control"
                 placeholder="Tu nombre" value="<?= e($_POST['nombre'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label for="email"><i class="fa-solid fa-envelope"></i> Email</label>
          <input type="email" id="email" name="email" class="form-control"
                 placeholder="tu@email.com" value="<?= e($_POST['email'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label for="password"><i class="fa-solid fa-lock"></i> Contraseña</label>
          <input type="password" id="password" name="password" class="form-control"
                 placeholder="Mínimo 6 caracteres" required>
        </div>
        <div class="form-group">
          <label for="confirm"><i class="fa-solid fa-lock"></i> Confirmar contraseña</label>
          <input type="password" id="confirm" name="confirm" class="form-control"
                 placeholder="Repite tu contraseña" required>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:13px;">
          <i class="fa-solid fa-user-plus"></i> Crear cuenta
        </button>
      </form>

      <p style="text-align:center;margin-top:20px;font-size:.9rem;color:var(--c-muted);">
        ¿Ya tienes cuenta?
        <a href="<?= APP_URL ?>/pages/auth/login.php" style="color:var(--c-accent);font-weight:600;">Iniciar sesión</a>
      </p>
    </div>
  </div>
</div>
<script src="<?= APP_URL ?>/public/js/main.js"></script>
</body>
</html>
