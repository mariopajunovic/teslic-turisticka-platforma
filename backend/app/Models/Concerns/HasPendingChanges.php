<?php

namespace App\Models\Concerns;

trait HasPendingChanges
{
    abstract public function popuniIz(array $data): void;

    public function primijeniPending(): void
    {
        if (! $this->pending) {
            return;
        }

        $this->popuniIz($this->pending);
        $this->pending = null;
        $this->pending_reason = null;
        $this->save();

        if ($this->getMedia('naslovna_pending')->isNotEmpty()) {
            $this->clearMediaCollection('naslovna');
            foreach ($this->getMedia('naslovna_pending') as $m) {
                $m->move($this, 'naslovna', 'public');
            }
        }

        foreach ($this->getMedia('galerija_pending') as $m) {
            $m->move($this, 'galerija', 'public');
        }
    }

    public function vratiPending(string $reason): void
    {
        if (! $this->pending) {
            return;
        }

        $this->pending_reason = $reason;
        $this->save();
    }

    public function odbaciPending(): void
    {
        $this->pending = null;
        $this->pending_reason = null;
        $this->save();
        $this->clearMediaCollection('naslovna_pending');
        $this->clearMediaCollection('galerija_pending');
    }
}
