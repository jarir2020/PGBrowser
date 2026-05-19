<?php
ob_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/vendor/autoload.php';

// ── POST Actions ──────────────────────────────────────────────────────────────

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'login') {
        $u = trim($_POST['username'] ?? '');
        $p = trim($_POST['password'] ?? '');
        if (doLogin($u, $p)) {
            redirect(url('dashboard'));
        }
        flash('Invalid credentials.', 'error');
        redirect(url('login'));
    }

    if ($action === 'logout') {
        doLogout();
        redirect(url('login'));
    }

    requireAuth();
    $db = $_POST['db'] ?? currentDb();

    // ── Database ops ──────────────────────────────────────────────────────────
    if ($action === 'create_db') {
        $dbname = trim($_POST['dbname'] ?? '');
        if ($dbname && preg_match('/^[a-zA-Z_][a-zA-Z0-9_\-]*$/', $dbname)) {
            try {
                DB::pdo('postgres')->exec('CREATE DATABASE ' . DB::qi($dbname));
                flash("Database '{$dbname}' created.");
            } catch (Exception $e) {
                flash($e->getMessage(), 'error');
            }
        } else {
            flash('Invalid database name.', 'error');
        }
        redirect(url('databases'));
    }

    if ($action === 'bulk_drop_db') {
        $names     = array_filter(array_map('trim', (array)($_POST['names'] ?? [])));
        $protected = ['postgres', 'template0', 'template1'];
        $dropped = $errors = 0;
        $pdo = DB::pdo('postgres');
        foreach ($names as $name) {
            if (in_array($name, $protected)) continue;
            try {
                $pdo->exec("SELECT pg_terminate_backend(pid) FROM pg_stat_activity WHERE datname = " . $pdo->quote($name));
                $pdo->exec('DROP DATABASE IF EXISTS ' . DB::qi($name));
                $dropped++;
            } catch (Exception $e) { $errors++; }
        }
        flash("Dropped {$dropped} database(s)." . ($errors ? " {$errors} failed." : ''));
        redirect(url('databases'));
    }

    if ($action === 'drop_db') {
        $dbname = trim($_POST['dbname'] ?? '');
        if ($dbname && !in_array($dbname, ['postgres', 'template0', 'template1'])) {
            try {
                $pdo = DB::pdo('postgres');
                $pdo->exec("SELECT pg_terminate_backend(pid) FROM pg_stat_activity WHERE datname = " . $pdo->quote($dbname));
                $pdo->exec('DROP DATABASE IF EXISTS ' . DB::qi($dbname));
                flash("Database '{$dbname}' dropped.");
            } catch (Exception $e) {
                flash($e->getMessage(), 'error');
            }
        } else {
            flash('Cannot drop system database.', 'error');
        }
        redirect(url('databases'));
    }

    // ── Table ops ─────────────────────────────────────────────────────────────
    if ($action === 'create_table') {
        $schema    = $_POST['schema']    ?? 'public';
        $tablename = trim($_POST['tablename'] ?? '');
        $colNames  = $_POST['col_name']  ?? [];
        $colTypes  = $_POST['col_type']  ?? [];
        $colDflts  = $_POST['col_default'] ?? [];
        $colNoNull = $_POST['col_notnull'] ?? [];
        $colPk     = $_POST['col_pk']    ?? [];

        if ($tablename && preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $tablename) && $colNames) {
            try {
                $defs = [];
                $pks  = [];
                foreach ($colNames as $i => $cname) {
                    $cname = trim($cname);
                    if (!$cname) continue;
                    $ctype   = $colTypes[$i] ?? 'text';
                    $default = trim($colDflts[$i] ?? '');
                    $notNull = isset($colNoNull[$i]);
                    $isPk    = isset($colPk[$i]);

                    $def = DB::qi($cname) . ' ' . $ctype;
                    if ($default !== '') $def .= ' DEFAULT ' . $default;
                    if ($notNull)        $def .= ' NOT NULL';
                    $defs[] = $def;
                    if ($isPk) $pks[] = DB::qi($cname);
                }
                if ($pks) {
                    $defs[] = 'PRIMARY KEY (' . implode(', ', $pks) . ')';
                }
                $sql = 'CREATE TABLE ' . DB::qi($schema) . '.' . DB::qi($tablename)
                     . " (\n  " . implode(",\n  ", $defs) . "\n)";
                DB::pdo($db)->exec($sql);
                flash("Table '{$tablename}' created.");
            } catch (Exception $e) {
                flash($e->getMessage(), 'error');
            }
        } else {
            flash('Invalid table name or no columns defined.', 'error');
        }
        redirect(url('tables', ['db' => $db, 'schema' => $schema]));
    }

    if ($action === 'bulk_drop_table') {
        $schema = $_POST['schema'] ?? 'public';
        $names  = array_filter(array_map('trim', (array)($_POST['names'] ?? [])));
        $dropped = $errors = 0;
        foreach ($names as $name) {
            try {
                DB::pdo($db)->exec('DROP TABLE IF EXISTS ' . DB::qi($schema) . '.' . DB::qi($name) . ' CASCADE');
                $dropped++;
            } catch (Exception $e) { $errors++; }
        }
        flash("Dropped {$dropped} table(s)." . ($errors ? " {$errors} failed." : ''));
        redirect(url('tables', ['db' => $db, 'schema' => $schema]));
    }

    if ($action === 'drop_table') {
        $schema = $_POST['schema'] ?? 'public';
        $table  = $_POST['table']  ?? '';
        if ($table) {
            try {
                DB::pdo($db)->exec('DROP TABLE IF EXISTS ' . DB::qi($schema) . '.' . DB::qi($table) . ' CASCADE');
                flash("Table '{$table}' dropped.");
            } catch (Exception $e) {
                flash($e->getMessage(), 'error');
            }
        }
        redirect(url('tables', ['db' => $db, 'schema' => $schema]));
    }

    if ($action === 'truncate_table') {
        $schema = $_POST['schema'] ?? 'public';
        $table  = $_POST['table']  ?? '';
        if ($table) {
            try {
                DB::pdo($db)->exec('TRUNCATE TABLE ' . DB::qi($schema) . '.' . DB::qi($table) . ' RESTART IDENTITY CASCADE');
                flash("Table '{$table}' truncated.");
            } catch (Exception $e) {
                flash($e->getMessage(), 'error');
            }
        }
        redirect(url('tables', ['db' => $db, 'schema' => $schema]));
    }

    // ── Column ops ────────────────────────────────────────────────────────────
    if ($action === 'add_column') {
        $schema  = $_POST['schema']     ?? 'public';
        $table   = trim($_POST['table'] ?? '');
        $colname = trim($_POST['col_name'] ?? '');
        $coltype = trim($_POST['col_type'] ?? 'text');
        $default = trim($_POST['col_default'] ?? '');
        $notnull = isset($_POST['col_notnull']);
        if ($table && $colname && preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $colname) && $coltype) {
            try {
                $sql = 'ALTER TABLE ' . DB::qi($schema) . '.' . DB::qi($table)
                     . ' ADD COLUMN ' . DB::qi($colname) . ' ' . $coltype;
                if ($default !== '') $sql .= ' DEFAULT ' . $default;
                if ($notnull)        $sql .= ' NOT NULL';
                DB::pdo($db)->exec($sql);
                flash("Column '{$colname}' added.");
            } catch (Exception $e) {
                flash($e->getMessage(), 'error');
            }
        } else {
            flash('Invalid column name or type.', 'error');
        }
        redirect(url('structure', ['db' => $db, 'schema' => $schema, 'table' => $table]));
    }

    if ($action === 'drop_column') {
        $schema  = $_POST['schema']     ?? 'public';
        $table   = trim($_POST['table'] ?? '');
        $colname = trim($_POST['col_name'] ?? '');
        if ($table && $colname) {
            try {
                DB::pdo($db)->exec('ALTER TABLE ' . DB::qi($schema) . '.' . DB::qi($table)
                    . ' DROP COLUMN IF EXISTS ' . DB::qi($colname) . ' CASCADE');
                flash("Column '{$colname}' dropped.");
            } catch (Exception $e) {
                flash($e->getMessage(), 'error');
            }
        }
        redirect(url('structure', ['db' => $db, 'schema' => $schema, 'table' => $table]));
    }

    if ($action === 'alter_column') {
        $schema  = $_POST['schema']     ?? 'public';
        $table   = trim($_POST['table'] ?? '');
        $oldname = trim($_POST['old_name'] ?? '');
        $newname = trim($_POST['new_name'] ?? '');
        $coltype = trim($_POST['col_type'] ?? '');
        $default = trim($_POST['col_default'] ?? '');
        $dropdef = isset($_POST['drop_default']);
        $notnull = isset($_POST['col_notnull']);
        $using   = trim($_POST['col_using'] ?? '');
        if ($table && $oldname) {
            $pdo = DB::pdo($db);
            try {
                $pdo->beginTransaction();
                $qt = DB::qi($schema) . '.' . DB::qi($table);
                $qc = DB::qi($oldname);
                if ($coltype !== '') {
                    $typeSql = "ALTER TABLE $qt ALTER COLUMN $qc TYPE $coltype";
                    if ($using !== '') $typeSql .= " USING $using";
                    $pdo->exec($typeSql);
                }
                if ($dropdef) {
                    $pdo->exec("ALTER TABLE $qt ALTER COLUMN $qc DROP DEFAULT");
                } elseif ($default !== '') {
                    $pdo->exec("ALTER TABLE $qt ALTER COLUMN $qc SET DEFAULT $default");
                }
                if ($notnull) {
                    $pdo->exec("ALTER TABLE $qt ALTER COLUMN $qc SET NOT NULL");
                } else {
                    try { $pdo->exec("ALTER TABLE $qt ALTER COLUMN $qc DROP NOT NULL"); }
                    catch (Exception $ignored) {}
                }
                if ($newname !== '' && $newname !== $oldname && preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $newname)) {
                    $pdo->exec("ALTER TABLE $qt RENAME COLUMN $qc TO " . DB::qi($newname));
                }
                $pdo->commit();
                flash("Column '{$oldname}' altered.");
            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                flash($e->getMessage(), 'error');
            }
        }
        redirect(url('structure', ['db' => $db, 'schema' => $schema, 'table' => $table]));
    }

    // ── Row ops ───────────────────────────────────────────────────────────────
    if ($action === 'insert_row') {
        $schema  = $_POST['schema']  ?? 'public';
        $table   = $_POST['table']   ?? '';
        $columns = $_POST['columns'] ?? [];
        $values  = $_POST['values']  ?? [];
        if ($table && $columns) {
            try {
                $cols  = implode(', ', array_map([DB::class, 'qi'], $columns));
                $ph    = implode(', ', array_fill(0, count($columns), '?'));
                // Convert empty strings to null for nullable
                $vals = array_map(fn($v) => $v === '' ? null : $v, $values);
                DB::execute("INSERT INTO " . DB::qi($schema) . '.' . DB::qi($table) . " ($cols) VALUES ($ph)", $vals, $db);
                flash('Row inserted.');
            } catch (Exception $e) {
                flash($e->getMessage(), 'error');
            }
        }
        redirect(url('data', ['db' => $db, 'schema' => $schema, 'table' => $table]));
    }

    if ($action === 'update_row') {
        $schema  = $_POST['schema']  ?? 'public';
        $table   = $_POST['table']   ?? '';
        $pkCol   = $_POST['pk_col']  ?? '';
        $pkVal   = $_POST['pk_val']  ?? '';
        $columns = $_POST['columns'] ?? [];
        $values  = $_POST['values']  ?? [];
        if ($table && $pkCol && $columns) {
            try {
                $sets   = implode(', ', array_map(fn($c) => DB::qi($c) . ' = ?', $columns));
                $vals   = array_map(fn($v) => $v === '' ? null : $v, $values);
                $vals[] = $pkVal;
                DB::execute("UPDATE " . DB::qi($schema) . '.' . DB::qi($table) . " SET $sets WHERE " . DB::qi($pkCol) . " = ?", $vals, $db);
                flash('Row updated.');
            } catch (Exception $e) {
                flash($e->getMessage(), 'error');
            }
        }
        redirect(url('data', ['db' => $db, 'schema' => $schema, 'table' => $table]));
    }

    if ($action === 'delete_row') {
        $schema = $_POST['schema'] ?? 'public';
        $table  = $_POST['table']  ?? '';
        $pkCol  = $_POST['pk_col'] ?? '';
        $pkVal  = $_POST['pk_val'] ?? '';
        if ($table && $pkCol) {
            try {
                DB::execute("DELETE FROM " . DB::qi($schema) . '.' . DB::qi($table) . " WHERE " . DB::qi($pkCol) . " = ?", [$pkVal], $db);
                flash('Row deleted.');
            } catch (Exception $e) {
                flash($e->getMessage(), 'error');
            }
        }
        redirect(url('data', ['db' => $db, 'schema' => $schema, 'table' => $table]));
    }

    // ── Query exec ────────────────────────────────────────────────────────────
    if ($action === 'execute_query') {
        $sql = trim($_POST['sql'] ?? '');
        if ($sql) {
            if (!isset($_SESSION['pgb_history'])) $_SESSION['pgb_history'] = [];
            array_unshift($_SESSION['pgb_history'], ['sql' => $sql, 'db' => $db, 'ts' => date('H:i:s')]);
            $_SESSION['pgb_history'] = array_slice($_SESSION['pgb_history'], 0, 30);
        }
        $_SESSION['pgb_last_sql'] = $sql;
        $_SESSION['pgb_query_db'] = $db;
        redirect(url('query', ['db' => $db, 'run' => 1]));
    }

    // ── Server config ─────────────────────────────────────────────────────────
    if ($action === 'set_config') {
        $name  = trim($_POST['cfg_name']  ?? '');
        $value = trim($_POST['cfg_value'] ?? '');
        $reset = isset($_POST['cfg_reset']);
        if (!preg_match('/^[a-z_][a-z0-9_.]*$/i', $name)) {
            flash('Invalid config name.', 'error');
            redirect(url('serverconfig'));
        }
        try {
            $pdo = DB::pdo('postgres');
            if ($reset) {
                $pdo->exec('ALTER SYSTEM RESET ' . $name);
                flash("'{$name}' reset to default.");
            } else {
                $pdo->exec('ALTER SYSTEM SET ' . $name . ' = ' . $pdo->quote($value));
                flash("'{$name}' updated. Reloaded.");
            }
            $pdo->exec('SELECT pg_reload_conf()');
        } catch (Exception $e) {
            flash($e->getMessage(), 'error');
        }
        redirect(url('serverconfig'));
    }

    // ── User/Role ops ─────────────────────────────────────────────────────────
    if ($action === 'create_user') {
        $rolname = trim($_POST['rolname'] ?? '');
        $rolpass = $_POST['rolpass'] ?? '';
        $canLogin   = isset($_POST['canlogin'])   ? 'LOGIN'     : 'NOLOGIN';
        $superuser  = isset($_POST['superuser'])  ? 'SUPERUSER' : 'NOSUPERUSER';
        $createdb   = isset($_POST['createdb'])   ? 'CREATEDB'  : 'NOCREATEDB';
        if ($rolname && preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $rolname)) {
            try {
                $pdo = DB::pdo();
                $sql = 'CREATE ROLE ' . DB::qi($rolname) . " WITH $canLogin $superuser $createdb";
                if ($rolpass !== '') {
                    $sql .= ' PASSWORD ' . $pdo->quote($rolpass);
                }
                $pdo->exec($sql);
                flash("Role '{$rolname}' created.");
            } catch (Exception $e) {
                flash($e->getMessage(), 'error');
            }
        } else {
            flash('Invalid role name.', 'error');
        }
        redirect(url('users'));
    }

    if ($action === 'drop_user') {
        $rolname = trim($_POST['rolname'] ?? '');
        if ($rolname && $rolname !== 'postgres') {
            try {
                DB::pdo()->exec('DROP ROLE IF EXISTS ' . DB::qi($rolname));
                flash("Role '{$rolname}' dropped.");
            } catch (Exception $e) {
                flash($e->getMessage(), 'error');
            }
        } else {
            flash('Cannot drop postgres superuser.', 'error');
        }
        redirect(url('users'));
    }

    if ($action === 'change_password') {
        $rolname = trim($_POST['rolname'] ?? '');
        $newpass = $_POST['newpass'] ?? '';
        if ($rolname && $newpass !== '') {
            try {
                $pdo = DB::pdo();
                $pdo->exec('ALTER ROLE ' . DB::qi($rolname) . ' WITH PASSWORD ' . $pdo->quote($newpass));
                flash("Password changed for '{$rolname}'.");
            } catch (Exception $e) {
                flash($e->getMessage(), 'error');
            }
        }
        redirect(url('users'));
    }

    // ── Import ────────────────────────────────────────────────────────────────
    if ($action === 'import_sql') {
        if (isset($_FILES['sqlfile']) && $_FILES['sqlfile']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['sqlfile']['name'], PATHINFO_EXTENSION));
            if ($ext === 'sql') {
                $sql = file_get_contents($_FILES['sqlfile']['tmp_name']);
                try {
                    DB::pdo($db)->exec($sql);
                    flash('SQL file imported successfully.');
                } catch (Exception $e) {
                    flash($e->getMessage(), 'error');
                }
            } else {
                flash('Only .sql files allowed.', 'error');
            }
        } else {
            flash('File upload failed.', 'error');
        }
        redirect(url('import', ['db' => $db]));
    }

    if ($action === 'import_csv') {
        $schema = $_POST['schema'] ?? 'public';
        $table  = trim($_POST['table'] ?? '');
        if ($table && isset($_FILES['csvfile']) && $_FILES['csvfile']['error'] === UPLOAD_ERR_OK) {
            $fp = fopen($_FILES['csvfile']['tmp_name'], 'r');
            $headers = fgetcsv($fp);
            if ($headers) {
                $cols = implode(', ', array_map([DB::class, 'qi'], $headers));
                $ph   = implode(', ', array_fill(0, count($headers), '?'));
                $sql  = "INSERT INTO " . DB::qi($schema) . '.' . DB::qi($table) . " ($cols) VALUES ($ph)";
                $stmt = DB::pdo($db)->prepare($sql);
                $inserted = $errors = 0;
                while (($row = fgetcsv($fp)) !== false) {
                    try { $stmt->execute($row); $inserted++; }
                    catch (Exception $e) { $errors++; }
                }
            }
            fclose($fp);
            flash("CSV imported: {$inserted} rows, {$errors} errors.");
        }
        redirect(url('import', ['db' => $db]));
    }

    if ($action === 'import_xlsx') {
        $schema = $_POST['schema'] ?? 'public';
        $table  = trim($_POST['table'] ?? '');
        if ($table && isset($_FILES['xlsxfile']) && $_FILES['xlsxfile']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['xlsxfile']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['xlsx', 'xls'])) {
                try {
                    $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($_FILES['xlsxfile']['tmp_name']);
                    $reader->setReadDataOnly(true);
                    $sheet   = $reader->load($_FILES['xlsxfile']['tmp_name'])->getActiveSheet();
                    $allRows = $sheet->toArray(null, true, true, false);
                    $headers = array_shift($allRows);
                    $headers = array_map('trim', $headers);
                    $cols    = implode(', ', array_map([DB::class, 'qi'], $headers));
                    $ph      = implode(', ', array_fill(0, count($headers), '?'));
                    $sql     = "INSERT INTO " . DB::qi($schema) . '.' . DB::qi($table) . " ($cols) VALUES ($ph)";
                    $stmt    = DB::pdo($db)->prepare($sql);
                    $inserted = $errors = 0;
                    foreach ($allRows as $row) {
                        $vals = array_map(fn($v) => ($v === '' || $v === null) ? null : $v, array_slice(array_values($row), 0, count($headers)));
                        try { $stmt->execute($vals); $inserted++; }
                        catch (Exception $e) { $errors++; }
                    }
                    flash("XLSX imported: {$inserted} rows, {$errors} errors.");
                } catch (Exception $e) {
                    flash($e->getMessage(), 'error');
                }
            } else {
                flash('Only .xlsx / .xls files allowed.', 'error');
            }
        } else {
            flash('File upload failed.', 'error');
        }
        redirect(url('import', ['db' => $db]));
    }

    if ($action === 'multi_export') {
        $dbs    = array_values(array_filter(array_map('trim', (array)($_POST['dbs'] ?? []))));
        $format = $_POST['format'] ?? 'sql';
        $schema = trim($_POST['schema'] ?? 'public') ?: 'public';
        if (empty($dbs)) { flash('Select at least one database.', 'error'); redirect(url('export')); }

        $tmpFile = tempnam(sys_get_temp_dir(), 'pgb_zip_');
        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::OVERWRITE) !== true) {
            flash('Could not create ZIP.', 'error'); redirect(url('export'));
        }

        foreach ($dbs as $dbName) {
            try { $tlist = array_filter(DB::getTables($dbName, $schema), fn($t) => $t['table_type'] === 'BASE TABLE'); }
            catch (Exception $e) { continue; }

            switch ($format) {
                case 'csv':
                    foreach ($tlist as $t) {
                        try {
                            $rows = DB::queryRaw('SELECT * FROM ' . DB::qi($schema) . '.' . DB::qi($t['table_name']), $dbName);
                            ob_start();
                            $fp = fopen('php://output', 'w');
                            if ($rows) { fputcsv($fp, array_keys($rows[0])); foreach ($rows as $r) fputcsv($fp, $r); }
                            fclose($fp);
                            $zip->addFromString("{$dbName}/{$t['table_name']}.csv", ob_get_clean());
                        } catch (Exception $e) {}
                    }
                    break;

                case 'json':
                    foreach ($tlist as $t) {
                        try {
                            $rows = DB::queryRaw('SELECT * FROM ' . DB::qi($schema) . '.' . DB::qi($t['table_name']), $dbName);
                            $zip->addFromString("{$dbName}/{$t['table_name']}.json", json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                        } catch (Exception $e) {}
                    }
                    break;

                case 'sql':
                    $out = "-- PG Browser Export\n-- Database: {$dbName} | Schema: {$schema}\n-- Date: " . date('Y-m-d H:i:s') . "\n\nSET client_encoding = 'UTF8';\n\n";
                    foreach ($tlist as $t) {
                        try {
                            $tn = $t['table_name'];
                            $qt = DB::qi($schema) . '.' . DB::qi($tn);
                            $cols = DB::getColumns($dbName, $schema, $tn);
                            $out .= "-- Table: {$tn}\nDROP TABLE IF EXISTS {$qt} CASCADE;\n";
                            $cdefs = [];
                            foreach ($cols as $col) {
                                $def = DB::qi($col['column_name']) . ' ' . $col['udt_name'];
                                if ($col['character_maximum_length']) $def .= '(' . $col['character_maximum_length'] . ')';
                                if ($col['is_nullable'] === 'NO')     $def .= ' NOT NULL';
                                if ($col['column_default'] !== null)  $def .= ' DEFAULT ' . $col['column_default'];
                                $cdefs[] = '  ' . $def;
                            }
                            $out .= "CREATE TABLE {$qt} (\n" . implode(",\n", $cdefs) . "\n);\n\n";
                            $rows = DB::queryRaw("SELECT * FROM {$qt}", $dbName);
                            if ($rows) {
                                $pdo = DB::pdo($dbName);
                                $ins = [];
                                foreach ($rows as $row) {
                                    $vals = array_map(function($v) use ($pdo) {
                                        if ($v === null) return 'NULL';
                                        if (is_int($v) || is_float($v)) return $v;
                                        if ($v === 't') return 'TRUE'; if ($v === 'f') return 'FALSE';
                                        return $pdo->quote($v);
                                    }, array_values($row));
                                    $ins[] = '(' . implode(', ', $vals) . ')';
                                }
                                $out .= "INSERT INTO {$qt} VALUES\n" . implode(",\n", $ins) . ";\n\n";
                            }
                        } catch (Exception $e) {}
                    }
                    $zip->addFromString("{$dbName}/{$dbName}.sql", $out);
                    break;

                case 'xlsx':
                    $ss = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
                    $ss->removeSheetByIndex(0);
                    $si = 0;
                    foreach ($tlist as $t) {
                        try {
                            $rows  = DB::queryRaw('SELECT * FROM ' . DB::qi($schema) . '.' . DB::qi($t['table_name']), $dbName);
                            $sheet = new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($ss, mb_substr($t['table_name'], 0, 31));
                            $ss->addSheet($sheet, $si++);
                            if ($rows) {
                                $hdrs = array_keys($rows[0]);
                                $lc   = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($hdrs));
                                $sheet->fromArray([$hdrs], null, 'A1');
                                $sheet->getStyle("A1:{$lc}1")->applyFromArray(['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '3B82F6']]]);
                                $sheet->fromArray(array_map(fn($r) => array_map(fn($v) => $v ?? '', array_values($r)), $rows), null, 'A2');
                            }
                        } catch (Exception $e) {}
                    }
                    if ($ss->getSheetCount() > 0) {
                        $xt = tempnam(sys_get_temp_dir(), 'pgb_xlsx_');
                        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($ss))->save($xt);
                        $zip->addFile($xt, "{$dbName}/{$dbName}.xlsx");
                        register_shutdown_function('unlink', $xt);
                    }
                    break;

                case 'pdf':
                    $html = '<style>body{font-family:Arial,sans-serif;font-size:8px;}h3{font-size:10px;margin:10px 0 3px;}table{border-collapse:collapse;width:100%;margin-bottom:10px;}th{background:#3b82f6;color:#fff;padding:3px 5px;text-align:left;}td{border:1px solid #e5e7eb;padding:2px 5px;}tr:nth-child(even)td{background:#f9fafb;}</style>';
                    $html .= '<h2 style="font-size:12px;margin:0 0 8px;">' . htmlspecialchars("{$dbName} / {$schema}") . '</h2>';
                    foreach ($tlist as $t) {
                        try {
                            $rows  = DB::queryRaw('SELECT * FROM ' . DB::qi($schema) . '.' . DB::qi($t['table_name']), $dbName);
                            $html .= '<h3>' . htmlspecialchars($t['table_name']) . '</h3><table>';
                            if ($rows) {
                                $html .= '<thead><tr>' . implode('', array_map(fn($c) => '<th>' . htmlspecialchars($c) . '</th>', array_keys($rows[0]))) . '</tr></thead><tbody>';
                                foreach ($rows as $row) {
                                    $html .= '<tr>' . implode('', array_map(fn($v) => '<td>' . htmlspecialchars($v === null ? '' : (mb_strlen((string)$v) > 60 ? mb_substr((string)$v,0,60).'…' : (string)$v)) . '</td>', $row)) . '</tr>';
                                }
                                $html .= '</tbody>';
                            }
                            $html .= '</table>';
                        } catch (Exception $e) {}
                    }
                    $opts = new \Dompdf\Options(); $opts->set('defaultFont', 'Arial');
                    $dp   = new \Dompdf\Dompdf($opts);
                    $dp->setPaper('A4', 'landscape'); $dp->loadHtml($html); $dp->render();
                    $zip->addFromString("{$dbName}/{$dbName}.pdf", $dp->output());
                    break;
            }
        }

        $zip->close();
        $fname = 'pgbrowser_export_' . date('Ymd_His') . '.zip';
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $fname . '"');
        header('Content-Length: ' . filesize($tmpFile));
        readfile($tmpFile);
        unlink($tmpFile);
        exit;
    }

    if ($action === 'import_json') {
        $schema  = $_POST['schema'] ?? 'public';
        $table   = trim($_POST['table'] ?? '');
        if ($table && isset($_FILES['jsonfile']) && $_FILES['jsonfile']['error'] === UPLOAD_ERR_OK) {
            $data = json_decode(file_get_contents($_FILES['jsonfile']['tmp_name']), true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($data) && !empty($data)) {
                $data    = array_values(array_filter($data, 'is_array'));
                $headers = array_keys($data[0]);
                $cols    = implode(', ', array_map([DB::class, 'qi'], $headers));
                $ph      = implode(', ', array_fill(0, count($headers), '?'));
                $sql     = "INSERT INTO " . DB::qi($schema) . '.' . DB::qi($table) . " ($cols) VALUES ($ph)";
                try {
                    $stmt = DB::pdo($db)->prepare($sql);
                    $inserted = $errors = 0;
                    foreach ($data as $row) {
                        $vals = array_map(fn($v) => is_array($v) || is_object($v) ? json_encode($v) : $v,
                                          array_values(array_intersect_key($row, array_flip($headers))));
                        try { $stmt->execute($vals); $inserted++; }
                        catch (Exception $e) { $errors++; }
                    }
                    flash("JSON imported: {$inserted} rows, {$errors} errors.");
                } catch (Exception $e) {
                    flash($e->getMessage(), 'error');
                }
            } else {
                flash('Invalid JSON — must be an array of objects.', 'error');
            }
        } else {
            flash('File upload failed.', 'error');
        }
        redirect(url('import', ['db' => $db]));
    }
}

// ── Export (GET download) ─────────────────────────────────────────────────────

if (isset($_GET['export'])) {
    requireAuth();
    $db     = $_GET['db']     ?? 'postgres';
    $schema = $_GET['schema'] ?? 'public';
    $table  = $_GET['table']  ?? '';
    $format = $_GET['format'] ?? 'csv';

    if ($format === 'csv' && $table) {
        $rows = DB::queryRaw('SELECT * FROM ' . DB::qi($schema) . '.' . DB::qi($table), $db);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-z0-9_\-]/i', '_', $table) . '.csv"');
        $fp = fopen('php://output', 'w');
        if ($rows) {
            fputcsv($fp, array_keys($rows[0]));
            foreach ($rows as $row) fputcsv($fp, $row);
        }
        fclose($fp);
        exit;
    }

    if ($format === 'sql') {
        header('Content-Type: application/octet-stream');
        $fname = $table ? "{$table}.sql" : "{$db}_export.sql";
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-z0-9_\-]/i', '_', $fname) . '"');

        echo "-- PG Browser Export\n-- Database: $db | Schema: $schema\n-- Date: " . date('Y-m-d H:i:s') . "\n\n";
        echo "SET client_encoding = 'UTF8';\n\n";

        $tables = $table
            ? [['table_name' => $table, 'table_type' => 'BASE TABLE']]
            : DB::getTables($db, $schema);

        foreach ($tables as $t) {
            if ($t['table_type'] !== 'BASE TABLE') continue;
            $tn  = $t['table_name'];
            $qt  = DB::qi($schema) . '.' . DB::qi($tn);
            $cols = DB::getColumns($db, $schema, $tn);

            echo "-- Table: $tn\nDROP TABLE IF EXISTS $qt CASCADE;\n";
            $colDefs = [];
            foreach ($cols as $col) {
                $def = DB::qi($col['column_name']) . ' ' . $col['udt_name'];
                if ($col['character_maximum_length']) $def .= '(' . $col['character_maximum_length'] . ')';
                if ($col['is_nullable'] === 'NO') $def .= ' NOT NULL';
                if ($col['column_default'] !== null) $def .= ' DEFAULT ' . $col['column_default'];
                $colDefs[] = '  ' . $def;
            }
            echo "CREATE TABLE $qt (\n" . implode(",\n", $colDefs) . "\n);\n\n";

            $rows = DB::queryRaw("SELECT * FROM $qt", $db);
            if ($rows) {
                $pdo = DB::pdo($db);
                $inserts = [];
                foreach ($rows as $row) {
                    $vals = array_map(function($v) use ($pdo) {
                        if ($v === null) return 'NULL';
                        if (is_int($v) || is_float($v)) return $v;
                        if ($v === 't' || $v === 'f') return $v === 't' ? 'TRUE' : 'FALSE';
                        return $pdo->quote($v);
                    }, array_values($row));
                    $inserts[] = '(' . implode(', ', $vals) . ')';
                }
                echo "INSERT INTO $qt VALUES\n" . implode(",\n", $inserts) . ";\n\n";
            }
        }
        exit;
    }

    if ($format === 'json' && $table) {
        $rows = DB::queryRaw('SELECT * FROM ' . DB::qi($schema) . '.' . DB::qi($table), $db);
        $fname = preg_replace('/[^a-z0-9_\-]/i', '_', $table) . '.json';
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $fname . '"');
        echo json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($format === 'xlsx' && $table) {
        $rows = DB::queryRaw('SELECT * FROM ' . DB::qi($schema) . '.' . DB::qi($table), $db);
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr($table, 0, 31));
        if ($rows) {
            $headers = array_keys($rows[0]);
            $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));
            $sheet->fromArray([$headers], null, 'A1');
            $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
                'font'    => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill'    => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '3B82F6']],
            ]);
            $rowData = array_map(fn($r) => array_map(fn($v) => $v === null ? '' : $v, array_values($r)), $rows);
            $sheet->fromArray($rowData, null, 'A2');
            foreach (range(1, count($headers)) as $i) {
                $sheet->getColumnDimensionByColumn($i)->setAutoSize(true);
            }
        }
        $fname = preg_replace('/[^a-z0-9_\-]/i', '_', $table) . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $fname . '"');
        header('Cache-Control: max-age=0');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');
        exit;
    }

    if ($format === 'pdf' && $table) {
        $rows = DB::queryRaw('SELECT * FROM ' . DB::qi($schema) . '.' . DB::qi($table), $db);
        $html = '<style>
            body{font-family:Arial,sans-serif;font-size:9px;}
            h2{font-size:13px;margin:0 0 8px;}
            table{border-collapse:collapse;width:100%;}
            th{background:#3b82f6;color:#fff;padding:5px 7px;text-align:left;font-size:9px;}
            td{border:1px solid #e5e7eb;padding:4px 7px;}
            tr:nth-child(even) td{background:#f9fafb;}
        </style>';
        $html .= '<h2>' . htmlspecialchars($db . '.' . $schema . '.' . $table) . '</h2><table>';
        if ($rows) {
            $html .= '<thead><tr>';
            foreach (array_keys($rows[0]) as $col) {
                $html .= '<th>' . htmlspecialchars($col) . '</th>';
            }
            $html .= '</tr></thead><tbody>';
            foreach ($rows as $row) {
                $html .= '<tr>';
                foreach ($row as $val) {
                    $v = $val === null ? '' : (mb_strlen((string)$val) > 120 ? mb_substr((string)$val, 0, 120) . '…' : (string)$val);
                    $html .= '<td>' . htmlspecialchars($v) . '</td>';
                }
                $html .= '</tr>';
            }
            $html .= '</tbody>';
        }
        $html .= '</table>';
        $opts = new \Dompdf\Options();
        $opts->set('defaultFont', 'Arial');
        $opts->set('isRemoteEnabled', false);
        $dompdf = new \Dompdf\Dompdf($opts);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->loadHtml($html);
        $dompdf->render();
        $fname = preg_replace('/[^a-z0-9_\-]/i', '_', $table) . '.pdf';
        $dompdf->stream($fname, ['Attachment' => 1]);
        exit;
    }
}

// ── AJAX helpers ─────────────────────────────────────────────────────────────
if (isset($_GET['_ajax'])) {
    requireAuth();
    header('Content-Type: application/json');
    if ($_GET['_ajax'] === 'tables') {
        $ajaxDb     = $_GET['db']     ?? 'postgres';
        $ajaxSchema = $_GET['schema'] ?? 'public';
        try {
            $rows = DB::getTables($ajaxDb, $ajaxSchema);
            echo json_encode(array_column($rows, 'table_name'));
        } catch (Exception $e) {
            echo json_encode([]);
        }
    }
    exit;
}

// ── Router ────────────────────────────────────────────────────────────────────

// Resolve page + db/schema/table from URL path (clean URLs) or legacy ?params
$_uri   = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$_base  = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'), '/\\');
$_path  = ltrim(substr($_uri, strlen($_base)), '/');
$_parts = explode('/', trim($_path, '/'));
$_seg   = strtolower($_parts[0] ?? '');
$page   = preg_replace('/[^a-z]/', '', $_seg ?: ($_GET['page'] ?? 'dashboard'));
// Extract db / schema / table from path segments
if (!empty($_parts[1]) && !isset($_GET['db'])) {
    $_GET['db'] = rawurldecode($_parts[1]);
}
if (!empty($_parts[2]) && !isset($_GET['schema'])) {
    $_GET['schema'] = rawurldecode($_parts[2]);
}
if (!empty($_parts[3]) && !isset($_GET['table'])) {
    $_GET['table'] = rawurldecode($_parts[3]);
}

if ($page === 'login') {
    include __DIR__ . '/pages/login.php';
    exit;
}

requireAuth();

$allowed = ['dashboard','databases','tables','structure','data','query','import','export','users','serverconfig'];
if (!in_array($page, $allowed)) $page = 'dashboard';

if (isset($_GET['db']) && $_GET['db'] !== '') {
    $_SESSION['pgb_db'] = $_GET['db'];
}

include __DIR__ . '/includes/header.php';
echo '<div class="flex min-h-screen">';
include __DIR__ . '/includes/sidebar.php';
echo '<main class="flex-1 overflow-auto bg-gray-50">';
$flash = getFlash();
include __DIR__ . '/pages/' . $page . '.php';
echo '</main></div>';
include __DIR__ . '/includes/footer.php';
ob_end_flush();
