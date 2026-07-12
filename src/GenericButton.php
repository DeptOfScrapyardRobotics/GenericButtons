<?php

namespace DeptOfScrapyardRobotics\Actuators\GenericButtons;

use BareMetal\Actuation\Actuator;
use BareMetal\Contracts\Actuators\HumanInput\BasicButtonFunctionality;
use GPIO\Digital\Input\DigitalInput;

/**
 * GPIO-backed on/off button. Typical wiring is active-low with an internal
 * pull-up (LineBias::PULL_UP) on the DigitalInput factory — without a bias
 * the line floats and reads are unreliable.
 */
class GenericButton extends Actuator implements BasicButtonFunctionality
{
    public function __construct(
        protected DigitalInput $input,
        protected bool $active_low = true,
    ) {}

    public function isDown(): bool
    {
        $high = $this->input->isHigh();

        return $this->active_low ? ! $high : $high;
    }

    public function input(): DigitalInput
    {
        return $this->input;
    }

    public function isActiveLow(): bool
    {
        return $this->active_low;
    }
}
