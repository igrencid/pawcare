<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Facility extends Model {
 public const ICONS=['layers'=>'Umum','home'=>'Ruangan','paw'=>'Hewan','photo'=>'Foto','clock'=>'Waktu','bell'=>'Pengingat','eye'=>'Pemantauan'];
 protected $fillable=['name','description','icon','kind','is_active'];
 protected $casts=['is_active'=>'boolean'];
 public function services(){return $this->belongsToMany(Service::class)->withPivot('sort_order');}
}
