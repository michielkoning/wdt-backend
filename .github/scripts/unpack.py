"""Validate the selected release before staging it for the shared SSH transfer."""

import re
import stat
import sys
from pathlib import Path
from zipfile import ZipFile

from version import HEADER, SEMVER


def unpack(tag, root):
    version = tag.removeprefix("v")
    if not tag.startswith("v") or not SEMVER.fullmatch(version):
        raise ValueError("Invalid WDT release tag")
    with ZipFile(root / f"wdt-{version}.zip") as archive:
        # Only the current main checkout may provide the deployment script.
        names = set()
        for entry in archive.infolist():
            name = entry.filename
            if (not re.fullmatch(r"wdt/(?:functions\.php|index\.php|style\.css|screenshot\.png|(?:inc|languages)/[\w./-]*)?", name)
                    or ".." in name.split("/") or name in names
                    or stat.S_ISLNK(entry.external_attr >> 16)):
                raise ValueError(f"Unexpected release entry: {name}")
            names.add(name)
        css = archive.read("wdt/style.css").decode()
        if HEADER.findall(css) != [version] or not re.search(r"^Theme Name:\s+WDT\b", css, re.M):
            raise ValueError("Theme or version does not match the selected release")
        (root / "wdt").mkdir()
        archive.extractall(root)


if __name__ == "__main__":
    unpack(sys.argv[1], Path(sys.argv[2]))
