<?php

declare(strict_types=1);

namespace Atendwa\Feedback\Filament\Resources;

use Atendwa\Feedback\Filament\Concerns\HasFeedbackNavigation;
use Atendwa\Feedback\Filament\Resources\FeedbackResource\Pages\ListFeedback;
use Atendwa\Feedback\Filament\Resources\FeedbackResource\Pages\ViewFeedback;
use Atendwa\Feedback\Models\Feedback;
use Atendwa\Feedback\Support\InboxTable;
use Atendwa\Feedback\Support\Presentation;
use BackedEnum;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class FeedbackResource extends Resource
{
    use HasFeedbackNavigation;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-inbox-stack';

    protected static string|BackedEnum|null $activeNavigationIcon = 'heroicon-s-inbox-stack';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $model = Feedback::class;

    protected static bool $isScopedToTenant = false;

    public static function getModelLabel(): string
    {
        return __('feedback::feedback.model.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('feedback::feedback.model.plural');
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListFeedback::route('/'),
            'view' => ViewFeedback::route('/{record}/view'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('user');
    }

    public static function infolist(Schema $schema): Schema
    {
        return Presentation::record($schema, 'staff');
    }

    public static function table(Table $table): Table
    {
        return InboxTable::configure(
            $table,
            fn (Feedback $record): string => static::getUrl('view', ['record' => $record]),
        );
    }

    protected static function defaultNavigationLabel(): string
    {
        return __('feedback::feedback.navigation.inbox');
    }

    protected static function configPrefix(): string
    {
        return '';
    }
}
