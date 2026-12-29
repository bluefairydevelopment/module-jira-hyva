<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\JiraHyva\Test\Unit\Package;

use PHPUnit\Framework\TestCase;

/**
 * Hyvä's Tailwind build scans the THEME. A module's utility classes reach the
 * compiled stylesheet only if the module's own `view/frontend/tailwind/module.css`
 * declares an `@source` glob over its templates.
 *
 * This package shipped that file with **no `@source` at all** - 1,466 bytes of
 * comment, including a comment explaining that the file is what brings the classes
 * in. `npx hyva-sources` emitted an `@import` for it, exactly as the comment said,
 * and the `@import` imported a comment.
 *
 * Measured on hyvatest 2026-09-11 against the SERVED stylesheet: 39 of 110 distinct
 * class tokens across the two templates had no rule. After adding one line: 0 of
 * 110, with the same sweep still returning 39 against the pre-cure stylesheet. In
 * the browser the required asterisks were black rather than red, the Submit Ticket
 * button had no padding, and the field spacing was gone - with no console error and
 * no 404, on a page every other gate passed.
 *
 * Estate denominator at the time: 7 Hyvä companions ship a
 * `view/frontend/tailwind/module.css`; 6 declared an `@source`; this one declared 0.
 *
 * Nothing else in this package's gates can see this. phpcs and phpstan do not read
 * CSS; phpunit was green across it; the storefront returns 200 with the right
 * markup either way. So the check has to exist, and it has to be able to fail -
 * every assertion below is written against a specimen this test plants itself.
 */
class TailwindScansThisPackagesTemplatesTest extends TestCase
{
    private const SOURCE_FILE = '/view/frontend/tailwind/module.css';

    private static function packageRoot(): string
    {
        return dirname(__DIR__, 3);
    }

    private static function moduleCss(): string
    {
        $path = self::packageRoot() . self::SOURCE_FILE;
        self::assertFileExists($path, 'the Tailwind registration file is missing entirely');
        $css = file_get_contents($path);
        self::assertIsString($css, 'the Tailwind registration file is unreadable');

        return $css;
    }

    /**
     * Strip block comments. The defect was a file whose ONLY mention of `@source`
     * was inside a comment describing what `@source` does, so a plain substring
     * search over the raw file would have passed on the broken state.
     */
    private static function directives(string $css): string
    {
        // As in CSS, a comment starts at any `/*` outside a quoted string, with or
        // without a space after it, and ends at the next `*/`, or at the end of the
        // file when nobody closed it. Quoted strings are stepped over first, because
        // the glob `"../templates/**/*.phtml"` holds both marks: a strip that ignores
        // quotes turns it into `../templates*.phtml`.
        // testTheStripperDoesNotEatAGlobstarPath is the control.
        $live = preg_replace('~(?:"[^"\n]*"|\'[^\'\n]*\')(*SKIP)(*FAIL)|/\*[\s\S]*?(?:\*/|\z)~', '', $css);
        self::assertIsString($live, 'the comments could not be removed: ' . preg_last_error_msg());

        return $live;
    }

    public function testTheRegistrationFileDeclaresAtLeastOneSourceDirective(): void
    {
        $directives = self::directives(self::moduleCss());

        self::assertMatchesRegularExpression(
            '/@source\b/',
            $directives,
            'view/frontend/tailwind/module.css declares no @source outside its comments, so '
            . 'Hyvä imports the file and scans none of this package\'s templates'
        );
    }

    /**
     * A comment put around a line with `**` in its glob ends inside that glob, and the
     * rest of the line is left behind as broken CSS.
     */
    public function testNoCommentEndsInsideAGlob(): void
    {
        $unquoted = preg_replace('~"[^"\n]*"|\'[^\'\n]*\'~', '', self::directives(self::moduleCss()));

        self::assertIsString($unquoted);
        self::assertStringNotContainsString(
            '*/',
            $unquoted,
            'view/frontend/tailwind/module.css has a comment that ends too early, inside a glob'
        );
    }

    /**
     * Without its `;` a line runs on into the next one: Tailwind reads both as one path, finds no template and
     * says nothing. `@source not` takes files out again.
     */
    public function testEverySourceLineIsOneQuotedGlobWithItsSemicolon(): void
    {
        $directives = self::directives(self::moduleCss());

        self::assertSame(
            preg_match_all('/@source\b/', $directives),
            preg_match_all('/^\h*@source\h+"[^"\n]+"\h*;\h*$/m', $directives),
            'a line of view/frontend/tailwind/module.css is not of the form @source "path";'
        );
    }

    public function testTheSourceGlobReachesEveryTemplateThisPackageShips(): void
    {
        $directives = self::directives(self::moduleCss());

        preg_match_all('/@source\s+"([^"]+)"/', $directives, $m);
        $globs = $m[1];
        self::assertNotEmpty($globs, 'no quoted @source glob to check');

        $templates = glob(self::packageRoot() . '/view/frontend/templates/*/*.phtml') ?: [];
        // A floor, not an exact count: the point is that an empty search space
        // cannot pass. Two templates ship today; if that drops to zero the glob
        // below would be trivially satisfied.
        self::assertGreaterThanOrEqual(
            2,
            count($templates),
            'fewer templates found than this package ships - the search space is wrong'
        );

        $base = self::packageRoot() . '/view/frontend/tailwind/';
        foreach ($templates as $template) {
            $covered = false;
            foreach ($globs as $glob) {
                foreach (glob($base . $glob) ?: [] as $hit) {
                    if (realpath($hit) === realpath($template)) {
                        $covered = true;
                        break 2;
                    }
                }
            }
            self::assertTrue(
                $covered,
                sprintf(
                    '%s is not reached by any @source glob (%s), so every utility used only there '
                    . 'is absent from the compiled stylesheet',
                    basename($template),
                    implode(', ', $globs)
                )
            );
        }
    }

    /**
     * The control. A glob is a claim about a search space, and a claim about a
     * search space is worth nothing until it has been seen to exclude something.
     */
    public function testTheGlobCheckRejectsATemplateOutsideIt(): void
    {
        $directives = self::directives(self::moduleCss());
        preg_match_all('/@source\s+"([^"]+)"/', $directives, $m);
        $base = self::packageRoot() . '/view/frontend/tailwind/';

        $planted = self::packageRoot() . '/view/frontend/templates/../layout';
        $outside = realpath($planted . '/jira_ticket_new.xml');
        self::assertIsString($outside, 'the specimen this control needs does not exist');

        $reached = false;
        foreach ($m[1] as $glob) {
            foreach (glob($base . $glob) ?: [] as $hit) {
                if (realpath($hit) === $outside) {
                    $reached = true;
                }
            }
        }

        self::assertFalse(
            $reached,
            'the @source glob matches a layout XML file, so it is broader than intended and '
            . 'this test cannot distinguish a covered template from an uncovered one'
        );
    }

    /**
     * The comment-stripping control: prove the stripper removes a planted
     * `@source` inside a comment, so the first test above cannot pass on prose.
     */
    public function testACommentedOutSourceDoesNotCountAsADeclaration(): void
    {
        $specimen = "/**\n * See the @source directive.\n */\n";
        self::assertDoesNotMatchRegularExpression(
            '/@source\b/',
            self::directives($specimen),
            'the comment stripper leaves @source mentions inside comments, which is exactly how '
            . 'the original defect read as cured'
        );

        $specimen .= '@source "../templates/**/*.phtml";' . "\n";
        self::assertMatchesRegularExpression(
            '/@source\b/',
            self::directives($specimen),
            'the comment stripper removed a real directive'
        );
    }

    /**
     * The stripper on whole specimens: which `@source` lines are live, and with which glob.
     *
     * The directives are counted as well as their globs, because a half-eaten line such as
     * `@source "../templates` has no complete glob and would otherwise read as absent.
     *
     * @dataProvider commentedStylesheetProvider
     * @param string $css
     * @param list<string> $liveGlobs
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('commentedStylesheetProvider')]
    public function testOnlyLiveSourceLinesAreLeftAfterStripping(string $css, array $liveGlobs): void
    {
        $directives = self::directives($css);
        preg_match_all('/@source\s+"([^"]+)"/', $directives, $m);

        self::assertSame($liveGlobs, $m[1], 'the wrong @source globs count as live');
        self::assertSame(
            count($liveGlobs),
            preg_match_all('/@source\b/', $directives),
            'the wrong number of @source directives count as live'
        );
    }

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function commentedStylesheetProvider(): array
    {
        $glob = '../templates/**/*.phtml';
        $live = '@source "' . $glob . '";';
        $old = '@source "../old/*.phtml";';

        return [
            'disabled with a doc comment' => ["/** {$old} */\n", []],
            'disabled with a doc comment without a space' => ["/**{$old}*/\n", []],
            'disabled with a plain comment' => ["/* {$old} */\n", []],
            'disabled with a plain comment without a space' => ["/*{$old}*/\n", []],
            'globstar line in a comment, which ends inside the glob' => ["/* {$live} */\n", []],
            'disabled over several lines' => ["/*\n{$old}\n{$old}\n*/\n", []],
            'comment that nobody closed' => ["{$live}\n/* {$old}\n", [$glob]],
            'live line after a comment' => ["/* {$old} */\n{$live}\n", [$glob]],
            'live line after a comment on the same line' => ["/* {$old} */ {$live}\n", [$glob]],
            'live line before a comment' => ["{$live}\n/* {$old} */\n", [$glob]],
            'live globstar line alone' => ["{$live}\n", [$glob]],
            'two live globstar lines' => ["{$live}\n@source \"../js/**/*.js\";\n", [$glob, '../js/**/*.js']],
            'live line after a single-quoted glob' => ["@import '../js/*.css';\n{$live}\n", [$glob]],
            'apostrophe inside a comment' => ["/* The module's old line: {$old} */\n{$live}\n", [$glob]],
            'quotation mark inside a comment' => ["/* A 12\" line: {$old} */\n{$live}\n", [$glob]],
        ];
    }

    /**
     * The control for the control. A globstar path contains `/*` and `*​/`, so a
     * naive block-comment strip silently truncates it - and the truncated glob
     * still matches SOMETHING, which is why the damage reads as a finding about
     * the package rather than about the stripper.
     */
    public function testTheStripperDoesNotEatAGlobstarPath(): void
    {
        $specimen = '@source "../templates/**/*.phtml";';

        self::assertStringContainsString(
            '../templates/**/*.phtml',
            self::directives($specimen),
            'the comment stripper mangled a globstar path'
        );

        // And the naive form, kept here so the difference is demonstrated rather
        // than asserted: this is what the first version of this test did.
        self::assertSame(
            '@source "../templates*.phtml";',
            (string) preg_replace('!/\*.*?\*/!s', '', $specimen),
            'the naive stripper no longer truncates the glob, so this control has '
            . 'stopped demonstrating anything and should be re-aimed or removed'
        );
    }
}
