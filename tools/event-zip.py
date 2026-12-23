"""Package only upload files for cPanel, keeping SQL and admin credentials offline."""
from pathlib import Path
from zipfile import ZipFile, ZipInfo, ZIP_DEFLATED
import re
import sys

suffix = sys.argv[1] if len(sys.argv)>1 else ''
if suffix and not re.fullmatch(r'[A-Za-z0-9_-]+', suffix):
    raise SystemExit('Invalid package suffix')
output=Path(__file__).resolve().parents[1]/'dist'/('event-v2'+('-'+suffix if suffix else ''))
base=output/'upload'
archive=output/'yalda-event.zip'
for f in ['yalda-private/config/local.php','public_html/event/.htaccess','public_html/event/index.php',
          'public_html/event/admin/login.php','public_html/event/api/clock.php','public_html/event/assets/js/waiting.js']:
    if not (base/f).is_file():
        raise SystemExit(f'Missing {f}')
with ZipFile(archive,'x') as z:
    for p in sorted(base.rglob('*')):
        if not p.is_file():
            continue
        path=p.relative_to(base).as_posix()
        if not path.startswith(('public_html/event/','yalda-private/')) or p.is_symlink() or p.suffix in ['.sql','.key','.env']:
            raise SystemExit(f'Unexpected file {path}')
        entry=ZipInfo.from_file(p,path)
        entry.create_system=3
        entry.external_attr=(0o100600 if path=='yalda-private/config/local.php' else 0o100644)<<16
        z.writestr(entry,p.read_bytes(),compress_type=ZIP_DEFLATED)
print(archive)
