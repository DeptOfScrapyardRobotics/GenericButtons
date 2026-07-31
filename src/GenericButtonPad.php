<?php

namespace DeptOfScrapyardRobotics\Actuators\GenericButtons;

use Fabricate\Contracts\Actuation\Interfaces\ButtonPad;
use Fabricate\Contracts\Circuits\Attributes\IntegratedCircuit;
use GeneralPurposeIO\Contracts\Digital\LineBias;
use GeneralPurposeIO\Digital\DigitalIO;
use GeneralPurposeIO\Digital\DigitalInputPin;

#[IntegratedCircuit('GPIO')]
class GenericButtonPad implements ButtonPad
{
    /** @param array<string, GenericButton> $buttons */
    public function __construct(protected array $buttons) {}

    /** @param array<string, DigitalInputPin> $inputs */
    public static function fromDigitalInputs(array $inputs, bool $active_low = true): static
    {
        $buttons = [];
        foreach ($inputs as $name => $input) {
            $label = (string) $name;
            $buttons[$label] = GenericButton::fromDigitalInput($input, $active_low, $label);
        }

        return new static($buttons);
    }

    /** @param array<string, int> $pins */
    public static function gpio(
        string|int $device,
        array $pins,
        ?string $adapter = null,
        LineBias $bias = LineBias::PULL_UP,
        bool $active_low = true,
    ): static {
        $bus = DigitalIO::adapter($adapter)->device($device)->bus();
        $inputs = [];
        foreach ($pins as $name => $pin) {
            $inputs[$name] = $bus->input($pin, line_bias: $bias);
        }

        return static::fromDigitalInputs($inputs, $active_low);
    }

    /**
     * @throws GenericButtonException
     */
    public function button(string|int $name): GenericButton
    {
        if (! isset($this->buttons[$name])) {
            throw GenericButtonException::unknownButton($name);
        }

        return $this->buttons[$name];
    }

    /** @return array<string, GenericButton> */
    public function buttons(): array
    {
        return $this->buttons;
    }

    /** @return list<string> */
    public function pressed(): array
    {
        return array_keys(array_filter($this->buttons, fn (GenericButton $button): bool => $button->isDown()));
    }

    public function poll(): static
    {
        foreach ($this->buttons as $button) {
            $button->poll();
        }

        return $this;
    }

    /** @return list<string> */
    public function labels(): array
    {
        return array_keys($this->buttons);
    }

    public function has(string $label): bool
    {
        return isset($this->buttons[$label]);
    }

    public function isDown(string $label): bool
    {
        return $this->button($label)->isDown();
    }

    public function isPressed(string $label): bool
    {
        return $this->button($label)->isPressed();
    }

    public function wasReleased(string $label): bool
    {
        return $this->button($label)->wasReleased();
    }

    public function isHolding(string $label): bool
    {
        return $this->button($label)->isHolding();
    }

    /** @return list<string> */
    public function downLabels(): array
    {
        return array_values(array_filter($this->labels(), fn (string $label): bool => $this->isDown($label)));
    }

    /** @return list<string> */
    public function pressedLabels(): array
    {
        return array_values(array_filter($this->labels(), fn (string $label): bool => $this->isPressed($label)));
    }

    /** @return list<string> */
    public function holdingLabels(): array
    {
        return array_values(array_filter($this->labels(), fn (string $label): bool => $this->isHolding($label)));
    }

    public function anyDown(string ...$labels): bool
    {
        $labels = $labels === [] ? $this->labels() : $labels;

        return array_any($labels, fn (string $label): bool => $this->isDown($label));
    }

    public function allDown(string ...$labels): bool
    {
        $labels = $labels === [] ? $this->labels() : $labels;

        return $labels !== [] && array_all($labels, fn (string $label): bool => $this->isDown($label));
    }

    public function chord(string ...$labels): bool
    {
        return $this->allDown(...$labels);
    }

    public function anyPressed(string ...$labels): bool
    {
        $labels = $labels === [] ? $this->labels() : $labels;

        return array_any($labels, fn (string $label): bool => $this->isPressed($label));
    }

    public function close(): void
    {
        foreach ($this->buttons as $button) {
            $button->close();
        }
    }
}
