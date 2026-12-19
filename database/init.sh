#!/bin/sh
set -eu
# The MySQL image runs this only when initializing an empty data volume.
load_sql() {
    MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql --protocol=socket -uroot --default-character-set=utf8mb4 "$MYSQL_DATABASE" < "$1"
}
load_sql /seed/schema.sql
if [ -f /seed/generated/game-data.sql ]; then
    load_sql /seed/generated/game-data.sql
fi
