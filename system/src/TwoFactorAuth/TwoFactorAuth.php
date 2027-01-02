<?php
/**
 * @package   MyAAC
 * @author    Slawkens <slawkens@gmail.com>
 * @copyright 2026 MyAAC
 * @link      https://my-aac.org
 */
namespace MyAAC\TwoFactorAuth;

use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;
use Carbon\CarbonInterval;
use MyAAC\Models\Account;
use MyAAC\Models\AccountTwoFactorEMailCode;
use MyAAC\TwoFactorAuth\Gateway\AppAuthGateway;
use MyAAC\TwoFactorAuth\Gateway\EmailAuthGateway;
use MyAAC\TwoFactorAuth\TrustedDevice;
use OTPHP\TOTP;

class TwoFactorAuth
{
	const TYPE_NONE = 0;
	const TYPE_EMAIL = 1;
	const TYPE_APP = 2;
	// maybe later
	//const TYPE_SMS = 3;

	private static self $instance;

	private Account $account;
	private int $authType;
	private EmailAuthGateway|AppAuthGateway $authGateway;

	public function __construct(Account|int $account)
	{
		global $db;

		if (is_int($account)) {
			$columns = ['id', 'email', 'two_factor_type', 'two_factor_secret'];
			if ($db->hasColumn('accounts', 'secret')) {
				$columns[] = 'secret';
			}

			$this->account = Account::find($account, $columns);
		}
		else {
			$this->account = $account;
		}

		$this->authType = (int)$this->account->two_factor_type;
		$this->setAuthGateway($this->authType);
	}

	public static function getInstance($account = null): self
	{
		if (!isset(self::$instance)) {
			self::$instance = new self($account);
		}

		return self::$instance;
	}

	public function process(string $login_account, string $login_password, bool $remember_me, string $code): bool
	{
		global $twig;

		if (!$this->isActive() || (!setting('core.account_two_factor_app') && !setting('core.account_two_factor_email'))) {
			return true;
		}

		if (TrustedDevice::isBrowserTrusted($this->account->getKey())) {
			// The device is trusted, no need for further 2FA checks.

			TrustedDevice::clear(); // clear old entries, such as expired trusted devices
			TrustedDevice::updateLastLogin($this->account->getKey(), null, TrustedDevice::getUserAgent());

			return true;
		}

		$authTypeString = 'app';
		if ($this->authType == self::TYPE_EMAIL) {
			$authTypeString = 'email';
		}

		$view = "account/two-factor/$authTypeString/login.html.twig";
		if (defined('MYAAC_ADMIN')) {
			$view = "account/two-factor/admin.login.html.twig";
		}

		$params = [
			'account_login' => $login_account,
			'password_login' => $login_password,
			'remember_me' => $remember_me,

			'authTypeString' => $authTypeString,
			'trustedDeviceDurationDays' => TrustedDevice::DURATION_DAYS,
		];

		if (empty($code)) {
			if ($this->authType == self::TYPE_EMAIL) {
				if (!$this->hasRecentEmailCode()) {
					$this->resendEmailCode();
				}
			}

			define('HIDE_LOGIN_BOX', true);
			$twig->display($view, $params);

			return false;
		}

		if ($this->getAuthGateway()->isCodeValid($code)) {
			if ($this->authType === self::TYPE_EMAIL) {
				$this->deleteOldCodes();
			}

			if (isset($_POST['save-trusted-device']) && $_POST['save-trusted-device'] == '1') {
				TrustedDevice::register($this->account->getKey(), TrustedDevice::TYPE_WEBSITE);
			}

			return true;
		}

		// one mail per 10 minutes
		$lastAttemptFailedEmail = getSession('two_factor_last_attempt_failed_email') ?? 0;
		if (setting('core.mail_enabled') && $lastAttemptFailedEmail < time() - 10 * 60) {
			$mailBody = $twig->render('mail.account.two-factor.email-code.wrong-attempt.html.twig');

			if (!_mail($this->account->email, configLua('serverName') . ' - Failed Two-Factor Authentication Attempt', $mailBody)) {
				error('An error occurred while sending email. For Admin: More info can be found in system/logs/mailer-error.log');
			}
			else {
				setSession('two_factor_last_attempt_failed_email', time());
			}
		}

		define('HIDE_LOGIN_BOX', true);

		if ($this->authType == self::TYPE_APP) {
			$errors[] = 'The token is invalid!';
		}
		else {
			$errors[] = 'Invalid E-Mail code!';
		}

		if (!defined('MYAAC_ADMIN')) {
			$twig->display('error_box.html.twig', ['errors' => $errors]);
		}

		$twig->display($view, array_merge($params, [
			'errors' => $errors,
			'wrongCode' => true,
		]));

		return false;
	}

	public function processClientLogin($code, string $trustedDeviceToken, string $operatingSystem, string &$error, &$errorCode): bool
	{
		if (!$this->isActive() || (!setting('core.account_two_factor_app') && !setting('core.account_two_factor_email'))) {
			return true;
		}

		if (TrustedDevice::isClientTrusted($this->account->getKey(), $trustedDeviceToken, $operatingSystem)) {
			// The device is trusted, no need for further 2FA checks.

			TrustedDevice::clear(); // clear old entries, such as expired trusted devices
			TrustedDevice::updateLastLogin($this->account->getKey(), $trustedDeviceToken, $operatingSystem);

			return true;
		}

		if ($this->authType == self::TYPE_EMAIL) {
			$errorCode = 8;
		}

		if ($code === false) {
			$error = 'Submit a valid two-factor authentication token.';

			if ($this->authType == self::TYPE_EMAIL) {
				if (!$this->hasRecentEmailCode()) {
					$this->resendEmailCode();
				}
			}

			return false;
		}

		if (!$this->getAuthGateway()->isCodeValid($code)) {
			$error = 'Two-Factor Authentication failed, token is wrong.';

			return false;
		}

		if ($this->authType === self::TYPE_EMAIL) {
			$this->deleteOldCodes();
		}

		if (!empty($trustedDeviceToken) && !empty($operatingSystem)) {
			TrustedDevice::register($this->account->getKey(), TrustedDevice::TYPE_CLIENT, $trustedDeviceToken, $operatingSystem);
		}

		return true;
	}

	public function setAuthGateway(int $authType): void
	{
		if ($authType === self::TYPE_EMAIL) {
			$this->authGateway = new EmailAuthGateway($this->account, $this);
		}
		else if ($authType === self::TYPE_APP) {
			$this->authGateway = new AppAuthGateway($this->account, $this);
		}
	}

	public function getAccountManageViews(): array
	{
		if ($this->authType == self::TYPE_EMAIL) {
			$twoFactorView = 'account/two-factor/main.protected.html.twig';
			$twoFactorView2 = 'account/two-factor/email/manage.connected.html.twig';
		}
		elseif ($this->authType == self::TYPE_APP) {
			$twoFactorView = 'account/two-factor/app/manage.connected.html.twig';
			$twoFactorView2 = 'account/two-factor/main.protected.html.twig';
		}
		else {
			$twoFactorView = 'account/two-factor/app/manage.enable.html.twig';
			$twoFactorView2 = 'account/two-factor/email/manage.enable.html.twig';
		}

		return [$twoFactorView, $twoFactorView2];
	}

	public function enable(int $type): void
	{
		$this->account->two_factor_type = $type;
		$this->account->save();

		$this->authType = $type;
	}

	public function disable(): void
	{
		global $db;

		if ($db->hasColumn('accounts', 'secret')) {
			$this->account->secret = null;
		}

		$this->account->two_factor_type = self::TYPE_NONE;
		$this->account->two_factor_secret = '';

		$this->account->save();

		TrustedDevice::removeAll($this->account->getKey());
		$this->authType = self::TYPE_NONE;
	}

	public function isActive(?int $authType = null): bool
	{
		if ($authType !== null) {
			return $this->authType === $authType;
		}

		return $this->authType != self::TYPE_NONE;
	}

	public function getAuthType(): int {
		return $this->authType;
	}

	public function getAuthGateway(): AppAuthGateway|EmailAuthGateway  {
		return $this->authGateway;
	}

	public function hasRecentEmailCode(int $since = EmailAuthGateway::RESEND_INTERVAL): bool {
		return AccountTwoFactorEMailCode::where('account_id', '=', $this->account->getKey())->where('created_at', '>', date('Y-m-d H:i:s', time() - $since))->first() !== null;
	}

	public function deleteOldCodes(): void {
		AccountTwoFactorEMailCode::where('account_id', '=', $this->account->getKey())->delete();
	}

	public function initTOTP(string $secret): TOTP
	{
		$otp = TOTP::createFromSecret($secret);

		$otp->setLabel($this->account->email);
		$otp->setIssuer(configLua('serverName'));

		return $otp;
	}

	public function appDisplayEnable(string $secret, ?TOTP $otp = null, array $errors = []): void
	{
		global $twig;

		if ($otp === null) {
			$otp = $this->initTOTP($secret);
		}

		$renderer = new GDLibRenderer(250);
		$writer = new Writer($renderer);
		$qr = $writer->writeString($otp->getProvisioningUri());

		$twig->display('account/two-factor/app/enable.html.twig', [
			'qr' => base64_encode($qr),
			'secret' => $secret,
			'errors' => $errors,
		]);
	}

	public function resendEmailCode(): void
	{
		global $twig;

		$newCode = generateRandomString(6, true, false, true);

		$mailBody = $twig->render('mail.account.two-factor.email-code.html.twig', [
			'code' => $newCode,
			'validUntil' => CarbonInterval::seconds(EmailAuthGateway::VALID_UNTIL)->cascade()->forHumans(),
		]);

		if (!_mail($this->account->email, configLua('serverName') . ' - Requested Authentication Email Code', $mailBody)) {
			error('An error occurred while sending email. For Admin: More info can be found in system/logs/mailer-error.log');
			return;
		}

		AccountTwoFactorEMailCode::create([
			'account_id' => $this->account->getKey(),
			'code' => $newCode,
		]);
	}
}
