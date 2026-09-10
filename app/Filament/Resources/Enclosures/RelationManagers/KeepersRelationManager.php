<?php

namespace App\Filament\Resources\Enclosures\RelationManagers;

use App\Enums\KeeperRole;
use App\Filament\Resources\Keepers\Tables\KeepersTable;
use Filament\Actions\AttachAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * BelongsToMany relation manager with pivot columns. The pivot columns and
 * pivot form fields are a known MongoDB gap: the driver keeps ID arrays on
 * both documents and has nowhere to store pivot values.
 */
class KeepersRelationManager extends RelationManager
{
    protected static string $relationship = 'keepers';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                ...self::pivotFields(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('title'),
                TextColumn::make('pivot.role')
                    ->label('Role')
                    ->badge(),
                TextColumn::make('pivot.assigned_at')
                    ->label('Assigned')
                    ->date(),
            ])
            ->headerActions([
                AttachAction::make()
                    ->preloadRecordSelect()
                    ->recordSelectSearchColumns(['name', 'email'])
                    ->schema(fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                        ...self::pivotFields(),
                    ]),
                AttachAction::make('attachFromTable')
                    ->label('Attach from table')
                    ->tableSelect(KeepersTable::class),
            ])
            ->recordActions([
                EditAction::make(),
                DetachAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DetachBulkAction::make(),
                ]),
            ]);
    }

    /**
     * @return array<int, Component>
     */
    private static function pivotFields(): array
    {
        return [
            Select::make('role')
                ->options(KeeperRole::class),
            DatePicker::make('assigned_at'),
        ];
    }
}
