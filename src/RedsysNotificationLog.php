<?php

namespace Creagia\LaravelRedsys;

use Carbon\Carbon;
use Creagia\Redsys\RedsysNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property Carbon $created_at
 * @property array $merchant_parameters
 */
class RedsysNotificationLog extends Model
{
    protected $guarded = [];

    protected $casts = [
        'merchant_parameters' => 'json',
    ];

    /**
     * @return BelongsTo<Request, RedsysNotificationLog>
     */
    public function redsysRequest(): BelongsTo
    {
        return $this->belongsTo(Request::class);
    }

    public function getStatus(): RedsysRequestStatus
    {
        if (! isset($this->merchant_parameters['Ds_Response'])) {
            return RedsysRequestStatus::Pending;
        }

        return RedsysNotification::isAuthorisedCode($this->merchant_parameters['Ds_Response'])
            ? RedsysRequestStatus::Paid
            : RedsysRequestStatus::Denied;
    }
}
