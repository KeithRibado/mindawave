<?php
require_once __DIR__ . '/config/config.php';
if (isLoggedIn()) {
    redirect(APP_URL . '/pages/user/dashboard.php');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>MindWave — Tu espacio de bienestar mental</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/public/css/style.css">
</head>
<body class="landing">

  <!-- Navbar -->
  <nav class="landing-nav">
    <div class="landing-logo"><i class="fa-solid fa-brain"></i> MindWave</div>
    <div style="display:flex;gap:10px;">
      <a href="<?= APP_URL ?>/pages/auth/login.php"    class="btn btn-ghost btn-sm">Iniciar sesión</a>
      <a href="<?= APP_URL ?>/pages/auth/register.php" class="btn btn-primary btn-sm">Registrarse</a>
    </div>
  </nav>

  <!-- Hero -->
  <section class="landing-hero">
    <div class="hero-tag"><i class="fa-solid fa-sparkles"></i> Tu bienestar, en tus manos</div>
    <h1 class="hero-title">Cuida tu mente con <em>intención</em> cada día</h1>
    <p class="hero-sub">MindWave es tu espacio personal para registrar cómo te sientes, explorar recursos de bienestar y acompañarte en tu camino emocional.</p>
    <div class="hero-ctas">
      <a href="<?= APP_URL ?>/pages/auth/register.php" class="btn btn-primary">
        <i class="fa-solid fa-arrow-right"></i> Empezar gratis
      </a>
      <a href="#features" class="btn btn-ghost">Ver qué incluye</a>
    </div>

    <!-- Wave decoration -->
    <div style="position:absolute;bottom:0;left:0;right:0;overflow:hidden;line-height:0;">
      <svg viewBox="0 0 1200 80" preserveAspectRatio="none" style="width:100%;height:60px;fill:#ffffff;">
        <path d="M0,40 C300,80 900,0 1200,40 L1200,80 L0,80 Z"/>
      </svg>
    </div>
  </section>

  <!-- Features -->
  <section class="features" id="features" style="background:#fff;">
    <div style="text-align:center;max-width:560px;margin:0 auto;">
      <h2>Todo lo que necesitas para tu bienestar</h2>
      <p class="mt-1">Herramientas sencillas y efectivas para conocerte mejor cada día.</p>
    </div>
    <div class="features-grid">
      <div class="feature-card">
        <div class="feature-icon" style="background:#ede9ff;color:#5b4fcf;">
          <i class="fa-solid fa-book"></i>
        </div>
        <h3>Diario emocional</h3>
        <p>Registra tu estado de ánimo diariamente y añade notas para reflexionar sobre tu día.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon" style="background:#e8f8f0;color:#27ae60;">
          <i class="fa-solid fa-chart-line"></i>
        </div>
        <h3>Evolución visual</h3>
        <p>Visualiza cómo ha evolucionado tu bienestar con gráficas claras e intuitivas.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon" style="background:#fef9e7;color:#f39c12;">
          <i class="fa-solid fa-compass"></i>
        </div>
        <h3>Biblioteca de recursos</h3>
        <p>Artículos, ejercicios, audios y vídeos curados por expertos en salud mental.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon" style="background:#fdecea;color:#e74c3c;">
          <i class="fa-solid fa-heart"></i>
        </div>
        <h3>Favoritos</h3>
        <p>Guarda los recursos que más te ayudan para tenerlos siempre a mano.</p>
      </div>
    </div>
  </section>

  <!-- CTA final -->
  <section style="padding:80px 40px;text-align:center;background:var(--c-accent);">
    <h2 style="color:#fff;max-width:500px;margin:0 auto 16px;">Empieza hoy tu camino hacia el bienestar</h2>
    <p style="color:rgba(255,255,255,.75);margin-bottom:28px;">Es gratis, sin compromisos y sin tarjeta de crédito.</p>
    <a href="<?= APP_URL ?>/pages/auth/register.php" class="btn" style="background:#fff;color:var(--c-accent);font-weight:600;">
      <i class="fa-solid fa-arrow-right"></i> Crear cuenta gratis
    </a>
  </section>

  <footer style="background:var(--c-text);color:rgba(255,255,255,.5);text-align:center;padding:20px;font-size:.85rem;">
    MindWave &copy; <?= date('Y') ?> — TFG DAW
  </footer>

  <script src="<?= APP_URL ?>/public/js/main.js"></script>
</body>
</html>
