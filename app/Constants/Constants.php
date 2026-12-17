<?php

namespace App\Constants;

final class Constants
{
    public const RECORDS_PER_PAGE = 10;
    public const MIN_PER_PAGE = 5;
    public const MAX_PER_PAGE = 50;

    public const EXTERNAL_DISK_NAME = 'external_storage';
    public const MAX_FILE_SIZE_UPLOAD = 10 * 1024;
    public const MIME_TYPES_IMAGE = [
        'image/jpeg',
        'image/png',
    ];

    public const MIME_TYPES_DOCUMENT = [
        'application/pdf',
    ];
}
