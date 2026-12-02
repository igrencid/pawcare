<?php
namespace App\Services;

use App\Models\MonitoringUpdate;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MonitoringPhotoStore
{
    public const MAX_BYTES = 2097152;
    public const MIME_EXT = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];

    public function validateBytes(string $bytes): string
    {
        $image = @getimagesizefromstring($bytes);
        $mime = $image['mime'] ?? '';
        if (strlen($bytes) > self::MAX_BYTES || !isset(self::MIME_EXT[$mime]) || $image[0] > 6000 || $image[1] > 6000 || $image[0] * $image[1] > 16000000) {
            throw ValidationException::withMessages(['photo'=>'Gunakan foto JPG, PNG atau WebP maksimal 2 MB dan 16 megapiksel.']);
        }
        return $mime;
    }

    public function put(MonitoringUpdate $update, string $bytes): void
    {
        $mime = $this->validateBytes($bytes);
        DB::table('monitoring_photos')->insert([
            'monitoring_update_id'=>$update->id, 'mime'=>$mime,
            'size_bytes'=>strlen($bytes), 'sha256'=>hash('sha256',$bytes),
            'content_base64'=>base64_encode($bytes),
        ]);
        $update->update(['photo_disk'=>'database','photo_path'=>'monitoring/'.$update->id.'.'.self::MIME_EXT[$mime]]);
    }

    public function response(MonitoringUpdate $update)
    {
        $row = DB::table('monitoring_photos')->where('monitoring_update_id',$update->id)->first();
        abort_unless($row && isset(self::MIME_EXT[$row->mime]) && $row->size_bytes <= self::MAX_BYTES,404);
        $bytes = base64_decode($row->content_base64,true);
        abort_unless(is_string($bytes) && strlen($bytes)===(int)$row->size_bytes && hash_equals($row->sha256,hash('sha256',$bytes)),404);
        return response($bytes,200,['Content-Type'=>$row->mime,'Content-Length'=>(string)strlen($bytes),'Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff','Content-Disposition'=>'inline']);
    }
}
