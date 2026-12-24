<?php

declare(strict_types=1);

namespace AppBundle\Tests\Site;

use AppBundle\Site\FeuilleImageStorage;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class FeuilleImageStorageTest extends TestCase
{
    private string $storageDir;
    private string $uploadPath;

    protected function setUp(): void
    {
        $this->storageDir = sys_get_temp_dir() . '/' . uniqid('feuille-images-', true);
        $this->uploadPath = sys_get_temp_dir() . '/' . uniqid('feuille-images-upload-', true);
        new Filesystem()->mkdir([$this->storageDir, $this->uploadPath]);
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove([$this->storageDir, $this->uploadPath]);
    }

    public function testStoreUsesTheExtensionOfTheContentAndNeverOverwritesAnExistingFile(): void
    {
        file_put_contents($this->storageDir . '/logo_afup.png', 'original');
        $storage = new FeuilleImageStorage($this->storageDir);

        $fileName = $storage->store($this->uploadedFile('logo_afup.html', __DIR__ . '/../../../behat/files/badge1.png'));

        self::assertMatchesRegularExpression('/^logo-afup-[0-9a-f]{12}\.png$/', $fileName);
        self::assertFileExists($this->storageDir . '/' . $fileName);
        self::assertSame('original', file_get_contents($this->storageDir . '/logo_afup.png'));
    }

    public function testStoreRefusesAFileThatIsNotAnImage(): void
    {
        $this->expectException(FileException::class);

        new FeuilleImageStorage($this->storageDir)->store($this->uploadedFile('image.png', __DIR__ . '/../../../behat/files/test_file1.pdf'));
    }

    private function uploadedFile(string $clientName, string $source): UploadedFile
    {
        $path = $this->uploadPath . '/' . uniqid('upload-', true);
        copy($source, $path);

        return new UploadedFile($path, $clientName, null, null, true);
    }
}
