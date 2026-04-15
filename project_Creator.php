<?php 
$dollar='$';

$masterCon = new mysqli("localhost", "root", "");
if ($masterCon->connect_error) die("Connection failed");

$dbResult = $masterCon->query("SHOW DATABASES");
$allDatabases = array();
while($row = $dbResult->fetch_array()) {
    if(!in_array($row[0], ['information_schema', 'mysql', 'performance_schema', 'sys'])) {
        $allDatabases[] = $row[0];
    }
}

function getFKs($con, $dbname, $table) {
    $fks = array();
    $sql = "SELECT COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME 
            FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
            WHERE TABLE_NAME = '$table' AND TABLE_SCHEMA = '$dbname' AND REFERENCED_TABLE_NAME IS NOT NULL";
    $res = $con->query($sql);
    if($res) while($row = $res->fetch_assoc()) $fks[$row['COLUMN_NAME']] = $row;
    return $fks;
}

// --- Handle GUI Requests ---
if(isset($_GET['db'])) {
    $allDatabases = [$_GET['db']];
}

foreach($allDatabases as $dbname) {
    // --- THEME SELECTION ---
    $ui_theme = $_GET['theme'] ?? 'indigo'; 
    $ref_link = $_GET['ref'] ?? ''; // This can be used for AI-based analysis later

    if (!file_exists($dbname)) mkdir($dbname, 0777, true);
    $con = new mysqli("localhost", "root", "", $dbname);
    if ($con->connect_error) continue;

    $tableResult = $con->query("SHOW TABLES");
    $tableNames = array();
    while($tRow = $tableResult->fetch_array()) $tableNames[] = $tRow[0];
    
    if(empty($tableNames)) continue;
    if(!file_exists($dbname."/uploads")) mkdir($dbname."/uploads", 0777, true);

    // --- Theme Config Engine ---
    $themes = [
        'default' => [
            'primary' => '#0d6efd', 'sidebar' => '#212529', 'body' => '#f8f9fa', 'accent' => '#0d6efd',
            'font' => 'Inter, sans-serif', 'radius' => '0.375rem', 'glass' => ''
        ],
        'indigo' => [
            'primary' => '#4f46e5', 'sidebar' => '#1e1b4b', 'body' => '#f5f7ff', 'accent' => '#818cf8',
            'font' => 'Outfit, sans-serif', 'radius' => '12px', 'glass' => 'backdrop-filter: blur(8px); background: rgba(255,255,255,0.8);'
        ],
        'cyber' => [
            'primary' => '#00ff41', 'sidebar' => '#010b13', 'body' => '#020d18', 'accent' => '#00ff41',
            'font' => 'Roboto Mono, monospace', 'radius' => '0px', 'glass' => 'border: 1px solid #00ff41; box-shadow: 0 0 10px #00ff41;'
        ],
        'forest' => [
            'primary' => '#059669', 'sidebar' => '#064e3b', 'body' => '#f0fdf4', 'accent' => '#10b981',
            'font' => 'Poppins, sans-serif', 'radius' => '20px', 'glass' => ''
        ],
        'tailpro' => [
            'primary' => '#2563eb', 'sidebar' => '#ffffff', 'body' => '#f9fafb', 'accent' => '#2563eb',
            'font' => 'Inter, sans-serif', 'radius' => '8px', 'glass' => 'border: 1px solid #e5e7eb;'
        ]
    ];
    $cfg = $themes[$ui_theme] ?? $themes['default'];

    $headerFile = fopen($dbname."/header.php", "w");
    fwrite($headerFile, '<?php include_once("DataBaseManager.php"); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo strtoupper("'.$dbname.'"); ?> - Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&family=Outfit:wght@400;700&family=Poppins:wght@400;600&family=Roboto+Mono&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.3.6/css/buttons.bootstrap5.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />
    <style>
        :root { 
            --primary: '.$cfg['primary'].'; 
            --sidebar-bg: '.$cfg['sidebar'].'; 
            --body-bg: '.$cfg['body'].'; 
            --card-bg: #ffffff; 
            --text-color: #212529; 
            --radius: '.$cfg['radius'].'; 
        }
        body.dark-mode { 
            --sidebar-bg: #111; 
            --body-bg: #1a1a1a; 
            --card-bg: #2d2d2d; 
            --text-color: #e0e0e0; 
            '.($ui_theme == 'cyber' ? '--primary: #00ff41;' : '--primary: '.$cfg['accent'].';').'
        }
        body { background: var(--body-bg); color: var(--text-color); font-family: "'.$cfg['font'].'"; transition: 0.3s; }
        .sidebar { min-height: 100vh; background: var(--sidebar-bg); color: '.($ui_theme == 'tailpro' ? '#4b5563' : '#fff').'; padding: 20px; transition: 0.3s; border-right: '.($ui_theme == 'tailpro' ? '1px solid #e5e7eb' : 'none').'; }
        .sidebar a { color: '.($ui_theme == 'tailpro' ? '#4b5563' : '#adb5bd').'; text-decoration: none; display: block; padding: 12px; border-radius: var(--radius); margin-bottom: 5px; font-weight: 500; }
        .sidebar a:hover, .sidebar a.active { background: '.($ui_theme == 'tailpro' ? '#f3f4f6' : 'var(--primary)').'; color: '.($ui_theme == 'tailpro' ? 'var(--primary)' : '#fff').'; transform: translateX(5px); }
        .sidebar a.active { '.($ui_theme == 'tailpro' ? 'background: #eff6ff; color: var(--primary);' : '').' }
        .card { background: var(--card-bg); color: var(--text-color); border: none; border-radius: var(--radius); box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06); '.$cfg['glass'].' }
        .btn-primary { background: var(--primary); border: none; border-radius: var(--radius); padding: 10px 20px; }
        .form-control, .form-select { background-color: var(--card-bg); color: var(--text-color); border: 1px solid #ddd; border-radius: var(--radius); }
        body.dark-mode .form-control, body.dark-mode .form-select { border-color: #444; }
        .table { border-radius: var(--radius); overflow: hidden; }
        .select2-container--bootstrap-5 .select2-selection { border-radius: var(--radius); }
    </style>
</head>
<body class="<?php echo isset($_COOKIE[\'theme\']) && $_COOKIE[\'theme\'] == \'dark\' ? \'dark-mode\' : \'\'; ?>">
<div class="container-fluid">
    <div class="row">
        <div class="col-md-2 sidebar p-0 d-none d-md-block shadow-sm">
            <div class="p-4 border-bottom '.($ui_theme == 'tailpro' ? 'bg-white' : 'bg-primary').' d-flex justify-content-between align-items-center">
                <h5 class="m-0 '.($ui_theme == 'tailpro' ? 'text-primary' : 'text-white').' fw-bold"><i class="fas fa-cube me-2"></i>'.strtoupper($dbname).'</h5>
            </div>
            <div class="p-3">
                <div class="text-center mb-3">
                    <button class="btn btn-outline-light btn-sm w-100" onclick="toggleTheme()">
                        <i id="themeIcon" class="fas fa-moon me-2"></i> Toggle Theme
                    </button>
                </div>
                <a href="index.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a>
                <a href="backup.php"><i class="fas fa-download me-2 text-info"></i> DB Backup</a>
                <hr class="text-secondary text-white">
                <p class="small text-uppercase text-secondary px-2 text-white-50">Tables</p>
                <?php ');
    foreach($tableNames as $t) {
        fwrite($headerFile, 'echo "<a href=\''.$t.'_list.php\'><i class=\'fas fa-table me-2\'></i> '.ucfirst($t).'</a>"; ');
    }
    fwrite($headerFile, ' ?>
            </div>
        </div>
        <div class="col-md-10 p-4">
<?php if(isset($_GET[\'msg\'])) { 
    $m = $_GET[\'msg\'];
    $title = "Success!"; $text = "Action completed."; $icon = "success";
    if($m == "add") $text = "Record has been added successfully.";
    if($m == "update") $text = "Record has been updated successfully.";
    if($m == "delete") $text = "Record has been deleted successfully.";
    echo "<script src=\'https://cdn.jsdelivr.net/npm/sweetalert2@11\'></script>";
    echo "<script>
        Swal.fire({ title: \'$title\', text: \'$text\', icon: \'$icon\', timer: 3000, showConfirmButton: false });
        window.history.replaceState({}, document.title, window.location.pathname);
    </script>";
} ?>');
    fclose($headerFile);

    fwrite(fopen($dbname."/footer.php", "w"), '    </div>
</div>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.print.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    function toggleTheme() {
        document.body.classList.toggle(\'dark-mode\');
        const isDark = document.body.classList.contains(\'dark-mode\');
        document.cookie = "theme=" + (isDark ? "dark" : "light") + ";path=/";
        location.reload();
    }
    $(document).ready(function() {
        if($(".form-select").length) {
            $(".form-select").select2({ theme: "bootstrap-5", width: "100%" });
        }
        if($("#myDataTable").length) {
            $("#myDataTable").DataTable({
                "responsive": true,
                "dom": "Bfrtip",
                "buttons": ["copy", "csv", "excel", "pdf", "print"],
                "language": { "search": "_INPUT_", "searchPlaceholder": "Search records..." }
            });
        }
        // Select All Checkboxes
        $("#selectAll").click(function() { 
            $(".rowCheckbox").prop(\'checked\', $(this).prop(\'checked\')); 
            toggleBulkButton();
        });
        $(".rowCheckbox").change(toggleBulkButton);

        function toggleBulkButton() {
            if($(".rowCheckbox:checked").length > 0) $("#btnBulkDelete").fadeIn();
            else $("#btnBulkDelete").fadeOut();
        }
    });
</script>
</body>
</html>');

    // --- Models ---
    foreach($tableNames as $table) {
        $modelName = ucfirst($table)."Model";
        $m = fopen($dbname."/".$modelName.".php", "w");
        fwrite($m, "<?php \n class $modelName { \n");
        $cols = $con->query("SHOW COLUMNS FROM $table");
        while($c = $cols->fetch_assoc()) {
            fwrite($m, "    private ".$dollar.$c['Field'].";\n");
        }
        $cols = $con->query("SHOW COLUMNS FROM $table");
        while($c = $cols->fetch_assoc()) {
            fwrite($m, "\n    public function set".ucfirst($c['Field'])."({$dollar}val) { {$dollar}this->{$c['Field']} = {$dollar}val; }");
            fwrite($m, "\n    public function get".ucfirst($c['Field'])."() { return {$dollar}this->{$c['Field']}; }\n");
        }
        fwrite($m, "}\n ?>");
        fclose($m);
    }

    // --- Models ---
    $bp = fopen($dbname."/backup.php", "w");
    fwrite($bp, '<?php 
    $con = new mysqli("localhost", "root", "", "'.$dbname.'");
    $tables = array();
    $result = $con->query("SHOW TABLES");
    while($row = $result->fetch_row()) { $tables[] = $row[0]; }
    $return = "";
    foreach($tables as $table) {
        $result = $con->query("SELECT * FROM ".$table);
        $num_fields = $result->field_count;
        $return .= "DROP TABLE IF EXISTS ".$table.";";
        $row2 = $con->query("SHOW CREATE TABLE ".$table)->fetch_row();
        $return .= "\n\n".$row2[1].";\n\n";
        for ($i = 0; $i < $num_fields; $i++) {
            while($row = $result->fetch_row()) {
                $return .= "INSERT INTO ".$table." VALUES(";
                for($j=0; $j<$num_fields; $j++) {
                    $row[$j] = addslashes($row[$j]);
                    $row[$j] = str_replace("\n","\\n",$row[$j]);
                    if (isset($row[$j])) { $return .= "\'".$row[$j]."\'" ; } else { $return .= "\'\'"; }
                    if ($j<($num_fields-1)) { $return .= ","; }
                }
                $return .= ");\n";
            }
        }
        $return .= "\n\n\n";
    }
    header("Content-type: application/octet-stream");
    header("Content-Disposition: attachment; filename='.$dbname.'_backup_".time().".sql");
    echo $return;
    ?>');
    fclose($bp);

    // --- DataBaseManager ---
    $dm = fopen($dbname."/DataBaseManager.php", "w");
    fwrite($dm, "<?php \n");
    foreach($tableNames as $table) fwrite($dm, "include_once('".ucfirst($table)."Model.php');\n");
    fwrite($dm, "\n class DatabaseManager { \n    private ".$dollar."con; \n    public function dbConnection() { \n        ".$dollar."this->con = new mysqli('localhost', 'root', '', '$dbname'); \n    }\n");
    foreach($tableNames as $table) {
        $model = ucfirst($table)."Model";
        fwrite($dm, "    public function get".ucfirst($table)."(".$dollar."filterArr = []) {\n        ");
        $select = ["t.*"]; $joins = [];
        $cols = $con->query("SHOW COLUMNS FROM $table");
        $fks = getFKs($con, $dbname, $table);
        foreach($fks as $col => $fk) {
            $rt = $fk['REFERENCED_TABLE_NAME'];
            $rc = $fk['REFERENCED_COLUMN_NAME'];
            $labelCol = $rc; // fallback
            $rCols = $con->query("SHOW COLUMNS FROM $rt");
            while($rcrow = $rCols->fetch_assoc()) {
                if(in_array(strtolower($rcrow['Field']), ['name', 'title', 'label', 'username', 'email'])) {
                    $labelCol = $rcrow['Field']; break;
                }
            }
            $select[] = "rt_$col.$labelCol as {$col}_label";
            $joins[] = "LEFT JOIN $rt rt_$col ON t.$col = rt_$col.$rc";
        }
        fwrite($dm, "        ".$dollar."res = ".$dollar."this->con->query('SELECT ".implode(', ', $select)." FROM $table t ".implode(' ', $joins)."');\n        ");
        fwrite($dm, "        if(!empty(".$dollar."filterArr)) { \n");
        fwrite($dm, "            ".$dollar."where = []; \n");
        fwrite($dm, "            foreach(".$dollar."filterArr as ".$dollar."k => ".$dollar."v) if(!empty(".$dollar."v)) ".$dollar."where[] = \"t.\". ".$dollar."k .\" = '\". ".$dollar."v .\"'\"; \n");
        fwrite($dm, "            if(!empty(".$dollar."where)) ".$dollar."res = ".$dollar."this->con->query('SELECT ".implode(', ', $select)." FROM $table t ".implode(' ', $joins)." WHERE '.implode(' AND ', ".$dollar."where)); \n");
        fwrite($dm, "        } \n");
        fwrite($dm, "        ".$dollar."obs = [];\n        if(".$dollar."res) while(".$dollar."r = ".$dollar."res->fetch_assoc()) {\n            ".$dollar."o = new $model();\n");
        $cols = $con->query("SHOW COLUMNS FROM $table");
        while($c = $cols->fetch_assoc()) { 
            fwrite($dm, "            ".$dollar."o->set".ucfirst($c['Field'])."(".$dollar."r['".$c['Field']."']);\n"); 
            if(isset($fks[$c['Field']])) {
                fwrite($dm, "            ".$dollar."o->{$c['Field']}_label = ".$dollar."r['".$c['Field']."_label'];\n");
            }
        }
        fwrite($dm, "            ".$dollar."obs[] = ".$dollar."o;\n        }\n        return ".$dollar."obs;\n    }
    public function get".ucfirst($table)."ById(".$dollar."id) {
        ");
        $pkCol = 'id';
        $cols = $con->query("SHOW COLUMNS FROM $table");
        while($c = $cols->fetch_assoc()) { if($c['Key'] == 'PRI') { $pkCol = $c['Field']; break; } }
        fwrite($dm, "        ".$dollar."res = ".$dollar."this->con->query(\"SELECT ".implode(', ', $select)." FROM $table t ".implode(' ', $joins)." WHERE t.$pkCol = '\". ".$dollar."id .\"'\");
        if(".$dollar."res && ".$dollar."r = ".$dollar."res->fetch_assoc()) {
            ".$dollar."o = new $model();\n");
        $cols = $con->query("SHOW COLUMNS FROM $table");
        while($c = $cols->fetch_assoc()) { 
            fwrite($dm, "            ".$dollar."o->set".ucfirst($c['Field'])."(".$dollar."r['".$c['Field']."']);\n"); 
            if(isset($fks[$c['Field']])) {
                fwrite($dm, "            ".$dollar."o->{$c['Field']}_label = ".$dollar."r['".$c['Field']."_label'];\n");
            }
        }
        fwrite($dm, "            return ".$dollar."o;
        }
        return null;
    }
");
        fwrite($dm, "    public function add".ucfirst($table)."(".$dollar."obj) {\n");
        $cols = $con->query("SHOW COLUMNS FROM $table");
        $flds = []; $vals = [];
        while($c = $cols->fetch_assoc()) {
            if($c['Key'] != 'PRI' || strpos($c['Extra'], 'auto_increment') === false) {
                $flds[] = $c['Field'];
                $vals[] = "'\" . {$dollar}obj->get" . ucfirst($c['Field']) . "() . \"'";
            }
        }
        fwrite($dm, "        ".$dollar."query = \"INSERT INTO $table (".implode(', ', $flds).") VALUES (".implode(', ', $vals).")\";\n        return ".$dollar."this->con->query(".$dollar."query);\n    }
    public function update".ucfirst($table)."(".$dollar."obj) {
        ");
        $cols = $con->query("SHOW COLUMNS FROM $table");
        $sets = [];
        $pkName = 'id';
        while($c = $cols->fetch_assoc()) {
            if($c['Key'] != 'PRI') {
                $sets[] = $c['Field'] . " = '\" . " . $dollar . "obj->get" . ucfirst($c['Field']) . "() . \"'";
            } else {
                $pkName = $c['Field'];
            }
        }
        fwrite($dm, "        ".$dollar."query = \"UPDATE $table SET ".implode(', ', $sets)." WHERE $pkName = '\" . ".$dollar."obj->get".ucfirst($pkName)."() . \"'\";\n        return ".$dollar."this->con->query(".$dollar."query);\n    }
    public function delete".ucfirst($table)."(".$dollar."id) {
        return ".$dollar."this->con->query(\"DELETE FROM $table WHERE $pkName = '\". ".$dollar."id .\"'\");
    }
    public function deleteMultiple".ucfirst($table)."(".$dollar."ids) {
        ".$dollar."idList = implode(',', array_map('intval', ".$dollar."ids));
        return ".$dollar."this->con->query(\"DELETE FROM $table WHERE $pkName IN (\". ".$dollar."idList .\")\");
    }
");
    }
    fwrite($dm, "}\n ?>");
    fclose($dm);

    // --- Views & Controllers ---
    foreach($tableNames as $table) {
        $cols = []; $res = $con->query("SHOW COLUMNS FROM $table"); while($r = $res->fetch_assoc()) $cols[] = $r;
        $fks = getFKs($con, $dbname, $table);

        // List
        $lst = fopen($dbname."/".$table."_list.php", "w");
        $pkCol = 'id';
        foreach($cols as $c) if($c['Key'] == 'PRI') $pkCol = $c['Field'];
        fwrite($lst, '<?php include("header.php"); $dm = new DatabaseManager(); $dm->dbConnection(); 
        $filters = []; ');
        foreach($fks as $col => $fk) {
            fwrite($lst, 'if(isset($_GET["filter_'.$col.'"])) $filters["'.$col.'"] = $_GET["filter_'.$col.'"]; ');
        }
        fwrite($lst, '$data = $dm->get'.ucfirst($table).'($filters); ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-list me-2"></i>'.ucfirst($table).' List</h2>
    <div>
        <button type="submit" form="bulkForm" name="btnBulkDelete" id="btnBulkDelete" class="btn btn-danger me-2" style="display:none;" onclick="return confirm(\'Delete selected items?\')"><i class="fas fa-trash-alt me-2"></i>Delete Selected</button>
        <a href="'.$table.'_add.php" class="btn btn-primary"><i class="fas fa-plus me-2"></i>Add New</a>
    </div>
</div>

<?php if(!empty('.var_export($fks,true).')) { ?>
<div class="card p-3 mb-4 shadow-sm border-0 bg-light">
    <form method="GET" class="row align-items-end g-3">
        <input type="hidden" name="dummy" value="1">
        ');
        foreach($fks as $col => $fk) {
            $rt = $fk['REFERENCED_TABLE_NAME']; $rc = $fk['REFERENCED_COLUMN_NAME'];
            fwrite($lst, '<div class="col-md-3">
                <label class="small fw-bold text-muted mb-1">Filter by '.ucfirst($col).'</label>
                <select name="filter_'.$col.'" class="form-select" onchange="this.form.submit()">
                    <option value="">-- All --</option>
                    <?php foreach($dm->get'.ucfirst($rt).'() as $i) { 
                        $sel = (isset($_GET["filter_'.$col.'"]) && $_GET["filter_'.$col.'"] == $i->get'.ucfirst($rc).'()) ? "selected" : "";
                        echo "<option value=\'{$i->get'.ucfirst($rc).'()}\' $sel>{$i->get'.ucfirst($rc).'()}</option>"; 
                    } ?>
                </select>
            </div>');
        }
        fwrite($lst, '
        <div class="col-md-2">
            <a href="'.$table.'_list.php" class="btn btn-secondary w-100"><i class="fas fa-sync-alt me-2"></i>Reset</a>
        </div>
    </form>
</div>
<?php } ?>
<div class="card p-3 shadow-sm border-0">
    <form id="bulkForm" action="'.$table.'_controller.php" method="POST">
    <table id="myDataTable" class="table table-hover align-middle">
        <thead class="table-dark"><tr>
            <th><input type="checkbox" id="selectAll" class="form-check-input"></th>');
        foreach($cols as $c) fwrite($lst, "<th>".ucfirst($c['Field'])."</th>");
        fwrite($lst, '<th>Actions</th></tr></thead><tbody><?php foreach($data as $r) { 
            $pkVal = $r->get'.ucfirst($pkCol).'();
            echo "<tr>"; 
            echo "<td><input type=\'checkbox\' name=\'ids[]\' value=\'".$pkVal."\' class=\'form-check-input rowCheckbox\'></td>"; ');
        foreach($cols as $c) {
            if(isset($fks[$c['Field']])) {
                fwrite($lst, 'echo "<td>".$r->get'.ucfirst($c['Field']).'()." (".$r->'.$c['Field'].'_label.")</td>"; ');
            } else {
                fwrite($lst, 'echo "<td>".$r->get'.ucfirst($c['Field']).'()."</td>"; ');
            }
        }
        fwrite($lst, 'echo "<td>
            <a href=\''.$table.'_edit.php?id=".$r->get'.ucfirst($pkCol).'()."\' class=\'btn btn-sm btn-info text-white me-1\'><i class=\'fas fa-edit\'></i></a>
            <a href=\''.$table.'_controller.php?delete_id=".$r->get'.ucfirst($pkCol).'()."\' class=\'btn btn-sm btn-danger\' onclick=\'return confirm(\"Are you sure?\")\'><i class=\'fas fa-trash\'></i></a>
        </td>"; ');
        fwrite($lst, 'echo "</tr>"; } ?></tbody></table></form>
</div>

<?php if(count($filters) == 1 && !empty('.var_export($fks, true).')) { 
    $activeFK = array_keys($filters)[0];
    $activeVal = $filters[$activeFK];
?>
<div class="card mt-4 shadow-sm border-0">
    <div class="card-header bg-primary text-white">
        <h5 class="m-0"><i class="fas fa-plus-circle me-2"></i>Quick Add to this Group</h5>
    </div>
    <div class="card-body">
        <form action="'.$table.'_controller.php" method="POST" enctype="multipart/form-data" class="row g-3">');
        foreach($cols as $c) {
            if($c['Key'] == 'PRI' && strpos($c['Extra'], 'auto_increment') !== false) continue;
            $required = ($c['Null'] == 'NO') ? 'required' : '';
            $isImg = (strpos(strtolower($c['Field']), 'image') !== false || strpos(strtolower($c['Field']), 'photo') !== false);
            
            if(isset($fks[$c['Field']])) {
                fwrite($lst, '<input type="hidden" name="'.$c['Field'].'" value="<?php echo $activeVal; ?>">');
            } else {
                fwrite($lst, '<div class="col-md-3">
                    <label class="small fw-bold">'.ucfirst($c['Field']).'</label>');
                if($isImg) {
                    fwrite($lst, '<input type="file" name="'.$c['Field'].'" class="form-control form-control-sm" '.$required.'>');
                } else {
                    $type = 'text';
                    if(strpos(strtolower($c['Field']), 'email') !== false) $type = 'email';
                    if(strpos(strtolower($c['Field']), 'password') !== false) $type = 'password';
                    if(strpos(strtolower($c['Field']), 'date') !== false) $type = 'date';
                    if(strpos(strtolower($c['Field']), 'price') !== false || strpos(strtolower($c['Type']), 'int') !== false) $type = 'number';
                    fwrite($lst, '<input type="'.$type.'" name="'.$c['Field'].'" class="form-control form-control-sm" '.$required.' placeholder="Enter '.ucfirst($c['Field']).'">');
                }
                fwrite($lst, '</div>');
            }
        }
        fwrite($lst, '
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" name="btnAdd" class="btn btn-primary btn-sm w-100"><i class="fas fa-plus me-1"></i> Quick Add</button>
            </div>
        </form>
    </div>
</div>
<?php } ?>

<?php include("footer.php"); ?>');
        fclose($lst);

        // Add
        $add = fopen($dbname."/".$table."_add.php", "w");
        fwrite($add, '<?php include("header.php"); $dm = new DatabaseManager(); $dm->dbConnection(); ?>
<div class="card shadow-sm mx-auto" style="max-width: 600px;">
    <div class="card-header bg-white text-center p-3"><h4><i class="fas fa-plus-circle me-2 text-primary"></i>Add '.ucfirst($table).'</h4></div>
    <div class="card-body p-4">
        <form action="'.$table.'_controller.php" method="POST" enctype="multipart/form-data">');
        foreach($cols as $c) {
            if($c['Key'] == 'PRI' && strpos($c['Extra'], 'auto_increment') !== false) continue;
            $required = ($c['Null'] == 'NO') ? 'required' : '';
            $type = 'text';
            $isImg = (strpos(strtolower($c['Field']), 'image') !== false || strpos(strtolower($c['Field']), 'photo') !== false);
            if(strpos(strtolower($c['Field']), 'email') !== false) $type = 'email';
            if(strpos(strtolower($c['Field']), 'password') !== false) $type = 'password';
            if(strpos(strtolower($c['Field']), 'date') !== false) $type = 'date';
            if(strpos(strtolower($c['Type']), 'int') !== false) $type = 'number';

            fwrite($add, '<div class="mb-3"><label class="form-label fw-bold">'.ucfirst($c['Field']).'</label>');
            if(isset($fks[$c['Field']])) {
                $rt = $fks[$c['Field']]['REFERENCED_TABLE_NAME'];
                $rc = $fks[$c['Field']]['REFERENCED_COLUMN_NAME'];
                fwrite($add, '<select name="'.$c['Field'].'" class="form-select" '.$required.'><?php foreach($dm->get'.ucfirst($rt).'() as $i) { echo "<option value=\'{$i->get'.ucfirst($rc).'()}\'>{$i->get'.ucfirst($rc).'()}</option>"; } ?></select>');
            } elseif($isImg) {
                fwrite($add, '<input type="file" name="'.$c['Field'].'" class="form-control" '.$required.'>');
            } else { fwrite($add, '<input type="'.$type.'" name="'.$c['Field'].'" class="form-control shadow-sm" placeholder="Enter '.ucfirst($c['Field']).'" '.$required.'>'); }
            fwrite($add, '</div>');
        }
        fwrite($add, '<button type="submit" name="btnAdd" class="btn btn-primary w-100 py-2 shadow-sm"><i class="fas fa-save me-2"></i>Save Record</button></form></div></div><?php include("footer.php"); ?>');
        fclose($add);

        // Controller
        $ctrl = fopen($dbname."/".$table."_controller.php", "w");
        fwrite($ctrl, "<?php include_once('DataBaseManager.php'); include_once('".ucfirst($table)."Model.php'); \n if(isset(".$dollar."_POST['btnAdd'])) { \n    ".$dollar."dm = new DatabaseManager(); ".$dollar."dm->dbConnection(); \n    ".$dollar."obj = new ".ucfirst($table)."Model();\n");
        foreach($cols as $c) {
            if($c['Key'] == 'PRI' && strpos($c['Extra'], 'auto_increment') !== false) continue;
            $isImg = (strpos(strtolower($c['Field']), 'image') !== false || strpos(strtolower($c['Field']), 'photo') !== false);
            $isPass = (strpos(strtolower($c['Field']), 'password') !== false);
            if($isImg) {
                fwrite($ctrl, "    ".$dollar."path = 'uploads/'.time().'_'. ".$dollar."_FILES['".$c['Field']."']['name'];\n");
                fwrite($ctrl, "    move_uploaded_file(".$dollar."_FILES['".$c['Field']."']['tmp_name'], ".$dollar."path);\n");
                fwrite($ctrl, "    ".$dollar."obj->set".ucfirst($c['Field'])."(basename(".$dollar."path));\n");
            } elseif($isPass) {
                fwrite($ctrl, "    ".$dollar."obj->set".ucfirst($c['Field'])."(password_hash(".$dollar."_POST['".$c['Field']."'], PASSWORD_BCRYPT));\n");
            } else { fwrite($ctrl,"    ".$dollar."obj->set".ucfirst($c['Field'])."(".$dollar."_POST['".$c['Field']."']);\n"); }
        }
        fwrite($ctrl, "    ".$dollar."dm->add".ucfirst($table)."(".$dollar."obj);\n    header('Location: ".$table."_list.php?msg=add');\n } \n");
        
        fwrite($ctrl, " if(isset(".$dollar."_POST['btnUpdate'])) { \n    ".$dollar."dm = new DatabaseManager(); ".$dollar."dm->dbConnection(); \n    ".$dollar."obj = new ".ucfirst($table)."Model();\n");
        foreach($cols as $c) {
            $isImg = (strpos(strtolower($c['Field']), 'image') !== false || strpos(strtolower($c['Field']), 'photo') !== false);
            $isPass = (strpos(strtolower($c['Field']), 'password') !== false);
            if($isImg) {
                fwrite($ctrl, "    if(!empty(".$dollar."_FILES['".$c['Field']."']['name'])) { \n");
                fwrite($ctrl, "        ".$dollar."path = 'uploads/'.time().'_'. ".$dollar."_FILES['".$c['Field']."']['name'];\n");
                fwrite($ctrl, "        move_uploaded_file(".$dollar."_FILES['".$c['Field']."']['tmp_name'], ".$dollar."path);\n");
                fwrite($ctrl, "        ".$dollar."obj->set".ucfirst($c['Field'])."(basename(".$dollar."path));\n");
                fwrite($ctrl, "    } else { ".$dollar."obj->set".ucfirst($c['Field'])."(".$dollar."_POST['old_".$c['Field']."']); }\n");
            } elseif($isPass) {
                fwrite($ctrl, "    if(!empty(".$dollar."_POST['".$c['Field']."'])) { ".$dollar."obj->set".ucfirst($c['Field'])."(password_hash(".$dollar."_POST['".$c['Field']."'], PASSWORD_BCRYPT)); } else { ".$dollar."obj->set".ucfirst($c['Field'])."(".$dollar."_POST['old_".$c['Field']."']); } \n");
            } else { fwrite($ctrl,"    ".$dollar."obj->set".ucfirst($c['Field'])."(".$dollar."_POST['".$c['Field']."']);\n"); }
        }
        fwrite($ctrl, "    ".$dollar."dm->update".ucfirst($table)."(".$dollar."obj);\n    header('Location: ".$table."_list.php?msg=update');\n } \n");
        
        fwrite($ctrl, " if(isset(".$dollar."_GET['delete_id'])) { \n    ".$dollar."dm = new DatabaseManager(); ".$dollar."dm->dbConnection(); \n    ".$dollar."dm->delete".ucfirst($table)."(".$dollar."_GET['delete_id']);\n    header('Location: ".$table."_list.php?msg=delete');\n } \n");
        fwrite($ctrl, " if(isset(".$dollar."_POST['btnBulkDelete'])) { \n    ".$dollar."dm = new DatabaseManager(); ".$dollar."dm->dbConnection(); \n    ".$dollar."dm->deleteMultiple".ucfirst($table)."(".$dollar."_POST['ids']);\n    header('Location: ".$table."_list.php?msg=delete');\n } ?>");
        fclose($ctrl);

        // Edit
        $edit = fopen($dbname."/".$table."_edit.php", "w");
        $pkCol = 'id';
        foreach($cols as $c) if($c['Key']=='PRI') $pkCol = $c['Field'];
        fwrite($edit, '<?php include("header.php"); $dm = new DatabaseManager(); $dm->dbConnection(); $obj = $dm->get'.ucfirst($table).'ById($_GET["id"]); ?>
<div class="card shadow-sm mx-auto" style="max-width: 600px;">
    <div class="card-header bg-white text-center p-3"><h4><i class="fas fa-edit me-2 text-info"></i>Edit '.ucfirst($table).'</h4></div>
    <div class="card-body p-4">
        <form action="'.$table.'_controller.php" method="POST">');
        foreach($cols as $c) {
            if($c['Key'] == 'PRI') {
                fwrite($edit, '<input type="hidden" name="'.$c['Field'].'" value="<?php echo $obj->get'.ucfirst($c['Field']).'(); ?>">');
                continue;
            }
            $required = ($c['Null'] == 'NO') ? 'required' : '';
            $type = 'text';
            if(strpos(strtolower($c['Field']), 'email') !== false) $type = 'email';
            if(strpos(strtolower($c['Field']), 'password') !== false) $type = 'password';
            if(strpos(strtolower($c['Field']), 'date') !== false) $type = 'date';
            if(strpos(strtolower($c['Type']), 'int') !== false) $type = 'number';

            fwrite($edit, '<div class="mb-3"><label class="form-label fw-bold">'.ucfirst($c['Field']).'</label>');
            if(isset($fks[$c['Field']])) {
                $rt = $fks[$c['Field']]['REFERENCED_TABLE_NAME'];
                $rc = $fks[$c['Field']]['REFERENCED_COLUMN_NAME'];
                fwrite($edit, '<select name="'.$c['Field'].'" class="form-select" '.$required.'><?php foreach($dm->get'.ucfirst($rt).'() as $i) { 
                    $selected = ($i->get'.ucfirst($rc).'() == $obj->get'.ucfirst($c['Field']).'()) ? "selected" : "";
                    echo "<option value=\'{$i->get'.ucfirst($rc).'()}\' $selected>{$i->get'.ucfirst($rc).'()}</option>"; 
                } ?></select>');
            } else { fwrite($edit, '<input type="'.$type.'" name="'.$c['Field'].'" class="form-control shadow-sm" value="<?php echo $obj->get'.ucfirst($c['Field']).'(); ?>" '.$required.'>'); }
            fwrite($edit, '</div>');
        }
        fwrite($edit, '<button type="submit" name="btnUpdate" class="btn btn-info text-white w-100 py-2 shadow-sm"><i class="fas fa-save me-2"></i>Update Record</button></form></div></div><?php include("footer.php"); ?>');
        fclose($edit);
    }

    $idx = fopen($dbname."/index.php", "w");
    fwrite($idx, '<?php include("header.php"); $con = new mysqli("localhost", "root", "", "'.$dbname.'"); ?>
<div class="row mb-5">
    <div class="col-md-12">
        <h1 class="display-5 fw-bold text-dark">Welcome to Admin Dashboard</h1>
        <p class="lead text-muted">Real-time statistics for <b>'.$dbname.'</b> administration.</p>
    </div>
</div>
<div class="row">
    <?php foreach(['.implode(',', array_map(function($x){return "'$x'";}, $tableNames)).'] as $t) { 
        $res = $con->query("SELECT COUNT(*) as total FROM $t"); $total = ($res) ? $res->fetch_assoc()["total"] : 0;
    ?>
    <div class="col-md-3 mb-4">
        <div class="card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <p class="text-muted small text-uppercase fw-bold mb-1"><?php echo ucfirst($t); ?></p>
                    <h3 class="fw-bold m-0"><?php echo $total; ?></h3>
                </div>
                <div class="bg-light p-2 rounded-3 text-primary">
                    <i class="fas fa-table fa-lg"></i>
                </div>
            </div>
            <div class="mt-3">
                <span class="text-success small fw-bold"><i class="fas fa-arrow-up me-1"></i> 12%</span>
                <span class="text-muted small ms-1">vs last month</span>
            </div>
            <a href="<?php echo $t; ?>_list.php" class="stretched-link"></a>
        </div>
    </div>
    <?php } ?>
</div>
<div class="row mt-4">
    <div class="col-md-8">
        <div class="card shadow-sm p-4">
            <h5><i class="fas fa-chart-line me-2"></i>Database Overview</h5>
            <canvas id="myChart" height="150"></canvas>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm p-4 h-100">
            <h5><i class="fas fa-info-circle me-2"></i>System Info</h5>
            <hr>
            <p><b>DB Name:</b> '.$dbname.'</p>
            <p><b>Host:</b> localhost</p>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const ctx = document.getElementById("myChart").getContext("2d");
    new Chart(ctx, {
        type: "bar",
        data: {
            labels: ['.implode(',', array_map(function($x){return "'$x'";}, $tableNames)).'],
            datasets: [{
                label: "Total Records",
                data: [<?php foreach(['.implode(',', array_map(function($x){return "'$x'";}, $tableNames)).'] as $t) { $r=$con->query("SELECT COUNT(*) as total FROM $t"); echo ($r ? $r->fetch_assoc()["total"] : 0).","; } ?>],
                backgroundColor: "rgba(13, 110, 253, 0.5)",
                borderColor: "rgb(13, 110, 253)",
                borderWidth: 1
            }]
        }
    });
</script>
<?php include("footer.php"); ?>');
    fclose($idx);
}
echo "<h1>Successfully generated all modern projects!</h1>";
?>