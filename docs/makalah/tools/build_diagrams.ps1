param(
    [string]$OutputDirectory = (Join-Path $PSScriptRoot '..\diagrams')
)

Add-Type -AssemblyName System.Drawing

$OutputDirectory = [System.IO.Path]::GetFullPath($OutputDirectory)
[System.IO.Directory]::CreateDirectory($OutputDirectory) | Out-Null

function New-PenWithArrow([System.Drawing.Color]$color, [float]$width = 4) {
    $pen = [System.Drawing.Pen]::new($color, $width)
    $cap = [System.Drawing.Drawing2D.AdjustableArrowCap]::new(6, 8, $true)
    $pen.CustomEndCap = $cap
    return $pen
}

function Draw-Box($g, [System.Drawing.RectangleF]$rect, [string]$text, [string]$kind = 'normal') {
    $fill = switch ($kind) {
        'actor' { [System.Drawing.Color]::FromArgb(231, 238, 248) }
        'decision' { [System.Drawing.Color]::FromArgb(255, 244, 214) }
        'data' { [System.Drawing.Color]::FromArgb(229, 242, 234) }
        'service' { [System.Drawing.Color]::FromArgb(239, 234, 247) }
        default { [System.Drawing.Color]::White }
    }
    $border = [System.Drawing.Color]::FromArgb(50, 64, 78)
    $brush = [System.Drawing.SolidBrush]::new($fill)
    $pen = [System.Drawing.Pen]::new($border, 3)
    $path = [System.Drawing.Drawing2D.GraphicsPath]::new()
    $radius = 18.0
    $path.AddArc($rect.X, $rect.Y, $radius, $radius, 180, 90)
    $path.AddArc($rect.Right-$radius, $rect.Y, $radius, $radius, 270, 90)
    $path.AddArc($rect.Right-$radius, $rect.Bottom-$radius, $radius, $radius, 0, 90)
    $path.AddArc($rect.X, $rect.Bottom-$radius, $radius, $radius, 90, 90)
    $path.CloseFigure()
    $g.FillPath($brush, $path)
    $g.DrawPath($pen, $path)
    $fontSize = if ($text.Length -gt 90) { 14 } elseif ($text.Length -gt 55) { 16 } else { 19 }
    $font = [System.Drawing.Font]::new('Aptos', $fontSize, [System.Drawing.FontStyle]::Regular)
    $format = [System.Drawing.StringFormat]::new()
    $format.Alignment = [System.Drawing.StringAlignment]::Center
    $format.LineAlignment = [System.Drawing.StringAlignment]::Center
    $format.Trimming = [System.Drawing.StringTrimming]::EllipsisWord
    $g.DrawString($text, $font, [System.Drawing.Brushes]::Black, $rect, $format)
    $format.Dispose(); $font.Dispose(); $path.Dispose(); $pen.Dispose(); $brush.Dispose()
}

function Draw-Arrow($g, [float]$x1, [float]$y1, [float]$x2, [float]$y2) {
    $pen = New-PenWithArrow ([System.Drawing.Color]::FromArgb(83, 99, 116)) 4
    $g.DrawLine($pen, $x1, $y1, $x2, $y2)
    $pen.Dispose()
}

function Save-Canvas([string]$name, [string]$title, [scriptblock]$draw, [int]$width = 2400, [int]$height = 1500) {
    $bitmap = [System.Drawing.Bitmap]::new($width, $height)
    $bitmap.SetResolution(160, 160)
    $g = [System.Drawing.Graphics]::FromImage($bitmap)
    $g.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::AntiAlias
    $g.TextRenderingHint = [System.Drawing.Text.TextRenderingHint]::ClearTypeGridFit
    $g.Clear([System.Drawing.Color]::FromArgb(248, 249, 251))
    $titleFont = [System.Drawing.Font]::new('Aptos Display', 34, [System.Drawing.FontStyle]::Bold)
    $g.DrawString($title, $titleFont, [System.Drawing.Brushes]::Black, 90, 55)
    $titleFont.Dispose()
    & $draw $g $width $height
    $path = Join-Path $OutputDirectory $name
    $bitmap.Save($path, [System.Drawing.Imaging.ImageFormat]::Png)
    $g.Dispose(); $bitmap.Dispose()
}

function Draw-VerticalFlow($g, $items, [float]$x, [float]$top, [float]$boxWidth, [float]$boxHeight, [float]$gap) {
    for ($i=0; $i -lt $items.Count; $i++) {
        $y = $top + $i * ($boxHeight + $gap)
        $kind = if ($items[$i] -is [array]) { $items[$i][1] } else { 'normal' }
        $text = if ($items[$i] -is [array]) { $items[$i][0] } else { $items[$i] }
        Draw-Box $g ([System.Drawing.RectangleF]::new($x,$y,$boxWidth,$boxHeight)) $text $kind
        if ($i -lt $items.Count-1) { Draw-Arrow $g ($x+$boxWidth/2) ($y+$boxHeight) ($x+$boxWidth/2) ($y+$boxHeight+$gap-8) }
    }
}

Save-Canvas '01-arsitektur-sistem.png' 'Arsitektur Sistem NOCTURNE' {
    param($g,$w,$h)
    $cols = @(
        @(@('Guest','actor'),@('User','actor'),@('Admin','actor')),
        @(@('React 19 dan TypeScript','normal'),@('Inertia.js 3','normal'),@('Navigasi responsif','normal')),
        @(@('Routes dan Middleware Laravel 13','service'),@('Controllers dan Eloquent Models','service'),@('Recommendation Services','service')),
        @(@('MariaDB atau MySQL','data'),@('Laravel Queue Jobs','data'),@('Laporan penelitian JSON','data'))
    )
    $xs=@(100,680,1260,1840); $bw=430; $bh=150; $top=260; $gap=160
    for($c=0;$c -lt 4;$c++){ for($r=0;$r -lt 3;$r++){ $y=$top+$r*($bh+$gap); Draw-Box $g ([Drawing.RectangleF]::new($xs[$c],$y,$bw,$bh)) $cols[$c][$r][0] $cols[$c][$r][1] } }
    for($c=0;$c -lt 3;$c++){ for($r=0;$r -lt 3;$r++){ $y=$top+$r*($bh+$gap)+$bh/2; Draw-Arrow $g ($xs[$c]+$bw) $y ($xs[$c+1]-18) $y } }
}

Save-Canvas '02-alur-rekomendasi.png' 'Alur Proses Rekomendasi' {
    param($g,$w,$h)
    $items=@(
      @('Validasi User aktif dan role user','decision'),
      @('Ambil atau bangun vektor konten','service'),
      @('Bentuk matriks rating dan tetangga UBCF','normal'),
      @('Bentuk profil CBF dari rating dan preferensi','normal'),
      @('Filter kandidat publik belum dinilai dan tidak di-hide','decision'),
      @('Hitung CF CBF bobot adaptif atau popularity fallback','service'),
      @('Urutkan skor dan ambil Top N','normal'),
      @('Ganti rekomendasi User dalam transaksi','data')
    )
    Draw-VerticalFlow $g $items 600 175 1200 112 48
}

Save-Canvas '03-use-case.png' 'Use Case NOCTURNE' {
    param($g,$w,$h)
    $actors=@(@('Guest','actor'),@('User','actor'),@('Admin','actor'))
    $guest=@('Home dan katalog','Detail anime','Registrasi dan login')
    $user=@('Preferensi genre','Rating 1 sampai 10','Watchlist dan favorit','Hide anime','Rekomendasi personal')
    $admin=@('Kelola katalog dan genre','Kelola status User','Impor CSV','Konfigurasi dan rebuild model','Modul penelitian dan laporan')
    $groups=@($guest,$user,$admin)
    for($c=0;$c -lt 3;$c++){
      $x=120+$c*760; Draw-Box $g ([Drawing.RectangleF]::new($x,180,520,120)) $actors[$c][0] 'actor'
      for($r=0;$r -lt $groups[$c].Count;$r++){
        $y=390+$r*185; Draw-Box $g ([Drawing.RectangleF]::new($x,$y,520,125)) $groups[$c][$r] 'normal'
        if($r -eq 0){Draw-Arrow $g ($x+260) 300 ($x+260) ($y-10)}else{Draw-Arrow $g ($x+260) ($y-60) ($x+260) ($y-10)}
      }
    }
}

Save-Canvas '04-activity-autentikasi.png' 'Activity Registrasi dan Login' {
    param($g,$w,$h)
    $items=@(
      @('Guest memilih registrasi atau login','actor'),
      @('Validasi data registrasi atau kredensial Fortify','decision'),
      @('Registrasi membuat User aktif dan onboarding pending','service'),
      @('Autentikasi akun dan periksa status aktif','decision'),
      @('Arahkan berdasarkan role','decision'),
      @('Dashboard User atau Dashboard Admin','data')
    ); Draw-VerticalFlow $g $items 580 220 1240 130 65
}

Save-Canvas '05-activity-rating.png' 'Activity Pemberian Rating' {
    param($g,$w,$h)
    $items=@(
      @('Muat anime publik dan rating milik User','normal'),
      @('User memilih nilai 1 sampai 10 maksimal 100 perubahan','actor'),
      @('Validasi dan urutkan ID anime','decision'),
      @('Transaksi dan lock seluruh baris anime','service'),
      @('Update rating yang berubah dan agregat komunitas','data'),
      @('Commit transaksi','service'),
      @('Satu dispatch setelah commit jika ada perubahan','decision')
    ); Draw-VerticalFlow $g $items 560 185 1280 125 48
}

Save-Canvas '06-activity-pembaruan-rekomendasi.png' 'Activity Pembaruan Rekomendasi' {
    param($g,$w,$h)
    $items=@(
      @('Perubahan rating preferensi atau hide','actor'),
      @('Buat token pending dan dispatch setelah commit','service'),
      @('Worker mengambil job queue recommendations','data'),
      @('WithoutOverlapping untuk User yang sama','decision'),
      @('HybridRecommender menghitung dan menyimpan Top N','service'),
      @('Bersihkan pending jika token masih sama','normal'),
      @('Retry 5 kali dengan backoff jika gagal','decision')
    ); Draw-VerticalFlow $g $items 560 185 1280 125 48
}

Save-Canvas '07-activity-admin-katalog.png' 'Activity Pengelolaan Katalog Admin' {
    param($g,$w,$h)
    $left=@(@('Admin mengisi form katalog','actor'),@('Validasi metadata dan status publikasi','decision'),@('Simpan anime dan relasi metadata','data'))
    $right=@(@('Admin mengunggah CSV','actor'),@('Validasi header ukuran dan baris','decision'),@('Normalisasi dan transaksi per baris','data'))
    Draw-VerticalFlow $g $left 240 300 780 170 120
    Draw-VerticalFlow $g $right 1380 300 780 170 120
    Draw-Arrow $g 630 1160 1200 1290; Draw-Arrow $g 1770 1160 1200 1290
    Draw-Box $g ([Drawing.RectangleF]::new(780,1290,840,140)) 'Tinjau katalog dan jadwalkan rebuild bila diperlukan' 'service'
}

Save-Canvas '08-class-diagram.png' 'Class Diagram Komponen Rekomendasi' {
    param($g,$w,$h)
    $nodes=@(
      @{x=100;y=210;t='Controllers`nRatingController`nRatingCenterV17Controller`nPreferenceController`nRecommendationController';k='actor'},
      @{x=830;y=210;t='RecommendationRefreshQueue`ndispatch pending';k='service'},
      @{x=1560;y=210;t='RefreshUserRecommendations`nhandle failed middleware';k='service'},
      @{x=830;y=650;t='HybridRecommender`nconfig generateForUser rebuildAll';k='service'},
      @{x=100;y=1050;t='Models`nUser Anime UserRating Recommendation';k='data'},
      @{x=830;y=1050;t='ContentVectorBuilder`nrebuild vectors similarities';k='normal'},
      @{x=1560;y=1050;t='Math`npearson cosine clamp';k='normal'}
    )
    foreach($n in $nodes){Draw-Box $g ([Drawing.RectangleF]::new($n.x,$n.y,640,250)) ($n.t -replace '`n',"`n") $n.k}
    Draw-Arrow $g 740 335 812 335; Draw-Arrow $g 1470 335 1542 335; Draw-Arrow $g 1880 460 1150 632
    Draw-Arrow $g 830 775 620 1032; Draw-Arrow $g 1150 900 1150 1032; Draw-Arrow $g 1470 775 1810 1032
}

Save-Canvas '09-erd.png' 'Entity Relationship Diagram Inti' {
    param($g,$w,$h)
    $nodes=@(
      @{x=80;y=210;t='USERS`nid PK`nrole is_active';k='actor'},
      @{x=800;y=210;t='USER_RATINGS`nid PK`nuser_id FK anime_id FK`nrating 1..10';k='data'},
      @{x=1580;y=210;t='ANIME`nid PK slug UK`nsource metadata publikasi';k='normal'},
      @{x=80;y=680;t='USER_GENRE_PREFERENCES`nuser_id genre_id PK FK`npreference_weight';k='data'},
      @{x=800;y=680;t='RECOMMENDATIONS`nid PK`nuser_id anime_id model_run_id`nCF CBF weight final rank';k='service'},
      @{x=1580;y=680;t='GENRES THEMES STUDIOS`nmaster metadata`npivot many to many';k='normal'},
      @{x=80;y=1120;t='USER_SIMILARITIES`nuser_a user_b version PK`nsimilarity common';k='data'},
      @{x=800;y=1120;t='MODEL_RUNS dan EVALUATIONS`nstatus konfigurasi metrik';k='service'},
      @{x=1580;y=1120;t='ANIME_FEATURE_VECTORS`nanime_id version PK`nfeatures_json';k='data'}
    )
    foreach($n in $nodes){Draw-Box $g ([Drawing.RectangleF]::new($n.x,$n.y,650,230)) ($n.t -replace '`n',"`n") $n.k}
    Draw-Arrow $g 730 325 782 325; Draw-Arrow $g 1450 325 1562 325
    Draw-Arrow $g 405 440 405 662; Draw-Arrow $g 1905 440 1905 662
    Draw-Arrow $g 730 795 782 795; Draw-Arrow $g 1450 795 1562 795
    Draw-Arrow $g 405 910 405 1102; Draw-Arrow $g 1125 910 1125 1102; Draw-Arrow $g 1905 910 1905 1102
}

Save-Canvas '10-proses-hybrid.png' 'Proses Adaptive Weighted Hybrid' {
    param($g,$w,$h)
    $left=@(@('Prediksi UBCF 1 sampai 10','normal'),@('Normalisasi CF = prediksi dikurangi 1 dibagi 9','service'))
    $right=@(@('Cosine profil User dan kandidat','normal'),@('Skor CBF 0 sampai 1','service'))
    Draw-VerticalFlow $g $left 180 300 760 170 110
    Draw-VerticalFlow $g $right 1460 300 760 170 110
    Draw-Arrow $g 560 750 1200 910; Draw-Arrow $g 1840 750 1200 910
    Draw-Box $g ([Drawing.RectangleF]::new(780,910,840,150)) 'Bobot CF adaptif dari base weight jumlah rating dan support' 'decision'
    Draw-Arrow $g 1200 1060 1200 1150
    Draw-Box $g ([Drawing.RectangleF]::new(680,1160,1040,150)) 'Gabungkan skor atau gunakan CF CBF popularity sesuai ketersediaan' 'service'
    Draw-Arrow $g 1200 1310 1200 1380
}

Write-Output "Generated 10 PNG diagrams in $OutputDirectory"
