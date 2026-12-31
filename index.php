<?php require 'config.php';
if($_SERVER['REQUEST_METHOD']==='POST'){
  need();
  if(isset($_POST['plan'])){
    q('INSERT IGNORE INTO plans(user_id,menu_id) SELECT ?,id FROM menu WHERE id=?',[$user['id'],(int)$_POST['plan']]); flash('Added to your meal plan.','orders.php'); }
  $qty=(int)($_POST['qty']??0); $slot=$_POST['slot']??'';
  $db->beginTransaction(); // lock the row so portions cannot be oversold
  $m=q('SELECT menu.*,meals.price FROM menu JOIN meals ON meals.id=meal_id WHERE menu.id=? FOR UPDATE',[(int)($_POST['menu_id']??0)])->fetch();
  $sold=$m ? q("SELECT COALESCE(SUM(qty),0) FROM orders WHERE menu_id=? AND status<>'cancelled'",[$m['id']])->fetchColumn() : 0;
  if(!$m || $qty<1 || $qty>5 || !in_array($slot,SLOTS) || !open_slot($m['day'],$slot) || $sold+$qty>$m['qty']){
    $db->rollBack(); flash('Order not placed. That time has closed or not enough portions are left.','index.php'); }
  q('INSERT INTO orders(user_id,menu_id,qty,price,slot) VALUES(?,?,?,?,?)',[$user['id'],$m['id'],$qty,$m['price'],$slot]);
  $db->commit(); flash('Pre-order placed. Pay when you collect.','orders.php');
}
$rows=q("SELECT menu.id,day,meals.name,details,meals.price,diet,photo,menu.qty-COALESCE(SUM(IF(o.status<>'cancelled',o.qty,0)),0) AS remaining
 FROM menu JOIN meals ON meals.id=meal_id LEFT JOIN orders o ON o.menu_id=menu.id
 WHERE day BETWEEN CURDATE() AND CURDATE()+INTERVAL 6 DAY GROUP BY menu.id ORDER BY day,meals.name")->fetchAll();
$diet=$_GET['diet']??'';
if(in_array($diet,['veg','non-veg'])) $rows=array_filter($rows,fn($r)=>$r['diet']===$diet);
$days=[]; foreach($rows as $r) $days[$r['day']][]=$r;
top('This week’s menu'); ?>
<section class="hero"><div><h2>Skip the queue. Your lunch will be waiting.</h2><p>Pick a meal, choose a pickup time and pay at the counter.</p><a class="btn btn-sun" href="#menu">See the menu</a></div>
<img src="non-veg.svg" alt="Illustration of rice and curry on a plate"></section><span id="menu"></span>
<?php
echo '<div class="filters" role="group" aria-label="Filter meals">';
foreach([''=>'All meals','veg'=>'🥦 Vegetarian','non-veg'=>'🍗 Non-vegetarian'] as $k=>$label)
  echo '<a href="'.($k?"?diet=$k":'index.php').'#menu"'.($diet===$k||($k===''&&!in_array($diet,['veg','non-veg']))?' class="on" aria-current="true"':'').">$label</a>";
echo '</div>';
if(!$days) echo '<p>No meals have been published for this week yet.</p>';
foreach($days as $day=>$list): ?>
<h2 class="h5 mt-4"><?=date('l, j F',strtotime($day))?></h2><div class="row g-3">
<?php foreach($list as $m): $slots=array_filter(SLOTS,fn($s)=>open_slot($day,$s)); ?>
<div class="col-md-6 col-lg-4"><div class="ticket"><img class="dish<?=$m['photo']?' photo':''?>" src="<?=$m['photo']?'uploads/'.e($m['photo']):$m['diet'].'.svg'?>" alt=""><strong><?=e($m['name'])?></strong>
<div class="small text-muted"><?=e($m['details'])?> (<?=$m['diet']?>)</div><div>Rs. <?=e($m['price'])?>, <?=max(0,$m['remaining'])?> left</div>
<?php if($m['remaining']<1): ?><b>Sold out</b><?php elseif(!$slots): ?><b>Ordering closed</b><?php elseif(!$user): ?><a href="auth.php">Log in to pre-order</a>
<?php else: ?><form method="post" class="input-group mt-2"><?=csrf()?><input type="hidden" name="menu_id" value="<?=$m['id']?>">
<input class="form-control" type="number" name="qty" value="1" min="1" max="5" aria-label="Portions">
<select class="form-select" name="slot" aria-label="Pickup time"><?php foreach($slots as $s) echo "<option>$s</option>"; ?></select>
<button class="btn btn-main">Pre-order</button></form><?php endif; if($user): ?><form method="post" class="mt-2"><?=csrf()?><button class="btn btn-sm btn-outline-success" name="plan" value="<?=$m['id']?>">Add to meal plan</button></form><?php endif; ?></div></div>
<?php endforeach; ?></div><?php endforeach; bottom();
