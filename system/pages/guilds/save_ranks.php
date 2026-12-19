<?php
/**
 * Save ranks
 *
 * @package   MyAAC
 * @author    Gesior <jerzyskalski@wp.pl>
 * @author    Slawkens <slawkens@gmail.com>
 * @copyright 2019 MyAAC
 * @link      https://my-aac.org
 */
defined('MYAAC') or die('Direct access not allowed!');

require __DIR__ . '/base.php';

$guild_name = isset($_REQUEST['guild']) ? urldecode($_REQUEST['guild']) : null;
if(!Validator::guildName($guild_name)) {
	$errors[] = Validator::getLastError();
}

if(empty($errors)) {
	$guild = new OTS_Guild();
	$guild->find($guild_name);
	if(!$guild->isLoaded()) {
		$errors[] = "Guild with name <b>" . escapeHtml($guild_name) . "</b> doesn't exist.";
	}
}

if(empty($errors)) {
	if($logged) {
		$guild_leader_char = $guild->getOwner();
		$rank_list = $guild->getGuildRanksList();
		$rank_list->orderBy('level', POT::ORDER_DESC);
		$guild_leader = false;
		$account_players = $account_logged->getPlayersList();

		foreach($account_players as $_player) {
			/** @var OTS_Player $_player */
			if($guild_leader_char->getId() == $_player->getId()) {
				$guild_vice = true;
				$guild_leader = true;
				$level_in_guild = 3;
			}
		}

		if($guild_leader) {
			foreach($rank_list as $rank) {
				/** @var OTS_GuildRank $rank */
				$rank_id = $rank->getId();
				$name = $_REQUEST[$rank_id.'_name'];
				$level = (int) $_REQUEST[$rank_id.'_level'];
				if(Validator::rankName($name)) {
					$rank->setName($name);
				}
				else {
					$errors[] = Validator::getLastError() . ' Rank ID <b>' . escapeHtml($rank_id) . '</b>.';
				}
				if($level > 0 && $level < 4) {
					$rank->setLevel($level);
				}
				else {
					$errors[] = 'Invalid rank level. Contact with admin. Rank ID <b>' . escapeHtml($rank_id) . '</b>.';
				}

				$rank->save();
			}

			//show errors or redirect
			if(empty($errors)) {
				header("Location: " . getLink('guilds') . "?action=manager&guild=".$guild->getName());
			}
		}
		else {
			$errors[] = 'You are not a leader of guild!';
		}
	}
	else {
		$errors[] = "You are not logged. You can't manage guild.";
	}
}

if(!empty($errors)) {
	$twig->display('error_box.html.twig', ['errors' => $errors]);
}
