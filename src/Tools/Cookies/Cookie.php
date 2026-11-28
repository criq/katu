<?php

namespace Katu\Tools\Cookies;

use Katu\Tools\Calendar\Time;

class Cookie
{
	protected $domain;
	protected $isHttpOnly;
	protected $isSecure;
	protected $key;
	protected $lifetime;
	protected $path;
	protected $timeExpires;
	protected $value;

	public function __construct(string $key, ?string $value = null)
	{
		$this->setKey($key);
		$this->setValue($value);
	}

	public function setKey(string $key): Cookie
	{
		$this->key = $key;

		return $this;
	}

	public function getKey(): string
	{
		return $this->key;
	}

	public function setValue(?string $value): Cookie
	{
		$this->value = $value;

		return $this;
	}

	public function getValue(): ?string
	{
		return $this->value;
	}

	public function setTimeExpires(?Time $time): Cookie
	{
		$this->timeExpires = $time;

		return $this;
	}

	public function getTimeExpires(): ?Time
	{
		return $this->timeExpires;
	}

	public function getTimestampExpires(): ?int
	{
		if ($this->getTimeExpires()) {
			return $this->getTimeExpires()->getTimestamp();
		}

		$ttl = \App\App::getCookieConfig()->getLifetime();
		$time = new Time("+ {$ttl} seconds");

		return $time->getTimestamp();
	}

	public function getPath(): string
	{
		return \App\App::getCookieConfig()->getPath();
	}

	public function getDomain(): string
	{
		return \App\App::getCookieConfig()->getDomain();
	}

	public function getIsSecure(): bool
	{
		return \App\App::getCookieConfig()->getIsSecure();
	}

	public function getIsHttpOnly(): bool
	{
		return \App\App::getCookieConfig()->getIsHTTPOnly();
	}

	public function getSameSite(): string
	{
		return \App\App::getCookieConfig()->getSameSite();
	}

	public function persist(): bool
	{
		return setcookie(
			$this->getKey(),
			(string)$this->getValue(),
			[
				"expires" => (int)$this->getTimestampExpires(),
				"path" => $this->getPath(),
				"domain" => $this->getDomain(),
				"secure" => $this->getIsSecure(),
				"httponly" => $this->getIsHttpOnly(),
				"samesite" => $this->getSameSite(),
			],
		);
	}

	public function expire(): bool
	{
		return setcookie(
			$this->getKey(),
			"",
			[
				"expires" => (new Time("- 1 year"))->getTimestamp(),
				"path" => $this->getPath(),
				"domain" => $this->getDomain(),
				"secure" => $this->getIsSecure(),
				"httponly" => $this->getIsHttpOnly(),
				"samesite" => $this->getSameSite(),
			],
		);
	}
}
