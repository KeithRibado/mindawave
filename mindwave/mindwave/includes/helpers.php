<?php

function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

function setFlash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function emojiAnimo(int $nivel): string {
    $map = [1 => '😔', 2 => '😕', 3 => '😐', 4 => '🙂', 5 => '😊'];
    return $map[$nivel] ?? '😐';
}

function labelAnimo(int $nivel): string {
    $map = [1 => 'Muy mal', 2 => 'Mal', 3 => 'Regular', 4 => 'Bien', 5 => 'Muy bien'];
    return $map[$nivel] ?? 'Regular';
}

function colorAnimo(int $nivel): string {
    $map = [1 => '#e74c3c', 2 => '#e67e22', 3 => '#f1c40f', 4 => '#2ecc71', 5 => '#27ae60'];
    return $map[$nivel] ?? '#95a5a6';
}

function timeAgo(string $fecha): string {
    $diff = time() - strtotime($fecha);
    if ($diff < 60)     return 'hace unos segundos';
    if ($diff < 3600)   return 'hace ' . floor($diff / 60) . ' min';
    if ($diff < 86400)  return 'hace ' . floor($diff / 3600) . ' h';
    if ($diff < 604800) return 'hace ' . floor($diff / 86400) . ' días';
    return date('d/m/Y', strtotime($fecha));
}

function avatarUrl(?string $avatar): string {
    if ($avatar && file_exists(__DIR__ . '/../uploads/avatars/' . $avatar)) {
        return APP_URL . '/uploads/avatars/' . $avatar;
    }
    return APP_URL . '/public/img/avatar-default.svg';
}

function truncate(string $text, int $len = 120): string {
    return mb_strlen($text) > $len ? mb_substr($text, 0, $len) . '…' : $text;
}
