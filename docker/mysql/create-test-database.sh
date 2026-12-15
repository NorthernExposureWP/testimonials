#!/bin/bash

set -euo pipefail

: "${MYSQL_ROOT_PASSWORD:?MYSQL_ROOT_PASSWORD must be set}"
: "${MYSQL_TEST_PASSWORD:?MYSQL_TEST_PASSWORD must be set}"

if [[ ! "$MYSQL_TEST_PASSWORD" =~ ^[A-Za-z0-9_-]{32,}$ ]]; then
	printf 'MYSQL_TEST_PASSWORD must contain at least 32 characters using only A-Z, a-z, 0-9, underscore, and hyphen.\n' >&2
	exit 1
fi

if [[ "${MYSQL_TEST_DATABASE:-}" != "wordpress_test" ]]; then
	printf 'MYSQL_TEST_DATABASE must be wordpress_test.\n' >&2
	exit 1
fi

if [[ "${MYSQL_TEST_USER:-}" != "wordpress_test" ]]; then
	printf 'MYSQL_TEST_USER must be wordpress_test.\n' >&2
	exit 1
fi

MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql \
	--protocol=TCP \
	--host=127.0.0.1 \
	--user=root <<SQL
CREATE DATABASE IF NOT EXISTS \`wordpress_test\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'wordpress_test'@'%' IDENTIFIED BY '${MYSQL_TEST_PASSWORD}';
ALTER USER 'wordpress_test'@'%' IDENTIFIED BY '${MYSQL_TEST_PASSWORD}';
REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'wordpress_test'@'%';
GRANT ALL PRIVILEGES ON \`wordpress_test\`.* TO 'wordpress_test'@'%';
FLUSH PRIVILEGES;
SQL
