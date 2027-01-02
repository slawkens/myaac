<?php
defined('MYAAC') or die('Direct access not allowed!');

use MyAAC\TwoFactorAuth\Gateway\EmailAuthGateway;

require __DIR__ . '/../_base.php';

$from = $_POST['from'] ?? 'login';
if (!in_array($from, ['login', 'enable'])) {
	$errors[] = 'Invalid request!';
}
elseif (!setting('core.mail_enabled') || !setting('core.account_two_factor_email')) {
	$errors[] = 'Account Two-Factor E-Mail Authentication is disabled.';
}
elseif (!$account_logged->isLoaded()) {
	$errors[] = 'Please login first.';
}
elseif ($twoFactorAuth->isActive() && $from === 'enable') {
	$errors[] = 'Two-Factor Authentication is already enabled on your account';
}
elseif ($twoFactorAuth->hasRecentEmailCode()) {
	$errors[] = sprintf('Sorry, one email per %d minutes', EmailAuthGateway::RESEND_INTERVAL / 60);
}

if (empty($errors)) {
	$twoFactorAuth->resendEmailCode();
	success('E-Mail code sent! Please check your inbox and SPAM folder.');
}
else {
	$twig->display('error_box.html.twig',  ['errors' => $errors]);
}

$login_account = $_POST['account_login'] ?? '';
$login_password = $_POST['password_login'] ?? '';
$remember_me = isset($_POST['remember_me']);

$twig->display("account/two-factor/email/$from.html.twig", [
	'account_login' => $login_account,
	'password_login' => $login_password,
	'remember_me' => $remember_me,
]);
