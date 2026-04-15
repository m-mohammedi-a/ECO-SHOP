<#
PowerShell script: push-to-github.ps1
Purpose: Initialize local git repo (if needed), add files, commit, add remote, and push to GitHub.
Usage:
  1) Open PowerShell.
  2) Change directory to your project or run the script from anywhere.
     By default the script uses C:\xampp\htdocs\eco as the repo path; you can pass another path as the first argument.
  3) If needed allow temporary script execution: Set-ExecutionPolicy -Scope Process -ExecutionPolicy Bypass
  4) Run: .\push-to-github.ps1

Notes:
 - This script is interactive: it will ask for the remote URL (HTTPS or SSH) and confirm overwriting an existing remote.
 - It will not collect credentials; pushing via HTTPS will prompt Git to ask for username/PAT when needed.
 - Ensure Git is installed and available in PATH. If using SSH, make sure your SSH key is configured with GitHub.
 - The repository root already contains a .gitignore so sensitive files are excluded by default.
#>

param(
    [string]$RepoPath = "C:\xampp\htdocs\eco",
    [string]$RemoteUrl
)

function Write-Info($m){ Write-Host "[info]" $m -ForegroundColor Cyan }
function Write-Warn($m){ Write-Host "[warn]" $m -ForegroundColor Yellow }
function Write-Err($m){ Write-Host "[error]" $m -ForegroundColor Red }

Write-Info "Start: push-to-github.ps1"
Write-Info "Target repo path: $RepoPath"

if (-not (Get-Command git -ErrorAction SilentlyContinue)){
    Write-Err "Git is not installed or not in PATH."
    Write-Host "Install Git for Windows: https://git-scm.com/download/win" -ForegroundColor Yellow
    exit 2
}

if (-not (Test-Path $RepoPath)){
    Write-Err "Path does not exist: $RepoPath"
    exit 3
}

Push-Location $RepoPath
try{
    # Initialize repo if needed
    $isRepo = (git rev-parse --is-inside-work-tree 2>$null) -eq 'true'
    if (-not $isRepo){
        Write-Info "No git repo found. Initializing..."
        git init
    } else {
        Write-Info "Git repo already initialized."
    }

    # Ensure .gitignore exists
    if (-not (Test-Path ".gitignore")){
        Write-Warn ".gitignore not found in repo root. Consider creating one to avoid committing secrets."
    }

    # Stage changes
    Write-Info "Staging all changes..."
    git add .

    # Check if there is anything to commit
    $status = git status --porcelain
    if (-not [string]::IsNullOrWhiteSpace($status)){
        $commitMsg = Read-Host "Enter commit message (default: Initial commit)"
        if ([string]::IsNullOrWhiteSpace($commitMsg)) { $commitMsg = "Initial commit" }
        git commit -m "$commitMsg"
        Write-Info "Committed changes: $commitMsg"
    } else {
        Write-Info "No changes to commit."
    }

    # Ensure branch main exists / switch
    Write-Info "Setting branch to 'main'..."
    # If there are no commits, git branch -M will fail; check for commits
    $hasCommits = git rev-parse --verify HEAD 2>$null; if ($LASTEXITCODE -ne 0) { $hasCommits = $false } else { $hasCommits = $true }
    if ($hasCommits){
        git branch -M main
    } else {
        # Create an empty initial commit if none exists so branch can be created and pushed
        Write-Warn "Repository has no commits. Creating an initial empty commit to allow pushing."
        git commit --allow-empty -m "Initial empty commit"
        git branch -M main
    }

    # Remote handling
    if (-not $RemoteUrl){
        $RemoteUrl = Read-Host "Enter remote repository URL (HTTPS or SSH), e.g. https://github.com/user/repo.git or git@github.com:user/repo.git"
    }
    if ([string]::IsNullOrWhiteSpace($RemoteUrl)){
        Write-Err "No remote URL provided. Aborting."
        exit 4
    }

    $existingRemote = git remote get-url origin 2>$null
    if ($LASTEXITCODE -eq 0){
        Write-Warn "An 'origin' remote already exists: $existingRemote"
        $ans = Read-Host "Overwrite existing 'origin' remote? (y/N)"
        if ($ans -match '^[Yy]'){
            git remote remove origin
            git remote add origin $RemoteUrl
            Write-Info "Origin remote updated to: $RemoteUrl"
        } else {
            Write-Info "Keeping existing remote. Will attempt to push to it."
            $RemoteUrl = $existingRemote
        }
    } else {
        git remote add origin $RemoteUrl
        Write-Info "Added origin: $RemoteUrl"
    }

    # Push
    Write-Info "Pushing 'main' to origin..."
    git push -u origin main
    if ($LASTEXITCODE -ne 0){
        Write-Err "Push failed. Common reasons: authentication, remote protection rules, or remote has unrelated history."
        Write-Host "If using HTTPS, Git will ask for username and Personal Access Token (PAT) as password." -ForegroundColor Yellow
        Write-Host "If remote already has commits and push is rejected, consider pulling first: git pull --rebase origin main" -ForegroundColor Yellow
        exit 5
    }

    Write-Info "Push succeeded. Repository is on remote: $RemoteUrl"
    Write-Host "Open: $RemoteUrl" -ForegroundColor Green
}
catch{
    Write-Err "An unexpected error occurred: $_"
    exit 10
}
finally{
    Pop-Location
}
