# Changelog — BlueFairy_JiraHyva

## Unreleased

### Development

- The repository now carries a Prettier config (`.prettierrc`), and its JavaScript, CSS and JSON files follow it. `.prettierrc` is export-ignored, so it is not in the package archive. No behaviour change.

### Tests

- The test bootstrap now refuses static analysis when any imported
  Factory/Extension class is unresolved, whatever its namespace, names each one and prints
  the `setup:di:compile` fix. The unit suite still synthesises stand-ins. The module itself
  is unchanged.

### Documentation

- The installation steps say first that the core module is a paid extension and where to get it, and they enable it
  together with this package. Enabling this package alone is refused by Magento while the core is not enabled.
- The installation steps now rebuild the theme stylesheet before static content is deployed. In production
  mode a store that deploys first keeps serving the old stylesheet.
- They install and enable `bluefairy/module-jira-graph-ql` together with this package, before `setup:upgrade`,
  and flush the cache from the Magento project root.
- The pre-push hook's header now says it is a client-side check only: `git push --no-verify`, an unwired clone or a tag made on GitHub bypass it. No change to the module.

## 1.1.4 — 2026-10-28

### Changed

- **This package is now free and open source, under the MIT licence.** `LICENSE.txt` is the MIT licence and `composer.json` declares `MIT`. Nothing in the code changes. The base module it extends keeps its own licence.

### Development (not in the package a merchant installs)
- **The unit suite runs on PHPUnit 12 as well as 9.6: 50 tests on both.** On PHPUnit 12 the three
  data-provider tests in `HyvaOverridesTest` errored and the suite ran 47 tests, because 12 reads
  only attributes; they now carry `#[DataProvider]` beside the docblock. No assertion was changed.
- **The release-gate header names the right test root.** Module suites run against a vanilla
  install, `~/Sites/magento-vanilla` (2.4.9), never a merchant site; `~/Sites/hyva.bluefairydevelopment.com`
  is the local copy of the live store and is not a test root. It also corrects an earlier diagnosis:
  the 34 graph-ql errors on a 2.4.9 root were the suite's `getMockForAbstractClass()` calls, which
  PHPUnit 12 removed, not a missing generated `ContextExtensionInterface`. Comments only.
- **A tracked release gate, `.githooks/pre-push`.** A tag push is refused unless the tag is `HEAD`
  on a clean tree, `CHANGELOG.md` names the version, and `composer validate`, phpunit, phpcs and
  phpstan all exit 0. Enable once per clone: `git config core.hooksPath .githooks`.
  `.githooks/` is export-ignored, so the package archive is unchanged. (M2MAP-598)
  Seen to refuse before being trusted: a planted failing test blocked a tag push (in a scratch
  clone pushing to a local bare remote), and the same clone without it passed all four gates.
- The checks that run before a release now run against a Magento install built from the tree being released, with this module installed and compiled. No change to the module.

## 1.1.3 — 2026-09-13

### No change to this package

- **Nothing in this package differs from 1.1.2**, and that is the second release running where
  that sentence is true. The version moves so a merchant can read one number off `composer.json`
  and know what the whole Jira suite is. Upgrading gives this package's users nothing.

- What moved in the suite: `bluefairy/module-jira` gained `docs/images/admin-config-jira.png`,
  the admin configuration panel, replacing an image on the selling site that was a PHP stack
  trace rather than the panel. BFDPROD-22.


## 1.1.2 — 2026-09-11

### No change to this package

- **Nothing in this package differs from 1.1.1.** The version moves because the three Jira
  packages are versioned in lockstep, so a merchant can read one number off their `composer.json`
  and know what the suite is. Stated plainly rather than dressed up: upgrading from 1.1.1 to
  1.1.2 gives this package's users nothing.

- What moved in the suite: `bluefairy/module-jira` cured nine call sites that passed a
  `Magento\Framework\Phrase` where **Magento 2.4.8** declares a string, making its
  `^103.0` constraint honest at both ends of the range (M2MAP-504), and gained the two Luma
  storefront captures it had never had (M2MAP-505). `bluefairy/module-jira-graph-ql` corrected its
  `status_label` documentation.

- **This package's own Hyvä captures were checked and are unaffected.** The four images in
  `docs/images/` depict this package's templates, which did not change. The similarly-named files
  added to `module-jira` in this release are the LUMA counterparts, not replacements for these.


## 1.1.1 — 2026-09-11

### ⚠ Licence

- **This package is sold, and until this release it shipped an open source licence.**
  `LICENSE.md` contained the **Open Software License v3.0** — which grants a worldwide,
  royalty-free, sublicensable right to reproduce, modify and redistribute — while
  `composer.json` declared `"license": ["proprietary"]`. The two statements contradicted
  each other, and the open one was the file in the merchant's `vendor/` directory.
  Almost certainly inherited by copying Magento's own licence file, which is OSL-3.0.

  Replaced with `LICENSE.txt`, the Blue Fairy Development LLC End User License Agreement,
  **derived from the Printify Integration EULA with only the product identity changed** —
  name, version, package list and the third-party service. The diff against that instrument
  is four hunks and every substantive clause is byte-identical, so this is a derivation and
  not new drafting. It remains a template for attorney review, not legal advice.

  `Test/Unit/Package/TheLicenceAMerchantReceivesTest` pins it: a licence file must ship, it
  must be the house instrument, it must name **this** product, and the `composer.json`
  declaration and the shipped text must agree. Controlled against both broken states — the
  OSL file as the only licence, and no licence file at all — each reddening the assertions
  that name it. **No test in this estate had ever opened a licence file**, which is how 27
  of 35 BlueFairy packages came to disagree with themselves: phpcs and phpstan do not read
  `.md` or `.txt`, and a missing licence file breaks no build.

  Estate context and the per-package tickets are linked from BFDPROD-23.

## 1.1.0 — 2026-09-11

First release, and it opens at 1.1.0 rather than 1.0.0 deliberately: the three
Jira packages ship as a set and are versioned together, so a merchant reporting a
problem names one number rather than three. Jennifer's ruling, 2026-09-10.

First release. Split out of `bluefairy/module-jira` 1.1.x, which shipped Alpine and
Tailwind templates in the base package with no Luma versions and no companion — so a
Luma store rendered markup nothing interpreted and classes nothing emitted, and a Hyvä
store got templates the theme's build did not know to scan. (M2MAP-359)

Moved here from the base package, unchanged except for the namespace and the two
fixes below:

- `view/frontend/templates/ticket/new.phtml`
- `view/frontend/templates/account/tickets.phtml`
- `view/frontend/tailwind/module.css`
- `Observer/RegisterModuleForHyvaConfig` and its `hyva_config_generate_before` subscription

New here:

- Two `referenceBlock` layout overrides — **template only**, so the block name, container,
  page layout, title and view model stay declared once, in the base package.
- `etc/module.xml` sequencing after `BlueFairy_Jira` and `Hyva_Theme`.
- The observer's first unit test in either package. Its previous coverage asserted the
  event *subscription* existed, which proves it is wired and not that it does anything —
  a subscription to a method that returns early is indistinguishable from no subscription.

### Fixed in the move

- **The two templates hardcoded `fetch('/graphql')` three times.** A single leading slash
  is correct only on a store served from the domain root; on a subdirectory install, or
  with a store code in the URL, every page link in these same files still resolved
  correctly through `$block->getUrl()` and every data call 404'd. The endpoint is now
  resolved the same way. This is M2MAP-374 — the same defect the base package cured in its
  controllers — surviving in the one place that cure did not sweep, and the base's newly
  written Luma templates got it right by construction, so the split left it here alone.
  (M2MAP-403)
- **Nothing declared `bluefairy/module-jira-graph-ql`.** Every operation these templates
  call is declared only in that package; without it both pages render and silently do
  nothing. `composer.json` now suggests it, the README says it is not optional, and both
  templates consult the base package's new `GraphQlAvailability` view model so the absence
  becomes a notice naming the missing package. (M2MAP-401)

- **`view/frontend/tailwind/module.css` declared no `@source` glob**, so Hyvä's Tailwind
  build imported the file and scanned none of this package's templates. The file was
  1,466 bytes of comment — including a comment stating that this file is what brings the
  classes into the compiled stylesheet. `npx hyva-sources` emitted the `@import` exactly
  as described; the `@import` imported a comment.

  Measured on `hyvatest` against the **served** stylesheet, 2026-09-11: **39 of 110**
  distinct class tokens across the two templates had no rule. After adding one line:
  **0 of 110**, with the same sweep still returning 39 against the pre-cure stylesheet.
  In the browser the required asterisks rendered black instead of red, the Submit Ticket
  button had no padding, and the field spacing was gone — with no console error and no
  404, on pages that returned 200 with correct markup and passed every other gate.

  M2MAP-359 is the ticket that recorded this defect, and its measurement was sitting in
  this file's own docblock as though it were history. Estate denominator at the time: 7
  Hyvä companions ship a `view/frontend/tailwind/module.css`; 6 declared an `@source`;
  this one declared none.

### Gates

- `Test/Unit/Package/TailwindScansThisPackagesTemplatesTest` pins the above. No other gate
  in this package can see it: phpcs and phpstan do not read CSS, phpunit was green across
  it, and the storefront returns 200 with the right markup either way. It strips comments
  before looking, because the broken state's only mention of `@source` was inside one, and
  it carries a control for its own stripper — the obvious block-comment regex eats
  `../templates/**/*.phtml`, rewrites it to `../templates*.phtml`, and then reports the
  package's own templates as uncovered. That happened on the first run.
- `Test/Unit/Package/StorefrontContractTest` asserts both of the above **in this package**.
  The base package sweeps this one too, but that sweep *skips* when the sibling checkout is
  absent — which is the state of any CI job or install that has only one of the two. A
  cross-package check that can skip is not this package's gate.
