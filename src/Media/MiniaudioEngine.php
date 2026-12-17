<?php

namespace Jovian\Media\Miniaudio\Media;

use ma_sound;
use ma_engine;
use Surface\Contracts\Media\Sound;
use Surface\Contracts\Media\PlaysSounds;

/**
 * Sounds mixed and played by miniaudio's engine, on threads of its own.
 */
class MiniaudioEngine implements PlaysSounds
{
    /** Opened with the first sound. */
    private ?ma_engine $engine = null;

    private float $volume = 1.0;

    /** @var list<MiniaudioVoice> the voices that have not ended, held so each is heard to its end */
    private array $voices = [];

    public function load(string $file, bool $stream = false): ?Sound
    {
        $results = null;

        // Every voice is placed by its own volume alone, so miniaudio's placing in space is left out.
        $flags = ($stream ? MA_SOUND_FLAG_STREAM : MA_SOUND_FLAG_DECODE) | MA_SOUND_FLAG_NO_SPATIALIZATION;

        if ($this->open() && ($source = $this->fromFile($file, $flags))) {
            $length = null;
            $known = ma_sound_get_length_in_seconds($source, $length) === MA_SUCCESS;
            $results = new MiniaudioSound($this, $source, $file, $flags, $known ? $length : null);
        }

        return $results;
    }

    public function setVolume(float $volume): void
    {
        $this->volume = $volume;

        if ($this->engine) {
            ma_engine_set_volume($this->engine, $volume);
        }
    }

    public function turn(): void
    {
        foreach ($this->voices as $voice) {
            $voice->turn();
        }

        $this->voices = array_values(array_filter($this->voices, fn(MiniaudioVoice $voice) => !$voice->ended()));
    }

    public function playing(): bool
    {
        return array_any($this->voices, fn(MiniaudioVoice $voice) => $voice->playing());
    }

    public function release(): void
    {
        foreach ($this->voices as $voice) {
            $voice->stop();
        }

        $this->voices = [];

        if ($this->engine) {
            ma_engine_uninit($this->engine);
            $this->engine = null;
        }
    }

    /**
     * A new voice of a sound. miniaudio copies a sound that is in memory, and the copies share it. It
     * does not copy a streamed one, so that is opened again.
     */
    public function voice(MiniaudioSound $sound, float $volume, bool $loop): ?MiniaudioVoice
    {
        $results = null;

        if ($native = $this->engine ? $this->another($sound) : null) {
            ma_sound_set_volume($native, $volume);
            ma_sound_set_looping($native, $loop);

            if (ma_sound_start($native) === MA_SUCCESS) {
                $this->voices[] = $results = new MiniaudioVoice($sound, $native);
            } else {
                ma_sound_uninit($native);
            }
        }

        return $results;
    }

    /**
     * Stops the voices of a sound that is let go.
     */
    public function stopVoices(MiniaudioSound $sound): void
    {
        foreach ($this->voices as $voice) {
            if ($voice->sound === $sound) {
                $voice->stop();
            }
        }
    }

    private function another(MiniaudioSound $sound): ?ma_sound
    {
        if ($sound->streamed()) {
            $results = $this->fromFile($sound->file, $sound->flags);
        } else {
            $native = new ma_sound();
            $copied = ma_sound_init_copy($this->engine, $sound->source(), $sound->flags, null, $native);
            $results = ($copied === MA_SUCCESS) ? $native : null;
        }

        return $results;
    }

    private function fromFile(string $file, int $flags): ?ma_sound
    {
        $native = new ma_sound();
        $loaded = ma_sound_init_from_file($this->engine, $file, $flags, null, null, $native);

        return ($loaded === MA_SUCCESS) ? $native : null;
    }

    /**
     * Opens the system's sound device, once.
     */
    private function open(): bool
    {
        if (is_null($this->engine)) {
            $engine = new ma_engine();

            if (ma_engine_init(null, $engine) === MA_SUCCESS) {
                $this->engine = $engine;
                ma_engine_set_volume($engine, $this->volume);
            }
        }

        return !is_null($this->engine);
    }
}
