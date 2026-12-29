<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();
$error='';$saved=false;
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();$current=(string)($_POST['current_password']??'');$password=(string)($_POST['password']??'');$confirm=(string)($_POST['confirm_password']??'');
    $stmt=db()->prepare('SELECT password_hash FROM admins WHERE id=?');$stmt->execute([(int)$_SESSION['admin']['id']]);$hash=$stmt->fetchColumn();
    if(!$hash||!password_verify($current,$hash))$error='Your current password is incorrect.';
    elseif(strlen($password)<12)$error='Choose a password with at least 12 characters.';
    elseif(!hash_equals($password,$confirm))$error='The new passwords do not match.';
    elseif(password_verify($password,$hash))$error='Choose a password different from your current one.';
    else{$stmt=db()->prepare('UPDATE admins SET password_hash=? WHERE id=?');$stmt->execute([password_hash($password,PASSWORD_DEFAULT),(int)$_SESSION['admin']['id']]);session_regenerate_id(true);$saved=true;}
}
$title='Change Password';require __DIR__.'/_header.php';
?><div class="page-heading"><div><h1>Change password</h1><p>Verify your current password before setting a new one.</p></div></div><?php if($error):?><div class="alert alert-error"><?=e($error)?></div><?php elseif($saved):?><div class="alert">Password updated successfully.</div><?php endif;?><section class="card" style="max-width:620px"><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label><label>New password (12+ characters)<input type="password" name="password" autocomplete="new-password" minlength="12" required></label><label>Confirm new password<input type="password" name="confirm_password" autocomplete="new-password" minlength="12" required></label><button class="btn"><svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 10h16v11H4zM8 10V7a4 4 0 0 1 8 0v3"/></svg>Update password</button></form></section><?php require __DIR__.'/_footer.php';
