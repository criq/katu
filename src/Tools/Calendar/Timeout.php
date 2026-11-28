<?php

namespace Katu\Tools\Calendar;

class Timeout
{
	protected string $timeout;
	protected ?Time $referenceTime = null;

	public function __construct(string|int|float $timeout, ?Time $referenceTime = null)
	{
		$this->setTimeout($timeout);
		$this->setReferenceTime($referenceTime);
	}

	public function setTimeout(string|int|float $value): Timeout
	{
		$this->timeout = (string)$value;

		return $this;
	}

	public function getTimeout(): string
	{
		return $this->timeout;
	}

	public function setReferenceTime(?Time $referenceTime): Timeout
	{
		$this->referenceTime = $referenceTime;

		return $this;
	}

	public function getReferenceTime(): ?Time
	{
		$timeClass = \App\App::getContainer()->get(\Katu\Tools\Calendar\Time::class);

		return $this->referenceTime ?: new $timeClass;
	}

	public function getSeconds(): Seconds
	{
		$secondsClass = \App\App::getContainer()->get(\Katu\Tools\Calendar\Seconds::class);
		$timeClass = \App\App::getContainer()->get(\Katu\Tools\Calendar\Time::class);

		if (is_numeric($this->getTimeout())) {
			return new $secondsClass(abs($this->getTimeout()) * -1);
		} elseif (is_string($this->getTimeout())) {
			return (new $timeClass("- {$this->getTimeout()}"))->getAge();
		}

		throw new \Katu\Exceptions\InputErrorException("Invalid timeout.");
	}

	public function getTime(): Time
	{
		return (clone $this->getReferenceTime())->modify("{$this->getSeconds()->getValue()} seconds");
	}

	public function getInterval(): ?Interval
	{
		try {
			return new Interval($this->getTime(), $this->getReferenceTime());
		} catch (\Throwable $e) {
			return null;
		}
	}

	public function fits(\DateTime $datetime): bool
	{
		return $this->getTime()->getTimestamp() <= $datetime->getTimestamp();
	}
}
