<?php
/**
 * Change guild logo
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
		$guild_leader = false;
		$account_players = $account_logged->getPlayersList();

		foreach($account_players as $player) {
			if($guild_leader_char->getId() == $player->getId()) {
				$guild_vice = true;
				$guild_leader = true;
				$level_in_guild = 3;
			}
		}

		if($guild_leader) {
			$max_image_size_b = setting('core.guild_image_size_kb') * 1024;
			$save_file_name = str_replace(' ', '_', strtolower($guild->getName()));
			$save_path = GUILD_IMAGES_DIR . $save_file_name;
			$allowed_ext = array_keys(IMAGES_MIME_TYPES);
			$allowedExtString = 'jpg, gif, png, bmp, webp, etc.';

			if(isset($_POST['todo']) && $_POST['todo'] == 'save')
			{
				$file = $_FILES['newlogo'];
				if(is_uploaded_file($file['tmp_name']))
				{
					if($file['size'] > $max_image_size_b) {
						$upload_errors[] = 'Uploaded image is too big. Size: <b>'.$file['size'].' bytes</b>, Max. size: <b>'.$max_image_size_b.' bytes</b>.';
					}

					$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
					if(!in_array($ext, $allowed_ext)) {
						$upload_errors[] = "Your file type is not allowed. Allowed file types: common image formats (<b>$allowedExtString</b>). Your file type: <b>$ext</b>.";
					}
				}
				else {
					$upload_errors[] = 'You didn\'t send file or file is too big. Limit: <b>'.setting('core.guild_image_size_kb').' KB</b>.';
				}

				if(empty($upload_errors)) {
					if(!move_uploaded_file($file['tmp_name'], $save_path.'.'.$ext)) {
						$upload_errors[] = "Sorry! Can't save your image.";
					}
				}

				if(empty($upload_errors))
				{
					$guild_logo = $guild->getCustomField('logo_name');
					$guild_logo = str_replace(array('..', '/', '\\'), array('','',''), $guild->getCustomField('logo_name'));
					if(empty($guild_logo) || !file_exists(GUILD_IMAGES_DIR . $guild_logo)) {
						$guild_logo = "default.gif";
					}

					if($guild_logo != "default.gif" && $guild_logo != $save_file_name.'.'.$ext) {
						unlink(GUILD_IMAGES_DIR . $guild_logo);
					}
				}

				//show errors or save file
				if(!empty($upload_errors)) {
					$twig->display('error_box.html.twig', array('errors' => $upload_errors));
				}
				else {
					success('Logo has been changed.');
					$guild->setCustomField('logo_name', $save_file_name.'.'.$ext);
				}
			}

			$guild_logo = $guild->getCustomField('logo_name');
			if(empty($guild_logo) || !file_exists(GUILD_IMAGES_DIR . $guild_logo)) {
				$guild_logo = 'default.gif';
			}

			$twig->display('guilds.change_logo.html.twig', array(
				'guild_logo' => $guild_logo,
				'guild' => $guild,
				'allowedExtString' => $allowedExtString,
			));

		}
		else {
			$errors[] = 'You are not a leader of guild <b>' . escapeHtml($guild_name) . '</b>!';
		}
	}
	else
	{
		$errors[] = 'You are not logged. You can\'t manage guild.';
	}
}
if(!empty($errors)) {
	$twig->display('error_box.html.twig', array('errors' => $errors));

	$twig->display('guilds.back_button.html.twig', array(
		'new_line' => true,
		'action' => getLink('guilds')
	));
}
?>
