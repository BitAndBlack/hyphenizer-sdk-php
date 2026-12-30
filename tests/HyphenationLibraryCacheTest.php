<?php

declare(strict_types=1);

/**
 * Bit&Black Hyphenizer SDK.
 *
 * @author Tobias Köngeter
 * @copyright Copyright © Bit&Black
 * @link https://www.bitandblack.com
 * @license MIT
 */

namespace BitAndBlack\Hyphenizer\Sdk\Tests;

use BitAndBlack\Hyphenizer\Sdk\Api\Word;
use BitAndBlack\Hyphenizer\Sdk\HyphenationLibraryCache;
use PHPUnit\Framework\TestCase;
use ReflectionException;
use ReflectionProperty;

final class HyphenationLibraryCacheTest extends TestCase
{
    public function testCanSortWords(): void
    {
        $hyphenationLibraryCache = new HyphenationLibraryCache();

        $hyphenationLibraryCache->setWords([
            'c' => '3',
            'B' => '2',
            'a' => '1',
            123456789 => '4',
        ]);

        self::assertSame(
            [
                123456789 => '4',
                'a' => '1',
                'B' => '2',
                'c' => '3',
            ],
            $hyphenationLibraryCache->getWords()
        );
    }

    public function testCanSortWordDetails(): void
    {
        $wordA1 = new Word('1', 100, true, false);
        $wordB1 = new Word('21', 100, true, false);
        $wordB2 = new Word('22', 100, true, false);
        $wordC1 = new Word('3', 100, true, false);

        $hyphenationLibraryCache = new HyphenationLibraryCache();

        $hyphenationLibraryCache->addWordDetails('c', $wordC1);
        $hyphenationLibraryCache->addWordDetails('B', $wordB2, $wordB1);
        $hyphenationLibraryCache->addWordDetails('a', $wordA1);

        self::assertSame(
            [
                'a' => [$wordA1],
                'B' => [$wordB1, $wordB2],
                'c' => [$wordC1],
            ],
            $hyphenationLibraryCache->getWordsDetails()
        );
    }

    public function testMovesWordsBetweenLists(): void
    {
        $wordA = new Word('Bodensee', 100, true, false);
        $wordB = new Word('Bodenseefelchen', 100, true, false);

        $hyphenationLibraryCache = new HyphenationLibraryCache();

        $hyphenationLibraryCache->setWords([
            'Bodensee' => 'Bodensee',
            'Bodenseefelchen' => null,
        ]);

        $hyphenationLibraryCache->addWordDetails('Bodensee', $wordA);
        $hyphenationLibraryCache->addWordDetails('Bodenseefelchen', $wordB);

        self::assertSame(
            [
                'Bodensee' => 'Bodensee',
            ],
            $hyphenationLibraryCache->getWords()
        );

        self::assertSame(
            [
                'Bodensee' => [$wordA],
                'Bodenseefelchen' => [$wordB],
            ],
            $hyphenationLibraryCache->getWordsDetails()
        );
    }

    public function testJsonSerializeReturnsSortedDataWithoutInternalState(): void
    {
        $hyphenationLibraryCache = new HyphenationLibraryCache();

        $hyphenationLibraryCache->setWords([
            'zulu' => 'zu|lu',
            'beta' => 'be|ta',
            123456789 => '4',
            'Alpha' => 'Al|pha',
        ]);

        $hyphenationLibraryCache->addWordDetails('zulu', new Word('zu|lu', 100, true, false));
        $hyphenationLibraryCache->addWordDetails('Alpha', new Word('Al|pha', 100, true, false));
        $hyphenationLibraryCache->addWordDetails('beta', new Word('be|ta', 100, true, false));

        $serialized = $hyphenationLibraryCache->jsonSerialize();

        self::assertSame(
            ['words', 'wordsDetails', 'dateTimeLibraryUpdated'],
            array_keys($serialized)
        );

        self::assertSame(
            [123456789, 'Alpha', 'beta', 'zulu'],
            array_keys($serialized['words'])
        );

        self::assertSame(
            ['Alpha', 'beta', 'zulu'],
            array_keys($serialized['wordsDetails'])
        );
    }

    public function testSortingWordsAndWordsDetailsHappensIndependently(): void
    {
        $hyphenationLibraryCache = new HyphenationLibraryCache();

        $hyphenationLibraryCache->setWords([
            'zulu' => 'zu|lu',
            'Alpha' => 'Al|pha',
        ]);

        self::assertSame(
            ['Alpha', 'zulu'],
            array_keys($hyphenationLibraryCache->getWords())
        );

        $hyphenationLibraryCache->addWordDetails('beta', new Word('be|ta', 100, true, false));
        $hyphenationLibraryCache->addWordDetails('Alpha', new Word('Al|pha', 100, true, false));

        self::assertSame(
            ['Alpha', 'zulu'],
            array_keys($hyphenationLibraryCache->getWords())
        );

        self::assertSame(
            ['Alpha', 'beta'],
            array_keys($hyphenationLibraryCache->jsonSerialize()['wordsDetails'])
        );
    }

    /**
     * Guards the deferred sorting optimization: inserting words must not sort
     * the whole library on every addition, only on read or serialization.
     *
     * @throws ReflectionException
     */
    public function testAddingWordsDoesNotSortTheWholeLibraryUntilRead(): void
    {
        $hyphenationLibraryCache = new HyphenationLibraryCache();

        $hyphenationLibraryCache->setWords([
            'zulu' => 'zu|lu',
            'Alpha' => 'Al|pha',
            'beta' => 'be|ta',
        ]);

        $hyphenationLibraryCache->addWordDetails('zulu', new Word('zu|lu', 100, true, false));
        $hyphenationLibraryCache->addWordDetails('Alpha', new Word('Al|pha', 100, true, false));
        $hyphenationLibraryCache->addWordDetails('beta', new Word('be|ta', 100, true, false));

        self::assertSame(
            ['zulu', 'Alpha', 'beta'],
            array_keys($this->getRawList($hyphenationLibraryCache, 'words'))
        );

        self::assertSame(
            ['zulu', 'Alpha', 'beta'],
            array_keys($this->getRawList($hyphenationLibraryCache, 'wordsDetails'))
        );

        self::assertSame(
            ['Alpha', 'beta', 'zulu'],
            array_keys($hyphenationLibraryCache->getWords())
        );

        self::assertSame(
            ['Alpha', 'beta', 'zulu'],
            array_keys($hyphenationLibraryCache->getWordsDetails())
        );
    }

    /**
     * @return array<mixed>
     * @throws ReflectionException
     */
    private function getRawList(HyphenationLibraryCache $cache, string $propertyName): array
    {
        $value = (new ReflectionProperty($cache, $propertyName))->getValue($cache);
        self::assertIsArray($value);

        return $value;
    }
}
