<?php

	spl_autoload_register(function($class) {

		$file = match(true) {

			// Abstract classes
			(str_starts_with($class, 'abs_')) => 'app://shared/abstracts/' . $class . '.inc.php',

			// Clients and wrappers
			(str_ends_with($class, '_client')) => 'app://shared/clients/' . $class . '.inc.php',

			// Entities
			(str_starts_with($class, 'ent_')) => 'app://shared/entities/' . $class . '.inc.php',

			// Modules
			(str_starts_with($class, 'mod_')) => 'app://shared/modules/' . $class . '.inc.php',

			// Submodules
			(str_starts_with($class, 'am_')) => 'app://shared/modules/authentication/' . $class . '.inc.php',
			(str_starts_with($class, 'chk_')) => 'app://shared/modules/checkout/' . $class . '.inc.php',
			(str_starts_with($class, 'cm_')) => 'app://shared/modules/customer/' . $class . '.inc.php',
			(str_starts_with($class, 'job_')) => 'app://shared/modules/jobs/' . $class . '.inc.php',
			(str_starts_with($class, 'om_')) => 'app://shared/modules/order/' . $class . '.inc.php',
			(str_starts_with($class, 'ot_')) => 'app://shared/modules/order_total/' . $class . '.inc.php',
			(str_starts_with($class, 'pm_')) => 'app://shared/modules/payment/' . $class . '.inc.php',
			(str_starts_with($class, 'sm_')) => 'app://shared/modules/shipping/' . $class . '.inc.php',
			(str_starts_with($class, 'tm_')) => 'app://shared/modules/translation/' . $class . '.inc.php',

			// References
			(str_starts_with($class, 'ref_')) => 'app://shared/references/' . $class . '.inc.php',

			// Routing modules
			(str_starts_with($class, 'url_')) => is_file('app://backend/routes/' . $class . '.inc.php')
				? 'app://backend/routes/' . $class . '.inc.php'
				: 'app://frontend/routes/' . $class . '.inc.php',

			// Stream wrappers
			(str_starts_with($class, 'stream_')) => 'app://shared/streams/' . $class . '.inc.php',

			// Types
			(str_starts_with($class, 'type_')) => 'app://shared/types/' . $class . '.inc.php',

			// System nodes
			default => 'app://shared/nodes/nod_' . $class . '.inc.php',
		};

		if (is_file($file)) {
			require stream_app::resolve($file);

			if (str_starts_with($file, 'app://shared/nodes/nod_') && method_exists($class, 'init')) {
				call_user_func([$class, 'init']); // As static classes do not have a __construct() (PHP #62860)
			}
		}

	}, true, false);
