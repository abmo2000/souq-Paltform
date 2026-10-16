<?php

namespace App\Actions;

use App\Models\User;
use App\Notifications\AdminMessageNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class SendUserNotification
{
    /**
     * @param  array{recipient_type: string, user_ids?: array<int, int|string>, message: string}  $data
     */
    public function handle(array $data): int
    {
        $validated = Validator::make($data, [
            'recipient_type' => ['required', 'in:selected,all'],
            'user_ids' => ['exclude_unless:recipient_type,selected', 'required', 'array', 'min:1'],
            'user_ids.*' => ['required', 'integer', 'distinct'],
            'message' => ['required', 'string', 'max:250'],
        ])->validate();

        $message = trim($validated['message']);

        if ($message === '') {
            throw ValidationException::withMessages([
                'message' => 'Enter a message before sending.',
            ]);
        }

        $recipients = $this->recipients();

        if ($validated['recipient_type'] === 'selected') {
            $userIds = array_map('intval', $validated['user_ids']);
            $recipients->whereIn('users.id', $userIds);

            if ($recipients->count() !== count($userIds)) {
                throw ValidationException::withMessages([
                    'user_ids' => 'One or more selected users are unavailable.',
                ]);
            }
        }

        $sentCount = 0;

        $recipients->chunkById(500, function ($users) use ($message, &$sentCount): void {
            foreach ($users as $user) {
                $user->notify(new AdminMessageNotification($message));
                $sentCount++;
            }
        });

        return $sentCount;
    }

    /**
     * @return Builder<User>
     */
    public function recipients(): Builder
    {
        return User::query()
            ->whereNotExists(function (QueryBuilder $query): void {
                $query
                    ->selectRaw('1')
                    ->from('admins')
                    ->whereColumn('admins.email', 'users.email');
            });
    }
}
