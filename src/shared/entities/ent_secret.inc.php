<?php

	// A credential held in the secrets table as an encrypted envelope, stored as base64 so the column stays TEXT
	class ent_secret {

		public $data;
		public $previous;

		// Decrypted values for the current request, so a credential read many times costs one query
		private static $_cache = [];

		public static function get(string $key, ?string $fallback = null): string {

			self::_validate($key);

			if (array_key_exists($key, self::$_cache)) {
				return self::$_cache[$key];
			}

			$envelope = database::query(
				"select `envelope` from ". DB_PREFIX ."secrets
				where `key` = '". database::input($key) ."'
				limit 1;"
			)->fetch('envelope');

			if ($envelope === null) {
				return (string)$fallback;
			}

			return self::$_cache[$key] = f::crypto_decrypt((string)$envelope);
		}

		public static function has(string $key): bool {

			self::_validate($key);

			if (array_key_exists($key, self::$_cache)) {
				return self::$_cache[$key] !== '';
			}

			return (int)database::query(
				"select count(*) as num from ". DB_PREFIX ."secrets
				where `key` = '". database::input($key) ."'
				limit 1;"
			)->fetch('num') > 0;
		}

		// An empty value removes the credential, so a blank secret never leaves a row that looks set
		public static function set(string $key, string $value): void {

			self::_validate($key);

			if ($value === '') {
				self::delete($key);
				return;
			}

			$envelope = f::crypto_encrypt($value);

			// Only the envelope is ever written, so updated_at already says when the credential last changed
			database::query(
				"insert into ". DB_PREFIX ."secrets
				(`key`, `envelope`)
				values ('". database::input($key) ."', '". database::input($envelope) ."')
				on duplicate key update `envelope` = '". database::input($envelope) ."';"
			);

			self::$_cache[$key] = $value;
		}

		public static function delete(string $key): void {

			self::_validate($key);

			database::query(
				"delete from ". DB_PREFIX ."secrets
				where `key` = '". database::input($key) ."'
				limit 1;"
			);

			unset(self::$_cache[$key]);
		}

		// Stored key names only, never the values
		public static function keys(): array {

			return database::query(
				"select `key` from ". DB_PREFIX ."secrets
				order by `key` asc;"
			)->fetch_all('key');
		}

		// When a credential last changed, without reading the value
		public static function updated_at(string $key): ?string {

			self::_validate($key);

			$updated_at = database::query(
				"select `updated_at` from ". DB_PREFIX ."secrets
				where `key` = '". database::input($key) ."'
				limit 1;"
			)->fetch('updated_at');

			return $updated_at ?: null;
		}

		// Drops the per request cache, for long running work that writes a secret from another process
		public static function flush(): void {
			self::$_cache = [];
		}

		// The key is a flat namespace shared by the whole installation, so the character set is kept narrow
		private static function _validate(string $key): void {

			if (!preg_match('#^[a-z0-9][a-z0-9_.\-]{0,63}$#', $key)) {
				throw new Exception('Invalid secret key ('. $key .'). Use lowercase letters, digits, dot, dash and underscore.');
			}
		}
	}
