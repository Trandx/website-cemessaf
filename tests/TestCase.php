<?php

namespace Tests;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\UploadedFile;

abstract class TestCase extends BaseTestCase
{
    /**
     * Audit de compatibilité PHP (8.4, 8.5…) : avec WEBX_STRICT_DEPRECATIONS=1, toute
     * dépréciation déclenchée pendant un test (code de l'application ou dépendance) fait
     * échouer ce test, au lieu d'être ignorée comme Laravel le fait par défaut en test.
     */
    protected function setUp(): void
    {
        parent::setUp();
        if (getenv('WEBX_STRICT_DEPRECATIONS')) {
            $this->withoutDeprecationHandling();
        }
    }

    protected function user(Role $role = Role::Editor, array $attributes = []): User
    {
        return User::factory()->role($role)->create($attributes);
    }

    /** Une vraie image JPEG (générée avec GD), pour tester la chaîne d'optimisation. */
    protected function jpeg(string $name = 'photo.jpg', int $w = 800, int $h = 600): UploadedFile
    {
        $img = imagecreatetruecolor($w, $h);
        imagefill($img, 0, 0, imagecolorallocate($img, 11, 85, 99));
        $path = tempnam(sys_get_temp_dir(), 'img').'.jpg';
        imagejpeg($img, $path, 85);

        return new UploadedFile($path, $name, 'image/jpeg', null, true);
    }
}
