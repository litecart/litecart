<?php

	class ent_module {
		private $_module;
		public $data;
		public $previous;

		public function __construct(string $module_id) {

			if (!$module_id) {
				throw new Exception('First argument module_id cannot be empty');
			}

			preg_match('#^([^_]+)#', $module_id, $matches);

			$type = match ($matches[1]) {
				'cm' => 'customer',
				'sm' => 'shipping',
				'pm' => 'payment',
				'om' => 'order',
				'job' => 'job',
				'tm' => 'translation',
				default => throw new Exception('Unknown module type for module '. $module_id),
			};

			$this->load($module_id, $type);

			$this->previous = $this->data;
		}

		private function _encode_settings($data) {
			return f::format_json($data);
		}

		private function _decode_settings($data) {
			if (!$data) return;
			return json_decode($data, true);
		}

		public function reset(): void {

			$this->data = [];

			foreach (database::schema('modules') as $field) {
				$this->data[$field['Field']] = database::create_variable($field);
			}

			$this->data['settings'] = [];
		}

		public function load(string $module_id, string $type): void {

			if (!preg_match('#^[a-z0-9_]+$#', $module_id)) {
				throw new Exception('Invalid module (ID: '. $module_id .')');
			}

			$this->reset();

			$module = database::query(
				"select * from ". DB_PREFIX ."modules
				where type = '". database::input($type) ."'
				and module_id = '". database::input($module_id) ."'
				limit 1;"
			)->fetch();

			if ($module) {
				$this->data = array_replace($this->data, array_intersect_key($module, $this->data));
			}

			$this->_module = new $module_id;
			$this->_module->settings = &$this->data['settings'];

			$this->data['module_id'] = $module_id;
			$this->data['type'] = $type;

			$this->data['settings'] = $this->_decode_settings($this->data['settings']);

			foreach ($this->_module->settings() as $structure) {

				if (substr($structure['function'], 0, 8) == 'regional') {
					foreach (array_keys(language::$languages) as $language_code) {
						if (!isset($this->data['settings'][$structure['key']][$language_code])) {
							$this->data['settings'][$structure['key']][$language_code] = $structure['default_value'] ?? '';
						}
					}

				} else {
					if (!isset($this->data['settings'][$structure['key']])) {
						$this->data['settings'][$structure['key']] = $structure['default_value'] ?? '';
					}
				}
			}

			$this->previous = $this->data;
		}

		public function save(): void {

			if (!$this->data['id']) {

				database::insert('modules', [
					'module_id' => $this->data['module_id'],
					'type' => $this->data['type'],
					'created_at' => $this->data['created_at'] = date('Y-m-d H:i:s'),
				]);

				$this->data['id'] = database::insert_id();

				if (method_exists($this->_module, 'install')) {
					$this->_module->install();
				}

			} else {

				if (method_exists($this->_module, 'update')) {
					$this->_module->update();
				}
			}

			if (isset($this->data['settings']['status']) && filter_var($this->data['settings']['status'], FILTER_VALIDATE_BOOLEAN)) {
				$this->data['status'] = 1;
			} else {
				$this->data['status'] = 0;
			}

			$this->data['priority'] = (int)$this->data['settings']['priority'];

			// A setting declared as a secret is stored encrypted
			foreach ($this->_module->settings() as $structure) {

				$key = rtrim($structure['key'], '[]');

				if (empty($structure['function']) || !preg_match('#^password#', $structure['function'])) continue;

				if (!isset($this->data['settings'][$key]) || !is_string($this->data['settings'][$key]) || $this->data['settings'][$key] === '') continue;

				$this->data['settings'][$key] = f::crypto_encrypt($this->data['settings'][$key]);
			}

			database::query(
				"update ". DB_PREFIX ."modules
				set module_id = '". database::input($this->data['module_id']) ."',
					type = '". database::input($this->data['type']) ."',
					status = ". (int)$this->data['status'] .",
					priority = ". (int)$this->data['priority'] .",
					settings = '". database::input($this->_encode_settings($this->data['settings'])) ."',
					updated_at = '". ($this->data['updated_at'] = date('Y-m-d H:i:s')) ."'
				where id = ". (int)database::input($this->data['id']) ."
				limit 1;"
			);

			$this->previous = $this->data;

			cache::clear_cache('modules');
		}

		public function delete(): void {

			if (method_exists($this->_module, 'uninstall')) {
				$this->_module->uninstall();
			}

			database::query(
				"delete from ". DB_PREFIX ."modules
				where module_id = '". database::input($this->data['module_id']) ."'
				limit 1;"
			);

			$this->reset();

			cache::clear_cache('modules');
		}
	}
