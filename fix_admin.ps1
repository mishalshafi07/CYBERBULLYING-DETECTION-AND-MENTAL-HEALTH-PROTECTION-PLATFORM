$files = @(
    "dashboard.php",
    "resources.php",
    "mindcare.php",
    "report_incident.php",
    "result.php",
    "whats_new.php",
    "wellness.php",
    "track_complaint.php"
)

foreach ($file in $files) {
    $path = "c:\xampp\htdocs\projectfinal\$file"
    if (Test-Path $path) {
        $content = Get-Content -Raw $path
        $search = '<a href="admin_dashboard.php" class="btn-neon" style="position: absolute; top: 2rem; right: 2rem; font-size: 0.7rem; padding: 0.5rem 1rem; z-index: 100;"><i class="fas fa-user-crown"></i> ADMIN COMMAND</a>'
        $replace = "<?php if (isset(`$_SESSION['role']) && `$_SESSION['role'] === 'Admin'): ?>`n            <a href=`"admin_dashboard.php`" class=`"btn-neon`" style=`"position: absolute; top: 2rem; right: 2rem; font-size: 0.7rem; padding: 0.5rem 1rem; z-index: 100;`"><i class=`"fas fa-user-crown`"></i> ADMIN COMMAND</a>`n            <?php endif; ?>"
        
        if ($content -match "ADMIN COMMAND" -and $content -notmatch "isset\(`\\`$_SESSION\['role'\]\)") {
            $newContent = $content.Replace($search, $replace)
            Set-Content -Path $path -Value $newContent
            Write-Host "Updated $file"
        }
    }
}
