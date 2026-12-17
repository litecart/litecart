<?php

	abstract class abs_modules {
		public $modules;

		public function __construct() {
			$this->load();
		}

		public function reset(): void {
			$this->modules = [];
		}

		public function load(array $filter=[]): void {

			$this->reset();

			$type = preg_replace('#mod_(.*)$#', '$1', get_called_class());

			if ($filter && !is_array($filter)) {
				$filter = [$filter];
			}

			database::query(
				"select * from ". DB_PREFIX ."modules
				where type = '". database::input(strtr($type, ['jobs' => 'job'])) ."'
				". (!empty($filter) ? "and module_id in ('". implode("', '", database::input($filter)) ."')" : "") .";"
			)->each(function($module) use ($type) {

				// Remove traces if module no longer exists
				if (!is_file('app://shared/modules/'.$type.'/'.$module['module_id'].'.inc.php')) {

					// Remove deleted modules
					database::query(
						"delete from ". DB_PREFIX ."modules
						where id = ". (int)$module['id'] ."
						limit 1;"
					);

					return;
				}

				// Create object
				$object = new $module['module_id'];
				$object->id = $module['module_id']; // Set ID

				// Decode settings
				$settings = json_decode($module['settings'], true);

				// Set settings to object
				$object->settings = [];
				foreach ($object->settings() as $setting) {
					$setting['key'] = rtrim($setting['key'], '[]');
					$value = $settings[$setting['key']] ?? $setting['default_value'] ?? '';

					// A setting declared as a secret is held encrypted at rest
					$object->settings[$setting['key']] = (!empty($setting['function']) && preg_match('#^password#', $setting['function']) && is_string($value) && $value !== '')
						? f::crypto_decrypt($value)
						: $value;
				}

				$object->status = (isset($object->settings['status']) && filter_var($object->settings['status'], FILTER_VALIDATE_BOOLEAN));
				$object->priority = (int)($object->settings['priority'] ?? 0);

				if ($type == 'jobs') {
					$object->last_pushed = $module['last_pushed'];
					$object->last_processed = $module['last_processed'];
				}

				// Add module to list
				$this->modules[$object->id] = $object;
			});

			// Sort modules by priority
			uasort($this->modules, function($a, $b) {
				if ($a->priority == $b->priority) {
					return ($a->name < $b->name) ? -1 : 1;
				}
				return ($a->priority < $b->priority) ? -1 : 1;
			});
		}

		public function run(string $method_name, ?string $module_id=null): mixed {

			if (empty($module_id) && !empty($this->selected['id'])) {
				[$module_id, $option_id] = preg_split('#:#', ($this->selected['id'] ?? '') ?: ':', 2);
			}

			$module_id = (string)$module_id;

			if (empty($this->modules[$module_id]) || !method_exists($this->modules[$module_id], $method_name)) return false;

			return call_user_func_array([$this->modules[$module_id], $method_name], array_slice(func_get_args(), 2));
		}

		// Last destination method handler for prevent throwing errors if called methods are not defined
		public function call(string $name, array $arguments): void {}
	}
