<?php
/**
 * List of guilds
 *
 * @package   MyAAC
 * @author    Gesior <jerzyskalski@wp.pl>
 * @author    Slawkens <slawkens@gmail.com>
 * @author    whiteblXK
 * @copyright 2019 MyAAC
 * @link      https://my-aac.org
 */
defined('MYAAC') or die('Direct access not allowed!');

require __DIR__ . '/base.php';

$guilds_list = new OTS_Guilds_List();
$guilds_list->orderBy('name');

$guilds = [];
if(count($guilds_list) > 0) {
	/**
	 * @var OTS_Guild $guild
	 */
	$world = \MyAAC\MultiWorld::selected();
	foreach ($guilds_list as $guild) {
		if ($world !== null && (int)$guild->getCustomField('world_id') !== $world) {
			continue;
		}
		$guild_logo = $guild->getCustomField('logo_name');
		if (empty($guild_logo) || !file_exists(GUILD_IMAGES_DIR . $guild_logo)) {
			$guild_logo = 'default.gif';
		}

		$description = $guild->getCustomField('description');
		$description_with_lines = str_replace(["\r\n", "\n", "\r"], '<br />', $description, $count);
		if ($count < setting('core.guild_description_lines_limit')) {
			$description = nl2br($description);
		}

		$guildName = $guild->getName();
		$guilds[] = [
			'name' => $guildName,
			'world' => \MyAAC\MultiWorld::enabled() ? \MyAAC\MultiWorld::name($guild->getCustomField('world_id')) : null,
			'logo' => $guild_logo,
			'link' => getGuildLink($guildName, false),
			'description' => $description
		];
	}
}

$twig->display('world.select.html.twig');
$twig->display('guilds.list.html.twig', [
	'guilds' => $guilds,
	'isAdmin' => admin(),
]);
