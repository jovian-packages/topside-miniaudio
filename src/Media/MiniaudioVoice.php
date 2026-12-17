<?php

namespace Jovian\Media\Miniaudio\Media;

use ma_sound;
use Surface\Contracts\Media\Voice;

class MiniaudioVoice implements Voice
{
    /**
     * @param ma_sound|null $native null once it has ended
     */
    public function __construct(
        public readonly MiniaudioSound $sound,
        private ?ma_sound $native,
    ) {}

    public function stop(): void
    {
        if ($this->native) {
            ma_sound_uninit($this->native);
            $this->native = null;
        }
    }

    public function pause(): void
    {
        if ($this->native) {
            ma_sound_stop($this->native);
        }
    }

    public function resume(): void
    {
        // miniaudio starts a sound that reached its end from the beginning.
        if ($this->native && !ma_sound_at_end($this->native)) {
            ma_sound_start($this->native);
        }
    }

    public function setVolume(float $volume): void
    {
        if ($this->native) {
            ma_sound_set_volume($this->native, $volume);
        }
    }

    public function playing(): bool
    {
        return $this->native && ma_sound_is_playing($this->native) && !ma_sound_at_end($this->native);
    }

    public function ended(): bool
    {
        return is_null($this->native);
    }

    /**
     * Frees it once it has reached its end.
     */
    public function turn(): void
    {
        if ($this->native && ma_sound_at_end($this->native)) {
            $this->stop();
        }
    }
}
