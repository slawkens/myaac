<?php
/**
 * Validator class
 *
 * @package   MyAAC
 * @author    Slawkens <slawkens@gmail.com>
 * @copyright 2019 MyAAC
 * @link      https://my-aac.org
 */

namespace MyAAC;

use MyAAC\Models\Monster;
use MyAAC\Models\Spell;

class Validator
{
	private static $lastError = '';
	public static function number($number) {
		if(!preg_match("/^([0-9]+)$/", $number)) {
			self::$lastError = 'Invalid number format.';
			return false;
		}

		return true;
	}

	/**
	 * Validate account id
	 * Id lenght must be 6-10 chars
	 *
	 * @param string $id Account id to check
	 * @return bool Is account name valid?
	 */
	public static function accountId($id)
	{
		if(!isset($id[0]))
		{
			self::$lastError = 'Please enter your account number!';
			return false;
		}

		if(!Validator::number($id)) {
			self::$lastError = 'Invalid account number format. Please use only numbers 0-9.';
			return false;
		}

		$length = strlen($id);
		if($length < 6)
		{
			self::$lastError = 'Account is too short (min. 6 chars).';
			return false;
		}

		if($length > 10)
		{
			self::$lastError = 'Account is too long (max. 10 chars).';
			return false;
		}

		return true;
	}

	/**
	 * Validate account name
	 * Name lenght must be 3-32 chars
	 *
	 * @param string $name Account name to check
	 * @return bool Is account name valid?
	 */
	public static function accountName($name)
	{
		if(!isset($name[0]))
		{
			self::$lastError = 'Please enter your account name!';
			return false;
		}

		$length = strlen($name);
		if($length < 3)
		{
			self::$lastError = 'Account name is too short (min. 3 chars).';
			return false;
		}

		if($length > 32)
		{
			self::$lastError = 'Account name is too long (max. 32 chars).';
			return false;
		}

		if(preg_match('/ {2,}/', $name))
		{
			self::$lastError = 'Invalid account name format. Use only A-Z and numbers 0-9 and no double spaces.';
			return false;
		}

		if(!preg_match("/^[A-Z0-9]+$/i", $name))
		{
			self::$lastError = 'Invalid account name format. Use only A-Z and numbers 0-9.';
			return false;
		}

		return true;
	}

	/**
	 * Advanced mail validator
	 *
	 * @param string $email
	 * @return bool Is email valid?
	 */
	public static function email($email) {
		if(empty($email)) {
			self::$lastError = 'Please enter your new email address.';
			return false;
		}

		if(strlen($email) > 255) {
			self::$lastError = 'E-mail is too long (max. 255 chars).';
			return false;
		}

		if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
			self::$lastError = 'Invalid e-mail format.';
			return false;
		}

		// FILTER_VALIDATE_EMAIL accepts quoted local parts (RFC 5321), like "<b>x</b>"@example.com.
		// The address is printed in several places (admin panel, mailer), so only allow a conservative format.
		if (!preg_match('/^[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+$/D', $email)) {
			self::$lastError = 'Invalid e-mail format.';
			return false;
		}

		if(setting('core.account_mail_block_plus_sign')) {
			$explode = explode('@', $email);
			if(isset($explode[0]) && (strpos($explode[0],'+') !== false)) {
				self::$lastError = 'Please do not use plus (+) sign in your e-mail.';
				return false;
			}
		}

		return true;
	}

	/**
	 * Validate account password
	 * Name lenght must be 3-32 chars
	 *
	 * @param string $password Password to check
	 * @return bool Is password valid?
	 */
	public static function password($password)
	{
		if (!isset($password[0])) {
			self::$lastError = 'Please enter the password.';
			return false;
		}

		if (strlen($password) < 8 || strlen($password) > 29) {
			self::$lastError = 'The password must have at least 8 and maximum 29 letters!';
			return false;
		}

		if(!preg_match('/[a-zA-Z]/', $password)) {
			self::$lastError = 'The password must contain at least one letter A-Z or a-z!';
			return false;
		}

		if(!preg_match('/[0-9]/', $password)) {
			self::$lastError = 'The password must contain at least one number!';
			return false;
		}

		return true;
	}

	/**
	 * Validate character name.
	 * Name lenght must be 3-25 chars
	 *
	 * @param  string $name Name to check
	 * @return bool Is name valid?
	 */
	public static function characterName($name)
	{
		if(empty($name)) {
			self::$lastError = 'Please enter character name.';
			return false;
		}

		// installer doesn't know settings yet
		// that's why we need to ignore the nulls
		if(defined('MYAAC_INSTALL')) {
			$minLength = 4;
			$maxLength = 21;
		}
		else {
			$minLength = setting('core.create_character_name_min_length');
			$maxLength = setting('core.create_character_name_max_length');
		}

		$length = strlen($name);
		if($length < $minLength)
		{
			self::$lastError = "Character name is too short. Min. length <b>$minLength</b> characters.";
			return false;
		}

		if($length > $maxLength)
		{
			self::$lastError = "Character name is too long. Max. length <b>$maxLength</b> characters.";
			return false;
		}

		if(strspn($name, "qwertyuiopasdfghjklzxcvbnmQWERTYUIOPASDFGHJKLZXCVBNM ") != $length)
		{
			self::$lastError = "This name contains invalid letters. Please use only A-Z, a-z and space!";
			return false;
		}

		if(preg_match('/ {2,}/', $name))
		{
			self::$lastError = 'Invalid character name format. Use only A-Z, a-z and no double spaces.';
			return false;
		}

		return true;
	}

	/**
	 * Validate new character name.
	 * Name length must be 3-25 chars
	 *
	 * @param  string $name Name to check
	 * @return bool Is name valid?
	 */
	public static function newCharacterName($name)
	{
		global $db;

		$name = trim($name);
		$name_lower = strtolower($name);

		if(strlen($name) < 1) {
			self::$lastError = 'Please enter a name.';
			return false;
		}

		$first_words_blocked = array_merge(["'", '-'], setting('core.create_character_name_blocked_prefix'));
		foreach($first_words_blocked as $word) {
			if($word == substr($name_lower, 0, strlen($word))) {
				self::$lastError = 'Your name contains blocked words.';
				return false;
			}
		}

		if(substr($name_lower, 1, 1) == ' ') {
			self::$lastError = 'Your name contains illegal space.';
			return false;
		}

		if(substr($name_lower, -2, 1) == " ") {
			self::$lastError = 'Your name contains illegal space.';
			return false;
		}

		if(preg_match('/ {2,}/', $name)) {
			self::$lastError = 'Invalid character name format. Use only A-Z and no double spaces.';
			return false;
		}

		if (substr($name[0], 0, 1) !== strtoupper(substr($name[0], 0, 1))) {
			self::$lastError = 'The first letter of a name has to be a capital letter.';
			return false;
		}

		$settingNameRequireVowels = setting('core.create_character_name_require_vowels');

		foreach (explode(' ', $name) as $word) {
			$wordCut = substr($word, 1, strlen($word));
			$hasUpperCase = preg_match('/[A-Z]/', $wordCut);
			if ($hasUpperCase) {
				self::$lastError = 'In names capital letters are only allowed at the beginning of a word.';
				return false;
			}

			if (strlen($word) == 1) {
				self::$lastError = 'This name contains a word with only one letter. Please use more than one letter for each word.';
				return false;
			}

			if ($settingNameRequireVowels) {
				$hasVowel = preg_match('/[aeiouAEIOU]/', $word);
				if (!$hasVowel) {
					self::$lastError = 'This name contains a word without vowels. Please choose another name.';
					return false;
				}
			}
		}

		if(strtolower(configLua('serverName')) == $name_lower) {
			self::$lastError = 'Your name cannot be same as server name.';
			return false;
		}

		$names_blocked = setting('core.create_character_name_blocked_names');
		foreach($names_blocked as $word) {
			if($word == $name_lower) {
				self::$lastError = 'Your name contains blocked words.';
				return false;
			}
		}

		$words_blocked = array_merge(['--', "''","' ", " '", '- ', ' -', "-'", "'-"], setting('core.create_character_name_blocked_words'));
		foreach($words_blocked as $word) {
			if(str_contains($name_lower, $word)) {
				self::$lastError = 'Your name contains illegal words.';
				return false;
			}
		}

		$name_length = strlen($name_lower);
		for($i = 0; $i < $name_length; $i++)
		{
			if(isset($name_lower[$i]) && isset($name_lower[$i + 1]) && $name_lower[$i] == $name_lower[$i + 1] && isset($name_lower[$i + 2]) && $name_lower[$i] == $name_lower[$i + 2]) {
				self::$lastError = 'Your name is invalid.';
				return false;
			}
		}

		// check if was namelocked previously
		if($db->hasTable('player_namelocks') && $db->hasColumn('player_namelocks', 'name')) {
			$namelock = $db->query('SELECT `player_id` FROM `player_namelocks` WHERE `name` = ' . $db->quote($name));
			if($namelock->rowCount() > 0) {
				self::$lastError =  'Character with this name has been namelocked.';
				return false;
			}
		}

		$monstersCheck = setting('core.create_character_name_monsters_check');
		if ($monstersCheck) {
			if (Monster::where('name', 'like', $name_lower)->exists()) {
				self::$lastError = 'Your name cannot contains monster name.';
				return false;
			}
		}

		$spellsCheck = setting('core.create_character_name_spells_check');
		if ($spellsCheck) {
			if (Spell::where('name', 'like', $name_lower)->exists()) {
				self::$lastError = 'Your name cannot contains spell name.';
				return false;
			}

			if (Spell::where('words', $name_lower)->exists()) {
				self::$lastError = 'Your name cannot contains spell name.';
				return false;
			}
		}

		$npcCheck = setting('core.create_character_name_npc_check');
		if ($npcCheck) {
			NPCs::load();
			if(NPCs::$npcs) {
				foreach (NPCs::$npcs as $npc) {
					if(str_contains($name_lower, $npc)) {
						self::$lastError = 'Your name cannot contains NPC name.';
						return false;
					}
				}
			}
		}

		global $hooks;

		$params = ['name' => $name, 'error' => ''];
		$hooks->triggerFilter(HOOK_FILTER_VALIDATE_CHARACTER_NEW_NAME, $params);

		if (!empty($params['error'])) {
			self::$lastError = $params['error'];
			return false;
		}

		return true;
	}

	/**
	 * Validate guild name
	 * Name lenght must be 3-32 chars
	 *
	 * @param  string $name Name to check
	 * @return bool Is name valid?
	 */
	public static function guildName($name)
	{
		if(empty($name)) {
			self::$lastError = 'Please enter guild name.';
			return false;
		}

		if(strspn($name, "qwertyuiopasdfghjklzxcvbnmQWERTYUIOPASDFGHJKLZXCVBNM0123456789- ") != strlen($name)) {
			self::$lastError = 'Invalid guild name format.';
			return false;
		}

		if(!preg_match("/[A-z ]{3,32}/", $name)) {
			self::$lastError = 'Invalid guild name format.';
			return false;
		}

		return true;
	}

	/**
	 * Validate guild nick
	 * Nick lenght must be 3-40 chars
	 *
	 * @param  string $name Name to check
	 * @return bool Is name valid?
	 */
	public static function guildNick($name)
	{
		if(empty($name)) {
			self::$lastError = 'Please enter guild nick.';
			return false;
		}

		if(strspn($name, "qwertyuiopasdfghjklzxcvbnmQWERTYUIOPASDFGHJKLZXCVBNM0123456789- ") != strlen($name)) {
			self::$lastError = 'Invalid guild nick format.';
			return false;
		}

		if(!preg_match("/[A-z ]{3,40}/", $name)) {
			self::$lastError = 'Invalid guild nick format.';
			return false;
		}

		return true;
	}

	/**
	 * Validate rank name
	 * Rank lenght must be 1-32 chars
	 *
	 * @param  string $name Name to check
	 * @return bool Is name valid?
	 */
	public static function rankName($name)
	{
		if(empty($name)) {
			self::$lastError = 'Please enter rank name.';
			return false;
		}

		if(strspn($name, "qwertyuiopasdfghjklzxcvbnmQWERTYUIOPASDFGHJKLZXCVBNM0123456789-[ ] ") != strlen($name)) {
			self::$lastError = 'Invalid rank name. Please use only a-Z, 0-9 and spaces.';
			return false;
		}

		if(!preg_match("/[A-z ]{1,32}/", $name)) {
			self::$lastError = 'Invalid rank name. Please use only a-Z, 0-9 and spaces.';
			return false;
		}

		return true;
	}
	/**
	 * Simple string validator, checks if string contains valid characters
	 *
	 * @param string $str String to validate
	 * @param boolean $numbers Numbers should be allowed?
	 */
	public static function str($str, $numbers = false) {
		return preg_match('/^[a-z0-9\ ]*$/i', $str);
	}

	public static function getLastError() {
		return self::$lastError;
	}
}
