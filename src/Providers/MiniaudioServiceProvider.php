<?php

namespace Jovian\Media\Miniaudio\Providers;

use Surface\Media\SoundEngineManager;
use Voyager\NutsAndBolts\ServiceProvider;
use Jovian\Media\Miniaudio\Media\MiniaudioEngine;

class MiniaudioServiceProvider extends ServiceProvider
{
    /**
     * Adds this library's sound engine to topside's manager, for config.media.sounds to name.
     */
    public function register(): void
    {
        $this->callAfterResolving(
            SoundEngineManager::class,
            fn(SoundEngineManager $engines) => $engines->extend('miniaudio', fn() => new MiniaudioEngine()),
        );
    }
}
