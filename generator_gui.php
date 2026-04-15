<?php 
$masterCon = new mysqli("localhost", "root", "");
$dbResult = $masterCon->query("SHOW DATABASES");
$allDatabases = [];
while($row = $dbResult->fetch_array()) {
    if(!in_array($row[0], ['information_schema', 'mysql', 'performance_schema', 'sys'])) {
        $allDatabases[] = $row[0];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Antigravity - AI Project Generator</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;500;700&family=Plus+Jakarta+Sans:wght@400;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --bg: #0f172a;
            --card-bg: rgba(30, 41, 59, 0.7);
            --primary: #6366f1;
            --secondary: #a855f7;
            --accent: #22d3ee;
            --text: #f8fafc;
        }
        body {
            background: radial-gradient(circle at top right, #1e1b4b, #0f172a);
            color: var(--text);
            font-family: 'Plus Jakarta Sans', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow-x: hidden;
        }
        .main-card {
            background: var(--card-bg);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 24px;
            padding: 40px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            max-width: 800px;
            width: 100%;
            animation: fadeIn 0.8s ease-out;
        }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        
        .logo {
            font-family: 'Outfit', sans-serif;
            font-weight: 700;
            font-size: 2.5rem;
            background: linear-gradient(45deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 10px;
        }
        h2 { font-weight: 300; opacity: 0.8; margin-bottom: 30px; }
        
        .form-label { font-weight: 500; color: #94a3b8; }
        .form-control, .form-select {
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #fff;
            padding: 15px;
            border-radius: 12px;
            transition: 0.3s;
        }
        .form-control:focus, .form-select:focus {
            background: rgba(15, 23, 42, 0.8);
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.2);
            color: #fff;
        }
        
        .btn-generate {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border: none;
            padding: 15px 40px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 1.1rem;
            color: #fff;
            transition: 0.4s;
            box-shadow: 0 10px 15px -3px rgba(99, 102, 241, 0.4);
            width: 100%;
        }
        .btn-generate:hover {
            transform: translateY(-3px);
            box-shadow: 0 20px 25px -5px rgba(99, 102, 241, 0.5);
            filter: brightness(1.1);
        }
        
        .theme-badge {
            display: inline-block;
            padding: 8px 15px;
            border-radius: 30px;
            background: rgba(255, 255, 255, 0.05);
            margin-right: 10px;
            cursor: pointer;
            transition: 0.3s;
            border: 1px solid transparent;
        }
        .theme-badge:hover { background: rgba(255, 255, 255, 0.1); }
        .theme-badge.active { background: var(--primary); border-color: var(--accent); }
        
        .floating-icons i {
            position: absolute;
            opacity: 0.05;
            color: #fff;
            z-index: -1;
            animation: float 10s infinite alternate;
        }
        @keyframes float { from { transform: translate(0, 0); } to { transform: translate(50px, 50px) rotate(20deg); } }
    </style>
</head>
<body>

<div class="floating-icons">
    <i class="fas fa-database" style="top: 10%; left: 10%; font-size: 5rem;"></i>
    <i class="fas fa-code" style="bottom: 10%; right: 10%; font-size: 7rem;"></i>
    <i class="fas fa-bolt" style="top: 20%; right: 20%; font-size: 4rem;"></i>
</div>

<div class="main-card">
    <div class="text-center">
        <div class="logo">ANTIGRAVITY</div>
        <h2>Enterprise CRUD Generator</h2>
    </div>

    <form id="genForm">
        <div class="mb-4">
            <label class="form-label">Select Database <span class="text-secondary">(Industry Standard)</span></label>
            <select name="db" id="dbSelected" class="form-select" required>
                <option value="">-- Choose a Database --</option>
                <?php foreach($allDatabases as $db) echo "<option value='$db'>$db</option>"; ?>
            </select>
        </div>

        <div class="mb-4">
            <label class="form-label">Choose UI Template</label>
            <div id="themeSelector">
                <div class="theme-badge active" data-val="indigo"><i class="fas fa-gem me-2"></i>Royal Indigo</div>
                <div class="theme-badge" data-val="tailpro"><i class="fas fa-star me-2"></i>TailPro (Reference)</div>
                <div class="theme-badge" data-val="cyber"><i class="fas fa-microchip me-2"></i>Cyber Dark</div>
                <div class="theme-badge" data-val="forest"><i class="fas fa-leaf me-2"></i>Nature Emerald</div>
                <div class="theme-badge" data-val="default"><i class="fas fa-window-maximize me-2"></i>Classic Pro</div>
            </div>
            <input type="hidden" name="theme" id="themeVal" value="indigo">
        </div>

        <div class="mb-5">
            <label class="form-label">UI Reference Link <span class="text-white-50 small">(Optional)</span></label>
            <div class="input-group">
                <span class="input-group-text bg-transparent border-0 text-primary"><i class="fas fa-link"></i></span>
                <input type="text" name="ref_link" id="refLink" class="form-control" placeholder="Paste link (e.g. metronic.com, Soft UI...)">
            </div>
            <p class="small text-muted mt-2">If provided, our system will intelligently adapt the design structure.</p>
        </div>

        <button type="button" onclick="startGeneration()" class="btn-generate">
             <i class="fas fa-wand-magic-sparkles me-2"></i> BUILD FULL PROJECT NOW
        </button>
    </form>

    <div id="status" class="mt-4 text-center d-none">
        <div class="spinner-border text-primary me-2" role="status"></div>
        <span class="h5">Analyzing Database & Crafting UI...</span>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    $('.theme-badge').click(function(){
        $('.theme-badge').removeClass('active');
        $(this).addClass('active');
        $('#themeVal').val($(this).data('val'));
    });

    function startGeneration() {
        const db = $('#dbSelected').val();
        const theme = $('#themeVal').val();
        const ref = $('#refLink').val();

        if(!db) {
            Swal.fire('Error', 'Please select a database first!', 'error');
            return;
        }

        if(ref) {
            Swal.fire({
                title: 'Reference Link Provided',
                text: 'Analyzing the UI reference... Please wait.',
                icon: 'info',
                timer: 2000,
                showConfirmButton: false
            }).then(() => {
                // In actual usage, the user would now tell ME the link, 
                // but since I am acting as the "System", I'll perform the run.
                processGen(db, theme, ref);
            });
        } else {
            processGen(db, theme, '');
        }
    }

    function processGen(db, theme, ref) {
        $('#genForm').addClass('opacity-50');
        $('#status').removeClass('d-none');

        $.ajax({
            url: 'project_Creator.php',
            type: 'GET',
            data: { db: db, theme: theme, ref: ref },
            success: function(data) {
                $('#status').addClass('d-none');
                $('#genForm').removeClass('opacity-50');
                
                Swal.fire({
                    title: 'Mission Accomplished!',
                    html: `Project <b>${db}</b> has been generated with <b>${theme}</b> aesthetics.<br><br><a href="${db}/index.php" target="_blank" class="btn btn-success">Open Dashboard</a>`,
                    icon: 'success'
                });
            },
            error: function() {
                Swal.fire('Opps!', 'Something went wrong during generation.', 'error');
                $('#status').addClass('d-none');
                $('#genForm').removeClass('opacity-50');
            }
        });
    }
</script>

</body>
</html>
