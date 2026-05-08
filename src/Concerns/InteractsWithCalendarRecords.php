<?php

declare(strict_types=1);

namespace Dacoo\Calengrid\Concerns;

use Illuminate\Database\Eloquent\{Builder, Model};
use Livewire\Attributes\Locked;

trait InteractsWithCalendarRecords
{
    #[Locked]
    public Model|string|null $model = null;

    #[Locked]
    public Model|int|string|null $record = null;

    protected static ?string $recordRouteKeyName = null;

    public function getModel(): ?string
    {
        if ($this->model instanceof Model) {
            return $this->model::class;
        }

        return filled($this->model) ? $this->model : null;
    }

    public function getRecord(): ?Model
    {
        return $this->record instanceof Model ? $this->record : null;
    }

    protected function resolveRecord(int|string $key): ?Model
    {
        $model = $this->getModel();

        if (! $model) {
            return null;
        }

        return app($model)
            ->resolveRouteBindingQuery($this->getEloquentQuery(), $key, static::$recordRouteKeyName)
            ->first();
    }

    protected function getEloquentQuery(): Builder
    {
        return app($this->getModel())::query();
    }
}
