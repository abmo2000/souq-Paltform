<?php

namespace App\Actions;

use App\Models\Admin;
use App\Models\LegalPage;
use App\Support\LegalPages;
use App\Support\LegalPageSanitizer;
use Illuminate\Support\Facades\DB;

class UpdateLegalPage
{
    public function __construct(
        private readonly LegalPageSanitizer $sanitizer,
        private readonly LegalPages $legalPages,
    ) {}

    /**
     * @param  array{title: string, slug?: string, content: string, version?: int|string, is_published: bool}  $data
     */
    public function handle(LegalPage $legalPage, array $data, Admin $admin): LegalPage
    {
        $updatedPage = DB::transaction(function () use ($legalPage, $data, $admin): LegalPage {
            $page = LegalPage::query()->lockForUpdate()->findOrFail($legalPage->getKey());
            $title = $data['title'];
            $content = $this->sanitizer->sanitize($data['content']);
            $contentChanged = $page->title !== $title || $page->content !== $content;
            $isPublished = (bool) $data['is_published'];
            $version = max(
                $page->version + (int) $contentChanged,
                (int) ($data['version'] ?? $page->version),
            );
            $versionChanged = $version > $page->version;
            $page->fill([
                'slug' => $data['slug'] ?? $page->slug,
                'title' => $title,
                'content' => $content,
                'version' => $version,
                'is_published' => $isPublished,
                'published_at' => $isPublished
                    ? ($page->is_published && $page->published_at ? $page->published_at : now())
                    : null,
                'updated_by_admin_id' => $admin->getKey(),
            ]);
            $page->save();

            if ($contentChanged || $versionChanged) {
                $page->revisions()->create([
                    'version' => $page->version,
                    'title' => $page->title,
                    'content' => $page->content,
                    'edited_by_admin_id' => $admin->getKey(),
                ]);
            }

            return $page->refresh();
        });

        $this->legalPages->forget($legalPage->slug);
        $this->legalPages->forget($updatedPage->slug);

        return $updatedPage;
    }
}
