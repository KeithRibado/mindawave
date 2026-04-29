# MindWave 🧠
### Portal de bienestar mental — TFG DAW

---

## Stack tecnológico

| Capa       | Tecnología                          |
|------------|-------------------------------------|
| Backend    | PHP 8.x + PDO                       |
| Base datos | MySQL 5.7+ / MariaDB                |
| Frontend   | HTML5 + CSS3 + JavaScript vanilla   |
| Gráficas   | Chart.js 4                          |
| Iconos     | Font Awesome 6                      |
| Tipografía | Google Fonts (DM Serif + DM Sans)   |

---

## Estructura del proyecto

```
mindwave/
├── config/
│   ├── config.php          ← Configuración general + sesiones
│   └── database.php        ← Conexión PDO a MySQL
├── includes/
│   ├── auth.php            ← Funciones de autenticación y sesión
│   ├── helpers.php         ← Funciones de utilidad globales
│   ├── head.php            ← HTML <head> reutilizable
│   └── sidebar.php         ← Barra lateral de navegación
├── pages/
│   ├── auth/
│   │   ├── login.php       ← Inicio de sesión
│   │   ├── register.php    ← Registro de usuario
│   │   └── logout.php      ← Cierre de sesión
│   ├── user/
│   │   ├── dashboard.php   ← Panel principal del usuario
│   │   ├── diario.php      ← Diario emocional + gráfica
│   │   ├── recursos.php    ← Biblioteca de recursos con filtros
│   │   ├── recurso.php     ← Detalle de recurso + valoración
│   │   ├── favoritos.php   ← Recursos guardados
│   │   ├── perfil.php      ← Editar perfil + cambiar contraseña
│   │   └── toggle-fav.php  ← Acción AJAX-like favoritos
│   └── admin/
│       ├── dashboard.php   ← Panel admin con estadísticas
│       ├── usuarios.php    ← CRUD de usuarios
│       ├── recursos.php    ← CRUD de recursos
│       └── categorias.php  ← CRUD de categorías
├── public/
│   ├── css/style.css       ← Hoja de estilos global
│   ├── js/main.js          ← JavaScript global
│   └── img/                ← Imágenes estáticas
├── uploads/
│   └── avatars/            ← Fotos de perfil subidas
├── index.php               ← Landing page
└── mindwave.sql            ← Script SQL completo
```

---

## Instalación paso a paso

### 1. Requisitos
- PHP 8.0 o superior
- MySQL 5.7+ o MariaDB 10.4+
- Servidor web: Apache (XAMPP/WAMP) o Nginx
- Extensión PDO_MySQL habilitada

### 2. Importar la base de datos
```bash
# Opción A: desde la terminal
mysql -u root -p < mindwave.sql

# Opción B: desde phpMyAdmin
# → Ir a phpMyAdmin → Importar → Seleccionar mindwave.sql
```

### 3. Configurar la conexión
Editar `config/database.php`:
```php
define('DB_HOST', 'localhost');   // Host de la BD
define('DB_USER', 'root');        // Usuario MySQL
define('DB_PASS', '');            // Contraseña MySQL
define('DB_NAME', 'mindwave');    // Nombre de la BD
```

### 4. Configurar la URL base
Editar `config/config.php`:
```php
define('APP_URL', 'http://localhost/mindwave');
// Cambiar 'mindwave' por el nombre de tu carpeta si es diferente
```

### 5. Permisos de la carpeta de uploads
```bash
chmod 755 uploads/avatars/
# En Windows: asegurarse de que la carpeta tiene permisos de escritura
```

### 6. Acceder a la aplicación
```
http://localhost/mindwave
```

---

## Credenciales de demo

| Usuario       | Email                   | Contraseña | Rol   |
|---------------|-------------------------|------------|-------|
| Administrador | admin@mindwave.com      | password   | Admin |
| María García  | maria@ejemplo.com       | password   | User  |
| Carlos López  | carlos@ejemplo.com      | password   | User  |

---

## Funcionalidades implementadas

### Zona pública
- [x] Landing page con secciones hero y features
- [x] Registro de nuevos usuarios con validación
- [x] Inicio de sesión con redirección por rol
- [x] Cierre de sesión

### Zona usuario
- [x] Dashboard con estadísticas personales
- [x] Gráfica de evolución del ánimo (últimos 7 días)
- [x] Contador de racha de días consecutivos
- [x] Diario emocional: crear, editar y eliminar entradas
- [x] Selector visual de estado de ánimo (5 niveles con emojis)
- [x] Historial de entradas con notas
- [x] Biblioteca de recursos con filtros (categoría, tipo, búsqueda)
- [x] Detalle de recurso con enlace externo
- [x] Sistema de valoraciones con estrellas (1-5)
- [x] Sistema de favoritos (añadir/quitar)
- [x] Página de favoritos guardados
- [x] Edición de perfil (nombre, bio, avatar)
- [x] Cambio de contraseña

### Panel de administración
- [x] Dashboard con estadísticas globales
- [x] Gráfica de distribución de estados de ánimo
- [x] Gráfica de recursos por categoría (doughnut)
- [x] CRUD completo de usuarios (editar, activar/desactivar, eliminar)
- [x] CRUD completo de recursos (crear, editar, publicar/ocultar, eliminar)
- [x] CRUD completo de categorías con selector de color e icono
- [x] Accesos rápidos desde el panel principal

---

## Seguridad implementada
- Contraseñas hasheadas con `password_hash()` (bcrypt, cost 12)
- Protección contra XSS con `htmlspecialchars()`
- Consultas preparadas PDO (protección SQLi)
- Control de acceso por roles en todas las páginas
- Validación de extensiones en subida de avatares
- Límite de tamaño en subida de archivos (2 MB)

---

## Posibles mejoras futuras
- Sistema de notificaciones / recordatorios
- Exportar diario emocional a PDF
- API REST para app móvil
- Tests automatizados (PHPUnit)
- Sistema de comentarios en recursos
- Modo oscuro

---

*MindWave — TFG Desarrollo de Aplicaciones Web*
