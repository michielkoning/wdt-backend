import os
import subprocess
import tarfile
import tempfile
import unittest
from pathlib import Path


class BackupTests(unittest.TestCase):
    def setUp(self):
        tmp = tempfile.TemporaryDirectory()
        self.addCleanup(tmp.cleanup)
        self.home = Path(tmp.name).resolve()
        self.root = self.home / "wdt-backups"
        self.root.mkdir()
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
        self.mock("date", "echo 2026-12-16_06-00-00Z")
        self.archive = self.root / "wdt-1.0.0_2026-12-16_06-00-00Z.tar.gz"
        self.previous = []
        for i, version in enumerate(["9.0.0", "0.0.1", "1.0.0", "1.0.0", "0.0.2"]):
            file = self.root / f"wdt-{version}_2026-12-15_00-00-0{i}Z.tar.gz"
            file.touch()
            self.previous.append(file)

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

    def test_outgoing_version_and_retention(self):
        other = self.root / "unrelated.tar.gz"
        other.touch()
        self.assertNotIn("::warning::", self.deploy().stderr)
        with tarfile.open(self.archive, "r:gz") as archive:
            self.assertIn(b"Version: 1.0.0", archive.extractfile("wdt/style.css").read())
        self.assertIn("0.0.1", (self.live / "style.css").read_text())
        self.assertEqual(set(self.root.iterdir()), {other, self.archive, *self.previous[1:]})

    def test_preflight(self):
        self.deploy(preflight=True)
        self.assertEqual(set(self.root.iterdir()), set(self.previous))

    def test_failed_health_check_restores_directory(self):
        self.mock("curl", "echo '{}'")
        self.deploy(success=False)
        self.assertIn("1.0.0", (self.live / "style.css").read_text())
        self.assertEqual(set(self.root.glob("*.tar.gz")), set(self.previous))

    def test_failed_archive_verification_preserves_source(self):
        self.mock("diff", "exit 1")
        self.assertIn("::warning::", self.deploy().stderr)
        self.assertTrue((self.root / "2026-12-16_06-00-00Z/wdt/style.css").exists())
        self.assertEqual(set(self.root.glob("*.tar.gz")), set(self.previous))

    def test_timestamp_collision(self):
        self.archive.write_bytes(b"original")
        self.deploy(success=False)
        self.assertEqual(self.archive.read_bytes(), b"original")
        self.assertIn("1.0.0", (self.live / "style.css").read_text())
