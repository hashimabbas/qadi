<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ContactTopic;
use App\Rules\MobilePhone;
use App\Support\Settings;
use App\Support\WhatsApp;
use Database\Factories\ContactMessageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One message from the contact page.
 *
 * It is a record of someone asking, not a conversation: the reply happens
 * on WhatsApp or by email, where the customer already is. All this table
 * knows is what they said, how to reach them, and who dealt with it.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $name
 * @property string $phone
 * @property string|null $email
 * @property ContactTopic $topic
 * @property string $message
 * @property string $locale
 * @property Carbon|null $handled_at
 * @property int|null $handled_by
 * @property string|null $staff_note
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class ContactMessage extends Model
{
    /** @use HasFactory<ContactMessageFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'phone',
        'email',
        'topic',
        'message',
        'locale',
        'handled_at',
        'handled_by',
        'staff_note',
    ];

    protected function casts(): array
    {
        return [
            'topic' => ContactTopic::class,
            'handled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The staff member who dealt with it, once somebody has.
     *
     * @return BelongsTo<User, $this>
     */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    /** @param  Builder<ContactMessage>  $query */
    public function scopeUnhandled(Builder $query): void
    {
        $query->whereNull('handled_at');
    }

    public function isHandled(): bool
    {
        return $this->handled_at !== null;
    }

    /**
     * A WhatsApp link to the *customer*, pre-filled with nothing.
     *
     * The shop answers on WhatsApp, and retyping a phone number into a
     * phone is how a manager answers the wrong person. `MobilePhone`
     * knows the two shapes a stored number comes in and which of them is
     * missing its country code.
     */
    public function whatsappUrl(): string
    {
        return WhatsApp::link(MobilePhone::dialled($this->phone));
    }

    /**
     * Whether the shop can even answer by email — it cannot if the sender
     * gave none, and `mailto:` with an empty address opens a blank draft
     * that looks like a bug.
     */
    public function canEmail(): bool
    {
        return $this->email !== null && $this->email !== '';
    }

    /** The name the reply should come from, as the client set it. */
    public function shopName(): string
    {
        return Settings::string('shop_name') ?: 'QADI';
    }
}
