# Changelog

All notable changes to this project are documented in this file.
The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-12-02

First release as a standalone library. Until now the code was copied into `www/libs/` of the projects that use it.

### Added

- Composer package `zdenekgebauer/zbozi-cz-feed`, requires PHP 8.4, `ext-json`, `ext-mbstring` and `ext-xmlwriter`.
- Codeception unit tests with 100 % line coverage and 100 % mutation score (Infection).
- Lando environment, ECS, Rector, PHPStan (level max), composer-dependency-analyser; GitHub Actions build on
  PHP 8.4 and 8.5.

### Fixed

- **Truncated values no longer split a character.** The length limits were applied with `substr()`, which counts
  bytes; a limit falling inside a Czech character produced invalid UTF-8 and a feed no XML parser would read.
  Values are now truncated by characters with `mb_substr()`, which also matches the limits of the specification.
  Affected: `PRODUCT`, `PRODUCTNAME`, `CATEGORYTEXT`, `ITEMGROUP_ID`, `CUSTOM_LABEL_*`, the `*_TEXT` of an extra
  message and the voucher `CODE` and `TEXT`.
- **Text containing `]]>` no longer breaks the feed.** The sequence ended the CDATA section early and the rest of the
  text was parsed as markup. It is now split across two adjacent CDATA sections, so the text reads back unchanged.
  Affected: every element written as CDATA — `PRODUCTNAME`, `DESCRIPTION`, `PARAM_NAME`, `VAL`, `CUSTOM_LABEL_*`,
  the `*_TEXT` of an extra message and the voucher `TEXT`.

[1.0.0]: https://github.com/zdenekgebauer/zbozi-cz-feed/releases/tag/1.0.0
