miniaudio for Venusian Topside: a sound engine. It loads sounds, mixes many at once and plays them.

## Requirements

- PHP 8.4.27+ or 8.5.12+, on Linux or macOS
- ext-miniaudio 0.11.1 or newer, which has miniaudio compiled into it

## Install

```bash
composer require jovian/topside-miniaudio
```

Name the driver in `config/media.php`, or in the environment:

```
MEDIA_SOUNDS=miniaudio
```

## Use

```php
Media::sound(storage_path('sounds/click.wav'))?->play();

$this->music = Media::sound(storage_path('sounds/theme.mp3'), stream: true)?->play(volume: 0.4, loop: true);
$this->music?->pause();
```

- It plays WAV, FLAC, MP3 and Ogg Vorbis files.
- Each `play()` is a voice of its own, so a sound overlaps itself.
- A streamed sound is read from its file as it plays, and each voice opens the file again.
- `Media::sounds()?->setVolume(0.5)` is the volume over every sound.
- The sound device is opened when the first sound is loaded.

## License

MIT. See [LICENSE](LICENSE).
