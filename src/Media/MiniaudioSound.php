<?php

namespace Jovian\Media\Miniaudio\Media;

use ma_sound;
use Surface\Contracts\Media\Sound;
use Surface\Contracts\Media\Voice;

class MiniaudioSound implements Sound
{
    /**
     * @param ma_sound|null $source the loaded sound, which its voices are copied from and is never played
     * @param int $flags miniaudio's MA_SOUND_FLAG_* it was loaded with
     */
    public function __construct(
        private readonly MiniaudioEngine $engine,
        private ?ma_sound $source,
        public readonly string $file,
        public readonly int $flags,
        private readonly ?float $duration,
    ) {}

    public function play(float $volume = 1.0, bool $loop = false): ?Voice
    {
        return $this->source ? $this->engine->voice($this, $volume, $loop) : null;
    }

    public function duration(): ?float
    {
        return $this->duration;
    }

    public function release(): void
    {
        if ($this->source) {
            $this->engine->stopVoices($this);
            ma_sound_uninit($this->source);
            $this->source = null;
        }
    }

    public function source(): ?ma_sound
    {
        return $this->source;
    }

    public function streamed(): bool
    {
        return ($this->flags & MA_SOUND_FLAG_STREAM) !== 0;
    }
}
