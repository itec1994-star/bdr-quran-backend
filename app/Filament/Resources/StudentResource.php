<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StudentResource\Pages\CreateStudent;
use App\Filament\Resources\StudentResource\Pages\EditStudent;
use App\Filament\Resources\StudentResource\Pages\ListStudents;
use App\Models\Student;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StudentResource extends Resource
{
    protected static ?string $model = Student::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function getModelLabel(): string
    {
        return __('student.resource.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('student.resource.plural_label');
    }

    public static function getNavigationLabel(): string
    {
        return __('student.resource.navigation_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('student.fields.name'))
                    ->required()
                    ->maxLength(191),
                TextInput::make('landline')
                    ->label(__('student.fields.landline'))
                    ->maxLength(191),
                TextInput::make('home_address_area')
                    ->label(__('student.fields.home_address_area'))
                    ->maxLength(191),
                TextInput::make('home_address_latitude')
                    ->label(__('student.fields.home_address_latitude'))
                    ->numeric(),
                TextInput::make('home_address_longitude')
                    ->label(__('student.fields.home_address_longitude'))
                    ->numeric(),
                TextInput::make('year_of_birth')
                    ->label(__('student.fields.year_of_birth'))
                    ->numeric(),
                TextInput::make('attendance_count')
                    ->label(__('student.fields.attendance_count'))
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('group')
                    ->label(__('student.fields.group'))
                    ->required()
                    ->maxLength(191),
                FileUpload::make('image')
                    ->label(__('student.fields.image'))
                    ->image()
                    ->required(),
                TextInput::make('sort_num')
                    ->label(__('student.fields.sort_num'))
                    ->numeric(),
                TextInput::make('secret_code')
                    ->label(__('student.fields.secret_code'))
                    ->maxLength(191),
                TextInput::make('coins')
                    ->label(__('student.fields.coins'))
                    ->required()
                    ->maxLength(191)
                    ->default(0),
                Toggle::make('idle')
                    ->label(__('student.fields.idle'))
                    ->required(),
                Toggle::make('seventh_rule_flag')
                    ->label(__('student.fields.seventh_rule_flag'))
                    ->required(),
                Toggle::make('on_ijaza')
                    ->label(__('student.fields.on_ijaza'))
                    ->required(),
                TextInput::make('phone')
                    ->label(__('student.fields.phone'))
                    ->tel()
                    ->maxLength(191),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('student.fields.name'))
                    ->searchable(),
                TextColumn::make('landline')
                    ->label(__('student.fields.landline'))
                    ->searchable(),
                TextColumn::make('home_address_area')
                    ->label(__('student.fields.home_address_area'))
                    ->searchable(),
                TextColumn::make('home_address_latitude')
                    ->label(__('student.fields.home_address_latitude'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('home_address_longitude')
                    ->label(__('student.fields.home_address_longitude'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('year_of_birth')
                    ->label(__('student.fields.year_of_birth'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('attendance_count')
                    ->label(__('student.fields.attendance_count'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(__('student.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label(__('student.fields.updated_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('group')
                    ->label(__('student.fields.group'))
                    ->searchable(),
                ImageColumn::make('image')
                    ->label(__('student.fields.image')),
                TextColumn::make('sort_num')
                    ->label(__('student.fields.sort_num'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('secret_code')
                    ->label(__('student.fields.secret_code'))
                    ->searchable(),
                TextColumn::make('coins')
                    ->label(__('student.fields.coins'))
                    ->searchable(),
                IconColumn::make('idle')
                    ->label(__('student.fields.idle'))
                    ->boolean(),
                IconColumn::make('seventh_rule_flag')
                    ->label(__('student.fields.seventh_rule_flag'))
                    ->boolean(),
                IconColumn::make('on_ijaza')
                    ->label(__('student.fields.on_ijaza'))
                    ->boolean(),
                TextColumn::make('phone')
                    ->label(__('student.fields.phone'))
                    ->searchable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make()
                    ->label(__('student.actions.edit')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label(__('student.actions.bulk_delete')),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudents::route('/'),
            'create' => CreateStudent::route('/create'),
            'edit' => EditStudent::route('/{record}/edit'),
        ];
    }
}
