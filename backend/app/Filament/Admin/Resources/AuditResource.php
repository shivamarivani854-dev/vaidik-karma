<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Support\StaffResource;
use App\Models\AuditLog;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AuditResource extends StaffResource
{
    protected static ?string $model = AuditLog::class;

    protected static string $area = 'audit';

    protected static bool $creatable = false;

    protected static bool $editable = false;

    protected static string|\UnitEnum|null $navigationGroup = 'Settings';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $navigationLabel = 'Audit log';

    protected static ?string $modelLabel = 'entry';

    protected static ?string $pluralModelLabel = 'Audit log';

    protected static ?int $navigationSort = 3;

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('created_at')->label('When')->dateTime('d M, g:i A', 'Asia/Kolkata'),
            TextColumn::make('admin.name')->label('Who')->placeholder('System'),
            TextColumn::make('action')->searchable(),
            TextColumn::make('subject')->state(fn (AuditLog $r) => trim($r->subject_type.' '.$r->subject_id)),
            TextColumn::make('before')->state(fn (AuditLog $r) => $r->before ? json_encode($r->before, JSON_UNESCAPED_UNICODE) : null)->wrap()->limit(120)->placeholder('–'),
            TextColumn::make('after')->state(fn (AuditLog $r) => $r->after ? json_encode($r->after, JSON_UNESCAPED_UNICODE) : null)->wrap()->limit(120)->placeholder('–'),
            TextColumn::make('reason')->placeholder('–')->wrap(),
        ])->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageAudit::route('/')];
    }
}
