<?php

namespace MyAAC\Server;

use MyAAC\Cache\Cache;

class ExpStages
{
	private static array $stages = [];

	public static function get() {
		if (count(self::$stages) == 0) {
			self::$stages = Cache::remember('exp_stages', 10 * 60, function () {
				if (file_exists(config('server_path') . TOML\ExpStages::FILE)) {
					$expStages = new TOML\ExpStages();
				}
				elseif (file_exists(config('data_path') . XML\ExpStages::FILE)) {
					$expStages = new XML\ExpStages();
				}
				elseif (file_exists(config('data_path') . Lua\ExpStages::FILE)) {
					$expStages = new Lua\ExpStages();
				}
				else {
					return [];
				}

				$expStages->load();

				$stages = $expStages->get();

				foreach ($stages as &$stage) {
					$stage['minlevel'] = (int) ($stage['minlevel'] ?? '');
					$stage['maxlevel'] = !empty($stage['maxlevel']) ? (int) $stage['maxlevel'] : null;
					$stage['levels'] = $stage['minlevel'] . (empty($stage['maxlevel']) ? '+' : '-' . $stage['maxlevel']);
				}

				return $stages;
			});
		}

		return self::$stages;
	}
}
