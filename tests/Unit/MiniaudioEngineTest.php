<?php

use Surface\Media\Media;
use Voyager\Config\Repository;
use Voyager\IOPools\EventLoop;
use Voyager\IOPools\LoopWaiter;
use Voyager\Core\RenderedInstance;
use Psr\Log\AbstractLogger;
use Voyager\IOPools\ResourceRegistry;
use Surface\Media\MediaServiceProvider;
use Voyager\IOPools\Waiter\StreamSelectWaiterBackend;
use Voyager\IOPools\PromiseEngines\GuzzlePromiseEngine;
use Jovian\Media\Miniaudio\Providers\MiniaudioServiceProvider;

/*
 * The tone is half a second long. The engine's volume is 0 before anything is loaded, so nothing is heard.
 */

beforeEach(function () {
    $app = new RenderedInstance(dirname(__DIR__, 2));
    $app->registerInstance('config', new Repository(['media' => ['player' => null, 'sounds' => 'miniaudio']]));
    $app->registerInstance('log', test()->log = new class extends AbstractLogger {
        public array $lines = [];

        public function log($level, string|Stringable $message, array $context = []): void
        {
            $this->lines[] = "{$level}: {$message}";
        }
    });
    $registry = new ResourceRegistry();
    $app->registerInstance('event-loop', test()->loop = new EventLoop(
        $registry,
        new LoopWaiter($registry, new StreamSelectWaiterBackend(), 5_000_000),
        new GuzzlePromiseEngine(),
    ));
    (new MediaServiceProvider($app))->register();
    (new MiniaudioServiceProvider($app))->register();
    Media::sounds()->setVolume(0.0);
    test()->tone = dirname(__DIR__).'/Fixtures/tone.wav';
});

afterEach(fn () => Media::close());

/**
 * Turns the loop until something is so, and answers the seconds it took.
 */
function turnUntil(Closure $so, float $limit = 5.0): float
{
    $began = microtime(true);

    while (!$so() && (microtime(true) - $began < $limit)) {
        test()->loop->registry->tick();
        usleep(4_000);
    }

    expect($so())->toBeTrue();

    return microtime(true) - $began;
}

it('plays a sound over itself, each to its own end, and the loop ends with them', function (bool $stream) {
    $tone = Media::sound(test()->tone, $stream);
    expect($tone->duration())->toEqualWithDelta(0.5, 0.01);

    $first = $tone->play();
    $began = microtime(true);
    turnUntil(fn (): bool => microtime(true) - $began > 0.25);
    $second = $tone->play(0.5);

    expect($first->playing())->toBeTrue()
        ->and($second->playing())->toBeTrue();

    turnUntil(fn (): bool => !$first->playing());
    expect($second->playing())->toBeTrue()
        ->and(microtime(true) - $began)->toBeGreaterThan(0.4);

    // Nothing else is on the loop, so it runs until the second one has ended.
    test()->loop->run();
    expect($second->playing())->toBeFalse()
        ->and(microtime(true) - $began)->toBeBetween(0.65, 1.5);
})->with(['loaded whole' => false, 'streamed' => true]);

it('loops a sound, pauses it, plays on and stops it', function () {
    $music = Media::sound(test()->tone, true)->play(0.4, true);
    $began = microtime(true);
    turnUntil(fn (): bool => microtime(true) - $began > 0.8);
    expect($music->playing())->toBeTrue();

    $music->pause();
    test()->loop->registry->tick();
    expect($music->playing())->toBeFalse()
        ->and(test()->loop->registry->hasWork())->toBeFalse();

    $music->resume();
    $music->setVolume(0.8);
    test()->loop->registry->tick();
    expect($music->playing())->toBeTrue()
        ->and(test()->loop->registry->hasWork())->toBeTrue();

    $music->stop();
    test()->loop->registry->tick();
    expect($music->playing())->toBeFalse()
        ->and(test()->loop->registry->hasWork())->toBeFalse();
});

it('answers no sound for a file it cannot play', function (string $file) {
    expect(Media::sound($file))->toBeNull()
        ->and(test()->log->lines)->toBe(["warning: A sound was not loaded: the sound engine cannot play [{$file}]."]);
})->with(['missing' => '/nowhere/missing.wav', 'not a sound' => __FILE__]);
