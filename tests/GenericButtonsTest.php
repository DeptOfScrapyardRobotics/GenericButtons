<?php

use DeptOfScrapyardRobotics\Actuators\GenericButtons\GenericButton;
use DeptOfScrapyardRobotics\Actuators\GenericButtons\GenericButtonCarrierTransport;
use DeptOfScrapyardRobotics\Actuators\GenericButtons\GenericButtonPad;
use Fabricate\Contracts\Circuits\Attributes\IntegratedCircuit;
use GeneralPurposeIO\Digital\DigitalInputPin;
use GeneralPurposeIO\Digital\Drivers\DigitalIODriver;

require_once dirname(__DIR__, 3).'/vendor/autoload.php';
spl_autoload_register(function (string $class): void {
    $prefix = 'DeptOfScrapyardRobotics\\Actuators\\GenericButtons\\';
    if (str_starts_with($class, $prefix)) {
        require_once dirname(__DIR__).'/src/'.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';
    }
});

final class FakeButtonDriver extends DigitalIODriver
{
    public array $states = [];

    public bool $closed = false;

    public function read($pin): bool
    {
        return $this->states[$pin] ?? false;
    }

    public function write($pin, bool $state): bool
    {
        return $this->states[$pin] = $state;
    }

    public function listen(int $timeout, bool $rising_events, bool $falling_events, $pin): ?\GeneralPurposeIO\Digital\DigitalEdgeEvent
    {
        return null;
    }

    public function close(): void
    {
        $this->closed = true;
    }
}

it('reads active-low buttons and exposes their input', function () {
    $driver = new FakeButtonDriver;
    $driver->states[4] = false;
    $input = new DigitalInputPin(4, $driver);
    $button = GenericButton::fromDigitalInput($input);

    expect($button->isDown())->toBeTrue()
        ->and($button->isUp())->toBeFalse()
        ->and($button->input())->toBe($input)
        ->and($button->isActiveLow())->toBeTrue();
});

it('builds and reports a named button pad', function () {
    $driver = new FakeButtonDriver;
    $driver->states = [1 => false, 2 => true];
    $pad = GenericButtonPad::fromDigitalInputs([
        'accept' => new DigitalInputPin(1, $driver),
        'cancel' => new DigitalInputPin(2, $driver),
    ]);

    expect($pad->pressed())->toBe(['accept'])
        ->and($pad->button('cancel')->isUp())->toBeTrue()
        ->and(method_exists(GenericButton::class, 'gpio'))->toBeTrue()
        ->and(method_exists(GenericButtonPad::class, 'gpio'))->toBeTrue();
});

it('detects gpio carrier transport and rejects an empty carrier', function () {
    $driver = new FakeButtonDriver;
    $transport = new GenericButtonCarrierTransport(digital: new DigitalInputPin(4, $driver));

    expect($transport->active_transport)->toBe('gpio')
        ->and(fn () => new GenericButtonCarrierTransport)
        ->toThrow(\DeptOfScrapyardRobotics\Actuators\GenericButtons\GenericButtonException::class);
});

it('declares IntegratedCircuit GPIO attributes', function () {
    $button = (new ReflectionClass(GenericButton::class))->getAttributes(IntegratedCircuit::class)[0]->newInstance();
    $pad = (new ReflectionClass(GenericButtonPad::class))->getAttributes(IntegratedCircuit::class)[0]->newInstance();

    expect($button->protocols)->toBe(['GPIO'])
        ->and($pad->protocols)->toBe(['GPIO']);
});

it('declares provider discovery metadata and circuit aliases', function () {
    $manifest = json_decode(file_get_contents(dirname(__DIR__).'/composer.json'), true, flags: JSON_THROW_ON_ERROR);
    $provider = file_get_contents(dirname(__DIR__).'/src/GenericButtonsServiceProvider.php');

    expect($manifest['extra']['scrapyard-io']['providers'])->toContain(
        'DeptOfScrapyardRobotics\\Actuators\\GenericButtons\\GenericButtonsServiceProvider',
    )->and($provider)->toContain("'generic-button'", "'generic-button-pad'");
});
