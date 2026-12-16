"""Regression tests for the WordPress release version guard."""

import unittest

from version import INITIAL_VERSION, bump, stamp_version


class ThemeVersionTests(unittest.TestCase):
    def test_valid_semver(self):
        for value in ("0.0.0", "12.3.40", "1.2.3-rc.1", "1.2.3+001", "1.2.3-0alpha.2+build.09"):
            with self.subTest(value=value):
                css = f"/*\nVersion: {value}\n*/"
                self.assertEqual(stamp_version(css, "2.0.0"), "/*\nVersion: 2.0.0\n*/")

    def test_invalid_source_and_generated_versions(self):
        for value in ("", "v1.2.3", "1.2", "1.2.3.4", "01.2.3", "1.02.3", "1.2.03",
                      "1.2.3-01", "1.2.3-alpha..1", "1.2.3+", "1.2.3+foo_bar", "1.2.3 beta"):
            with self.subTest(value=value):
                with self.assertRaisesRegex(SystemExit, "Invalid SemVer in style.css"):
                    stamp_version(f"Version: {value}", "1.2.3")
                with self.assertRaisesRegex(SystemExit, "Invalid SemVer in generated release"):
                    stamp_version("Version: 1.2.3", value)

    def test_missing_or_duplicate_header(self):
        for css in ("Theme Name: WDT", "Version: 1.2.3\nversion: 2.0.0"):
            with self.assertRaisesRegex(SystemExit, "Expected one Version header"):
                stamp_version(css, "1.2.4")

    def test_initial_development_version(self):
        self.assertEqual(INITIAL_VERSION, (0, 0, 1))
        self.assertEqual(bump(INITIAL_VERSION, "fix: Correct ordering", ""), (0, 0, 2))
        self.assertEqual(bump(INITIAL_VERSION, "feat: Add venues", ""), (0, 1, 0))

    def test_release_increments(self):
        current = (1, 2, 3)
        self.assertEqual(bump(current, "Fix ordering", ""), (1, 2, 4))
        self.assertEqual(bump(current, "feat(shows): Add venue", ""), (1, 3, 0))
        self.assertEqual(bump(current, "fix!: Rename field", ""), (2, 0, 0))
        self.assertEqual(bump(current, "feat: Change API", "BREAKING CHANGE: New schema"), (2, 0, 0))
