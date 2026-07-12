<?php

namespace DeptOfScrapyardRobotics\Actuators\GenericButtons;

use BareMetal\Contracts\Actuators\ActuationException;

class GenericButtonException extends ActuationException
{
    public static function inputRequired(): static
    {
        return new static('GenericButton requires a DigitalInput connection.');
    }
}
