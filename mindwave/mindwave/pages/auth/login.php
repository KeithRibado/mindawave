<?php
require_once __DIR__ . '/../../config/config.php';
if (isLoggedIn()) redirect(APP_URL . '/pages/user/dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!$email || !$password) {
        $error = 'Por favor, rellena todos los campos.';
    } else {
        $pdo  = getDB();
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = ? AND activo = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            loginUser($user);
            setFlash('success', '¡Bienvenido/a de vuelta, ' . $user['nombre'] . '!');
            redirect(isAdmin() ? APP_URL . '/pages/admin/dashboard.php' : APP_URL . '/pages/user/dashboard.php');
        } else {
            $error = 'Email o contraseña incorrectos.';
        }
    }
}
$pageTitle = 'Iniciar sesión';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Iniciar sesión — MindWave</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/public/css/style.css">
</head>
<body>
<div class="auth-page">
  <!-- Panel izquierdo decorativo -->
  <div class="auth-panel left">
    <i class="fa-solid fa-brain" style="font-size:3rem;margin-bottom:20px;opacity:.85;"></i>
    <h2>MindWave</h2>
    <p>Tu espacio personal de bienestar mental.<br>Registra, reflexiona y crece.</p>
    <div style="margin-top:40px;display:flex;flex-direction:column;gap:14px;width:100%;max-width:280px;">
      <div style="background:rgba(255,255,255,.12);border-radius:12px;padding:16px;text-align:left;">
        <div style="font-size:1.5rem;margin-bottom:6px;">😊</div>
        <div style="font-size:.85rem;color:rgba(255,255,255,.8);">"Hoy me siento con energía. La meditación funcionó."</div>
      </div>
      <div style="background:rgba(255,255,255,.08);border-radius:12px;padding:16px;text-align:left;">
        <div style="font-size:1.5rem;margin-bottom:6px;">📈</div>
        <div style="font-size:.85rem;color:rgba(255,255,255,.8);">Tu bienestar ha mejorado un 40% este mes</div>
      </div>
    </div>
  </div>

  <!-- Panel derecho formulario -->
  <div class="auth-panel right">
    <div class="auth-form-box">
      <a href="<?= APP_URL ?>" style="color:var(--c-muted);font-size:.85rem;display:inline-flex;align-items:center;gap:6px;margin-bottom:28px;">
        <i class="fa-solid fa-arrow-left"></i> Volver al inicio
      </a>
      <h1>Bienvenido/a de vuelta</h1>
      <p class="sub text-muted">Inicia sesión para continuar tu camino</p>

      <?php if ($error): ?>
        <div class="alert alert-error"><i class="fa-solid fa-circle-xmark"></i> <?= e($error) ?></div>
      <?php endif; ?>

      <form method="POST">
        <div class="form-group">
          <label for="email"><i class="fa-solid fa-envelope"></i> Email</label>
          <input type="email" id="email" name="email" class="form-control"
                 placeholder="tu@email.com" value="<?= e($_POST['email'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label for="password"><i class="fa-solid fa-lock"></i> Contraseña</label>
          <input type="password" id="password" name="password" class="form-control"
                 placeholder="••••••••" required>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:13px;">
          <i class="fa-solid fa-right-to-bracket"></i> Iniciar sesión
        </button>
      </form>

      <p style="text-align:center;margin-top:20px;font-size:.9rem;color:var(--c-muted);">
        ¿No tienes cuenta?
        <a href="<?= APP_URL ?>/pages/auth/register.php" style="color:var(--c-accent);font-weight:600;">Regístrate gratis</a>
      </p>

      <div style="margin-top:24px;padding:14px;background:var(--c-bg);border-radius:var(--radius-sm);font-size:.8rem;color:var(--c-muted);">
        <strong>Demo:</strong> admin@mindwave.com / password
      </div>
    </div>
  </div>
</div>
<script src="<?= APP_URL ?>/public/js/main.js"></script>
</body>
</html>
