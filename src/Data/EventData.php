<?php

declare(strict_types=1);

namespace Dacoo\Calengrid\Data;

use DateTimeInterface;
use Illuminate\Contracts\Support\Arrayable;

/**
 * @implements Arrayable<string, mixed>
 */
final class EventData implements Arrayable
{
    private int|string|null $id = null;

    private bool $allDay = false;

    private DateTimeInterface|string|null $start = null;

    private DateTimeInterface|string|null $end = null;

    private ?string $title = null;

    private ?string $url = null;

    private bool $shouldOpenUrlInNewTab = false;

    private ?string $backgroundColor = null;

    private ?string $borderColor = null;

    private ?string $textColor = null;

    /**
     * @var array<string, mixed>
     */
    private array $extendedProps = [];

    /**
     * @var array<string, mixed>
     */
    private array $extraProperties = [];

    public static function make(): static
    {
        return app(self::class);
    }

    public function id(int|string|null $id): static
    {
        $this->id = $id;

        return $this;
    }

    public function allDay(bool $allDay = true): static
    {
        $this->allDay = $allDay;

        return $this;
    }

    public function start(DateTimeInterface|string|null $start): static
    {
        $this->start = $start;

        return $this;
    }

    public function end(DateTimeInterface|string|null $end): static
    {
        $this->end = $end;

        return $this;
    }

    public function title(?string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function url(?string $url, bool $shouldOpenUrlInNewTab = false): static
    {
        $this->url = $url;
        $this->shouldOpenUrlInNewTab = $shouldOpenUrlInNewTab;

        return $this;
    }

    public function backgroundColor(?string $backgroundColor): static
    {
        $this->backgroundColor = $backgroundColor;

        return $this;
    }

    public function borderColor(?string $borderColor): static
    {
        $this->borderColor = $borderColor;

        return $this;
    }

    public function textColor(?string $textColor): static
    {
        $this->textColor = $textColor;

        return $this;
    }

    /**
     * @param  array<string, mixed>  $extendedProps
     */
    public function extendedProps(array $extendedProps): static
    {
        $this->extendedProps = $extendedProps;

        return $this;
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    public function extra(array $properties): static
    {
        $this->extraProperties = $properties;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'id' => $this->id,
            'allDay' => $this->allDay ?: null,
            'start' => $this->serializeDate($this->start),
            'end' => $this->serializeDate($this->end),
            'title' => $this->title,
            'url' => $this->url,
            'shouldOpenUrlInNewTab' => $this->url ? $this->shouldOpenUrlInNewTab : null,
            'backgroundColor' => $this->backgroundColor,
            'borderColor' => $this->borderColor,
            'textColor' => $this->textColor,
            'extendedProps' => $this->extendedProps ?: null,
            ...$this->extraProperties,
        ], fn (mixed $value): bool => $value !== null);
    }

    private function serializeDate(DateTimeInterface|string|null $date): ?string
    {
        if ($date instanceof DateTimeInterface) {
            return $date->format(DateTimeInterface::ATOM);
        }

        return $date;
    }
}
