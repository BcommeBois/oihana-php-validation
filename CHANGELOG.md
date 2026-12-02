# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.1.0] - 2026-12-02

### Added

- **`rules\AfterRule` — a drop-in replacement for the `after` rule shipped with Somnambulist, which
  cannot be used on a field that may be absent.** The shipped one does not skip a missing attribute:
  it hands `null` to a parameter typed `string` and dies with a `TypeError`; and it raises a
  `ParameterException` on a value that is not a date at all. Both are fatal, so a request carrying an
  optional date — or a misspelt one — ends in a **500** instead of the validation failure it is.
  Composing `date|after:…` does not help: the validation loop runs every rule of an attribute, even
  after one has already failed, so the unsafe one is reached anyway.
  ```php
  $factory->addRule( Rules::AFTER , new AfterRule() ) ;

  // unchanged, and no longer fatal when the field is left out
  [ 'validThrough' => after( 'yesterday' ) ]
  ```
  - **It registers under the name it replaces**, so nothing written against `after` has to change —
    every existing rule string keeps working and only the behaviour behind it does. `addRule()` is a
    plain assignment into the factory's rule map, and overriding is a documented extension point of
    the upstream library, not a trick.
  - **No new rule name, no new helper, no new constant.** An `after_date` alongside `after` would
    have left the unsafe one in place, one autocompletion away, with nothing in either name to say
    which is which.
  - **The rule draws the line between the two sides of a validation.** The **value** comes from a
    caller, so it never raises: absent or empty it passes (declare `Rules::REQUIRED` separately when
    the field is mandatory), and anything unreadable as a date — a number, a boolean, a list, plain
    nonsense — simply fails. The **reference** comes from the declaration, so a broken one raises: a
    rule pointed at a moment nobody can read is a defect in the code, and refusing every request in
    silence would hide it.
  - An absent value **short-circuits before the reference is read**, so an optional field never fails
    on a comparison it does not reach.
  - **The replacement is scoped to the factory it is registered on**, and each consumer builds its
    own: opting in is per-factory, never global.
  - **Tests:** 12 `AfterRuleTest` cases — the name matching the rule it replaces, the absent value,
    both sides of the comparison, the reference itself refused as not being after itself, nine
    unreadable values refused rather than thrown, a relative reference honoured, the unreadable and
    the missing reference both raising, the absent value never reaching a broken reference, **the
    shipped rule pinned as fatal on both shapes** (so the day upstream fixes it we find out), and
    **the replacement proven through a real `Factory`**: the very same rule string that used to raise
    now yields a plain validation failure.
  - **Wiki:** a new « Replacing a built-in rule » section in `rules.md` (FR + EN), the rule itself in
    `other-rules.md`, and a warning on the `Rules::AFTER` row.

### Changed

- `rules\ISO8601DateTimeOrDurationRule` delegates its check to `isIso8601DateTimeOrDuration()`, the helper
  `oihana/php-standards` ships since 1.1.0, instead of combining `isIso8601DateTime()` and `isIso8601Duration()`
  itself. What the rule accepts and refuses is unchanged. **`oihana/php-standards` 1.1.0 or later is required** :
  update both libraries together, an older one does not declare the function.

## [1.0.0] - 2026-06-20

First release. The `oihana\validations` namespace is extracted from
`oihana/php-system` into its own focused validation package for PHP 8.4+,
built on [Somnambulist Validation](https://github.com/somnambulist-tech/validation).

### Added
- Project scaffolding: `composer.json`, `phpunit.xml`, `phpdoc.xml`,
  CI and Docs GitHub workflows, coverage tooling, phpDocumentor template,
  README, CONTRIBUTING and license.
- Brand assets (logos) under `assets/images/`.
- The `oihana\validations` library, imported from `oihana/php-system`
  (identical FQNs):
  - Comparison & range rules — `rules\EqualRule`, `rules\GreaterThanRule`,
    `rules\GreaterThanOrEqualRule`, `rules\LessThanRule`,
    `rules\LessThanOrEqualRule`, `rules\RangeRule`, on the
    `rules\abstracts\ComparisonRule` / `AbstractRangeRule` base classes.
  - ISO 8601 rules — `rules\ISO8601DateRule`, `rules\ISO8601DateTimeRule`,
    `rules\ISO8601DurationRule`, `rules\ISO8601DateTimeOrDurationRule`.
  - Geo rules — `rules\geo\LatitudeRule`, `rules\geo\LongitudeRule`,
    `rules\geo\ElevationRule`.
  - i18n & postal rules — `rules\I18nRule`, `rules\PostalCodeRule`.
  - Model-aware rules — `rules\models\ExistModelRule`,
    `rules\models\UniqueModelRule`, on the `rules\abstracts\ContainerRule`
    base class.
  - Auth & HTTP rules — `rules\auth\EffectRule`, `rules\auth\JWTAlgorithmRule`,
    `rules\http\HttpMethodRule`.
  - General-purpose rules — `rules\ColorRule`, `rules\ConstantsRule`,
    `rules\InstanceOfRule`, `rules\StartsWithRule`.
  - `enums\Rules` — a `ConstantsTrait`-based reference of every rule name
    (no native enums).
  - 33 rule-string helper free functions under `rules\helpers\*`, wired via
    composer `autoload.files`.
- Unit-test suite imported from `oihana/php-system` (PHPUnit, strict mode),
  plus the `tests\oihana\models\mocks\MockDocumentsModel` fixture used by the
  model-aware rule tests. **100% line coverage** (283/283 lines, 48/48 methods,
  24/24 classes), 269 tests.
- Bilingual user guide under `wiki/` (English + French): getting started
  (introduction, installation, dependencies), rules, comparison & range,
  ISO 8601, geo, i18n & postal, model-aware rules, other rules, helpers,
  custom rules and a testing guide.

### Fixed
- `enums\Rules` referenced PHPUnit's `PHPUnit\Framework\Constraint\GreaterThan`
  through a stray `use` import and a `@see GreaterThan` tag on the `GREATER_THAN`
  constant — a copy-paste leftover. Pointed the `@see` at the library's own
  `rules\GreaterThanRule` and removed the dead PHPUnit import.
- Corrected copy-paste leftovers in the PHPDoc of `rules\geo\LongitudeRule`
  (its summary described *latitude* and `-90..90` instead of longitude and
  `-180..180`) and fixed stale `@example` `use` imports that referenced the
  wrong namespace or class in several geo, auth and model rules.

### Changed
- Completed the PHPDoc across the library: filled every `@param`, `@return` and
  `@throws` description (rules and the 33 helper free functions), standardized
  the container/reflection exception descriptions, and corrected the stale
  `@package oihana\api\validations\rules` tags to the actual namespaces.
  Comments only — no behavioural change.
