<?php

namespace MyAAC\TwoFactorAuth\Gateway;

use MyAAC\Models\AccountTwoFactorEMailCode;
use MyAAC\TwoFactorAuth\Interface\AuthGatewayInterface;

class EmailAuthGateway extends BaseAuthGateway implements AuthGatewayInterface
{
	const VALID_UNTIL = 60 * 60; // 1 hour
	const RESEND_INTERVAL = 15 * 60; // 15 minutes

	public function isCodeValid(string $code): bool
	{
		return AccountTwoFactorEMailCode
			::where('account_id', '=', $this->account->getKey())
			->where('code', $code)
			->where('created_at', '>', date('Y-m-d H:i:s', time() - self::VALID_UNTIL))
			->first() !== null;
	}
}

