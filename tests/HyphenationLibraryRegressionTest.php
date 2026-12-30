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
use BitAndBlack\Hyphenizer\Sdk\Api\WordsAllPayload;
use BitAndBlack\Hyphenizer\Sdk\Api\WordsAllResponse;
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

    /**
     * @throws Exception
     */
    public function testSavedLibraryKeepsWordsAndWordsDetailsSorted(): void
    {
        $library = $this->createLibrary();

        $library->addDataFromApiWordsResponse(
            new WordsAllResponse(
                payload: new WordsAllPayload([
                    'zulu' => [new Word('zu|lu', 100, true, false)],
                    'Alpha' => [new Word('Al|pha', 100, true, false)],
                    'beta' => [new Word('be|ta', 100, true, false)],
                ]),
            ),
            false,
        );

        $library->setHyphenationWords(
            [
                'zulu' => null,
                'Alpha' => 'Al|pha',
                'beta' => null,
            ],
            false,
        );

        self::assertTrue($library->saveLibrary());

        $content = $this->readSavedLibrary();

        self::assertSame(
            ['words', 'wordsDetails', 'dateTimeLibraryUpdated'],
            array_keys($content)
        );
        self::assertIsArray($content['words']);
        self::assertIsArray($content['wordsDetails']);
        self::assertSame(
            ['Alpha', 'beta', 'zulu'],
            array_keys($content['words'])
        );
        self::assertSame(
            ['Alpha', 'beta', 'zulu'],
            array_keys($content['wordsDetails'])
        );
    }

    /**
     * @throws Exception
     */
    public function testSavedLibraryStaysSortedAfterReloadAndFurtherChanges(): void
    {
        $library = $this->createLibrary();

        $library->setHyphenationWords(
            [
                'zulu' => 'zu|lu',
                'Alpha' => 'Al|pha',
            ]
        );

        $reloadedLibrary = $this->createLibrary();

        $reloadedLibrary->addWordDetails(
            'beta',
            new Word('be|ta', 100, true, false),
        );
        $reloadedLibrary->addWordDetails(
            'Alpha',
            new Word('Al|pha', 100, true, false),
        );
        $reloadedLibrary->addWords(['beta'], false);
        $reloadedLibrary->saveLibrary();

        $content = $this->readSavedLibrary();

        self::assertIsArray($content['words']);
        self::assertIsArray($content['wordsDetails']);
        self::assertSame(
            ['Alpha', 'beta', 'zulu'],
            array_keys($content['words'])
        );
        self::assertSame(
            ['Alpha', 'beta'],
            array_keys($content['wordsDetails'])
        );
    }

    /**
     * @throws Exception
     */
    public function testSavingLibraryDoesNotExposeReflectionErrors(): void
    {
        $errors = [];
        set_error_handler(
            static function (int $errno, string $errstr) use (&$errors): bool {
                $errors[] = $errstr;
                return true;
            }
        );

        try {
            $library = $this->createLibrary();
            $library->setHyphenationWords(
                [
                    'zulu' => 'zu|lu',
                    'Alpha' => 'Al|pha',
                ]
            );
        } finally {
            restore_error_handler();
        }

        self::assertSame([], $errors);
    }

    private function createLibrary(): HyphenationLibrary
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

        return new HyphenationLibrary(
            new LocalFilesystemAdapter(sys_get_temp_dir()),
            $file,
        );
    }

    /**
     * @return array<mixed>
     */
    private function readSavedLibrary(): array
    {
        $content = file_get_contents(sys_get_temp_dir() . DIRECTORY_SEPARATOR . $this->file);

        self::assertIsString($content);

        $decoded = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }
}
