<?php

declare(strict_types=1);

namespace Dacoo\Calengrid;

use Closure;
use Filament\Contracts\Plugin;
use Filament\Panel;
use Filament\Support\Concerns\EvaluatesClosures;
use Throwable;

final class CalendarPlugin implements Plugin
{
    use EvaluatesClosures;

    /**
     * @var array<string, mixed>
     */
    protected array $config = [];

    protected string|Closure|null $locale = null;

    protected string|Closure|null $timezone = null;

    protected ?bool $editable = null;

    protected ?bool $selectable = null;

    public static function make(): static
    {
        return app(self::class);
    }

    public static function get(): static
    {
        try {
            return filament(app(static::class)->getId());
        } catch (Throwable) {
            return app(static::class);
        }
    }

    public function getId(): string
    {
        return 'calengrid';
    }

    public function register(Panel $panel): void
    {
        //
    }

    public function boot(Panel $panel): void
    {
        //
    }

    public function selectable(bool $condition = true): static
    {
        $this->selectable = $condition;

        return $this;
    }

    public function isSelectable(): bool
    {
        return $this->selectable ?? (bool) data_get($this->config, 'selectable', false);
    }

    public function editable(bool $condition = true): static
    {
        $this->editable = $condition;

        return $this;
    }

    public function isEditable(): bool
    {
        return $this->editable ?? (bool) data_get($this->config, 'editable', false);
    }

    public function timezone(string|Closure|null $timezone = null): static
    {
        $this->timezone = $timezone;

        return $this;
    }

    public function getTimezone(): string
    {
        return $this->evaluate($this->timezone) ?? config('app.timezone', 'UTC');
    }

    public function locale(string|Closure|null $locale = null): static
    {
        $this->locale = $locale;

        return $this;
    }

    public function getLocale(): string
    {
        return $this->evaluate($this->locale)
            ?? mb_strtolower(str_replace('_', '-', config('app.locale', 'en')));
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public function config(array $config, bool $merge = true): static
    {
        $this->config = $merge
            ? merge_calendar_config($this->config, $config)
            : $config;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getConfig(): array
    {
        return $this->config;
    }
}
