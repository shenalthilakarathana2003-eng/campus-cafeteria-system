<?php require 'config.php'; need('kitchen','manager','admin');
$boss=in_array($user['role'],['manager','admin']);
$next=['pending'=>'preparing','preparing'=>'ready','ready'=>'collected'];
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(isset($_POST['order'])){
    $o=q('SELECT * FROM orders WHERE id=?',[(int)$_POST['order']])->fetch();
    if($o && isset($next[$o['status']])) q('UPDATE orders SET status=? WHERE id=? AND status=?',[$next[$o['status']],$o['id'],$o['status']]);
    flash('Order updated.','staff.php');
  }
  $name=trim($_POST['name']??''); $price=(float)($_POST['price']??0); $qty=(int)($_POST['qty']??-1); $day=$_POST['day']??'';
  if(!$boss || !$name || $price<=0 || $qty<0 || !$day) flash('Check the meal details and try again.','staff.php');
  $diet=($_POST['diet']??'')==='veg'?'veg':'non-veg';
  $photo=null; $f=$_FILES['photo']??null;
  if($f && $f['error']!==UPLOAD_ERR_NO_FILE){
    $info=$f['error']===UPLOAD_ERR_OK ? getimagesize($f['tmp_name']) : false;
    $ext=[IMAGETYPE_JPEG=>'jpg',IMAGETYPE_PNG=>'png',IMAGETYPE_WEBP=>'webp'][$info[2]??0]??null;
    if(!$ext || $f['size']>2*1024*1024) flash('Photo must be a JPG, PNG or WEBP under 2 MB. Nothing was saved.','staff.php');
    if(!is_dir(__DIR__.'/uploads')) mkdir(__DIR__.'/uploads');
    $photo=bin2hex(random_bytes(8)).".$ext";
    if(!move_uploaded_file($f['tmp_name'],__DIR__."/uploads/$photo")) flash('Photo could not be saved. Nothing was saved.','staff.php');
  }
  $id=q('SELECT id FROM meals WHERE name=?',[$name])->fetchColumn();
  if($id) q('UPDATE meals SET price=?,details=? WHERE id=?',[$price,trim($_POST['details']??''),$id]);
  else { q('INSERT INTO meals(name,details,price) VALUES(?,?,?)',[$name,trim($_POST['details']??''),$price]); $id=$db->lastInsertId(); }
  q('UPDATE meals SET diet=? WHERE id=?',[$diet,$id]);
  if($photo) q('UPDATE meals SET photo=? WHERE id=?',[$photo,$id]);
  q('INSERT INTO menu(meal_id,day,qty) VALUES(?,?,?) ON DUPLICATE KEY UPDATE qty=VALUES(qty)',[$id,$day,$qty]);
  flash('Menu saved.','staff.php');
}
function table($head,$rows){ echo '<div class="table-responsive"><table class="table bg-white"><tr>';
  foreach($head as $h) echo "<th>$h</th>"; echo '</tr>';
  foreach($rows as $r){ echo '<tr>'; foreach($r as $c) echo '<td>'.e($c).'</td>'; echo '</tr>'; } echo '</table></div>'; }
$join='FROM orders o JOIN menu ON menu.id=menu_id JOIN meals ON meals.id=meal_id';
top('Kitchen dashboard'); ?>
<h2 class="h5">Today’s orders</h2>
<?php foreach(q("SELECT o.*,meals.name,users.name AS who $join JOIN users ON users.id=user_id WHERE day=CURDATE() AND o.status IN('pending','preparing','ready') ORDER BY slot") as $o): ?>
<form method="post" class="ticket mb-2"><?=csrf()?><b><?=substr($o['slot'],0,5)?>, token <?=$o['id']?></b>: <?=e($o['name'])?> × <?=$o['qty']?> (<?=e($o['who'])?>), Rs. <?=number_format($o['qty']*$o['price'],2)?>
<button class="btn btn-sm btn-main" name="order" value="<?=$o['id']?>">Mark <?=$next[$o['status']]?></button></form>
<?php endforeach;
if($boss): ?>
<h2 class="h5 mt-4">Add or update a menu item</h2><form method="post" enctype="multipart/form-data" class="row g-2"><?=csrf()?>
<?php foreach(['name'=>'text','details'=>'text','price'=>'number','qty'=>'number','day'=>'date'] as $f=>$t): ?>
<label class="col-md-2"><?=ucfirst($f)?><input class="form-control" type="<?=$t?>" name="<?=$f?>" <?=$f!=='details'?'required':''?> <?=$f==='price'?'step="0.01"':''?>></label>
<?php endforeach; ?><label class="col-md-2">Diet<select class="form-select" name="diet"><option>non-veg</option><option>veg</option></select></label><label class="col-md-4">Photo (optional, under 2 MB)<input class="form-control" type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label><div class="col-md-2 align-self-end"><button class="btn btn-main">Save menu item</button></div></form>
<h2 class="h5 mt-4">Daily sales (collected)</h2>
<?php table(['Date','Orders','Portions','Sales (Rs.)'], q("SELECT day,COUNT(*),SUM(o.qty),SUM(o.qty*o.price) $join WHERE o.status='collected' GROUP BY day ORDER BY day DESC LIMIT 14"));
echo '<h2 class="h5">Order report</h2>';
table(['Date','Status','Orders','Portions'], q("SELECT day,o.status,COUNT(*),SUM(o.qty) $join GROUP BY day,o.status ORDER BY day DESC LIMIT 30"));
echo '<h2 class="h5">Demand estimate (average portions ordered per day offered, by weekday)</h2>';
table(['Meal','Weekday','Estimate'], q("SELECT meals.name,DAYNAME(day),ROUND(SUM(COALESCE(o.qty,0))/COUNT(DISTINCT menu.id),1)
 FROM menu JOIN meals ON meals.id=meal_id LEFT JOIN orders o ON o.menu_id=menu.id AND o.status<>'cancelled'
 WHERE day<CURDATE() GROUP BY meals.id,meals.name,DAYNAME(day) ORDER BY meals.name"));
endif; bottom();
