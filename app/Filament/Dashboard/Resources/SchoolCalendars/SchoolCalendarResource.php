<?php

namespace App\Filament\Dashboard\Resources\SchoolCalendars;

use App\Filament\Dashboard\Resources\SchoolCalendars\Pages\ManageSchoolCalendars;
use App\Models\AcademicYear;
use App\Models\SchoolCalendar;
use App\Support\Labels;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\Rule;
use UnitEnum;

class SchoolCalendarResource extends Resource
{
    protected static ?string $model = SchoolCalendar::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?string $navigationLabel = 'Kalender Akademik';

    protected static ?string $modelLabel = 'Hari Libur';

    protected static ?string $pluralModelLabel = 'Kalender Akademik';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('academic_year_id')
                    ->label('Tahun Ajaran')
                    ->relationship('academicYear', 'year')
                    ->default(fn (): ?int => AcademicYear::query()->where('status', true)->value('id'))
                    ->searchable()
                    ->preload()
                    ->required()
                    ->live(),
                DatePicker::make('date')
                    ->label('Tanggal')
                    ->required()
                    ->rules(fn (Get $get, ?SchoolCalendar $record): array => [
                        Rule::unique('school_calendars', 'date')
                            ->where('academic_year_id', $get('academic_year_id'))
                            ->ignore($record?->getKey()),
                    ])
                    ->validationMessages([
                        'unique' => 'Tanggal ini sudah terdaftar pada tahun ajaran tersebut.',
                    ]),
                TextInput::make('name')
                    ->label('Nama Hari Libur')
                    ->required()
                    ->maxLength(255),
                Select::make('type')
                    ->label('Jenis')
                    ->options(Labels::calendarTypes())
                    ->required(),
                Textarea::make('description')
                    ->label('Keterangan')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->defaultSort('date')
            ->columns([
                TextColumn::make('date')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable(),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'national_holiday' ? 'danger' : 'warning')
                    ->formatStateUsing(fn (string $state): string => Labels::calendarTypes()[$state] ?? $state),
                TextColumn::make('academicYear.year')
                    ->label('Tahun Ajaran')
                    ->sortable(),
                TextColumn::make('description')
                    ->label('Keterangan')
                    ->limit(40)
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('academic_year_id')
                    ->label('Tahun Ajaran')
                    ->relationship('academicYear', 'year'),
                SelectFilter::make('type')
                    ->label('Jenis')
                    ->options(Labels::calendarTypes()),
            ])
            ->recordActions([
                EditAction::make()
                    ->successNotificationTitle('Hari libur berhasil diubah!'),
                DeleteAction::make()
                    ->successNotificationTitle('Hari libur berhasil dihapus!'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSchoolCalendars::route('/'),
        ];
    }
}
