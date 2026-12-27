<?php

	return [
		'f:error_document' => [
			'resolve' => [
				'#^error_document$#' => [
					'controller' => 'app://frontend/pages/error_document.inc.php',
					'params' => '',
				],
			],
			'options' => [
				'redirect' => false,
			],
		],
	];
