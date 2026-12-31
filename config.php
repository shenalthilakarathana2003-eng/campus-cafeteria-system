<?php
date_default_timezone_set('Asia/Colombo');
session_start();
const CUTOFF = 60; // minutes before pickup: last time to order or cancel
const SLOTS = ['08:00','09:30','10:30','12:00','12:30','13:00','13:30','15:30'];
$db = new PDO('mysql:host=localhost;dbname=cafeteria;charset=utf8mb4','root','',
  [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
function q($sql,$p=[]){ global $db; $s=$db->prepare($sql); $s->execute($p); return $s; }
function e($v){ return htmlspecialchars((string)$v, ENT_QUOTES); }
$_SESSION['csrf'] ??= bin2hex(random_bytes(16));
if($_SERVER['REQUEST_METHOD']==='POST' && !hash_equals($_SESSION['csrf'], $_POST['csrf']??'')) exit('Session expired. Reload the page.');
function csrf(){ return '<input type="hidden" name="csrf" value="'.$_SESSION['csrf'].'">'; }
$user = isset($_SESSION['uid']) ? q('SELECT * FROM users WHERE id=? AND active=1',[$_SESSION['uid']])->fetch() : null;
function need(...$roles){ global $user;
  if(!$user){ header('Location: auth.php'); exit; }
  if($roles && !in_array($user['role'],$roles)){ http_response_code(403); exit('You do not have access to this page.'); } }
function open_slot($day,$slot){ return strtotime("$day $slot") - time() > CUTOFF*60; }
function flash($m,$to){ $_SESSION['msg']=$m; header("Location: $to"); exit; }
function top($title){ global $user; $r=$user['role']??''; ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=e($title)?> | Campus Cafeteria</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;800&display=swap" rel="stylesheet">
<link href="style.css?v=4" rel="stylesheet"></head><body>
<nav class="bar"><a class="brand" href="index.php">Campus Cafeteria</a><a href="index.php">Menu</a>
<?php if($user): ?><a href="orders.php">My meal plan</a>
<?php if(in_array($r,['kitchen','manager','admin'])): ?><a href="staff.php">Kitchen</a><?php endif; ?>
<?php if($r==='admin'): ?><a href="admin.php">Users</a><?php endif; ?>
<a href="auth.php?logout=1">Log out</a><?php else: ?><a href="auth.php">Log in</a><?php endif; ?></nav>
<main class="container py-4"><h1><?=e($title)?></h1>
<?php if(!empty($_SESSION['msg'])){ echo '<div class="alert alert-warning">'.e($_SESSION['msg']).'</div>'; unset($_SESSION['msg']); } }
function bottom(){ echo '</main></body></html>'; }
