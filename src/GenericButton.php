<?php

namespace DeptOfScrapyardRobotics\Actuators\GenericButtons;

use Fabricate\Contracts\Actuation\HumanInput\ButtonHoldThreshold;
use Fabricate\Contracts\Actuation\Interfaces\Button;
use Fabricate\Contracts\Circuits\Attributes\IntegratedCircuit;
use GeneralPurposeIO\Contracts\Digital\LineBias;
use GeneralPurposeIO\Digital\DigitalIO;
use GeneralPurposeIO\Digital\DigitalInputPin;

#[IntegratedCircuit('GPIO')]
class GenericButton implements Button
{
    protected bool $down = false;

    protected bool $pressed = false;

    protected bool $released = false;

    protected ?int $down_since_ns = null;

    /** @var list<array{down: bool, pressed: bool, released: bool, holding: bool, at_ns: int}> */
    protected array $history = [];

    public function __construct(
        protected GenericButtonCarrierTransport $transport,
        protected bool $active_low = true,
        protected string $button_label = 'button',
        protected int $hold_ms = ButtonHoldThreshold::DEFAULT->value,
    ) {}

    public function label(): string
    {
        return $this->button_label;
    }

    public function poll(): static
    {
        $at = hrtime(true);
        $was_down = $this->down;
        $this->down = $this->active_low ? $this->transport->isLow() : $this->transport->isHigh();
        $this->pressed = $this->down && ! $was_down;
        $this->released = ! $this->down && $was_down;
        if ($this->pressed) {
            $this->down_since_ns = $at;
        } elseif ($this->released) {
            $this->down_since_ns = null;
        }
        $this->history[] = [
            'down' => $this->down,
            'pressed' => $this->pressed,
            'released' => $this->released,
            'holding' => $this->isHolding(),
            'at_ns' => $at,
        ];

        return $this;
    }

    public function isDown(): bool
    {
        return $this->active_low ? $this->transport->isLow() : $this->transport->isHigh();
    }

    public function isUp(): bool
    {
        return ! $this->isDown();
    }

    public function input(): DigitalInputPin
    {
        return $this->transport->input();
    }

    public function isActiveLow(): bool
    {
        return $this->active_low;
    }

    public function isPressed(): bool
    {
        return $this->pressed;
    }

    public function wasReleased(): bool
    {
        return $this->released;
    }

    public function isHolding(): bool
    {
        return $this->down && $this->heldMs() >= $this->hold_ms;
    }

    public function heldMs(): int
    {
        return is_null($this->down_since_ns) ? 0 : (int) ((hrtime(true) - $this->down_since_ns) / 1_000_000);
    }

    public function holdMs(): int
    {
        return $this->hold_ms;
    }

    public function setHoldMs(int $hold_ms): static
    {
        if ($hold_ms < 0) {
            throw GenericButtonException::invalidHoldThreshold($hold_ms);
        }
        $this->hold_ms = $hold_ms;

        return $this;
    }

    public function history(): array
    {
        return $this->history;
    }

    public function clearHistory(): static
    {
        $this->history = [];

        return $this;
    }

    public static function fromDigitalInput(
        DigitalInputPin $input,
        bool $active_low = true,
        string $label = 'button',
        int $hold_ms = ButtonHoldThreshold::DEFAULT->value,
    ): static {
        return new static(
            new GenericButtonCarrierTransport(digital: $input),
            $active_low,
            $label,
            $hold_ms,
        );
    }

    public static function gpio(
        string|int $device,
        int $pin,
        ?string $adapter = null,
        LineBias $bias = LineBias::PULL_UP,
        bool $active_low = true,
        string $label = 'button',
        int $hold_ms = ButtonHoldThreshold::DEFAULT->value,
    ): static {
        $input = DigitalIO::adapter($adapter)
            ->device($device)
            ->bus()
            ->input($pin, line_bias: $bias);

        return static::fromDigitalInput($input, $active_low, $label, $hold_ms);
    }

    public function close(): void
    {
        $this->transport->close();
    }
}
