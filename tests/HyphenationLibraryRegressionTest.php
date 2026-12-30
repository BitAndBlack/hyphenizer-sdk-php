<?php

/**
 * Bit&Black Hyphenizer SDK.
 *
 * @author Tobias Köngeter
 * @copyright Copyright © Bit&Black
 * @link https://www.bitandblack.com
 * @license MIT
 */

declare(strict_types=1);

namespace BitAndBlack\Hyphenizer\Sdk\Tests;

use BitAndBlack\Hyphenizer\Sdk\Api\Word;
use BitAndBlack\Hyphenizer\Sdk\Exception;
use BitAndBlack\Hyphenizer\Sdk\HyphenationLibrary;
use BitAndBlack\Hyphenizer\Sdk\Util\FileInterface;
use League\Flysystem\Local\LocalFilesystemAdapter;
use PHPUnit\Framework\TestCase;

final class HyphenationLibraryRegressionTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        $this->file = 'hyphenizer-regression-' . bin2hex(random_bytes(8)) . '.json';
    }

    protected function tearDown(): void
    {
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $this->file;

        if (true === file_exists($path)) {
            unlink($path);
        }
    }

    /**
     * @throws Exception
     */
    public function testGetHyphenationWordsPrefersDetailsOverNullSimpleValue(): void
    {
        $file = new class($this->file) implements FileInterface {
            public function __construct(private readonly string $fileName)
            {
            }

            public function getWordsHyphenatedJsonFile(): string
            {
                return $this->fileName;
            }
        };

        $library = new HyphenationLibrary(
            new LocalFilesystemAdapter(sys_get_temp_dir()),
            $file,
        );

        $library->addWordDetails(
            'Bodensee',
            new Word('Boden|see', 100, true, false),
        );

        $library->setHyphenationWords(
            [
                'Bodensee' => null,
            ],
            false,
        );

        self::assertSame(
            [
                'Bodensee' => 'Boden|see',
            ],
            $library->getHyphenationWords()
        );
    }
}
