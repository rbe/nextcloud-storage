<?php

declare(strict_types=1);

namespace OCA\SecureStorageDiagnosis\Service;

final class FileIdProbe {
    public const SKIPPED = [
        'ran' => false,
        'status' => 'skipped',
        'reason' => 'Skipped to protect user files. The Nextcloud 34 Files API cannot restrict a replace or delete to the file created by the probe.',
        'replace_kept_file_id' => null,
        'content_updated' => null,
    ];

    /**
     * The public Files API acts on paths. Even checking a random path's ID
     * immediately before putContent() or delete() leaves a race with a move.
     * Neither the signed-in admin nor an OCC user is a disposable target.
     *
     * @return array<string, mixed>
     */
    public function run(): array {
        return self::SKIPPED;
    }
}
