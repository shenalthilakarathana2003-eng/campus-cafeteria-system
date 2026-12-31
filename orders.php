<?php require 'config.php'; need();
$sql='SELECT o.*,day,meals.name FROM orders o JOIN menu ON menu.id=menu_id JOIN meals ON meals.id=meal_id WHERE o.user_id=?';
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(isset($_POST['unplan'])){ q('DELETE FROM plans WHERE user_id=? AND menu_id=?',[$user['id'],(int)$_POST['unplan']]); flash('Removed from your plan.','orders.php'); }
  $o=q("$sql AND o.id=?",[$user['id'],(int)($_POST['id']??0)])->fetch();
  if($o && $o['status']==='pending' && open_slot($o['day'],$o['slot'])){
    q("UPDATE orders SET status='cancelled' WHERE id=? AND status='pending'",[$o['id']]); flash('Order cancelled.','orders.php'); }
  flash('This order can no longer be cancelled.','orders.php');
}
top('My meal plan');
echo '<h2 class="h5">Planned this week (not ordered yet)</h2>';
foreach(q('SELECT menu.id,day,meals.name FROM plans p JOIN menu ON menu.id=p.menu_id JOIN meals ON meals.id=meal_id
 WHERE p.user_id=? AND day>=CURDATE() AND NOT EXISTS(SELECT 1 FROM orders o WHERE o.user_id=p.user_id AND o.menu_id=p.menu_id AND o.status<>\'cancelled\') ORDER BY day',[$user['id']]) as $p)
  echo '<form method="post" class="ticket mb-2">'.csrf().date('l, j F',strtotime($p['day'])).': '.e($p['name']).' <a href="index.php">Pre-order</a> <button class="btn btn-sm btn-link" name="unplan" value="'.$p['id'].'">Remove</button></form>';
echo '<h2 class="h5 mt-4">My orders</h2>';
$last='';
foreach(q("$sql ORDER BY day DESC,slot",[$user['id']]) as $o):
 if($last!==$o['day']) echo '<h2 class="h5 mt-4">'.date('l, j F',strtotime($last=$o['day'])).'</h2>'; ?>
<div class="ticket mb-2"><strong>Token <?=$o['id']?></strong>: <?=e($o['name'])?> × <?=$o['qty']?> at <?=substr($o['slot'],0,5)?>,
Rs. <?=number_format($o['qty']*$o['price'],2)?> <span class="badge text-bg-secondary"><?=e($o['status'])?></span>
<?php if($o['status']==='pending' && open_slot($o['day'],$o['slot'])): ?>
<form method="post" class="d-inline"><?=csrf()?><input type="hidden" name="id" value="<?=$o['id']?>"><button class="btn btn-sm btn-outline-danger">Cancel order</button></form><?php endif; ?></div>
<?php endforeach; if(!$last) echo '<p>You have no orders. <a href="index.php">Pick meals from the menu</a>.</p>'; bottom();
