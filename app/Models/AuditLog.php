<?php

namespace App\Models;

use App\Traits\HasUuidV7;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    use HasUuidV7;

    public const ACTION_USER_CREATED = 'user.created';

    public const ACTION_USER_UPDATED = 'user.updated';

    public const ACTION_USER_DEACTIVATED = 'user.deactivated';

    public const ACTION_USER_ACTIVATED = 'user.activated';

    public const ACTION_VENDOR_UPDATED = 'vendor.updated';

    public const ACTION_MASTER_CATEGORY = 'master.category';

    public const ACTION_MASTER_DOCUMENT = 'master.document';

    public const ACTION_MASTER_ASPECT = 'master.aspect';

    public const ACTION_SETTINGS_UPDATED = 'settings.updated';

    public const ACTION_LABELS = [
        self::ACTION_USER_CREATED => 'Tambah pengguna',
        self::ACTION_USER_UPDATED => 'Ubah hak akses',
        self::ACTION_USER_DEACTIVATED => 'Nonaktifkan akun',
        self::ACTION_USER_ACTIVATED => 'Aktifkan akun',
        self::ACTION_VENDOR_UPDATED => 'Ubah data vendor',
        self::ACTION_MASTER_CATEGORY => 'Kelola kategori pengadaan',
        self::ACTION_MASTER_DOCUMENT => 'Kelola jenis dokumen',
        self::ACTION_MASTER_ASPECT => 'Kelola aspek penilaian',
        self::ACTION_SETTINGS_UPDATED => 'Ubah pengaturan sistem',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'actor_id',
        'target_user_id',
        'action',
        'target_label',
        'reason',
        'changes',
        'ip_address',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'changes' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }

    public function getActionLabelAttribute(): string
    {
        return self::ACTION_LABELS[$this->action] ?? $this->action;
    }
}
