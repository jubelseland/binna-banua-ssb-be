<?php

use App\Filament\App\Resources\CalendarEvents\Pages\ManageCalendarEvents;
use App\Filament\App\Resources\CalendarEvents\Widgets\CalendarEventCalendarWidget;
use App\Models\CalendarEvent;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
    $this->admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->admin->roles()->attach(
        Role::query()->where('tenant_id', $this->tenant->id)->where('code', 'admin')->value('id'),
    );
    Filament::setCurrentPanel(Filament::getPanel('ssb'));
});

test('kalender page is calendar-first without header tambah button', function (): void {
    $this->actingAs($this->admin)
        ->get('/app/calendar-events')
        ->assertOk()
        ->assertSeeLivewire(CalendarEventCalendarWidget::class);

    Livewire::actingAs($this->admin)
        ->test(ManageCalendarEvents::class)
        ->assertSuccessful()
        ->assertDontSeeHtml('wire:click="mountAction(\'createEvent\')"')
        ->assertDontSee('Tambah Event');
});

test('calendar event maps to all-day guava event with exclusive end', function (): void {
    $event = CalendarEvent::factory()->create([
        'tenant_id' => $this->tenant->id,
        'title' => 'Libur Nasional',
        'type' => CalendarEvent::TYPE_HOLIDAY,
        'start_date' => '2026-09-10',
        'end_date' => '2026-09-12',
        'affects_training' => true,
    ]);

    $calendarEvent = $event->toCalendarEvent();

    expect($calendarEvent->getTitle())->toBe('Libur Nasional')
        ->and($calendarEvent->getAllDay())->toBeTrue()
        ->and($calendarEvent->getStart()->toDateString())->toBe('2026-09-10')
        ->and($calendarEvent->getEnd()->toDateString())->toBe('2026-09-13')
        ->and($calendarEvent->getBackgroundColor())->toBe('#dc2626');
});

test('theme css imports guava calendar assets', function (): void {
    $theme = file_get_contents(base_path('resources/css/filament/ssb/theme.css'));

    expect($theme)
        ->toContain('vendor/guava/calendar/resources/css/theme.css')
        ->toContain('vendor/guava/calendar/resources/**/*');
});
