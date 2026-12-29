"""Serve a cPanel ZIP in an isolated Apache container using the local test database."""
import io
import os
from pathlib import Path
import subprocess
import sys
import tarfile
import zipfile

root=Path(__file__).resolve().parents[1]
package=Path(sys.argv[1])
database=os.getenv('MINA_TEST_DB','mina_ui_check')
if database not in ('mina_ui_check','mina_archive_check'):
    raise SystemExit('Use a disposable test database')
config=dict(s.split('=',1) for s in (root/'.env.v2').read_text().splitlines() if '=' in s)
os.environ['YALDA_DB_PASSWORD']=config['YALDA_MYSQL_PASSWORD']
def run(*args,body=None):
    subprocess.run(['docker',*args],input=body,check=True)

if '--init' in sys.argv:
    sql=f'CREATE DATABASE {database} DEFAULT CHARACTER SET utf8mb4; USE {database};\n'.encode()
    sql+=(package/'install.sql').read_bytes()+f"\nGRANT ALL PRIVILEGES ON {database}.* TO 'yalda'@'%';".encode()
    run('exec','-i','yalda-v2-db-1','sh','-c','MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot',body=sql)

stream=io.BytesIO()
with zipfile.ZipFile(package/'yalda-event.zip') as archive, tarfile.open(fileobj=stream,mode='w') as bundle:
    for file in archive.infolist():
        if '..' in file.filename.split('/') or not file.filename.startswith(('public_html/event/','yalda-private/')):
            raise ValueError('Invalid ZIP layout')
        entry=tarfile.TarInfo('contest/'+file.filename)
        entry.size=file.file_size
        entry.mode=file.external_attr>>16 & 0o777
        entry.uid=entry.gid=33
        bundle.addfile(entry,io.BytesIO(archive.read(file)))
run('run','-d','--rm','--name','mina-test','--network','yalda-v2_default','-p','127.0.0.1:18084:80',
    '-v',f'{root}/tests/subdomain.conf:/etc/apache2/sites-enabled/000-default.conf:ro',
    '-e',f'YALDA_DB_DSN=mysql:host=db;dbname={database};charset=utf8mb4','-e','YALDA_DB_USER=yalda',
    '-e','YALDA_DB_PASSWORD','yalda-v2-app','sh','-c','a2disconf yalda-admin && exec apache2-foreground')
run('exec','-i','mina-test','tar','-xpf','-','-C','/srv',body=stream.getvalue())
run('exec','mina-test','install','-m','600','-o','www-data','/dev/null','/srv/contest/yalda-private/extra-events.log')
