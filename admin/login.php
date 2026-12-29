<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if (admin_user()) { header('Location: index.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim($_POST['login'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $stmt = db()->prepare('SELECT a.*,GROUP_CONCAT(p.permission) permissions FROM admins a LEFT JOIN admin_permissions p ON p.admin_id=a.id WHERE a.email=? AND a.is_active=1 GROUP BY a.id LIMIT 1');
        $stmt->execute([$email]);
        $row = $stmt->fetch();
    } else {
        $row = false;
    }
    if ($row && password_verify($password, $row['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin'] = ['id'=>(int)$row['id'],'name'=>$row['name'],'email'=>$row['email'],'super_admin'=>(bool)$row['is_super_admin'],'permissions'=>array_fill_keys(array_filter(explode(',',(string)$row['permissions'])),true)];
        header('Location: index.php');
        exit;
    }
    $error = 'Email or password was not recognized.';
}
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#85213f"><title>Admin Login | Shipra SEO</title><link rel="stylesheet" href="assets/admin.css?v=9"></head>
<body class="admin-auth-page auth-login"><main class="auth-layout">
  <aside class="auth-aside"><div class="auth-aside-inner"><a class="auth-brand" href="../index.html"><span class="brand-mark">S</span><span>Shipra SEO<small>ADMINISTRATION</small></span></a><div class="auth-message"><span class="auth-kicker">A CLEAR VIEW OF YOUR WORK</span><h2>Thoughtful work.<br><em>Measured growth.</em></h2><p>Your private workspace for publishing insights and responding to enquiries.</p></div><div class="auth-art" aria-hidden="true"><span class="art-orbit orbit-one"></span><span class="art-orbit orbit-two"></span><span class="art-seal">S</span><span class="art-caption">SEARCH · STRATEGY · GROWTH</span></div><div class="auth-aside-foot">SHIPRA CHAUHAN <span>·</span> SEO CONSULTANT</div></div></aside>
  <section class="auth-main"><div class="auth-form-wrap"><div class="auth-mobile-brand"><a class="auth-brand" href="../index.html"><span class="brand-mark">S</span><span>Shipra SEO<small>ADMINISTRATION</small></span></a></div><div class="auth-heading"><span class="auth-kicker">SECURE ADMIN ACCESS</span><div class="auth-heading-row"><h1>Welcome back</h1><a class="auth-reset-link" href="reset-password.php">Reset password</a></div><p>Sign in to continue to your workspace.</p></div>
    <?php if(isset($_GET['setup'])):?><div class="alert auth-alert" role="status">Your Super Admin account is ready. Sign in to get started.</div><?php endif;?>
    <?php if($error):?><div class="alert alert-error auth-alert" role="alert"><?=e($error)?></div><?php endif;?>
    <form class="auth-form" method="post" autocomplete="on"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><label>Email address<input name="login" type="email" autocomplete="username" required autofocus value="<?=e($_POST['login']??'')?>" placeholder="you@example.com"></label><label>Password<span class="password-field"><input id="loginPassword" name="password" type="password" autocomplete="current-password" required placeholder="Enter your password"><button type="button" class="password-eye" data-password-toggle="loginPassword" aria-label="Show password" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.3-6.2 9.5-6.2 9.5 6.2 9.5 6.2-3.3 6.2-9.5 6.2S2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.7"/></svg></button></span></label><button class="btn auth-submit" type="submit">Sign in securely <span aria-hidden="true"><svg class="inline-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span></button></form>
    <div class="auth-footnote"><span class="auth-lock" aria-hidden="true"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg></span><span>Protected admin area<br><small>Your session is encrypted and private.</small></span></div>
  </div><div class="auth-copyright">© <?=date('Y')?> Shipra Chauhan SEO</div></section>
</main><script src="assets/admin.js?v=3" defer></script></body></html>
