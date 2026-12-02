<?php

declare(strict_types=1);

namespace App\Core\Content\Http\Controllers;

use App\Core\Content\Blocks\BlockRegistry;
use App\Core\Content\Blocks\BlockType;
use App\Core\Content\Data\BlockTypeData;
use Illuminate\Http\JsonResponse;

/**
 * GET /blocks: every registered block type (core and enabled modules) with its version and
 * fields, so the editor can create, check and (for blocks without a custom editor) edit them.
 */
final class BlockTypeController
{
    public function __invoke(BlockRegistry $registry): JsonResponse
    {
        return new JsonResponse([
            'data' => array_map(
                fn (BlockType $type): array => BlockTypeData::fromType($type)->toArray(),
                $registry->all(),
            ),
        ]);
    }
}
