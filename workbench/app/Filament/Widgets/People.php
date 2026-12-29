<?php

namespace Workbench\App\Filament\Widgets;

use AlwaysCurious\FilamentDisplayPreferences\Concerns\HasListSettings;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Workbench\App\Models\User;

class People extends TableWidget
{
    use HasListSettings;

    protected static ?int $sort = 1;

    /**
     * @return array<string, mixed>
     */
    protected static function ownDefaultSettings(): array
    {
        return ['verified' => false];
    }

    /**
     * @return array<Component>
     */
    protected static function ownSettingsSchema(): array
    {
        return [Toggle::make('verified')->label('Only people with a verified email')];
    }

    public function table(Table $table): Table
    {
        return $this->limitTable($table
            ->heading('Everyone here')
            ->query(fn (): Builder => User::query()
                ->when(self::settings()['verified'], fn (Builder $query) => $query->whereNotNull('email_verified_at'))
                ->orderBy('id'))
            ->columns([TextColumn::make('name'), TextColumn::make('email')]));
    }
}
