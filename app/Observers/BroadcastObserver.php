<?php

namespace App\Observers;

use Illuminate\Database\Eloquent\Model;

class BroadcastObserver
{
    public function created(Model $model): void
    {
        $this->broadcast($model, 'created');
    }

    public function updated(Model $model): void
    {
        $this->broadcast($model, 'updated');
    }

    public function deleted(Model $model): void
    {
        $this->broadcast($model, 'deleted');
    }

    protected function broadcast(Model $model, string $action): void
    {
        safeBroadcastTransactions(class_basename($model), $action);
    }
}
