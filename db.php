<?php
class DB {
    private static array $connections = [];

    public static function pdo(string $dbname = 'postgres'): PDO {
        if (!isset(self::$connections[$dbname])) {
            $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', PG_HOST, PG_PORT, $dbname);
            self::$connections[$dbname] = new PDO($dsn, PG_USER, PG_PASSWORD, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        }
        return self::$connections[$dbname];
    }

    public static function query(string $sql, array $params = [], string $db = 'postgres'): array {
        $stmt = self::pdo($db)->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function execute(string $sql, array $params = [], string $db = 'postgres'): int {
        $stmt = self::pdo($db)->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    public static function queryRaw(string $sql, string $db = 'postgres'): array {
        return self::pdo($db)->query($sql)->fetchAll();
    }

    public static function qi(string $ident): string {
        return '"' . str_replace('"', '""', $ident) . '"';
    }

    // ── Schema Introspection ──────────────────────────────────────────────────

    public static function getDatabases(): array {
        return self::query(
            "SELECT d.datname,
                    pg_catalog.pg_get_userbyid(d.datdba) AS owner,
                    pg_catalog.pg_encoding_to_char(d.encoding) AS encoding,
                    pg_catalog.pg_size_pretty(pg_catalog.pg_database_size(d.datname)) AS size
             FROM pg_catalog.pg_database d
             WHERE d.datistemplate = false
             ORDER BY d.datname"
        );
    }

    public static function getSchemas(string $db): array {
        return self::query(
            "SELECT schema_name FROM information_schema.schemata
             WHERE schema_name NOT IN ('pg_toast','pg_catalog','information_schema')
               AND schema_name NOT LIKE 'pg_temp%'
               AND schema_name NOT LIKE 'pg_toast_temp%'
             ORDER BY schema_name",
            [], $db
        );
    }

    public static function getTables(string $db, string $schema = 'public'): array {
        return self::query(
            "SELECT t.table_name, t.table_type,
                    COALESCE((SELECT c.reltuples::bigint FROM pg_class c
                     JOIN pg_namespace n ON n.oid = c.relnamespace
                     WHERE c.relname = t.table_name AND n.nspname = t.table_schema
                     AND c.relkind = 'r'), -1) AS est_rows
             FROM information_schema.tables t
             WHERE t.table_schema = ?
             ORDER BY t.table_type, t.table_name",
            [$schema], $db
        );
    }

    public static function getSequences(string $db, string $schema = 'public'): array {
        return self::query(
            "SELECT sequence_name, data_type, start_value, minimum_value, maximum_value, increment
             FROM information_schema.sequences WHERE sequence_schema = ? ORDER BY sequence_name",
            [$schema], $db
        );
    }

    public static function getFunctions(string $db, string $schema = 'public'): array {
        return self::query(
            "SELECT routine_name, routine_type, data_type
             FROM information_schema.routines
             WHERE routine_schema = ? ORDER BY routine_type, routine_name",
            [$schema], $db
        );
    }

    public static function getColumns(string $db, string $schema, string $table): array {
        return self::query(
            "SELECT c.column_name, c.data_type, c.udt_name,
                    c.character_maximum_length, c.numeric_precision, c.numeric_scale,
                    c.is_nullable, c.column_default,
                    (SELECT string_agg(tc.constraint_type, ', ' ORDER BY tc.constraint_type)
                     FROM information_schema.key_column_usage kcu
                     JOIN information_schema.table_constraints tc
                       ON tc.constraint_name = kcu.constraint_name
                       AND tc.table_schema = kcu.table_schema
                     WHERE kcu.table_schema = c.table_schema
                       AND kcu.table_name  = c.table_name
                       AND kcu.column_name = c.column_name) AS constraints
             FROM information_schema.columns c
             WHERE c.table_schema = ? AND c.table_name = ?
             ORDER BY c.ordinal_position",
            [$schema, $table], $db
        );
    }

    public static function getIndexes(string $db, string $schema, string $table): array {
        return self::query(
            "SELECT pi.indexname, pi.indexdef,
                    COALESCE(idx.indisunique, false)  AS indisunique,
                    COALESCE(idx.indisprimary, false) AS indisprimary
             FROM pg_indexes pi
             LEFT JOIN pg_class pc ON pc.relname = pi.indexname
             LEFT JOIN pg_index  idx ON idx.indexrelid = pc.oid
             WHERE pi.schemaname = ? AND pi.tablename = ?
             ORDER BY pi.indexname",
            [$schema, $table], $db
        );
    }

    public static function getConstraints(string $db, string $schema, string $table): array {
        return self::query(
            "SELECT tc.constraint_name, tc.constraint_type,
                    string_agg(DISTINCT kcu.column_name, ', ' ORDER BY kcu.column_name) AS columns,
                    MAX(ccu.table_name)  AS ref_table,
                    string_agg(DISTINCT ccu.column_name, ', ') AS ref_columns,
                    MAX(rc.update_rule) AS update_rule,
                    MAX(rc.delete_rule) AS delete_rule
             FROM information_schema.table_constraints tc
             LEFT JOIN information_schema.key_column_usage kcu
               ON kcu.constraint_name = tc.constraint_name AND kcu.table_schema = tc.table_schema
             LEFT JOIN information_schema.constraint_column_usage ccu
               ON ccu.constraint_name = tc.constraint_name AND ccu.table_schema = tc.table_schema
             LEFT JOIN information_schema.referential_constraints rc
               ON rc.constraint_name = tc.constraint_name
             WHERE tc.table_schema = ? AND tc.table_name = ?
             GROUP BY tc.constraint_name, tc.constraint_type
             ORDER BY tc.constraint_type, tc.constraint_name",
            [$schema, $table], $db
        );
    }

    public static function getPrimaryKey(string $db, string $schema, string $table): ?string {
        $r = self::query(
            "SELECT kcu.column_name
             FROM information_schema.table_constraints tc
             JOIN information_schema.key_column_usage kcu
               ON kcu.constraint_name = tc.constraint_name AND kcu.table_schema = tc.table_schema
             WHERE tc.table_schema = ? AND tc.table_name = ? AND tc.constraint_type = 'PRIMARY KEY'
             ORDER BY kcu.ordinal_position LIMIT 1",
            [$schema, $table], $db
        );
        return $r[0]['column_name'] ?? null;
    }

    public static function getTableData(
        string $db, string $schema, string $table,
        int $page = 1, int $perPage = 25,
        string $sort = '', string $dir = 'ASC',
        string $search = '', string $searchCol = ''
    ): array {
        $offset  = ($page - 1) * $perPage;
        $qTable  = self::qi($schema) . '.' . self::qi($table);
        $where   = '';
        $params  = [];

        if ($search !== '' && $searchCol !== '') {
            $where    = 'WHERE ' . self::qi($searchCol) . '::text ILIKE ?';
            $params[] = '%' . $search . '%';
        }

        $orderBy = '';
        if ($sort !== '') {
            $dir     = strtoupper($dir) === 'DESC' ? 'DESC' : 'ASC';
            $orderBy = 'ORDER BY ' . self::qi($sort) . ' ' . $dir;
        }

        $pdo = self::pdo($db);

        $cStmt = $pdo->prepare("SELECT COUNT(*) FROM $qTable $where");
        $cStmt->execute($params);
        $total = (int)$cStmt->fetchColumn();

        $dStmt = $pdo->prepare("SELECT * FROM $qTable $where $orderBy LIMIT $perPage OFFSET $offset");
        $dStmt->execute($params);
        $rows = $dStmt->fetchAll();

        return ['rows' => $rows, 'total' => $total];
    }

    public static function getServerInfo(): array {
        $version   = self::query("SELECT version()")[0]['version'] ?? '';
        $uptime    = self::query("SELECT date_trunc('second', now() - pg_postmaster_start_time()) AS u")[0]['u'] ?? '';
        $connCount = self::query("SELECT count(*) AS c FROM pg_stat_activity")[0]['c'] ?? 0;
        $dbCount   = self::query("SELECT count(*) AS c FROM pg_database WHERE datistemplate=false")[0]['c'] ?? 0;
        $dataDir   = self::query("SHOW data_directory")[0]['data_directory'] ?? '';
        return compact('version', 'uptime', 'connCount', 'dbCount', 'dataDir');
    }

    public static function getActiveConnections(): array {
        return self::query(
            "SELECT pid, usename, datname, application_name, client_addr, state,
                    wait_event_type, wait_event,
                    date_trunc('second', now() - query_start) AS duration,
                    left(query, 100) AS query_preview
             FROM pg_stat_activity
             WHERE pid <> pg_backend_pid()
             ORDER BY query_start DESC NULLS LAST"
        );
    }

    public static function getUsers(): array {
        return self::query(
            "SELECT rolname, rolsuper, rolcreatedb, rolcreaterole,
                    rolcanlogin, rolconnlimit,
                    rolvaliduntil::text AS rolvaliduntil
             FROM pg_catalog.pg_roles
             ORDER BY rolname"
        );
    }

    public static function getServerConfig(): array {
        return self::query(
            "SELECT name, setting, unit, category, short_desc, context, vartype, source,
                    enumvals, min_val, max_val, boot_val, reset_val
             FROM pg_settings
             ORDER BY category, name"
        );
    }
}
