<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Replies;

use DateTimeInterface;

final class Embed
{
    /** @var array<string, mixed> */
    private array $data = [];

    public static function make(?string $title = null, ?string $description = null): self
    {
        $embed = new self();
        $embed->data = array_filter(['title' => $title, 'description' => $description], fn (?string $text) => $text !== null);

        return $embed;
    }

    public function title(string $title): self
    {
        return $this->set('title', $title);
    }

    public function description(string $description): self
    {
        return $this->set('description', $description);
    }

    public function url(string $url): self
    {
        return $this->set('url', $url);
    }

    /**
     * @param  int|string  $color  0x5865F2 or "#5865F2"
     */
    public function color(int|string $color): self
    {
        return $this->set('color', is_string($color) ? (int) hexdec(ltrim($color, '#')) : $color);
    }

    public function field(string $name, string $value, bool $inline = false): self
    {
        $this->data['fields'][] = ['name' => $name, 'value' => $value, 'inline' => $inline];

        return $this;
    }

    public function author(string $name, ?string $url = null, ?string $iconUrl = null): self
    {
        return $this->set('author', array_filter(['name' => $name, 'url' => $url, 'icon_url' => $iconUrl]));
    }

    public function footer(string $text, ?string $iconUrl = null): self
    {
        return $this->set('footer', array_filter(['text' => $text, 'icon_url' => $iconUrl]));
    }

    public function image(string $url): self
    {
        return $this->set('image', ['url' => $url]);
    }

    public function thumbnail(string $url): self
    {
        return $this->set('thumbnail', ['url' => $url]);
    }

    public function timestamp(DateTimeInterface $time): self
    {
        return $this->set('timestamp', $time->format(DateTimeInterface::ATOM));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->data;
    }

    private function set(string $key, mixed $value): self
    {
        $this->data[$key] = $value;

        return $this;
    }
}
