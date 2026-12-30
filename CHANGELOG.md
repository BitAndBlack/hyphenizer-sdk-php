# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [0.12.0] - 2026-12-30

### Added

- Accept `WordsAllResponse` in `HyphenizerClient::getWordsHyphenatedFromWordsResponse()`.

### Changed

- Cache the merged word map returned by `HyphenationLibrary::getHyphenationWords()` until library contents change or are reloaded.
- Look up single words in `HyphenationLibrary::getHyphenatedWord()` from word details first, falling back to the merged word map.
- Store deferred sorting state in instance properties instead of a static `WeakMap`.

### Fixed

- Serialize sorted `words` and `wordsDetails` via `jsonSerialize()` when saving the library, keeping internal sorting flags out of the saved JSON.

## [0.11.0] - 2026-12-18

### Changed

- Defer library sorting until words or word details are read.
- Keep internal sorting state out of the serialized library JSON.

## [0.10.0] - 2026-12-15

### Added

- Batch large multiple-word requests using a configurable batch size.
- Expose words from batches that failed during a multiple-word request.
- Allow injecting an HTTP client into `HyphenizerClient`.
- Handle empty multiple-word requests without making an API request.

### Changed

- Continue processing successful batches when an individual batch request fails.
- Report a clear exception when all batch requests fail.

## [0.9.0] - 2026-12-03

### Changed

- Improved word handling.

## [0.8.1] - 2026-05-07

### Fixed

- Corrected the structure of the word response.

## [0.8.0] - 2026-05-07

### Added

- Support for `WordsAllResponse`.

## [0.7.0] - 2026-04-29

### Added

- Support for another Hyphenizer API endpoint.

### Changed

- Improved exception handling and sorting.
- Updated the package description and suggested integrations.
- Allowed integer word values.

### Fixed

- Exceptions are now thrown when an HTTP status code indicates an error.

## [0.6.0] - 2026-03-28

### Changed

- Serialize and write the hyphenation library only when its content changes.

## [0.5.0] - 2026-03-26

### Changed

- Improved sorting of library elements.
- Removed unhyphenated words from the library list.
- Added CI pipelines and ignored system files.

## [0.4.2] - 2026-03-02

### Added

- Added the missing library method.

## [0.4.1] - 2026-03-02

### Changed

- Improved update-time handling.

## [0.4.0] - 2026-02-27

### Added

- Support for saving the hyphenation library.
- Added a library method.

## [0.3.1] - 2026-02-27

### Fixed

- Reload the library when required.

## [0.3.0] - 2026-02-27

### Changed

- Refactored library methods.

## [0.2.0] - 2026-02-27

### Changed

- Refactored hyphenation library handling.

## [0.1.1] - 2026-02-25

### Fixed

- Allowed null values where supported.

## [0.1.0] - 2026-02-25

### Added

- Added public interfaces and additional hyphenation library methods.

## [0.0.0] - 2026-02-24

### Added

- Initial release of the PHP SDK, including the API client, response and
  payload objects, hyphenation library, examples, and tests.

[0.12.0]: https://github.com/BitAndBlack/hyphenizer-sdk-php/compare/0.11.0...0.12.0
[0.11.0]: https://github.com/BitAndBlack/hyphenizer-sdk-php/compare/0.10.0...0.11.0
[0.10.0]: https://github.com/BitAndBlack/hyphenizer-sdk-php/compare/0.9.0...0.10.0
[0.9.0]: https://github.com/BitAndBlack/hyphenizer-sdk-php/compare/0.8.1...0.9.0
[0.8.1]: https://github.com/BitAndBlack/hyphenizer-sdk-php/compare/0.8.0...0.8.1
[0.8.0]: https://github.com/BitAndBlack/hyphenizer-sdk-php/compare/0.7.0...0.8.0
[0.7.0]: https://github.com/BitAndBlack/hyphenizer-sdk-php/compare/0.6.0...0.7.0
[0.6.0]: https://github.com/BitAndBlack/hyphenizer-sdk-php/compare/0.5.0...0.6.0
[0.5.0]: https://github.com/BitAndBlack/hyphenizer-sdk-php/compare/0.4.2...0.5.0
[0.4.2]: https://github.com/BitAndBlack/hyphenizer-sdk-php/compare/0.4.1...0.4.2
[0.4.1]: https://github.com/BitAndBlack/hyphenizer-sdk-php/compare/0.4.0...0.4.1
[0.4.0]: https://github.com/BitAndBlack/hyphenizer-sdk-php/compare/0.3.1...0.4.0
[0.3.1]: https://github.com/BitAndBlack/hyphenizer-sdk-php/compare/0.3.0...0.3.1
[0.3.0]: https://github.com/BitAndBlack/hyphenizer-sdk-php/compare/0.2.0...0.3.0
[0.2.0]: https://github.com/BitAndBlack/hyphenizer-sdk-php/compare/0.1.1...0.2.0
[0.1.1]: https://github.com/BitAndBlack/hyphenizer-sdk-php/compare/0.1.0...0.1.1
[0.1.0]: https://github.com/BitAndBlack/hyphenizer-sdk-php/compare/0.0.0...0.1.0
[0.0.0]: https://github.com/BitAndBlack/hyphenizer-sdk-php/releases/tag/0.0.0
