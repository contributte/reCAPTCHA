<?php declare(strict_types = 1);

namespace Tests\Cases\Http;

use ArrayObject;
use Contributte\ReCaptcha\Http\StreamHttpClient;
use Contributte\Tester\Toolkit;
use Nette\Utils\Json;
use Tester\Assert;

require __DIR__ . '/../../bootstrap.php';

function freePort(): int
{
	$socket = stream_socket_server('tcp://127.0.0.1:0');
	assert($socket !== false);
	$name = (string) stream_socket_get_name($socket, false);
	fclose($socket);

	return (int) substr($name, strrpos($name, ':') + 1);
}

// Parameters are sent as a form encoded POST body, not in the URL
Toolkit::test(function (): void {
	$port = freePort();
	$process = proc_open(
		[PHP_BINARY, '-S', '127.0.0.1:' . $port, __DIR__ . '/../../Fixtures/echo-server.php'],
		[1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
		$pipes
	);
	assert($process !== false);

	try {
		for ($i = 0; $i < 50 && @fsockopen('127.0.0.1', $port) === false; $i++) {
			usleep(100000);
		}

		$client = new StreamHttpClient(timeout: 5, retries: 1);
		$content = $client->post('http://127.0.0.1:' . $port . '/siteverify', [
			'secret' => 'secret-key',
			'response' => 'token',
			'remoteip' => '1.2.3.4',
		]);

		Assert::notNull($content);
		Assert::same([
			'method' => 'POST',
			'uri' => '/siteverify',
			'contentType' => 'application/x-www-form-urlencoded',
			'body' => 'secret=secret-key&response=token&remoteip=1.2.3.4',
		], Json::decode((string) $content, forceArrays: true));
	} finally {
		proc_terminate($process);
		proc_close($process);
	}
});

// A failed request returns null and no error, not even a suppressed one, contains the secret
Toolkit::test(function (): void {
	$errors = new ArrayObject();
	set_error_handler(function (int $severity, string $message) use ($errors): bool {
		$errors->append($message);

		return true;
	});

	try {
		$client = new StreamHttpClient(timeout: 1, retries: 2);
		$content = $client->post('http://127.0.0.1:' . freePort() . '/siteverify', [
			'secret' => 'secret-key',
			'response' => 'token',
		]);
	} finally {
		restore_error_handler();
	}

	Assert::null($content);
	Assert::same(StreamHttpClient::class . ': Unable to make HTTP request.', $errors[count($errors) - 1]);
	foreach ($errors as $message) {
		Assert::notContains('secret-key', $message);
	}
});
