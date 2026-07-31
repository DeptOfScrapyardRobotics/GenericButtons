<?php

namespace DeptOfScrapyardRobotics\Actuators\GenericButtons;

use Fabricate\Contracts\Actuation\ActuatorException;

class GenericButtonException extends ActuatorException
{
    public static function unknownButton(string|int $name): static
    {
        return new static("Button [{$name}] is not present in this pad.");
    }

    public static function invalidHoldThreshold(int $milliseconds): static
    {
        return new static("Button hold threshold must be non-negative, got [{$milliseconds}].");
    }

    public static function transportMissingProtocol(): static
    {
        return new static('Generic buttons require a GPIO capable connection.');
    }
}
