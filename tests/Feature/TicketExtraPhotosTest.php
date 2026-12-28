<?php

namespace Tests\Feature;

use App\Services\TicketExtraPhotos;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TicketExtraPhotosTest extends TestCase
{
    private function png(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            'bukti.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aHskAAAAASUVORK5CYII=')
        );
    }

    public function test_four_additional_images_are_accepted(): void
    {
        $request = Request::create('/tickets', 'POST', [], [], [
            'foto_tambahan' => [$this->png(), $this->png(), $this->png(), $this->png()],
        ]);

        $this->assertCount(4, (new TicketExtraPhotos)->validate($request));
    }

    public function test_more_than_four_additional_images_are_rejected(): void
    {
        $request = Request::create('/tickets', 'POST', [], [], [
            'foto_tambahan' => [$this->png(), $this->png(), $this->png(), $this->png(), $this->png()],
        ]);

        $this->expectException(ValidationException::class);

        (new TicketExtraPhotos)->validate($request);
    }

    public function test_non_image_upload_is_rejected(): void
    {
        $request = Request::create('/tickets', 'POST', [], [], [
            'foto_tambahan' => [UploadedFile::fake()->createWithContent('bukti.txt', 'not an image')],
        ]);

        $this->expectException(ValidationException::class);

        (new TicketExtraPhotos)->validate($request);
    }

    public function test_additional_photos_require_primary_photo(): void
    {
        $this->expectException(ValidationException::class);

        (new TicketExtraPhotos)->requirePrimary([$this->png()], false);
    }

    public function test_upload_and_delete_use_private_storage(): void
    {
        Storage::fake('local');
        $service = new TicketExtraPhotos;

        $files = $service->store([$this->png(), $this->png()]);

        $this->assertCount(2, $files);
        $this->assertNotSame($files[0], $files[1]);
        Storage::disk('local')->assertExists($files);

        $service->delete($files);
        Storage::disk('local')->assertMissing($files);
    }

    public function test_path_lookup_only_accepts_valid_indexes(): void
    {
        $service = new TicketExtraPhotos;
        $paths = ['tiket-laporan/tambahan/one.png'];

        $this->assertSame($paths[0], $service->pathFor($paths, '0'));
        $this->assertNull($service->pathFor($paths, '1'));
        $this->assertNull($service->pathFor($paths, '../one.png'));
        $this->assertNull($service->pathFor($paths, ['0']));
    }

    public function test_replace_and_delete_all_cannot_be_requested_together(): void
    {
        $request = Request::create('/tickets/1', 'POST', [
            'hapus_foto_tambahan' => '1',
        ], [], [
            'foto_tambahan' => [$this->png()],
        ]);

        $this->expectException(ValidationException::class);

        (new TicketExtraPhotos)->validate($request);
    }
}
