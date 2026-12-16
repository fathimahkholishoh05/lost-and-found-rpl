<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/koneksi.php';

function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function wajibLogin() {
    if (empty($_SESSION['id'])) { header('Location: login.php'); exit; }
}
function wajibRole($role) {
    wajibLogin();
    if (($_SESSION['role'] ?? '') !== $role) {
        header('Location: ' . (($_SESSION['role'] ?? '') === 'admin' ? 'dashboard_admin.php' : 'dashboard_user.php'));
        exit;
    }
}
function namaPengguna() { return $_SESSION['nama'] ?? $_SESSION['email_npm'] ?? 'Pengguna'; }
function rupiahTanggal($tanggal) {
    if (!$tanggal) return '-';
    $time = strtotime($tanggal);
    return $time ? date('d M Y', $time) : e($tanggal);
}
function fotoBarang($foto) {
    if (!$foto) return '';
    return 'uploads/' . rawurlencode(basename($foto));
}
