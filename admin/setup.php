<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$count = (int)db()->query('SELECT COUNT(*) FROM admins')->fetchColumn();
$error = '';
if ($count > 0) { http_response_code(404); exit('Setup is already complete.'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');
    if (mb_strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter your name and a valid email address.';
    } elseif (strlen($password) < 12) {
        $error = 'Choose a password with at least 12 characters.';
    } elseif (!hash_equals($password, $confirmPassword)) {
        $error = 'The passwords do not match. Please check both fields.';
    } else {
        $stmt = db()->prepare('INSERT INTO admins (name,email,password_hash,is_super_admin) VALUES (?,?,?,1)');
        $stmt->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
        header('Location: login.php?setup=1');
        exit;
    }
}
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#fbf7f1"><title>Initial Admin Setup | Shipra SEO</title><link rel="stylesheet" href="assets/admin.css?v=9"></head>
<body class="admin-auth-page auth-setup"><main class="auth-layout">
  <aside class="auth-aside"><div class="auth-aside-inner"><a class="auth-brand" href="../index.html"><span class="brand-mark">S</span><span>Shipra SEO<small>ADMINISTRATION</small></span></a><div class="auth-message"><span class="auth-kicker">YOUR PRIVATE WORKSPACE</span><h2>Built for focus.<br><em>Ready for what’s next.</em></h2><p>Set up your administrator account to manage the stories and conversations that shape your site.</p></div><div class="setup-steps" aria-label="Setup steps"><span class="step-number">01</span><span class="step-rule"></span><span class="step-copy">CREATE YOUR<br>ADMIN ACCOUNT</span></div><div class="auth-aside-foot">ONE-TIME SECURE SETUP <span>·</span> NO PUBLIC REGISTRATION</div></div></aside>
  <section class="auth-main"><div class="auth-form-wrap setup-form-wrap"><div class="auth-mobile-brand"><a class="auth-brand" href="../index.html"><span class="brand-mark">S</span><span>Shipra SEO<small>ADMINISTRATION</small></span></a></div><div class="auth-heading"><span class="auth-kicker">FIRST-TIME SETUP <span class="setup-indicator"></span></span><h1>Create your account</h1><p>This creates the first Super Admin. Setup closes after the account is created.</p></div>
    <?php if($error):?><div class="alert alert-error auth-alert" role="alert"><?=e($error)?></div><?php endif;?>
    <form class="auth-form" method="post" autocomplete="on"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><label>Your name<input name="name" required minlength="2" autocomplete="name" value="<?=e($_POST['name']??'')?>" placeholder="Your full name"></label><label>Email address<input name="email" type="email" required autocomplete="email" value="<?=e($_POST['email']??'')?>" placeholder="you@example.com"></label><label>Create password <span class="field-hint">12+ characters</span><span class="password-field"><input id="setupPassword" name="password" type="password" minlength="12" required autocomplete="new-password" placeholder="Create a strong password"><button type="button" class="password-eye" data-password-toggle="setupPassword" aria-label="Show password" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.3-6.2 9.5-6.2 9.5 6.2 9.5 6.2-3.3 6.2-9.5 6.2S2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.7"/></svg></button></span></label><label>Confirm password<span class="password-field"><input id="confirmPassword" name="confirm_password" type="password" minlength="12" required autocomplete="new-password" placeholder="Enter the same password again"><button type="button" class="password-eye" data-password-toggle="confirmPassword" aria-label="Show password" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.3-6.2 9.5-6.2 9.5 6.2 9.5 6.2-3.3 6.2-9.5 6.2S2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.7"/></svg></button></span></label><button class="btn auth-submit" type="submit">Create Super Admin <span aria-hidden="true"><svg class="inline-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span></button></form>
    <div class="auth-footnote"><span class="auth-lock" aria-hidden="true"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg></span><span>One account. Full control.<br><small>Use a unique password you don’t use elsewhere.</small></span></div>
  </div><div class="auth-copyright">© <?=date('Y')?> Shipra Chauhan SEO</div></section>
</main><script src="assets/admin.js?v=3" defer></script></body></html>
