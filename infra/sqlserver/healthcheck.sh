#!/bin/bash
set -euo pipefail
export SQLCMDPASSWORD="$(cat /run/secrets/sa_password)"
client=/opt/mssql-tools18/bin/sqlcmd
if [ ! -x "$client" ]; then
	client=/opt/mssql-tools/bin/sqlcmd
fi

# A login to master can succeed before the existing warehouse databases finish recovery.
# Empty volumes have no warehouse databases yet, which are created by db-init.
exec "$client" -S localhost -U sa -C -b -l 3 -t 3 -Q "
SET NOCOUNT ON;
EXEC(N'USE [tempdb]; SELECT TOP (1) 1 FROM sys.tables;');
IF DB_ID(N'warehouse_db') IS NOT NULL
    EXEC(N'USE [warehouse_db]; SELECT TOP (1) 1 FROM sys.extended_properties;');
IF DB_ID(N'warehouse_test') IS NOT NULL
    EXEC(N'USE [warehouse_test]; SELECT TOP (1) 1 FROM sys.extended_properties;');
" >/dev/null
