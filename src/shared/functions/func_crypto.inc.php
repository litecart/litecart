<?php

	// Thrown when a stored value cannot be read with the current vault key
	class crypto_exception extends Exception {
	}

	// The envelope is self describing, so the key and the algorithm can be rotated later
	const CRYPTO_PREFIX = 'v1:';
	const CRYPTO_CIPHER = 'aes-256-gcm';
	const CRYPTO_KEY_LENGTH = 32;
	const CRYPTO_IV_LENGTH = 12;
	const CRYPTO_TAG_LENGTH = 16;
	const CRYPTO_KDF_INFO = 'litecart.vault.v1';

	// The vault key lives in the config file and is never replaced, so a new key would strand every value encrypted with it
	function crypto_key(): string {

		if (defined('VAULT_KEY') && VAULT_KEY !== '') {
			return VAULT_KEY;
		}

		$config_file = 'storage://config.inc.php';

		// Another request may have written the key after this one started
		if (preg_match("#define\('VAULT_KEY',\s*'([^']*)'\)#", (string)@file_get_contents($config_file), $matches)) {
			define('VAULT_KEY', $matches[1]);
			return VAULT_KEY;
		}

		// The key is created under an exclusive lock, so two concurrent requests cannot each persist their own key
		$handle = fopen($config_file, 'r+');

		if ($handle === false) {
			throw new crypto_exception($config_file.' is not writable, so no vault key can be created');
		}

		if (!flock($handle, LOCK_EX)) {
			fclose($handle);
			throw new crypto_exception('Cannot lock '. $config_file .' to create a vault key');
		}

		// Another request won the race and already wrote a key
		if (!preg_match("#define\('VAULT_KEY',\s*'([^']*)'\)#", (string)stream_get_contents($handle), $matches)) {

			$key = bin2hex(random_bytes(32));

			fseek($handle, 0, SEEK_END);

			fwrite($handle, PHP_EOL.'// Vault key for encrypted settings and module secrets'.PHP_EOL
				."define('VAULT_KEY', '". $key ."');".PHP_EOL);

			fflush($handle);

			define('VAULT_KEY', $key);

		} else {
			define('VAULT_KEY', $matches[1]);
		}

		flock($handle, LOCK_UN);
		fclose($handle);

		return VAULT_KEY;
	}

	// True when the value already carries an envelope, so callers can hand back untouched plaintext
	function crypto_is_encrypted(string $value): bool {

		if (strncmp($value, CRYPTO_PREFIX, strlen(CRYPTO_PREFIX)) !== 0) {
			return false;
		}

		$parts = explode(':', $value);

		if (count($parts) != 4) {
			return false;
		}

		$iv = base64_decode($parts[1], true);
		$tag = base64_decode($parts[2], true);
		$ciphertext = base64_decode($parts[3], true);

		return strlen($iv) === CRYPTO_IV_LENGTH
			&& strlen($tag) === CRYPTO_TAG_LENGTH
			&& strlen($ciphertext) > 0;
	}

	// Empty stays empty, so a blank secret is still recognisable as unset
	function crypto_encrypt(string $value): string {

		if ($value === '') {
			return '';
		}

		if (crypto_is_encrypted($value)) {
			return $value;
		}

		$key = hash_hkdf('sha256', crypto_key(), CRYPTO_KEY_LENGTH, CRYPTO_KDF_INFO);

		$iv = random_bytes(CRYPTO_IV_LENGTH);
		$tag = '';

		$ciphertext = openssl_encrypt($value, CRYPTO_CIPHER, $key, OPENSSL_RAW_DATA, $iv, $tag, '', CRYPTO_TAG_LENGTH);

		if ($ciphertext === false) {
			throw new crypto_exception('Encryption failed');
		}

		return CRYPTO_PREFIX . implode(':', [
			base64_encode($iv),
			base64_encode($tag),
			base64_encode($ciphertext)
		]);
	}

	// A value without an envelope is returned unchanged, so existing installs keep working
	function crypto_decrypt(string $value): string {

		if (!crypto_is_encrypted($value)) {
			return $value;
		}

		$key = hash_hkdf('sha256', crypto_key(), CRYPTO_KEY_LENGTH, CRYPTO_KDF_INFO);

		$parts = explode(':', $value);

		$plaintext = openssl_decrypt(
			base64_decode($parts[3], true),
			CRYPTO_CIPHER,
			$key,
			OPENSSL_RAW_DATA,
			base64_decode($parts[1], true),
			base64_decode($parts[2], true)
		);

		// AES-GCM verifies the tag, so a wrong key or an edited ciphertext fails loudly
		if ($plaintext === false) {
			throw new crypto_exception('Decryption failed. The stored value was altered, or VAULT_KEY does not match the value it was encrypted with.');
		}

		return $plaintext;
	}
