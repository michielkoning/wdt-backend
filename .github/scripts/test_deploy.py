import os
import subprocess
import tempfile
import unittest
from pathlib import Path
from zipfile import ZipFile

from unpack import unpack


class DeploymentTests(unittest.TestCase):
    def setUp(self):
        tmp = tempfile.TemporaryDirectory()
        self.addCleanup(tmp.cleanup)
        self.home = Path(tmp.name).resolve()
        self.live = self.home / "test/wp-content/themes/wdt"
        self.work = self.home / "stage"
        for path, version in [(self.live, "1.0.0"), (self.work, "0.0.1")]:
            path.mkdir(parents=True)
            (path / "functions.php").write_text("<?php")
            (path / "index.php").touch()
            (path / "style.css").write_text(f"Theme Name: WDT\nVersion: {version}\n")
        (self.work / "inc").mkdir()
        (self.work / "languages").mkdir()
        (self.work / "languages/nl_NL.mo").write_bytes(b"mo")
        (self.work / "screenshot.png").write_bytes(b"png")
        self.mock("curl", "echo '[]'")

    def mock(self, name, command):
        path = self.home / name
        path.write_text("#!/bin/sh\n" + command + "\n")
        path.chmod(0o700)

    def deploy(self, preflight=False, success=True):
        script = Path(__file__).resolve().with_name("deploy.sh")
        env = dict(os.environ, HOME=str(self.home), PATH=f"{self.home}:{os.environ['PATH']}")
        result = subprocess.run(
            ["bash", str(script), str(self.live), "https://example.invalid", str(preflight).lower()],
            env=env, cwd=self.work, text=True, capture_output=True,
        )
        self.assertEqual(result.returncode == 0, success, result.stdout + result.stderr)
        return result

    def assert_clean(self):
        self.assertFalse((self.home / "wdt-backups").exists())
        self.assertFalse(list(self.home.glob(".wdt-rollback.*")))

    def test_success(self):
        self.deploy()
        self.assertIn("0.0.1", (self.live / "style.css").read_text())
        self.assert_clean()

    def test_preflight(self):
        self.deploy(preflight=True)
        self.assertIn("1.0.0", (self.live / "style.css").read_text())
        self.assert_clean()

    def test_failed_health_check_restores_directory(self):
        self.mock("curl", "echo '{}'")
        self.deploy(success=False)
        self.assertIn("1.0.0", (self.live / "style.css").read_text())
        self.assert_clean()

    def test_failed_install_restores_directory(self):
        self.mock("mv", 'if [ "$1" = release ]; then exit 1; fi; exec /bin/mv "$@"')
        self.deploy(success=False)
        self.assertIn("1.0.0", (self.live / "style.css").read_text())
        self.assert_clean()

    def test_failed_restore_preserves_previous_theme(self):
        self.mock("curl", "exit 1")
        self.mock("mv", 'case "$1" in */.wdt-rollback.*/wdt) exit 1;; esac; exec /bin/mv "$@"')
        self.deploy(success=False)
        saved, = self.home.glob(".wdt-rollback.*/wdt/style.css")
        self.assertIn("1.0.0", saved.read_text())

    def make_zip(self, version="0.0.1", extra=None):
        with ZipFile(self.home / "wdt-0.0.1.zip", "w") as archive:
            archive.write(self.work, "wdt/")
            archive.writestr("wdt/style.css", f"Theme Name: WDT\nVersion: {version}\n")
            if extra:
                archive.writestr(extra, "unexpected")

    def test_release(self):
        self.make_zip()
        unpack("v0.0.1", self.home)
        self.assertTrue((self.home / "wdt/style.css").is_file())

    def test_wrong_version(self):
        self.make_zip("0.0.2")
        with self.assertRaises(ValueError):
            unpack("v0.0.1", self.home)

    def test_reject_unexpected_files(self):
        for name in ["wdt/.github/scripts/deploy.sh", "wdt/inc/../../outside"]:
            self.make_zip(extra=name)
            with self.assertRaises(ValueError):
                unpack("v0.0.1", self.home)
