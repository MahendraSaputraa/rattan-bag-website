<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class FotoTestimoni
{
    public const MAX_DIMENSION = 1600;

    public const WEBP_QUALITY = 82;

    /**
     * Mengecilkan foto, meluruskan orientasi EXIF, dan membuang metadata lokasi (EXIF) dengan menyimpan ulang ke WebP.
     */
    public static function simpan(UploadedFile $file): string
    {
        $path = $file->getRealPath();
        if ($path === false) {
            throw new RuntimeException('Berkas foto tidak dapat dibaca.');
        }

        $raw = file_get_contents($path);
        if ($raw === false) {
            throw new RuntimeException('Isi berkas foto tidak dapat dibaca.');
        }

        $img = @imagecreatefromstring($raw);
        unset($raw);
        if ($img === false) {
            throw new RuntimeException('Format gambar tidak valid atau rusak.');
        }

        imagepalettetotruecolor($img);
        imagealphablending($img, true);
        imagesavealpha($img, true);

        $exif = function_exists('exif_read_data') ? @exif_read_data($path) : false;
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
        $putar = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        $width = imagesx($img);
        $height = imagesy($img);
        $maxSide = max($width, $height);

        if ($maxSide > self::MAX_DIMENSION) {
            $skala = self::MAX_DIMENSION / $maxSide;
            $newWidth = max(1, (int) round($width * $skala));
            $newHeight = max(1, (int) round($height * $skala));
            $scaled = imagescale($img, $newWidth, $newHeight);
            if ($scaled !== false) {
                $img = $scaled;
            }
        }

        if ($putar !== 0) {
            $rotated = imagerotate($img, $putar, 0);
            if ($rotated !== false) {
                $img = $rotated;
            }
        }

        imagealphablending($img, true);
        imagesavealpha($img, true);

        ob_start();
        $encoded = imagewebp($img, null, self::WEBP_QUALITY);
        $binary = ob_get_clean();

        if (! $encoded || $binary === false || $binary === '') {
            throw new RuntimeException('Gagal mengonversi foto ke WebP.');
        }

        $nama = 'testimoni/'.Str::random(40).'.webp';
        if (! Storage::disk('public')->put($nama, $binary)) {
            throw new RuntimeException('Gagal menyimpan berkas foto testimoni.');
        }

        return $nama;
    }
}
