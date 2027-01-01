<?php

declare(strict_types=1);

namespace AppBundle\Tests\SpeakerInfos;

use AppBundle\Event\Entity\Speaker;
use AppBundle\Event\Model\Repository\EventRepository;
use AppBundle\SpeakerInfos\SpeakersExpensesStorage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class SpeakersExpensesStorageTest extends TestCase
{
    private string $basePath;
    private string $uploadPath;

    protected function setUp(): void
    {
        $this->basePath = sys_get_temp_dir() . '/' . uniqid('speakers-expenses-', true);
        $this->uploadPath = sys_get_temp_dir() . '/' . uniqid('speakers-expenses-upload-', true);
        new Filesystem()->mkdir($this->uploadPath);
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove([$this->basePath, $this->uploadPath]);
    }

    #[DataProvider('clientNameProvider')]
    public function testStoreNamesTheFileOnTheServerWithAPdfExtension(string $clientName, string $expectedPrefix): void
    {
        $storage = $this->storage();

        $basename = $storage->store($this->uploadedFile($clientName, __DIR__ . '/../../../behat/files/test_file1.pdf'), $this->speaker());

        self::assertMatchesRegularExpression(sprintf('/^%s-[0-9a-f]{12}\.pdf$/', $expectedPrefix), $basename);
        self::assertSame([['basename' => $basename, 'path' => $this->basePath . '/3/12_' . $basename]], $storage->getFiles($this->speaker()));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function clientNameProvider(): iterable
    {
        yield 'extension du client ignorée' => ['fac ture.PHP.html', 'fac-ture-php'];
        yield 'nom lisible conservé' => ['test_file2.pdf', 'test_file2'];
        yield 'nom vide' => ['...pdf', 'document'];
    }

    public function testStoreUsesTheExtensionOfAnImage(): void
    {
        $basename = $this->storage()->store($this->uploadedFile('billet.pdf', __DIR__ . '/../../../behat/files/badge1.png'), $this->speaker());

        self::assertMatchesRegularExpression('/^billet-[0-9a-f]{12}\.png$/', $basename);
    }

    public function testStoreRefusesAFileThatIsNeitherAPdfNorAnImage(): void
    {
        $this->expectException(FileException::class);

        $this->storage()->store($this->uploadedFile('facture.pdf', __DIR__ . '/../../../behat/files/super_apero.csv'), $this->speaker());
    }

    public function testDeleteOnlyRemovesFilesOfTheSpeakerFolder(): void
    {
        $filesystem = new Filesystem();
        $filesystem->dumpFile($this->basePath . '/3/12_facture.pdf', 'pdf');
        $filesystem->dumpFile($this->basePath . '/12_outside.pdf', 'pdf');
        $storage = $this->storage();

        $storage->delete('../../12_outside.pdf', $this->speaker());
        $storage->delete('../outside.pdf', $this->speaker());
        self::assertFileExists($this->basePath . '/12_outside.pdf');

        $storage->delete('facture.pdf', $this->speaker());
        self::assertFileDoesNotExist($this->basePath . '/3/12_facture.pdf');
    }

    private function storage(): SpeakersExpensesStorage
    {
        return new SpeakersExpensesStorage($this->basePath, $this->createStub(EventRepository::class), new NullLogger());
    }

    private function uploadedFile(string $clientName, string $source): UploadedFile
    {
        $path = $this->uploadPath . '/' . uniqid('upload-', true);
        copy($source, $path);

        return new UploadedFile($path, $clientName, null, null, true);
    }

    private function speaker(): Speaker
    {
        $speaker = new Speaker();
        $speaker->id = 12;
        $speaker->eventId = 3;

        return $speaker;
    }
}
