<?php
require_once __DIR__ . '/../../config/config.php';
requireLogin();

$pdo       = getDB();
$userId    = $_SESSION['user_id'];
$recursoId = (int)($_POST['recurso_id'] ?? 0);
$redirect  = $_POST['redirect'] ?? APP_URL . '/pages/user/recursos.php';

if ($recursoId) {
    $check = $pdo->prepare("SELECT id FROM favoritos WHERE usuario_id = ? AND recurso_id = ?");
    $check->execute([$userId, $recursoId]);
    if ($check->fetch()) {
        $pdo->prepare("DELETE FROM favoritos WHERE usuario_id = ? AND recurso_id = ?")->execute([$userId, $recursoId]);
    } else {
        $pdo->prepare("INSERT INTO favoritos (usuario_id, recurso_id) VALUES (?,?)")->execute([$userId, $recursoId]);
    }
}
redirect($redirect);
