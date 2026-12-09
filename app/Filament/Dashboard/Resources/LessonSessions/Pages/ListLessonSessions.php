<?php

namespace App\Filament\Dashboard\Resources\LessonSessions\Pages;

use App\Filament\Dashboard\Resources\LessonSessions\LessonSessionResource;
use App\Models\AcademicYear;
use App\Services\LessonSessionGenerator;
use Carbon\Carbon;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Utilities\Get;

class ListLessonSessions extends ListRecords
{
    protected static string $resource = LessonSessionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generate')
                ->label('Generate Pertemuan')
                ->icon('heroicon-o-sparkles')
                ->visible(fn (): bool => auth()->user()?->can('Create:LessonSession') ?? false)
                ->modalDescription('Membuat pertemuan dari jadwal mingguan. Tanggal libur pada Kalender Akademik dilewati dan pertemuan yang sudah ada tidak digandakan.')
                ->schema([
                    Select::make('academic_year_id')
                        ->label('Tahun Ajaran')
                        ->options(fn (): array => AcademicYear::query()->orderByDesc('year')->pluck('year', 'id')->all())
                        ->default(fn (): ?int => AcademicYear::query()->where('status', true)->value('id'))
                        ->required(),
                    DatePicker::make('from')
                        ->label('Dari Tanggal')
                        ->default(now()->startOfWeek())
                        ->required()
                        ->live(),
                    DatePicker::make('until')
                        ->label('Sampai Tanggal')
                        ->default(now()->endOfWeek())
                        ->required()
                        ->afterOrEqual('from')
                        ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                            $from = $get('from');

                            if ($from && $value && Carbon::parse($from)->diffInDays(Carbon::parse($value)) > 120) {
                                $fail('Rentang maksimal 120 hari.');
                            }
                        }),
                ])
                ->action(function (array $data): void {
                    $result = app(LessonSessionGenerator::class)->generate(
                        Carbon::parse($data['from']),
                        Carbon::parse($data['until']),
                        (int) $data['academic_year_id'],
                    );

                    Notification::make()
                        ->success()
                        ->title("{$result['created']} pertemuan dibuat")
                        ->body("{$result['existing']} sudah ada, {$result['skipped_holiday']} dilewati karena libur.")
                        ->send();
                }),
        ];
    }
}
