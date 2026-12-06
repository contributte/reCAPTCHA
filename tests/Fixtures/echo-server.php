<?php declare(strict_types = 1);

// phpcs:disable SlevomatCodingStandard.Variables.DisallowSuperGlobalVariable
// Router of the PHP built-in server used by the StreamHttpClient tests: describes the received request as JSON
header('Content-Type: application/json');
echo json_encode([
	'method' => $_SERVER['REQUEST_METHOD'],
	'uri' => $_SERVER['REQUEST_URI'],
	'contentType' => $_SERVER['CONTENT_TYPE'] ?? null,
	'body' => file_get_contents('php://input'),
]);
