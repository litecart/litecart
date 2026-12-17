<?php

	abstract class abs_module {

		public $id = null;
		public $name = '';
		public $description = '';
		public $author = '';
		public $version = '';
		public $support_link = '';
		public $website = '';

		public $status = null;
		public $settings = [];
		public $userdata = [];
		public $priority = 0;
		public $last_pushed = null;
		public $last_processed = null;

		public function __construct() {

			$this->id = get_called_class();

			$module = database::query(
				"select * from ". DB_PREFIX ."modules
				where module_id = '". get_called_class() ."'
				limit 1;"
			)->fetch();

			// Decode settings
			$settings = $module ? json_decode($module['settings'], true) : [];

			// Set settings to object
			foreach ($this->settings() as $setting) {
				$setting['key'] = rtrim($setting['key'], '[]');
				$value = $settings[$setting['key']] ?? ($setting['default_value'] ?? '');

				// A setting declared as a secret is held encrypted at rest
				$this->settings[$setting['key']] = (!empty($setting['function']) && preg_match('#^password#', $setting['function']) && is_string($value) && $value !== '')
					? f::crypto_decrypt($value)
					: $value;
			}

			$this->status = (isset($this->settings['status']) && in_array(strtolower($this->settings['status']), ['1', 'active', 'enabled', 'on', 'true', 'yes'])) ? 1 : 0;
			$this->priority = (int)($this->settings['priority'] ?? 0);

			if ($module && $module['type'] == 'job') {
				$this->last_pushed = $module['last_pushed'];
				$this->last_processed = $module['last_processed'];
			}
		}

		// Last destination method handler to prevent throwing an error if called methods are not defined
		public function __call(string $name, array $arguments): void {}
	}
