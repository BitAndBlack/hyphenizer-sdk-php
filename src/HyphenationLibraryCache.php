<?php

/**
 * Bit&Black Hyphenizer SDK.
 *
 * @author Tobias Köngeter
 * @copyright Copyright © Bit&Black
 * @link https://www.bitandblack.com
 * @license MIT
 */

namespace BitAndBlack\Hyphenizer\Sdk;

use BitAndBlack\Hyphenizer\Sdk\Api\Word;
use BitAndBlack\Hyphenizer\Sdk\Util\Sorter;
use DateTimeImmutable;
use DateTimeInterface;
use WeakMap;

class HyphenationLibraryCache implements HyphenationLibraryCacheInterface
{
    /**
     * @var array<non-empty-string|int, non-empty-string|null>
     */
    private array $words = [];

    /**
     * @var array<non-empty-string|int, array<int, Word>>
     */
    private array $wordsDetails = [];

    private DateTimeInterface|null $dateTimeLibraryUpdated = null;

    /**
     * @var WeakMap<self, array{
     *     words: bool,
     *     wordsDetails: bool,
     * }>|null
     */
    private static WeakMap|null $sortingStates = null;

    /**
     * @return array{
     *     words: array<non-empty-string|int, non-empty-string|null>,
     *     wordsDetails: array<non-empty-string|int, array<int, Word>>,
     *     dateTimeLibraryUpdated: DateTimeInterface|null,
     * }
     */
    public function jsonSerialize(): array
    {
        return [
            'words' => $this->getWords(),
            'wordsDetails' => $this->getWordsDetails(),
            'dateTimeLibraryUpdated' => $this->getDateTimeLibraryUpdated(),
        ];
    }

    /**
     * @inheritDoc
     */
    public function getWords(): array
    {
        $this->sortWordsIfNeeded();
        return $this->words;
    }

    /**
     * @inheritDoc
     */
    public function setWords(array $words): self
    {
        $this->words = $words;
        $this->setSortingState('words', true);
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function getDateTimeLibraryUpdated(): DateTimeInterface|null
    {
        return $this->dateTimeLibraryUpdated;
    }

    /**
     * @inheritDoc
     */
    public function addWordDetails(string|int $word, Word ...$wordDetails): self
    {
        $wordDetails = array_values($wordDetails);

        usort(
            $wordDetails,
            Sorter::sortWordItems(...)
        );

        $this->wordsDetails[$word] = $wordDetails;
        $this->setSortingState('wordsDetails', true);

        /**
         * If the hyphenated word already exists in the simple words list, but is null,
         * we assume, that this word has been collected but not hyphenized yet.
         * So we remove it, to keep this list as short as possible.
         * Words from this list having a hyphenation won't get remove, as this is a manually added,
         * individual hyphenation.
         */
        if (true === array_key_exists($word, $this->words) && null === $this->words[$word]) {
            unset($this->words[$word]);
        }

        $this->updateDateTimeLibraryUpdated();
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function getWordsDetails(): array
    {
        $this->sortWordsDetailsIfNeeded();
        return $this->wordsDetails;
    }

    private function sortWordsIfNeeded(): void
    {
        if (false === $this->getSortingState('words')) {
            return;
        }

        uksort(
            $this->words,
            Sorter::sortWords(...)
        );

        $this->setSortingState('words', false);
    }

    private function sortWordsDetailsIfNeeded(): void
    {
        if (false === $this->getSortingState('wordsDetails')) {
            return;
        }

        uksort(
            $this->wordsDetails,
            Sorter::sortWords(...)
        );

        $this->setSortingState('wordsDetails', false);
    }

    private function getSortingState(string $key): bool
    {
        if (null === self::$sortingStates
            || false === self::$sortingStates->offsetExists($this)
        ) {
            return false;
        }

        return self::$sortingStates[$this][$key] ?? false;
    }

    private function setSortingState(string $key, bool $value): void
    {
        self::$sortingStates ??= new WeakMap();

        $sortingState = self::$sortingStates[$this] ?? [
            'words' => false,
            'wordsDetails' => false,
        ];

        if ('words' === $key) {
            $sortingState['words'] = $value;
        } else {
            $sortingState['wordsDetails'] = $value;
        }

        self::$sortingStates[$this] = $sortingState;
    }

    private function updateDateTimeLibraryUpdated(): void
    {
        $this->dateTimeLibraryUpdated = new DateTimeImmutable('now');
    }
}
