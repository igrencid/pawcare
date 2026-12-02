<?php
namespace App\Console\Commands;
use App\Models\MonitoringUpdate;
use App\Services\MonitoringPhotoStore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\{DB,Storage};
class MigrateMonitoringPhotos extends Command {
    protected $signature = 'pawcare:migrate-monitoring-photos {--apply : Copy available legacy photos to the database}';
    protected $description = 'Audit or copy legacy private monitoring photos; never deletes original files';
    public function handle(MonitoringPhotoStore $store): int {
        $stats=['eligible'=>0,'copied'=>0,'missing'=>0,'invalid'=>0];
        MonitoringUpdate::whereNotNull('photo_path')->where(fn($q)=>$q->whereNull('photo_disk')->orWhereIn('photo_disk',['local','monitoring_private']))->chunkById(50,function($rows)use($store,&$stats){
            foreach($rows as $row){
                try {
                    $disk=Storage::disk($row->photo_disk??'local');
                    if (!preg_match('~^monitoring/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)$~iD',$row->photo_path)){ $stats['invalid']++;continue; }
                    if (!$disk->exists($row->photo_path)){ $stats['missing']++;continue; }
                    if ($disk->size($row->photo_path)>MonitoringPhotoStore::MAX_BYTES){$stats['invalid']++;continue;}
                    $bytes=$disk->get($row->photo_path);$store->validateBytes($bytes);$stats['eligible']++;
                    if ($this->option('apply')) {
                        DB::transaction(function()use($row,$store,$bytes,&$stats){
                            $locked=MonitoringUpdate::whereKey($row->id)->lockForUpdate()->first();
                            if (!$locked || $locked->photo_path!==$row->photo_path || $locked->photo_disk!==$row->photo_disk) return;
                            $store->put($locked,$bytes);$stats['copied']++;
                        });
                    }
                } catch(\Throwable){$stats['invalid']++;}
            }
        });
        $this->line(json_encode($stats));
        $this->line($this->option('apply')?'Original files retained.':'Dry run: no changes made.');
        return ($stats['missing']||$stats['invalid'])?self::FAILURE:self::SUCCESS;
    }
}
