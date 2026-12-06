<?php declare(strict_types = 1);

namespace Contributte\ReCaptcha\Http;

interface HttpClient
{

	/**
	 * Sends the parameters as an application/x-www-form-urlencoded POST body.
	 * Returns the response body, or null when the request failed.
	 *
	 * @param array<string, string> $parameters
	 */
	public function post(string $url, array $parameters): string|null;

}
