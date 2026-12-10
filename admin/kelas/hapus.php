<?php
require_once __DIR__.'/../../config/database.php';require_once __DIR__.'/../../config/auth.php';requireRole('admin');
if($_SERVER['REQUEST_METHOD']!=='POST'){header('Location:index.php');exit;}verifyCsrf();$id=(int)($_POST['id_kelas']??0);
$st=mysqli_prepare($conn,"DELETE FROM kelas WHERE id_kelas=?");mysqli_stmt_bind_param($st,'i',$id);if(mysqli_stmt_execute($st)){$_SESSION['flash']='Kelas berhasil dihapus.';}else{$_SESSION['flash']='Kelas tidak dapat dihapus karena masih terkait data pengajaran atau aktivitas.';}mysqli_stmt_close($st);header('Location:index.php');exit;
