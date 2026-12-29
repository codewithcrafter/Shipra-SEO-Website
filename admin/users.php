<?php
require_once __DIR__ . '/../includes/bootstrap.php'; require_login();
if (empty($_SESSION['admin']['super_admin'])) { http_response_code(403); exit('Access denied.'); }
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf(); $action=$_POST['action']??''; $id=(int)($_POST['id']??0);
 if($action==='save'){
  $name=trim($_POST['name']??'');$email=trim($_POST['email']??'');$password=$_POST['password']??'';$active=isset($_POST['active'])?1:0;
  $perms=array_values(array_intersect($_POST['permissions']??[],['contact_enquiries','blog_management']));
  $sharedPassword=false;if($password!==''){$q=db()->prepare('SELECT password_hash FROM admins WHERE id<>?');$q->execute([$id]);foreach($q->fetchAll(PDO::FETCH_COLUMN) as $existingHash){if(password_verify($password,$existingHash)){$sharedPassword=true;break;}}}
  if(mb_strlen($name)<2||!filter_var($email,FILTER_VALIDATE_EMAIL)||(!$id&&strlen($password)<12)||($password!==''&&strlen($password)<12)||$sharedPassword)$error=$sharedPassword?'Choose a password not already used by another administrator.':'Valid name and email are required. Passwords must have at least 12 characters.';
  else { $pdo=db();$pdo->beginTransaction();try{
   if($id){$chk=$pdo->prepare('SELECT is_super_admin FROM admins WHERE id=?');$chk->execute([$id]);$targetSuper=$chk->fetchColumn();if($targetSuper===false||(int)$targetSuper===1||$id===(int)$_SESSION['admin']['id']){$pdo->rollBack();$error='The main Administrator account cannot be modified here.';goto skip_save;}$q=$pdo->prepare('UPDATE admins SET name=?,email=?,is_active=? WHERE id=? AND is_super_admin=0');$q->execute([$name,$email,$active,$id]);if($password!==''){$q=$pdo->prepare('UPDATE admins SET password_hash=? WHERE id=? AND is_super_admin=0');$q->execute([password_hash($password,PASSWORD_DEFAULT),$id]);}}
   else{$q=$pdo->prepare('INSERT INTO admins(name,email,password_hash,is_active) VALUES(?,?,?,?)');$q->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT),$active]);$id=(int)$pdo->lastInsertId();}
   $pdo->prepare('DELETE FROM admin_permissions WHERE admin_id=?')->execute([$id]);$q=$pdo->prepare('INSERT INTO admin_permissions(admin_id,permission) VALUES(?,?)');foreach($perms as $permission)$q->execute([$id,$permission]);$pdo->commit();header('Location: users.php');exit;
  }catch(Throwable $e){$pdo->rollBack();$error='Could not save account. The email may already be in use.';}}
  skip_save:
 }elseif($action==='deactivate'&&$id>0&&$id!==(int)$_SESSION['admin']['id']){db()->prepare('UPDATE admins SET is_active=0 WHERE id=? AND is_super_admin=0')->execute([$id]);header('Location: users.php');exit;}
 elseif($action==='activate'&&$id>0&&$id!==(int)$_SESSION['admin']['id']){db()->prepare('UPDATE admins SET is_active=1 WHERE id=? AND is_super_admin=0')->execute([$id]);header('Location: users.php');exit;}
}
$edit=null;if(isset($_GET['edit'])){$q=db()->prepare('SELECT * FROM admins WHERE id=? AND is_super_admin=0');$q->execute([(int)$_GET['edit']]);$edit=$q->fetch()?:null;if($edit){$q=db()->prepare('SELECT permission FROM admin_permissions WHERE admin_id=?');$q->execute([$edit['id']]);$edit['permissions']=array_column($q->fetchAll(),'permission');}}
$users=db()->query('SELECT a.*,GROUP_CONCAT(p.permission) permissions FROM admins a LEFT JOIN admin_permissions p ON p.admin_id=a.id GROUP BY a.id ORDER BY a.id')->fetchAll();
$permissionLabels=['contact_enquiries'=>'Contact Enquiries','blog_management'=>'Blog Management'];
$adminCount=count($users);
foreach($users as &$user){
    $permissionKeys=array_filter(explode(',',(string)($user['permissions']??'')));
    $labels=array_map(static fn($key)=>$permissionLabels[$key]??ucfirst(str_replace('_',' ',$key)),$permissionKeys);
    $user['permissions_display']=!empty($user['is_super_admin'])?'Full Access':($labels?implode(', ',$labels):'No sections assigned');
}
unset($user);
$title='Admin Users';require __DIR__.'/_header.php';
?>
<?php if($error):?><div class="notice notice-error" role="alert"><?=e($error)?></div><?php endif;?>
<section class="card admin-user-card">
  <div class="admin-user-heading"><h2><?=$edit?'Edit admin user':'Create admin user'?></h2><p>Give each administrator a unique email, password and set of section permissions.</p></div>
  <form class="admin-user-form" method="post">
    <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?=e((string)($edit['id']??''))?>">
    <div class="admin-user-fields">
      <label>Name<input name="name" required minlength="2" autocomplete="name" value="<?=e($edit['name']??'')?>"></label>
      <label>Email address<input name="email" type="email" required autocomplete="email" value="<?=e($edit['email']??'')?>"></label>
      <label>Password<?=$edit?' (leave blank to keep current)':' (12 characters minimum)'?><input name="password" type="password" autocomplete="new-password" <?=$edit?'':'required minlength="12"'?> minlength="12"></label>
    </div>
    <fieldset class="admin-user-permissions"><legend>Section permissions</legend>
      <label><input type="checkbox" name="permissions[]" value="contact_enquiries" <?=in_array('contact_enquiries',$edit['permissions']??[],true)?'checked':''?>> Contact Enquiries</label>
      <label><input type="checkbox" name="permissions[]" value="blog_management" <?=in_array('blog_management',$edit['permissions']??[],true)?'checked':''?>> Blog Management</label>
    </fieldset>
    <label class="admin-user-active"><input type="checkbox" name="active" <?=!isset($edit['is_active'])||$edit['is_active']?'checked':''?>> Account active</label>
    <div class="admin-user-actions"><button type="submit" class="btn"><svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h12l3 3v13H4V4h1ZM8 4v6h8V4M8 20v-6h8v6"/></svg><?=$edit?'Save changes':'Create admin user'?></button><?php if($edit):?><a class="btn btn-light" href="users.php">Cancel</a><?php endif;?></div>
  </form>
</section>
<section class="card"><div class="card-heading"><h2>Administrators</h2><span class="notice"><?=$adminCount?> total</span></div>
  <div class="table-wrap"><table class="admin-users-table"><thead><tr><th>Name</th><th>Email</th><th>Permissions</th><th>State</th><th>Actions</th></tr></thead><tbody>
  <?php foreach($users as $u):?><tr><td data-label="Name"><?=e($u['name'])?><?=!empty($u['is_super_admin'])?' (Super Admin)':''?></td><td data-label="Email"><?=e($u['email'])?></td><td data-label="Permissions"><?=e($u['permissions_display'])?></td><td data-label="State"><?=$u['is_active']?'Active':'Inactive'?></td><td data-label="Actions"><?php if((int)$u['id']===(int)$_SESSION['admin']['id']||!empty($u['is_super_admin'])):?>Current Account<?php else:?><div class="actions-row"><a class="btn btn-light btn-small" href="?edit=<?=$u['id']?>"><svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5 4 4M4 20l4.5-1 10-10a2.8 2.8 0 0 0-4-4l-10 10L4 20Z"/></svg>Edit</a><?php if($u['is_active']):?><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="deactivate"><input type="hidden" name="id" value="<?=$u['id']?>"><button class="btn btn-light btn-small secondary" type="submit"><svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/></svg>Deactivate</button></form><?php else:?><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="activate"><input type="hidden" name="id" value="<?=$u['id']?>"><button class="btn btn-light btn-small" type="submit">Activate</button></form><?php endif;?></div><?php endif;?></td></tr><?php endforeach;?>
  </tbody></table></div>
</section>
<?php require __DIR__.'/_footer.php';
