<?php
  define('PLATFORM_NAME', 'LiteCart');
  define('PLATFORM_VERSION', '2.7.3');
  define('SCRIPT_TIMESTAMP_START', microtime(true));

// Start redirecting output to the output buffer
  ob_start();

// Get config
  if (!defined('FS_DIR_APP')) {
    if (!file_exists(__DIR__ . '/config.inc.php')) {
      header('Location: ./install/');
      exit;
    }
    require_once __DIR__ . '/config.inc.php';
  }

// Virtual Modifications System
  require_once __DIR__ . '/library/lib_vmod.inc.php';
  vmod::init(); // Requires hard initialization as autoloader comes later

// Compatibility and Polyfills
  require_once vmod::check(FS_DIR_APP . 'includes/compatibility.inc.php');

// Autoloader
  require_once vmod::check(FS_DIR_APP . 'includes/autoloader.inc.php');

// 3rd party autoloader (If present)
  if (is_file(FS_DIR_APP . 'vendor/autoload.php')) {
    require_once FS_DIR_APP . 'vendor/autoload.php';
  }

// Set error handler
  require_once vmod::check(FS_DIR_APP . 'includes/error_handler.inc.php');

// Bot Challenge
	if (settings::get('bot_challenge')) {
		if (!isset($_COOKIE['__challenge']) || $_COOKIE['__challenge'] != 'passed') {

      try {

        $request_url = strtok($_SERVER['REQUEST_URI'], '?'); // Don't rely on parse_url()

      // No challange for crucial urls
        foreach ([
          '#/ajax/#',
          '#/ext/#',
          '#/feeds/#',
          '#/mcp(/|\?|$)#',
          '#/manifest\.json(\?|$)#',
          '#/sitemap\.xml(\?|$)#',
          '#(webhook|callback)#i', // Payment gateway callbacks (same exclusion as for CSRF)
        ] as $pattern) {
          if (preg_match($pattern, $request_url)) {
            throw new Exception('Skipping challenge for crucial URL');
          }
        }

      // No challange for known user agents
        if (isset($_SERVER['HTTP_USER_AGENT'])) {
          foreach (preg_split('#\s*(,|\R)+\s*#', settings::get('whitelisted_user_agents'), -1, PREG_SPLIT_NO_EMPTY) as $user_agent) {
            if (stripos($_SERVER['HTTP_USER_AGENT'], $user_agent) !== false) {
              throw new Exception('Skipping challenge for recognized user agent');
            }
          }
        }

      // No challange for known hostnames
        $whitelisted_hostnames = preg_split('#\R+#', settings::get('whitelisted_hostnames'), -1, PREG_SPLIT_NO_EMPTY);
        if ($whitelisted_hostnames && isset($_SERVER['REMOTE_ADDR'])) {
          $client_hostname = gethostbyaddr($_SERVER['REMOTE_ADDR']);
          foreach ($whitelisted_hostnames as $hostname) {
            if (preg_match('#'. preg_quote($hostname) .'$#', $client_hostname)) {
              throw new Exception('Skipping challenge for recognized user agent');
            }
          }
        }

      // Respond with challenge
        include vmod::check(FS_DIR_APP . '/pages/bot_challenge.inc.php');
        exit;

      } catch (Throwable $t) {
        // Do nothing
      }
    }
	}

// CSRF protection for state-changing requests
  if (settings::get('csrf_protection')) {

    try {

    // Skip if not given request method
      if (!isset($_SERVER['REQUEST_METHOD']) || !in_array($_SERVER['REQUEST_METHOD'], ['POST', 'PUT', 'PATCH', 'DELETE'])) {
        throw new Exception('Skipping CSRF for request method');
      }

    // Excluded paths (payment gateway callbacks, MCP JSON-RPC API)
      foreach ([
        '#^ext/#',
        '#^mcp(\?|$)#',
        '#^order_process(\?|$)#',
        '#(webhook|callback)#i',
      ] as $pattern) {
        if (preg_match($pattern, route::$request)) {
          throw new Exception('Skipping CSRF protection for excluded path');
        }
      }

    // No enforcement for known hostnames
      $whitelisted_hostnames = preg_split('#\R+#', settings::get('whitelisted_hostnames'), -1, PREG_SPLIT_NO_EMPTY);
      if ($whitelisted_hostnames && isset($_SERVER['REMOTE_ADDR'])) {
        $client_hostname = gethostbyaddr($_SERVER['REMOTE_ADDR']);
        foreach ($whitelisted_hostnames as $hostname) {
          if (preg_match('#'. preg_quote($hostname) .'$#', $client_hostname)) {
            throw new Exception('Skipping challenge for recognized user agent');
          }
        }
      }

      $submitted_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : (isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? $_SERVER['HTTP_X_CSRF_TOKEN'] : '');
      if (!session::is_valid_csrf_token($submitted_token)) {
        http_response_code(403);
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
          header('Content-Type: application/json');
          echo json_encode(['error' => 'CSRF token mismatch. Please reload the page and try again.']);
        } else {
          echo implode(PHP_EOL, [
            '<h1>403 Forbidden</h1>',
            '<p>CSRF token mismatch. Please <a href="javascript:history.back()">go back</a> and try again.</p>',
          ]);
        }
        exit;
      }

    } catch (Throwable $t) {
      // Do nothing
    }
  }

// Jump-start some library modules
  class_exists('document');
  class_exists('notices');
  class_exists('stats');

// Detect truncated POST (PHP max_input_vars exceeded)
  if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $max_input_vars = (int)ini_get('max_input_vars');
    $received_vars = count($_POST, COUNT_RECURSIVE) + count($_FILES, COUNT_RECURSIVE);
    if ($max_input_vars > 0 && $received_vars >= $max_input_vars) {
      notices::add('errors', strtr(language::translate('error_post_truncated', 'The submitted form has too many fields for the server (received :received fields, server limit :limit). Some data was not saved. Ask your hoster to increase the PHP setting max_input_vars in php.ini, .htaccess (Apache), or .user.ini.'), [':received' => $received_vars, ':limit' => $max_input_vars]));
    }
  }

// Run operations before capture
  event::fire('before_capture');

  stats::$data['before_content'] = microtime(true) - SCRIPT_TIMESTAMP_START;

  stats::start_watch('content_capture');
