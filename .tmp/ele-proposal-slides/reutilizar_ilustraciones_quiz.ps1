Add-Type -AssemblyName System.Drawing
$quizAssetRoot = 'D:/xampp/htdocs/editores/content/docs/assets'
$quizOriginal = [System.Drawing.Image]::FromFile((Join-Path $quizAssetRoot '20261103_quiz_alfabeto_antes.png'))
$quizFrame = [System.Drawing.Image]::FromFile((Join-Path $quizAssetRoot '20261103_quiz_alfabeto_despues_base.png'))
$quizOutput = New-Object System.Drawing.Bitmap($quizFrame.Width, $quizFrame.Height)
$quizCanvas = [System.Drawing.Graphics]::FromImage($quizOutput)
$quizCanvas.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
$quizCanvas.PixelOffsetMode = [System.Drawing.Drawing2D.PixelOffsetMode]::HighQuality
$quizCanvas.DrawImageUnscaled($quizFrame, 0, 0)
$quizRegions = @(
    @(45,147,252,292,79,255,246),
    @(252,128,444,313,374,244,209),
    @(446,188,612,309,632,270,244),
    @(632,180,823,308,915,266,242),
    @(69,399,254,584,90,564,228),
    @(277,425,470,595,362,579,234),
    @(478,403,569,565,690,565,124),
    @(578,407,826,590,914,586,248)
)
foreach ($quizRegion in $quizRegions) {
    $quizSourceWidth = $quizRegion[2] - $quizRegion[0]
    $quizSourceHeight = $quizRegion[3] - $quizRegion[1]
    $quizTargetHeight = $quizRegion[6] * $quizSourceHeight / $quizSourceWidth
    $quizDestination = New-Object System.Drawing.RectangleF([single]$quizRegion[4], [single]$quizRegion[5], [single]$quizRegion[6], [single]$quizTargetHeight)
    $quizSource = New-Object System.Drawing.RectangleF([single]$quizRegion[0], [single]$quizRegion[1], [single]$quizSourceWidth, [single]$quizSourceHeight)
    $quizCanvas.DrawImage($quizOriginal, $quizDestination, $quizSource, [System.Drawing.GraphicsUnit]::Pixel)
}
$quizOutput.Save((Join-Path $quizAssetRoot '20261103_quiz_alfabeto_despues.png'), [System.Drawing.Imaging.ImageFormat]::Png)
$quizCanvas.Dispose()
$quizOutput.Dispose()
$quizFrame.Dispose()
$quizOriginal.Dispose()
Write-Output 'Composición guardada con las ocho ilustraciones originales y escala proporcional.'
