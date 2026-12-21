<?php
/**
 * Create guild
 *
 * @package   MyAAC
 * @author    Gesior <jerzyskalski@wp.pl>
 * @author    Slawkens <slawkens@gmail.com>
 * @copyright 2019 MyAAC
 * @link      https://my-aac.org
 */
defined('MYAAC') or die('Direct access not allowed!');

use MyAAC\Models\GuildRank;

require __DIR__ . '/base.php';

$guild_name = isset($_POST['guild']) ? urldecode($_POST['guild']) : NULL;
$name = isset($_POST['name']) ? stripslashes($_POST['name']) : NULL;
$todo = isset($_POST['todo']) ? $_POST['todo'] : NULL;
if(!$logged) {
	$errors[] = "You are not logged in. You can't create guild.";
}

$configLuaFreePremium = configLua('freePremium');
$freePremium = (isset($configLuaFreePremium) && getBoolean($configLuaFreePremium));

$array_of_player_nig = [];
if(empty($errors)) {
	$account_players = $account_logged->getPlayersList(false);
	foreach($account_players as $_player) {
		/** @var OTS_Player $_player */
		$player_rank = $_player->getRank();
		if(!$player_rank->isLoaded()) {
			if($_player->getLevel() >= setting('core.guild_need_level')) {
				if(!setting('core.guild_need_premium') || $account_logged->isPremium() || $freePremium) {
					// multi-world: the same name can be on the account in two worlds
					$array_of_player_nig[$_player->getId()] = $_player->getName() . (\MyAAC\MultiWorld::enabled() ? ' (' . \MyAAC\MultiWorld::name($_player->getWorldId()) . ')' : '');
				}
			}
		}
	}
}

if(empty($todo)) {
	if(count($array_of_player_nig) == 0) {
		$errors[] = 'On your account all characters are in guilds, have too low level to create new guild' . (setting('core.guild_need_premium') ? " or you don't have a premium account" : '') . '.';
	}
}

if($todo == 'save') {
	if(!Validator::guildName($guild_name)) {
		$errors[] = Validator::getLastError();
		$guild_name = '';
	}

	/** @var OTS_Player $player */
	if(empty($errors)) {
		// the form sends the character id (names repeat across worlds)
		$player = new OTS_Player();
		if (is_numeric($name)) {
			$player->load((int)$name);
		}
		elseif (Validator::characterName($name)) {
			$player->find($name);
		}
		if(!$player->isLoaded()) {
			$errors[] = "Character <b>" . escapeHtml($name) . "</b> doesn't exist.";
		}
		else {
			$name = $player->getName();
		}
	}

	if(empty($errors)) {
		$guild = new OTS_Guild();
		$guild->find($guild_name, \MyAAC\MultiWorld::enabled() ? (int)$player->getWorldId() : null);
		if($guild->isLoaded()) {
			$errors[] = 'Guild <b>'.escapeHtml($guild_name).'</b> already exist. Select other name.';
		}
	}

	if(empty($errors) && $player->isDeleted()) {
		$errors[] = "Character <b>" . escapeHtml($name) . "</b> has been deleted.";
	}

	if(empty($errors)) {
		$bad_char = true;
		if (isset($array_of_player_nig[$player->getId()])) {
			$bad_char = false;
		}
		if($bad_char) {
			$errors[] = "Character <b>" . escapeHtml($name) . "</b> isn't on your account or is already in guild.";
		}
	}

	if(empty($errors)) {
		if($player->getLevel() < setting('core.guild_need_level')) {
			$errors[] = "Character <b>" . escapeHtml($name) . "</b> has too low level. To create guild you need character with level <b>" . setting('core.guild_need_level') . "</b>.";
		}
		if(setting('core.guild_need_premium') && !$account_logged->isPremium() && !$freePremium) {
			$errors[] = "Character <b>" . escapeHtml($name) . "</b> is on FREE account. To create guild you need PREMIUM account.";
		}
	}
}

if(!empty($errors)) {
	$twig->display('error_box.html.twig', ['errors' => $errors]);
	unset($todo);
}

if(isset($todo) && $todo == 'save')
{
	$new_guild = new OTS_Guild();
	$new_guild->setCreationData(time());
	$new_guild->setName($guild_name);
	$new_guild->setOwner($player);
	if (\MyAAC\MultiWorld::enabled()) {
		$new_guild->setWorldId((int)$player->getWorldId());
	}
	$new_guild->save();
	$new_guild->setCustomField('description', setting('core.guild_description_default'));

	if ($db->hasTable('guild_ranks')) {
		if (!GuildRank::where('guild_id', $new_guild->getId())->first()) {
			$ranks = [
				['level' => 3, 'name' => 'the Leader'],
				['level' => 2, 'name' => 'a Vice-Leader'],
				['level' => 1, 'name' => 'a Member'],
			];

			foreach ($ranks as $rank) {
				GuildRank::create([
					'guild_id' => $new_guild->getId(),
					'name' => $rank['name'],
					'level' => $rank['level'],
				]);
			}
		}
	}

	$ranks = $new_guild->getGuildRanksList();
	$ranks->orderBy('level', POT::ORDER_DESC);
	foreach($ranks as $rank) {
		/** @var OTS_GuildRank $rank */
		if($rank->getLevel() == 3) {
			$player->setRank($rank);
		}
	}

	$twig->display('guilds.create.success.html.twig', [
		'guild_name' => $guild_name,
		'leader_name' => $player->getName()
	]);
}
else {
	asort($array_of_player_nig);
	$twig->display('guilds.create.html.twig', [
		'players' => $array_of_player_nig
	]);
}
