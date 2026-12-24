#!/bin/bash
# Creates the testing database the tests run against, with the same schema as
# tw2-stats; the tests run the migrations on it. Runs after init.sh when the
# database volume is empty; run it again to start over, or on a volume created
# before this script:
#   sail exec -u postgres db bash /docker-entrypoint-initdb.d/testing.sh
set -euo pipefail

psql -v ON_ERROR_STOP=1 -U "${POSTGRES_USER:-postgres}" <<'SQL'
DROP DATABASE IF EXISTS testing WITH (FORCE);
CREATE DATABASE testing OWNER api;
SQL

# The app connects as api, which owns these tables so the tests can add rows
# and worlds' partitions
psql -v ON_ERROR_STOP=1 -U "${POSTGRES_USER:-postgres}" -d testing <<'SQL'
SET ROLE api;
\i /initdb/schema.sql
SQL
