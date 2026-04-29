<?php
// includes/sidebar.php
// Requiere: $activePage string (ej: 'dashboard', 'diario', 'recursos', etc.)
$activePage = $activePage ?? '';
$user = getCurrentUser();
$baseUrl = APP_URL;
?>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo">
    <i class="fa-solid fa-brain"></i>
    MindWave<span class="dot">.</span>
  </div>

  <nav class="sidebar-nav">
    <?php if (isAdmin()): ?>
      <div class="nav-section">Admin</div>
      <a href="<?= $baseUrl ?>/pages/admin/dashboard.php"   class="<?= $activePage === 'admin-dashboard'   ? 'active' : '' ?>">
        <i class="fa-solid fa-chart-pie"></i> Panel general
      </a>
      <a href="<?= $baseUrl ?>/pages/admin/usuarios.php"    class="<?= $activePage === 'admin-usuarios'    ? 'active' : '' ?>">
        <i class="fa-solid fa-users"></i> Usuarios
      </a>
      <a href="<?= $baseUrl ?>/pages/admin/recursos.php"    class="<?= $activePage === 'admin-recursos'    ? 'active' : '' ?>">
        <i class="fa-solid fa-book-open"></i> Recursos
      </a>
      <a href="<?= $baseUrl ?>/pages/admin/categorias.php"  class="<?= $activePage === 'admin-categorias'  ? 'active' : '' ?>">
        <i class="fa-solid fa-tags"></i> Categorías
      </a>
      <div class="nav-section" style="margin-top:8px;">Usuario</div>
    <?php endif; ?>

    <a href="<?= $baseUrl ?>/pages/user/dashboard.php"  class="<?= $activePage === 'dashboard'  ? 'active' : '' ?>">
      <i class="fa-solid fa-house"></i> Inicio
    </a>
    <a href="<?= $baseUrl ?>/pages/user/diario.php"     class="<?= $activePage === 'diario'     ? 'active' : '' ?>">
      <i class="fa-solid fa-book"></i> Mi diario
    </a>
    <a href="<?= $baseUrl ?>/pages/user/recursos.php"   class="<?= $activePage === 'recursos'   ? 'active' : '' ?>">
      <i class="fa-solid fa-compass"></i> Recursos
    </a>
    <a href="<?= $baseUrl ?>/pages/user/favoritos.php"  class="<?= $activePage === 'favoritos'  ? 'active' : '' ?>">
      <i class="fa-solid fa-heart"></i> Favoritos
    </a>
    <a href="<?= $baseUrl ?>/pages/user/perfil.php"     class="<?= $activePage === 'perfil'     ? 'active' : '' ?>">
      <i class="fa-solid fa-user"></i> Mi perfil
    </a>
  </nav>

  <div class="sidebar-footer">
    <a class="sidebar-user" href="<?= $baseUrl ?>/pages/user/perfil.php">
      <img src="<?= e(avatarUrl($user['avatar'] ?? null)) ?>" alt="Avatar">
      <div class="user-info">
        <div class="name"><?= e($user['nombre'] ?? 'Usuario') ?></div>
        <div class="role"><?= isAdmin() ? 'Administrador' : 'Usuario' ?></div>
      </div>
    </a>
    <a href="<?= $baseUrl ?>/pages/auth/logout.php" class="btn btn-ghost btn-sm" style="width:100%;margin-top:8px;justify-content:center;">
      <i class="fa-solid fa-right-from-bracket"></i> Cerrar sesión
    </a>
  </div>
</aside>
