<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class Auction extends Model
{
    use HasFactory;
    protected $guarded=[];
    protected $hidden=["private_key","deleted_at","updated_at","technical_archive_id","description_archive_id","land_registry_archive_id","conditions_archive_id","technical_archive_two_id","description_archive_two_id","land_registry_archive_two_id","conditions_archive_two_id"];
    protected $casts = [
        'created_at' => "datetime:Y-m-d H:i:s",
        'is_private' => 'boolean',
        'debt_amount' => 'decimal:2',
        'discount_appraisal_percentage' => 'decimal:2',
        'discount_debt_percentage' => 'decimal:2',
    ];

    public function active()
    {
        return $this->belongsTo(Active::class,"active_id","id");
    }

    public function favorites()
    {
        return $this->hasMany(Favorite::class,"auction_id","id");
    }

    public function deposits()
    {
        return $this->hasMany(Deposit::class,"auction_id","id");
    }

    public function bids()
    {
        return $this->hasMany(Bid::class,"auction_id","id");
    }

    public function last_bid()
    {
        return $this->hasOne(Bid::class,"auction_id","id")
            ->with(['user' => function($query) { $query->select('id', 'username'); }])
            ->orderBy('created_at', 'desc');
    }

    public function offers()
    {
        return $this->hasMany(DirectSaleOffer::class,"auction_id","id");
    }

    public function last_offer()
    {
        return $this->hasOne(DirectSaleOffer::class,"auction_id","id")
            ->with(['user' => function($query) { $query->select('id', 'username'); }])
            ->orderBy('id', 'desc');
    }

    public function best_offer()
    {
        return $this->hasOne(DirectSaleOffer::class,"auction_id","id")
            ->with(['user' => function($query) { $query->select('id', 'username'); }])
            ->orderBy('import', 'desc');
    }

    public function technicalArchive()
    {
        return $this->hasOne(Archive::class,"id","technical_archive_id");
    }
    public function descriptionArchive()
    {
        return $this->hasOne(Archive::class,"id","description_archive_id");
    }
    public function landRegistryArchive()
    {
        return $this->hasOne(Archive::class,"id","land_registry_archive_id");
    }
    public function conditionsArchive()
    {
        return $this->hasOne(Archive::class,"id","conditions_archive_id");
    }

    public function technicalArchiveTwo()
    {
        return $this->hasOne(Archive::class,"id","technical_archive_two_id");
    }
    public function descriptionArchiveTwo()
    {
        return $this->hasOne(Archive::class,"id","description_archive_two_id");
    }
    public function landRegistryArchiveTwo()
    {
        return $this->hasOne(Archive::class,"id","land_registry_archive_two_id");
    }
    public function conditionsArchiveTwo()
    {
        return $this->hasOne(Archive::class,"id","conditions_archive_two_id");
    }

    public function parseForEmail()
    {
        $this->startPrice = number_format($this->start_price, 2, ",", ".");
        $this->appraisalValue = number_format($this->appraisal_value, 2, ",", ".");

        if ($this->auction_type_id == 1)
        {
            $bids = \App\Models\Bid::where("auction_id", $this->id)
                ->orderBy("bids.import", "desc")
                ->get();

            $countBids = $bids->count();
            $lastBid = $countBids ? $bids[0]->import : 0;
            $this->lastBid = number_format($lastBid, 2, ",", ".");
            $this->lastBidder = $countBids ? substr($bids[0]->user->firstname, 0, 3).'*' : '';
            $this->total_bids = $countBids;
            $this->reached = $lastBid >= $this->start_price;
            $this->commission_import = number_format($lastBid * ($this->commission / 100), 2, ",", ".");
            $this->total = number_format($lastBid * (1 + ($this->commission / 100)), 2, ",", ".");
        }
        else if ($this->auction_type_id == 2)
        {
            $offers = \App\Models\DirectSaleOffer::where("auction_id", $this->id)
                ->orderBy("direct_sale_offers.import", "desc")
                ->get();

            $countOffers = $offers->count();
            $lastOffer = $countOffers ? $offers[0]->import : 0;
            $this->lastOffer = number_format($lastOffer, 2, ",", ".");
            $this->lastOfferer = $countOffers ? substr($offers[0]->user->firstname, 0, 3).'*' : '';
            $this->total_offers = $countOffers;
            $this->commission_import = number_format($lastOffer * ($this->commission / 100), 2, ",", ".");
            $this->total = number_format($lastOffer * (1 + ($this->commission / 100)), 2, ",", ".");
        }

        $images = \App\Http\Resources\ActiveImagesResource::collection(
            ActiveImages::with('image')
                ->where("active_images.active_id", "=", $this->active_id)
                ->get()
        )
        ->toArray(null);
        $this->image = count($images) ? $images[0]['path'] : '';

        $this->path = $this->auction_type_id == 1 ? url('/subasta/'.$this->link_rewrite) : url('/subasta/'.$this->link_rewrite);
    }

    /**
     * Subastas privadas ("no listadas"): no aparecen en listados publicos ni en emails/Fotocasa;
     * solo se ven con el enlace compartido  <frontend>/inversiones/<link_rewrite>?key=<private_key>.
     */
    protected static $privateColumnsReady = false;

    public static function hasPrivateColumns(): bool
    {
        if (static::$privateColumnsReady) {
            return true;
        }
        try {
            static::$privateColumnsReady = Schema::hasColumn('auctions', 'is_private')
                && Schema::hasColumn('auctions', 'private_key');
        } catch (\Throwable $e) {
            static::$privateColumnsReady = false;
        }
        return static::$privateColumnsReady;
    }

    /** SQL fragment for raw selects that must not break before the migration is run. */
    public static function privateSelectSql(bool $withKey = false): string
    {
        $ready = static::hasPrivateColumns();
        $sql = $ready ? 'auctions.is_private' : '0 as is_private';
        if ($withKey) {
            $sql .= $ready ? ', auctions.private_key' : ', NULL as private_key';
        }
        return $sql;
    }

    protected static function booted()
    {
        static::saving(function (Auction $auction) {
            if (static::hasPrivateColumns() && $auction->is_private && empty($auction->private_key)) {
                $auction->private_key = Str::random(40);
            }
        });

        static::creating(function (Auction $auction) {
            if (static::hasPrivateColumns()) {
                // replicate()/duplicados nunca heredan la clave del original
                $auction->private_key = $auction->is_private ? Str::random(40) : null;
            }
        });
    }

    public function setIsPrivateAttribute($value)
    {
        $this->attributes['is_private'] = filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
    }

    public function isPrivate(): bool
    {
        return (bool) ($this->attributes['is_private'] ?? false);
    }

    public function isValidPrivateKey($key): bool
    {
        $stored = $this->attributes['private_key'] ?? null;

        return $this->isPrivate()
            && is_string($stored) && $stored !== ''
            && is_string($key) && $key !== ''
            && hash_equals($stored, $key);
    }

    public static function privateKeyFromRequest($request)
    {
        if (!$request) {
            return null;
        }
        $key = $request->query('key') ?: $request->input('key') ?: $request->header('X-Private-Key');

        return is_string($key) && $key !== '' ? $key : null;
    }

    /**
     * Public (non private) -> always. Private -> valid key, admin, or user that already took part
     * (bid / offer / deposit / favorite, all of which themselves require the key).
     */
    public function canBeAccessedBy($user, $request = null): bool
    {
        if (!$this->isPrivate()) {
            return true;
        }
        if ($this->isValidPrivateKey(static::privateKeyFromRequest($request))) {
            return true;
        }
        if (!$user) {
            return false;
        }
        if ((int) ($user->role_id ?? 0) === Role::ID_ADMIN) {
            return true;
        }

        return $this->bids()->where('user_id', $user->id)->exists()
            || $this->offers()->where('user_id', $user->id)->exists()
            || $this->deposits()->where('user_id', $user->id)->exists()
            || $this->favorites()->where('user_id', $user->id)->exists();
    }

    /** Full shareable URL (only for private auctions with a key). */
    public function privateUrl()
    {
        $key = $this->attributes['private_key'] ?? null;
        if (!$this->isPrivate() || !$key) {
            return null;
        }
        $path = '/' . trim(config('brand.paths.private_property', '/inversiones'), '/');

        return brand_url($path . '/' . $this->link_rewrite) . '?key=' . $key;
    }

    public function regeneratePrivateKey(): string
    {
        $this->private_key = Str::random(40);
        $this->save();

        return $this->private_key;
    }

    public function activo(){
        return $this->hasOne(Active::class,"id","active_id");
    }

    /**
     * Verifica si esta propiedad requiere acceso a la academia
     */
    public function requiresAcademyAccess()
    {
        return $this->activo && $this->activo->requires_academy_access;
    }

    /**
     * Métodos específicos para cesiones de crédito
     */
    
    /**
     * Calcula el porcentaje de descuento sobre la tasación
     */
    public function getDiscountAppraisalPercentageAttribute()
    {
        if (!$this->debt_amount || !$this->appraisal_value || $this->appraisal_value == 0) {
            return null;
        }
        
        return round((($this->appraisal_value - $this->debt_amount) / $this->appraisal_value) * 100, 2);
    }
    
    /**
     * Calcula el porcentaje de descuento sobre la deuda
     */
    public function getDiscountDebtPercentageAttribute()
    {
        if (!$this->debt_amount || !$this->minimum_bid || $this->debt_amount == 0) {
            return null;
        }
        
        return round((($this->debt_amount - $this->minimum_bid) / $this->debt_amount) * 100, 2);
    }
    
    /**
     * Verifica si es una cesión de crédito
     */
    public function isCreditAssignment()
    {
        return $this->auction_type_id == 4;
    }
}
