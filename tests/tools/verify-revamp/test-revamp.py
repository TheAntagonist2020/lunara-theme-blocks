"""Run the local LUNARA checkouts together in disposable WordPress databases.

Run from the theme checkout: python tests/tools/verify-revamp/test-revamp.py
Requires Git, Python 3.11+ and PHP with pdo_sqlite, sqlite3 and mbstring.
"""
import hashlib
import os
from pathlib import Path
import shutil
import subprocess
import tempfile
import urllib.request
import zipfile

HERE = Path(__file__).resolve().parent
ROOT = HERE.parents[3]  # Workspace containing the sibling Lunara repositories.
CACHE = Path(os.getenv("LOCALAPPDATA") or Path.home() / ".cache") / "LunaraFilm" / "verification"
PHP = os.getenv("LUNARA_TEST_PHP") or shutil.which("php") or str(ROOT / ".local" / "php83" / "php.exe")
PACKAGES = {
    "wordpress.zip": ("https://downloads.wordpress.org/release/wordpress-7.1.5.zip", "cd44160a3fcce179fe170331132fcfc05e84e2f9284e2aad38df2aea6edaeab1"),
    "sqlite.zip": ("https://downloads.wordpress.org/plugin/sqlite-database-integration.3.1.3.zip", "f6ce35e8419d0b9326221a907627d905e25c2a5ba2afc86492811f14c851efe0"),
}


def package(name):
    url, checksum = PACKAGES[name]
    target = CACHE / name
    if not target.exists():
        urllib.request.urlretrieve(url, target)
    if hashlib.sha256(target.read_bytes()).hexdigest() != checksum:
        raise RuntimeError(f"Checksum failed for {target}")
    return zipfile.ZipFile(target)


def copy_runtime(repo, target):
    # Include working-tree edits. Exclude developer tools and private/untracked files.
    src = ROOT / repo
    paths = subprocess.check_output(["git", "-C", src, "ls-files", "-z"]).decode().split("\0")
    for rel in filter(None, paths):
        parts = Path(rel).parts
        if (parts[0] in {"assets", "inc", "includes", "openapi", "parts", "patterns", "templates"}
                or (len(parts) == 1 and Path(rel).suffix in {".php", ".css", ".json"} and not rel.startswith("package"))):
            dest = target / rel
            dest.parent.mkdir(parents=True, exist_ok=True)
            shutil.copyfile(src / rel, dest)


def main():
    CACHE.mkdir(parents=True, exist_ok=True)
    with tempfile.TemporaryDirectory(prefix="wp-revamp-", dir=CACHE) as tmp:
        root = Path(tmp)
        with package("wordpress.zip") as archive:
            archive.extractall(root)
        wp = root / "wordpress"
        content = wp / "wp-content"
        plugins = content / "plugins"
        with package("sqlite.zip") as archive:
            archive.extractall(plugins)
        shutil.copyfile(plugins / "sqlite-database-integration" / "db.copy", content / "db.php")
        copy_runtime("lunara-theme-blocks", content / "themes" / "lunara-theme-blocks")
        copy_runtime("lunara-plugin-core", plugins / "lunara-core")
        copy_runtime("lunara-plugin-journal-foundation", plugins / "lunara-journal")
        # Exercise the deployed pre-unification Dispatch, including folder names
        # that cause WordPress to load it on either side of Journal.
        legacy = root / "dispatch.zip"
        subprocess.run(["git", "-C", ROOT / "lunara-plugin-dispatch", "archive", "--format=zip",
                        "-o", legacy, "2b05f53e80e7aab70308669497a622dbfd503e80"], check=True)
        with zipfile.ZipFile(legacy) as archive:
            for name in ("aaa-dispatch", "zzz-dispatch"):
                archive.extractall(plugins / name)
        # The separate Foundation 1.6 and Dispatch 3.5 drafts are still in review.
        for repo, folder, sha in (
            ("lunara-plugin-journal-foundation", "separate-foundation", "708be8483a413ecc5e457c0be49c6e6032e4a892"),
            ("lunara-plugin-dispatch", "separate-dispatch", "6795423659b573fbeda4e6b8ed6c18238581e2e1"),
        ):
            archive_path = root / (folder + ".zip")
            subprocess.run(["git", "-C", ROOT / repo, "archive", "--format=zip", "-o", archive_path, sha], check=True)
            with zipfile.ZipFile(archive_path) as archive:
                archive.extractall(plugins / folder)
        shutil.copyfile(HERE / "local-config.php", wp / "wp-config.php")
        mu = content / "mu-plugins"
        mu.mkdir(exist_ok=True)
        (mu / "offline.php").write_text("""<?php
add_filter( 'pre_http_request', static function() { return new WP_Error('offline', 'Local test'); } );
add_filter( 'pre_wp_mail', '__return_true' );
""", encoding="utf-8")
        for case in ("combined", "standalone-first", "journal-first", "separate-drafts"):
            stages = ["install", "activate", "verify"]
            if case in ("standalone-first", "journal-first"):
                stages += ["deactivate-legacy", "verify-handoff"]
            for stage in stages:
                subprocess.run([PHP, str(HERE / "revamp-smoke.php"), str(wp), case, stage], check=True)


if __name__ == "__main__":
    main()
