<?php

namespace App\Observers;

use App\Models\CustomerFeedback;
use App\Models\DeliveryAssignment;
use App\Models\KycSubmission;
use App\Models\Payment;
use App\Models\Review;
use App\Models\User;
use App\Services\MarketplaceNotifications;
use Illuminate\Database\Eloquent\Model;

class MarketplaceNotificationObserver
{
    public function created(Model $model): void
    {
        $notifier = app(MarketplaceNotifications::class);
        if ($model instanceof DeliveryAssignment) $notifier->assignment($model);
        if ($model instanceof KycSubmission) $notifier->kyc($model);
        if ($model instanceof Review) $notifier->review($model);
        if ($model instanceof CustomerFeedback) $notifier->feedback($model, false);
    }

    public function updated(Model $model): void
    {
        $notifier = app(MarketplaceNotifications::class);
        if ($model instanceof Payment && $model->wasChanged('status')) $notifier->payment($model);
        if ($model instanceof DeliveryAssignment && $model->wasChanged('status')) $notifier->assignment($model);
        if ($model instanceof KycSubmission && $model->wasChanged('status')) $notifier->kyc($model);
        if ($model instanceof User && $model->wasChanged('account_status')) $notifier->accountStatus($model);
        if ($model instanceof Review && $model->wasChanged(['rating', 'comment'])) $notifier->review($model);
        if ($model instanceof CustomerFeedback) {
            if ($model->wasChanged('status') && in_array($model->status, ['APPROVED', 'HIDDEN'], true)) {
                $notifier->feedback($model, true);
            } elseif ($model->wasChanged(['rating', 'message', 'public_consent'])) {
                $notifier->feedback($model, false);
            }
        }
    }
}
