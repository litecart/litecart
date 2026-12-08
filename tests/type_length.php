<?php

	include_once __DIR__.'/../src/shared/app_header.inc.php';

	try {

		########################################################################
		## TC-01: Constructor stores value as float and unit verbatim
		########################################################################

		$len = new type_length(150, 'cm');

		if ($len->value !== 150.0) {
			throw new Exception('TC-01: value should be 150.0 (got '. var_export($len->value, true) .')');
		}

		if ($len->unit !== 'cm') {
			throw new Exception('TC-01: unit should be "cm" (got "'. $len->unit .'")');
		}

		// Integer input is cast to float
		$len = new type_length(2, 'm');
		if (!is_float($len->value)) {
			throw new Exception('TC-01: value should be cast to float (got '. gettype($len->value) .')');
		}

		########################################################################
		## TC-02: Constructor does NOT lowercase — unknown casing triggers warning
		########################################################################

		set_error_handler(function($severity, $message) {
			throw new ErrorException($message, 0, $severity);
		}, E_USER_WARNING);

		try {
			new type_length(1, 'M'); // units are lowercase; 'M' is unknown
			throw new Exception('TC-02: expected E_USER_WARNING for wrong-cased unit');
		} catch (ErrorException $ex) {
			if (strpos($ex->getMessage(), 'valid length unit') === false) {
				throw new Exception('TC-02: unexpected warning text: '. $ex->getMessage());
			}
		} finally {
			restore_error_handler();
		}

		########################################################################
		## TC-03: Constructor triggers E_USER_WARNING for genuinely invalid unit
		########################################################################

		set_error_handler(function($severity, $message) {
			throw new ErrorException($message, 0, $severity);
		}, E_USER_WARNING);

		try {
			new type_length(1, 'furlongs');
			throw new Exception('TC-03: expected E_USER_WARNING for unknown unit');
		} catch (ErrorException $ex) {
			if (strpos($ex->getMessage(), 'valid length unit') === false) {
				throw new Exception('TC-03: unexpected warning text: '. $ex->getMessage());
			}
		} finally {
			restore_error_handler();
		}

		########################################################################
		## TC-04: convert() to the same unit returns $this unchanged
		########################################################################

		$len = new type_length(5, 'm');
		$result = $len->convert('m');

		if ($result !== $len) {
			throw new Exception('TC-04: convert() to same unit must return the same object');
		}

		if ($result->value !== 5.0 || $result->unit !== 'm') {
			throw new Exception('TC-04: same-unit convert() must not alter value or unit');
		}

		########################################################################
		## TC-05: convert() on a zero-value object returns $this early (no math)
		########################################################################

		$len = new type_length(0, 'm');
		$result = $len->convert('cm');

		if ($result !== $len) {
			throw new Exception('TC-05: zero-value convert() must return the same object');
		}

		if ($result->unit !== 'm') {
			throw new Exception('TC-05: zero-value convert() must not change the unit (got "'. $result->unit .'")');
		}

		########################################################################
		## TC-06: convert() is mutable — modifies $this in place
		########################################################################

		$len = new type_length(1, 'm');
		$before = $len;
		$result = $len->convert('cm');

		if ($result !== $before) {
			throw new Exception('TC-06: convert() must return the same object reference (mutable)');
		}

		if ($len->unit !== 'cm') {
			throw new Exception('TC-06: convert() must update unit on the object (got "'. $len->unit .'")');
		}

		########################################################################
		## TC-07: convert() accuracy — m → cm (factor 100)
		########################################################################

		$len = new type_length(1, 'm');
		$len->convert('cm');

		if (abs($len->value - 100) > 0.01) {
			throw new Exception('TC-07: 1 m should convert to ~100 cm (got '. $len->value .')');
		}

		########################################################################
		## TC-08: convert() accuracy — cm → m (factor 0.01)
		########################################################################

		$len = new type_length(150, 'cm');
		$len->convert('m');

		if (abs($len->value - 1.5) > 0.0001) {
			throw new Exception('TC-08: 150 cm should convert to ~1.5 m (got '. $len->value .')');
		}

		########################################################################
		## TC-09: convert() accuracy — m → ft (~3.2808)
		########################################################################

		$len = new type_length(1, 'm');
		$len->convert('ft');

		if (abs($len->value - 3.2808) > 0.001) {
			throw new Exception('TC-09: 1 m should be ~3.2808 ft (got '. $len->value .')');
		}

		########################################################################
		## TC-10: convert() accuracy — m → mm (factor 1000)
		########################################################################

		$len = new type_length(1, 'm');
		$len->convert('mm');

		if (abs($len->value - 1000) > 0.1) {
			throw new Exception('TC-10: 1 m should be ~1000 mm (got '. $len->value .')');
		}

		########################################################################
		## TC-11: convert() target is case-insensitive (strtolower applied)
		########################################################################

		$len = new type_length(1, 'm');
		$len->convert('CM'); // uppercase

		if ($len->unit !== 'cm') {
			throw new Exception('TC-11: convert("CM") should normalise to "cm" (got "'. $len->unit .'")');
		}

		if (abs($len->value - 100) > 0.01) {
			throw new Exception('TC-11: case-insensitive convert should still produce correct value');
		}

		########################################################################
		## TC-12: convert() to unknown unit triggers E_USER_WARNING, returns false
		########################################################################

		set_error_handler(function($severity, $message) {
			throw new ErrorException($message, 0, $severity);
		}, E_USER_WARNING);

		try {
			$len = new type_length(1, 'm');
			$len->convert('cubits');
			throw new Exception('TC-12: expected E_USER_WARNING for unknown target unit');
		} catch (ErrorException $ex) {
			if (strpos($ex->getMessage(), 'valid length unit') === false) {
				throw new Exception('TC-12: unexpected warning text: '. $ex->getMessage());
			}
		} finally {
			restore_error_handler();
		}

		$len = new type_length(1, 'm');
		$result = @$len->convert('cubits');
		if ($result !== false) {
			throw new Exception('TC-12: convert() with invalid unit should return false (got '. var_export($result, true) .')');
		}

		########################################################################
		## TC-13: convert() is chainable — round-trip m → cm → m
		########################################################################

		$len = new type_length(2, 'm');
		$len->convert('cm')->convert('m');

		if ($len->unit !== 'm') {
			throw new Exception('TC-13: chained round-trip should end in "m" (got "'. $len->unit .'")');
		}

		if (abs($len->value - 2.0) > 0.0001) {
			throw new Exception('TC-13: round-trip should recover original value (got '. $len->value .')');
		}

		########################################################################
		## TC-14: format() returns a string containing the unit symbol
		########################################################################

		$len = new type_length(1000, 'mm');
		$formatted = $len->format();

		if (!is_string($formatted) || $formatted === '') {
			throw new Exception('TC-14: format() must return a non-empty string');
		}

		if (strpos($formatted, 'mm') === false) {
			throw new Exception('TC-14: format() should contain unit symbol "mm" (got "'. $formatted .'")');
		}

		// m has 2 decimal places
		$len = new type_length(1.5, 'm');
		$formatted = $len->format();
		if (strpos($formatted, '1') === false || strpos($formatted, 'm') === false) {
			throw new Exception('TC-14: format() for 1.5 m should contain "1" and "m" (got "'. $formatted .'")');
		}

		########################################################################
		## TC-15: __toString() returns the same string as format()
		########################################################################

		$len = new type_length(1, 'm');

		if ((string)$len !== $len->format()) {
			throw new Exception('TC-15: __toString() must return the same string as format()');
		}

		########################################################################
		## TC-16: jsonSerialize() returns just the float value, not an object
		########################################################################

		$len = new type_length(1.5, 'm');
		$encoded = json_encode($len);
		$decoded = json_decode($encoded);

		if (!is_float($decoded) && !is_int($decoded)) {
			throw new Exception('TC-16: jsonSerialize should produce a bare number (got '. gettype($decoded) .')');
		}

		if (abs($decoded - 1.5) > 0.0001) {
			throw new Exception('TC-16: serialized value mismatch (got '. $decoded .')');
		}

		// Round-trip: decoded number + original unit reconstructs equivalent object
		$rebuilt = new type_length($decoded, $len->unit);
		if (abs($rebuilt->value - $len->value) > 0.0001 || $rebuilt->unit !== $len->unit) {
			throw new Exception('TC-16: json round-trip did not reconstruct equivalent object');
		}

		########################################################################
		## TC-17: Return values when called for calculation
		########################################################################

		$total = 0;
		$len = new type_length(2, 'm')->convert('cm'); // should be 200 cm
		$total += $len->value; // should add the numeric value, not a string or object
		$total += $len->value; // should add the numeric value, not a string or object

		if (abs($total - 400) > 0.01) {
			throw new Exception('TC-17: value should be usable in calculations (got total '. $total .')');
		}

		return true;

		return true;

	} catch (Exception $e) {

		echo ' [Failed]'. PHP_EOL . 'Error: '. $e->getMessage();
		return false;

	} finally {
		// No DB writes — no rollback needed
	}
