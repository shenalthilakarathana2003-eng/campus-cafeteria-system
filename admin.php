<?php require 'config.php'; need('admin');
$roles=['student','staff','kitchen','manager','admin'];
if($_SERVER['REQUEST_METHOD']==='POST'){
  $id=(int)$_POST['id'];
  if($id!=$user['id'] && in_array($_POST['role'],$roles)) q('UPDATE users SET role=?,active=? WHERE id=?',[$_POST['role'],isset($_POST['active'])?1:0,$id]);
  flash('Saved. You cannot change your own account.','admin.php');
}
top('User accounts');
foreach(q('SELECT * FROM users ORDER BY name') as $u): ?>
<form method="post" class="ticket mb-2 d-flex flex-wrap gap-3 align-items-center"><?=csrf()?><input type="hidden" name="id" value="<?=$u['id']?>">
<span class="me-auto"><?=e($u['name'])?> (<?=e($u['email'])?>)</span>
<select class="form-select w-auto" name="role"><?php foreach($roles as $r) echo '<option'.($r===$u['role']?' selected':'').">$r</option>"; ?></select>
<label><input type="checkbox" name="active" <?=$u['active']?'checked':''?>> Active</label><button class="btn btn-main btn-sm">Save</button></form>
<?php endforeach; bottom();
