<?php

	include_once __DIR__.'/../src/shared/app_header.inc.php';

	try {

		########################################################################
		## TC-01: Constructor stores value as float and normalises unit to lowercase
		########################################################################

		$vol = new type_volume(1.5, 'l');

		if ($vol->value !== 1.5) {
			throw new Exception('TC-01: value should be 1.5 (got '. var_export($vol->value, true) .')');
		}

		if ($vol->unit !== 'l') {
			throw new Exception('TC-01: unit should be "l" (got "'. $vol->unit .'")');
		}

		// Constructor lowercases unit — uppercase 'L' is accepted and stored as 'l'
		$vol = new type_volume(1, 'L');
		if ($vol->unit !== 'l') {
			throw new Exception('TC-01: constructor should lowercase unit — "L" should be stored as "l" (got "'. $vol->unit .'")');
		}

		// Integer input is cast to float
		$vol = new type_volume(2, 'l');
		if (!is_float($vol->value)) {
			throw new Exception('TC-01: value should be cast to float (got '. gettype($vol->value) .')');
		}

		########################################################################
		## TC-02: Invalid unit triggers E_USER_WARNING
		########################################################################

		set_error_handler(function($severity, $message) {
			throw new ErrorException($message, 0, $severity);
		}, E_USER_WARNING);

		try {
			new type_volume(1, 'barrels');
			throw new Exception('TC-02: expected E_USER_WARNING for unknown unit');
		} catch (ErrorException $ex) {
			if (strpos($ex->getMessage(), 'valid volume unit') === false) {
				throw new Exception('TC-02: unexpected warning text: '. $ex->getMessage());
			}
		} finally {
			restore_error_handler();
		}

		########################################################################
		## TC-03: convert() to the same unit returns $this unchanged
		########################################################################

		$vol = new type_volume(5, 'l');
		$result = $vol->convert('l');

		if ($result !== $vol) {
			throw new Exception('TC-03: convert() to same unit must return the same object');
		}

		if ($result->value !== 5.0 || $result->unit !== 'l') {
			throw new Exception('TC-03: same-unit convert() must not alter value or unit');
		}

		########################################################################
		## TC-04: convert() on a zero-value object returns $this early (no math)
		########################################################################

		$vol = new type_volume(0, 'l');
		$result = $vol->convert('gal');

		if ($result !== $vol) {
			throw new Exception('TC-04: zero-value convert() must return the same object');
		}

		if ($result->unit !== 'l') {
			throw new Exception('TC-04: zero-value convert() must not change the unit (got "'. $result->unit .'")');
		}

		########################################################################
		## TC-05: convert() is mutable — modifies $this in place
		########################################################################

		$vol = new type_volume(1, 'l');
		$before = $vol;
		$result = $vol->convert('m3');

		if ($result !== $before) {
			throw new Exception('TC-05: convert() must return the same object reference (mutable)');
		}

		if ($vol->unit !== 'm3') {
			throw new Exception('TC-05: convert() must update unit on the object (got "'. $vol->unit .'")');
		}

		########################################################################
		## TC-06: convert() accuracy — l → m3 (1 L = 0.001 m³)
		########################################################################

		$vol = new type_volume(1, 'l');
		$vol->convert('m3');

		if (abs($vol->value - 0.001) > 0.00001) {
			throw new Exception('TC-06: 1 L should convert to ~0.001 m³ (got '. $vol->value .')');
		}

		########################################################################
		## TC-07: convert() accuracy — l → cm3 (1 L = 1000 cm³)
		########################################################################

		$vol = new type_volume(1, 'l');
		$vol->convert('cm3');

		if (abs($vol->value - 1000) > 0.1) {
			throw new Exception('TC-07: 1 L should convert to ~1000 cm³ (got '. $vol->value .')');
		}

		########################################################################
		## TC-08: convert() accuracy — l → gal (1 L ≈ 0.26417 US gal)
		########################################################################

		$vol = new type_volume(1, 'l');
		$vol->convert('gal');

		if (abs($vol->value - 0.26417) > 0.001) {
			throw new Exception('TC-08: 1 L should be ~0.26417 gal (got '. $vol->value .')');
		}

		########################################################################
		## TC-09: convert() accuracy — cm3 → l round-trip (1000 cm³ = 1 L)
		########################################################################

		$vol = new type_volume(1000, 'cm3');
		$vol->convert('l');

		if (abs($vol->value - 1.0) > 0.0001) {
			throw new Exception('TC-09: 1000 cm³ should convert to ~1 L (got '. $vol->value .')');
		}

		########################################################################
		## TC-10: convert() target is case-insensitive (strtolower applied)
		########################################################################

		$vol = new type_volume(1, 'l');
		$vol->convert('GAL'); // uppercase

		if ($vol->unit !== 'gal') {
			throw new Exception('TC-10: convert("GAL") should normalise to "gal" (got "'. $vol->unit .'")');
		}

		if (abs($vol->value - 0.26417) > 0.001) {
			throw new Exception('TC-10: case-insensitive convert should still produce correct value');
		}

		########################################################################
		## TC-11: convert() to unknown unit triggers E_USER_WARNING, returns false
		########################################################################

		set_error_handler(function($severity, $message) {
			throw new ErrorException($message, 0, $severity);
		}, E_USER_WARNING);

		try {
			$vol = new type_volume(1, 'l');
			$vol->convert('hogsheads');
			throw new Exception('TC-11: expected E_USER_WARNING for unknown target unit');
		} catch (ErrorException $ex) {
			if (strpos($ex->getMessage(), 'valid volume unit') === false) {
				throw new Exception('TC-11: unexpected warning text: '. $ex->getMessage());
			}
		} finally {
			restore_error_handler();
		}

		$vol = new type_volume(1, 'l');
		$result = @$vol->convert('hogsheads');
		if ($result !== false) {
			throw new Exception('TC-11: convert() with invalid unit should return false (got '. var_export($result, true) .')');
		}

		########################################################################
		## TC-12: convert() is chainable — l → cm3 → l round-trip
		########################################################################

		$vol = new type_volume(2, 'l');
		$vol->convert('cm3')->convert('l');

		if ($vol->unit !== 'l') {
			throw new Exception('TC-12: chained round-trip should end in "l" (got "'. $vol->unit .'")');
		}

		if (abs($vol->value - 2.0) > 0.0001) {
			throw new Exception('TC-12: round-trip should recover original value (got '. $vol->value .')');
		}

		########################################################################
		## TC-13: format() returns a string containing the unit symbol
		########################################################################

		$vol = new type_volume(1000, 'cm3');
		$formatted = $vol->format();

		if (!is_string($formatted) || $formatted === '') {
			throw new Exception('TC-13: format() must return a non-empty string');
		}

		if (strpos($formatted, 'cm3') === false) {
			throw new Exception('TC-13: format() should contain unit symbol "cm3" (got "'. $formatted .'")');
		}

		// l has 2 decimal places
		$vol = new type_volume(1.5, 'l');
		$formatted = $vol->format();
		if (strpos($formatted, '1') === false || strpos($formatted, 'l') === false) {
			throw new Exception('TC-13: format() for 1.5 l should contain "1" and "l" (got "'. $formatted .'")');
		}

		########################################################################
		## TC-14: __toString() returns the same string as format()
		########################################################################

		$vol = new type_volume(1, 'l');

		if ((string)$vol !== $vol->format()) {
			throw new Exception('TC-14: __toString() must return the same string as format()');
		}

		########################################################################
		## TC-15: jsonSerialize() returns just the float value, not an object
		########################################################################

		$vol = new type_volume(1.5, 'l');
		$encoded = json_encode($vol);
		$decoded = json_decode($encoded);

		if (!is_float($decoded) && !is_int($decoded)) {
			throw new Exception('TC-15: jsonSerialize should produce a bare number (got '. gettype($decoded) .')');
		}

		if (abs($decoded - 1.5) > 0.0001) {
			throw new Exception('TC-15: serialized value mismatch (got '. $decoded .')');
		}

		// Round-trip: decoded number + original unit reconstructs equivalent object
		$rebuilt = new type_volume($decoded, $vol->unit);
		if (abs($rebuilt->value - $vol->value) > 0.0001 || $rebuilt->unit !== $vol->unit) {
			throw new Exception('TC-15: json round-trip did not reconstruct equivalent object');
		}

		########################################################################
		## TC-16: Return values when called for calculation
		########################################################################

		$total = 0;
		$vol = new type_volume(2, 'l')->convert('cm3'); // should be 2000 cm3
		$total += $vol->value; // should add the numeric value, not a string or object
		$total += $vol->value; // should add the numeric value, not a string or object

		if (abs($total - 4000) > 0.01) {
			throw new Exception('TC-16: value should be usable in calculations (got total '. $total .')');
		}

		return true;

		return true;

	} catch (Exception $e) {

		echo ' [Failed]'. PHP_EOL . 'Error: '. $e->getMessage();
		return false;

	} finally {
		// No DB writes — no rollback needed
	}
