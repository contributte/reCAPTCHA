<?php declare(strict_types = 1);

namespace Contributte\ReCaptcha\Http;

final class StreamHttpClient implements HttpClient
{

	public function __construct(
		private readonly int $timeout = 5,
		private readonly int $retries = 3,
		private readonly ?string $proxy = null,
	)
	{
	}

	/**
	 * @param array<string, string> $parameters
	 */
	public function post(string $url, array $parameters): string|null
	{
		$content = false;
		$retries = $this->retries;
		$context = $this->createContext(http_build_query($parameters));

		while ($retries > 0 && $content === false) {
			// Warnings of failed requests are suppressed on purpose, they would end up in logs and error reports
			$content = @file_get_contents($url, false, $context);
			$retries--;
		}

		if ($content === false) {
			trigger_error(self::class . ': Unable to make HTTP request.', E_USER_WARNING);

			return null;
		}

		return $content;
	}

	/**
	 * @return resource
	 */
	private function createContext(string $body)
	{
		$headers = ['Content-Type: application/x-www-form-urlencoded'];

		$options = [
			'http' => [
				'method' => 'POST',
				'content' => $body,
				'timeout' => $this->timeout,
			],
		];

		if ($this->proxy !== null) {
			$proxyUrl = $this->normalizeProxyUrl($this->proxy);
			$options['http']['proxy'] = $proxyUrl;
			$options['http']['request_fulluri'] = true;

			// Handle proxy authentication if present in URL
			$parsedProxy = parse_url($this->proxy);
			if ($parsedProxy !== false && isset($parsedProxy['user'])) {
				$credentials = $parsedProxy['user'];
				if (isset($parsedProxy['pass'])) {
					$credentials .= ':' . $parsedProxy['pass'];
				}

				$headers[] = 'Proxy-Authorization: Basic ' . base64_encode($credentials);
			}
		}

		$options['http']['header'] = $headers;

		return stream_context_create($options);
	}

	private function normalizeProxyUrl(string $proxy): string
	{
		$parsed = parse_url($proxy);

		// If already in tcp:// format, return as-is
		if ($parsed !== false && isset($parsed['scheme']) && $parsed['scheme'] === 'tcp') {
			// Remove auth from tcp:// URL for the proxy option
			$host = $parsed['host'] ?? '';
			$port = isset($parsed['port']) ? ':' . $parsed['port'] : '';

			return 'tcp://' . $host . $port;
		}

		// Convert http:// or https:// proxy to tcp:// format
		if ($parsed !== false && isset($parsed['host'])) {
			$host = $parsed['host'];
			$port = isset($parsed['port']) ? ':' . $parsed['port'] : ':8080';

			return 'tcp://' . $host . $port;
		}

		// Handle simple host:port format
		if (strpos($proxy, '://') === false) {
			// Check if port is already included
			if (strpos($proxy, ':') !== false) {
				return 'tcp://' . $proxy;
			}

			return 'tcp://' . $proxy . ':8080';
		}

		return $proxy;
	}

}
