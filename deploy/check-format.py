#!/usr/bin/env python3
"""Apply formatters to temporary copies. Only lines touched since base are gated."""
import difflib
import os
from pathlib import Path
import re
import subprocess
import sys
import tempfile


def git(*args):
    return subprocess.check_output(["git", *args])


def affected(before, after):
    """Indices in after, including the boundary of deleted text."""
    for tag, _, _, start, end in difflib.SequenceMatcher(
        None, before.splitlines(True), after.splitlines(True), autojunk=False
    ).get_opcodes():
        if tag != "equal":
            yield from range(start, max(start + 1, end))


def check(path, original, source, tmp):
    copy = tmp / path.name
    copy.write_bytes(source)
    if path.suffix == ".php":
        command = ["backend/vendor/bin/pint", "--preset=psr12", "--no-interaction"]
    else:
        command = ["node_modules/.bin/prettier", "--single-quote", "--print-width", "100",
                   "--trailing-comma", "es5", "--write"]
    subprocess.run([*command, str(copy)], check=True, stdout=subprocess.DEVNULL)
    formatted = copy.read_bytes()
    if formatted == source:
        return True
    # Intersect formatter edits and author edits in the same (current) coordinates.
    bad = set(affected(formatted, source))
    changed = set(affected(original, source))
    lines = sorted(bad & changed)
    if original and not lines:
        return True
    print(f"{path}: format with {command[0]} (line {(lines or [0])[0]+1})")
    return False


def main():
    base = sys.argv[1]
    if not re.fullmatch(r"[0-9a-f]{40}", base):
        sys.exit("Expected a full comparison commit")
    paths = git("diff", "--name-only", "-z", "--no-renames", "--diff-filter=AM",
                base, "HEAD", "--").split(b"\0")
    ok = True
    with tempfile.TemporaryDirectory() as name:
        for raw in filter(None, paths):
            path = Path(os.fsdecode(raw))
            if path.suffix not in {".js", ".jsx", ".mjs", ".cjs", ".php"}:
                continue
            if path.name.endswith(".blade.php") or path.is_symlink():
                continue
            old = git("show", f"{base}:{path}") if git("ls-tree", base, "--", str(path)) else b""
            ok &= check(path, old, path.read_bytes(), Path(name))
    sys.exit(0 if ok else 1)


if __name__ == "__main__":
    main()
