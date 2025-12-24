<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coordinator extends Model
{
    protected $table = 'koordinators';
    
    protected $fillable = [
        'user_id',
        'province_code', 'city_code', 'district_code', 'village_code',
        'nama', 'nik', 'no_hp', 'alamat', 'tps', 'status'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function province()
    {
        return $this->belongsTo(Province::class, 'province_code', 'province_code');
    }

    public function city()
    {
        return $this->belongsTo(City::class,'city_code','city_code');
    }

    public function district()
    {
        return $this->belongsTo(District::class,'district_code','district_code');
    }

    public function village()
    {
        return $this->belongsTo(Village::class,'village_code','village_code');
    }

    public function relawans()
    {
        return $this->hasMany(Relawan::class);
    }

    public function campaignAssignments()
    {
        return $this->hasMany(CampaignCoordinator::class);
    }
}
