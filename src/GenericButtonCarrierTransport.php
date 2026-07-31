<?php

namespace DeptOfScrapyardRobotics\Actuators\GenericButtons;

use GeneralPurposeIO\Digital\DigitalInputPin;

class GenericButtonCarrierTransport
{
    public readonly string $active_transport;

    /**
     * @throws GenericButtonException
     */
    public function __construct(
        protected ?DigitalInputPin $digital = null,
    ) {
        $this->active_transport = $this->detectTransport();
    }

    public function isHigh(): bool
    {
        return $this->digital->isHigh();
    }

    public function isLow(): bool
    {
        return $this->digital->isLow();
    }

    public function input(): DigitalInputPin
    {
        return $this->digital;
    }

    public function close(): void
    {
        $this->digital->close();
    }

    /**
     * @throws GenericButtonException
     */
    protected function detectTransport(): string
    {
        if (! is_null($this->digital)) {
            return 'gpio';
        }

        throw GenericButtonException::transportMissingProtocol();
    }
}
