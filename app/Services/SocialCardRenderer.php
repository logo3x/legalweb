<?php

namespace App\Services;

use GdImage;
use RuntimeException;

/**
 * Dibuja las imagenes de las publicaciones en redes con la marca de LegalWeb: feed (1080 x 1350),
 * historia (1080 x 1920) o cuadrada para LinkedIn (1200 x 1200), en estilo claro, oscuro o azul:
 * etiqueta, titulo, texto de apoyo y sitio.
 * Se entregan en JPEG porque Instagram solo publica JPEG por su API.
 */
class SocialCardRenderer
{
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
     * Estilos: colores de fondo, texto, etiqueta y franja.
     *
     * @var array<string, array{bg: string, title: string, body: string, brand: string, label_bg: string, label_text: string, footer: string, accent: string, icon_badge: bool}>
     */
    public const STYLES = [
        'claro' => ['bg' => '#F5F7FA', 'title' => '#1E3A5F', 'body' => '#334155', 'brand' => '#1E3A5F', 'label_bg' => '#3A86FF', 'label_text' => '#FFFFFF', 'footer' => '#1E3A5F', 'accent' => '#3A86FF', 'icon_badge' => false],
        'oscuro' => ['bg' => '#1E3A5F', 'title' => '#FFFFFF', 'body' => '#DCE6F2', 'brand' => '#FFFFFF', 'label_bg' => '#3A86FF', 'label_text' => '#FFFFFF', 'footer' => '#16294A', 'accent' => '#3A86FF', 'icon_badge' => true],
        'azul' => ['bg' => '#1D4ED8', 'title' => '#FFFFFF', 'body' => '#E0EAFF', 'brand' => '#FFFFFF', 'label_bg' => '#FFFFFF', 'label_text' => '#1D4ED8', 'footer' => '#1E3A5F', 'accent' => '#93C5FD', 'icon_badge' => true],
    ];

    /**
     * Formatos: publicacion del feed (4:5), historia (9:16) y cuadrada (1:1, la que LinkedIn
     * muestra completa en computador y celular).
     *
     * @var array<string, array{0: int, 1: int}>
     */
    public const FORMATS = [
        'post' => [1080, 1350],
        'historia' => [1080, 1920],
        'cuadrado' => [1200, 1200],
    ];

    /**
     * @return string Bytes del JPEG.
     */
    public function render(string $title, ?string $subtitle = null, ?string $label = null, string $style = 'claro', string $format = 'post'): string
    {
        if (! self::isAvailable()) {
            throw new RuntimeException('El servidor no tiene GD con FreeType para generar imagenes.');
        }

        $palette = self::STYLES[$style] ?? self::STYLES['claro'];
        [$width, $height] = self::FORMATS[$format] ?? self::FORMATS['post'];
        $isStory = $format === 'historia';

        $title = $this->clean($title);
        $subtitle = $subtitle !== null ? $this->clean($subtitle) : '';
        $label = $label !== null ? mb_strtoupper($this->clean($label)) : '';

        $image = imagecreatetruecolor($width, $height);
        imageantialias($image, true);

        $color = fn (string $key): int => $this->color($image, $palette[$key]);
        $white = $this->color($image, '#FFFFFF');
        $soft = $this->color($image, '#DCE6F2');

        imagefilledrectangle($image, 0, 0, $width, $height, $color('bg'));

        // En las historias, Instagram tapa unos 250 px arriba y abajo: el contenido va mas adentro.
        $brandTop = $isStory ? 250 : 80;
        $bottomSafe = $isStory ? 470 : self::FOOTER_HEIGHT + 90;

        // Marca: icono (sobre un circulo blanco en los fondos oscuros) y nombre.
        if ($palette['icon_badge']) {
            imagefilledellipse($image, self::MARGIN + 46, $brandTop + 46, 112, 112, $white);
            $this->drawIcon($image, self::MARGIN + 6, $brandTop + 6, 80);
        } else {
            $this->drawIcon($image, self::MARGIN, $brandTop, 92);
        }
        imagettftext($image, 40, 0, self::MARGIN + 124, $brandTop + 66, $color('brand'), self::font('Bold'), 'LegalWeb');

        $contentWidth = $width - self::MARGIN * 2;
        $y = $brandTop + 220;

        if ($label !== '') {
            $y = $this->drawLabel($image, $label, self::MARGIN, $y, $color('label_bg'), $color('label_text')) + 56;
        }

        // Titulo: el tamano mas grande que quepa (hasta 72 pt; 80 en historias) en el espacio disponible.
        $subtitleSize = $isStory ? 36 : 32;
        $subtitleLines = $subtitle !== '' ? $this->wrap($subtitle, self::font('Regular'), $subtitleSize, $contentWidth) : [];
        $subtitleHeight = count($subtitleLines) ? count($subtitleLines) * (int) round($subtitleSize * 1.55) + 40 : 0;
        $bottomLimit = $height - $bottomSafe;
        $available = $bottomLimit - $y - $subtitleHeight;

        [$titleSize, $titleLines] = $this->fitTitle($title, $contentWidth, $available, $isStory ? 80 : 72);
        $lineHeight = (int) round($titleSize * 1.22);

        // El bloque de texto se centra en el espacio que queda, sin subir por encima de la etiqueta.
        $blockHeight = count($titleLines) * $lineHeight + $subtitleHeight;
        $y += max(0, intdiv($bottomLimit - $y - $blockHeight, 2) - 30);

        foreach ($titleLines as $line) {
            $y += $lineHeight;
            imagettftext($image, $titleSize, 0, self::MARGIN, $y, $color('title'), self::font('Bold'), $line);
        }

        if ($subtitleLines) {
            $y += 40;
            foreach ($subtitleLines as $line) {
                $y += (int) round($subtitleSize * 1.55);
                imagettftext($image, $subtitleSize, 0, self::MARGIN, $y, $color('body'), self::font('Regular'), $line);
            }
        }

        $site = 'legalweb.com.co';

        if ($isStory) {
            // Historia: el sitio va en una pildora, por encima de la zona que tapa Instagram.
            $siteBox = imagettfbbox(30, 0, self::font('Bold'), $site);
            $pillWidth = ($siteBox[2] - $siteBox[0]) + 70;
            $pillTop = $height - 400;
            $x = intdiv($width - $pillWidth, 2);
            imagefilledrectangle($image, $x + 34, $pillTop, $x + $pillWidth - 34, $pillTop + 68, $color('footer'));
            imagefilledellipse($image, $x + 34, $pillTop + 34, 68, 68, $color('footer'));
            imagefilledellipse($image, $x + $pillWidth - 34, $pillTop + 34, 68, 68, $color('footer'));
            imagettftext($image, 30, 0, $x + 35, $pillTop + 47, $white, self::font('Bold'), $site);
        } else {
            $footerTop = $height - self::FOOTER_HEIGHT;
            imagefilledrectangle($image, 0, $footerTop, $width, $height, $color('footer'));
            imagefilledrectangle($image, 0, $footerTop, $width, $footerTop + 8, $color('accent'));
            $siteBox = imagettfbbox(28, 0, self::font('Bold'), $site);
            imagettftext($image, 28, 0, self::MARGIN, $footerTop + 86, $white, self::font('Bold'), $site);

            $tagline = 'Vigilancia judicial automática';
            $tagBox = imagettfbbox(22, 0, self::font('Medium'), $tagline);
            $tagX = $width - self::MARGIN - ($tagBox[2] - $tagBox[0]);
            if ($tagX > self::MARGIN + ($siteBox[2] - $siteBox[0]) + 40) {
                imagettftext($image, 22, 0, $tagX, $footerTop + 84, $soft, self::font('Medium'), $tagline);
            }
        }

        ob_start();
        imagejpeg($image, null, 92);

        return (string) ob_get_clean();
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
    private function fitTitle(string $title, int $width, int $height, int $maxSize = 72): array
    {
        for ($size = $maxSize; $size >= 44; $size -= 4) {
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
