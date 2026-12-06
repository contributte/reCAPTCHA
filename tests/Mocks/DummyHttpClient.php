<?php declare(strict_types = 1);

namespace Tests\Mocks;

use Contributte\ReCaptcha\Http\HttpClient;

final class DummyHttpClient implements HttpClient
{

	private ?string $response = null;

	/** @var array<array{url: string, parameters: array<string, string>}> */
	private array $requests = [];

	/**
	 * @param array<string, string> $parameters
	 */
	public function post(string $url, array $parameters): string|null
	{
		$this->requests[] = ['url' => $url, 'parameters' => $parameters];

		return $this->response;
	}

	public function setResponse(?string $response): void
	{
		$this->response = $response;
	}

	/**
	 * @return array<array{url: string, parameters: array<string, string>}>
	 */
	public function getRequests(): array
	{
		return $this->requests;
	}

}
