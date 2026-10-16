<?php

namespace App\Actions;

use App\Models\Admin;
use App\Models\LegalPage;
use App\Support\LegalPages;
use App\Support\LegalPageSanitizer;

class CreateLegalPage
{
    public function __construct(
        private readonly LegalPageSanitizer $sanitizer,
        private readonly LegalPages $legalPages,
    ) {}

    /**
     * @param  array{title: string, slug: string, content: string, version: int|string, is_published: bool}  $data
     */
    public function handle(array $data, Admin $admin): LegalPage
    {
        $isPublished = (bool) $data['is_published'];
        $page = LegalPage::query()->create([
            'title' => $data['title'],
            'slug' => $data['slug'],
            'content' => $this->sanitizer->sanitize($data['content']),
            'version' => (int) $data['version'],
            'is_published' => $isPublished,
            'published_at' => $isPublished ? now() : null,
            'updated_by_admin_id' => $admin->getKey(),
        ]);

        $this->legalPages->forget($page->slug);

        return $page;
    }
}
