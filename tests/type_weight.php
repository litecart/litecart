<?php

	include_once __DIR__.'/../src/shared/app_header.inc.php';

	try {

		########################################################################
		## TC-01: Constructor stores value as float and unit verbatim
		########################################################################

		$w = new type_weight(1.5, 'kg');

		if ($w->value !== 1.5) {
			throw new Exception('TC-01: value should be 1.5 (got '. var_export($w->value, true) .')');
		}

		if ($w->unit !== 'kg') {
			throw new Exception('TC-01: unit should be "kg" (got "'. $w->unit .'")');
		}

		// Integer input is cast to float
		$w = new type_weight(2, 'g');
		if (!is_float($w->value)) {
			throw new Exception('TC-01: value should be cast to float (got '. gettype($w->value) .')');
		}

		########################################################################
		## TC-02: Invalid unit triggers E_USER_WARNING
		########################################################################

		set_error_handler(function($severity, $message) {
			throw new ErrorException($message, 0, $severity);
		}, E_USER_WARNING);

		try {
			new type_weight(1, 'lightyears');
			throw new Exception('TC-02: expected E_USER_WARNING for unknown unit');
		} catch (ErrorException $ex) {
			if (strpos($ex->getMessage(), 'valid weight unit') === false) {
				throw new Exception('TC-02: unexpected warning text: '. $ex->getMessage());
			}
		} finally {
			restore_error_handler();
		}

		########################################################################
		## TC-03: convert() to the same unit returns $this unchanged
		########################################################################

		$w = new type_weight(5, 'kg');
		$result = $w->convert('kg');

		if ($result !== $w) {
			throw new Exception('TC-03: convert() to same unit must return the same object');
		}

		if ($result->value !== 5.0 || $result->unit !== 'kg') {
			throw new Exception('TC-03: same-unit convert() must not alter value or unit');
		}

		########################################################################
		## TC-04: convert() on a zero-value object returns $this early (no math)
		########################################################################

		$w = new type_weight(0, 'kg');
		$result = $w->convert('g');

		if ($result !== $w) {
			throw new Exception('TC-04: zero-value convert() must return the same object');
		}

		if ($result->unit !== 'kg') {
			throw new Exception('TC-04: zero-value convert() must not change the unit (got "'. $result->unit .'")');
		}

		########################################################################
		## TC-05: convert() is mutable — modifies $this in place
		########################################################################

		$w = new type_weight(1, 'kg');
		$before = $w;
		$result = $w->convert('g');

		if ($result !== $before) {
			throw new Exception('TC-05: convert() must return the same object reference (mutable)');
		}

		if ($w->unit !== 'g') {
			throw new Exception('TC-05: convert() must update unit on the object (got "'. $w->unit .'")');
		}

		########################################################################
		## TC-06: convert() accuracy — kg → g (factor 1000)
		########################################################################

		$w = new type_weight(1, 'kg');
		$w->convert('g');

		if (abs($w->value - 1000) > 0.01) {
			throw new Exception('TC-06: 1 kg should convert to ~1000 g (got '. $w->value .')');
		}

		########################################################################
		## TC-07: convert() accuracy — g → kg (factor 0.001)
		########################################################################

		$w = new type_weight(500, 'g');
		$w->convert('kg');

		if (abs($w->value - 0.5) > 0.0001) {
			throw new Exception('TC-07: 500 g should convert to ~0.5 kg (got '. $w->value .')');
		}

		########################################################################
		## TC-08: convert() accuracy — kg → lb (~2.2046)
		########################################################################

		$w = new type_weight(1, 'kg');
		$w->convert('lb');

		if (abs($w->value - 2.2046) > 0.001) {
			throw new Exception('TC-08: 1 kg should be ~2.2046 lb (got '. $w->value .')');
		}

		########################################################################
		## TC-09: convert() target is case-insensitive (strtolower applied)
		########################################################################

		$w = new type_weight(1, 'kg');
		$w->convert('G'); // uppercase

		if ($w->unit !== 'g') {
			throw new Exception('TC-09: convert("G") should normalise to "g" (got "'. $w->unit .'")');
		}

		if (abs($w->value - 1000) > 0.01) {
			throw new Exception('TC-09: case-insensitive convert should still produce correct value');
		}

		########################################################################
		## TC-10: convert() to unknown unit triggers E_USER_WARNING, returns false
		########################################################################

		set_error_handler(function($severity, $message) {
			throw new ErrorException($message, 0, $severity);
		}, E_USER_WARNING);

		try {
			$w = new type_weight(1, 'kg');
			$result = $w->convert('stones'); // 'st' is valid, 'stones' is not
			throw new Exception('TC-10: expected E_USER_WARNING for unknown target unit');
		} catch (ErrorException $ex) {
			if (strpos($ex->getMessage(), 'valid weight unit') === false) {
				throw new Exception('TC-10: unexpected warning text: '. $ex->getMessage());
			}
		} finally {
			restore_error_handler();
		}

		// Return value should be false after the warning
		$w = new type_weight(1, 'kg');
		$result = @$w->convert('stones');
		if ($result !== false) {
			throw new Exception('TC-10: convert() with invalid unit should return false (got '. var_export($result, true) .')');
		}

		########################################################################
		## TC-11: convert() is chainable — round-trip kg → g → kg
		########################################################################

		$w = new type_weight(2, 'kg');
		$w->convert('g')->convert('kg');

		if ($w->unit !== 'kg') {
			throw new Exception('TC-11: chained round-trip should end in "kg" (got "'. $w->unit .'")');
		}

		if (abs($w->value - 2.0) > 0.001) {
			throw new Exception('TC-11: round-trip should recover original value (got '. $w->value .')');
		}

		########################################################################
		## TC-12: format() returns a string containing the unit symbol
		########################################################################

		$w = new type_weight(1000, 'g');
		$formatted = $w->format();

		if (!is_string($formatted) || $formatted === '') {
			throw new Exception('TC-12: format() must return a non-empty string');
		}

		if (strpos($formatted, 'g') === false) {
			throw new Exception('TC-12: format() should contain the unit symbol "g" (got "'. $formatted .'")');
		}

		// kg has 2 decimal places; check the numeric part is present
		$w = new type_weight(1.5, 'kg');
		$formatted = $w->format();
		if (strpos($formatted, '1') === false || strpos($formatted, 'kg') === false) {
			throw new Exception('TC-12: format() for 1.5 kg should contain "1" and "kg" (got "'. $formatted .'")');
		}

		########################################################################
		## TC-13: __toString() returns the same string as format()
		########################################################################

		$w = new type_weight(1, 'kg');

		if ((string)$w !== $w->format()) {
			throw new Exception('TC-13: __toString() must return the same string as format()');
		}

		########################################################################
		## TC-14: jsonSerialize() returns just the float value, not an object
		########################################################################

		$w = new type_weight(1.5, 'kg');
		$encoded = json_encode($w);
		$decoded = json_decode($encoded);

		if (!is_float($decoded) && !is_int($decoded)) {
			throw new Exception('TC-14: jsonSerialize should produce a bare number (got '. gettype($decoded) .')');
		}

		if (abs($decoded - 1.5) > 0.0001) {
			throw new Exception('TC-14: serialized value mismatch (got '. $decoded .')');
		}

		// Round-trip: decoded number + original unit reconstructs identical object
		$rebuilt = new type_weight($decoded, $w->unit);
		if (abs($rebuilt->value - $w->value) > 0.0001 || $rebuilt->unit !== $w->unit) {
			throw new Exception('TC-14: json round-trip did not reconstruct equivalent object');
		}

		########################################################################
		## TC-15: Return values when called for calculation
		########################################################################

		$total = 0;
		$w = new type_weight(2, 'kg')->convert('g'); // should be 2000 g
		$total += $w->value; // should add the numeric value, not a string or object
		$total += $w->value; // should add the numeric value, not a string or object

		if (abs($total - 4000) > 0.01) {
			throw new Exception('TC-15: value should be usable in calculations (got total '. $total .')');
		}

		return true;

	} catch (Exception $e) {

		echo ' [Failed]'. PHP_EOL . 'Error: '. $e->getMessage();
		return false;

	} finally {
		// No DB writes — no rollback needed
	}
