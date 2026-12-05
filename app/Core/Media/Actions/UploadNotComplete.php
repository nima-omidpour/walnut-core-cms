<?php

declare(strict_types=1);

namespace App\Core\Media\Actions;

use RuntimeException;

/** Internal to CompleteChunkedUpload: not every byte has arrived, so the upload is kept. */
final class UploadNotComplete extends RuntimeException {}
