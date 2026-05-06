<?php

namespace App\Helpers;

use Cloudinary\Configuration\Configuration;
use Cloudinary\Api\Upload\UploadApi;

class CloudinaryHelper
{
    private static bool $configured = false;

    private static function configure(): void
    {
        if (!self::$configured) {
            $url = $_ENV['CLOUDINARY_URL'] ?? '';
            if (empty($url)) {
                throw new \Exception('CLOUDINARY_URL environment variable is not set.');
            }
            Configuration::instance($url);
            self::$configured = true;
        }
    }

    public static function upload(string $tmpPath, string $folder = 'collectibles-manager'): array
    {
        self::configure();
        $api    = new UploadApi();
        $result = $api->upload($tmpPath, [
            'folder'         => $folder,
            'transformation' => [['width' => 1200, 'height' => 1200, 'crop' => 'limit']],
        ]);
        return ['url' => $result['secure_url'], 'public_id' => $result['public_id']];
    }

    public static function delete(string $publicId): void
    {
        self::configure();
        (new UploadApi())->destroy($publicId);
    }
}
