<?php

namespace App\Filament\Support;

use App\Domain\Identity\Staff;
use App\Domain\Shared\Audit;
use App\Domain\Shared\Problem;
use Closure;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Model;

/** Every admin resource names its area. Staff only see the areas their role needs. */
abstract class StaffResource extends Resource
{
    protected static string $area = '';

    protected static bool $creatable = false;

    protected static bool $editable = false;

    public static function may(bool $edit = false, ?string $area = null): bool
    {
        return Staff::can(auth('admin')->user(), $area ?? static::$area, $edit);
    }

    public static function canViewAny(): bool
    {
        return static::may();
    }

    public static function canView(Model $record): bool
    {
        return static::may();
    }

    public static function canCreate(): bool
    {
        return static::$creatable && static::may(true);
    }

    public static function canEdit(Model $record): bool
    {
        return static::$editable && static::may(true);
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    /** An edit button that writes what changed to the audit log. */
    public static function editAction(): EditAction
    {
        return EditAction::make()->iconButton()->using(function (Model $record, array $data) {
            $record->fill($data);
            $after = $record->getDirty();
            $before = array_intersect_key($record->getOriginal(), $after);
            self::attempt(fn () => $record->save());
            if ($after) {
                Audit::log(strtolower(class_basename($record)).'.edited', $record, $before, $after);
            }

            return $record;
        });
    }

    public static function createAction(): CreateAction
    {
        return CreateAction::make()->after(fn (Model $record) => Audit::log(strtolower(class_basename($record)).'.created', $record));
    }

    /** Runs a domain action and shows a clear message if a rule refuses it. */
    public static function attempt(Closure $work, ?string $done = null): bool
    {
        try {
            $work();
        } catch (Problem|\DomainException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            return false;
        }
        if ($done) {
            Notification::make()->success()->title($done)->send();
        }

        return true;
    }
}
