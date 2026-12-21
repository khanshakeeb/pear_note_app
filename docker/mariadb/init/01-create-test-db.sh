#!/bin/bash
# Runs once on first start: creates the test database and gives our app user access.
mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" -e "
  CREATE DATABASE IF NOT EXISTS \`${MARIADB_DATABASE}_test\`;
  GRANT ALL ON \`${MARIADB_DATABASE}_test\`.* TO '${MARIADB_USER}'@'%';"
