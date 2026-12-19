<?php
/**
 * Cleanup guilds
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
	$errors[] = "You are not logged in. You can't cleanup guilds.";

	$twig->display('error_box.html.twig', ['errors' => $errors]);
	$twig->display('guilds.back_button.html.twig');
	return;
}

$guilds_list = new OTS_Guilds_List();
$guilds_list->init();
if(count($guilds_list) > 0) {
	/** @var OTS_Guild $guild */
	foreach($guilds_list as $guild) {
		$error = false;
		/** @var OTS_Player $leader */
		$leader = $guild->getOwner();
		if($leader->isLoaded()) {
			$leader_rank = $leader->getRank();
			if($leader_rank->isLoaded()) {
				if($leader_rank->isLoaded()) {
					$leader_guild = $leader_rank->getGuild();
					if($leader_guild->isLoaded()) {
						if($leader_guild->getId() != $guild->getId()) {
							$error = true;
						}
					}
					else {
						$error = true;
					}
				}
				else {
					$error = true;
				}
			}
			else {
				$error = true;
			}
		}
		else {
			$error = true;
		}

		if($error) {
			$deleted_guilds[] = $guild->getName();
			$status = delete_guild($guild->getId());
		}
	}
	
	echo "<b>Deleted guilds (leaders of this guilds are not members of this guild [fix bugged guilds]):</b>";
	if(!empty($deleted_guilds)) {
		foreach($deleted_guilds as $guild) {
			echo "<li>" . escapeHtml($guild) . "</li>";
		}
	}
}
else {
	echo "0 guilds found.";
}

$twig->display('guilds.back_button.html.twig');
