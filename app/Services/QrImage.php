<?php

namespace App\Services;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * Membuat gambar QR di sisi server (SVG sebagai data URI), tanpa CDN.
 * Memakai chillerlan/php-qrcode yang sudah menjadi syarat filament/filament.
 */
class QrImage
{
    public function dataUri(string $text): string
    {
        $options = new QROptions([
            'outputType' => QROutputInterface::MARKUP_SVG,
            'outputBase64' => true,
            'eccLevel' => EccLevel::M,
            'addQuietzone' => true,
        ]);

        return (new QRCode($options))->render($text);
    }
}
