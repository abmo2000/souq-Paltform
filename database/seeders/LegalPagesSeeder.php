<?php

namespace Database\Seeders;

use App\Models\LegalPage;
use App\Support\LegalPageSanitizer;
use Illuminate\Database\Seeder;

class LegalPagesSeeder extends Seeder
{
    public function run(LegalPageSanitizer $sanitizer): void
    {
        foreach ([
            'terms' => ['title' => 'الشروط والأحكام', 'heading' => 'نص تجريبي للشروط والأحكام'],
            'privacy' => ['title' => 'سياسة الخصوصية', 'heading' => 'نص تجريبي لسياسة الخصوصية'],
        ] as $slug => $page) {
            LegalPage::query()->firstOrCreate(
                ['slug' => $slug],
                [
                    'title' => $page['title'],
                    'content' => $sanitizer->sanitize(
                        '<h2>'.$page['heading'].'</h2><p>يرجى مراجعة هذا النص وإكمال محتوى الصفحة قبل نشرها.</p>',
                    ),
                    'version' => 1,
                    'is_published' => false,
                    'published_at' => null,
                ],
            );
        }
    }
}
