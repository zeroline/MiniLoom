<?php

namespace zeroline\MiniLoom\Tests\Helper;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use zeroline\MiniLoom\Data\Validation\Validator;
use zeroline\MiniLoom\Helper\EmbedImageHelper;
use zeroline\MiniLoom\Helper\XMLConverter;
use zeroline\MiniLoom\Modules\JobManagement\Commands\WorkerCommandController;
use zeroline\MiniLoom\Security\Encryption\OpenSSL\Crypter;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class OptionalExtensionsTest extends TestCase
{
    protected function setUp(): void
    {
        // Simulate unavailable optional extensions only within this isolated process.
        require __DIR__ . '/../assets/Extensions/missingExtensions.php';
    }

    public function testXmlExplainsMissingSimpleXml(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('simplexml extension');
        XMLConverter::toXML([]);
    }

    public function testMimeDetectionExplainsMissingFileinfo(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('fileinfo extension');
        EmbedImageHelper::generateBase64ImageDataAndMimeFromFile(__DIR__ . '/../assets/EmbedImageHelper/testPNGImage.png');
    }

    public function testExplicitMimeTypeDoesNotRequireFileinfo(): void
    {
        $result = EmbedImageHelper::generateBase64ImageDataAndMimeFromFile(
            __DIR__ . '/../assets/EmbedImageHelper/testPNGImage.png',
            'image/png'
        );
        $this->assertSame('image/png', $result[1]);
        $this->assertNotEmpty($result[0]);
    }

    public function testEncryptionExplainsMissingOpenSsl(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('openssl extension');
        Crypter::encrypt('test', 'test');
    }

    public function testDecryptionExplainsMissingOpenSsl(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('openssl extension');
        Crypter::decrypt('test', 'test');
    }

    public function testIbanExplainsMissingBcMath(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('bcmath extension');
        Validator::checkIBAN('DE89370400440532013000');
    }

    public function testWorkerExplainsMissingPcntlBeforeAccessingDatabase(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('pcntl extension');
        (new WorkerCommandController())->run(1, 1);
    }
}
