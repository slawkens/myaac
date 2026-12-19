<?php
/**
 * Cleanup players
 *
 * @package   MyAAC
 * @author    Gesior <jerzyskalski@wp.pl>
 * @author    Slawkens <slawkens@gmail.com>
 * @copyright 2019 MyAAC
 * @link      https://my-aac.org
 */
defined('MYAAC') or die('Direct access not allowed!');

require __DIR__ . '/base.php';

if(!$logged) {
	$errors[] = "You are not logged in. You can't cleanup players.";

	$twig->display('error_box.html.twig', ['errors' => $errors]);
	$twig->display('guilds.back_button.html.twig');
	return;
}

if(admin()) {
	$players_list = new OTS_Players_List();
	$players_list->init();
}
else {
	$players_list = $account_logged->getPlayersList();
}

if(count($players_list) > 0) {
	foreach($players_list as $player) {
		/** @var OTS_Player $player */
		$player_rank = $player->getRank();
		if($player_rank->isLoaded()) {
			if($player_rank->isLoaded()) {
				$rank_guild = $player_rank->getGuild();
				if(!$rank_guild->isLoaded()) {
					$player->setRank();
					$player->setGuildNick('');
					$changed_ranks_of[] = $player->getName();
					$deleted_ranks[] = 'ID: '.$player_rank->getId().' - '.$player_rank->getName();
					$player_rank->delete();
				}
			}
			else {
				$player->setRank();
				$player->setGuildNick('');
				$changed_ranks_of[] = $player->getName();
			}

		}
	}

	echo "<b>Deleted ranks (this ranks guilds doesn't exist [bug fix]):</b>";
	if(!empty($deleted_ranks)) {
		foreach ($deleted_ranks as $rank) {
			echo "<li>" . escapeHtml($rank) . "</li>";
		}
	}
	echo "<BR /><BR /><b>Changed ranks of players (rank or guild of rank doesn't exist [bug fix]):</b>";

	if(!empty($changed_ranks_of)) {
		foreach ($changed_ranks_of as $name) {
			echo "<li>" . escapeHtml($name) . "</li>";
		}
	}
}
else
	echo "0 players found.";

$twig->display('guilds.back_button.html.twig');
