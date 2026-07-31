<?php

namespace DeptOfScrapyardRobotics\Actuators\GenericButtons;

use Fabricate\NutsAndBolts\MagicAliases\Circuit;
use Fabricate\NutsAndBolts\ServiceProvider;

class GenericButtonsServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Circuit::addCircuit('generic-button', GenericButton::class);
        Circuit::addCircuit('generic-button-pad', GenericButtonPad::class);
    }
}
