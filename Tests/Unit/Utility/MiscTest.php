<?php

declare(strict_types=1);

namespace Sng\Recordsmanager\Tests\Unit\Utility;

use PHPUnit\Framework\TestCase;
use Sng\Recordsmanager\Utility\Misc;

final class MiscTest extends TestCase
{
    public function testTypoScriptSnippetProducesLegacyArrayStructure(): void
    {
        self::assertSame(
            [
                'title' => 'TEXT',
                'title.' => [
                    'field' => 'name',
                ],
            ],
            Misc::loadTS([], "title = TEXT\ntitle.field = name")
        );
    }

    public function testTypoScriptSnippetCanModifyExistingConfiguration(): void
    {
        self::assertSame(
            [
                'title' => 'TEXT',
                'title.' => [
                    'field' => 'name',
                ],
            ],
            Misc::loadTS(
                [
                    'title' => 'TEXT',
                    'title.' => [
                        'value' => 'old',
                    ],
                ],
                "title.value >\ntitle.field = name"
            )
        );
    }
}
