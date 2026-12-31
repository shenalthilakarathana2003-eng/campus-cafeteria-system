<?php require 'config.php';
if(isset($_GET['logout'])){ session_destroy(); header('Location: index.php'); exit; }
if($_SERVER['REQUEST_METHOD']==='POST'){
  $email=trim($_POST['email']??''); $pw=$_POST['password']??'';
  if(isset($_POST['register'])){
    $name=trim($_POST['name']??''); $role=($_POST['role']??'')==='staff'?'staff':'student';
    if(!$name || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($pw)<8) flash('Enter your name, a valid email and a password of 8+ characters.','auth.php');
    if(q('SELECT 1 FROM users WHERE email=?',[$email])->fetch()) flash('That email is already registered.','auth.php');
    q('INSERT INTO users(name,email,password,role) VALUES(?,?,?,?)',[$name,$email,password_hash($pw,PASSWORD_DEFAULT),$role]);
    flash('Account created. Log in now.','auth.php');
  }
  $u=q('SELECT * FROM users WHERE email=? AND active=1',[$email])->fetch();
  if(!$u || !password_verify($pw,$u['password'])) flash('Email or password is incorrect.','auth.php');
  session_regenerate_id(true); $_SESSION['uid']=$u['id']; header('Location: index.php'); exit;
}
top('Log in or register'); ?>
<div class="row g-4">
<form method="post" class="col-md-6"><?=csrf()?><h2 class="h5">Log in</h2>
<input class="form-control mb-2" type="email" name="email" placeholder="Email" required>
<input class="form-control mb-2" type="password" name="password" placeholder="Password" required>
<button class="btn btn-main">Log in</button></form>
<form method="post" class="col-md-6"><?=csrf()?><h2 class="h5">Register</h2>
<input class="form-control mb-2" name="name" placeholder="Full name" required>
<input class="form-control mb-2" type="email" name="email" placeholder="Email" required>
<input class="form-control mb-2" type="password" name="password" placeholder="Password (8+ characters)" minlength="8" required>
<select class="form-select mb-2" name="role"><option value="student">Student</option><option value="staff">University staff</option></select>
<button class="btn btn-main" name="register" value="1">Create account</button></form></div>
<?php bottom();
