<?php

namespace MyAAC\Server\XML;

class ExpStages
{
	private array $stages = [];

	const FILE = 'XML/stages.xml';

	public function load(): void
	{
		$file = config('data_path') . self::FILE;

		if(!@file_exists($file)) {
			return;
		}

		$xml = new \DOMDocument();
		if(!$xml->load($file)) {
			error('Error: Cannot load stages.xml. More info in system/logs/error.log file.');
			log_append('error.log', "[" . __CLASS__ . "] Fatal error: Cannot load stages.xml - $file. Error: " . print_r(error_get_last(), true));
			return;
		}

		foreach($xml->getElementsByTagName('stage') as $stage)
		{
			/** @var \DOMElement $stage */
			$this->stages[] = [
				'minlevel' => $stage->getAttribute('minlevel'),
				'maxlevel' => $stage->getAttribute('maxlevel'),
				'multiplier' => $stage->getAttribute('multiplier')
			];
		}
	}

	public function get(): array {
		return $this->stages;
	}

	public static function enabled(): bool
	{
		if(!@file_exists(config('data_path') . 'XML/stages.xml')) {
			return false;
		}

		$stages = new \DOMDocument();
		$stages->load(config('data_path') . 'XML/stages.xml');

		foreach($stages->getElementsByTagName('config') as $node) {
			/** @var \DOMElement $node */
			if($node->getAttribute('enabled')) {
				return true;
			}
		}

		return false;
	}
}
