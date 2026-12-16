"""Stamp a staged WDT theme and generate a changelog from main's first-parent history."""

import re
import subprocess
import sys
from pathlib import Path

INITIAL_VERSION = (0, 0, 1)
THEME_PATHS = ("functions.php", "index.php", "style.css", "screenshot.png", "inc", "languages/*.po")


# Numeric prerelease identifiers reject leading zeroes. Build metadata allows them.
NUMBER = r"(?:0|[1-9][0-9]*)"
PRERELEASE = rf"(?:{NUMBER}|[0-9]*[A-Za-z-][A-Za-z0-9-]*)"
SEMVER = re.compile(
    rf"{NUMBER}\.{NUMBER}\.{NUMBER}"
    rf"(?:-{PRERELEASE}(?:\.{PRERELEASE})*)?"
    r"(?:\+[A-Za-z0-9-]+(?:\.[A-Za-z0-9-]+)*)?"
)
HEADER = re.compile(r"^[ \t]*Version:[ \t]*(.*)$", re.MULTILINE | re.IGNORECASE)


def stamp_version(stylesheet, number):
    headers = HEADER.findall(stylesheet)
    if len(headers) != 1:
        raise SystemExit("Expected one Version header in style.css")
    for source, value in (("style.css", headers[0].strip()), ("generated release", number)):
        if not SEMVER.fullmatch(value):
            raise SystemExit(f"Invalid SemVer in {source}: {value!r}. Expected MAJOR.MINOR.PATCH, e.g. 1.2.3.")
    return HEADER.sub(f"Version: {number}", stylesheet)


def bump(version, subject, body):
    major, minor, patch = version
    kind = re.match(r"^(\w+)(?:\([^)]+\))?(!)?:\s+", subject)
    if (kind and kind[2]) or re.search(r"^BREAKING[ -]CHANGE:", body, re.MULTILINE):
        return major + 1, 0, 0
    if kind and kind[1] == "feat":
        return major, minor + 1, 0
    return major, minor, patch + 1


def build(release, changelog):
    if release.resolve() == Path.cwd():
        raise SystemExit("Use a staged theme directory, not the checkout.")
    if subprocess.check_output(["git", "rev-parse", "--is-shallow-repository"], text=True).strip() == "true":
        raise SystemExit("Full Git history is required for theme versioning.")
    # The commit introducing automation includes the initial version header.
    bases = subprocess.check_output([
        "git", "log", "--first-parent", "--reverse", "--diff-filter=A", "--format=%H",
        "--", ".github/scripts/version.py",
    ], text=True).splitlines()
    base = bases[0] if bases else "HEAD"  # Local preview before the first commit.
    history = subprocess.check_output([
        "git", "log", "--first-parent", "--reverse", "-z", "--format=%H%x00%cs%x00%s%x00%b",
        f"{base}..HEAD", "--", *THEME_PATHS,
    ]).decode("utf-8", errors="replace")

    version = INITIAL_VERSION
    number = ".".join(map(str, version))
    entries = [f"## {number}\n\n- Initial development version of the headless WDT theme."]
    fields = history.split("\0")[:-1]
    for offset in range(0, len(fields), 4):
        sha, date, subject, body = fields[offset:offset + 4]
        version = bump(version, subject, body)
        # Keep commit messages as plain text in the Markdown summary.
        title = re.sub(r"([\\`*_{}\[\]<>|])", r"\\\1", subject)
        number = ".".join(map(str, version))
        entries.append(f"## {number} ({date})\n\n- {title} ({sha[:7]})")

    css = release / "style.css"
    css.write_text(stamp_version(css.read_text(), number))
    changelog.write_text("# WDT changelog\n\n" + "\n\n".join(reversed(entries)) + "\n")
    print(f"# WDT theme build\n\n{entries[-1]}")


if __name__ == "__main__":
    build(Path(sys.argv[1]), Path(sys.argv[2]))
