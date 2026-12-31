<?php
namespace App\Models;

use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;

class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase, HasDomains;

    protected static function booted()
    {
        parent::booted();

        static::creating(function (Tenant $tenant) {
            if (empty($tenant->getInternal('db_name'))) {
                $prefix = (string) config('tenancy.database.prefix', '');
                $suffix = (string) config('tenancy.database.suffix', '');
                $fullDbName = $prefix . $tenant->getTenantKey() . $suffix;

                if (strlen($fullDbName) > 64) {
                    $shortDbName = substr($fullDbName, 0, 55) . '_' . substr(md5((string) $tenant->getTenantKey()), 0, 8);
                    $tenant->setInternal('db_name', $shortDbName);
                }
            }
        });
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id', 'order_id','user_id','will_expire','data','status','auto_renew','uid','long','club_id','logo','club_info'
    ];

    public static function getCustomColumns(): array
    {
        return [
            'id',
            'order_id',
            'user_id',
            'will_expire',
            'data',
            'status',
            'auto_renew',
            'uid',
            'lat',
            'long',
            'club_id',
            'logo',
            'club_info'

        ];
    }



    public function user()
    {
        return $this->belongsTo(\App\Models\User::class,'user_id');
    }

    public function order()
    {
        return $this->belongsTo(\App\Models\Order::class,'order_id');
    }

    public function orderwithplan()
    {
        return $this->belongsTo(\App\Models\Order::class,'order_id')->with('plan');
    }

    public function domain()
    {
        return $this->hasOne(\App\Models\Domain::class);
    }

    public function domains()
    {
        return $this->hasMany(\App\Models\Domain::class);
    }
    public function active_domains()
    {
        return $this->hasMany(\App\Models\Domain::class)->where('status',1);
    }

    public function subdomain()
    {
        return $this->hasOne(\App\Models\Domain::class)->where('type',2);
    }

    public function customdomain()
    {
        return $this->hasOne(\App\Models\Domain::class)->where('type',3);
    }

    public function tenantorderlog()
    {
        return $this->hasMany(\App\Models\Tenantorder::class);
    }

    public function tenantmeta()
    {
        return $this->hasOne(\App\Models\Tenantmeta::class,'tenant_id');
    }

}
