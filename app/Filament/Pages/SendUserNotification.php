<?php

namespace App\Filament\Pages;

use App\Actions\SendUserNotification as SendUserNotificationAction;
use App\Models\User;
use BackedEnum;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class SendUserNotification extends Page
{
    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?string $navigationLabel = 'Send notification';

    protected static ?string $title = 'Send notification to users';

    protected static string|\UnitEnum|null $navigationGroup = 'User management';

    protected string $view = 'filament.pages.send-user-notification';

    public static function canAccess(): bool
    {
        return Auth::guard('admin')->check();
    }

    public function mount(): void
    {
        $this->form->fill([
            'recipient_type' => 'selected',
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Radio::make('recipient_type')
                    ->label('Recipients')
                    ->options([
                        'selected' => 'Selected users',
                        'all' => 'All users',
                    ])
                    ->default('selected')
                    ->live()
                    ->required(),
                Select::make('user_ids')
                    ->label('Users')
                    ->multiple()
                    ->searchable()
                    ->required(fn (Get $get): bool => $get('recipient_type') === 'selected')
                    ->visible(fn (Get $get): bool => $get('recipient_type') === 'selected')
                    ->getSearchResultsUsing(fn (string $search): array => app(SendUserNotificationAction::class)
                        ->recipients()
                        ->where(function ($query) use ($search): void {
                            $query
                                ->where('users.name', 'like', '%'.$search.'%')
                                ->orWhere('users.email', 'like', '%'.$search.'%');
                        })
                        ->orderBy('users.name')
                        ->limit(50)
                        ->get(['users.id', 'users.name', 'users.email'])
                        ->mapWithKeys(fn (User $user): array => [
                            $user->getKey() => "{$user->name} ({$user->email})",
                        ])
                        ->all())
                    ->getOptionLabelsUsing(fn (array $values): array => app(SendUserNotificationAction::class)
                        ->recipients()
                        ->whereIn('users.id', $values)
                        ->get(['users.id', 'users.name', 'users.email'])
                        ->mapWithKeys(fn (User $user): array => [
                            $user->getKey() => "{$user->name} ({$user->email})",
                        ])
                        ->all()),
                Textarea::make('message')
                    ->label('Message')
                    ->required()
                    ->maxLength(250)
                    ->rows(4)
                    ->helperText('Up to 250 characters. The message appears in the user notifications page.'),
            ])
            ->statePath('data');
    }

    public function send(): void
    {
        $sentCount = app(SendUserNotificationAction::class)->handle($this->form->getState());

        Notification::make()
            ->success()
            ->title("Notification sent to {$sentCount} users.")
            ->send();

        $this->form->fill([
            'recipient_type' => 'selected',
        ]);
    }
}
