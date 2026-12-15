param(
    [string]$OutputPath = (Join-Path $PSScriptRoot '..\MAKALAH_NOCTURNE_BAB_III_IV.docx')
)

$ErrorActionPreference = 'Stop'
$base = [System.IO.Path]::GetFullPath((Join-Path $PSScriptRoot '..'))
$output = [System.IO.Path]::GetFullPath($OutputPath)
$chapterFiles = @(
    (Join-Path $base 'BAB_III_PERANCANGAN_SISTEM.md'),
    (Join-Path $base 'BAB_IV_PENUTUP.md')
)

function Clean-Inline([string]$text) {
    $text = $text -replace '\*\*([^*]+)\*\*','$1'
    $text = $text -replace '\*([^*]+)\*','$1'
    $text = $text -replace '`([^`]+)`','$1'
    return $text
}

function Add-Paragraph($doc, [string]$text, [string]$style = 'Normal', [int]$alignment = 3, [bool]$keepNext = $false) {
    $range = $doc.Content
    $range.Collapse(0)
    $p = $doc.Paragraphs.Add($range)
    $p.Range.Text = (Clean-Inline $text)
    try { $p.Style = $style } catch {}
    $p.Alignment = $alignment
    $p.Format.KeepWithNext = if($keepNext){-1}else{0}
    $p.Range.InsertParagraphAfter()
    return $p
}

function Add-Equation($doc, [string]$linear) {
    $p = Add-Paragraph $doc $linear 'Normal' 1 $false
    $p.Format.SpaceBefore = 6
    $p.Format.SpaceAfter = 8
    try {
        $mathRange = $p.Range.Duplicate
        $mathRange.End = $mathRange.End - 1
        $null = $doc.OMaths.Add($mathRange)
    } catch {
        # Keep the readable UnicodeMath linear form if Word cannot build it.
    }
}

function Add-TableFromRows($doc, $rows) {
    if ($rows.Count -lt 2) { return }
    $headers = $rows[0]
    $body = if($rows.Count -gt 2){$rows[2..($rows.Count-1)]}else{@()}
    $range = $doc.Content; $range.Collapse(0)
    $table = $doc.Tables.Add($range, 1 + $body.Count, $headers.Count)
    $table.Style = 'Table Grid'
    $table.AllowAutoFit = $true
    $table.AutoFitBehavior(2)
    $table.Rows.Item(1).HeadingFormat = -1
    for($c=1;$c -le $headers.Count;$c++){
        $cell=$table.Cell(1,$c)
        $cell.Range.Text=(Clean-Inline $headers[$c-1])
        $cell.Range.Font.Bold=-1
        $cell.Range.Font.Color=16777215
        $cell.Shading.BackgroundPatternColor=5255450
        $cell.VerticalAlignment=1
    }
    for($r=0;$r -lt $body.Count;$r++){
        for($c=0;$c -lt $headers.Count;$c++){
            $cell=$table.Cell($r+2,$c+1)
            $cell.Range.Text=(Clean-Inline ([string]$body[$r][$c]))
            $cell.VerticalAlignment=1
            if(($r % 2)-eq 1){$cell.Shading.BackgroundPatternColor=15921906}
        }
    }
    $table.Range.Font.Name='Times New Roman'
    # Tabel panjang perlu cukup ringkas agar caption tidak terpisah sendirian.
    $table.Range.Font.Size=if($body.Count -gt 20){7.5}else{8.5}
    $table.Range.ParagraphFormat.SpaceAfter=0
    $table.Range.ParagraphFormat.LineSpacingRule=0
    foreach($row in $table.Rows){ $row.AllowBreakAcrossPages=0 }
    $after = $doc.Content; $after.Collapse(0); $after.InsertParagraphAfter()
}

function Parse-TableRow([string]$line) {
    $trim=$line.Trim().Trim('|')
    return @($trim -split '\|' | ForEach-Object {$_.Trim()})
}

function Add-Image($doc, [string]$relativePath, [string]$altText) {
    $path=[System.IO.Path]::GetFullPath((Join-Path $base $relativePath))
    if(-not (Test-Path -LiteralPath $path)){ return }
    # Spacer tipis menjaga bagian atas gambar tetap berada di area cetak saat
    # Word memindahkan paragraf gambar ke awal halaman berikutnya.
    $spacerRange=$doc.Content; $spacerRange.Collapse(0)
    $spacer=$doc.Paragraphs.Add($spacerRange)
    $spacer.Format.FirstLineIndent=0
    $spacer.Format.SpaceBefore=0
    $spacer.Format.SpaceAfter=0
    $spacer.Format.LineSpacingRule=4
    $spacer.Format.LineSpacing=4
    $spacer.Range.Font.Size=4
    $spacer.Range.InsertParagraphAfter()
    $range=$doc.Content; $range.Collapse(0)
    $p=$doc.Paragraphs.Add($range)
    $p.Alignment=1
    $p.Format.KeepWithNext=-1
    $p.Format.FirstLineIndent=0
    $p.Format.LeftIndent=0
    $p.Format.RightIndent=0
    $p.Format.SpaceBefore=0
    $p.Format.SpaceAfter=0
    $p.Format.LineSpacingRule=0
    # Sisipkan gambar pada posisi awal paragraf, bukan pada seluruh Range
    # yang juga memuat paragraph mark. Mengganti paragraph mark dapat
    # menempelkan gambar ke paragraf sebelumnya dan memotongnya di batas halaman.
    $imageRange=$p.Range.Duplicate
    $imageRange.Collapse(1)
    $shape=$doc.InlineShapes.AddPicture($path,$false,$true,$imageRange)
    $shape.LockAspectRatio=-1
    # Diagram vertikal perlu menyisakan ruang aman untuk caption dan footer.
    $maxWidth=360
    if($shape.Width -gt $maxWidth){$shape.Width=$maxWidth}
    try{$shape.AlternativeText=$altText}catch{}
    $p.Range.InsertParagraphAfter()
}

$equations = @(
    'rbar_u = 1/|I_u| sum_(i in I_u) r_(u,i)',
    'sim_P(u,v) = (sum_(i in I_uv) (r_(u,i)-rbar_(u,uv))(r_(v,i)-rbar_(v,uv)))/(sqrt(sum_(i in I_uv)(r_(u,i)-rbar_(u,uv))^2) sqrt(sum_(i in I_uv)(r_(v,i)-rbar_(v,uv))^2))',
    'sim(u,v) = sim_P(u,v) n_uv/(n_uv+lambda)',
    'rhat_(u,j) = clamp_[1,10](rbar_u + (sum_(v in N_u(j)) sim(u,v)(r_(v,j)-rbar_v))/(sum_(v in N_u(j)) |sim(u,v)|))',
    'rhat_(U1,D) = 7 + (0.230769(9-7.5))/|0.230769| = 8.5',
    'idf(t) = ln((N+1)/(df_t+1))',
    'w_(i,t) = tf_(i,t) * idf(t)',
    'q_(u,i) = max(0,r_(u,i)-6),   r_(u,i) >= 7',
    'p_(u,t) = (sum_(i in L_u) q_(u,i)w_(i,t))/(sum_(i in L_u) q_(u,i))',
    'CBF(u,j) = cos(p_u,w_j) = (sum_t p_(u,t)w_(j,t))/(sqrt(sum_t p_(u,t)^2) sqrt(sum_t w_(j,t)^2))',
    'CBF = ((2.8*1)+(1*2))/(sqrt(2.8^2+1^2) sqrt(1^2+2^2)) = 4.8/(sqrt(8.84) sqrt(5)) = 0.7220',
    'CF_(u,j) = (rhat_(u,j)-1)/9',
    'w_CF(u,j) = b_CF * min(1,|I_u|/R_full) * min(1,support(u,j)/S_full)',
    'score_(u,j) = w_CF(u,j)CF_(u,j) + (1-w_CF(u,j))CBF_(u,j)',
    'pop(j) = clamp_[0,1](0.75(rating_j/10) + 0.25 min(1,ln(1+count_j)/ln(101)))'
)
$eqIndex=0

$word=$null; $doc=$null
try {
    $word=New-Object -ComObject Word.Application
    $word.Visible=$false
    $word.DisplayAlerts=0
    $doc=$word.Documents.Add()

    foreach($section in $doc.Sections){
        $section.PageSetup.PaperSize=2
        $section.PageSetup.Orientation=0
        $section.PageSetup.TopMargin=$word.InchesToPoints(0.85)
        $section.PageSetup.BottomMargin=$word.InchesToPoints(1.15)
        $section.PageSetup.LeftMargin=$word.InchesToPoints(1.05)
        $section.PageSetup.RightMargin=$word.InchesToPoints(0.9)
        $footer=$section.Footers.Item(1)
        $footer.Range.Text=''
        $footer.Range.ParagraphFormat.Alignment=2
        $footer.Range.ParagraphFormat.FirstLineIndent=0
        $footer.PageNumbers.Add(2,$true) | Out-Null
    }

    $normal=$doc.Styles.Item('Normal')
    $normal.Font.Name='Times New Roman'; $normal.Font.Size=12; $normal.Font.Color=0
    $normal.ParagraphFormat.Alignment=3
    $normal.ParagraphFormat.LineSpacingRule=1
    $normal.ParagraphFormat.SpaceAfter=6
    $normal.ParagraphFormat.FirstLineIndent=$word.CentimetersToPoints(1.0)
    foreach($name in @('Title','Heading 1','Heading 2','Heading 3')){
        $s=$doc.Styles.Item($name); $s.Font.Name='Times New Roman'; $s.Font.Color=0
        $s.Font.Bold=-1; $s.ParagraphFormat.KeepWithNext=-1
    }
    $doc.Styles.Item('Title').Font.Size=16
    $doc.Styles.Item('Heading 1').Font.Size=14
    $doc.Styles.Item('Heading 2').Font.Size=12
    $doc.Styles.Item('Heading 3').Font.Size=12
    $doc.Styles.Item('Heading 1').ParagraphFormat.SpaceBefore=12
    $doc.Styles.Item('Heading 1').ParagraphFormat.SpaceAfter=10
    $doc.Styles.Item('Heading 2').ParagraphFormat.SpaceBefore=10
    $doc.Styles.Item('Heading 2').ParagraphFormat.SpaceAfter=6
    $doc.Styles.Item('Heading 3').ParagraphFormat.SpaceBefore=8
    $doc.Styles.Item('Heading 3').ParagraphFormat.SpaceAfter=5

    $p=Add-Paragraph $doc 'PENERAPAN METODE HYBRID USER-BASED COLLABORATIVE FILTERING DAN CONTENT-BASED FILTERING PADA SISTEM REKOMENDASI ANIME' 'Title' 1 $false
    $p.Format.SpaceBefore=$word.CentimetersToPoints(4.2)
    $p.Format.SpaceAfter=$word.CentimetersToPoints(1.0)
    $sub=Add-Paragraph $doc 'Dokumentasi BAB III dan BAB IV Berdasarkan Implementasi Aktual NOCTURNE' 'Normal' 1 $false
    $sub.Range.Font.Bold=-1; $sub.Range.Font.Size=13; $sub.Format.FirstLineIndent=0
    $meta=Add-Paragraph $doc 'Audit source code dan snapshot data read-only tanggal 23 November 2026' 'Normal' 1 $false
    $meta.Range.Font.Italic=-1; $meta.Format.FirstLineIndent=0
    $scope=Add-Paragraph $doc 'Dokumen ini tidak memuat BAB I, BAB II, atau daftar pustaka.' 'Normal' 1 $false
    $scope.Format.FirstLineIndent=0
    $doc.Paragraphs.Add().Range.InsertBreak(7)

    $tocTitle=Add-Paragraph $doc 'DAFTAR ISI' 'Normal' 1 $false
    $tocTitle.Range.Font.Size=14; $tocTitle.Range.Font.Bold=-1; $tocTitle.Format.FirstLineIndent=0
    $tocPlaceholder=Add-Paragraph $doc '[[TOC]]' 'Normal' 0 $false
    $tocPlaceholder.Format.FirstLineIndent=0
    $doc.Paragraphs.Add().Range.InsertBreak(7)

    $firstChapter=$true
    foreach($file in $chapterFiles){
        $lines=Get-Content -Encoding UTF8 -LiteralPath $file
        $i=0; $paragraphBuffer=@()
        function Flush-Buffer {
            if($script:paragraphBuffer.Count -gt 0){
                $text=($script:paragraphBuffer -join ' ').Trim()
                if($text){Add-Paragraph $doc $text 'Normal' 3 $false | Out-Null}
                $script:paragraphBuffer=@()
            }
        }
        $script:paragraphBuffer=@()
        while($i -lt $lines.Count){
            $line=$lines[$i]
            if($line -match '^# (.+)$'){
                Flush-Buffer
                $chapterHeading=Add-Paragraph $doc $matches[1] 'Heading 1' 1 $false
                $firstChapter=$false
                $i++; continue
            }
            if($line -match '^## (.+)$'){Flush-Buffer; Add-Paragraph $doc $matches[1] 'Heading 2' 0 $true | Out-Null; $i++; continue}
            if($line -match '^### (.+)$'){
                Flush-Buffer
                $headingText = $matches[1]
                if($headingText -eq '3.3.2 Kebutuhan Nonfungsional'){
                    $breakRange = $doc.Content
                    $breakRange.Collapse(0)
                    $breakRange.InsertBreak(7)
                }
                $headingParagraph = Add-Paragraph $doc $headingText 'Heading 3' 0 $true
                $i++
                continue
            }
            if($line -match '^!\[([^\]]*)\]\(([^)]+)\)$'){
                Flush-Buffer; Add-Image $doc $matches[2] $matches[1]; $i++; continue
            }
            if($line -eq '\['){
                Flush-Buffer
                while($i -lt $lines.Count -and $lines[$i] -ne '\]'){$i++}
                if($eqIndex -lt $equations.Count){Add-Equation $doc $equations[$eqIndex]; $eqIndex++}
                $i++; continue
            }
            if($line -match '^\|'){
                Flush-Buffer; $tableLines=@()
                while($i -lt $lines.Count -and $lines[$i] -match '^\|'){$tableLines+=,(Parse-TableRow $lines[$i]);$i++}
                Add-TableFromRows $doc $tableLines
                continue
            }
            if($line -match '^\d+\.\s+(.+)$'){
                Flush-Buffer; $p=Add-Paragraph $doc $matches[1] 'Normal' 0 $false
                $p.Range.ListFormat.ApplyNumberDefault(); $p.Format.FirstLineIndent=0
                $i++; continue
            }
            if($line -match '^`\[Gambar'){
                Flush-Buffer; $p=Add-Paragraph $doc ($line.Trim('`')) 'Normal' 1 $false
                $p.Range.Font.Italic=-1; $p.Format.FirstLineIndent=0
                $i++; continue
            }
            if($line -match '^\*\*Gambar'){
                Flush-Buffer; $p=Add-Paragraph $doc $line 'Normal' 1 $false
                $p.Range.Font.Italic=-1; $p.Format.FirstLineIndent=0; $p.Format.SpaceAfter=8
                # Tambahan paragraph mark mencegah caption dua baris berbagi
                # baseline dengan paragraf isi ketika ruang halaman menipis.
                $p.Range.InsertParagraphAfter()
                $i++; continue
            }
            if($line -match '^\*\*Tabel'){
                Flush-Buffer; $p=Add-Paragraph $doc $line 'Normal' 1 $true
                $p.Range.Font.Bold=-1; $p.Format.FirstLineIndent=0
                $i++; continue
            }
            if([string]::IsNullOrWhiteSpace($line)){Flush-Buffer; $i++; continue}
            $script:paragraphBuffer += $line.Trim(); $i++
        }
        Flush-Buffer
        Remove-Item Function:\Flush-Buffer -ErrorAction SilentlyContinue
    }

    $tocRange=$doc.Content.Duplicate
    $tocFind=$tocRange.Find
    $tocFind.Text='[[TOC]]'
    if($tocFind.Execute()){
        $tocRange.Text=''
        $toc=$doc.TablesOfContents.Add($tocRange,$true,1,3,$false,'',$true,$true,'',$true,$true,$true)
        $doc.Repaginate()
        $toc.Update()
        $toc.UpdatePageNumbers()
    }
    foreach($field in $doc.Fields){try{$field.Update()|Out-Null}catch{}}
    # Normal diatur justified setelah footer dibuat. Tegaskan kembali format
    # footer agar nomor halaman tidak ikut justified atau menabrak isi.
    foreach($section in $doc.Sections){
        $footer=$section.Footers.Item(1)
        $footer.Range.ParagraphFormat.Alignment=2
        $footer.Range.ParagraphFormat.FirstLineIndent=0
        $footer.Range.ParagraphFormat.SpaceBefore=0
        $footer.Range.ParagraphFormat.SpaceAfter=0
    }
    try{$doc.BuiltInDocumentProperties.Item('Author').Value=''}catch{}
    try{$doc.BuiltInDocumentProperties.Item('Last author').Value=''}catch{}
    [System.IO.Directory]::CreateDirectory([System.IO.Path]::GetDirectoryName($output)) | Out-Null
    $doc.SaveAs2($output,16)
    $doc.Close($false)
    $word.Quit()
    Write-Output "Created $output"
} finally {
    if($doc -ne $null){try{$doc.Close($false)}catch{}}
    if($word -ne $null){try{$word.Quit()}catch{}}
}
