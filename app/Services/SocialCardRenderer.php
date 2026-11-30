<?php

namespace App\Services;

use GdImage;
use RuntimeException;

/**
 * Dibuja las imagenes de las publicaciones en redes (1080 x 1350, formato 4:5 de Instagram)
 * con la marca de LegalWeb: fondo claro, etiqueta, titulo grande, texto de apoyo y franja inferior.
 * Se entregan en JPEG porque Instagram solo publica JPEG por su API.
 */
class SocialCardRenderer
{
    public const WIDTH = 1080;

    public const HEIGHT = 1350;

    private const MARGIN = 90;

    private const FOOTER_HEIGHT = 140;

    public static function isAvailable(): bool
    {
        return function_exists('imagecreatetruecolor')
            && function_exists('imagettftext')
            && function_exists('imagejpeg')
            && is_file(self::font('Bold'));
    }

    /**
     * @return string Bytes del JPEG.
     */
    public function render(string $title, ?string $subtitle = null, ?string $label = null): string
    {
        if (! self::isAvailable()) {
            throw new RuntimeException('El servidor no tiene GD con FreeType para generar imagenes.');
        }

        $title = $this->clean($title);
        $subtitle = $subtitle !== null ? $this->clean($subtitle) : '';
        $label = $label !== null ? mb_strtoupper($this->clean($label)) : '';

        $image = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imageantialias($image, true);

        $page = $this->color($image, '#F5F7FA');
        $navy = $this->color($image, '#1E3A5F');
        $blue = $this->color($image, '#3A86FF');
        $body = $this->color($image, '#334155');
        $white = $this->color($image, '#FFFFFF');
        $soft = $this->color($image, '#DCE6F2');

        imagefilledrectangle($image, 0, 0, self::WIDTH, self::HEIGHT, $page);

        // Marca arriba: icono y nombre.
        $this->drawIcon($image, self::MARGIN, 80, 92);
        imagettftext($image, 40, 0, self::MARGIN + 112, 146, $navy, self::font('Bold'), 'LegalWeb');

        $contentWidth = self::WIDTH - self::MARGIN * 2;
        $y = 300;

        if ($label !== '') {
            $y = $this->drawLabel($image, $label, self::MARGIN, $y, $blue, $white) + 56;
        }

        // Titulo: el tamano mas grande que quepa (hasta 72 pt) en el espacio disponible.
        $subtitleSize = 32;
        $subtitleLines = $subtitle !== '' ? $this->wrap($subtitle, self::font('Regular'), $subtitleSize, $contentWidth) : [];
        $subtitleHeight = count($subtitleLines) ? count($subtitleLines) * (int) round($subtitleSize * 1.55) + 40 : 0;
        $bottomLimit = self::HEIGHT - self::FOOTER_HEIGHT - 90;
        $available = $bottomLimit - $y - $subtitleHeight;

        [$titleSize, $titleLines] = $this->fitTitle($title, $contentWidth, $available);
        $lineHeight = (int) round($titleSize * 1.22);

        // El bloque de texto se centra en el espacio que queda, sin subir por encima de la etiqueta.
        $blockHeight = count($titleLines) * $lineHeight + $subtitleHeight;
        $y += max(0, intdiv($bottomLimit - $y - $blockHeight, 2) - 30);

        foreach ($titleLines as $line) {
            $y += $lineHeight;
            imagettftext($image, $titleSize, 0, self::MARGIN, $y, $navy, self::font('Bold'), $line);
        }

        if ($subtitleLines) {
            $y += 40;
            foreach ($subtitleLines as $line) {
                $y += (int) round($subtitleSize * 1.55);
                imagettftext($image, $subtitleSize, 0, self::MARGIN, $y, $body, self::font('Regular'), $line);
            }
        }

        // Franja inferior.
        $footerTop = self::HEIGHT - self::FOOTER_HEIGHT;
        imagefilledrectangle($image, 0, $footerTop, self::WIDTH, self::HEIGHT, $navy);
        imagefilledrectangle($image, 0, $footerTop, self::WIDTH, $footerTop + 8, $blue);
        $site = 'legalweb.com.co';
        $siteBox = imagettfbbox(28, 0, self::font('Bold'), $site);
        imagettftext($image, 28, 0, self::MARGIN, $footerTop + 86, $white, self::font('Bold'), $site);

        $tagline = 'Vigilancia judicial automática';
        $tagBox = imagettfbbox(22, 0, self::font('Medium'), $tagline);
        $tagX = self::WIDTH - self::MARGIN - ($tagBox[2] - $tagBox[0]);
        if ($tagX > self::MARGIN + ($siteBox[2] - $siteBox[0]) + 40) {
            imagettftext($image, 22, 0, $tagX, $footerTop + 84, $soft, self::font('Medium'), $tagline);
        }

        ob_start();
        imagejpeg($image, null, 92);
        $jpeg = (string) ob_get_clean();

        return $jpeg;
    }

    private static function font(string $weight): string
    {
        return resource_path("fonts/Poppins-{$weight}.ttf");
    }

    /**
     * Quita emojis y simbolos que la fuente no tiene (saldrian como cuadros) y espacios repetidos.
     */
    private function clean(string $text): string
    {
        $text = preg_replace('/[^\p{L}\p{N}\p{P}\p{Zs}$+=<>%°º|~^`]/u', '', $text) ?? '';

        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }

    /**
     * @return array{0: int, 1: array<int, string>}
     */
    private function fitTitle(string $title, int $width, int $height): array
    {
        for ($size = 72; $size >= 44; $size -= 4) {
            $lines = $this->wrap($title, self::font('Bold'), $size, $width);

            if (count($lines) * (int) round($size * 1.22) <= $height) {
                return [$size, $lines];
            }
        }

        // Si aun asi no cabe, se recorta con puntos suspensivos.
        $lines = $this->wrap($title, self::font('Bold'), 44, $width);
        $maxLines = max(1, intdiv($height, (int) round(44 * 1.22)));

        if (count($lines) > $maxLines) {
            $lines = array_slice($lines, 0, $maxLines);
            $lines[$maxLines - 1] = rtrim($lines[$maxLines - 1], ' .,;:').'…';
        }

        return [44, $lines];
    }

    /**
     * @return array<int, string>
     */
    private function wrap(string $text, string $font, int $size, int $width): array
    {
        $lines = [];
        $current = '';

        foreach (explode(' ', $text) as $word) {
            $candidate = $current === '' ? $word : "{$current} {$word}";
            $box = imagettfbbox($size, 0, $font, $candidate);

            if (($box[2] - $box[0]) <= $width || $current === '') {
                $current = $candidate;

                continue;
            }

            $lines[] = $current;
            $current = $word;
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines;
    }

    /**
     * Etiqueta en forma de pildora. Devuelve la coordenada inferior.
     */
    private function drawLabel(GdImage $image, string $label, int $x, int $top, int $background, int $text): int
    {
        $size = 26;
        $box = imagettfbbox($size, 0, self::font('Bold'), $label);
        $width = ($box[2] - $box[0]) + 56;
        $height = 60;
        $radius = 30;

        imagefilledrectangle($image, $x + $radius, $top, $x + $width - $radius, $top + $height, $background);
        imagefilledellipse($image, $x + $radius, $top + $radius, $radius * 2, $radius * 2, $background);
        imagefilledellipse($image, $x + $width - $radius, $top + $radius, $radius * 2, $radius * 2, $background);
        imagettftext($image, $size, 0, $x + 28, $top + 41, $text, self::font('Bold'), $label);

        return $top + $height;
    }

    private function drawIcon(GdImage $image, int $x, int $y, int $size): void
    {
        $path = public_path('images/icon-512.png');

        if (! is_file($path) || ! ($icon = @imagecreatefrompng($path))) {
            return;
        }

        imagealphablending($image, true);
        imagecopyresampled($image, $icon, $x, $y, 0, 0, $size, $size, imagesx($icon), imagesy($icon));
    }

    private function color(GdImage $image, string $hex): int
    {
        [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');

        return imagecolorallocate($image, $r, $g, $b);
    }
}
