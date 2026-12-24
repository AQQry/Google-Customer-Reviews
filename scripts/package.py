#!/usr/bin/env python3
"""Build a reproducible installation ZIP. Pass a release tag to enforce its version."""
import argparse
import hashlib
import pathlib
import re
import zipfile

ROOT = pathlib.Path(__file__).resolve().parents[1]
SLUG = 'tp-google-customer-reviews'
FILES = [
    f'{SLUG}.php', 'README.md', 'readme.txt', 'CHANGELOG.md',
    'uninstall.php', 'includes/settings.php', 'includes/delivery.php', 'includes/updates.php', 'includes/consent.php', 'includes/admin.php', 'includes/diagnostics.php',
    'assets/js/tp-gcr.js', 'assets/css/admin.css',
    f'languages/{SLUG}-en_US.po', f'languages/{SLUG}-en_US.mo',
    f'languages/{SLUG}-pl_PL.po', f'languages/{SLUG}-pl_PL.mo',
]


def build(output, tag):
    source = (ROOT / FILES[0]).read_text(encoding='utf-8')
    match = re.search(r'^ \* Version: (\d+\.\d+\.\d+)$', source, re.MULTILINE)
    if not match or f"define( 'TP_GCR_VERSION', '{match[1]}' );" not in source:
        raise SystemExit('Missing or inconsistent plugin version')
    version = match[1]
    if tag is not None and tag != f'v{version}':
        raise SystemExit(f'Expected v{version}, got {tag}')
    output.mkdir(parents=True, exist_ok=True)
    package = output / f'{SLUG}-{version}.zip'
    with zipfile.ZipFile(package, 'w') as archive:
        for name in FILES:
            entry = zipfile.ZipInfo(f'{SLUG}/{name}')
            entry.create_system = 3
            entry.external_attr = 0o100644 << 16
            archive.writestr(entry, (ROOT / name).read_bytes(), zipfile.ZIP_DEFLATED)
    with zipfile.ZipFile(package) as archive:
        if archive.testzip() or len(archive.namelist()) != len(FILES):
            raise SystemExit('Invalid installation ZIP')
    digest = hashlib.sha256(package.read_bytes()).hexdigest()
    package.with_suffix('.zip.sha256').write_text(f'{digest}  {package.name}\n', encoding='ascii')
    print(package)


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--tag')
    parser.add_argument('--output', type=pathlib.Path, default=ROOT / 'dist')
    args = parser.parse_args()
    build(args.output, args.tag)
