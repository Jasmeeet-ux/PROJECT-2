param(
    [string]$ProjectRoot = 'C:\xampp\htdocs\icecream',
    [string]$PhpExe = 'C:\xampp\php\php.exe'
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

Add-Type -AssemblyName System.Drawing

function Get-HashInt {
    param([string]$Text)
    $hash = 17
    foreach ($ch in $Text.ToCharArray()) {
        $hash = (($hash * 31) + [int][char]$ch) % 2147483647
    }
    return [int]$hash
}

function New-FontSafe {
    param(
        [float]$Size,
        [System.Drawing.FontStyle]$Style = [System.Drawing.FontStyle]::Bold
    )

    try {
        return New-Object System.Drawing.Font('Segoe UI', $Size, $Style, [System.Drawing.GraphicsUnit]::Pixel)
    } catch {
        return New-Object System.Drawing.Font([System.Drawing.FontFamily]::GenericSansSerif, $Size, $Style, [System.Drawing.GraphicsUnit]::Pixel)
    }
}

function Escape-PhpSingleQuote {
    param([string]$Text)
    return $Text.Replace('\\', '/').Replace("'", "\\'")
}

$productsDir = Join-Path $ProjectRoot 'assets\images\products'
$outputDir = Join-Path $ProjectRoot 'assets\images\generated'
New-Item -ItemType Directory -Path $outputDir -Force | Out-Null

$baseFiles = Get-ChildItem -Path $productsDir -Filter *.jpg -File
if ($baseFiles.Count -eq 0) {
    throw "No base images found in $productsDir"
}

$dbFile = Escape-PhpSingleQuote (Join-Path $ProjectRoot 'config\db.php')
$tempFetch = Join-Path $ProjectRoot 'database\\__tmp_fetch_products.php'
$tempUpdate = Join-Path $ProjectRoot 'database\\__tmp_update_images.php'

@"
<?php
require '$dbFile';
`$pdo = db();
`$rows = `$pdo->query("SELECT p.id, p.name, COALESCE(c.name, 'Uncategorized') AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id ORDER BY p.id")->fetchAll(PDO::FETCH_ASSOC);
echo json_encode(`$rows, JSON_UNESCAPED_SLASHES);
"@ | Set-Content -Encoding UTF8 $tempFetch

$json = & $PhpExe $tempFetch
Remove-Item $tempFetch -Force

if (-not $json) {
    throw 'Failed to fetch products from database.'
}

$products = $json | ConvertFrom-Json
if (-not $products -or $products.Count -eq 0) {
    throw 'No products found in database.'
}

$jpegCodec = [System.Drawing.Imaging.ImageCodecInfo]::GetImageDecoders() | Where-Object { $_.MimeType -eq 'image/jpeg' }
$encoderParams = New-Object System.Drawing.Imaging.EncoderParameters(1)
$encoderParams.Param[0] = New-Object System.Drawing.Imaging.EncoderParameter([System.Drawing.Imaging.Encoder]::Quality, 90L)

foreach ($product in $products) {
    $id = [int]$product.id
    $name = [string]$product.name
    $category = [string]$product.category_name
    $seed = Get-HashInt -Text ("$id|$name|$category")

    $srcFile = $baseFiles[$seed % $baseFiles.Count]
    $srcImg = [System.Drawing.Image]::FromFile($srcFile.FullName)

    $canvas = New-Object System.Drawing.Bitmap(1920, 1080)
    $gfx = [System.Drawing.Graphics]::FromImage($canvas)
    $gfx.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
    $gfx.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
    $gfx.PixelOffsetMode = [System.Drawing.Drawing2D.PixelOffsetMode]::HighQuality

    $gfx.DrawImage($srcImg, 0, 0, 1920, 1080)

    $r = 60 + ($seed % 140)
    $gCh = 40 + (($seed / 3) % 140)
    $b = 80 + (($seed / 7) % 140)
    $tintBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(48, [int]$r, [int]$gCh, [int]$b))
    $gfx.FillRectangle($tintBrush, 0, 0, 1920, 1080)

    $overlayRect = New-Object System.Drawing.Rectangle(0, 560, 1920, 520)
    $grad = New-Object System.Drawing.Drawing2D.LinearGradientBrush(
        $overlayRect,
        [System.Drawing.Color]::FromArgb(0, 0, 0, 0),
        [System.Drawing.Color]::FromArgb(205, 0, 0, 0),
        90
    )
    $gfx.FillRectangle($grad, $overlayRect)

    $title = $name
    $subtitle = "$category | IceCream Hub"

    $titleSize = 66
    $titleFont = New-FontSafe -Size $titleSize
    $maxWidth = 1760

    while ($titleSize -gt 28) {
      $measure = $gfx.MeasureString($title, $titleFont)
      if ($measure.Width -le $maxWidth) {
          break
      }
      $titleFont.Dispose()
      $titleSize -= 3
      $titleFont = New-FontSafe -Size $titleSize
    }

    $subtitleFont = New-FontSafe -Size 32 -Style ([System.Drawing.FontStyle]::Regular)

    $shadowBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(170, 0, 0, 0))
    $titleBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(248, 255, 255, 255))
    $subBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(220, 241, 244, 255))

    $gfx.DrawString($title, $titleFont, $shadowBrush, 82, 770)
    $gfx.DrawString($title, $titleFont, $titleBrush, 76, 764)
    $gfx.DrawString($subtitle, $subtitleFont, $shadowBrush, 82, 892)
    $gfx.DrawString($subtitle, $subtitleFont, $subBrush, 76, 886)

    $targetPath = Join-Path $outputDir ("product-{0}.jpg" -f $id)
    $tmpPath = "$targetPath.tmp.jpg"
    $canvas.Save($tmpPath, $jpegCodec, $encoderParams)
    Move-Item -Path $tmpPath -Destination $targetPath -Force

    $subBrush.Dispose()
    $titleBrush.Dispose()
    $shadowBrush.Dispose()
    $subtitleFont.Dispose()
    $titleFont.Dispose()
    $grad.Dispose()
    $tintBrush.Dispose()
    $gfx.Dispose()
    $canvas.Dispose()
    $srcImg.Dispose()
}

@"
<?php
require '$dbFile';
`$pdo = db();
`$pdo->exec("UPDATE products SET image = CONCAT('/icecream/assets/images/generated/product-', id, '.jpg')");
`$total = (int) `$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
`$distinct = (int) `$pdo->query("SELECT COUNT(DISTINCT image) FROM products")->fetchColumn();
echo "total=`$total distinct_images=`$distinct";
"@ | Set-Content -Encoding UTF8 $tempUpdate

$result = & $PhpExe $tempUpdate
Remove-Item $tempUpdate -Force

Write-Output "Generated images for $($products.Count) products. $result"
