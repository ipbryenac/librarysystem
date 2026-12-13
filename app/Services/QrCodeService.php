<?php

namespace App\Services;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class QrCodeService
{
    /**
     * Generate an SVG QR code for the given data.
     *
     * @param  string  $data  The data to encode (typically a URL)
     * @param  int  $size  Size in mm (default 40mm)
     * @return string Raw SVG markup (safe to output with {!! !!}
     */
    public static function svg(string $data, int $size = 200): string
    {
        $renderer = new \BaconQrCode\Renderer\ImageRenderer(
            new RendererStyle($size),
            new SvgImageBackEnd
        );

        $writer = new Writer($renderer);

        return $writer->writeString($data);
    }

    /**
     * Generate a QR code data URI for embedding in <img> tags.
     */
    public static function dataUri(string $data, int $size = 200): string
    {
        $svg = self::svg($data, $size);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
