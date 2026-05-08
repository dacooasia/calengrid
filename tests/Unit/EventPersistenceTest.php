<?php

declare(strict_types=1);

use Dacoo\Calengrid\Concerns\{HandlesCalendarEvents, InteractsWithCalendarRecords};
use Illuminate\Database\Eloquent\Model;

function eventPersistenceHarness(?Model $resolved = null): object
{
    return new class($resolved)
    {
        use HandlesCalendarEvents;
        use InteractsWithCalendarRecords;

        public bool $refreshed = false;

        public function __construct(protected ?Model $resolved) {}

        public function recordFromEvent(array $event): ?Model
        {
            return $this->resolved;
        }

        public function refreshCalendar(): void
        {
            $this->refreshed = true;
        }

        public function dispatch(string $name, mixed ...$params): void
        {
            // no-op for tests
        }

        public function callPersist(array $event): bool
        {
            return $this->onEventDrop($event, [], [], []);
        }
    };
}

final class FakeCalendarRecord extends Model
{
    public bool $saved = false;

    protected $guarded = [];

    public function save(array $options = []): bool
    {
        $this->saved = true;

        return true;
    }
}

it('updates the record start and end columns on drop', function () {
    $record = new FakeCalendarRecord([
        'starts_at' => '2026-05-01 09:00:00',
        'ends_at' => '2026-05-01 10:00:00',
    ]);

    $harness = eventPersistenceHarness($record);

    $persisted = $harness->callPersist([
        'id' => 1,
        'start' => '2026-05-02 11:00:00',
        'end' => '2026-05-02 12:00:00',
    ]);

    expect($persisted)->toBeTrue()
        ->and($record->saved)->toBeTrue()
        ->and($record->starts_at)->toBe('2026-05-02 11:00:00')
        ->and($record->ends_at)->toBe('2026-05-02 12:00:00')
        ->and($harness->refreshed)->toBeTrue();
});

it('returns false when no record can be resolved', function () {
    $harness = eventPersistenceHarness(null);

    $persisted = $harness->callPersist([
        'id' => 999,
        'start' => '2026-05-02 11:00:00',
        'end' => '2026-05-02 12:00:00',
    ]);

    expect($persisted)->toBeFalse()
        ->and($harness->refreshed)->toBeFalse();
});
