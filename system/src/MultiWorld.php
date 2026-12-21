<?php
/**
 * Multi-world support (TFS multi-world servers).
 *
 * A multi-world server keeps one database for several worlds, each run by its own
 * game process. The `worlds` table lists them (id, name, ip, port, port_status);
 * characters, houses, guilds and the online list carry a `world_id`. Accounts, coins
 * and premium are shared by every world.
 *
 * The site works on every world at once ("All worlds") or on one, chosen by the
 * visitor with the world selector (?world=<id>, remembered in the session).
 *
 * @package   MyAAC
 * @link      https://my-aac.org
 */

namespace MyAAC;

class MultiWorld
{
	private static ?array $worlds = null;

	/**
	 * Whether the database is a multi-world one with more than one world.
	 */
	public static function enabled(): bool
	{
		return count(self::worlds()) > 1;
	}

	/**
	 * The worlds, keyed by id: ['id', 'name', 'ip', 'port', 'port_status'].
	 * Empty when the database has no `worlds` table.
	 */
	public static function worlds(): array
	{
		if (self::$worlds !== null) {
			return self::$worlds;
		}

		global $db;
		self::$worlds = [];
		if (!isset($db) || !$db->hasTable('worlds') || !$db->hasColumn('players', 'world_id')) {
			return self::$worlds;
		}

		$columns = ['id', 'name'];
		foreach (['ip', 'port', 'port_status'] as $column) {
			if ($db->hasColumn('worlds', $column)) {
				$columns[] = $column;
			}
		}

		$query = $db->query('SELECT `' . implode('`, `', $columns) . '` FROM `worlds` ORDER BY `id`');
		foreach ($query ? $query->fetchAll() : [] as $row) {
			self::$worlds[(int)$row['id']] = [
				'id' => (int)$row['id'],
				'name' => $row['name'],
				'ip' => $row['ip'] ?? '',
				'port' => (int)($row['port'] ?? 0),
				'port_status' => (int)($row['port_status'] ?? 0),
			];
		}

		return self::$worlds;
	}

	/**
	 * Whether a character name is checked against every world (the default) or only
	 * against its own world (setting core.multiworld_unique_names off).
	 */
	public static function uniqueNames(): bool
	{
		return !self::enabled() || (bool)setting('core.multiworld_unique_names');
	}

	public static function exists($id): bool
	{
		return is_numeric($id) && isset(self::worlds()[(int)$id]);
	}

	public static function name($id): string
	{
		$worlds = self::worlds();
		if (isset($worlds[(int)$id])) {
			return $worlds[(int)$id]['name'];
		}

		return (string)configLua('serverName');
	}

	/**
	 * The world the visitor chose, or null for every world. ?world=<id> chooses one
	 * and ?world=0 every world; the choice stays for the session.
	 */
	public static function selected(): ?int
	{
		if (!self::enabled()) {
			return null;
		}

		if (isset($_GET['world']) && is_numeric($_GET['world'])) {
			$world = (int)$_GET['world'];
			$world = self::exists($world) ? $world : 0;
			setSession('world', $world);
			return $world ?: null;
		}

		$world = getSession('world');
		return self::exists($world) ? (int)$world : null;
	}

	/**
	 * A world sent by a form or a link (?world=<id>), or null when absent or unknown.
	 */
	public static function requested(string $key = 'world'): ?int
	{
		$value = $_REQUEST[$key] ?? null;
		return self::exists($value) ? (int)$value : null;
	}
}
