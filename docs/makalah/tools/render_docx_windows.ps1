param(
    [string]$InputPath = (Join-Path $PSScriptRoot '..\MAKALAH_NOCTURNE_BAB_III_IV.docx'),
    [string]$OutputDirectory = (Join-Path $PSScriptRoot '..\qa_render_windows'),
    [switch]$SkipPdfExport
)

$ErrorActionPreference='Stop'
$inputDoc=[System.IO.Path]::GetFullPath($InputPath)
$out=[System.IO.Path]::GetFullPath($OutputDirectory)
[System.IO.Directory]::CreateDirectory($out) | Out-Null
$pdf=Join-Path $out 'MAKALAH_NOCTURNE_BAB_III_IV.pdf'
$tempPdf=Join-Path $out 'qa-fresh-render.pdf'
if(Test-Path -LiteralPath $tempPdf){Remove-Item -LiteralPath $tempPdf -Force}

if(-not $SkipPdfExport){
    $word=$null; $doc=$null
    try {
        $word=New-Object -ComObject Word.Application
        $word.Visible=$false; $word.DisplayAlerts=0
        $doc=$word.Documents.Open($inputDoc,$false,$true)
        # SaveAs2 ke format PDF lebih stabil pada instalasi Word lokal ini
        # daripada ExportAsFixedFormat ketika dokumen berisi tabel panjang.
        $doc.SaveAs2($tempPdf,17)
        $doc.Close($false); $word.Quit(); $doc=$null; $word=$null
    } finally {
        if($doc -ne $null){try{$doc.Close($false)}catch{}}
        if($word -ne $null){try{$word.Quit()}catch{}}
    }
    [System.IO.File]::Copy($tempPdf,$pdf,$true)
    Remove-Item -LiteralPath $tempPdf -Force
}
Write-Output "PDF ready: $pdf"

# Hapus hanya hasil render halaman lama di direktori QA yang sudah di-resolve.
Get-ChildItem -LiteralPath $out -Filter 'page-*.png' -File -ErrorAction SilentlyContinue |
    Remove-Item -Force

Add-Type -AssemblyName System.Runtime.WindowsRuntime
$null=[Windows.Storage.StorageFile,Windows.Storage,ContentType=WindowsRuntime]
$null=[Windows.Data.Pdf.PdfDocument,Windows.Data.Pdf,ContentType=WindowsRuntime]
$null=[Windows.Storage.FileAccessMode,Windows.Storage,ContentType=WindowsRuntime]

$genericAsTask=[System.WindowsRuntimeSystemExtensions].GetMethods() | Where-Object {
    $_.Name -eq 'AsTask' -and $_.IsGenericMethod -and $_.GetParameters().Count -eq 1
} | Select-Object -First 1
$actionAsTask=[System.WindowsRuntimeSystemExtensions].GetMethods() | Where-Object {
    $_.Name -eq 'AsTask' -and -not $_.IsGenericMethod -and $_.GetParameters().Count -eq 1
} | Select-Object -First 1

function Await-Result($operation,[Type]$type){
    $method=$genericAsTask.MakeGenericMethod($type)
    $task=$method.Invoke($null,@($operation))
    $task.Wait()
    return $task.Result
}
function Await-Action($operation){
    $task=$actionAsTask.Invoke($null,@($operation))
    $task.Wait()
}

$pdfFile=Await-Result ([Windows.Storage.StorageFile]::GetFileFromPathAsync($pdf)) ([Windows.Storage.StorageFile])
$pdfDoc=Await-Result ([Windows.Data.Pdf.PdfDocument]::LoadFromFileAsync($pdfFile)) ([Windows.Data.Pdf.PdfDocument])
Write-Output "PDF pages: $($pdfDoc.PageCount)"
for($i=0;$i -lt $pdfDoc.PageCount;$i++){
    $page=$pdfDoc.GetPage($i)
    try {
        $png=Join-Path $out ('page-{0:D2}.png' -f ($i+1))
        $memory=New-Object Windows.Storage.Streams.InMemoryRandomAccessStream
        try {
            Await-Action ($page.RenderToStreamAsync($memory))
            $memory.Seek(0)
            $source=[System.IO.WindowsRuntimeStreamExtensions]::AsStreamForRead($memory)
            $target=[System.IO.File]::Open($png,[System.IO.FileMode]::Create,[System.IO.FileAccess]::Write)
            try{$source.CopyTo($target)}finally{$target.Dispose();$source.Dispose()}
        } finally { $memory.Dispose() }
        Write-Output "Rendered page $($i+1)"
    } finally { $page.Dispose() }
}
Write-Output "Rendered $($pdfDoc.PageCount) pages to $out"
