# Run in a clean checkout after staging the release. The output must be a new file.
# Ship static aliases for HTML cached by installations predating versioned filenames.
param([Parameter(Mandatory)][string]$Destination)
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
    $source=Join-Path $root $name
    if(!(Test-Path -LiteralPath $source -PathType Leaf)){throw "Missing $name"}
    $entries.Add($name,$source)
    if($name -match '\.(css|js)$'){
        $plain=$name -replace ('\.'+[regex]::Escape($version)+'(?=(?:\.min)?\.(?:css|js)$)'),''
        if($plain -eq $name -or $plain -match '\.\d+\.\d+\.\d+\.'){throw "Incorrect release version in $name"}
        $entries.Add($plain,$source)
        $aliases++
        # All existing assets remain byte-identical. Only include aliases that existed.
        if($version -eq '2.3.3' -and $plain -notin @('folder-lightbox.css','folder-lightbox.js','folder-photoswipe.js')){
            $entries.Add($name.Replace('.2.3.3.','.2.3.2.'),$source)
            $aliases++
            if($plain -notin @('folder-gallery.css','filebird-migration.js')){
                $entries.Add($name.Replace('.2.3.3.','.2.3.1.'),$source)
                $aliases++
            }
        }
    }
}
if(!$aliases -or !$entries.Contains('smartbeaver.php')){throw 'Incomplete release'}
$zip=[IO.Compression.ZipFile]::Open([IO.Path]::GetFullPath($Destination),'Create')
try{
    foreach($name in $entries.Keys){
        [void][IO.Compression.ZipFileExtensions]::CreateEntryFromFile($zip,$entries[$name],"smartbeaver/$name",[IO.Compression.CompressionLevel]::Optimal)
    }
}finally{$zip.Dispose()}
Write-Output "SmartBeaver $version, $($entries.Count) files including $aliases legacy paths"
