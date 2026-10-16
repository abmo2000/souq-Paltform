<?php

namespace App\Filament\Resources\LegalPages\Pages;

use App\Actions\CreateLegalPage as CreateLegalPageAction;
use App\Filament\Resources\LegalPages\LegalPageResource;
use App\Models\Admin;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class CreateLegalPage extends CreateRecord
{
    protected static string $resource = LegalPageResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $admin = Auth::guard('admin')->user();

        abort_unless($admin instanceof Admin, 403);

        return app(CreateLegalPageAction::class)->handle($data, $admin);
    }
}
