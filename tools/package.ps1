# Run in a clean checkout after staging the release. The output must be a new file.
# Ship static aliases for HTML cached by installations predating versioned filenames.
param([Parameter(Mandatory)][string]$Destination,[switch]$WordPressOrg)
$ErrorActionPreference='Stop'
Add-Type -AssemblyName System.IO.Compression.FileSystem
$root=Split-Path -Parent $PSScriptRoot
$header=Get-Content -LiteralPath (Join-Path $root 'smartbeaver.php') -Raw
$version=[regex]::Match($header,'(?m)^\s*\* Version:\s*(\d+\.\d+\.\d+)\s*$').Groups[1].Value
if(!$version){throw 'Missing plugin version'}
$paths=@(git -C $root ls-files)
if($LASTEXITCODE -ne 0){throw 'Cannot determine tracked files'}
$entries=[ordered]@{}
$aliases=0
foreach($name in $paths){
    if($name -match '^(assets/|tools/|tests/|\.)'){continue}
    if($name -notmatch '^(?:svg-lib/[\w/-]+\.php|svg-lib/(?:LICENSE|NOTICE)\.txt|[\w.-]+)$' -or $name.Contains('..')){throw "Review unexpected path $name"}
    if($name -in @('Anleitung.md','CREDITS.md','PERFORMANCE.md','SETTINGS-SCREENSHOTS.md')){continue}
    if($WordPressOrg -and $name -like 'release-history.*'){continue}
    if($WordPressOrg -and $name -in @('updates.php','release-history.php','README.md','CHANGELOG.md')){continue}
    $source=Join-Path $root $name
    if($WordPressOrg){
        $alternative=Join-Path $root ('tools/wordpress-org/'+$name)
        if(Test-Path -LiteralPath $alternative -PathType Leaf){$source=$alternative}
    }
    if(!(Test-Path -LiteralPath $source -PathType Leaf)){throw "Missing $name"}
    $entries.Add($name,$source)
    if(!$WordPressOrg -and $name -match '\.(css|js)$'){
        $plain=$name -replace ('\.'+[regex]::Escape($version)+'(?=(?:\.min)?\.(?:css|js)$)'),''
        if($plain -eq $name -or $plain -match '\.\d+\.\d+\.\d+\.'){throw "Incorrect release version in $name"}
        $entries.Add($plain,$source)
        $aliases++
        # Older cached pages still use these paths. The viewer accepts the original gallery markup.
        if($plain -in @('cleanup.js','cleanup.css')){continue}
        foreach($old in '2.3.11','2.3.10','2.3.9','2.3.8','2.3.7','2.3.6','2.3.5','2.3.4','2.3.3','2.3.2','2.3.1'){
            if($plain -eq 'preview-guard.js' -and $old -ne '2.3.11'){continue}
            if($old -in @('2.3.2','2.3.1') -and $plain -in @('folder-lightbox.css','folder-lightbox.js','folder-photoswipe.js')){continue}
            if($old -eq '2.3.1' -and $plain -in @('folder-gallery.css','filebird-migration.js')){continue}
            $entries.Add($name.Replace(".$version.",".$old."),$source)
            $aliases++
        }
    }
}
if((!$aliases -and !$WordPressOrg) -or !$entries.Contains('smartbeaver.php')){throw 'Incomplete release'}
$zip=[IO.Compression.ZipFile]::Open([IO.Path]::GetFullPath($Destination),'Create')
try{
    foreach($name in $entries.Keys){
        [void][IO.Compression.ZipFileExtensions]::CreateEntryFromFile($zip,$entries[$name],"smartbeaver/$name",[IO.Compression.CompressionLevel]::Optimal)
    }
}finally{$zip.Dispose()}
Write-Output "SmartBeaver $version, $($entries.Count) files including $aliases legacy paths"
