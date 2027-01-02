<?php

use MyAAC\TwoFactorAuth\TwoFactorAuth;

defined('MYAAC') or die('Direct access not allowed!');

require __DIR__ . '/../_base.php';

if (!setting('core.mail_enabled') || !setting('core.account_two_factor_email')) {
	$errors[] = 'Two-Factor E-Mail Authentication is not enabled on this server.';
}
elseif (!$account_logged->isLoaded()) {
	$errors[] = 'Please login first.';
}
elseif ($twoFactorAuth->isActive()) {
	$errors[] = 'Two-Factor Authentication is already enabled on your account.';
}

if (!empty($errors)) {
	$twig->display('error_box.html.twig', ['errors' => $errors]);
	return;
}

if (!$twoFactorAuth->hasRecentEmailCode()) {
	$twoFactorAuth->resendEmailCode();
}

if (isset($_POST['save'])) {
	if (!empty($code)) {
		$twoFactorAuth->setAuthGateway(TwoFactorAuth::TYPE_EMAIL);
		if ($twoFactorAuth->getAuthGateway()->isCodeValid($code)) {
			$serverName = configLua('serverName');

			$twoFactorAuth->enable(TwoFactorAuth::TYPE_EMAIL);
			$twoFactorAuth->deleteOldCodes();

			$twig->display('success.html.twig', [
				'title' => 'Email Code Authentication Activated',
				'description' => sprintf('You have successfully activated <b>email code authentication</b> for your account. This means an <b>email code</b> will be sent to the email address assigned to your account whenever you try to log in to the %s client or the %s website. In order to log in, you will need to enter the <b>most recent email code</b> you have received.', $serverName, $serverName)
			]);

			return;
		}
		else {
			$errors[] = 'Invalid email code!';
		}
	}
}

if (!empty($errors)) {
	$twig->display('error_box.html.twig', ['errors' => $errors]);
}

$twig->display('account/two-factor/email/enable.html.twig', ['wrongCode' => count($errors) > 0]);
